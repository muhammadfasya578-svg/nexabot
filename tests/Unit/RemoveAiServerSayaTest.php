<?php

namespace Tests\Unit;

use App\Models\AISetting;
use App\Models\AiPlan;
use App\Models\AiSubscription;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\PackageSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RemoveAiServerSayaTest extends TestCase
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

    public function test_ai_server_saya_card_is_not_rendered_in_ai_settings_page(): void
    {
        $user = $this->createProUserWithAi();

        $response = $this->actingAs($user)->get(route('dashboard.ai-settings'));

        $response->assertStatus(200);
        $response->assertDontSee("selectEngine('ai_server_saya')", false);
        $response->assertDontSee('AI Server Saya');
        $response->assertSee('Cloud AI (BYOK)');
        $response->assertSee('AI 9Router');
    }

    public function test_save_local_server_rejects_ai_server_saya_engine(): void
    {
        $user = $this->createProUserWithAi();

        $response = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.save'), [
                'ai_engine' => 'ai_server_saya',
                'local_server_url' => config('ai.local_server.default_url'),
                'local_server_model' => 'gemma4:e2b',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['ai_engine']);
    }

    public function test_legacy_ai_server_saya_row_falls_back_to_byok_with_notice_without_mutating_db(): void
    {
        $user = $this->createProUserWithAi();

        $setting = AISetting::create([
            'user_id' => $user->id,
            'is_enabled' => true,
            'ai_engine' => 'ai_server_saya',
            'local_server_url' => config('ai.local_server.default_url'),
            'local_server_model' => 'gemma4:e2b',
        ]);

        $this->assertTrue($setting->isDeprecatedAiServerSaya());
        $this->assertSame('byok', $setting->getEffectiveAiEngine());
        $this->assertNull($setting->activeConnection);
        // Falls back to Pro daily limit (1000) instead of local server 999999
        $this->assertSame(1000, $setting->getDailyLimit());

        $response = $this->actingAs($user)->get(route('dashboard.ai-settings'));
        $response->assertStatus(200);
        $response->assertSee('Engine AI Server Saya sudah tidak tersedia, silakan pilih Cloud AI atau 9Router');

        // Verify DB row was not mutated
        $this->assertSame('ai_server_saya', $setting->fresh()->ai_engine);
    }

    public function test_9router_remains_selectable_and_keeps_999999_daily_limit(): void
    {
        $user = $this->createProUserWithAi();

        $response = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.save'), [
                'ai_engine' => 'ai_9router',
                'local_server_model' => 'groq/llama-3.3-70b-versatile',
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'success');

        $setting = AISetting::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('ai_9router', $setting->ai_engine);
        $this->assertSame('ai_9router', $setting->getEffectiveAiEngine());
        $this->assertSame(999999, $setting->getDailyLimit());
        $this->assertNotNull($setting->activeConnection);
    }

    public function test_update_config_saves_successfully_without_undefined_package_slug(): void
    {
        $user = $this->createProUserWithAi();

        $response = $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.config'), [
                'bot_name' => 'Test Assistant',
                'language' => 'indonesian',
                'system_prompt' => 'Halo, saya asisten virtual.',
                'temperature' => 0.7,
                'max_tokens' => 500,
                'auto_reply_delay' => 2,
                'min_confidence' => 80,
                'fallback_message' => 'Maaf, hubungi admin.',
                'is_enabled' => true,
                'is_suggestions_enabled' => true,
                'knowledge_source' => 'use_knowledge',
                'priority_mode' => 'balanced',
                'context_limit' => 50,
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'success');
    }
}
