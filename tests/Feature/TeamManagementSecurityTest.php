<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Package;
use App\Models\PackageEntitlement;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TeamManagementSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createPlanWithUser(string $slug, bool $teamFeature, int $teamMax, bool $isEnterprise = false): array
    {
        $pkg = Package::firstOrCreate(
            ['slug' => $slug],
            [
                'name' => ucfirst($slug),
                'price' => 100000,
                'is_enterprise' => $isEnterprise,
                'is_active' => true,
            ]
        );

        PackageEntitlement::updateOrCreate(
            ['package_id' => $pkg->id, 'key' => 'team_feature'],
            ['value' => $teamFeature ? '1' : '0', 'value_type' => 'boolean']
        );
        PackageEntitlement::updateOrCreate(
            ['package_id' => $pkg->id, 'key' => 'team_members_max'],
            ['value' => (string) $teamMax, 'value_type' => 'integer']
        );

        $user = User::create([
            'name' => 'Owner ' . $slug,
            'email' => $slug . '-' . uniqid() . '@example.com',
            'status' => 'active',
        ]);
        $user->forceFill(['email_verified_at' => now(), 'onboarding_completed' => true])->save();

        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $pkg->id,
            'status' => 'active',
            'started_at' => now(),
            'expired_at' => now()->addMonth(),
        ]);

        $ws = Workspace::create([
            'owner_id' => $user->id,
            'name' => 'WS ' . $slug,
            'slug' => 'ws-' . $slug . '-' . uniqid(),
        ]);

        return [$user, $ws, $pkg];
    }

    public function test_invite_uses_random_64_char_token_expiry_rejects_sequential_id_and_supports_resend(): void
    {
        Mail::fake();
        [$owner, $ws] = $this->createPlanWithUser('business', true, 10);

        $this->actingAs($owner)
            ->withSession([
                'active_workspace_id' => $ws->id,
                'active_workspace_owner_id' => $owner->id,
                'original_user_id' => $owner->id,
            ])
            ->post(route('dashboard.team.invite'), [
                'name' => 'CS Satu',
                'email' => 'cs1@example.com',
                'role' => 'CS',
                'permissions' => ['dashboard', 'inbox'],
            ])
            ->assertRedirect();

        $member = WorkspaceMember::where('workspace_id', $ws->id)->where('email', 'cs1@example.com')->firstOrFail();
        $this->assertSame(64, strlen((string) $member->invite_token));
        $this->assertNotNull($member->invite_expires_at);
        $this->assertSame('sent', $member->invite_delivery_status);

        // Sequential ID route must return 404
        $this->get('/workspace/invite/accept/' . $member->id)->assertStatus(404);

        // Expired token shows clear message and resend button for owner
        $oldToken = $member->invite_token;
        $member->update(['invite_expires_at' => now()->subMinute()]);

        $this->actingAs($owner)
            ->withSession([
                'active_workspace_id' => $ws->id,
                'active_workspace_owner_id' => $owner->id,
                'original_user_id' => $owner->id,
            ])
            ->get(route('workspace.invite.accept', ['token' => $oldToken]))
            ->assertStatus(410)
            ->assertSee('Kirim Ulang Undangan');

        // Resend generates new 64-char token and logs to AuditLogger
        $this->actingAs($owner)
            ->withSession([
                'active_workspace_id' => $ws->id,
                'active_workspace_owner_id' => $owner->id,
                'original_user_id' => $owner->id,
            ])
            ->post(route('dashboard.team.resend', $member->id))
            ->assertRedirect();

        $member->refresh();
        $this->assertNotSame($oldToken, $member->invite_token);
        $this->assertSame(64, strlen((string) $member->invite_token));
        $this->assertTrue($member->invite_expires_at->isFuture());
        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $ws->id,
            'activity' => 'Mengirim ulang undangan tim',
        ]);

        // Valid token acceptance activates member and logs to AuditLogger
        $this->get(route('workspace.invite.accept', ['token' => $member->invite_token]))
            ->assertRedirect(route('login'));

        $member->refresh();
        $this->assertSame('active', $member->status);
        $this->assertNull($member->invite_token);
        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $ws->id,
            'activity' => 'Menerima undangan tim',
        ]);
    }

    public function test_legacy_invite_without_token_can_still_be_accepted_via_workspace_select(): void
    {
        [$owner, $ws] = $this->createPlanWithUser('pro', true, 3);
        $memberUser = User::create([
            'name' => 'Legacy Member',
            'email' => 'legacy-member@example.com',
            'status' => 'active',
        ]);
        $memberUser->forceFill(['email_verified_at' => now(), 'onboarding_completed' => true])->save();

        $member = WorkspaceMember::create([
            'workspace_id' => $ws->id,
            'name' => 'Legacy Member',
            'email' => 'legacy-member@example.com',
            'role' => 'CS',
            'status' => 'pending',
            'invite_token' => null,
            'invite_expires_at' => null,
            'permissions' => ['dashboard', 'inbox'],
        ]);

        $this->actingAs($memberUser)
            ->post(route('workspace.select.submit'), ['workspace_id' => $ws->id])
            ->assertRedirect(route('dashboard'));

        $this->assertSame('active', $member->fresh()->status);
    }

    public function test_member_cannot_escalate_own_permissions_grant_unowned_or_sensitive_permissions_or_delete_owner(): void
    {
        Mail::fake();
        [$owner, $ws] = $this->createPlanWithUser('business', true, 10);

        $actorUser = User::create([
            'name' => 'Manager A',
            'email' => 'manager-a@example.com',
            'status' => 'active',
        ]);
        $actorUser->forceFill(['email_verified_at' => now(), 'onboarding_completed' => true])->save();
        $actorMember = WorkspaceMember::create([
            'workspace_id' => $ws->id,
            'name' => 'Manager A',
            'email' => 'manager-a@example.com',
            'role' => 'Manager',
            'status' => 'active',
            'permissions' => ['dashboard', 'inbox', 'team_management'],
        ]);

        $targetMember = WorkspaceMember::create([
            'workspace_id' => $ws->id,
            'name' => 'Staff B',
            'email' => 'staff-b@example.com',
            'role' => 'CS',
            'status' => 'active',
            'permissions' => ['dashboard'],
        ]);

        $session = [
            'active_workspace_id' => $ws->id,
            'active_workspace_owner_id' => $owner->id,
            'original_user_id' => $actorUser->id,
        ];

        // Cannot modify own role/permissions
        $this->actingAs($actorUser)->withSession($session)
            ->put(route('dashboard.team.update', $actorMember->id), [
                'name' => 'Manager A',
                'role' => 'Super',
                'permissions' => ['dashboard', 'inbox', 'billing', 'team_management'],
            ])
            ->assertStatus(403);

        // Cannot grant unowned permission (contacts) to another member
        $this->actingAs($actorUser)->withSession($session)
            ->put(route('dashboard.team.update', $targetMember->id), [
                'name' => 'Staff B',
                'role' => 'CS',
                'permissions' => ['dashboard', 'contacts'],
            ])
            ->assertStatus(403);

        // Cannot grant sensitive owner-only permission (billing/subscription/team_management) on invite
        $this->actingAs($actorUser)->withSession($session)
            ->post(route('dashboard.team.invite'), [
                'name' => 'Staff C',
                'email' => 'staff-c@example.com',
                'role' => 'CS',
                'permissions' => ['dashboard', 'billing'],
            ])
            ->assertStatus(403);

        // Owner record cannot be deleted even if present
        $ownerAsMember = WorkspaceMember::create([
            'workspace_id' => $ws->id,
            'name' => $owner->name,
            'email' => $owner->email,
            'role' => 'Owner',
            'status' => 'active',
            'permissions' => ['dashboard'],
        ]);
        $this->actingAs($actorUser)->withSession($session)
            ->delete(route('dashboard.team.destroy', $ownerAsMember->id))
            ->assertStatus(403);
    }

    public function test_failed_invite_email_shows_error_saves_delivery_status_and_logs_error(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 59999,
            'queue.default' => 'sync',
        ]);
        Log::spy();

        [$owner, $ws] = $this->createPlanWithUser('business', true, 10);

        $this->actingAs($owner)
            ->withSession([
                'active_workspace_id' => $ws->id,
                'active_workspace_owner_id' => $owner->id,
                'original_user_id' => $owner->id,
            ])
            ->post(route('dashboard.team.invite'), [
                'name' => 'CS Fail',
                'email' => 'fail-mail@example.com',
                'role' => 'CS',
                'permissions' => ['dashboard'],
            ])
            ->assertSessionHas('error', 'Undangan dibuat tapi email gagal terkirim, klik kirim ulang');

        $member = WorkspaceMember::where('workspace_id', $ws->id)->where('email', 'fail-mail@example.com')->firstOrFail();
        $this->assertSame('failed', $member->invite_delivery_status);

        Log::shouldHaveReceived('error')->withArgs(function ($message, $context) use ($ws, $member) {
            return str_contains($message, 'Failed to send team invitation mail')
                && ($context['workspace_id'] ?? null) === $ws->id
                && ($context['member_id'] ?? null) === $member->id;
        })->once();
    }

    public function test_member_limit_on_accept_and_downgrade_warning_and_audit_logger_warning(): void
    {
        Mail::fake();
        [$owner, $ws, $bizPkg] = $this->createPlanWithUser('business', true, 10);

        // Create 4 active members while on Business
        for ($i = 1; $i <= 4; $i++) {
            WorkspaceMember::create([
                'workspace_id' => $ws->id,
                'name' => "Member {$i}",
                'email' => "m{$i}@example.com",
                'role' => 'CS',
                'status' => 'active',
                'permissions' => ['dashboard'],
            ]);
        }

        // Pending invite created before downgrade
        $pending = WorkspaceMember::create([
            'workspace_id' => $ws->id,
            'name' => 'Pending 5',
            'email' => 'm5@example.com',
            'role' => 'CS',
            'status' => 'pending',
            'invite_token' => str_repeat('a', 64),
            'invite_expires_at' => now()->addDays(7),
            'permissions' => ['dashboard'],
        ]);

        // Downgrade owner to Pro (limit 3)
        $proPkg = Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 50000,
            'is_active' => true,
        ]);
        PackageEntitlement::create(['package_id' => $proPkg->id, 'key' => 'team_feature', 'value' => '1', 'value_type' => 'boolean']);
        PackageEntitlement::create(['package_id' => $proPkg->id, 'key' => 'team_members_max', 'value' => '3', 'value_type' => 'integer']);
        Subscription::where('user_id', $owner->id)->update(['package_id' => $proPkg->id]);

        // Accept pending invite must fail because activeCount (4) >= limit (3)
        $this->get(route('workspace.invite.accept', ['token' => $pending->invite_token]))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertSame('pending', $pending->fresh()->status);

        // Team page stays accessible, active members stay active, over-limit warning is shown
        $this->actingAs($owner)
            ->withSession([
                'active_workspace_id' => $ws->id,
                'active_workspace_owner_id' => $owner->id,
                'original_user_id' => $owner->id,
            ])
            ->get(route('dashboard.team.index'))
            ->assertOk()
            ->assertSee('Melebihi limit paket (5 dari 3)');

        // New invite is rejected
        $this->actingAs($owner)
            ->withSession([
                'active_workspace_id' => $ws->id,
                'active_workspace_owner_id' => $owner->id,
                'original_user_id' => $owner->id,
            ])
            ->post(route('dashboard.team.invite'), [
                'name' => 'Member 6',
                'email' => 'm6@example.com',
                'role' => 'CS',
            ])
            ->assertSessionHas('error');

        // AuditLogger warning when context is missing
        \Illuminate\Support\Facades\Auth::logout();
        session()->flush();
        Log::spy();
        $this->assertNull(AuditLogger::log('No Context Test', 'team', null, null, null));
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_audit_log_gating_pro_locked_business_and_enterprise_allowed(): void
    {
        [$proUser, $proWs] = $this->createPlanWithUser('pro', true, 3);
        [$bizUser, $bizWs] = $this->createPlanWithUser('business', true, 10);
        [$entUser, $entWs] = $this->createPlanWithUser('enterprise', true, 999999, true);

        $this->actingAs($proUser)
            ->withSession(['active_workspace_id' => $proWs->id, 'active_workspace_owner_id' => $proUser->id, 'original_user_id' => $proUser->id])
            ->get(route('dashboard.audit-logs.index'))
            ->assertSee('Audit Log Aktivitas');

        // Pro is blocked by check.feature:audit_logs (renders feature_placeholder with upgrade prompt)
        $this->assertFalse(app(\App\Services\EntitlementService::class)->canAccessMenu($proUser, 'audit_logs'));

        $this->actingAs($bizUser)
            ->withSession(['active_workspace_id' => $bizWs->id, 'active_workspace_owner_id' => $bizUser->id, 'original_user_id' => $bizUser->id])
            ->get(route('dashboard.audit-logs.index'))
            ->assertOk();

        $this->actingAs($entUser)
            ->withSession(['active_workspace_id' => $entWs->id, 'active_workspace_owner_id' => $entUser->id, 'original_user_id' => $entUser->id])
            ->get(route('dashboard.audit-logs.index'))
            ->assertOk();
    }

    public function test_idor_between_workspaces_and_session_termination_logged(): void
    {
        [$ownerA, $wsA] = $this->createPlanWithUser('business', true, 10);
        [$ownerB, $wsB] = $this->createPlanWithUser('business', true, 10);

        $memberB = WorkspaceMember::create([
            'workspace_id' => $wsB->id,
            'name' => 'Secret B',
            'email' => 'secret-b@example.com',
            'role' => 'CS',
            'status' => 'active',
            'permissions' => ['dashboard'],
        ]);

        AuditLog::create([
            'workspace_id' => $wsB->id,
            'user_id' => $ownerB->id,
            'category' => 'team',
            'activity' => 'RAHASIA_WORKSPACE_B',
        ]);

        $sessionA = [
            'active_workspace_id' => $wsA->id,
            'active_workspace_owner_id' => $ownerA->id,
            'original_user_id' => $ownerA->id,
        ];

        // Workspace A cannot update or delete Workspace B member
        $this->actingAs($ownerA)->withSession($sessionA)
            ->put(route('dashboard.team.update', $memberB->id), [
                'name' => 'Hacked',
                'role' => 'CS',
                'permissions' => ['dashboard'],
            ])
            ->assertStatus(404);

        $this->actingAs($ownerA)->withSession($sessionA)
            ->delete(route('dashboard.team.destroy', $memberB->id))
            ->assertStatus(404);

        // Workspace A audit log view does not expose Workspace B logs
        $this->actingAs($ownerA)->withSession($sessionA)
            ->get(route('dashboard.audit-logs.index'))
            ->assertOk()
            ->assertDontSee('RAHASIA_WORKSPACE_B');

        // Session termination when removed member accesses Workspace B
        $removedUser = User::create([
            'name' => 'Secret B',
            'email' => 'secret-b@example.com',
            'status' => 'active',
        ]);
        $removedUser->forceFill(['email_verified_at' => now(), 'onboarding_completed' => true])->save();
        $memberB->delete();

        $this->actingAs($removedUser)
            ->withSession([
                'active_workspace_id' => $wsB->id,
                'active_workspace_owner_id' => $ownerB->id,
                'original_user_id' => $removedUser->id,
            ])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $wsB->id,
            'user_id' => $removedUser->id,
            'category' => 'team',
        ]);
    }
}
