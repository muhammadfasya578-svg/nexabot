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
            'name' => 'Professional',
            'slug' => 'professional',
            'description' => 'Professional package',
            'price' => 200000,
            'features' => json_encode(['whatsapp_limit' => 2]),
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
                'pipeline_name',
                'pipeline_color',
            ]
        ]);
    }

    /**
     * Test live monitor pipeline filtering.
     */
    public function test_subscriber_can_filter_live_monitor_by_pipeline(): void
    {
        // Query AJAX request with a specific lead_status_id filter
        // In subscriber context, this should trigger default pipeline creation if empty
        $pipelines = \App\Models\LeadStatus::where('user_id', $this->subscriber->id)->get();
        if ($pipelines->isEmpty()) {
            \App\Models\LeadStatus::initializeDefaultPipeline($this->subscriber->id);
            $pipelines = \App\Models\LeadStatus::where('user_id', $this->subscriber->id)->get();
        }

        $targetStatus = $pipelines->first();

        // Query monitor with demo data (which has lead_status_id mapped to the first status)
        $response = $this->actingAs($this->subscriber)
            ->get(route('dashboard.live-monitor', [
                'demo' => '1',
                'lead_status_id' => $targetStatus->id
            ]), ['HTTP_X-Requested-With' => 'XMLHttpRequest']);

        $response->assertStatus(200);
        $data = $response->json();
        
        // Assert that at least Budi Santoso (id 101) is returned
        $this->assertNotEmpty($data);
        foreach ($data as $item) {
            $this->assertEquals($targetStatus->id, $item['lead_status_id']);
            $this->assertEquals($targetStatus->name, $item['pipeline_name']);
        }
    }

    /**
     * Test live monitor CSV export.
     */
    public function test_subscriber_can_export_live_monitor_data(): void
    {
        $response = $this->actingAs($this->subscriber)
            ->get(route('dashboard.live-monitor.export', ['demo' => '1']));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertHeader('content-disposition', 'attachment; filename=live-monitor-export-' . now()->format('YmdHi') . '.csv');

        $content = $response->streamedContent();
        $this->assertStringContainsString('customer_name,phone_number,status,agent,lead_status,device_name', $content);
        $this->assertStringContainsString('Budi Santoso', $content);
    }

    /**
     * Test live monitor Excel (XLSX) export.
     */
    public function test_subscriber_can_export_live_monitor_excel_data(): void
    {
        $response = $this->actingAs($this->subscriber)
            ->get(route('dashboard.live-monitor.export', ['demo' => '1', 'format' => 'xlsx']));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->assertHeader('content-disposition', 'attachment; filename=live-monitor-export-' . now()->format('YmdHi') . '.xlsx');
    }
}
