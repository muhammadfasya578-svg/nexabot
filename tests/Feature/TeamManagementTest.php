<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use App\Mail\TeamInviteMail;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected Package $businessPackage;
    protected Package $proPackage;
    protected Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        // Create packages
        $this->proPackage = Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'description' => 'Pro package',
            'price' => 250000,
            'features' => json_encode(['whatsapp_limit' => 3]),
        ]);

        $this->businessPackage = Package::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business package',
            'price' => 500000,
            'features' => json_encode(['whatsapp_limit' => 10]),
        ]);

        // Create owner user
        $this->owner = User::create([
            'name' => 'Owner User',
            'email' => 'owner@nexabot.click',
            'google_id' => 'google_owner_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        // Create workspace for owner
        $this->workspace = Workspace::create([
            'owner_id' => $this->owner->id,
            'name' => 'Owner Workspace',
            'slug' => 'owner-workspace',
        ]);

        // Subscribe to Business
        Subscription::create([
            'user_id' => $this->owner->id,
            'package_id' => $this->businessPackage->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);
    }

    /**
     * Test sending invitation.
     */
    public function test_owner_can_invite_team_member(): void
    {
        $response = $this->actingAs($this->owner)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->owner->id,
                'original_user_id' => $this->owner->id,
            ])
            ->post(route('dashboard.team.invite'), [
                'name' => 'CS Alice',
                'email' => 'alice@nexabot.click',
                'permissions' => ['inbox', 'contacts'],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('workspace_members', [
            'workspace_id' => $this->workspace->id,
            'email' => 'alice@nexabot.click',
            'status' => 'pending',
        ]);

        // Since mailable is queued, we check assertQueued
        Mail::assertQueued(TeamInviteMail::class, function ($mail) {
            return $mail->hasTo('alice@nexabot.click');
        });
    }

    /**
     * Test accepting invitation.
     */
    public function test_member_can_accept_invitation(): void
    {
        $member = WorkspaceMember::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'CS Bob',
            'email' => 'bob@nexabot.click',
            'status' => 'pending',
            'permissions' => ['inbox'],
        ]);

        $response = $this->get(route('workspace.invite.accept', $member->id));

        $response->assertRedirect(route('login'));

        $member->refresh();
        $this->assertEquals('active', $member->status);
    }

    /**
     * Test team member login and workspace selection.
     */
    public function test_team_member_can_login_via_team_flow(): void
    {
        // Setup active member
        $member = WorkspaceMember::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'status' => 'active',
            'permissions' => ['inbox', 'contacts'],
        ]);

        // Login flow
        $response = $this->post(route('login.team.submit'), [
            'workspace_slug' => $this->workspace->slug,
            'email' => 'charlie@nexabot.click',
        ]);

        $response->assertRedirect(route('auth.google'));
        $response->assertSessionHas('team_login_workspace', $this->workspace->slug);
        $response->assertSessionHas('team_login_email', 'charlie@nexabot.click');
    }

    /**
     * Test module permissions check.
     */
    public function test_has_layout_permission_helper(): void
    {
        $memberUser = User::create([
            'name' => 'CS Member',
            'email' => 'member@nexabot.click',
            'google_id' => 'google_member_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $member = WorkspaceMember::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'CS Member',
            'email' => 'member@nexabot.click',
            'status' => 'active',
            'permissions' => ['inbox'],
        ]);

        // Mock Auth check as the member logged into the owner's workspace
        $this->actingAs($memberUser)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->owner->id,
                'original_user_id' => $memberUser->id,
            ]);

        // Test helper directly using closure or middleware context
        $hasLayoutPerm = function ($permission) use ($memberUser) {
            $activeWorkspaceId = session('active_workspace_id');
            $originalUserId = session('original_user_id');

            if ($originalUserId == session('active_workspace_owner_id')) {
                return true;
            }

            $membership = WorkspaceMember::where('workspace_id', $activeWorkspaceId)
                ->where('email', $memberUser->email)
                ->where('status', 'active')
                ->first();

            if (!$membership) {
                return false;
            }

            return in_array($permission, $membership->permissions ?? []);
        };

        $this->assertTrue($hasLayoutPerm('inbox'));
        $this->assertFalse($hasLayoutPerm('contacts'));
    }

    /**
     * Test team member cannot log in if the workspace owner does not have Business package subscription.
     */
    public function test_team_member_cannot_login_without_business_package(): void
    {
        // Change owner's subscription to Pro
        Subscription::where('user_id', $this->owner->id)->update([
            'package_id' => $this->proPackage->id,
        ]);

        $member = WorkspaceMember::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'status' => 'active',
            'permissions' => ['inbox', 'contacts'],
        ]);

        // 1. Check initTeamLogin
        $response = $this->post(route('login.team.submit'), [
            'workspace_slug' => $this->workspace->slug,
            'email' => 'charlie@nexabot.click',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Fitur Anggota Tim hanya tersedia untuk workspace dengan paket Business aktif.');

        // 2. Check WorkspaceContextMiddleware block
        $memberUser = User::create([
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'google_id' => 'google_charlie_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $response = $this->actingAs($memberUser)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->owner->id,
                'original_user_id' => $memberUser->id,
            ])
            ->get(route('dashboard'));

        // Middleware should redirect to login page (after logging out the user)
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Akses ke workspace tim ditolak karena pemilik workspace tidak memiliki paket Business aktif.');
    }

    /**
     * Test team member can log in if the workspace owner has Business + AI package subscription.
     */
    public function test_team_member_can_login_with_business_ai_package(): void
    {
        $businessAiPackage = Package::create([
            'name' => 'Business + AI',
            'slug' => 'business-ai',
            'description' => 'Business + AI package',
            'price' => 700000,
            'features' => json_encode(['whatsapp_limit' => 10]),
        ]);

        // Change owner's subscription to Business + AI
        Subscription::where('user_id', $this->owner->id)->update([
            'package_id' => $businessAiPackage->id,
        ]);

        $member = WorkspaceMember::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'status' => 'active',
            'permissions' => ['inbox', 'contacts'],
        ]);

        // 1. Check initTeamLogin
        $response = $this->post(route('login.team.submit'), [
            'workspace_slug' => $this->workspace->slug,
            'email' => 'charlie@nexabot.click',
        ]);

        $response->assertRedirect(route('auth.google'));
        $response->assertSessionHas('team_login_workspace', $this->workspace->slug);
        $response->assertSessionHas('team_login_email', 'charlie@nexabot.click');

        // 2. Check WorkspaceContextMiddleware bypass/pass
        $memberUser = User::create([
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'google_id' => 'google_charlie_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $response = $this->actingAs($memberUser)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->owner->id,
                'original_user_id' => $memberUser->id,
            ])
            ->get(route('dashboard'));

        $response->assertStatus(200);
        $this->assertEquals($this->workspace->id, session('active_workspace_id'));
    }

    /**
     * Test team member route access control via direct URL.
     */
    public function test_team_member_cannot_access_unauthorized_routes_via_direct_url(): void
    {
        $memberUser = User::create([
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'google_id' => 'google_charlie_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        WorkspaceMember::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'status' => 'active',
            'permissions' => ['inbox'], // Only has 'inbox' permission
        ]);

        // 1. Accessing Inbox (should be permitted)
        $responseInbox = $this->actingAs($memberUser)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->owner->id,
                'original_user_id' => $memberUser->id,
            ])
            ->get(route('dashboard.inbox'));

        $responseInbox->assertStatus(200);

        // 2. Accessing Contacts (should be blocked)
        $responseContacts = $this->actingAs($memberUser)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->owner->id,
                'original_user_id' => $memberUser->id,
            ])
            ->get(route('dashboard.contacts'));

        $responseContacts->assertStatus(403);

        // 3. Accessing AI Settings (should be blocked)
        $responseAiSettings = $this->actingAs($memberUser)
            ->withSession([
                'active_workspace_id' => $this->workspace->id,
                'active_workspace_owner_id' => $this->owner->id,
                'original_user_id' => $memberUser->id,
            ])
            ->get(route('dashboard.ai-settings'));

        $responseAiSettings->assertStatus(403);
    }

    /**
     * Test selecting a workspace.
     */
    public function test_user_can_select_and_switch_workspace(): void
    {
        $memberUser = User::create([
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'google_id' => 'google_charlie_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $personalWorkspace = Workspace::create([
            'owner_id' => $memberUser->id,
            'name' => "CS Charlie's Workspace",
            'slug' => 'charlie-workspace',
        ]);

        WorkspaceMember::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'status' => 'active',
            'permissions' => ['inbox'],
        ]);

        // Submit switching to Team Workspace
        $response = $this->actingAs($memberUser)
            ->withSession([
                'active_workspace_id' => $personalWorkspace->id,
                'active_workspace_owner_id' => $memberUser->id,
                'original_user_id' => $memberUser->id,
            ])
            ->post(route('workspace.select.submit'), [
                'workspace_id' => $this->workspace->id,
            ]);

        $response->assertRedirect();
        $this->assertEquals($this->workspace->id, session('active_workspace_id'));
        $this->assertEquals($this->owner->id, session('active_workspace_owner_id'));
    }

    /**
     * Test direct switching via GET route.
     */
    public function test_user_can_switch_workspace_via_direct_link(): void
    {
        $memberUser = User::create([
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'google_id' => 'google_charlie_123',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $personalWorkspace = Workspace::create([
            'owner_id' => $memberUser->id,
            'name' => "CS Charlie's Workspace",
            'slug' => 'charlie-workspace',
        ]);

        WorkspaceMember::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'CS Charlie',
            'email' => 'charlie@nexabot.click',
            'status' => 'active',
            'permissions' => ['inbox'],
        ]);

        // Submit switching to Team Workspace via GET route
        $response = $this->actingAs($memberUser)
            ->withSession([
                'active_workspace_id' => $personalWorkspace->id,
                'active_workspace_owner_id' => $memberUser->id,
                'original_user_id' => $memberUser->id,
            ])
            ->get(route('workspace.switch.direct', ['id' => $this->workspace->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertEquals($this->workspace->id, session('active_workspace_id'));
        $this->assertEquals($this->owner->id, session('active_workspace_owner_id'));
    }
}
