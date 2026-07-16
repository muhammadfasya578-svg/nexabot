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
    /**
     * Display settings page with team members.
     */
    public function index()
    {
        $workspaceId = session('active_workspace_id');
        $workspace = Workspace::findOrFail($workspaceId);

        // Package limits check
        $owner = $workspace->owner;
        $activeSub = $owner->activeSubscription();
        $packageSlug = $activeSub ? $activeSub->package->slug : 'basic';
        $features = config('package_features.' . $packageSlug, config('package_features.default'));
        $teamMembersMax = $features['team_members_max'] ?? 0;

        // Custom check for legacy basic package which had no team member feature
        if ($teamMembersMax <= 0 && $packageSlug !== 'business' && $packageSlug !== 'business-ai') {
            return view('dashboard.settings.team-locked', compact('workspace', 'packageSlug'));
        }

        $members = WorkspaceMember::where('workspace_id', $workspace->id)->get();

        $maxUsers = $teamMembersMax >= 999999 ? 'Unlimited' : $teamMembersMax;
        $currentUsersCount = $members->count();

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

        return view('dashboard.settings.team', compact('workspace', 'members', 'packageSlug', 'maxUsers', 'currentUsersCount', 'availablePermissions'));
    }

    /**
     * Invite a new team member.
     */
    public function invite(Request $request)
    {
        $workspaceId = session('active_workspace_id');
        $workspace = Workspace::findOrFail($workspaceId);

        // Package limit check
        $owner = $workspace->owner;
        $activeSub = $owner->activeSubscription();
        $packageSlug = $activeSub ? $activeSub->package->slug : 'basic';
        $features = config('package_features.' . $packageSlug, config('package_features.default'));
        $teamMembersMax = $features['team_members_max'] ?? 0;

        if ($teamMembersMax <= 0 && $packageSlug !== 'business' && $packageSlug !== 'business-ai') {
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

        // Check max invited users limit
        $membersCount = WorkspaceMember::where('workspace_id', $workspace->id)->count();
        if ($membersCount >= $teamMembersMax) {
            return redirect()->back()->with('error', "Batas maksimal anggota tim untuk paket Anda ({$teamMembersMax}) telah tercapai.");
        }

        // Only allow customizing permissions on Business/Enterprise package
        $hasCustomPermissions = in_array($packageSlug, ['business', 'enterprise', 'business-ai']);
        $permissions = $validated['permissions'] ?? [];
        if (!$hasCustomPermissions) {
            $permissions = [
                'dashboard', 'inbox', 'contacts', 'whatsapp_devices', 'leads_crm',
                'ai_lead_assistant', 'broadcast', 'ai_follow_up', 'analytics_dashboard',
                'live_monitoring', 'ai_settings', 'knowledge_base', 'subscription', 'billing', 'invoice'
            ];
        }

        // Create member
        $member = WorkspaceMember::create([
            'workspace_id' => $workspace->id,
            'name'         => $validated['name'],
            'email'        => $validated['email'],
            'role'         => $validated['role'] ?? 'Tim',
            'status'       => 'pending',
            'permissions'  => $permissions,
        ]);

        // Send email
        $acceptUrl = route('workspace.invite.accept', ['id' => $member->id]);
        try {
            Mail::to($member->email)->send(new TeamInviteMail($member, $workspace->name, $acceptUrl));
        } catch (\Exception $e) {
            \Log::error('Failed to send team invitation mail: ' . $e->getMessage());
        }

        // Log activity
        $actorEmail = Auth::user()->email;
        ActivityLog::create([
            'user_id' => $owner->id,
            'action' => sprintf('[Owner - %s] mengirim undangan tim ke %s', $actorEmail, $member->email),
        ]);

        \App\Services\AuditLogger::log('Mengundang anggota tim baru', 'team', [
            'email' => $member->email,
            'name' => $member->name,
        ]);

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
        $activeSub = $owner->activeSubscription();
        $packageSlug = $activeSub ? $activeSub->package->slug : 'basic';

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'role'        => 'nullable|string|max:50',
            'permissions' => 'nullable|array',
        ]);

        // Update name and role
        $member->name = $validated['name'];
        $member->role = $validated['role'] ?? ($member->role ?? 'Tim');

        // Only allow customizing permissions on Business/Enterprise package
        if (in_array($packageSlug, ['business', 'enterprise', 'business-ai'])) {
            $member->permissions = $validated['permissions'] ?? [];
        }

        $member->save();

        // Log activity
        $originalUserId = session('original_user_id') ?? Auth::id();
        $actor = User::find($originalUserId);
        $actorRole = ($originalUserId === $owner->id) ? 'Owner' : 'Team Member';

        ActivityLog::create([
            'user_id' => $owner->id,
            'action' => sprintf('[%s - %s] mengubah detail anggota tim %s', $actorRole, $actor->email, $member->email),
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

        $email = $member->email;
        $member->delete();

        // Log activity
        $originalUserId = session('original_user_id') ?? Auth::id();
        $actor = User::find($originalUserId);
        $actorRole = ($originalUserId === $owner->id) ? 'Owner' : 'Team Member';

        ActivityLog::create([
            'user_id' => $owner->id,
            'action' => sprintf('[%s - %s] menghapus anggota tim %s', $actorRole, $actor->email, $email),
        ]);

        \App\Services\AuditLogger::log('Menghapus anggota tim', 'team', [
            'email' => $email,
        ]);

        return redirect()->back()->with('success', 'Anggota tim ' . $email . ' berhasil dihapus.');
    }

    /**
     * Resend the invite.
     */
    public function resend($id)
    {
        $workspaceId = session('active_workspace_id');
        $member = WorkspaceMember::where('workspace_id', $workspaceId)
            ->where('status', 'pending')
            ->findOrFail($id);

        $workspace = Workspace::findOrFail($workspaceId);
        $owner = $workspace->owner;

        $acceptUrl = route('workspace.invite.accept', ['id' => $member->id]);
        try {
            Mail::to($member->email)->send(new TeamInviteMail($member, $workspace->name, $acceptUrl));
        } catch (\Exception $e) {
            \Log::error('Failed to resend team invitation mail: ' . $e->getMessage());
        }

        // Log activity
        $originalUserId = session('original_user_id') ?? Auth::id();
        $actor = User::find($originalUserId);
        $actorRole = ($originalUserId === $owner->id) ? 'Owner' : 'Team Member';

        ActivityLog::create([
            'user_id' => $owner->id,
            'action' => sprintf('[%s - %s] mengirim ulang undangan tim ke %s', $actorRole, $actor->email, $member->email),
        ]);

        return redirect()->back()->with('success', 'Undangan tim berhasil dikirim ulang ke ' . $member->email);
    }

    /**
     * Accept a team invite.
     */
    public function acceptInvite($id)
    {
        $member = WorkspaceMember::findOrFail($id);

        if ($member->status === 'active') {
            return redirect()->route('login')->with('success', 'Undangan sudah diterima sebelumnya. Silakan login.');
        }

        $member->status = 'active';
        $member->joined_at = now();
        $member->save();

        // Log activity under workspace owner
        $workspace = $member->workspace;
        ActivityLog::create([
            'user_id' => $workspace->owner_id,
            'action' => sprintf('[Team Member - %s] menerima undangan bergabung', $member->email),
        ]);

        return redirect()->route('login')->with('success', 'Undangan tim berhasil diterima! Silakan masuk menggunakan Google dengan email: ' . $member->email);
    }

    /**
     * View Audit Logs (Business Package Only).
     */
    public function auditLogs(Request $request)
    {
        $workspaceId = session('active_workspace_id');
        $workspace = Workspace::findOrFail($workspaceId);

        $owner = $workspace->owner;
        $activeSub = $owner->activeSubscription();
        $packageSlug = $activeSub ? $activeSub->package->slug : 'basic';

        if (!in_array($packageSlug, ['business', 'enterprise', 'business-ai'])) {
            return view('dashboard.settings.team-locked', compact('workspace', 'packageSlug'));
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

        // Security check: Only workspace owner can change name/slug
        if (Auth::id() !== $workspace->owner_id) {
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

        return redirect()->back()->with('success', 'Workspace berhasil diperbarui.');
    }
}
