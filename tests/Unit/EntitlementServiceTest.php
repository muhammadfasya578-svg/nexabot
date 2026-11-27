<?php

namespace Tests\Unit;

use App\Models\AiPlan;
use App\Models\AiSubscription;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Services\EntitlementService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntitlementServiceTest extends TestCase
{
    use RefreshDatabase;

    private EntitlementService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PackageSeeder::class);
        $this->service = app(EntitlementService::class);
    }

    private function createUserWithPackage(string $slug): User
    {
        $user = User::factory()->create();
        $package = Package::where('slug', $slug)->firstOrFail();

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
        ]);

        return $user;
    }

    public function test_user_without_subscription_has_no_plan_and_zero_access(): void
    {
        $user = User::factory()->create();

        $this->assertNull($this->service->plan($user));
        $this->assertFalse($this->service->can($user, 'broadcast_enabled'));
        $this->assertFalse($this->service->can($user, 'workflow_enabled'));
        $this->assertFalse($this->service->can($user, 'followup_enabled'));
        $this->assertSame(0, $this->service->limit($user, 'whatsapp_devices_max'));
        $this->assertSame(0, $this->service->limit($user, 'ai_daily_requests_max'));
        $this->assertFalse($this->service->hasActiveAi($user));
    }

    public function test_basic_package_matches_final_matrix(): void
    {
        $user = $this->createUserWithPackage('basic');

        $this->assertSame('basic', $this->service->plan($user)?->slug);
        $this->assertSame(1, $this->service->limit($user, 'whatsapp_devices_max'));
        $this->assertSame(1, $this->service->limit($user, 'team_members_max'));
        $this->assertSame(50, $this->service->limit($user, 'crm_leads_max'));
        $this->assertSame(5, $this->service->limit($user, 'data_ai_entries_max'));
        $this->assertSame(20, $this->service->limit($user, 'kb_documents_max'));
        $this->assertSame(512000, $this->service->limit($user, 'data_ai_storage_bytes'));
        $this->assertFalse($this->service->can($user, 'broadcast_enabled'));
        $this->assertSame(0, $this->service->limit($user, 'broadcast_recipients_max'));
        $this->assertFalse($this->service->can($user, 'workflow_enabled'));
        $this->assertSame(0, $this->service->limit($user, 'workflow_action_nodes_max'));
        $this->assertFalse($this->service->can($user, 'live_monitor_analytics'));
        $this->assertFalse($this->service->can($user, 'team_feature'));
        $this->assertFalse($this->service->can($user, 'ai_lead_assistant'));
        $this->assertTrue($this->service->can($user, 'followup_enabled'));
        $this->assertSame(1, $this->service->limit($user, 'followup_campaigns_max'));
        $this->assertSame(1, $this->service->limit($user, 'followup_steps_max'));
        $this->assertFalse($this->service->can($user, 'followup_adaptive_ai'));
        $this->assertSame(50, $this->service->limit($user, 'ai_daily_requests_max'));
        $this->assertSame(1000, $this->service->limit($user, 'prompt_max_length'));
        $this->assertFalse($this->service->can($user, 'custom_fallback_ai'));
        $this->assertFalse($this->service->can($user, 'dedicated_support'));
    }

    public function test_pro_package_matches_final_matrix(): void
    {
        $user = $this->createUserWithPackage('pro');

        $this->assertSame('pro', $this->service->plan($user)?->slug);
        $this->assertSame(2, $this->service->limit($user, 'whatsapp_devices_max'));
        $this->assertSame(3, $this->service->limit($user, 'team_members_max'));
        $this->assertSame(500, $this->service->limit($user, 'crm_leads_max'));
        $this->assertSame(200, $this->service->limit($user, 'data_ai_entries_max'));
        $this->assertSame(200, $this->service->limit($user, 'kb_documents_max'));
        $this->assertSame(209715200, $this->service->limit($user, 'data_ai_storage_bytes'));
        $this->assertTrue($this->service->can($user, 'broadcast_enabled'));
        $this->assertSame(1000, $this->service->limit($user, 'broadcast_recipients_max'));
        $this->assertTrue($this->service->can($user, 'workflow_enabled'));
        $this->assertSame(5, $this->service->limit($user, 'workflow_action_nodes_max'));
        $this->assertTrue($this->service->can($user, 'live_monitor_analytics'));
        $this->assertTrue($this->service->can($user, 'team_feature'));
        $this->assertTrue($this->service->can($user, 'ai_lead_assistant'));
        $this->assertTrue($this->service->can($user, 'followup_enabled'));
        $this->assertSame(10, $this->service->limit($user, 'followup_campaigns_max'));
        $this->assertSame(3, $this->service->limit($user, 'followup_steps_max'));
        $this->assertFalse($this->service->can($user, 'followup_adaptive_ai'));
        $this->assertSame(1000, $this->service->limit($user, 'ai_daily_requests_max'));
        $this->assertSame(5000, $this->service->limit($user, 'prompt_max_length'));
        $this->assertTrue($this->service->can($user, 'custom_fallback_ai'));
        $this->assertFalse($this->service->can($user, 'dedicated_support'));
    }

    public function test_business_package_matches_final_matrix(): void
    {
        $user = $this->createUserWithPackage('business');

        $this->assertSame('business', $this->service->plan($user)?->slug);
        $this->assertSame(5, $this->service->limit($user, 'whatsapp_devices_max'));
        $this->assertSame(10, $this->service->limit($user, 'team_members_max'));
        $this->assertSame(999999, $this->service->limit($user, 'crm_leads_max'));
        $this->assertSame(999999, $this->service->limit($user, 'data_ai_entries_max'));
        $this->assertSame(999999, $this->service->limit($user, 'kb_documents_max'));
        $this->assertSame(-1, $this->service->limit($user, 'data_ai_storage_bytes'));
        $this->assertTrue($this->service->can($user, 'broadcast_enabled'));
        $this->assertSame(999999, $this->service->limit($user, 'broadcast_recipients_max'));
        $this->assertTrue($this->service->can($user, 'workflow_enabled'));
        $this->assertSame(999999, $this->service->limit($user, 'workflow_action_nodes_max'));
        $this->assertTrue($this->service->can($user, 'live_monitor_analytics'));
        $this->assertTrue($this->service->can($user, 'team_feature'));
        $this->assertTrue($this->service->can($user, 'ai_lead_assistant'));
        $this->assertTrue($this->service->can($user, 'followup_enabled'));
        $this->assertSame(999999, $this->service->limit($user, 'followup_campaigns_max'));
        $this->assertSame(999999, $this->service->limit($user, 'followup_steps_max'));
        $this->assertTrue($this->service->can($user, 'followup_adaptive_ai'));
        $this->assertSame(999999, $this->service->limit($user, 'ai_daily_requests_max'));
        $this->assertSame(200000, $this->service->limit($user, 'prompt_max_length'));
        $this->assertTrue($this->service->can($user, 'custom_fallback_ai'));
        $this->assertFalse($this->service->can($user, 'dedicated_support'));
    }

    public function test_enterprise_package_matches_final_matrix(): void
    {
        $user = $this->createUserWithPackage('enterprise');

        $this->assertSame('enterprise', $this->service->plan($user)?->slug);
        $this->assertSame(999999, $this->service->limit($user, 'whatsapp_devices_max'));
        $this->assertSame(999999, $this->service->limit($user, 'team_members_max'));
        $this->assertTrue($this->service->can($user, 'followup_adaptive_ai'));
        $this->assertTrue($this->service->can($user, 'dedicated_support'));
    }

    public function test_smart_admission_grandfathered_package_resolves_as_itself(): void
    {
        $user = $this->createUserWithPackage('smart-admission');

        $plan = $this->service->plan($user);
        $this->assertNotNull($plan);
        $this->assertSame('smart-admission', $plan->slug);
        $this->assertFalse($plan->is_active);

        $this->assertSame(5, $this->service->limit($user, 'whatsapp_devices_max'));
        $this->assertSame(3, $this->service->limit($user, 'team_members_max'));
        $this->assertSame(500, $this->service->limit($user, 'crm_leads_max'));
        $this->assertSame(200, $this->service->limit($user, 'data_ai_entries_max'));
        $this->assertSame(200, $this->service->limit($user, 'kb_documents_max'));
        $this->assertSame(209715200, $this->service->limit($user, 'data_ai_storage_bytes'));
        $this->assertTrue($this->service->can($user, 'broadcast_enabled'));
        $this->assertSame(1000, $this->service->limit($user, 'broadcast_recipients_max'));
        $this->assertTrue($this->service->can($user, 'workflow_enabled'));
        $this->assertSame(5, $this->service->limit($user, 'workflow_action_nodes_max'));
        $this->assertTrue($this->service->can($user, 'live_monitor_analytics'));
        $this->assertFalse($this->service->can($user, 'team_feature'));
        $this->assertTrue($this->service->can($user, 'ai_lead_assistant'));
        $this->assertTrue($this->service->can($user, 'followup_enabled'));
        $this->assertSame(10, $this->service->limit($user, 'followup_campaigns_max'));
        $this->assertSame(3, $this->service->limit($user, 'followup_steps_max'));
        $this->assertFalse($this->service->can($user, 'followup_adaptive_ai'));
        $this->assertSame(1000, $this->service->limit($user, 'ai_daily_requests_max'));
        $this->assertSame(5000, $this->service->limit($user, 'prompt_max_length'));
        $this->assertTrue($this->service->can($user, 'custom_fallback_ai'));
        $this->assertFalse($this->service->can($user, 'dedicated_support'));
    }

    public function test_grandfathered_pro_ai_and_business_ai_keep_legacy_token_quota(): void
    {
        $proAiUser = $this->createUserWithPackage('pro-ai');
        $this->assertSame('pro-ai', $this->service->plan($proAiUser)?->slug);
        $this->assertSame(10000000, $this->service->limit($proAiUser, 'legacy_token_quota_monthly'));
        $this->assertSame(2, $this->service->limit($proAiUser, 'whatsapp_devices_max'));

        $bizAiUser = $this->createUserWithPackage('business-ai');
        $this->assertSame('business-ai', $this->service->plan($bizAiUser)?->slug);
        $this->assertSame(33300000, $this->service->limit($bizAiUser, 'legacy_token_quota_monthly'));
        $this->assertSame(5, $this->service->limit($bizAiUser, 'whatsapp_devices_max'));
    }

    public function test_legacy_aliases_starter_and_professional_resolve_correctly(): void
    {
        $starterTarget = $this->service->resolvePackageBySlug('starter');
        $proTarget = $this->service->resolvePackageBySlug('professional');

        $this->assertSame('basic', $starterTarget?->slug);
        $this->assertSame('pro', $proTarget?->slug);

        // Existing package slug always resolves to itself, not alias
        $this->assertSame('pro-ai', $this->service->resolvePackageBySlug('pro-ai')?->slug);
    }

    public function test_ai_addon_plan_resolution_and_legacy_fallback(): void
    {
        $user = $this->createUserWithPackage('basic');
        $aiStandard = AiPlan::create([
            'name' => 'AI Standard',
            'slug' => 'ai-standard',
            'price' => 149000,
            'duration_days' => 30,
            'has_ai_chat' => true,
            'has_ai_auto_reply' => true,
            'has_knowledge_base' => true,
            'has_vision_ai' => true,
            'vision_limit' => 50,
            'text_limit' => -1,
            'fair_use_monthly_requests' => null,
            'status' => 'active',
        ]);

        AiSubscription::create([
            'user_id' => $user->id,
            'ai_plan_id' => $aiStandard->id,
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        $this->assertTrue($this->service->hasActiveAi($user));
        $this->assertSame('ai-standard', $this->service->aiPlan($user)?->slug);
        $this->assertTrue($this->service->can($user, 'ai_auto_reply'));
        $this->assertTrue($this->service->can($user, 'vision_ai'));
        $this->assertTrue($this->service->can($user, 'byok'));
        $this->assertSame(50, $this->service->limit($user, 'vision_limit'));
        $this->assertSame(-1, $this->service->limit($user, 'text_limit'));
    }
}
