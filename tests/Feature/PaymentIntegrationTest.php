<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Transaction;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed packages
        Package::create([
            'name' => 'Basic',
            'slug' => 'basic',
            'price' => 0,
            'description' => 'Paket pemula untuk automasi WhatsApp skala kecil.',
            'status' => 'active',
            'duration_days' => 30,
        ]);

        Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 50000,
            'description' => 'Paket profesional untuk automasi bisnis menengah.',
            'status' => 'active',
            'duration_days' => 30,
        ]);
    }

    /**
     * Test the staging bypass login flow.
     */
    public function test_auth_bypass_login()
    {
        $response = $this->get(route('auth.bypass'));

        $response->assertRedirect(route('dashboard.subscription'));
        $this->assertAuthenticated();

        $user = auth()->user();
        $this->assertEquals('testuser@nexabot.click', $user->email);
    }

    /**
     * Test checkout page loads successfully.
     */
    public function test_checkout_page_loads()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('checkout', ['package' => 'pro']));

        $response->assertStatus(200);
        $response->assertSee('Selesaikan Pembayaran');
        $response->assertSee('Pro');
    }

    /**
     * Test free checkout page loads successfully.
     */
    public function test_free_checkout_page_loads()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('checkout', ['package' => 'basic']));

        $response->assertStatus(200);
        $response->assertSee('Metode Aktivasi Instan');
        $response->assertSee('Aktivasi Paket Basic (Free)');
        $response->assertSee('Aktifkan Sekarang (Gratis)');
    }

    /**
     * Test free checkout process immediately activates subscription.
     */
    public function test_free_checkout_process_activates_immediately()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('checkout.process', ['package' => 'basic']), [
                'payment_method' => 'free',
            ]);

        // Transaction should be created as paid immediately
        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'status' => 'paid',
            'payment_method' => 'free',
            'amount' => 0,
        ]);

        // Subscription should be active immediately
        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'status' => 'active',
        ]);

        // Redirects to dashboard with success message
        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success', 'Paket Free berhasil diaktifkan! Selamat menikmati NexaBot.');
    }

    /**
     * Test transaction creation with DOKU.
     */
    public function test_checkout_process_creates_pending_transaction()
    {
        Http::fake([
            '*/checkout/v1/payment' => Http::response([
                'order' => [
                    'invoice_number' => 'INV-TEST-123',
                    'amount' => 50000,
                ],
                'payment' => [
                    'url' => 'https://example.com/payment/mock-redirect',
                    'token' => 'mock-token-123'
                ]
            ], 200)
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('checkout.process', ['package' => 'pro']), [
                'payment_method' => 'doku_qris',
            ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'status' => 'pending',
            'payment_method' => 'doku_qris',
            'amount' => 50000,
        ]);

        // Assert we redirect to the DOKU checkout URL returned by the API
        $response->assertRedirect('https://example.com/payment/mock-redirect');
    }

    /**
     * Test transaction creation with Manual payment.
     */
    public function test_checkout_process_manual_payment()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('checkout.process', ['package' => 'pro']), [
                'payment_method' => 'manual_dana',
            ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'status' => 'pending',
            'payment_method' => 'manual_dana',
            'amount' => 50000,
        ]);

        // Redirects to local pending route which shows DANA/SeaBank instructions
        $response->assertRedirect(route('payment.pending', ['invoice' => Transaction::first()->invoice_number]));
    }

    /**
     * Test webhook simulation and subscription activation.
     */
    public function test_payment_simulation_activates_subscription()
    {
        $user = User::factory()->create();
        $package = Package::where('slug', 'pro')->first();

        // Create initial pending transaction
        $transaction = Transaction::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'invoice_number' => 'INV-20260601-0001',
            'reference' => 'REF-MOCK123',
            'amount' => $package->price,
            'payment_method' => 'doku_qris',
            'payment_url' => 'https://example.com/payment',
            'status' => 'pending',
        ]);

        // Submit simulation post request
        $response = $this->actingAs($user)
            ->post(route('payment.simulate-confirm', ['invoice' => $transaction->invoice_number]));

        // Transaction status should update to paid
        $this->assertDatabaseHas('transactions', [
            'invoice_number' => $transaction->invoice_number,
            'status' => 'paid',
        ]);

        // Subscription should be created and activated
        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
        ]);

        // Redirects to success page
        $response->assertRedirect(route('payment.success', ['invoice' => $transaction->invoice_number]));
    }

    /**
     * Test admin billing confirmPayment action.
     */
    public function test_admin_billing_confirm_payment()
    {
        $user = User::factory()->create();
        $package = Package::where('slug', 'pro')->first();

        // Create a pending manual transaction
        $transaction = Transaction::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'invoice_number' => 'INV-MANUAL-123',
            'amount' => $package->price,
            'payment_method' => 'manual_dana',
            'status' => 'pending',
        ]);

        // Create permission and assign to admin
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'billing.edit', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->givePermissionTo('billing.edit');

        $response = $this->actingAs($admin)
            ->post(route('admin.billing.confirm', $transaction));

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
        ]);

        $response->assertRedirect();
    }
}
