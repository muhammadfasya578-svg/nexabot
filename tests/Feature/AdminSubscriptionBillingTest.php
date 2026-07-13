<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Client;
use App\Models\SubscriptionPlan;
use App\Models\Subscription;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Package;
use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AdminSubscriptionBillingTest extends TestCase
{
    use RefreshDatabase;

    protected $adminUser;
    protected $client;
    protected $plan;
    protected $legacyPackage;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles & permissions
        $adminRole = Role::create(['name' => 'Admin']);
        
        $permissions = [
            'dashboard.view',
            'subscription.view', 'subscription.create', 'subscription.edit', 'subscription.delete',
            'invoice.view', 'invoice.create', 'invoice.edit', 'invoice.delete',
            'payment.view', 'payment.create'
        ];

        foreach ($permissions as $perm) {
            Permission::create(['name' => $perm]);
            $adminRole->givePermissionTo($perm);
        }

        // Create Admin user
        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole('Admin');

        // Seed legacy packages
        $this->seed(\Database\Seeders\PackageSeeder::class);
        $this->legacyPackage = Package::first();

        // Create initial plan & client
        $this->plan = SubscriptionPlan::create([
            'name' => 'Pro Monthly Test',
            'slug' => 'pro-monthly-test',
            'description' => 'Test plan description',
            'price' => 200000,
            'billing_cycle' => 'monthly',
            'max_whatsapp_device' => 3,
            'max_user' => 5,
            'max_ai_request' => 10000,
            'max_knowledge_base' => 10,
            'max_storage' => 100,
            'status' => 'active',
        ]);

        $this->client = Client::create([
            'company_name' => 'Test Client Corp',
            'owner_name' => 'John Doe',
            'email' => 'john@testcorp.com',
            'phone' => '081234567890',
            'address' => 'Jakarta, Indonesia',
            'status' => 'Active',
        ]);
    }

    public function test_admin_can_access_plans_index()
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.plans.index'));

        $response->assertStatus(200);
        $response->assertSee('Pro Monthly Test');
    }

    public function test_admin_can_create_subscription_plan()
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.plans.store'), [
                'name' => 'Business Yearly Test',
                'description' => 'Yearly description',
                'price' => 1500000,
                'billing_cycle' => 'yearly',
                'max_whatsapp_device' => 10,
                'max_user' => 20,
                'max_ai_request' => 100000,
                'max_knowledge_base' => 50,
                'max_storage' => 1000,
                'status' => 'active',
            ]);

        $response->assertRedirect(route('admin.plans.index'));
        $this->assertDatabaseHas('subscription_plans', [
            'name' => 'Business Yearly Test',
            'price' => 1500000,
        ]);

        // Check activity log
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'Buat Paket',
        ]);
    }

    public function test_admin_can_create_subscription_and_generates_invoice()
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.subscriptions.store'), [
                'client_id' => $this->client->id,
                'plan_id' => $this->plan->id,
                'start_date' => now()->format('Y-m-d'),
                'end_date' => now()->addDays(30)->format('Y-m-d'),
                'status' => 'Active',
                'auto_renew' => 1,
            ]);

        $response->assertRedirect(route('admin.subscriptions.index'));
        
        $this->assertDatabaseHas('subscriptions', [
            'client_id' => $this->client->id,
            'plan_id' => $this->plan->id,
            'status' => 'Active',
        ]);

        // Verify invoice was automatically generated
        $this->assertDatabaseHas('invoices', [
            'client_id' => $this->client->id,
            'subtotal' => 200000,
            'status' => Invoice::STATUS_UNPAID,
        ]);
    }

    public function test_admin_can_suspend_and_activate_subscription()
    {
        // Setup subscription
        $sub = Subscription::create([
            'client_id' => $this->client->id,
            'plan_id' => $this->plan->id,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'status' => 'Active',
            'auto_renew' => true,
            'user_id' => $this->adminUser->id,
            'package_id' => $this->legacyPackage->id,
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
        ]);

        // Suspend
        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.subscriptions.suspend', $sub), [
                'reason' => 'Overdue payment',
            ]);

        $response->assertRedirect();
        $this->assertEquals('Suspended', $sub->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'Suspend Subscription',
        ]);

        // Activate
        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.subscriptions.activate', $sub));

        $response->assertRedirect();
        $this->assertEquals('Active', $sub->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'Activate Subscription',
        ]);
    }

    public function test_admin_can_reconcile_invoice_payment_manually()
    {
        // Setup subscription & invoice
        $sub = Subscription::create([
            'client_id' => $this->client->id,
            'plan_id' => $this->plan->id,
            'start_date' => now()->subDays(5),
            'end_date' => now()->addDays(25),
            'status' => 'Active',
            'auto_renew' => true,
            'user_id' => $this->adminUser->id,
            'package_id' => $this->legacyPackage->id,
            'started_at' => now()->subDays(5),
            'expired_at' => now()->addDays(25),
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-001',
            'client_id' => $this->client->id,
            'subscription_id' => $sub->id,
            'subtotal' => 200000,
            'discount' => 0,
            'tax' => 22000,
            'total' => 222000,
            'status' => Invoice::STATUS_UNPAID,
            'due_date' => now()->addDays(5),
        ]);

        // Post pay
        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.invoices.pay', $invoice), [
                'payment_method' => 'Bank Transfer',
                'payment_gateway' => 'BCA Manual',
                'transaction_id' => 'TX-123456',
            ]);

        $response->assertRedirect();
        
        // Verify invoice is Paid
        $this->assertEquals(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertNotNull($invoice->fresh()->paid_at);

        // Verify payment record exists
        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'payment_method' => 'Bank Transfer',
            'amount' => 222000,
            'status' => Payment::STATUS_SUCCESS,
        ]);

        // Verify subscription was extended by 30 days
        // Old end date was: now()->addDays(25)
        // extended should be old end date + 30 days = now()->addDays(55)
        $expectedEndDate = now()->addDays(25 + 30)->format('Y-m-d');
        $this->assertEquals($expectedEndDate, $sub->fresh()->end_date->format('Y-m-d'));
    }

    public function test_admin_can_export_subscriptions_csv()
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.subscriptions.export', ['format' => 'csv']));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        
        $contentDisposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment; filename="subscriptions-export-', $contentDisposition);
        $this->assertStringContainsString('Client Name', $response->streamedContent());
    }
}
