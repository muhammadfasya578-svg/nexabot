<?php

namespace Tests\Unit;

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PackageController;
use App\Models\Broadcast;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Policies\AutomationPolicy;
use App\Policies\BroadcastPolicy;
use App\Policies\KnowledgeBasePolicy;
use App\Services\Contracts\PaymentServiceInterface;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Phase3BBatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    private function createUserWithPackage(string $slug): User
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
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

    public function test_policies_allow_enterprise_and_grandfathered_pro_ai_and_deny_no_subscription(): void
    {
        $autoPolicy = new AutomationPolicy();
        $kbPolicy = new KnowledgeBasePolicy();
        $bcPolicy = new BroadcastPolicy();

        $noSub = User::factory()->create();
        $this->assertFalse($autoPolicy->create($noSub));
        $this->assertFalse($kbPolicy->create($noSub));
        $this->assertFalse($bcPolicy->create($noSub));

        $basic = $this->createUserWithPackage('basic');
        $this->assertFalse($autoPolicy->create($basic));
        $this->assertTrue($kbPolicy->create($basic));
        $this->assertFalse($bcPolicy->create($basic));

        $proAi = $this->createUserWithPackage('pro-ai');
        $this->assertTrue($autoPolicy->create($proAi));
        $this->assertTrue($kbPolicy->create($proAi));
        $this->assertTrue($bcPolicy->create($proAi));

        $enterprise = $this->createUserWithPackage('enterprise');
        $this->assertTrue($autoPolicy->create($enterprise));
        $this->assertTrue($kbPolicy->create($enterprise));
        $this->assertTrue($bcPolicy->create($enterprise));
    }

    public function test_package_controller_resolves_active_and_aliases_and_blocks_inactive_grandfathered(): void
    {
        $controller = new PackageController();

        $resEnterprise = $controller->index('enterprise');
        $this->assertSame('pricing.detail', $resEnterprise->name());

        $resStarter = $controller->index('starter');
        $this->assertSame(301, $resStarter->getStatusCode());
        $this->assertStringEndsWith('/pricing/basic', $resStarter->getTargetUrl());

        $this->expectException(HttpException::class);
        $controller->index('pro-ai');
    }

    public function test_checkout_redirects_enterprise_and_non_basic_zero_price_to_whatsapp_without_activating(): void
    {
        $user = User::factory()->create();
        $this->be($user);

        $enterprise = Package::where('slug', 'enterprise')->firstOrFail();
        $customFree = Package::create([
            'name' => 'Custom Free',
            'slug' => 'custom-free-test',
            'price' => 0,
            'status' => 'active',
            'is_active' => true,
            'is_enterprise' => false,
            'duration_days' => 30,
        ]);

        $paymentMock = $this->createMock(PaymentServiceInterface::class);
        $checkout = new CheckoutController($paymentMock);

        $showEnterprise = $checkout->showCheckout($enterprise);
        $this->assertStringContainsString('https://wa.me/', $showEnterprise->getTargetUrl());

        $procEnterprise = $checkout->processCheckout(Request::create('/checkout/enterprise/process', 'POST'), $enterprise);
        $this->assertStringContainsString('https://wa.me/', $procEnterprise->getTargetUrl());
        $this->assertNull($user->fresh()->activeSubscription());

        $procCustomFree = $checkout->processCheckout(Request::create('/checkout/custom-free-test/process', 'POST'), $customFree);
        $this->assertStringContainsString('https://wa.me/', $procCustomFree->getTargetUrl());
        $this->assertNull($user->fresh()->activeSubscription());
    }

    public function test_checkout_blocks_inactive_grandfathered_package(): void
    {
        $user = User::factory()->create();
        $this->be($user);

        $proAi = Package::where('slug', 'pro-ai')->firstOrFail();
        $paymentMock = $this->createMock(PaymentServiceInterface::class);
        $checkout = new CheckoutController($paymentMock);

        $res = $checkout->showCheckout($proAi);
        $this->assertTrue($res->isRedirect());
        $this->assertStringNotContainsString('wa.me', $res->getTargetUrl());
    }

    public function test_broadcast_and_automation_controller_helpers_via_entitlement_service(): void
    {
        $bcController = new class(app(\App\Services\Broadcast\BroadcastService::class)) extends \App\Http\Controllers\BroadcastController {
            public function checkAccess($u): bool { return $this->canAccessBroadcasts($u); }
            public function checkLimit($u): ?int { return $this->getMonthlyLimit($u); }
        };

        $autoController = new class(app(\App\Services\Automation\AutomationService::class)) extends \App\Http\Controllers\AutomationController {
            public function checkAccess($u): bool { return $this->canAccessAutomation($u); }
        };

        $noSub = User::factory()->create();
        $this->assertFalse($bcController->checkAccess($noSub));
        $this->assertNull($bcController->checkLimit($noSub));
        $this->assertFalse($autoController->checkAccess($noSub));

        $basic = $this->createUserWithPackage('basic');
        $this->assertFalse($bcController->checkAccess($basic));
        $this->assertSame(0, $bcController->checkLimit($basic));
        $this->assertFalse($autoController->checkAccess($basic));

        $proAi = $this->createUserWithPackage('pro-ai');
        $this->assertTrue($bcController->checkAccess($proAi));
        $this->assertSame(1000, $bcController->checkLimit($proAi));
        $this->assertTrue($autoController->checkAccess($proAi));

        $enterprise = $this->createUserWithPackage('enterprise');
        $this->assertTrue($bcController->checkAccess($enterprise));
        $this->assertNull($bcController->checkLimit($enterprise));
        $this->assertTrue($autoController->checkAccess($enterprise));
    }
}
