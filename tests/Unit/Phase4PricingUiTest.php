<?php

namespace Tests\Unit;

use App\Http\Controllers\PackageController;
use App\Models\AiPlan;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Services\EntitlementService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Phase4PricingUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        config(['services.sales_wa' => '628111222333']);
        $this->seedAiPlans();
    }

    private function seedAiPlans(): void
    {
        AiPlan::create(['name' => 'AI Core', 'slug' => 'ai-core', 'price' => 49000, 'duration_days' => 30, 'has_ai_auto_reply' => true, 'has_knowledge_base' => true, 'vision_limit' => 0, 'text_limit' => -1, 'status' => 'active', 'sort_order' => 1]);
        AiPlan::create(['name' => 'AI Standard', 'slug' => 'ai-standard', 'price' => 149000, 'duration_days' => 30, 'has_ai_auto_reply' => true, 'has_knowledge_base' => true, 'has_vision_ai' => true, 'vision_limit' => 50, 'text_limit' => -1, 'status' => 'active', 'is_popular' => true, 'sort_order' => 2]);
        AiPlan::create(['name' => 'AI Vision', 'slug' => 'ai-vision', 'price' => 299000, 'duration_days' => 30, 'has_ai_auto_reply' => true, 'has_vision_ai' => true, 'has_ocr' => true, 'vision_limit' => 100, 'text_limit' => -1, 'status' => 'active', 'sort_order' => 3]);
        AiPlan::create(['name' => 'AI Intelligence', 'slug' => 'ai-intelligence', 'price' => 0, 'duration_days' => 30, 'has_ai_lead_scoring' => true, 'vision_limit' => 200, 'text_limit' => -1, 'status' => 'coming_soon', 'sort_order' => 4]);
        AiPlan::create(['name' => 'AI Enterprise', 'slug' => 'ai-enterprise', 'price' => 1500000, 'duration_days' => 30, 'has_dedicated_ai_resource' => true, 'vision_limit' => -1, 'text_limit' => -1, 'status' => 'active', 'is_enterprise' => true, 'sort_order' => 5]);
    }

    public function test_pricing_section_renders_db_prices_excludes_inactive_and_uses_sales_wa_for_enterprise(): void
    {
        $html = view('components.landing_page.pricing-section')->render();

        // DB prices present
        $this->assertStringContainsString('Rp149.000', $html);
        $this->assertStringContainsString('Rp349.000', $html);
        $this->assertStringContainsString('Rp569.000', $html);
        $this->assertStringContainsString('Popular', $html);

        // AI plans from DB (ai-enterprise hidden)
        $this->assertStringContainsString('AI Core', $html);
        $this->assertStringContainsString('Rp49.000', $html);
        $this->assertStringContainsString('AI Intelligence', $html);
        $this->assertStringContainsString('Coming Soon', $html);
        $this->assertStringNotContainsString('AI Enterprise', $html);

        // Inactive grandfathered packages NOT rendered
        $this->assertStringNotContainsString('Pro + AI (Legacy)', $html);
        $this->assertStringNotContainsString('Business + AI (Legacy)', $html);
        $this->assertStringNotContainsString('Smart Admission (Legacy)', $html);

        // Enterprise uses normal checkout, not Custom / Hubungi Sales
        $this->assertStringContainsString('/checkout/enterprise', $html);
        $this->assertStringNotContainsString('Hubungi Sales', $html);

        // Unsupported feature claims removed
        $this->assertStringNotContainsString('Zapier', $html);
        $this->assertStringNotContainsString('Fine-tuning', $html);
        $this->assertStringNotContainsString('On-premise', $html);
    }

    public function test_pricing_detail_renders_from_db_and_redirects_legacy_aliases(): void
    {
        $controller = new PackageController();

        $redirectStarter = $controller->index('starter');
        $this->assertSame(301, $redirectStarter->getStatusCode());
        $this->assertStringEndsWith('/pricing/basic', $redirectStarter->getTargetUrl());

        $redirectPro = $controller->index('professional');
        $this->assertSame(301, $redirectPro->getStatusCode());
        $this->assertStringEndsWith('/pricing/pro', $redirectPro->getTargetUrl());

        $proView = $controller->index('pro');
        $proHtml = $proView->render();
        $this->assertStringContainsString('Rp149.000', $proHtml);
        $this->assertStringContainsString('2 Device WhatsApp', $proHtml);
        $this->assertStringContainsString('Broadcast hingga 1.000 penerima/bulan', $proHtml);

        $entView = $controller->index('enterprise');
        $entHtml = $entView->render();
        $this->assertStringContainsString('Rp569.000', $entHtml);
        $this->assertStringContainsString('/checkout/enterprise', $entHtml);
        $this->assertStringNotContainsString('Hubungi Sales', $entHtml);

        $this->expectException(HttpException::class);
        $controller->index('pro-ai');
    }

    public function test_dashboard_subscription_view_renders_active_packages_from_db(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $pro = Package::where('slug', 'pro')->firstOrFail();
        $subscription = Subscription::create([
            'user_id' => $user->id,
            'package_id' => $pro->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
        ]);

        $this->be($user);
        $packages = Package::active()->with('entitlements')->get();
        $html = view('dashboard.subscription', [
            'user' => $user,
            'subscription' => $subscription,
            'packages' => $packages,
            'aiUsage' => 0,
        ])->render();

        $this->assertStringContainsString('Rp 149.000', $html);
        $this->assertStringContainsString('Rp 349.000', $html);
        $this->assertStringContainsString('Rp 569.000', $html);
        $this->assertStringNotContainsString('Pro + AI (Legacy)', $html);
        $this->assertStringContainsString('/checkout/enterprise', $html);
    }

    public function test_checkout_view_renders_entitlement_features_without_n8n_claim(): void
    {
        $user = User::factory()->create();
        $pro = Package::with('entitlements')->where('slug', 'pro')->firstOrFail();
        $formattedFeatures = app(EntitlementService::class)->formatUiFeatures($pro);

        $html = view('checkout.index', [
            'package' => $pro,
            'user' => $user,
            'channels' => [],
            'formattedFeatures' => $formattedFeatures,
        ])->render();

        $this->assertStringContainsString('Rp 149.000', $html);
        $this->assertStringContainsString('2 Device WhatsApp', $html);
        $this->assertStringContainsString('AI Auto-Reply: butuh add-on AI', $html);
        $this->assertStringNotContainsString('AI Request / hari', $html);
        $this->assertStringNotContainsString('N8N', $html);
    }

    public function test_no_strikethrough_price_and_ai_auto_reply_label_rendered(): void
    {
        $html = view('components.landing_page.pricing-section')->render();

        $this->assertStringNotContainsString('<span class="text-xs line-through text-slate-500">', $html);
        $this->assertStringNotContainsString('Rp599.000', $html);
        $this->assertStringContainsString('AI Auto-Reply: butuh add-on AI', $html);
        $this->assertStringContainsString('Termasuk semua fitur AI (Unlimited)', $html);
        $this->assertStringNotContainsString('AI Request / hari', $html);
    }

    public function test_empty_sales_wa_number_renders_disabled_button_and_logs_warning(): void
    {
        Package::create([
            'name' => 'Custom Corp',
            'slug' => 'custom-corp',
            'price' => 0,
            'status' => 'active',
            'is_active' => true,
            'duration_days' => 30,
            'sort_order' => 5,
        ]);

        config(['services.sales_wa' => '']);
        Log::spy();

        $html = view('components.landing_page.pricing-section')->render();

        $this->assertStringContainsString('Hubungi kami', $html);
        $this->assertStringNotContainsString('https://wa.me/', $html);
        Log::shouldHaveReceived('warning')->with('SALES_WA_NUMBER is not configured; Enterprise Sales CTA disabled.')->atLeast()->once();
    }
}
