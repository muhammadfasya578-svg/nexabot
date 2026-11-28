<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Models\WhatsappDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DecoupledSubscriptionGatingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Workspace $workspace;
    protected Package $starterPkg;
    protected Package $proPkg;
    protected Package $businessPkg;
    protected Package $aiPkg;

    protected function setUp(): void
    {
        parent::setUp();

        // Create packages
        $this->starterPkg = Package::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'description' => 'Starter package',
            'price' => 99000,
            'duration_days' => 30,
            'status' => 'active',
        ]);

        $this->proPkg = Package::create([
            'name' => 'Professional',
            'slug' => 'professional',
            'description' => 'Professional package',
            'price' => 299000,
            'duration_days' => 30,
            'status' => 'active',
        ]);

        $this->businessPkg = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 699000,
            'duration_days' => 30,
            'status' => 'active',
        ]);

        $this->aiPkg = Package::create([
            'name' => 'AI Subscription',
            'slug' => 'ai-subscription',
            'description' => 'AI Addon package',
            'price' => 199000,
            'duration_days' => 30,
            'status' => 'active',
        ]);

        // Create user
        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'test@nexabot.click',
            'google_id' => 'google_test_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        // Create workspace
        $this->workspace = Workspace::create([
            'owner_id' => $this->user->id,
            'name' => 'Test Workspace',
            'slug' => 'test-workspace',
        ]);
    }

    /**
     * Test limits under Starter package (1 device, 1 team member).
     */
    public function test_starter_package_limits(): void
    {
        Subscription::create([
            'user_id' => $this->user->id,
            'package_id' => $this->starterPkg->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $this->assertEquals(1, $this->user->whatsappDeviceLimit());
        $this->assertEquals(1, $this->user->teamMemberLimit());
    }

    /**
     * Test limits under Professional package (2 devices, 3 team members).
     */
    public function test_professional_package_limits(): void
    {
        Subscription::create([
            'user_id' => $this->user->id,
            'package_id' => $this->proPkg->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $this->assertEquals(2, $this->user->whatsappDeviceLimit());
        $this->assertEquals(3, $this->user->teamMemberLimit());
    }

    /**
     * Test limits under Business package (5 devices, 10 team members).
     */
    public function test_business_package_limits(): void
    {
        Subscription::create([
            'user_id' => $this->user->id,
            'package_id' => $this->businessPkg->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $this->assertEquals(5, $this->user->whatsappDeviceLimit());
        $this->assertEquals(10, $this->user->teamMemberLimit());
    }

    /**
     * Test AI gating restrictions when AI subscription is inactive/expired.
     */
    public function test_ai_gating_without_ai_subscription(): void
    {
        // Give the user a Business platform subscription
        Subscription::create([
            'user_id' => $this->user->id,
            'package_id' => $this->businessPkg->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $this->user->ai_expired_at = null;
        $this->user->save();

        $this->assertFalse($this->user->hasActiveAISubscription());

        // Call a route gated by check_feature:ai_chatbot
        $response = $this->actingAs($this->user)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->user->id,
                'original_user_id' => $this->user->id,
            ])
            ->get(route('dashboard.ai-settings'));

        // It should return the locked subscription view
        $response->assertStatus(200);
        $response->assertViewIs('dashboard.ai-subscription.locked');
    }

    /**
     * Test AI gating features when AI subscription is active.
     */
    public function test_ai_gating_with_ai_subscription(): void
    {
        // Give the user a Business platform subscription
        Subscription::create([
            'user_id' => $this->user->id,
            'package_id' => $this->businessPkg->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        // Activate AI Addon
        $this->user->ai_expired_at = Carbon::now()->addDays(30);
        $this->user->save();

        $this->assertTrue($this->user->hasActiveAISubscription());

        // Gated route should be accessible (returns 200)
        $response = $this->actingAs($this->user)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->user->id,
                'original_user_id' => $this->user->id,
            ])
            ->get(route('dashboard.ai-settings'));

        $response->assertStatus(200);
    }

    /**
     * Test manual admin billing activation for AI Addon.
     */
    public function test_manual_admin_activation_for_ai_add_on(): void
    {
        $this->user->ai_expired_at = null;
        $this->user->save();

        $transaction = \App\Models\Transaction::create([
            'user_id' => $this->user->id,
            'package_id' => $this->aiPkg->id,
            'invoice_number' => 'INV-TEST-AI-123',
            'amount' => 199000,
            'payment_method' => 'manual_dana',
            'status' => 'waiting_verification',
        ]);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'billing.edit', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->givePermissionTo('billing.edit');

        $response = $this->actingAs($admin)
            ->post(route('admin.billing.confirm', ['transaction' => $transaction->id]));

        $response->assertRedirect();

        $this->user->refresh();
        $this->assertNotNull($this->user->ai_expired_at);
        $this->assertTrue($this->user->ai_expired_at->isFuture());
    }
}
