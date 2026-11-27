<?php

namespace Tests\Unit;

use App\Models\AISetting;
use App\Models\AiPlan;
use App\Models\AiSubscription;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserAIConnection;
use App\Services\AI\AIResponseService;
use Database\Seeders\PackageSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RestrictByokProvidersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        config([
            'ai.ninerouter.base_url' => 'http://127.0.0.1:20128/v1',
            'ai.ninerouter.api_key' => 'test-9router-key',
        ]);

        if (!Schema::hasColumn('ai_settings', 'ai_engine')) {
            Schema::table('ai_settings', function (Blueprint $table) {
                $table->string('ai_engine')->default('byok')->nullable();
                $table->string('local_server_url')->nullable();
                $table->string('local_server_key')->nullable();
                $table->string('local_server_model')->nullable();
            });
        }
    }

    private function createProUserWithAi(): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => true,
        ]);

        $pro = Package::where('slug', 'pro')->firstOrFail();
        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $pro->id,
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

        return $user;
    }

    public function test_dropdown_only_lists_gemini_and_openrouter_in_order(): void
    {
        $user = $this->createProUserWithAi();

        $response = $this->actingAs($user)->get(route('dashboard.ai-settings'));
        $response->assertStatus(200);

        $html = $response->getContent();

        // Fallback dropdown only contains google and openrouter in order
        $googleOptPos = strpos($html, '<option value="google">Google AI Studio (Gemini)</option>');
        $openRouterOptPos = strpos($html, '<option value="openrouter">OpenRouter</option>');
        $this->assertNotFalse($googleOptPos);
        $this->assertNotFalse($openRouterOptPos);
        $this->assertLessThan($openRouterOptPos, $googleOptPos);

        foreach (['openai', 'anthropic', 'groq', 'grok', 'deepseek', 'openai_compatible'] as $removed) {
            $response->assertDontSee("<option value=\"{$removed}\">", false);
        }

        // Config source of truth has exactly 2 providers in order
        $this->assertSame(['google', 'openrouter'], array_keys(config('ai.byok_providers')));
    }

    public function test_disallowed_providers_are_rejected_with_422_across_endpoints(): void
    {
        $user = $this->createProUserWithAi();

        foreach (['openai', 'anthropic', 'deepseek', 'groq', 'grok', 'ollama', 'openai_compatible'] as $provider) {
            $this->actingAs($user)
                ->postJson(route('dashboard.ai-settings.connection'), [
                    'provider' => $provider,
                    'api_key' => 'test-key',
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['provider']);

            $this->actingAs($user)
                ->postJson(route('dashboard.ai-settings.validate'), [
                    'provider' => $provider,
                    'api_key' => 'test-key',
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['provider']);

            $this->actingAs($user)
                ->postJson(route('dashboard.ai-settings.save-fallback'), [
                    'fallback_provider' => $provider,
                    'fallback_api_key' => 'test-key',
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['fallback_provider']);
        }
    }

    public function test_legacy_user_with_removed_provider_shows_notice_and_falls_back_without_crashing(): void
    {
        $user = $this->createProUserWithAi();

        $conn = new UserAIConnection([
            'user_id' => $user->id,
            'provider' => 'openai',
            'selected_model' => 'gpt-4o',
            'status' => 'connected',
        ]);
        $conn->api_key = 'sk-legacy';
        $conn->save();

        AISetting::create([
            'user_id' => $user->id,
            'is_enabled' => true,
            'ai_engine' => 'byok',
            'system_prompt' => 'Asisten ramah.',
            'active_connection_id' => $conn->id,
            'fallback_provider' => 'groq',
            'fallback_model' => 'llama-3.1-8b-instant',
            'fallback_message' => 'Fallback default message.',
        ]);

        // Page renders notice without mutating DB
        $page = $this->actingAs($user)->get(route('dashboard.ai-settings'));
        $page->assertStatus(200);
        $page->assertSee('Provider openai sudah tidak tersedia, pilih Gemini atau OpenRouter.');
        $page->assertSee('Provider groq sudah tidak tersedia, pilih Gemini atau OpenRouter.');
        $this->assertSame('openai', $conn->fresh()->provider);

        // Auto-reply testChat falls back cleanly to Gemini platform without crashing
        config(['ai.fallback.api_key' => 'fake-platform-gemini-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Balasan dari Gemini platform fallback.']]]]
                ],
                'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 5],
            ], 200),
        ]);

        $result = app(AIResponseService::class)->testResponse($user->fresh(), 'Halo');
        $this->assertSame('success', $result['status']);
        $this->assertSame('Balasan dari Gemini platform fallback.', $result['response']);
    }

    public function test_google_and_openrouter_can_validate_and_save_and_9router_unchanged(): void
    {
        $user = $this->createProUserWithAi();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'models' => [
                    ['name' => 'models/gemini-2.0-flash', 'displayName' => 'Gemini 2.0 Flash', 'supportedGenerationMethods' => ['generateContent']],
                ],
            ], 200),
            'openrouter.ai/*' => Http::response([
                'data' => [
                    ['id' => 'google/gemini-2.5-flash', 'name' => 'Gemini 2.5 Flash'],
                ],
            ], 200),
        ]);

        // Validate google
        $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.validate'), [
                'provider' => 'google',
                'api_key' => 'AIza-test-key',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'connected');

        // Save google
        $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.connection'), [
                'provider' => 'google',
                'api_key' => 'AIza-test-key',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        // Validate openrouter
        $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.validate'), [
                'provider' => 'openrouter',
                'api_key' => 'sk-or-test-key',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'connected');

        // Save openrouter as fallback
        $this->actingAs($user->fresh())
            ->postJson(route('dashboard.ai-settings.save-fallback'), [
                'fallback_provider' => 'openrouter',
                'fallback_api_key' => 'sk-or-test-key',
                'fallback_model' => 'google/gemini-2.5-flash',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        // 9Router unchanged
        $this->actingAs($user->fresh())
            ->postJson(route('dashboard.ai-settings.local-server.save'), [
                'ai_engine' => 'ai_9router',
                'local_server_model' => 'groq/llama-3.3-70b-versatile',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $setting = AISetting::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(999999, $setting->getDailyLimit());
    }
}
