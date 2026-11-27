<?php

namespace Tests\Unit;

use App\Jobs\ExecuteWorkflowJob;
use App\Jobs\ProcessBroadcastScheduleJob;
use App\Jobs\SendBroadcastJob;
use App\Models\Automation;
use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\Contact;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsappDevice;
use App\Services\Broadcast\BroadcastService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BroadcastFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    private function createUserWithPackage(string $slug): array
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => true,
        ]);

        $pkg = Package::where('slug', $slug)->firstOrFail();
        $sub = Subscription::create([
            'user_id' => $user->id,
            'package_id' => $pkg->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
        ]);

        return [$user, $sub];
    }

    public function test_all_job_classes_load_and_broadcast_jobs_use_broadcast_queue(): void
    {
        foreach (glob(app_path('Jobs/*.php')) as $file) {
            $class = 'App\\Jobs\\' . basename($file, '.php');
            $this->assertTrue(class_exists($class), "Failed loading {$class}");
        }

        $broadcast = new Broadcast(['user_id' => 1]);
        $recipient = new BroadcastRecipient(['broadcast_id' => 1]);
        $sendJob = new SendBroadcastJob($broadcast, $recipient);
        $schedJob = new ProcessBroadcastScheduleJob($broadcast);
        $wfJob = new ExecuteWorkflowJob(new Automation(), 'message_received', []);

        $this->assertSame('broadcast', $sendJob->queue);
        $this->assertSame('broadcast', $schedJob->queue);
        $this->assertSame('default', $wfJob->queue);
    }

    public function test_monthly_usage_only_counts_queued_sending_sent_and_no_double_count(): void
    {
        [$proUser, $sub] = $this->createUserWithPackage('pro');
        $device = WhatsappDevice::create([
            'user_id' => $proUser->id,
            'subscription_id' => $sub->id,
            'session_name' => 'sess_pro_1',
            'phone_number' => '628111111111',
            'status' => 'connected',
        ]);

        // Draft, cancelled, failed should NOT be counted
        foreach (['draft' => 500, 'cancelled' => 500, 'failed' => 500] as $status => $count) {
            Broadcast::create([
                'user_id' => $proUser->id,
                'device_id' => $device->id,
                'campaign_name' => $status,
                'message_type' => 'text',
                'message_content' => 'Hi',
                'recipient_selection_type' => 'all',
                'total_recipients' => $count,
                'status' => $status,
            ]);
        }

        $sentBroadcast = Broadcast::create([
            'user_id' => $proUser->id,
            'device_id' => $device->id,
            'campaign_name' => 'sent-1',
            'message_type' => 'text',
            'message_content' => 'Hi',
            'recipient_selection_type' => 'all',
            'total_recipients' => 600,
            'status' => 'sent',
        ]);

        $service = app(BroadcastService::class);
        $this->assertSame(600, $service->getMonthlyUsage($proUser->id));
        // Should NOT double-count 600 + 600 > 1000
        $this->assertFalse($sentBroadcast->isLockedByPackage());
        $this->assertTrue($service->canSendBroadcast($proUser->id, 400));
        $this->assertFalse($service->canSendBroadcast($proUser->id, 401));
    }

    public function test_store_rejects_other_tenant_device_and_disconnected_device(): void
    {
        [$proUser, $sub] = $this->createUserWithPackage('pro');
        [$otherUser, $otherSub] = $this->createUserWithPackage('pro');

        $otherDevice = WhatsappDevice::create([
            'user_id' => $otherUser->id,
            'subscription_id' => $otherSub->id,
            'session_name' => 'sess_other',
            'phone_number' => '628222222222',
            'status' => 'connected',
        ]);

        $disconnectedDevice = WhatsappDevice::create([
            'user_id' => $proUser->id,
            'subscription_id' => $sub->id,
            'session_name' => 'sess_disc',
            'phone_number' => '628333333333',
            'status' => 'disconnected',
        ]);

        Contact::create([
            'user_id' => $proUser->id,
            'phone_number' => '628999999999',
            'name' => 'Lead 1',
        ]);

        $this->actingAs($proUser)
            ->postJson(route('dashboard.broadcast.store'), [
                'campaign_name' => 'Test Cross Tenant',
                'device_id' => $otherDevice->id,
                'message_content' => 'Halo',
                'recipient_selection_type' => 'all',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['device_id']);

        $this->actingAs($proUser)
            ->postJson(route('dashboard.broadcast.store'), [
                'campaign_name' => 'Test Disconnected',
                'device_id' => $disconnectedDevice->id,
                'message_content' => 'Halo',
                'recipient_selection_type' => 'all',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['device_id']);
    }

    public function test_basic_locked_and_enterprise_passes_broadcast_and_ai_generate(): void
    {
        [$basicUser] = $this->createUserWithPackage('basic');
        [$proNoAiUser] = $this->createUserWithPackage('pro');
        [$enterpriseUser] = $this->createUserWithPackage('enterprise');

        $this->assertFalse(app(BroadcastService::class)->canSendBroadcast($basicUser->id, 1));
        $this->actingAs($basicUser)
            ->get(route('dashboard.broadcast.index'))
            ->assertSee('WhatsApp Broadcast Campaign');

        // Pro without AI add-on passes broadcast middleware, blocked by hasActiveAi in aiGenerate (403)
        $this->actingAs($proNoAiUser)
            ->postJson(route('dashboard.broadcast.ai-generate'), ['prompt' => 'Buat promo'])
            ->assertStatus(403);

        $this->assertTrue(app(BroadcastService::class)->canSendBroadcast($enterpriseUser->id, 50000));
        // Enterprise passes hasActiveAi check in aiGenerate (returns 422 only because ai_setting not enabled yet, not 403)
        $this->actingAs($enterpriseUser)
            ->postJson(route('dashboard.broadcast.ai-generate'), ['prompt' => 'Buat promo'])
            ->assertStatus(422);
    }
}
