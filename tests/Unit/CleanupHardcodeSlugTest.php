<?php

namespace Tests\Unit;

use App\Http\Middleware\WorkspaceContextMiddleware;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Services\Broadcast\BroadcastService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class CleanupHardcodeSlugTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    private function createUserWithPackage(string $slug): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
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

    public function test_broadcast_service_can_send_broadcast_for_all_packages_including_enterprise_and_grandfathered(): void
    {
        $service = new BroadcastService();

        $basic = $this->createUserWithPackage('basic');
        $this->assertFalse($service->canSendBroadcast($basic->id, 1));

        $pro = $this->createUserWithPackage('pro');
        $this->assertTrue($service->canSendBroadcast($pro->id, 1000));
        $this->assertFalse($service->canSendBroadcast($pro->id, 1001));

        $proAi = $this->createUserWithPackage('pro-ai');
        $this->assertTrue($service->canSendBroadcast($proAi->id, 1000));
        $this->assertFalse($service->canSendBroadcast($proAi->id, 1001));

        $smart = $this->createUserWithPackage('smart-admission');
        $this->assertTrue($service->canSendBroadcast($smart->id, 1000));
        $this->assertFalse($service->canSendBroadcast($smart->id, 1001));

        $business = $this->createUserWithPackage('business');
        $this->assertTrue($service->canSendBroadcast($business->id, 50000));

        $bizAi = $this->createUserWithPackage('business-ai');
        $this->assertTrue($service->canSendBroadcast($bizAi->id, 50000));

        $enterprise = $this->createUserWithPackage('enterprise');
        $this->assertTrue($service->canSendBroadcast($enterprise->id, 50000));
    }

    public function test_workspace_context_middleware_allows_pro_business_enterprise_and_blocks_basic(): void
    {
        $mw = new WorkspaceContextMiddleware();

        foreach (['pro', 'pro-ai', 'business', 'business-ai', 'enterprise'] as $allowedSlug) {
            $owner = $this->createUserWithPackage($allowedSlug);
            $memberUser = User::factory()->create(['email_verified_at' => now()]);
            $workspace = Workspace::create(['owner_id' => $owner->id, 'name' => 'WS ' . $allowedSlug, 'slug' => 'ws-' . $allowedSlug . '-' . $owner->id]);
            WorkspaceMember::create(['workspace_id' => $workspace->id, 'name' => 'Member', 'email' => $memberUser->email, 'status' => 'active']);

            $this->be($memberUser);
            session([
                'active_workspace_id' => $workspace->id,
                'active_workspace_owner_id' => $owner->id,
                'original_user_id' => $memberUser->id,
            ]);

            $req = Request::create('/dashboard', 'GET');
            $req->setLaravelSession(app('session.store'));
            $resp = $mw->handle($req, fn () => new Response('OK', 200));

            $this->assertSame(200, $resp->getStatusCode(), "Expected 200 for {$allowedSlug}");
        }

        // Basic owner should block team member
        $basicOwner = $this->createUserWithPackage('basic');
        $member2 = User::factory()->create(['email_verified_at' => now()]);
        $wsBasic = Workspace::create(['owner_id' => $basicOwner->id, 'name' => 'WS basic', 'slug' => 'ws-basic-' . $basicOwner->id]);
        WorkspaceMember::create(['workspace_id' => $wsBasic->id, 'name' => 'Member 2', 'email' => $member2->email, 'status' => 'active']);

        $this->be($member2);
        session([
            'active_workspace_id' => $wsBasic->id,
            'active_workspace_owner_id' => $basicOwner->id,
            'original_user_id' => $member2->id,
        ]);

        $req2 = Request::create('/dashboard', 'GET');
        $req2->setLaravelSession(app('session.store'));
        $resp2 = $mw->handle($req2, fn () => new Response('OK', 200));
        $this->assertTrue($resp2->isRedirect());
    }

    public function test_client_subscription_blade_renders_entitlement_device_limit(): void
    {
        $enterprise = $this->createUserWithPackage('enterprise');
        $this->be($enterprise);
        $sub = $enterprise->activeSubscription();

        $html = view('client.dashboard.subscription', [
            'subscription' => $sub,
            'client' => null,
            'user' => $enterprise,
        ])->render();

        $this->assertStringContainsString('Unlimited Devices', $html);
    }
}
