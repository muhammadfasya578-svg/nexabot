<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Models\User;
use App\Models\ActivityLog;
use App\Mail\TeamInviteMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class TeamController extends Controller
{
    private const OWNER_ONLY_PERMISSIONS = ['team_management', 'billing', 'subscription'];

    /**
     * Resolve whether the real authenticated actor is the workspace owner or a member.
     */
    protected function resolveActorContext(Workspace $workspace): array
    {
        $originalUserId = (int) (session('original_user_id') ?? Auth::id());
        $isOwner = ($originalUserId === (int) $workspace->owner_id);
        $actorUser = User::find($originalUserId) ?? Auth::user();
        $actorMember = null;

        if (!$isOwner && $actorUser) {
            $actorMember = WorkspaceMember::where('workspace_id', $workspace->id)
                ->where('email', $actorUser->email)
                ->where('status', 'active')
                ->first();
        }

        return [$isOwner, $actorUser, $actorMember];
    }

    /**
     * Count active members plus non-expired pending invitations.
     */
    protected function countBillableMembers(int $workspaceId): int
    {
        return WorkspaceMember::where('workspace_id', $workspaceId)
            ->where(function ($q) {
                $q->where('status', 'active')
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'pending')
                            ->where(function ($q3) {
                                $q3->whereNull('invite_expires_at')
                                    ->orWhere('invite_expires_at', '>', now());
                            });
                    });
            })
            ->count();
    }

    /**
     * Display settings page with team members.
     */
    public function index()
    {
        $workspaceId = session('active_workspace_id');
        $workspace = Workspace::findOrFail($workspaceId);

        // Package limits check via EntitlementService
        $owner = $workspace->owner;
        $entitlements = app(\App\Services\EntitlementService::class);
        $packageSlug = $entitlements->plan($owner)?->slug ?? 'basic';
        $teamMembersMax = $entitlements->limit($owner, 'team_members_max', 0);
        $canCustomPermissions = $entitlements->canAccessMenu($owner, 'audit_logs');

        // Use central EntitlementService check to block non-paying tiers
        if (!$entitlements->can($owner, 'team_feature')) {
            return view('dashboard.settings.team-locked', compact('workspace', 'packageSlug'));
        }

        $members = WorkspaceMember::where('workspace_id', $workspace->id)->get();

        $maxUsers = $teamMembersMax >= 999999 ? 'Unlimited' : $teamMembersMax;
        $currentUsersCount = $this->countBillableMembers($workspace->id);
        $isOverLimit = ($teamMembersMax < 999999 && $currentUsersCount > $teamMembersMax);

        // Available permission list
        $availablePermissions = [
            'dashboard' => 'Dashboard',
            'inbox' => 'Inbox',
            'contacts' => 'Contacts',
            'whatsapp_devices' => 'WhatsApp Devices',
            'leads_crm' => 'Leads CRM',
            'ai_lead_assistant' => 'AI Lead Assistant',
            'broadcast' => 'Broadcast',
            'ai_follow_up' => 'AI Follow Up',
            'analytics_dashboard' => 'Analytics Dashboard',
            'live_monitoring' => 'Live Monitoring',
            'ai_settings' => 'AI Settings',
            'knowledge_base' => 'Knowledge Base',
            'subscription' => 'Subscription',
            'billing' => 'Billing',
            'invoice' => 'Invoice',
            'team_management' => 'Team Management',
        ];

        return view('dashboard.settings.team', compact(
            'workspace',
            'members',
            'packageSlug',
            'maxUsers',
            'currentUsersCount',
            'isOverLimit',
            'canCustomPermissions',
            'availablePermissions'
        ));
    }

    /**
     * Invite a new team member.
     */
    public function invite(Request $request)
    {
        $workspaceId = session('active_workspace_id');
        $workspace = Workspace::findOrFail($workspaceId);

        // Package limit check via EntitlementService
        $owner = $workspace->owner;
        $entitlements = app(\App\Services\EntitlementService::class);
        $teamMembersMax = $entitlements->limit($owner, 'team_members_max', 0);

        if (!$entitlements->can($owner, 'team_feature') || $teamMembersMax <= 0) {
            return redirect()->route('dashboard.subscription')->with('error', 'Fitur ini tidak tersedia untuk paket Anda.');
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'email'       => 'required|email|max:255',
            'role'        => 'nullable|string|max:50',
            'permissions' => 'nullable|array',
        ]);

        // If email is already invited
        $existing = WorkspaceMember::where('workspace_id', $workspace->id)
            ->where('email', $validated['email'])
            ->first();

        if ($existing) {
            return redirect()->back()->with('error', 'Email ini sudah diundang ke workspace Anda.');
        }

        // Check max invited users limit (active + non-expired pending)
        $membersCount = $this->countBillableMembers($workspace->id);
        if ($teamMembersMax < 999999 && $membersCount >= $teamMembersMax) {
            return redirect()->back()->with('error', "Batas maksimal anggota tim untuk paket Anda ({$teamMembersMax}) telah tercapai.");
        }

        // Prevent inviting owner's own email
        if (strtolower($validated['email']) === strtolower($owner->email)) {
            return redirect()->back()->with('error', 'Email pemilik workspace tidak dapat diundang sebagai anggota.');
        }

        [$isOwner, $actorUser, $actorMember] = $this->resolveActorContext($workspace);

        // Only allow customizing permissions on Business/Enterprise tier (via EntitlementService)
        $hasCustomPermissions = $entitlements->canAccessMenu($owner, 'audit_logs');
        $permissions = $validated['permissions'] ?? [];
        if (!$hasCustomPermissions) {
            $permissions = [
                'dashboard', 'inbox', 'contacts', 'whatsapp_devices', 'leads_crm',
                'ai_lead_assistant', 'broadcast', 'ai_follow_up', 'analytics_dashboard',
                'live_monitoring', 'ai_settings', 'knowledge_base', 'subscription', 'billing', 'invoice'
            ];
        } elseif (!$isOwner) {
            // Non-owner cannot grant owner-only permissions or permissions they do not possess
            foreach ($permissions as $perm) {
                if (in_array($perm, self::OWNER_ONLY_PERMISSIONS, true)) {
                    abort(403, 'Hanya pemilik workspace yang dapat memberikan izin sensitif (' . $perm . ').');
                }
                if (!$actorMember || !$actorMember->hasPermission($perm)) {
                    abort(403, 'Anda tidak dapat memberikan izin yang tidak Anda miliki (' . $perm . ').');
                }
            }
        }

        // Create member with 64-char unique token & 7-day expiry
        $member = WorkspaceMember::create([
            'workspace_id' => $workspace->id,
            'name'         => $validated['name'],
            'email'        => $validated['email'],
            'role'         => $validated['role'] ?? 'Tim',
            'status'       => 'pending',
            'invite_token' => Str::random(64),
            'invite_expires_at' => now()->addDays(7),
            'permissions'  => $permissions,
        ]);

        // Send email
        $acceptUrl = route('workspace.invite.accept', ['token' => $member->invite_token]);
        $mailSent = true;
        try {
            Mail::to($member->email)->send(new TeamInviteMail($member, $workspace->name, $acceptUrl));
            $member->update([
                'invite_delivery_status' => 'sent',
                'invite_sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $mailSent = false;
            $member->update(['invite_delivery_status' => 'failed']);
            \Log::error('Failed to send team invitation mail', [
                'workspace_id' => $workspace->id,
                'member_id' => $member->id,
                'error' => $e->getMessage(),
            ]);
        }

        // Log activity
        $actorEmail = $actorUser?->email ?? Auth::user()->email;
        ActivityLog::create([
            'user_id' => $owner->id,
            'action' => sprintf('[Owner - %s] mengirim undangan tim ke %s', $actorEmail, $member->email),
        ]);

        \App\Services\AuditLogger::log('Mengundang anggota tim baru', 'team', [
            'email' => $member->email,
            'name' => $member->name,
            'delivery_status' => $mailSent ? 'sent' : 'failed',
        ]);

        if (!$mailSent) {
            return redirect()->back()->with('error', 'Undangan dibuat tapi email gagal terkirim, klik kirim ulang');
        }

        return redirect()->back()->with('success', 'Undangan tim berhasil dikirim ke ' . $member->email);
    }

    /**
     * Update member permissions/name.
     */
    public function update(Request $request, $id)
    {
        $workspaceId = session('active_workspace_id');
        $member = WorkspaceMember::where('workspace_id', $workspaceId)->findOrFail($id);

        $workspace = Workspace::findOrFail($workspaceId);
        $owner = $workspace->owner;
        $entitlements = app(\App\Services\EntitlementService::class);
        $canCustomPermissions = $entitlements->canAccessMenu($owner, 'audit_logs');

        if (strtolower($member->email) === strtolower($owner->email)) {
            abort(403, 'Pemilik workspace tidak dapat diubah melalui manajemen anggota.');
        }

        [$isOwner, $actorUser, $actorMember] = $this->resolveActorContext($workspace);

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'role'        => 'nullable|string|max:50',
            'permissions' => 'nullable|array',
        ]);

        // Non-owner cannot change their own role or permissions
        if (!$isOwner && $actorMember && (int) $actorMember->id === (int) $member->id) {
            abort(403, 'Anda tidak diizinkan mengubah role atau izin Anda sendiri.');
        }

        // Update name and role
        $member->name = $validated['name'];
        $member->role = $validated['role'] ?? ($member->role ?? 'Tim');

        // Only allow customizing permissions on Business/Enterprise tier (via EntitlementService)
        if ($canCustomPermissions) {
            $newPermissions = array_values(array_unique($validated['permissions'] ?? []));
            $oldPermissions = is_array($member->permissions) ? $member->permissions : [];

            if (!$isOwner) {
                foreach (self::OWNER_ONLY_PERMISSIONS as $sensitive) {
                    $wasPresent = in_array($sensitive, $oldPermissions, true);
                    $isPresent = in_array($sensitive, $newPermissions, true);
                    if ($wasPresent !== $isPresent) {
                        abort(403, 'Hanya pemilik workspace yang dapat memberikan atau mencabut izin ' . $sensitive . '.');
                    }
                }

                $addedPermissions = array_diff($newPermissions, $oldPermissions);
                foreach ($addedPermissions as $added) {
                    if (!$actorMember || !$actorMember->hasPermission($added)) {
                        abort(403, 'Anda tidak dapat memberikan izin yang tidak Anda miliki (' . $added . ').');
                    }
                }
            }

            $member->permissions = $newPermissions;
        }

        $member->save();

        // Log activity
        $actorEmail = $actorUser?->email ?? Auth::user()->email;
        $actorRole = $isOwner ? 'Owner' : 'Team Member';

        ActivityLog::create([
            'user_id' => $owner->id,
            'action' => sprintf('[%s - %s] mengubah detail anggota tim %s', $actorRole, $actorEmail, $member->email),
        ]);

        \App\Services\AuditLogger::log('Mengubah detail anggota tim', 'team', [
            'email' => $member->email,
            'name' => $member->name,
        ]);

        return redirect()->back()->with('success', 'Detail anggota tim berhasil diperbarui.');
    }

    /**
     * Remove a member from the team.
     */
    public function destroy($id)
    {
        $workspaceId = session('active_workspace_id');
        $member = WorkspaceMember::where('workspace_id', $workspaceId)->findOrFail($id);

        $workspace = Workspace::findOrFail($workspaceId);
        $owner = $workspace->owner;

        if (strtolower($member->email) === strtolower($owner->email)) {
            abort(403, 'Pemilik workspace tidak dapat dihapus.');
        }

        [$isOwner, $actorUser] = $this->resolveActorContext($workspace);

        $email = $member->email;
        $member->delete();

        // Log activity
        $actorEmail = $actorUser?->email ?? Auth::user()->email;
        $actorRole = $isOwner ? 'Owner' : 'Team Member';

        ActivityLog::create([
            'user_id' => $owner->id,
            'action' => sprintf('[%s - %s] menghapus anggota tim %s', $actorRole, $actorEmail, $email),
        ]);

        \App\Services\AuditLogger::log('Menghapus anggota tim', 'team', [
            'email' => $email,
        ]);

        return redirect()->back()->with('success', 'Anggota tim ' . $email . ' berhasil dihapus.');
    }

    /**
     * Resend the invite with a fresh 64-char token & 7-day expiry.
     */
    public function resend($id)
    {
        $workspaceId = session('active_workspace_id');
        $member = WorkspaceMember::where('workspace_id', $workspaceId)
            ->where('status', 'pending')
            ->findOrFail($id);

        $workspace = Workspace::findOrFail($workspaceId);
        $owner = $workspace->owner;

        $member->invite_token = Str::random(64);
        $member->invite_expires_at = now()->addDays(7);
        $member->save();

        $acceptUrl = route('workspace.invite.accept', ['token' => $member->invite_token]);
        $mailSent = true;
        try {
            Mail::to($member->email)->send(new TeamInviteMail($member, $workspace->name, $acceptUrl));
            $member->update([
                'invite_delivery_status' => 'sent',
                'invite_sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $mailSent = false;
            $member->update(['invite_delivery_status' => 'failed']);
            \Log::error('Failed to resend team invitation mail', [
                'workspace_id' => $workspace->id,
                'member_id' => $member->id,
                'error' => $e->getMessage(),
            ]);
        }

        // Log activity
        [$isOwner, $actorUser] = $this->resolveActorContext($workspace);
        $actorEmail = $actorUser?->email ?? Auth::user()->email;
        $actorRole = $isOwner ? 'Owner' : 'Team Member';

        ActivityLog::create([
            'user_id' => $owner->id,
            'action' => sprintf('[%s - %s] mengirim ulang undangan tim ke %s', $actorRole, $actorEmail, $member->email),
        ]);

        \App\Services\AuditLogger::log('Mengirim ulang undangan tim', 'team', [
            'email' => $member->email,
            'member_id' => $member->id,
            'delivery_status' => $mailSent ? 'sent' : 'failed',
        ]);

        if (!$mailSent) {
            return redirect()->back()->with('error', 'Undangan dibuat tapi email gagal terkirim, klik kirim ulang');
        }

        return redirect()->back()->with('success', 'Undangan tim berhasil dikirim ulang ke ' . $member->email);
    }

    /**
     * Accept a team invite via random 64-char token.
     */
    public function acceptInvite(string $token)
    {
        $member = WorkspaceMember::where('invite_token', $token)->firstOrFail();
        $workspace = $member->workspace;

        if ($member->status === 'active') {
            return redirect()->route('login')->with('success', 'Undangan sudah diterima sebelumnya. Silakan login.');
        }

        if ($member->isInviteExpired()) {
            $actorId = User::where('email', $member->email)->value('id') ?? $workspace?->owner_id;
            \App\Services\AuditLogger::log('Undangan tim kedaluwarsa saat diakses', 'team', [
                'email' => $member->email,
                'member_id' => $member->id,
            ], $actorId, $workspace?->id);

            return response()->view('auth.invite-expired', [
                'member' => $member,
                'workspace' => $workspace,
            ], 410);
        }

        // Enforce member limit when invitation is accepted
        $owner = $workspace?->owner;
        if ($owner) {
            $entitlements = app(\App\Services\EntitlementService::class);
            if (!$entitlements->can($owner, 'team_feature')) {
                \App\Services\AuditLogger::log('Penolakan penerimaan undangan: paket owner tidak mendukung fitur tim', 'team', [
                    'email' => $member->email,
                    'member_id' => $member->id,
                ], $owner->id, $workspace->id);
                return redirect()->route('login')->with('error', 'Fitur Anggota Tim tidak aktif pada paket pemilik workspace.');
            }

            $teamMembersMax = $entitlements->limit($owner, 'team_members_max', 0);
            $activeCount = WorkspaceMember::where('workspace_id', $workspace->id)->where('status', 'active')->count();
            if ($teamMembersMax < 999999 && $activeCount >= $teamMembersMax) {
                \App\Services\AuditLogger::log('Penolakan penerimaan undangan: melebihi batas anggota paket', 'team', [
                    'email' => $member->email,
                    'member_id' => $member->id,
                    'active_count' => $activeCount,
                    'limit' => $teamMembersMax,
                ], $owner->id, $workspace->id);
                return redirect()->route('login')->with('error', "Batas maksimal anggota tim untuk workspace ini ({$teamMembersMax}) telah tercapai.");
            }
        }

        $member->status = 'active';
        $member->joined_at = now();
        $member->invite_token = null;
        $member->invite_expires_at = null;
        $member->save();

        // Log activity under workspace owner & AuditLogger
        $actorId = User::where('email', $member->email)->value('id') ?? $workspace->owner_id;
        ActivityLog::create([
            'user_id' => $workspace->owner_id,
            'action' => sprintf('[Team Member - %s] menerima undangan bergabung', $member->email),
        ]);

        \App\Services\AuditLogger::log('Menerima undangan tim', 'team', [
            'email' => $member->email,
            'member_id' => $member->id,
        ], $actorId, $workspace->id);

        return redirect()->route('login')->with('success', 'Undangan tim berhasil diterima! Silakan masuk menggunakan Google dengan email: ' . $member->email);
    }

    /**
     * View Audit Logs (Business / Enterprise Package Only).
     */
    public function auditLogs(Request $request)
    {
        $workspaceId = session('active_workspace_id');
        $workspace = Workspace::findOrFail($workspaceId);

        $owner = $workspace->owner;
        $entitlements = app(\App\Services\EntitlementService::class);
        $packageSlug = $entitlements->plan($owner)?->slug ?? 'basic';

        if (!$entitlements->canAccessMenu($owner, 'audit_logs')) {
            return response()->view('dashboard.feature_placeholder', [
                'user' => $owner,
                'title' => 'Audit Log Aktivitas',
                'icon' => 'history',
                'description' => 'Audit Log Aktivitas hanya tersedia pada paket Business atau Enterprise. Upgrade paket Anda untuk memantau seluruh aktivitas tim.',
                'hasActiveSubscription' => false,
            ], 403);
        }

        // Load members of this workspace for the filter dropdown
        $members = \App\Models\WorkspaceMember::where('workspace_id', $workspace->id)
            ->where('status', 'active')
            ->get();
        
        // Also add the owner to the users filter list
        $users = collect([$owner]);
        foreach ($members as $member) {
            $userObj = \App\Models\User::where('email', $member->email)->first();
            if ($userObj) {
                $users->push($userObj);
            }
        }
        $users = $users->unique('id');

        // Query audit logs
        $query = \App\Models\AuditLog::with('user')
            ->where('workspace_id', $workspace->id);

        // Filter by user
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by category
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        // Search query
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('activity', 'like', "%{$search}%")
                  ->orWhere('detail', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('device', 'like', "%{$search}%")
                  ->orWhereHas('user', function($qu) use ($search) {
                      $qu->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Fetch logs for this workspace owner
        $logs = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        // 1. Workspace Activity aggregates
        $activityTrend = [];
        $activityTrendLabels = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $activityTrendLabels[] = now()->subDays($i)->format('d M');
            $activityTrend[] = \App\Models\AuditLog::where('workspace_id', $workspace->id)
                ->whereDate('created_at', $date)
                ->count();
        }

        $categoryCounts = \App\Models\AuditLog::where('workspace_id', $workspace->id)
            ->select('category', \DB::raw('count(*) as total'))
            ->groupBy('category')
            ->pluck('total', 'category')
            ->toArray();

        // Ensure all categories exist in the array with at least 0
        $categories = ['auth', 'inbox', 'crm', 'broadcast', 'follow_up', 'ai', 'team', 'billing'];
        $categoryData = [];
        foreach ($categories as $cat) {
            $categoryData[$cat] = $categoryCounts[$cat] ?? 0;
        }

        // 2. Team Performance aggregates
        $leaderboard = \App\Models\AuditLog::where('workspace_id', $workspace->id)
            ->select('user_id', \DB::raw('count(*) as total'))
            ->whereNotNull('user_id')
            ->with('user')
            ->groupBy('user_id')
            ->orderBy('total', 'desc')
            ->get();

        $userBreakdown = [];
        foreach ($users as $u) {
            $breakdown = \App\Models\AuditLog::where('workspace_id', $workspace->id)
                ->where('user_id', $u->id)
                ->select('category', \DB::raw('count(*) as total'))
                ->groupBy('category')
                ->pluck('total', 'category')
                ->toArray();
            
            $formattedBreakdown = [];
            foreach ($categories as $cat) {
                $formattedBreakdown[$cat] = $breakdown[$cat] ?? 0;
            }

            $userBreakdown[$u->id] = [
                'name' => $u->name,
                'email' => $u->email,
                'avatar' => $u->avatar,
                'total' => array_sum($breakdown),
                'breakdown' => $formattedBreakdown
            ];
        }
        
        // Sort by total desc
        uasort($userBreakdown, function($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        return view('dashboard.settings.audit-logs', compact(
            'workspace', 
            'logs', 
            'users',
            'activityTrend',
            'activityTrendLabels',
            'categoryData',
            'leaderboard',
            'userBreakdown'
        ));
    }

    /**
     * Update workspace name and slug.
     */
    public function updateWorkspace(Request $request)
    {
        $workspaceId = session('active_workspace_id');
        $workspace = Workspace::findOrFail($workspaceId);

        // Security check: Only real authenticated workspace owner can change name/slug
        [$isOwner] = $this->resolveActorContext($workspace);
        if (!$isOwner) {
            return redirect()->back()->with('error', 'Hanya pemilik workspace (owner) yang dapat memperbarui nama & slug workspace.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                'unique:workspaces,slug,' . $workspace->id,
            ],
        ]);

        // Convert slug to lowercase just to be clean
        $validated['slug'] = strtolower($validated['slug']);

        $workspace->update($validated);

        // Log activity
        ActivityLog::create([
            'user_id' => $workspace->owner_id,
            'action' => sprintf('[Owner - %s] mengubah nama workspace menjadi "%s" dan slug menjadi "%s"', Auth::user()->email, $workspace->name, $workspace->slug),
        ]);

        \App\Services\AuditLogger::log('Mengubah pengaturan workspace', 'team', [
            'name' => $workspace->name,
            'slug' => $workspace->slug,
        ]);

        return redirect()->back()->with('success', 'Workspace berhasil diperbarui.');
    }
}
