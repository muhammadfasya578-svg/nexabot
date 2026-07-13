<?php

namespace Tests\Unit;

use App\Models\AIConversation;
use App\Models\AISetting;
use App\Models\Conversation;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserAIConnection;
use App\Services\AI\AIResponseService;
use App\Services\AI\Providers\BYOKProviderManager;
use App\Services\AI\Providers\GeminiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AIResponseServiceFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_response_passes_image_url_when_user_message_is_placeholder(): void
    {
        $package = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        $user = User::create([
            'name' => 'Placeholder User',
            'email' => 'placeholder@example.com',
            'google_id' => 'placeholder-user',
            'status' => 'active',
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $aiSetting = AISetting::create([
            'user_id' => $user->id,
            'bot_name' => 'NexaBot AI',
            'language' => 'indonesian',
            'system_prompt' => 'Be helpful.',
            'temperature' => 0.7,
            'max_tokens' => 300,
            'fallback_message' => 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut.',
            'is_enabled' => true,
        ]);

        $device = \App\Models\WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'session-placeholder-test',
            'phone_number' => '628222222222',
            'status' => 'connected',
        ]);

        $contact = \App\Models\Contact::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'phone_number' => '628333333333',
            'name' => 'Placeholder Contact',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'contact_id' => $contact->id,
            'last_message' => 'Halo',
        ]);

        $provider = new class extends GeminiProvider {
            public string $capturedSystemPrompt = '';
            public ?string $capturedImageUrl = null;

            public function isAvailable(): bool
            {
                return true;
            }

            public function generateResponse(
                string $systemPrompt,
                array $messageHistory,
                string $userMessage,
                float $temperature = 0.7,
                int $maxTokens = 300,
                ?string $imageUrl = null
            ): array {
                $this->capturedSystemPrompt = $systemPrompt;
                $this->capturedImageUrl = $imageUrl;

                return [
                    'content' => 'Placeholder reply',
                    'input_tokens' => 1,
                    'output_tokens' => 1,
                    'total_tokens' => 2,
                    'model' => 'gemini-1.5-flash',
                ];
            }
        };

        $service = new AIResponseService();
        $reflection = new \ReflectionClass($service);
        $providerProperty = $reflection->getProperty('fallbackProvider');
        $providerProperty->setAccessible(true);
        $providerProperty->setValue($service, $provider);

        $result = $service->generateResponse(
            $user,
            $conversation,
            '[Customer mengirim gambar]',
            'https://example.com/image.jpg',
            'auto_reply'
        );

        $this->assertSame('success', $result['status']);
        $this->assertSame('Placeholder reply', $result['response']);
        $this->assertSame('https://example.com/image.jpg', $provider->capturedImageUrl);
        $this->assertStringContainsString('menganalisis gambar', $provider->capturedSystemPrompt);
    }

    public function test_generate_response_falls_back_to_default_gemini_when_active_provider_is_rate_limited(): void
    {
        $package = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        $user = User::create([
            'name' => 'Fallback User',
            'email' => 'fallback@example.com',
            'google_id' => 'fallback-user',
            'status' => 'active',
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $connection = new UserAIConnection([
            'user_id' => $user->id,
            'provider' => 'groq',
            'selected_model' => 'llama-3.1-8b-instant',
            'status' => 'active',
        ]);
        $connection->api_key = 'test-key';
        $connection->save();

        $aiSetting = AISetting::create([
            'user_id' => $user->id,
            'active_connection_id' => $connection->id,
            'bot_name' => 'NexaBot AI',
            'language' => 'indonesian',
            'system_prompt' => 'Be helpful.',
            'temperature' => 0.7,
            'max_tokens' => 300,
            'fallback_message' => 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut. Silakan hubungi admin.',
            'is_enabled' => true,
        ]);

        $device = \App\Models\WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'session-test-fallback',
            'phone_number' => '628111111111',
            'status' => 'connected',
        ]);

        $contact = \App\Models\Contact::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'phone_number' => '628999999999',
            'name' => 'Fallback Contact',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'contact_id' => $contact->id,
            'last_message' => 'Halo',
        ]);

        $driver = Mockery::mock(\App\Services\AI\Providers\BYOK\BYOKDriverInterface::class);
        $driver->shouldReceive('generateResponse')
            ->once()
            ->andThrow(new \Exception('Quota Exceeded or rate limited'));

        $fallbackProvider = new class extends GeminiProvider {
            public function isAvailable(): bool
            {
                return true;
            }

            public function generateResponse(
                string $systemPrompt,
                array $messageHistory,
                string $userMessage,
                float $temperature = 0.7,
                int $maxTokens = 300,
                ?string $imageUrl = null
            ): array {
                return [
                    'content' => 'Fallback answer from Gemini',
                    'input_tokens' => 5,
                    'output_tokens' => 8,
                    'total_tokens' => 13,
                    'model' => 'gemini-1.5-flash',
                ];
            }
        };

        $this->mock(BYOKProviderManager::class, function ($mock) use ($driver) {
            $mock->shouldReceive('makeDriverInstance')->once()->andReturn($driver);
        });

        $service = new AIResponseService();
        $reflection = new \ReflectionClass($service);
        $providerProperty = $reflection->getProperty('fallbackProvider');
        $providerProperty->setAccessible(true);
        $providerProperty->setValue($service, $fallbackProvider);

        $result = $service->generateResponse($user, $conversation, 'Halo', null, 'auto_reply');

        $this->assertSame('success', $result['status']);
        $this->assertSame('Fallback answer from Gemini', $result['response']);
    }

    public function test_update_session_state_extracts_city_and_pawn_shop(): void
    {
        $package = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        $user = User::create([
            'name' => 'State User',
            'email' => 'state@example.com',
            'google_id' => 'state-user',
            'status' => 'active',
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $device = \App\Models\WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'session-state-test',
            'phone_number' => '628555555555',
            'status' => 'connected',
        ]);

        $contact = \App\Models\Contact::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'phone_number' => '628666666666',
            'name' => 'State Contact',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'contact_id' => $contact->id,
            'last_message' => 'Halo',
        ]);

        // 1. Test city extraction
        AIResponseService::updateSessionState($conversation, 'saya mau tebus emas di batang');
        $this->assertSame('Batang', $conversation->current_city);

        // 2. Test pawn shop extraction
        AIResponseService::updateSessionState($conversation, 'barangnya digadaikan di pegadaian kak');
        $this->assertSame('PEGADAIAN', $conversation->place_of_pawn);

        // 3. Test other pawn shop variation
        AIResponseService::updateSessionState($conversation, 'ada di tempat lainnya');
        $this->assertSame('Tempat Lain', $conversation->place_of_pawn);
    }

    public function test_circuit_breaker_trips_with_dynamic_durations(): void
    {
        $package = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        $user = User::create([
            'name' => 'CB User',
            'email' => 'cb@example.com',
            'google_id' => 'cb-user',
            'status' => 'active',
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $connection = new UserAIConnection([
            'user_id' => $user->id,
            'provider' => 'groq',
            'selected_model' => 'llama-3.1-8b-instant',
            'status' => 'active',
        ]);
        $connection->api_key = 'test-key';
        $connection->save();

        $aiSetting = AISetting::create([
            'user_id' => $user->id,
            'active_connection_id' => $connection->id,
            'bot_name' => 'NexaBot AI',
            'language' => 'indonesian',
            'system_prompt' => 'Be helpful.',
            'temperature' => 0.7,
            'max_tokens' => 300,
            'fallback_message' => 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut.',
            'is_enabled' => true,
        ]);

        $device = \App\Models\WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'session-cb-test',
            'phone_number' => '628777777777',
            'status' => 'connected',
        ]);

        $contact = \App\Models\Contact::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'phone_number' => '628888888888',
            'name' => 'CB Contact',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'contact_id' => $contact->id,
            'last_message' => 'Halo',
        ]);

        $fallbackProvider = new class extends GeminiProvider {
            public function isAvailable(): bool { return true; }
            public function generateResponse(string $sp, array $mh, string $um, float $t = 0.7, int $mt = 300, ?string $iu = null): array {
                return ['content' => 'Fallback response', 'input_tokens' => 1, 'output_tokens' => 1, 'total_tokens' => 2, 'model' => 'gemini-1.5-flash'];
            }
        };

        // Track CB key
        $cbKey = "user_ai_rate_limit_cb:{$user->id}:groq";

        // Case 1: Rate limit error should trip for 5 minutes
        \Illuminate\Support\Carbon::setTestNow(now());
        \Illuminate\Support\Facades\Cache::flush();

        $driver1 = Mockery::mock(\App\Services\AI\Providers\BYOK\BYOKDriverInterface::class);
        $driver1->shouldReceive('generateResponse')->once()->andThrow(new \Exception('[rate_limit] Rate limit exceeded'));

        $driver2 = Mockery::mock(\App\Services\AI\Providers\BYOK\BYOKDriverInterface::class);
        $driver2->shouldReceive('generateResponse')->once()->andThrow(new \Exception('[infra_error] Gateway timeout'));

        $this->mock(BYOKProviderManager::class, function ($mock) use ($driver1, $driver2) {
            $mock->shouldReceive('makeDriverInstance')->andReturn($driver1, $driver2);
        });

        $service = new AIResponseService();
        $ref = new \ReflectionClass($service);
        $prop = $ref->getProperty('fallbackProvider');
        $prop->setAccessible(true);
        $prop->setValue($service, $fallbackProvider);

        $service->generateResponse($user, $conversation, 'Halo', null, 'auto_reply');

        $this->assertTrue(\Illuminate\Support\Facades\Cache::has($cbKey));
        
        // Carbon travel 4 mins -> should still be active
        $this->travel(4)->minutes();
        $this->assertTrue(\Illuminate\Support\Facades\Cache::has($cbKey));

        // Carbon travel to 6 mins total -> should be expired
        $this->travel(2)->minutes();
        $this->assertFalse(\Illuminate\Support\Facades\Cache::has($cbKey));

        // Case 2: Infra error should trip for only 1 minute
        \Illuminate\Support\Carbon::setTestNow(now());
        \Illuminate\Support\Facades\Cache::flush();

        $service->generateResponse($user, $conversation, 'Halo', null, 'auto_reply');

        $this->assertTrue(\Illuminate\Support\Facades\Cache::has($cbKey));

        // Carbon travel 30 seconds -> should still be active
        $this->travel(30)->seconds();
        $this->assertTrue(\Illuminate\Support\Facades\Cache::has($cbKey));

        // Carbon travel 1.5 minutes total -> should be expired
        $this->travel(1)->minutes();
        $this->assertFalse(\Illuminate\Support\Facades\Cache::has($cbKey));

        // Restore time
        $this->travelBack();
    }

    public function test_session_state_injected_to_system_prompt(): void
    {
        $package = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        $user = User::create([
            'name' => 'Prompt User',
            'email' => 'prompt@example.com',
            'google_id' => 'prompt-user',
            'status' => 'active',
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $aiSetting = AISetting::create([
            'user_id' => $user->id,
            'bot_name' => 'NexaBot AI',
            'language' => 'indonesian',
            'system_prompt' => 'Be helpful.',
            'temperature' => 0.7,
            'max_tokens' => 300,
            'fallback_message' => 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut.',
            'is_enabled' => true,
        ]);

        $device = \App\Models\WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'session-prompt-test',
            'phone_number' => '628999999999',
            'status' => 'connected',
        ]);

        $contact = \App\Models\Contact::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'phone_number' => '628000000000',
            'name' => 'Prompt Contact',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'contact_id' => $contact->id,
            'last_message' => 'Halo',
            'current_city' => 'Batang',
            'place_of_pawn' => 'PEGADAIAN',
        ]);

        $context = new \stdClass();
        $context->capturedSystemPrompt = '';

        $fallbackProvider = new class($context) extends GeminiProvider {
            public $context;
            public function __construct($context) {
                $this->context = $context;
            }
            public function isAvailable(): bool { return true; }
            public function generateResponse(string $sp, array $mh, string $um, float $t = 0.7, int $mt = 300, ?string $iu = null): array {
                $this->context->capturedSystemPrompt = $sp;
                return ['content' => 'Injected answer', 'input_tokens' => 1, 'output_tokens' => 1, 'total_tokens' => 2, 'model' => 'gemini-1.5-flash'];
            }
        };

        $service = new AIResponseService();
        $ref = new \ReflectionClass($service);
        $prop = $ref->getProperty('fallbackProvider');
        $prop->setAccessible(true);
        $prop->setValue($service, $fallbackProvider);

        $result = $service->generateResponse($user, $conversation, 'Halo', null, 'auto_reply');

        $this->assertSame('success', $result['status']);
        $this->assertSame('Injected answer', $result['response']);
        
        // Assert that state information is present in the prompt
        $this->assertStringContainsString('Current City: Batang', $context->capturedSystemPrompt);
        $this->assertStringContainsString('Place of Pawn: PEGADAIAN', $context->capturedSystemPrompt);
        $this->assertStringContainsString('[CRITICAL STATE DIRECTIVE]', $context->capturedSystemPrompt);
        $this->assertStringContainsString('Customer\'s current city is already KNOWN and CONFIRMED as: Batang', $context->capturedSystemPrompt);
        $this->assertStringContainsString('Customer\'s pawn location/shop is already KNOWN and CONFIRMED as: PEGADAIAN', $context->capturedSystemPrompt);
    }

    public function test_generate_response_throws_exception_when_monthly_token_limit_reached_on_ai_included_packages(): void
    {
        $package = Package::create([
            'name' => 'Pro + AI',
            'slug' => 'pro-ai',
            'description' => 'Pro + AI package',
            'price' => 249000,
            'features' => json_encode(['whatsapp_limit' => 1]),
        ]);

        $user = User::create([
            'name' => 'AI Included User',
            'email' => 'ai_inc@example.com',
            'google_id' => 'ai-inc-user',
            'status' => 'active',
        ]);

        $sub = Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now()->subDays(5),
            'expired_at' => now()->addMonth(),
        ]);

        $aiSetting = AISetting::create([
            'user_id' => $user->id,
            'bot_name' => 'NexaBot AI',
            'language' => 'indonesian',
            'system_prompt' => 'Be helpful.',
            'temperature' => 0.7,
            'max_tokens' => 300,
            'fallback_message' => 'Fallback message.',
            'is_enabled' => true,
        ]);

        $device = \App\Models\WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'session-ai-inc',
            'phone_number' => '628999999991',
            'status' => 'connected',
        ]);

        $contact = \App\Models\Contact::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'phone_number' => '628000000001',
            'name' => 'AI Inc Contact',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'contact_id' => $contact->id,
            'last_message' => 'Halo',
        ]);

        // Insert logs below limit
        \App\Models\AIUsageLog::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'conversation_id' => $conversation->id,
            'request_type' => 'auto_reply',
            'input_tokens' => 5000000,
            'output_tokens' => 4000000,
            'total_tokens' => 9000000,
            'response_time_ms' => 100,
            'status' => 'success',
        ]);

        $fallbackProvider = new class extends GeminiProvider {
            public function isAvailable(): bool { return true; }
            public function generateResponse(string $sp, array $mh, string $um, float $t = 0.7, int $mt = 300, ?string $iu = null): array {
                return ['content' => 'Standard response', 'input_tokens' => 1, 'output_tokens' => 1, 'total_tokens' => 2, 'model' => 'gemini-1.5-flash'];
            }
        };

        $service = new AIResponseService();
        $ref = new \ReflectionClass($service);
        $prop = $ref->getProperty('fallbackProvider');
        $prop->setAccessible(true);
        $prop->setValue($service, $fallbackProvider);

        // 1. Should succeed since tokens used (9M) < limit (10M)
        $result = $service->generateResponse($user, $conversation, 'Halo', null, 'auto_reply');
        $this->assertSame('success', $result['status']);

        // 2. Add more logs to exceed limit
        \App\Models\AIUsageLog::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'conversation_id' => $conversation->id,
            'request_type' => 'auto_reply',
            'input_tokens' => 1000000,
            'output_tokens' => 50000,
            'total_tokens' => 1050000, // Total now 10,050,000 + 2 (from previous response) = exceeds 10M
            'response_time_ms' => 100,
            'status' => 'success',
        ]);

        // 3. Should throw exception now
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Monthly AI token quota limit reached');

        $service->generateResponse($user, $conversation, 'Halo', null, 'auto_reply');
    }

    public function test_generate_suggestions_returns_three_options(): void
    {
        $package = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 5]),
        ]);

        $user = User::create([
            'name' => 'Suggestion User',
            'email' => 'suggest@example.com',
            'google_id' => 'suggest-user',
            'status' => 'active',
        ]);

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $aiSetting = AISetting::create([
            'user_id' => $user->id,
            'bot_name' => 'NexaBot AI',
            'language' => 'indonesian',
            'system_prompt' => 'Be helpful.',
            'temperature' => 0.7,
            'max_tokens' => 300,
            'fallback_message' => 'Maaf.',
            'is_enabled' => true,
        ]);

        $device = \App\Models\WhatsappDevice::create([
            'user_id' => $user->id,
            'session_name' => 'session-suggest-test',
            'phone_number' => '628222222222',
            'status' => 'connected',
        ]);

        $contact = \App\Models\Contact::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'phone_number' => '628333333333',
            'name' => 'Suggest Contact',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'contact_id' => $contact->id,
            'last_message' => 'Halo',
        ]);

        $fallbackProvider = new class extends GeminiProvider {
            public function isAvailable(): bool
            {
                return true;
            }

            public function generateResponse(
                string $systemPrompt,
                array $messageHistory,
                string $userMessage,
                float $temperature = 0.7,
                int $maxTokens = 300,
                ?string $imageUrl = null
            ): array {
                return [
                    'content' => '["Balasan 1", "Balasan 2", "Balasan 3"]',
                    'input_tokens' => 1,
                    'output_tokens' => 1,
                    'total_tokens' => 2,
                    'model' => 'gemini-1.5-flash',
                ];
            }
        };

        $service = new AIResponseService();
        $reflection = new \ReflectionClass($service);
        $providerProperty = $reflection->getProperty('fallbackProvider');
        $providerProperty->setAccessible(true);
        $providerProperty->setValue($service, $fallbackProvider);

        $result = $service->generateSuggestions($user, $conversation);

        $this->assertCount(3, $result);
        $this->assertSame('Balasan 1', $result[0]);
        $this->assertSame('Balasan 2', $result[1]);
        $this->assertSame('Balasan 3', $result[2]);
    }
}
