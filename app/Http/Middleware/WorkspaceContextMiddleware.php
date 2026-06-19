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

        // 2. If the user doesn't have an active workspace set in their session, resolve it
        if (!session()->has('active_workspace_id')) {
            // Find a workspace owned by this user
            $ownedWorkspace = Workspace::where('owner_id', $user->id)->first();
            
            if (!$ownedWorkspace) {
                // Generate a workspace for them automatically
                $slug = Str::slug($user->name);
                if (empty($slug)) {
                    $slug = 'workspace';
                }
                // Ensure slug is unique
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

            // Set session defaults
            session([
                'active_workspace_id' => $ownedWorkspace->id,
                'active_workspace_owner_id' => $user->id,
                'original_user_id' => $user->id,
            ]);
        }

        // 3. Swap user context if logged in as a team member
        $originalUserId = session('original_user_id') ?? $user->id;
        $ownerId = session('active_workspace_owner_id') ?? $user->id;

        // If accessing a team workspace (owned by someone else)
        if ($ownerId !== $originalUserId) {
            $owner = User::find($ownerId);
            $activeSub = $owner ? $owner->activeSubscription() : null;
            $packageSlug = $activeSub ? $activeSub->package->slug : 'basic';

            if ($packageSlug !== 'business') {
                // Find or create user's personal workspace
                $originalUser = User::find($originalUserId);
                $personalWorkspace = Workspace::where('owner_id', $originalUserId)->first();
                if (!$personalWorkspace && $originalUser) {
                    $slug = Str::slug($originalUser->name);
                    if (empty($slug)) {
                        $slug = 'workspace-' . $originalUserId;
                    }
                    $baseSlug = $slug;
                    $counter = 1;
                    while (Workspace::where('slug', $slug)->exists()) {
                        $slug = $baseSlug . '-' . $counter++;
                    }
                    $personalWorkspace = Workspace::create([
                        'owner_id' => $originalUserId,
                        'name' => $originalUser->name . "'s Workspace",
                        'slug' => $slug,
                    ]);
                }

                // Reset session to personal workspace
                session([
                    'active_workspace_id' => $personalWorkspace->id ?? null,
                    'active_workspace_owner_id' => $originalUserId,
                    'original_user_id' => $originalUserId,
                ]);

                return redirect()->route('dashboard')->with('error', 'Akses ke workspace tim ditolak karena pemilik workspace tidak memiliki paket Business aktif.');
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
                // Swap the authenticated user to the workspace owner
                Auth::setUser($owner);
                $request->setUserResolver(fn () => $owner);
                $request->attributes->set('tenant_id', $owner->id);
            }
        }

        return $next($request);
    }
}
