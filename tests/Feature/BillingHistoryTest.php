<?php

namespace Tests\Feature;

use App\Models\AiPlan;
use App\Models\AiTransaction;
use App\Models\Package;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $customer;
    protected Package $package;
    protected AiPlan $aiPlan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->superAdmin = User::where('email', 'admin@nexabot.click')->firstOrFail();
        $this->customer = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'email_verified_at' => now(),
        ]);

        Workspace::create([
            'owner_id' => $this->customer->id,
            'name' => 'Toko Budi',
            'slug' => 'toko-budi',
        ]);

        $this->package = Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 149000,
            'duration_days' => 30,
            'status' => 'active',
        ]);

        $this->aiPlan = AiPlan::create([
            'name' => 'AI Vision',
            'slug' => 'ai-vision',
            'price' => 99000,
            'duration_days' => 30,
            'vision_limit' => 500,
            'text_limit' => 5000,
            'status' => 'active',
            'sort_order' => 1,
        ]);
    }

    public function test_paid_tab_shows_paid_transactions_and_hides_approve_button(): void
    {
        Transaction::create([
            'user_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'invoice_number' => 'INV-PAID-001',
            'reference' => 'REF-PAID-1',
            'amount' => 149000,
            'payment_method' => 'manual_seabank',
            'status' => 'paid',
            'paid_at' => now(),
            'verified_by' => $this->superAdmin->id,
            'verified_at' => now(),
        ]);

        Transaction::create([
            'user_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'invoice_number' => 'INV-WAIT-001',
            'reference' => 'REF-WAIT-1',
            'amount' => 149000,
            'payment_method' => 'manual_seabank',
            'status' => 'waiting_verification',
        ]);

        $response = $this->actingAs($this->superAdmin, 'admin')
            ->get('/admin/billing?status=paid');

        $response->assertStatus(200);
        $response->assertSee('INV-PAID-001');
        $response->assertSee('Toko Budi');
        $response->assertDontSee('INV-WAIT-001');
        $response->assertDontSee('Setujui');
    }

    public function test_all_tab_shows_both_platform_and_ai_transactions(): void
    {
        Transaction::create([
            'user_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'invoice_number' => 'INV-PLAT-001',
            'reference' => 'REF-PLAT-1',
            'amount' => 149000,
            'payment_method' => 'manual_seabank',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        AiTransaction::create([
            'user_id' => $this->customer->id,
            'ai_plan_id' => $this->aiPlan->id,
            'invoice_number' => 'AI-INV-001',
            'reference' => 'REF-AI-1',
            'amount' => 99000,
            'payment_method' => 'manual_seabank',
            'status' => 'rejected',
            'reject_reason' => 'Nominal kurang',
        ]);

        $response = $this->actingAs($this->superAdmin, 'admin')
            ->get('/admin/billing?status=all');

        $response->assertStatus(200);
        $response->assertSee('INV-PLAT-001');
        $response->assertSee('AI-INV-001');
        $response->assertSee('Platform');
        $response->assertSee('AI Add-on');
        $response->assertSee('Nominal kurang');
    }

    public function test_date_range_and_search_filters_and_csv_export_work(): void
    {
        $oldTx = Transaction::create([
            'user_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'invoice_number' => 'INV-OLD-001',
            'reference' => 'REF-OLD',
            'amount' => 149000,
            'payment_method' => 'manual_seabank',
            'status' => 'paid',
            'paid_at' => now()->subDays(20),
        ]);
        $oldTx->created_at = now()->subDays(20);
        $oldTx->save();

        Transaction::create([
            'user_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'invoice_number' => 'INV-NEW-002',
            'reference' => 'REF-NEW',
            'amount' => 149000,
            'payment_method' => 'manual_seabank',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $today = now()->format('Y-m-d');

        $response = $this->actingAs($this->superAdmin, 'admin')
            ->get("/admin/billing?status=paid&date_from={$today}&date_to={$today}&search=INV-NEW-002");

        $response->assertStatus(200);
        $response->assertSee('INV-NEW-002');
        $response->assertDontSee('INV-OLD-001');

        $exportResponse = $this->actingAs($this->superAdmin, 'admin')
            ->get("/admin/billing/export?status=paid&date_from={$today}&date_to={$today}&search=INV-NEW-002");

        $exportResponse->assertStatus(200);
        $csv = $exportResponse->streamedContent();
        $this->assertStringContainsString('INV-NEW-002', $csv);
        $this->assertStringNotContainsString('INV-OLD-001', $csv);
    }

    public function test_legacy_invoices_and_payments_routes_return_404(): void
    {
        $this->actingAs($this->superAdmin, 'admin')->get('/admin/invoices')->assertStatus(404);
        $this->actingAs($this->superAdmin, 'admin')->get('/admin/payments')->assertStatus(404);
    }
}
