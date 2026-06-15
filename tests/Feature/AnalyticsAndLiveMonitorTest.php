<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsAndLiveMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected User $subscriber;
    protected User $nonSubscriber;
    protected Package $basicPackage;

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
    public function test_guest_cannot_access_analytics_or_live_monitor(): void
    {
        $responseAnalytics = $this->get(route('dashboard.analytics'));
        $responseAnalytics->assertRedirect('/login');

        $responseMonitor = $this->get(route('dashboard.live-monitor'));
        $responseMonitor->assertRedirect('/login');
    }

    /**
     * Test non-subscriber redirected or shown placeholder.
     */
    public function test_non_subscriber_cannot_access_analytics_or_live_monitor(): void
    {
        $responseAnalytics = $this->actingAs($this->nonSubscriber)->get(route('dashboard.analytics'));
        $responseAnalytics->assertStatus(200);
        $responseAnalytics->assertViewIs('dashboard.subscription_expired');

        $responseMonitor = $this->actingAs($this->nonSubscriber)->get(route('dashboard.live-monitor'));
        $responseMonitor->assertStatus(200);
        $responseMonitor->assertViewIs('dashboard.subscription_expired');
    }

    /**
     * Test subscriber can access analytics and live monitor.
     */
    public function test_subscriber_can_access_analytics_and_live_monitor(): void
    {
        $responseAnalytics = $this->actingAs($this->subscriber)->get(route('dashboard.analytics'));
        $responseAnalytics->assertStatus(200);
        $responseAnalytics->assertViewIs('dashboard.analytics.index');

        $responseMonitor = $this->actingAs($this->subscriber)->get(route('dashboard.live-monitor'));
        $responseMonitor->assertStatus(200);
        $responseMonitor->assertViewIs('dashboard.live-monitor.index');
    }

    /**
     * Test live monitor AJAX requests.
     */
    public function test_subscriber_can_query_live_monitor_via_ajax(): void
    {
        $response = $this->actingAs($this->subscriber)
            ->get(route('dashboard.live-monitor'), ['HTTP_X-Requested-With' => 'XMLHttpRequest']);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            '*' => [
                'id',
                'customer_name',
                'phone_number',
                'status',
                'last_active_raw',
                'last_active_human',
                'agent',
                'device_name',
            ]
        ]);
    }
}
