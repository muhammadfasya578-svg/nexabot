<?php

namespace Tests\Unit;

use App\Jobs\SendBroadcastJob;
use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\BroadcastSetting;
use App\Models\Contact;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsappDevice;
use App\Services\Broadcast\BroadcastService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BroadcastSettingsTest extends TestCase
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

        $device = WhatsappDevice::create([
            'user_id' => $user->id,
            'subscription_id' => $sub->id,
            'session_name' => 'sess_' . $slug . '_' . $user->id,
            'phone_number' => '628111' . str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
            'status' => 'connected',
        ]);

        return [$user, $sub, $device];
    }

    public function test_delay_below_5_is_rejected_by_form_request_and_store(): void
    {
        [$proUser, $sub, $device] = $this->createUserWithPackage('pro');

        $this->actingAs($proUser)
            ->putJson(route('dashboard.broadcast.settings.update'), [
                'send_delay_seconds' => 3,
                'daily_limit_per_device' => 200,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['send_delay_seconds']);

        $this->actingAs($proUser)
            ->postJson(route('dashboard.broadcast.store'), [
                'campaign_name' => 'Test Delay',
                'device_id' => $device->id,
                'message_content' => 'Halo',
                'recipient_selection_type' => 'all',
                'send_delay_seconds' => 2,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['send_delay_seconds']);
    }

    public function test_batch_fields_removed_from_ui_and_estimate_matches_27_minutes_for_200_recipients(): void
    {
        [$proUser] = $this->createUserWithPackage('pro');

        $response = $this->actingAs($proUser)->get(route('dashboard.broadcast.create'));
        $response->assertStatus(200);
        $response->assertDontSee('batch_size');
        $response->assertDontSee('batch_rest_minutes');
        $response->assertSee('200 penerima ≈ 27 menit');
    }

    public function test_missing_setting_uses_default_8_seconds_and_enforces_min_5_on_legacy_3s(): void
    {
        [$proUser, $sub, $device] = $this->createUserWithPackage('pro');

        $setting = BroadcastSetting::forOwner($proUser);
        $this->assertSame(8, $setting->effectiveDelaySeconds());
        $this->assertSame(200, $setting->daily_limit_per_device);

        // With explicit setting = 5 and legacy broadcast message_delay = 3, sendNow enforces >= 5s
        BroadcastSetting::create([
            'user_id' => $proUser->id,
            'send_delay_seconds' => 5,
            'jitter_enabled' => false,
            'daily_limit_per_device' => 200,
        ]);

        $broadcast = Broadcast::create([
            'user_id' => $proUser->id,
            'device_id' => $device->id,
            'campaign_name' => 'Legacy 3s',
            'message_type' => 'text',
            'message_content' => 'Hi',
            'recipient_selection_type' => 'all',
            'total_recipients' => 3,
            'message_delay' => 3,
            'status' => 'draft',
        ]);

        for ($i = 1; $i <= 3; $i++) {
            BroadcastRecipient::create([
                'broadcast_id' => $broadcast->id,
                'phone_number' => '6281200000' . $i,
                'status' => 'pending',
            ]);
        }

        Queue::fake();
        $this->travelTo(now()->startOfMinute());

        app(BroadcastService::class)->sendNow($broadcast);

        $pushed = Queue::pushed(SendBroadcastJob::class);
        $this->assertCount(3, $pushed);

        $delays = $pushed->map(fn ($job) => (int) now()->diffInSeconds($job->delay, false))->values()->all();
        $this->assertSame([0, 5, 10], $delays);
    }

    public function test_daily_limit_rejects_exceeding_and_preserves_remaining_quota(): void
    {
        [$proUser, $sub, $device] = $this->createUserWithPackage('pro');

        BroadcastSetting::create([
            'user_id' => $proUser->id,
            'send_delay_seconds' => 8,
            'daily_limit_per_device' => 3,
        ]);

        // Already used 2 today
        $prev = Broadcast::create([
            'user_id' => $proUser->id,
            'device_id' => $device->id,
            'campaign_name' => 'Earlier',
            'message_type' => 'text',
            'message_content' => 'Hi',
            'recipient_selection_type' => 'all',
            'total_recipients' => 2,
            'status' => 'sent',
        ]);
        BroadcastRecipient::create(['broadcast_id' => $prev->id, 'phone_number' => '628101', 'status' => 'delivered']);
        BroadcastRecipient::create(['broadcast_id' => $prev->id, 'phone_number' => '628102', 'status' => 'delivered']);

        Contact::create(['user_id' => $proUser->id, 'phone_number' => '628201', 'name' => 'C1']);
        Contact::create(['user_id' => $proUser->id, 'phone_number' => '628202', 'name' => 'C2']);

        $resp = $this->actingAs($proUser)->post(route('dashboard.broadcast.store'), [
            'campaign_name' => 'Exceed Daily',
            'device_id' => $device->id,
            'message_content' => 'Halo',
            'recipient_selection_type' => 'all',
            'send_now' => '1',
        ]);

        $resp->assertSessionHas('error', fn ($msg) => str_contains($msg, 'terpakai 2 dari 3, sisa 1'));
        $this->assertSame(1, Broadcast::where('user_id', $proUser->id)->count());
    }

    public function test_basic_locked_enterprise_passes_and_users_cannot_access_others_settings(): void
    {
        [$basicUser] = $this->createUserWithPackage('basic');
        [$enterpriseUser] = $this->createUserWithPackage('enterprise');
        [$otherPro] = $this->createUserWithPackage('pro');

        // Basic locked
        $this->actingAs($basicUser)
            ->putJson(route('dashboard.broadcast.settings.update'), [
                'send_delay_seconds' => 10,
                'daily_limit_per_device' => 200,
            ])
            ->assertStatus(403);

        // Enterprise passes
        $this->actingAs($enterpriseUser)
            ->putJson(route('dashboard.broadcast.settings.update'), [
                'send_delay_seconds' => 12,
                'jitter_enabled' => true,
                'daily_limit_per_device' => 500,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.send_delay_seconds', 12);

        // Other user reading settings sees default 8, never enterpriseUser's 12
        $this->actingAs($otherPro)
            ->getJson(route('dashboard.broadcast.settings'))
            ->assertStatus(200)
            ->assertJsonPath('data.send_delay_seconds', 8);

        $this->assertDatabaseHas('broadcast_settings', [
            'user_id' => $enterpriseUser->id,
            'send_delay_seconds' => 12,
        ]);
    }

    public function test_sequential_messages_optional_fallback_schedules_in_order_and_counts_daily_per_message(): void
    {
        [$proUser, $sub, $device] = $this->createUserWithPackage('pro');

        Contact::create(['user_id' => $proUser->id, 'phone_number' => '628301', 'name' => 'A']);
        Contact::create(['user_id' => $proUser->id, 'phone_number' => '628302', 'name' => 'B']);

        // Empty message_content_2 falls back to message_content (saved as draft)
        $this->actingAs($proUser)
            ->post(route('dashboard.broadcast.store'), [
                'campaign_name' => 'Optional Msg 2',
                'device_id' => $device->id,
                'message_content' => 'Halo promo!',
                'message_content_2' => '',
                'media_url' => 'https://example.com/img1.png',
                'media_url_2' => 'https://example.com/img2.png',
                'messages_per_recipient' => 2,
                'intra_message_delay_seconds' => 8,
                'recipient_selection_type' => 'all',
            ])
            ->assertRedirect();

        $saved = Broadcast::where('campaign_name', 'Optional Msg 2')->firstOrFail();
        $this->assertSame(['Halo promo!', 'Halo promo!'], $saved->getSequentialMessages());
        $this->assertSame(['https://example.com/img1.png', 'https://example.com/img2.png', null], $saved->getSequentialMediaUrls());

        $resp = $this->actingAs($proUser)->post(route('dashboard.broadcast.store'), [
            'campaign_name' => 'Daily Per Message',
            'device_id' => $device->id,
            'message_content' => 'Pesan 1',
            'message_content_2' => 'Pesan 2',
            'messages_per_recipient' => 2,
            'intra_message_delay_seconds' => 8,
            'daily_limit_per_device' => 3,
            'recipient_selection_type' => 'all',
            'send_now' => '1',
        ]);
        $resp->assertSessionHas('error', fn ($msg) => str_contains($msg, 'terpakai 0 dari 3, sisa 3'));

        BroadcastSetting::where('user_id', $proUser->id)->update([
            'send_delay_seconds' => 8,
            'intra_message_delay_seconds' => 8,
            'daily_limit_per_device' => 10,
        ]);

        $broadcast = Broadcast::create([
            'user_id' => $proUser->id,
            'device_id' => $device->id,
            'campaign_name' => 'Seq 2',
            'message_type' => 'text',
            'message_content' => 'Pesan Pertama',
            'variables' => ['extra_messages' => ['Pesan Kedua']],
            'recipient_selection_type' => 'all',
            'total_recipients' => 2,
            'message_delay' => 8,
            'status' => 'draft',
        ]);
        BroadcastRecipient::create(['broadcast_id' => $broadcast->id, 'phone_number' => '628301', 'status' => 'pending']);
        BroadcastRecipient::create(['broadcast_id' => $broadcast->id, 'phone_number' => '628302', 'status' => 'pending']);

        Queue::fake();
        $this->travelTo(now()->startOfMinute());

        app(BroadcastService::class)->sendNow($broadcast);

        $pushed = Queue::pushed(SendBroadcastJob::class);
        $this->assertCount(4, $pushed);

        $delays = $pushed->map(fn ($job) => (int) now()->diffInSeconds($job->delay, false))->values()->all();
        // R1-M1: 0s, R1-M2 (+8s): 8s, R2-M1 (+8s): 16s, R2-M2 (+8s): 24s
        $this->assertSame([0, 8, 16, 24], $delays);

        // Regression: personalizeContent must not throw "Array to string conversion" when variables holds extra_messages/extra_media_urls
        $broadcast->update([
            'variables' => [
                'extra_messages' => ['Pesan Kedua'],
                'extra_media_urls' => ['https://example.com/img2.png', null],
            ],
        ]);
        $personalized = app(BroadcastService::class)->personalizeContent(
            $broadcast->fresh(),
            ['name' => 'Budi', 'phone' => '628301', 'tag' => 'VIP'],
            'Halo @name (@tag)'
        );
        $this->assertSame('Halo Budi (VIP)', $personalized);

        // Duplicate preserves sequential messages, media, and recipients, and edit/update works
        $duplicate = app(BroadcastService::class)->duplicate($broadcast->fresh());
        $this->assertSame('draft', $duplicate->status);
        $this->assertSame(2, $duplicate->total_recipients);
        $this->assertSame(2, $duplicate->recipients()->count());

        $this->actingAs($proUser)->get(route('dashboard.broadcast.edit', $duplicate->id))
            ->assertOk()
            ->assertSee('floating-ai-popover')
            ->assertSee('Pesan Kedua');

        $this->actingAs($proUser)->put(route('dashboard.broadcast.update', $duplicate->id), [
            'campaign_name' => 'Seq 2 Updated',
            'device_id' => $device->id,
            'message_content' => 'Pesan 1 Baru',
            'message_content_2' => 'Pesan 2 Baru',
            'media_url_2' => 'https://example.com/dup2.png',
            'messages_per_recipient' => 2,
            'send_delay_seconds' => 6,
            'intra_message_delay_seconds' => 7,
            'daily_limit_per_device' => 10,
            'send_now' => '0',
        ])->assertRedirect(route('dashboard.broadcast.show', $duplicate->id));

        $duplicate->refresh();
        $this->assertSame(['Pesan 1 Baru', 'Pesan 2 Baru'], $duplicate->getSequentialMessages());
        $this->assertSame([null, 'https://example.com/dup2.png', null], $duplicate->getSequentialMediaUrls());
    }
}
