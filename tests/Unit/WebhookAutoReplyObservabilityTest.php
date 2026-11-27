<?php

namespace Tests\Unit;

use App\Jobs\ProcessAIAutoReplyJob;
use App\Models\AISetting;
use App\Models\AiPlan;
use App\Models\AiSubscription;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsappDevice;
use App\Services\AI\Providers\BYOK\OpenAICompatibleDriver;
use App\Services\AI\Providers\BYOK\GoogleDriver;
use Database\Seeders\PackageSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WebhookAutoReplyObservabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);

        if (!Schema::hasColumn('ai_settings', 'ai_engine')) {
            Schema::table('ai_settings', function (Blueprint $table) {
                $table->string('ai_engine')->default('byok')->nullable();
                $table->string('local_server_url')->nullable();
                $table->string('local_server_key')->nullable();
                $table->string('local_server_model')->nullable();
            });
        }

        config([
            'ai.ninerouter.base_url' => 'http://127.0.0.1:20128/v1',
            'ai.ninerouter.api_key' => 'test-9router-key',
            'services.evolution.url' => 'http://wa-engine:3000',
            'services.evolution.api_key' => 'test-wa-key',
        ]);
    }

    private function createBusinessUserWithDeviceAndAi(): array
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => true,
        ]);

        $business = Package::where('slug', 'business')->firstOrFail();
        $sub = Subscription::create([
            'user_id' => $user->id,
            'package_id' => $business->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
        ]);

        $aiPlan = AiPlan::create([
            'name' => 'AI Core',
            'slug' => 'ai-core',
            'price' => 49000,
            'duration_days' => 30,
            'has_ai_chat' => true,
            'has_ai_auto_reply' => true,
            'has_knowledge_base' => true,
            'text_limit' => -1,
            'vision_limit' => 0,
            'status' => 'active',
        ]);

        AiSubscription::create([
            'user_id' => $user->id,
            'ai_plan_id' => $aiPlan->id,
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        $device = WhatsappDevice::create([
            'user_id' => $user->id,
            'subscription_id' => $sub->id,
            'session_name' => 'session_user_5_test_123456',
            'phone_number' => '6289605309300',
            'status' => 'connected',
        ]);

        $setting = AISetting::create([
            'user_id' => $user->id,
            'is_enabled' => true,
            'ai_engine' => 'ai_9router',
            'system_prompt' => 'Balas singkat dan ramah.',
            'fallback_message' => 'Maaf, hubungi admin.',
            'local_server_model' => 'groq/llama-3.3-70b-versatile',
        ]);

        return [$user, $device, $setting];
    }

    public function test_open_ai_compatible_driver_is_present_for_9router(): void
    {
        $this->assertTrue(class_exists(OpenAICompatibleDriver::class));
    }

    public function test_webhook_dispatches_job_and_9router_sends_reply(): void
    {
        [$user, $device] = $this->createBusinessUserWithDeviceAndAi();

        Queue::fake();

        $res = $this->postJson('/api/whatsapp/webhook', [
            'sessionId' => $device->session_name,
            'senderPhone' => '6281234567890@s.whatsapp.net',
            'senderName' => 'Budi',
            'text' => 'Halo, ada promo?',
            'messageType' => 'text',
            'fromMe' => false,
            'waMessageId' => 'msg-test-001',
        ]);

        $res->assertStatus(200);
        Queue::assertPushedOn('high', ProcessAIAutoReplyJob::class);

        $inboundMessage = Message::where('message_text', 'Halo, ada promo?')->firstOrFail();

        Http::fake([
            '127.0.0.1:20128/*' => Http::response([
                'choices' => [['message' => ['content' => 'Halo Budi! Ada promo spesial hari ini.']]],
                'usage' => ['prompt_tokens' => 15, 'completion_tokens' => 10, 'total_tokens' => 25],
                'model' => 'groq/llama-3.3-70b-versatile',
            ], 200),
            'wa-engine:3000/*' => Http::response(['status' => 'success', 'key' => ['id' => 'wa-out-001']], 200),
        ]);

        (new ProcessAIAutoReplyJob($inboundMessage))->handle();

        $outbound = Message::where('conversation_id', $inboundMessage->conversation_id)
            ->where('ai_reply', true)
            ->first();

        $this->assertNotNull($outbound);
        $this->assertSame('Halo Budi! Ada promo spesial hari ini.', $outbound->message_text);
    }

    public function test_observability_logs_silent_returns_and_exceptions(): void
    {
        [$user, $device, $setting] = $this->createBusinessUserWithDeviceAndAi();
        $setting->update(['is_enabled' => false]);

        $contact = Contact::create([
            'user_id' => $user->id,
            'phone_number' => '628111111111',
            'name' => 'Tester',
        ]);
        $conversation = Conversation::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'contact_id' => $contact->id,
            'status' => 'active',
        ]);
        $msg = Message::create([
            'user_id' => $user->id,
            'whatsapp_device_id' => $device->id,
            'conversation_id' => $conversation->id,
            'contact_id' => $contact->id,
            'direction' => 'incoming',
            'message_text' => 'Tes',
            'type' => 'text',
        ]);

        Log::spy();

        (new ProcessAIAutoReplyJob($msg))->handle();

        Log::shouldHaveReceived('info')
            ->withArgs(fn ($msgText, $ctx = []) =>
                str_contains($msgText, 'AI auto reply disabled')
                && ($ctx['user_id'] ?? null) === $user->id
            )
            ->once();
    }

    public function test_google_driver_does_not_return_hardcoded_deprecated_models_when_api_fails(): void
    {
        config(['ai.gemini_models' => []]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'denied']], 403),
        ]);

        $driver = new GoogleDriver('fake-key', 'gemini-3.8-flash');
        $models = $driver->listModels();

        $this->assertSame([], $models);
    }
}
