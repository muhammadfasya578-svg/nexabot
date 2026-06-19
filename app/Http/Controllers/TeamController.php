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

        if ($packageSlug === 'basic') {
            return redirect()->route('dashboard.subscription')
                ->with('error', 'Paket Basic Anda tidak mendukung fitur Team Management. Silakan upgrade ke paket Pro atau Business.');
        }

        $members = WorkspaceMember::where('workspace_id', $workspace->id)->get();

        $maxUsers = ($packageSlug === 'pro') ? 3 : 'Unlimited';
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

        if ($packageSlug === 'basic') {
            return redirect()->route('dashboard.subscription')->with('error', 'Fitur tidak tersedia untuk paket Basic.');
        }

        $membersCount = WorkspaceMember::where('workspace_id', $workspace->id)->count();
        if ($packageSlug === 'pro' && $membersCount >= 3) {
            return redirect()->back()->with('error', 'Batas maksimal anggota tim (3 user) untuk Paket Pro telah tercapai. Silakan upgrade ke paket Business untuk menambahkan anggota tim tanpa batas.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'permissions' => 'nullable|array',
        ]);

        // If email is already invited
        $existing = WorkspaceMember::where('workspace_id', $workspace->id)
            ->where('email', $validated['email'])
            ->first();

        if ($existing) {
            return redirect()->back()->with('error', 'Email ini sudah diundang ke workspace Anda.');
        }

        // If Pro, automatically assign all permissions
        $permissions = $validated['permissions'] ?? [];
        if ($packageSlug === 'pro') {
            $permissions = [
                'dashboard', 'inbox', 'contacts', 'whatsapp_devices', 'leads_crm',
                'ai_lead_assistant', 'broadcast', 'ai_follow_up', 'analytics_dashboard',
                'live_monitoring', 'ai_settings', 'knowledge_base', 'subscription', 'billing', 'invoice'
            ];
        }

        // Create member
        $member = WorkspaceMember::create([
            'workspace_id' => $workspace->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'status' => 'pending',
            'permissions' => $permissions,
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
            'name' => 'required|string|max:255',
            'permissions' => 'nullable|array',
        ]);

        // Update name
        $member->name = $validated['name'];

        // Only allow customizing permissions on Business package
        if ($packageSlug === 'business') {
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
    public function auditLogs()
    {
        $workspaceId = session('active_workspace_id');
        $workspace = Workspace::findOrFail($workspaceId);

        $owner = $workspace->owner;
        $activeSub = $owner->activeSubscription();
        $packageSlug = $activeSub ? $activeSub->package->slug : 'basic';

        // Restriction: Business package only
        if ($packageSlug !== 'business') {
            return redirect()->route('dashboard.subscription')
                ->with('error', 'Fitur Audit Log hanya tersedia untuk paket Business. Silakan tingkatkan paket Anda.');
        }

        // Fetch logs for this workspace owner
        $logs = ActivityLog::where('user_id', $owner->id)
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return view('dashboard.settings.audit-logs', compact('workspace', 'logs'));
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
