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

    public function test_generate_response_ignores_image_url_when_user_message_is_placeholder(): void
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
        $this->assertNull($provider->capturedImageUrl);
        $this->assertStringNotContainsString('Analisis gambar tersebut', $provider->capturedSystemPrompt);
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

        $driver = Mockery::mock();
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

        $byokManager = Mockery::mock('alias:' . BYOKProviderManager::class);
        $byokManager->shouldReceive('makeDriver')->once()->andReturn($driver);

        $service = new AIResponseService();
        $reflection = new \ReflectionClass($service);
        $providerProperty = $reflection->getProperty('fallbackProvider');
        $providerProperty->setAccessible(true);
        $providerProperty->setValue($service, $fallbackProvider);

        $result = $service->generateResponse($user, $conversation, 'Halo', null, 'auto_reply');

        $this->assertSame('success', $result['status']);
        $this->assertSame('Fallback answer from Gemini', $result['response']);
    }
}
