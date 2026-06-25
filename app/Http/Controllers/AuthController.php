<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Show the login page.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->intended('/dashboard');
        }
        return view('auth.login');
    }

    /**
     * Redirect to Google OAuth provider.
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Initialize Team Login request.
     */
    public function initTeamLogin(Request $request)
    {
        $validated = $request->validate([
            'workspace_slug' => 'required|string',
            'email' => 'required|email',
        ]);

        $slug = Str::slug($validated['workspace_slug']);
        $workspace = Workspace::where('slug', $slug)->first();

        if (!$workspace) {
            return redirect()->route('login')->with('error', 'Workspace tidak ditemukan.');
        }

        // Verify team member status
        $member = WorkspaceMember::where('workspace_id', $workspace->id)
            ->where('email', $validated['email'])
            ->first();

        if (!$member) {
            return redirect()->route('login')->with('error', 'Anda belum diundang ke workspace ini.');
        }

        if (!in_array($member->status, ['active', 'pending'])) {
            return redirect()->route('login')->with('error', 'Undangan tim Anda tidak aktif.');
        }

        // Check package constraints of workspace owner
        $owner = $workspace->owner;
        $activeSub = $owner ? $owner->activeSubscription() : null;
        $packageSlug = $activeSub ? $activeSub->package->slug : 'basic';

        if (!in_array($packageSlug, ['business', 'business-ai'])) {
            return redirect()->route('login')->with('error', 'Fitur Anggota Tim hanya tersedia untuk workspace dengan paket Business aktif.');
        }

        // Store details in session for callback validation
        session([
            'team_login_workspace' => $slug,
            'team_login_email' => $validated['email'],
        ]);

        return redirect()->route('auth.google');
    }

    /**
     * Handle the Google OAuth callback.
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            \Log::error('Google Login Error: ' . $e->getMessage(), [
                'exception' => $e,
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return redirect()->route('login')->with('error', 'Gagal masuk menggunakan akun Google. Silakan coba lagi.');
        }

        $email = $googleUser->getEmail();

        // Case A: Team Login Flow
        if (session()->has('team_login_workspace') && session()->has('team_login_email')) {
            $expectedEmail = session('team_login_email');
            $workspaceSlug = session('team_login_workspace');

            // Clear credentials immediately from session
            session()->forget(['team_login_workspace', 'team_login_email']);

            if (strtolower($email) !== strtolower($expectedEmail)) {
                return redirect()->route('login')->with('error', 'Email Google Anda (' . $email . ') tidak cocok dengan email tim yang dimasukkan (' . $expectedEmail . ').');
            }

            $workspace = Workspace::where('slug', $workspaceSlug)->first();
            if (!$workspace) {
                return redirect()->route('login')->with('error', 'Workspace tidak ditemukan.');
            }

            $member = WorkspaceMember::where('workspace_id', $workspace->id)
                ->where('email', $email)
                ->whereIn('status', ['active', 'pending'])
                ->first();

            if (!$member) {
                return redirect()->route('login')->with('error', 'Akses ditolak. Keanggotaan tim Anda tidak aktif.');
            }

            // Automatically activate the status if it was pending
            if ($member->status === 'pending') {
                $member->update(['status' => 'active', 'joined_at' => now()]);
            }

            // Verify owner has Business subscription
            $owner = $workspace->owner;
            $activeSub = $owner ? $owner->activeSubscription() : null;
            $packageSlug = $activeSub ? $activeSub->package->slug : 'basic';

            if (!in_array($packageSlug, ['business', 'business-ai'])) {
                return redirect()->route('login')->with('error', 'Fitur Anggota Tim hanya tersedia untuk workspace dengan paket Business aktif.');
            }

            // Find or create local user
            $user = User::where('email', $email)->first();
            if (!$user) {
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $email,
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'status' => 'active',
                    'password' => null,
                ]);
            } else {
                $user->update([
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                ]);
            }

            // Log the user in
            Auth::login($user, true);

            // Record login
            $member->update(['last_login_at' => now()]);

            // Set session workspace variables
            session([
                'active_workspace_id' => $workspace->id,
                'active_workspace_owner_id' => $workspace->owner_id,
                'original_user_id' => $user->id,
            ]);

            \App\Services\AuditLogger::log('Login ke workspace tim', 'auth', ['workspace' => $workspace->name], $user->id, $workspace->id);

            return redirect()->route('dashboard');
        }

        // Case B: Normal Login Flow
        $user = User::where('email', $email)->first();

        if (!$user) {
            $user = User::create([
                'name' => $googleUser->getName(),
                'email' => $email,
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'status' => 'active',
                'password' => null,
            ]);
        } else {
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
            ]);
        }

        if ($user->status === 'suspended') {
            return redirect()->route('login')->with('error', 'Akun Anda ditangguhkan. Silakan hubungi admin.');
        }

        // Log the user in
        Auth::login($user, true);

        // Find or create personal workspace
        $ownedWorkspace = Workspace::where('owner_id', $user->id)->first();
        if (!$ownedWorkspace) {
            $slug = Str::slug($user->name);
            if (empty($slug)) {
                $slug = 'workspace-' . $user->id;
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

        // Fetch team memberships (both active and pending are allowed)
        $teamWorkspaces = Workspace::whereIn('id', function($query) use ($email) {
            $query->select('workspace_id')
                ->from('workspace_members')
                ->where('email', $email)
                ->whereIn('status', ['active', 'pending']);
        })->get();

        // If user has no other team workspaces, log directly into personal workspace
        if ($teamWorkspaces->isEmpty()) {
            session([
                'active_workspace_id' => $ownedWorkspace->id,
                'active_workspace_owner_id' => $user->id,
                'original_user_id' => $user->id,
            ]);
            \App\Services\AuditLogger::log('Login ke aplikasi', 'auth', null, $user->id, $ownedWorkspace->id);
            return redirect()->intended('/dashboard');
        }

        // Otherwise, redirect to workspace selector
        return redirect()->route('workspace.select');
    }

    /**
     * Show Workspace Selector page.
     */
    public function showWorkspaceSelector()
    {
        $user = Auth::user();
        $ownedWorkspace = Workspace::where('owner_id', $user->id)->first();
        
        $teamWorkspaces = Workspace::whereIn('id', function($query) use ($user) {
            $query->select('workspace_id')
                ->from('workspace_members')
                ->where('email', $user->email)
                ->whereIn('status', ['active', 'pending']);
        })->get();

        return view('auth.workspace-select', compact('ownedWorkspace', 'teamWorkspaces'));
    }

    /**
     * Handle workspace selection submission.
     */
    public function selectWorkspace(Request $request)
    {
        $validated = $request->validate([
            'workspace_id' => 'required|integer',
        ]);

        $user = Auth::user();
        $workspace = Workspace::findOrFail($validated['workspace_id']);

        // Authorize access
        $isOwner = $workspace->owner_id === $user->id;
        $isMember = false;
        if (!$isOwner) {
            $member = WorkspaceMember::where('workspace_id', $workspace->id)
                ->where('email', $user->email)
                ->whereIn('status', ['active', 'pending'])
                ->first();

            if ($member) {
                $isMember = true;
                // Auto-activate pending member
                if ($member->status === 'pending') {
                    $member->update(['status' => 'active', 'joined_at' => now()]);
                }
            }
        }

        if (!$isOwner && !$isMember) {
            abort(403, 'Akses ke workspace ini ditolak.');
        }

        // Enforce active Business subscription for team workspace
        if (!$isOwner) {
            $owner = $workspace->owner;
            $activeSub = $owner ? $owner->activeSubscription() : null;
            $packageSlug = $activeSub ? $activeSub->package->slug : 'basic';

            if (!in_array($packageSlug, ['business', 'business-ai'])) {
                return redirect()->back()->with('error', 'Fitur Anggota Tim hanya tersedia untuk workspace dengan paket Business aktif.');
            }
        }

        // Set session workspace variables
        session([
            'active_workspace_id' => $workspace->id,
            'active_workspace_owner_id' => $workspace->owner_id,
            'original_user_id' => $user->id,
        ]);

        \App\Services\AuditLogger::log('Memilih workspace: ' . $workspace->name, 'auth', ['workspace_id' => $workspace->id], $user->id, $workspace->id);

        return redirect()->route('dashboard');
    }

    /**
     * Staging bypass login method for automated testing.
     */
    public function localBypass(Request $request)
    {
        if (env('APP_DEBUG') === true || app()->environment('local', 'staging')) {
            $email = $request->query('email', 'testuser@nexabot.click');
            $user = User::where('email', $email)->first();
            if (!$user) {
                $user = User::create([
                    'email' => $email,
                    'name' => 'Muhammad Fasya (Staging Test)',
                    'google_id' => '1234567890_' . rand(1, 1000),
                    'avatar' => 'https://avatars.githubusercontent.com/u/10101010?v=4',
                    'status' => 'active'
                ]);
            }
            Auth::login($user, true);
            
            // Set session workspace variables
            $workspace = Workspace::where('owner_id', $user->id)->first();
            if ($workspace) {
                session([
                    'active_workspace_id' => $workspace->id,
                    'active_workspace_owner_id' => $workspace->owner_id,
                    'original_user_id' => $user->id,
                ]);
                \App\Services\AuditLogger::log('Login via local bypass', 'auth', null, $user->id, $workspace->id);
            }
            
            if ($request->has('email')) {
                return redirect()->route('dashboard');
            }
            return redirect()->route('dashboard.subscription');
        }
        abort(404);
    }

    /**
     * Switch workspace directly via GET (used by sidebar quick-switch links).
     */
    public function switchWorkspaceDirect(Request $request, int $id)
    {
        $user = Auth::user();
        $workspace = Workspace::findOrFail($id);

        // Authorize: must be owner or member (active/pending)
        $isOwner  = $workspace->owner_id === $user->id;
        $isMember = false;
        if (!$isOwner) {
            $member = WorkspaceMember::where('workspace_id', $workspace->id)
                ->where('email', $user->email)
                ->whereIn('status', ['active', 'pending'])
                ->first();

            if ($member) {
                $isMember = true;
                // Auto-activate pending member
                if ($member->status === 'pending') {
                    $member->update(['status' => 'active', 'joined_at' => now()]);
                }
            }
        }

        if (!$isOwner && !$isMember) {
            abort(403, 'Akses ke workspace ini ditolak.');
        }

        // Enforce Business subscription for team workspace
        if (!$isOwner) {
            $owner     = $workspace->owner;
            $activeSub = $owner ? $owner->activeSubscription() : null;
            $pkgSlug   = $activeSub ? $activeSub->package->slug : 'basic';

            if (!in_array($pkgSlug, ['business', 'business-ai'])) {
                return redirect()->back()->with('error', 'Fitur Anggota Tim hanya tersedia untuk workspace dengan paket Business aktif.');
            }
        }

        // Resolve the actual original user (regardless of current impersonation)
        $originalUserId = session('original_user_id') ?? $user->id;

        session([
            'active_workspace_id'       => $workspace->id,
            'active_workspace_owner_id' => $workspace->owner_id,
            'original_user_id'          => $originalUserId,
        ]);

        \App\Services\AuditLogger::log('Beralih ke workspace: ' . $workspace->name, 'auth', ['workspace_id' => $workspace->id], $originalUserId, $workspace->id);

        return redirect()->route('dashboard')->with('success', 'Berhasil beralih ke workspace: ' . $workspace->name);
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request)
    {
        if (Auth::check()) {
            \App\Services\AuditLogger::log('Logout dari aplikasi', 'auth');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
