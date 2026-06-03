<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Broadcast;
use App\Models\Contact;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\WhatsappDevice;
use App\Services\Broadcast\BroadcastService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BroadcastControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected WhatsappDevice $device;
    protected Subscription $subscription;

    protected function setUp(): void
    {
        parent::setUp();

        // Create package
        $package = Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 99000,
            'description' => 'Professional Plan',
            'status' => 'active',
            'duration_days' => 30,
        ]);

        // Create user
        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        // Create subscription
        $this->subscription = Subscription::create([
            'user_id' => $this->user->id,
            'package_id' => $package->id,
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        // Create device
        $this->device = WhatsappDevice::create([
            'user_id' => $this->user->id,
            'subscription_id' => $this->subscription->id,
            'phone_number' => '628123456789',
            'status' => 'connected',
        ]);
    }

    /** @test */
    public function user_can_view_broadcast_dashboard()
    {
        $response = $this->actingAs($this->user)
            ->get('/dashboard/broadcast');

        $response->assertStatus(200);
        $response->assertViewIs('dashboard.broadcast.index');
    }

    /** @test */
    public function user_can_access_create_form()
    {
        $response = $this->actingAs($this->user)
            ->get('/dashboard/broadcast/create');

        $response->assertStatus(200);
        $response->assertViewIs('dashboard.broadcast.create');
    }

    /** @test */
    public function user_can_create_broadcast()
    {
        $response = $this->actingAs($this->user)
            ->post('/dashboard/broadcast', [
                'campaign_name' => 'Test Campaign',
                'device_id' => $this->device->id,
                'message_type' => 'text',
                'message_content' => 'Hello {{name}}',
                'recipient_selection_type' => 'all',
                'send_now' => false,
            ]);

        $this->assertDatabaseHas('broadcasts', [
            'user_id' => $this->user->id,
            'campaign_name' => 'Test Campaign',
        ]);

        $broadcast = Broadcast::where('campaign_name', 'Test Campaign')->first();
        $response->assertRedirect("/dashboard/broadcast/{$broadcast->id}");
    }

    /** @test */
    public function user_can_view_broadcast_details()
    {
        $broadcast = Broadcast::create([
            'user_id' => $this->user->id,
            'subscription_id' => $this->subscription->id,
            'device_id' => $this->device->id,
            'campaign_name' => 'Test Campaign',
            'message_type' => 'text',
            'message_content' => 'Test message',
            'status' => 'draft',
            'total_recipients' => 0,
        ]);

        $response = $this->actingAs($this->user)
            ->get("/dashboard/broadcast/{$broadcast->id}");

        $response->assertStatus(200);
        $response->assertViewIs('dashboard.broadcast.show');
        $response->assertViewHas('broadcast', $broadcast);
    }

    /** @test */
    public function user_can_edit_draft_broadcast()
    {
        $broadcast = Broadcast::create([
            'user_id' => $this->user->id,
            'subscription_id' => $this->subscription->id,
            'device_id' => $this->device->id,
            'campaign_name' => 'Test Campaign',
            'message_type' => 'text',
            'message_content' => 'Test message',
            'status' => 'draft',
            'total_recipients' => 0,
        ]);

        $response = $this->actingAs($this->user)
            ->put("/dashboard/broadcast/{$broadcast->id}", [
                'campaign_name' => 'Updated Campaign',
                'device_id' => $this->device->id,
                'message_type' => 'text',
                'message_content' => 'Updated message',
            ]);

        $this->assertDatabaseHas('broadcasts', [
            'id' => $broadcast->id,
            'campaign_name' => 'Updated Campaign',
        ]);
    }

    /** @test */
    public function user_cannot_edit_sent_broadcast()
    {
        $broadcast = Broadcast::create([
            'user_id' => $this->user->id,
            'subscription_id' => $this->subscription->id,
            'device_id' => $this->device->id,
            'campaign_name' => 'Test Campaign',
            'message_type' => 'text',
            'message_content' => 'Test message',
            'status' => 'sent',
            'total_recipients' => 0,
        ]);

        $response = $this->actingAs($this->user)
            ->put("/dashboard/broadcast/{$broadcast->id}", [
                'campaign_name' => 'Updated Campaign',
                'device_id' => $this->device->id,
                'message_type' => 'text',
                'message_content' => 'Updated message',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('broadcasts', [
            'id' => $broadcast->id,
            'campaign_name' => 'Test Campaign', // Should not be updated
        ]);
    }

    /** @test */
    public function user_can_delete_broadcast()
    {
        $broadcast = Broadcast::create([
            'user_id' => $this->user->id,
            'subscription_id' => $this->subscription->id,
            'device_id' => $this->device->id,
            'campaign_name' => 'Test Campaign',
            'message_type' => 'text',
            'message_content' => 'Test message',
            'status' => 'draft',
            'total_recipients' => 0,
        ]);

        $response = $this->actingAs($this->user)
            ->delete("/dashboard/broadcast/{$broadcast->id}");

        $this->assertDatabaseMissing('broadcasts', ['id' => $broadcast->id]);
        $response->assertRedirect('/dashboard/broadcast');
    }

    /** @test */
    public function user_can_duplicate_broadcast()
    {
        $broadcast = Broadcast::create([
            'user_id' => $this->user->id,
            'subscription_id' => $this->subscription->id,
            'device_id' => $this->device->id,
            'campaign_name' => 'Test Campaign',
            'message_type' => 'text',
            'message_content' => 'Test message',
            'status' => 'sent',
            'total_recipients' => 5,
            'success_count' => 5,
        ]);

        $response = $this->actingAs($this->user)
            ->post("/dashboard/broadcast/{$broadcast->id}/duplicate");

        $this->assertDatabaseHas('broadcasts', [
            'user_id' => $this->user->id,
            'campaign_name' => 'Test Campaign (Copy)',
            'status' => 'draft',
        ]);
    }

    /** @test */
    public function broadcast_service_calculates_statistics()
    {
        $broadcast = Broadcast::create([
            'user_id' => $this->user->id,
            'subscription_id' => $this->subscription->id,
            'device_id' => $this->device->id,
            'campaign_name' => 'Test Campaign',
            'message_type' => 'text',
            'message_content' => 'Test message',
            'status' => 'sent',
            'total_recipients' => 10,
            'success_count' => 8,
            'delivered_count' => 7,
            'failed_count' => 2,
        ]);

        $service = new BroadcastService();
        $stats = $service->getStats($broadcast);

        $this->assertEquals($broadcast->successRate(), $stats['success_rate']);
        $this->assertEquals($broadcast->failureRate(), $stats['failure_rate']);
        $this->assertEquals($broadcast->deliveryRate(), $stats['delivery_rate']);
    }

    /** @test */
    public function basic_user_cannot_create_broadcast()
    {
        $basicPackage = Package::create([
            'name' => 'Basic',
            'slug' => 'basic',
            'price' => 0,
            'description' => 'Basic Plan',
            'status' => 'active',
            'duration_days' => 30,
        ]);

        $basicUser = User::create([
            'name' => 'Basic User',
            'email' => 'basic@example.com',
            'password' => bcrypt('password'),
        ]);

        $basicSubscription = Subscription::create([
            'user_id' => $basicUser->id,
            'package_id' => $basicPackage->id,
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        $response = $this->actingAs($basicUser)
            ->get('/dashboard/broadcast');

        $response->assertViewIs('dashboard.feature_placeholder');
    }

    /** @test */
    public function service_calculates_monthly_usage()
    {
        // Create multiple broadcasts this month
        for ($i = 0; $i < 3; $i++) {
            Broadcast::create([
                'user_id' => $this->user->id,
                'subscription_id' => $this->subscription->id,
                'device_id' => $this->device->id,
                'campaign_name' => "Campaign $i",
                'message_type' => 'text',
                'message_content' => 'Test',
                'status' => 'sent',
                'total_recipients' => 100,
            ]);
        }

        $service = new BroadcastService();
        $usage = $service->getMonthlyUsage($this->user->id);

        $this->assertEquals(300, $usage);
    }

    /** @test */
    public function pro_user_respects_monthly_limit()
    {
        $service = new BroadcastService();

        // Create 10 broadcasts with 100 recipients each = 1000 recipients
        for ($i = 0; $i < 10; $i++) {
            Broadcast::create([
                'user_id' => $this->user->id,
                'subscription_id' => $this->subscription->id,
                'device_id' => $this->device->id,
                'campaign_name' => "Campaign $i",
                'message_type' => 'text',
                'message_content' => 'Test',
                'status' => 'sent',
                'total_recipients' => 100,
            ]);
        }

        // Should not be able to send 1 more recipient
        $canSend = $service->canSendBroadcast($this->user->id, 1);
        $this->assertFalse($canSend);

        // Should be able to send exactly 0 more recipients
        $canSend = $service->canSendBroadcast($this->user->id, 0);
        $this->assertTrue($canSend);
    }

    /** @test */
    public function user_can_personalize_message()
    {
        $broadcast = Broadcast::create([
            'user_id' => $this->user->id,
            'subscription_id' => $this->subscription->id,
            'device_id' => $this->device->id,
            'campaign_name' => 'Test Campaign',
            'message_type' => 'text',
            'message_content' => 'Halo {{name}}, nomor Anda: {{phone}}',
            'status' => 'draft',
            'total_recipients' => 0,
            'variables' => ['name', 'phone'],
        ]);

        $service = new BroadcastService();
        $personalized = $service->personalizeContent($broadcast, [
            'name' => 'John Doe',
            'phone' => '628123456789',
        ]);

        $this->assertEquals('Halo John Doe, nomor Anda: 628123456789', $personalized);
    }
}
