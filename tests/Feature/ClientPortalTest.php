<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Client;
use App\Models\Subscription;
use App\Models\Package;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use RefreshDatabase;

    protected User $clientUser;
    protected User $otherUser;
    protected Client $client;
    protected Subscription $subscription;
    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles & permissions
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        // Create package
        $this->package = Package::create([
            'name' => 'Pro Plan',
            'slug' => 'pro',
            'price' => 299000,
            'description' => 'Premium Pro Plan',
        ]);

        // Create client user
        $this->clientUser = User::factory()->create([
            'name' => 'Client Owner',
            'email' => 'client@example.com',
            'password' => bcrypt('password'),
            'onboarding_completed' => true,
        ]);

        // Assign Client role to user
        $this->clientUser->assignRole('Client');

        // Create client profile
        $this->client = Client::create([
            'company_name' => 'Acme Corp',
            'owner_name' => 'Client Owner',
            'email' => 'client@example.com',
            'phone' => '08123456789',
            'timezone' => 'Asia/Jakarta',
            'language' => 'id',
            'status' => 'active',
        ]);

        // Create subscription
        $this->subscription = Subscription::create([
            'user_id' => $this->clientUser->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
            'auto_renew' => true,
        ]);

        $this->client->update(['subscription_id' => $this->subscription->id]);

        // Create another user / client to test isolation
        $this->otherUser = User::factory()->create([
            'name' => 'Other Owner',
            'email' => 'other@example.com',
        ]);
        $this->otherUser->assignRole('Client');
    }

    /**
     * Test guest redirection.
     */
    public function test_guests_are_redirected_to_login()
    {
        $response = $this->get('/client');
        $response->assertRedirect(route('login'));
    }

    /**
     * Test non-client user access is forbidden.
     */
    public function test_non_clients_are_forbidden()
    {
        $nonClientUser = User::factory()->create([
            'name' => 'Regular User',
            'email' => 'regular@example.com',
        ]);

        $response = $this->actingAs($nonClientUser)->get('/client');
        $response->assertStatus(403);
    }

    /**
     * Test dashboard overview works for valid client.
     */
    public function test_client_can_access_dashboard_overview()
    {
        $response = $this->actingAs($this->clientUser)->get('/client');

        $response->assertStatus(200);
        $response->assertSee('Acme Corp');
        $response->assertSee('Pro Plan');
    }

    /**
     * Test subscription page works.
     */
    public function test_client_can_access_subscription_status()
    {
        $response = $this->actingAs($this->clientUser)->get('/client/subscription');

        $response->assertStatus(200);
        $response->assertSee('Pro Plan');
        $response->assertSee('Perpanjang Otomatis');
    }

    /**
     * Test toggle auto-renew endpoint.
     */
    public function test_client_can_toggle_subscription_auto_renew()
    {
        $response = $this->actingAs($this->clientUser)->postJson('/client/subscription/toggle-auto-renew');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'auto_renew' => false,
        ]);

        $this->assertFalse($this->subscription->fresh()->auto_renew);
    }

    /**
     * Test client billing page.
     */
    public function test_client_can_access_billing_history()
    {
        // Create an invoice
        $invoice = Invoice::create([
            'client_id' => $this->client->id,
            'subscription_id' => $this->subscription->id,
            'invoice_number' => 'INV-2026-0001',
            'subtotal' => 299000,
            'total' => 299000,
            'status' => 'Paid',
            'due_at' => now()->addDays(7),
        ]);

        $response = $this->actingAs($this->clientUser)->get('/client/billing');

        $response->assertStatus(200);
        $response->assertSee('INV-2026-0001');
        $response->assertSee('Lunas');
    }

    /**
     * Test invoice detail / print page.
     */
    public function test_client_can_view_own_invoice()
    {
        $invoice = Invoice::create([
            'client_id' => $this->client->id,
            'subscription_id' => $this->subscription->id,
            'invoice_number' => 'INV-2026-0001',
            'subtotal' => 299000,
            'total' => 299000,
            'status' => 'Paid',
            'due_at' => now()->addDays(7),
        ]);

        $response = $this->actingAs($this->clientUser)->get("/client/billing/invoice/{$invoice->id}");

        $response->assertStatus(200);
        $response->assertSee('INV-2026-0001');
    }

    /**
     * Test multi-tenant isolation: client cannot view other client's invoice.
     */
    public function test_client_cannot_view_other_clients_invoice()
    {
        // Create other client and invoice
        $otherClient = Client::create([
            'company_name' => 'Other Corp',
            'owner_name' => 'Other Owner',
            'email' => 'other@example.com',
            'phone' => '0899999999',
            'timezone' => 'Asia/Jakarta',
            'language' => 'id',
            'status' => 'active',
        ]);

        $otherInvoice = Invoice::create([
            'client_id' => $otherClient->id,
            'subscription_id' => $this->subscription->id, // dummy
            'invoice_number' => 'INV-2026-9999',
            'subtotal' => 500000,
            'total' => 500000,
            'status' => 'Paid',
            'due_at' => now()->addDays(7),
        ]);

        $response = $this->actingAs($this->clientUser)->get("/client/billing/invoice/{$otherInvoice->id}");

        $response->assertStatus(403);
    }

    /**
     * Test profile settings can be updated.
     */
    public function test_client_can_update_profile()
    {
        $response = $this->actingAs($this->clientUser)->post('/client/profile', [
            'company_name' => 'Acme Corp Updated',
            'owner_name' => 'New Contact Person',
            'phone' => '08122223333',
            'website' => 'https://acme-corp.com',
            'address' => 'Jakarta, Indonesia',
            'timezone' => 'Asia/Makassar',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('Acme Corp Updated', $this->client->fresh()->company_name);
        $this->assertEquals('Asia/Makassar', $this->client->fresh()->timezone);
    }

    /**
     * Test notifications page.
     */
    public function test_client_can_view_notifications()
    {
        $response = $this->actingAs($this->clientUser)->get('/client/notifications');

        $response->assertStatus(200);
    }

    /**
     * Test settings.
     */
    public function test_client_can_update_settings()
    {
        $response = $this->actingAs($this->clientUser)->post('/client/settings', [
            'language' => 'en',
            'timezone' => 'Asia/Jayapura',
            'dark_mode' => 'dark',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('client_theme', 'dark');

        $this->assertEquals('en', $this->client->fresh()->language);
        $this->assertEquals('Asia/Jayapura', $this->client->fresh()->timezone);
    }

    /**
     * Test support placeholder page.
     */
    public function test_client_can_access_support_page()
    {
        $response = $this->actingAs($this->clientUser)->get('/client/support');

        $response->assertStatus(200);
        $response->assertSee('Ajukan Tiket Baru');
    }
}
