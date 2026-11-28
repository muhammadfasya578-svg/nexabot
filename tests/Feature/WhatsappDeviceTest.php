<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\WhatsappDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsappDeviceTest extends TestCase
{
    use RefreshDatabase;

    protected User $subscriber;
    protected User $nonSubscriber;
    protected Package $basicPackage;
    protected Package $proPackage;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Packages
        $this->basicPackage = Package::create([
            'name' => 'Basic',
            'slug' => 'basic',
            'description' => 'Basic package',
            'price' => 100000,
            'features' => json_encode(['whatsapp_limit' => 1]),
        ]);

        $this->proPackage = Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'description' => 'Pro package',
            'price' => 250000,
            'features' => json_encode(['whatsapp_limit' => 3]),
        ]);

        // Create Users
        $this->subscriber = User::create([
            'name' => 'Subscriber User',
            'email' => 'subscriber@nexabot.click',
            'google_id' => 'google_sub_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $this->nonSubscriber = User::create([
            'name' => 'Non-Subscriber User',
            'email' => 'nonsubscriber@nexabot.click',
            'google_id' => 'google_nonsub_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        // Activate Subscription for Subscriber
        Subscription::create([
            'user_id' => $this->subscriber->id,
            'package_id' => $this->basicPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);
    }

    /**
     * Test guest access is blocked.
     */
    public function test_guest_cannot_access_devices_page(): void
    {
        $response = $this->get(route('dashboard.devices.index'));
        $response->assertRedirect('/login');
    }

    /**
     * Test active subscription validation.
     */
    public function test_non_subscriber_redirected_to_subscription_page(): void
    {
        $response = $this->actingAs($this->nonSubscriber)
            ->post(route('dashboard.devices.connect.initiate'));

        $response->assertStatus(200);
        $response->assertViewIs('dashboard.subscription_expired');
    }

    /**
     * Test device limit verification based on Package tier.
     */
    public function test_device_limit_validation_on_basic_package(): void
    {
        // Subscriber is on Basic package (limit: 1)
        $user = $this->subscriber;

        // 1. Create first device
        $device1 = WhatsappDevice::create([
            'user_id' => $user->id,
            'subscription_id' => $user->activeSubscription()->id,
            'session_name' => 'session_user_' . $user->id . '_001_mock',
            'status' => 'connected',
        ]);

        $this->assertTrue($user->hasReachedWhatsappDeviceLimit());

        // 2. Try to add a second device
        $response = $this->actingAs($user)
            ->post(route('dashboard.devices.connect.initiate'));

        $response->assertStatus(200);
        $response->assertViewIs('dashboard.feature_placeholder');
    }

    /**
     * Test device registration and polling.
     */
    public function test_device_connection_lifecycle_and_polling(): void
    {
        $user = $this->subscriber;

        // 1. Initiate connection
        $response = $this->actingAs($user)
            ->post(route('dashboard.devices.connect.initiate'));

        $device = WhatsappDevice::where('user_id', $user->id)->first();
        $this->assertNotNull($device);
        $this->assertEquals('connecting', $device->status);

        $response->assertRedirect(route('dashboard.devices.connect', $device->id));

        // 2. Poll AJAX endpoint - status checks
        $responseAjax = $this->actingAs($user)
            ->get(route('dashboard.devices.connect.status', $device->id));

        // Mock service simulation starts with connecting, then will transition.
        $responseAjax->assertJsonFragment(['connected' => false]);
    }

    /**
     * Test ownership authorization constraint.
     */
    public function test_cannot_access_or_manage_other_users_devices(): void
    {
        $user1 = $this->subscriber;
        $user2 = $this->nonSubscriber;

        // Give user2 an active subscription to bypass sub filter
        Subscription::create([
            'user_id' => $user2->id,
            'package_id' => $this->basicPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        // Device owned by user1
        $device = WhatsappDevice::create([
            'user_id' => $user1->id,
            'subscription_id' => $user1->activeSubscription()->id,
            'session_name' => 'session_user_' . $user1->id . '_mock',
            'status' => 'connected',
        ]);

        // User2 tries to show, disconnect or delete user1's device
        $responseShow = $this->actingAs($user2)->get(route('dashboard.devices.show', $device->id));
        $responseShow->assertStatus(403);

        $responseDisconnect = $this->actingAs($user2)->post(route('dashboard.devices.disconnect', $device->id));
        $responseDisconnect->assertStatus(403);

        $responseDelete = $this->actingAs($user2)->delete(route('dashboard.devices.delete', $device->id));
        $responseDelete->assertStatus(403);
    }

    /**
     * Test successful disconnection.
     */
    public function test_disconnect_device_successfully(): void
    {
        $user = $this->subscriber;
        $device = WhatsappDevice::create([
            'user_id' => $user->id,
            'subscription_id' => $user->activeSubscription()->id,
            'session_name' => 'session_user_' . $user->id . '_mock',
            'status' => 'connected',
        ]);

        $response = $this->actingAs($user)->post(route('dashboard.devices.disconnect', $device->id));
        $response->assertRedirect(route('dashboard.devices.index'));
        $response->assertSessionHas('success', 'Perangkat WhatsApp berhasil diputus koneksinya.');

        $this->assertEquals('disconnected', $device->fresh()->status);
    }

    /**
     * Test successful deletion.
     */
    public function test_delete_device_successfully(): void
    {
        $user = $this->subscriber;
        $device = WhatsappDevice::create([
            'user_id' => $user->id,
            'subscription_id' => $user->activeSubscription()->id,
            'session_name' => 'session_user_' . $user->id . '_mock',
            'status' => 'connected',
        ]);

        $response = $this->actingAs($user)->delete(route('dashboard.devices.delete', $device->id));
        $response->assertRedirect(route('dashboard.devices.index'));
        $response->assertSessionHas('success', 'Perangkat WhatsApp berhasil dihapus.');

        $this->assertDatabaseMissing('whatsapp_devices', ['id' => $device->id]);
    }

    /**
     * Test device limit verification on Pro and Business package.
     */
    public function test_device_limit_validation_on_pro_and_business_packages(): void
    {
        $user = $this->subscriber;

        // Upgrade subscriber subscription to Pro Package
        $user->subscription()->delete();
        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $this->proPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $this->assertEquals(2, $user->whatsappDeviceLimit());
        $this->assertFalse($user->hasReachedWhatsappDeviceLimit());

        // Create 2 devices for Pro (limit is 2)
        WhatsappDevice::create([
            'user_id' => $user->id,
            'subscription_id' => $user->activeSubscription()->id,
            'session_name' => 'session_user_' . $user->id . '_001_mock',
            'status' => 'connected',
        ]);
        $this->assertFalse($user->hasReachedWhatsappDeviceLimit());

        WhatsappDevice::create([
            'user_id' => $user->id,
            'subscription_id' => $user->activeSubscription()->id,
            'session_name' => 'session_user_' . $user->id . '_002_mock',
            'status' => 'connected',
        ]);
        $this->assertTrue($user->hasReachedWhatsappDeviceLimit());

        // Upgrade subscriber subscription to Business Package (limit: 5)
        $businessPkg = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
        ]);

        $user->subscription()->delete();
        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $businessPkg->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $this->assertEquals(5, $user->whatsappDeviceLimit());
        $this->assertFalse($user->hasReachedWhatsappDeviceLimit());
    }

    /**
     * Test reconnecting a disconnected device.
     */
    public function test_reconnect_disconnected_device(): void
    {
        $user = $this->subscriber;
        $device = WhatsappDevice::create([
            'user_id' => $user->id,
            'subscription_id' => $user->activeSubscription()->id,
            'session_name' => 'session_user_' . $user->id . '_001_mock',
            'status' => 'disconnected',
        ]);

        $response = $this->actingAs($user)->post(route('dashboard.devices.reconnect', $device->id));
        $response->assertRedirect(route('dashboard.devices.connect', $device->id));

        $device->refresh();
        $this->assertEquals('connecting', $device->status);
    }

    /**
     * Test requesting a pairing code normalizes phone numbers and rejects invalid input.
     */
    public function test_request_pairing_code_normalizes_phone_and_validates_input(): void
    {
        $user = $this->subscriber;
        $device = WhatsappDevice::create([
            'user_id' => $user->id,
            'subscription_id' => $user->activeSubscription()->id,
            'session_name' => 'session_user_' . $user->id . '_001_mock',
            'status' => 'connecting',
        ]);

        // Invalid short phone returns 422
        $invalidResp = $this->actingAs($user)->postJson(
            route('dashboard.devices.connect.pairing-code', $device->id),
            ['phone' => '123']
        );
        $invalidResp->assertStatus(422)
            ->assertJson(['success' => false]);

        // Local 08... or accidental 6208... normalizes to 628...
        $validResp = $this->actingAs($user)->postJson(
            route('dashboard.devices.connect.pairing-code', $device->id),
            ['phone' => '620812-3456-7890']
        );
        $validResp->assertStatus(200)
            ->assertJson([
                'success' => true,
                'code' => 'NEXA-1234',
                'phone' => '6281234567890',
            ]);
    }
}
