<?php

namespace Tests\Feature;

use App\Mail\PaymentStatusMail;
use App\Models\AiPlan;
use App\Models\AiTransaction;
use App\Models\Package;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Contracts\PaymentServiceInterface;
use App\Services\ManualPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PaymentIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Package::create([
            'name' => 'Basic',
            'slug' => 'basic',
            'price' => 0,
            'description' => 'Paket pemula untuk automasi WhatsApp skala kecil.',
            'status' => 'active',
            'is_active' => true,
            'duration_days' => 30,
        ]);

        Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 50000,
            'description' => 'Paket profesional untuk automasi bisnis menengah.',
            'status' => 'active',
            'is_active' => true,
            'duration_days' => 30,
        ]);

        Package::create([
            'name' => 'Enterprise',
            'slug' => 'enterprise',
            'price' => 0,
            'is_enterprise' => true,
            'status' => 'active',
            'is_active' => true,
            'duration_days' => 30,
        ]);

        Package::create([
            'name' => 'Inactive Pkg',
            'slug' => 'inactive-pkg',
            'price' => 100000,
            'status' => 'inactive',
            'is_active' => false,
            'duration_days' => 30,
        ]);
    }

    public function test_gateway_classes_and_callback_routes_are_removed(): void
    {
        $this->assertFalse(class_exists(\App\Http\Controllers\WebhookController::class));
        $this->assertFalse(class_exists(\App\Services\DokuPaymentService::class));
        $this->assertFalse(class_exists(\App\Services\MidtransPaymentService::class));
        $this->assertFalse(class_exists(\App\Services\TripayPaymentService::class));

        $this->assertInstanceOf(ManualPaymentService::class, app(PaymentServiceInterface::class));

        $this->assertFalse(Route::has('api.doku.callback'));
        $this->assertFalse(Route::has('api.tripay.callback'));
        $this->assertFalse(Route::has('api.midtrans.callback'));
        $this->assertFalse(Route::has('payment.simulate-confirm'));
        $this->assertFalse(Route::has('dashboard.subscription.activate'));

        $this->post('/api/doku/callback')->assertStatus(404);
        $this->post('/api/tripay/callback')->assertStatus(404);
        $this->post('/api/midtrans/callback')->assertStatus(404);
    }

    public function test_checkout_page_and_free_activation_work(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('checkout', ['package' => 'pro']))
            ->assertStatus(200)
            ->assertSee('Pro')
            ->assertSee('SeaBank')
            ->assertSee('DANA');

        $response = $this->actingAs($user)
            ->post(route('checkout.process', ['package' => 'basic']), [
                'payment_method' => 'free',
            ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'status' => 'paid',
            'payment_method' => 'free',
            'amount' => 0,
        ]);
        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'status' => 'active',
        ]);
    }

    public function test_enterprise_and_inactive_packages_cannot_be_checked_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('checkout.process', ['package' => 'enterprise']))
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('checkout.process', ['package' => 'inactive-pkg']))
            ->assertRedirect(route('home'));

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_full_manual_payment_flow_pending_upload_approve_activates_subscription(): void
    {
        Storage::fake('local');
        Mail::fake();

        $user = User::factory()->create();

        $checkoutResponse = $this->actingAs($user)
            ->post(route('checkout.process', ['package' => 'pro']), [
                'payment_method' => 'manual_dana',
            ]);

        $transaction = Transaction::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('pending', $transaction->status);
        $this->assertSame(50000, (int) $transaction->amount);
        $checkoutResponse->assertRedirect(route('payment.pending', ['invoice' => $transaction->invoice_number]));

        // Upload proof -> waiting_verification
        $file = $this->fakePngFile('bukti.png');
        $this->actingAs($user)
            ->post(route('payment.upload-proof'), [
                'invoice' => $transaction->invoice_number,
                'proof_of_payment' => $file,
            ])
            ->assertRedirect();

        $transaction->refresh();
        $this->assertSame('waiting_verification', $transaction->status);
        $this->assertNotNull($transaction->proof_of_payment);
        Storage::disk('local')->assertExists($transaction->proof_of_payment);

        // Admin approves
        $admin = $this->createBillingAdmin();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.billing.confirm', ['transaction' => $transaction->id]))
            ->assertRedirect();

        $transaction->refresh();
        $this->assertSame('paid', $transaction->status);
        $this->assertSame($admin->id, $transaction->verified_by);
        $this->assertNotNull($transaction->verified_at);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'payment_approved',
        ]);
        Mail::assertSent(PaymentStatusMail::class);

        // Double-approve must be rejected
        $this->actingAs($admin, 'admin')
            ->post(route('admin.billing.confirm', ['transaction' => $transaction->id]))
            ->assertSessionHas('info');
    }

    public function test_reject_requires_reason_and_allows_reupload(): void
    {
        Storage::fake('local');
        Mail::fake();

        $user = User::factory()->create();
        $package = Package::where('slug', 'pro')->firstOrFail();

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'invoice_number' => 'INV-REJECT-001',
            'amount' => $package->price,
            'payment_method' => 'manual_seabank',
            'status' => 'waiting_verification',
        ]);

        $admin = $this->createBillingAdmin();

        // Missing reason fails validation
        $this->actingAs($admin, 'admin')
            ->post(route('admin.billing.reject', ['transaction' => $transaction->id]), [
                'reject_reason' => '',
            ])
            ->assertSessionHasErrors('reject_reason');

        // Reject with reason
        $this->actingAs($admin, 'admin')
            ->post(route('admin.billing.reject', ['transaction' => $transaction->id]), [
                'reject_reason' => 'Nominal transfer tidak sesuai.',
            ])
            ->assertRedirect();

        $transaction->refresh();
        $this->assertSame('rejected', $transaction->status);
        $this->assertSame('Nominal transfer tidak sesuai.', $transaction->reject_reason);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'payment_rejected',
        ]);
        Mail::assertSent(PaymentStatusMail::class);

        // User can re-upload when rejected
        $this->actingAs($user)
            ->post(route('payment.upload-proof'), [
                'invoice' => $transaction->invoice_number,
                'proof_of_payment' => $this->fakePngFile('reupload.png'),
            ])
            ->assertRedirect();

        $transaction->refresh();
        $this->assertSame('waiting_verification', $transaction->status);
        $this->assertNull($transaction->reject_reason);
    }

    public function test_idor_and_authorization_guards_on_transactions_and_proofs(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $package = Package::where('slug', 'pro')->firstOrFail();

        $path = $this->fakePngFile('secret_proof.png')->store('payment_proofs', 'local');

        $transaction = Transaction::create([
            'user_id' => $owner->id,
            'package_id' => $package->id,
            'invoice_number' => 'INV-IDOR-001',
            'amount' => $package->price,
            'payment_method' => 'manual_dana',
            'status' => 'pending',
            'proof_of_payment' => $path,
        ]);

        // Unauthenticated cannot view proof
        $this->get(route('payment.proof', ['type' => 'platform', 'invoice' => $transaction->invoice_number]))
            ->assertRedirect(route('login'));

        // Other user cannot view pending/success/failed/proof or upload proof
        $this->actingAs($otherUser)
            ->get(route('payment.pending', ['invoice' => $transaction->invoice_number]))
            ->assertStatus(404);

        $this->actingAs($otherUser)
            ->get(route('payment.success', ['invoice' => $transaction->invoice_number]))
            ->assertStatus(404);

        $this->actingAs($otherUser)
            ->get(route('payment.failed', ['invoice' => $transaction->invoice_number]))
            ->assertStatus(404);

        $this->actingAs($otherUser)
            ->get(route('payment.proof', ['type' => 'platform', 'invoice' => $transaction->invoice_number]))
            ->assertStatus(404);

        $this->actingAs($otherUser)
            ->post(route('payment.upload-proof'), [
                'invoice' => $transaction->invoice_number,
                'proof_of_payment' => $this->fakePngFile('hack.png'),
            ])
            ->assertStatus(404);

        // Non-admin cannot approve or reject (redirected to admin login)
        $this->actingAs($otherUser)
            ->post(route('admin.billing.confirm', ['transaction' => $transaction->id]))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($otherUser)
            ->post(route('admin.billing.reject', ['transaction' => $transaction->id]), [
                'reject_reason' => 'Unauthorized',
            ])
            ->assertRedirect(route('admin.login'));

        // Owner and billing admin can view proof
        $this->actingAs($owner, 'web')
            ->get(route('payment.proof', ['type' => 'platform', 'invoice' => $transaction->invoice_number]))
            ->assertStatus(200);

        $admin = $this->createBillingAdmin();
        $this->actingAs($admin, 'admin')
            ->get(route('admin.billing.proof', ['type' => 'platform', 'invoice' => $transaction->invoice_number]))
            ->assertStatus(200);
    }

    public function test_ai_manual_payment_uses_same_verification_flow(): void
    {
        Storage::fake('local');
        Mail::fake();

        $user = User::factory()->create();
        $aiPlan = AiPlan::create([
            'name' => 'AI Pro',
            'slug' => 'ai-pro',
            'price' => 99000,
            'duration_days' => 30,
            'is_active' => true,
            'is_coming_soon' => false,
            'is_enterprise' => false,
            'text_limit' => 1000,
            'vision_limit' => 100,
        ]);

        $this->actingAs($user)
            ->post(route('ai.checkout.process', ['aiPlan' => 'ai-pro']), [
                'payment_method' => 'manual_seabank',
            ])
            ->assertRedirect();

        $aiTx = AiTransaction::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('pending', $aiTx->status);

        $this->actingAs($user)
            ->post(route('ai.payment.upload-proof'), [
                'invoice' => $aiTx->invoice_number,
                'proof_of_payment' => $this->fakePngFile('ai_proof.png'),
            ])
            ->assertRedirect();

        $aiTx->refresh();
        $this->assertSame('waiting_verification', $aiTx->status);

        $admin = $this->createBillingAdmin();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.billing.ai.confirm', ['transaction' => $aiTx->id]))
            ->assertRedirect();

        $aiTx->refresh();
        $user->refresh();
        $this->assertSame('paid', $aiTx->status);
        $this->assertNotNull($user->ai_expired_at);
        $this->assertTrue($user->ai_expired_at->isFuture());
        $this->assertDatabaseHas('ai_subscriptions', [
            'user_id' => $user->id,
            'ai_plan_id' => $aiPlan->id,
            'status' => 'active',
        ]);
    }

    protected function createBillingAdmin(): User
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'billing.edit', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'billing.view', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $admin->givePermissionTo(['billing.edit', 'billing.view']);

        return $admin;
    }

    protected function fakePngFile(string $name = 'proof.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }
}
