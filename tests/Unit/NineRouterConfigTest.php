<?php

namespace Tests\Unit;

use App\Models\AISetting;
use App\Models\AiPlan;
use App\Models\AiSubscription;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AI\AIResponseService;
use Database\Seeders\PackageSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NineRouterConfigTest extends TestCase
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

    public function test_9router_works_when_env_is_configured_and_keeps_daily_limit(): void
    {
        config([
            'ai.ninerouter.base_url' => 'http://127.0.0.1:20128/v1',
            'ai.ninerouter.api_key' => 'test-9router-key',
        ]);

        $user = $this->createProUserWithAi();

        $this->assertTrue(AISetting::isNineRouterConfigured());

        $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.save'), [
                'ai_engine' => 'ai_9router',
                'local_server_model' => 'groq/llama-3.3-70b-versatile',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $setting = AISetting::where('user_id', $user->id)->firstOrFail();
        $conn = $setting->activeConnection;
        $this->assertNotNull($conn);
        $this->assertSame('http://127.0.0.1:20128/v1', $conn->custom_url);
        $this->assertSame('test-9router-key', $conn->api_key);
        $this->assertSame(999999, $setting->getDailyLimit());
    }

    public function test_9router_disabled_with_notice_and_falls_back_safely_when_env_empty(): void
    {
        config([
            'ai.ninerouter.base_url' => '',
            'ai.ninerouter.api_key' => '',
        ]);

        $user = $this->createProUserWithAi();
        $this->assertFalse(AISetting::isNineRouterConfigured());

        // Page shows notice
        $page = $this->actingAs($user)->get(route('dashboard.ai-settings'));
        $page->assertStatus(200);
        $page->assertSee('9Router belum dikonfigurasi');

        // Save and validate reject cleanly
        $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.save'), [
                'ai_engine' => 'ai_9router',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', '9Router belum dikonfigurasi');

        $this->actingAs($user)
            ->postJson(route('dashboard.ai-settings.local-server.validate'), [
                'ai_engine' => 'ai_9router',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'offline')
            ->assertJsonPath('message', '9Router belum dikonfigurasi');

        // Existing ai_9router user falls back cleanly without crashing, and getDailyLimit stays 999999
        $setting = AISetting::where('user_id', $user->id)->firstOrFail();
        $setting->update([
            'is_enabled' => true,
            'ai_engine' => 'ai_9router',
            'system_prompt' => 'Asisten ramah.',
            'fallback_message' => 'Maaf, hubungi admin.',
        ]);

        $this->assertNull($setting->activeConnection);
        $this->assertSame(999999, $setting->getDailyLimit());

        config(['ai.fallback.api_key' => 'fake-platform-gemini-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Balasan fallback saat 9Router kosong.']]]]
                ],
                'usageMetadata' => ['promptTokenCount' => 8, 'candidatesTokenCount' => 4],
            ], 200),
        ]);

        $result = app(AIResponseService::class)->testResponse($user->fresh(), 'Halo');
        $this->assertSame('success', $result['status']);
        $this->assertSame('Balasan fallback saat 9Router kosong.', $result['response']);
    }
}
