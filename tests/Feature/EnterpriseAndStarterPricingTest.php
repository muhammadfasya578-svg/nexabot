<?php

namespace Tests\Feature;

use App\Models\AiPlan;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Services\EntitlementService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnterpriseAndStarterPricingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);

        AiPlan::create(['name' => 'AI Core', 'slug' => 'ai-core', 'price' => 49000, 'duration_days' => 30, 'has_ai_auto_reply' => true, 'has_knowledge_base' => true, 'vision_limit' => 0, 'text_limit' => -1, 'status' => 'active', 'sort_order' => 1]);
        AiPlan::create(['name' => 'AI Enterprise', 'slug' => 'ai-enterprise', 'price' => 1500000, 'duration_days' => 30, 'has_dedicated_ai_resource' => true, 'vision_limit' => -1, 'text_limit' => -1, 'status' => 'active', 'is_enterprise' => true, 'sort_order' => 5]);
    }

    public function test_enterprise_is_569000_uses_normal_checkout_and_grants_ai_without_addon(): void
    {
        $enterprise = Package::where('slug', 'enterprise')->firstOrFail();
        $this->assertSame(569000, (int) $enterprise->price);
        $this->assertFalse((bool) $enterprise->is_enterprise);
        $this->assertTrue((bool) $enterprise->is_active);

        $user = User::factory()->create(['email_verified_at' => now()]);
        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $enterprise->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
        ]);

        // Enterprise without AI add-on still has active AI & all menus via entitlement
        $entitlements = app(EntitlementService::class);
        $this->assertTrue($entitlements->hasActiveAi($user));
        $this->assertTrue($entitlements->canAccessMenu($user, 'ai_settings'));
        $this->assertTrue($entitlements->canAccessMenu($user, 'broadcast'));
        $this->assertTrue($entitlements->canAccessMenu($user, 'team_management'));
        $this->assertFalse($user->isAiVisionLimitReached());

        // Checkout page for enterprise works normally (no WA redirect)
        $buyer = User::factory()->create(['email_verified_at' => now()]);
        $checkoutResp = $this->actingAs($buyer)->get('/checkout/enterprise');
        $checkoutResp->assertStatus(200);
        $checkoutResp->assertSee('569.000');

        // Pricing detail for enterprise shows Rp569.000 and normal checkout link, no Hubungi Sales
        $detailResp = $this->get('/pricing/enterprise');
        $detailResp->assertStatus(200);
        $detailResp->assertSee('Rp569.000');
        $detailResp->assertSee('/checkout/enterprise');
        $detailResp->assertDontSee('Hubungi Sales');
    }

    public function test_pricing_page_loads_ai_addons_and_hides_ai_enterprise(): void
    {
        $html = view('components.landing_page.pricing-section')->render();
        $this->assertStringContainsString('AI Core', $html);
        $this->assertStringNotContainsString('AI Enterprise', $html);
    }

    public function test_starter_has_price_zero_is_inactive_aliases_to_basic_and_cannot_be_bought(): void
    {
        Package::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'price' => 99000,
            'status' => 'active',
            'is_active' => true,
            'duration_days' => 30,
        ]);

        // Re-running PackageSeeder resets starter to price 0 & inactive
        $this->seed(PackageSeeder::class);

        $starter = Package::where('slug', 'starter')->firstOrFail();
        $this->assertSame(0, (int) $starter->price);
        $this->assertFalse((bool) $starter->is_active);
        $this->assertSame('inactive', $starter->status);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user)->get('/checkout/starter')->assertStatus(302);
        $this->actingAs($user)->post('/checkout/starter/process', ['payment_method' => 'manual_seabank'])->assertStatus(302);

        $inactive = Package::create([
            'name' => 'Inactive Custom',
            'slug' => 'inactive-custom',
            'price' => 100000,
            'status' => 'inactive',
            'is_active' => false,
            'duration_days' => 30,
        ]);
        $this->actingAs($user)->get("/checkout/{$inactive->slug}")->assertStatus(302);
        $this->actingAs($user)->post("/checkout/{$inactive->slug}/process", ['payment_method' => 'manual_seabank'])->assertStatus(302);
        $this->assertSame(0, \App\Models\Transaction::count());
    }
}
