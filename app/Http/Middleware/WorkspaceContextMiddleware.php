<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class WorkspaceContextMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. If not authenticated, let auth middleware handle it
        if (!Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        // 2. Validate existing session workspace if present
        if (session()->has('active_workspace_id')) {
            $workspace = Workspace::find(session('active_workspace_id'));
            if (!$workspace) {
                session()->forget(['active_workspace_id', 'active_workspace_owner_id', 'original_user_id']);
            } else {
                // Ensure original_user_id is the currently authenticated user
                $origId = session('original_user_id') ?? $user->id;
                if ($origId !== $user->id) {
                    // If mismatch, reset original user and owner context based on the workspace
                    $origId = $user->id;
                    session([
                        'original_user_id' => $user->id,
                        'active_workspace_owner_id' => $workspace->owner_id,
                    ]);
                }

                $isOwner = ($workspace->owner_id === $origId);
                $isMember = false;
                if (!$isOwner) {
                    $isMember = WorkspaceMember::where('workspace_id', $workspace->id)
                        ->where('email', $user->email)
                        ->whereIn('status', ['active', 'pending'])
                        ->exists();
                }

                if (!$isOwner && !$isMember) {
                    $wasMemberSession = (int) $workspace->owner_id !== (int) $origId;
                    \Illuminate\Support\Facades\Log::warning('WorkspaceContextMiddleware: unauthorized or removed member workspace access', [
                        'workspace_id' => $workspace->id,
                        'user_id' => $origId,
                        'reason' => 'member_removed_or_unauthorized',
                    ]);
                    \App\Services\AuditLogger::log(
                        'Sesi anggota tim diputus (member_removed_or_unauthorized)',
                        'team',
                        ['reason' => 'member_removed_or_unauthorized'],
                        $origId,
                        $workspace->id
                    );

                    if ($wasMemberSession) {
                        Auth::logout();
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();
                        return redirect()->route('login')->with('error', 'Akses Anda ke workspace tim telah dicabut.');
                    }

                    // Unauthorized access to this workspace, clear session
                    session()->forget(['active_workspace_id', 'active_workspace_owner_id', 'original_user_id']);
                } else {
                    // Make sure all required session variables are populated
                    session([
                        'active_workspace_id' => $workspace->id,
                        'active_workspace_owner_id' => $workspace->owner_id,
                        'original_user_id' => $origId,
                    ]);
                }
            }
        }

        // 3. If no active workspace in session, resolve it
        if (!session()->has('active_workspace_id')) {
            // Find a workspace owned by this user
            $ownedWorkspace = Workspace::where('owner_id', $user->id)->first();

            // Count team workspaces they are a member of
            $teamWorkspacesCount = WorkspaceMember::where('email', $user->email)
                ->whereIn('status', ['active', 'pending'])
                ->count();

            // If no owned workspace exists, generate one automatically
            if (!$ownedWorkspace) {
                $slug = Str::slug($user->name);
                if (empty($slug)) {
                    $slug = 'workspace';
                }
                $baseSlug = $slug;
                $counter = 1;
                while (Workspace::where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $counter++;
                }

                $ownedWorkspace = Workspace::create([
                    'owner_id' => $user->id,
                    'name' => $user->name . "'s Workspace",
                    'slug' => $slug,
                ]);
            }

            // Total workspaces count
            $totalWorkspaces = 1 + $teamWorkspacesCount;

            // If the user has multiple workspaces, prompt them to select one
            if ($totalWorkspaces > 1) {
                return redirect()->route('workspace.select');
            }

            // Otherwise, default to the only workspace (which is their owned workspace)
            session([
                'active_workspace_id' => $ownedWorkspace->id,
                'active_workspace_owner_id' => $user->id,
                'original_user_id' => $user->id,
            ]);
        }

        // 4. Swap user context if logged in as a team member
        $originalUserId = session('original_user_id') ?? $user->id;
        $ownerId = session('active_workspace_owner_id') ?? $user->id;

        // If accessing a team workspace (owned by someone else)
        if ($ownerId !== $originalUserId) {
            // Verify if they are still a member of this workspace
            $originalUser = User::find($originalUserId);
            if (!$originalUser) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->with('error', 'Sesi Anda tidak valid.');
            }

            $member = WorkspaceMember::where('workspace_id', session('active_workspace_id'))
                ->where('email', $originalUser->email)
                ->whereIn('status', ['active', 'pending'])
                ->first();

            if (!$member || $member->isInviteExpired()) {
                $wsId = (int) session('active_workspace_id');
                $reason = !$member ? 'member_removed_or_inactive' : 'invite_expired';
                \Illuminate\Support\Facades\Log::warning('WorkspaceContextMiddleware: terminating member session', [
                    'workspace_id' => $wsId,
                    'user_id' => $originalUserId,
                    'reason' => $reason,
                ]);
                if ($wsId > 0) {
                    \App\Services\AuditLogger::log('Sesi anggota tim diputus (' . $reason . ')', 'team', ['reason' => $reason], $originalUserId, $wsId);
                }

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->with('error', 'Akses Anda ke workspace tim telah dicabut.');
            }

            // Check subscription of owner via EntitlementService
            $owner = User::find($ownerId);
            if (!app(\App\Services\EntitlementService::class)->can($owner, 'team_feature')) {
                $wsId = (int) session('active_workspace_id');
                \Illuminate\Support\Facades\Log::warning('WorkspaceContextMiddleware: terminating session due to owner plan lacking team_feature', [
                    'workspace_id' => $wsId,
                    'user_id' => $originalUserId,
                    'owner_id' => $ownerId,
                    'reason' => 'owner_plan_team_disabled',
                ]);
                if ($wsId > 0) {
                    \App\Services\AuditLogger::log('Sesi anggota tim diputus: paket owner tidak mendukung fitur tim', 'team', ['owner_id' => $ownerId], $originalUserId, $wsId);
                }

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('error', 'Akses ke workspace tim ditolak karena pemilik workspace tidak memiliki paket yang mendukung fitur tim.');
            }
        }

        $request->attributes->set('original_user_id', $originalUserId);

        if ($originalUserId !== $user->id) {
            $originalUser = User::find($originalUserId);
            if ($originalUser) {
                $request->attributes->set('original_user', $originalUser);
            } else {
                $request->attributes->set('original_user', $user);
            }
        } else {
            $request->attributes->set('original_user', $user);
        }

        if ($ownerId !== $user->id) {
            $owner = User::find($ownerId);
            if ($owner) {
                // Swap the authenticated user to the workspace owner across guards
                Auth::guard('web')->setUser($owner);
                Auth::setUser($owner);
                $request->setUserResolver(fn () => $owner);
                $request->attributes->set('tenant_id', $owner->id);
            }
        }

        return $next($request);
    }
}
