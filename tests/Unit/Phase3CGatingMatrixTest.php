<?php

namespace Tests\Unit;

use App\Http\Middleware\CheckAiSubscription;
use App\Http\Middleware\CheckFeature;
use App\Models\AiPlan;
use App\Models\AiSubscription;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Services\EntitlementService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class Phase3CGatingMatrixTest extends TestCase
{
    use RefreshDatabase;

    private EntitlementService $service;
    private AiPlan $aiStandard;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        $this->service = app(EntitlementService::class);
        $this->aiStandard = AiPlan::create([
            'name' => 'AI Standard',
            'slug' => 'ai-standard',
            'price' => 149000,
            'duration_days' => 30,
            'has_ai_chat' => true,
            'has_ai_auto_reply' => true,
            'has_faq' => true,
            'has_knowledge_base' => true,
            'has_basic_prompt' => true,
            'has_ai_reply_suggestions' => true,
            'has_vision_ai' => true,
            'vision_limit' => 50,
            'text_limit' => -1,
            'status' => 'active',
        ]);
    }

    #[DataProvider('matrixProvider')]
    public function test_menu_and_middleware_gating_matches_final_matrix(
        ?string $packageSlug,
        bool $withAiAddon,
        string $menu,
        bool $expectedOpen
    ): void {
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);

        if ($packageSlug !== null) {
            $package = Package::where('slug', $packageSlug)->firstOrFail();
            Subscription::create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'status' => 'active',
                'started_at' => now(),
                'expired_at' => now()->addDays(30),
            ]);
        }

        if ($withAiAddon) {
            AiSubscription::create([
                'user_id' => $user->id,
                'ai_plan_id' => $this->aiStandard->id,
                'started_at' => now(),
                'expired_at' => now()->addDays(30),
                'status' => 'active',
            ]);
        }

        $this->assertSame(
            $expectedOpen,
            $this->service->canAccessMenu($user, $menu),
            "Failed canAccessMenu for package=" . ($packageSlug ?? 'none') . ", ai=" . ($withAiAddon ? '1' : '0') . ", menu={$menu}"
        );

        // Verify middleware agrees with canAccessMenu for middleware-gated menus
        $featureMiddlewareMap = [
            'leads_crm' => 'leads_crm',
            'broadcast' => 'broadcast',
            'automation' => 'automation',
            'analytics' => 'analytics',
            'live_monitor' => 'analytics',
            'team_management' => 'team_members',
            'ai_lead_assistant' => 'ai_lead_assistant',
            'ai_follow_up' => 'ai_follow_up',
            'ai_settings' => 'ai_settings',
            'knowledge_base' => 'knowledge_base',
        ];

        if (isset($featureMiddlewareMap[$menu])) {
            $req = Request::create('/dashboard/' . $menu, 'GET');
            $req->setUserResolver(fn () => $user);
            $mw = new CheckFeature();
            $resp = $mw->handle($req, fn () => new Response('OK', 200), $featureMiddlewareMap[$menu]);
            $mwOpen = $resp->getStatusCode() === 200 && $resp->getContent() === 'OK';
            $this->assertSame($expectedOpen, $mwOpen, "CheckFeature mismatch on {$menu} for " . ($packageSlug ?? 'none'));
        }
    }

    public function test_enterprise_without_ai_addon_has_full_ai_and_unlimited_vision_access(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        $enterprise = Package::where('slug', 'enterprise')->firstOrFail();

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $enterprise->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
        ]);

        $this->assertTrue($this->service->hasActiveAi($user));
        $this->assertSame(-1, $this->service->limit($user, 'vision_limit'));
        $this->assertSame(-1, $this->service->limit($user, 'text_limit'));
        $this->assertFalse($user->isAiVisionLimitReached());
        $this->assertTrue($user->canUseAiFeature('vision_ai'));
        $this->assertTrue($user->canUseAiFeature('ai_lead_scoring'));
    }

    public function test_legacy_professional_and_starter_subscriptions_inherit_aliased_entitlements(): void
    {
        $professional = Package::create([
            'name' => 'Professional',
            'slug' => 'professional',
            'price' => 149000,
            'status' => 'inactive',
            'is_active' => false,
            'duration_days' => 30,
            'billing_cycle' => 'monthly',
        ]);

        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $professional->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
        ]);

        $this->assertTrue($this->service->canAccessMenu($user, 'leads_crm'));
        $this->assertTrue($this->service->canAccessMenu($user, 'broadcast'));
        $this->assertTrue($this->service->canAccessMenu($user, 'automation'));
        $this->assertTrue($this->service->canAccessMenu($user, 'knowledge_base'));
        $this->assertTrue($this->service->canAccessMenu($user, 'ai_follow_up'));
        $this->assertTrue($this->service->canAccessMenu($user, 'ai_lead_assistant'));
        $this->assertTrue($this->service->canAccessMenu($user, 'team_management'));
        $this->assertFalse($this->service->canAccessMenu($user, 'audit_logs'));
    }

    public static function matrixProvider(): array
    {
        $packages = [null, 'basic', 'pro', 'business', 'enterprise', 'pro-ai', 'business-ai', 'smart-admission'];
        $menus = [
            'dashboard',
            'subscription',
            'billing',
            'devices',
            'inbox',
            'contacts',
            'leads_crm',
            'broadcast',
            'automation',
            'analytics',
            'live_monitor',
            'team_management',
            'audit_logs',
            'ai_settings',
            'knowledge_base',
            'documents',
            'ai_follow_up',
            'ai_lead_assistant',
        ];

        $cases = [];
        foreach ($packages as $pkg) {
            foreach ([false, true] as $withAi) {
                $effectiveAi = $withAi || in_array($pkg, ['enterprise', 'pro-ai', 'business-ai'], true);

                foreach ($menus as $menu) {
                    if ($pkg === null) {
                        $expected = false;
                    } elseif ($pkg === 'enterprise') {
                        $expected = true;
                    } else {
                        $expected = match ($menu) {
                            'dashboard', 'subscription', 'billing', 'devices', 'inbox', 'contacts' => true,
                            'leads_crm' => true, // crm_leads_max > 0 for all active packages (basic=50, pro=500, biz/ent=999999)
                            'broadcast', 'automation', 'analytics', 'live_monitor' => $pkg !== 'basic',
                            'team_management' => !in_array($pkg, ['basic', 'smart-admission'], true),
                            'audit_logs' => in_array($pkg, ['business', 'business-ai'], true),
                            'ai_settings', 'knowledge_base' => true,
                            'documents' => $pkg !== 'basic',
                            'ai_follow_up' => true,
                            'ai_lead_assistant' => $pkg !== 'basic',
                            default => false,
                        };
                    }

                    $label = ($pkg ?? 'none') . '_' . ($withAi ? 'with_ai' : 'no_ai') . '_' . $menu;
                    $cases[$label] = [$pkg, $withAi, $menu, $expected];
                }
            }
        }

        return $cases;
    }
}
