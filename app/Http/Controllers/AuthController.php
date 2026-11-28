<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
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
            $user = Auth::user();
            if ($user && $user->hasAnyRole(['Super Admin', 'Admin', 'Developer', 'Support', 'Finance', 'Marketing'])) {
                return redirect()->intended('/admin');
            }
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
        if (!app(\App\Services\EntitlementService::class)->can($owner, 'team_feature')) {
            \App\Services\AuditLogger::log('Penolakan login tim: paket owner tidak mendukung fitur tim', 'team', ['email' => $validated['email']], $owner->id, $workspace->id);
            return redirect()->route('login')->with('error', 'Fitur Anggota Tim hanya tersedia untuk workspace dengan paket yang mendukung fitur tim.');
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

            if (!$member || $member->isInviteExpired()) {
                \App\Services\AuditLogger::log('Penolakan login tim: keanggotaan tidak aktif atau kedaluwarsa', 'team', ['email' => $email], $workspace->owner_id, $workspace->id);
                return redirect()->route('login')->with('error', $member?->isInviteExpired() ? 'Undangan tim Anda telah kedaluwarsa. Minta pemilik workspace untuk mengirim ulang.' : 'Akses ditolak. Keanggotaan tim Anda tidak aktif.');
            }

            // Verify owner has team_feature entitlement
            $owner = $workspace->owner;
            $entitlements = app(\App\Services\EntitlementService::class);
            if (!$entitlements->can($owner, 'team_feature')) {
                \App\Services\AuditLogger::log('Penolakan login tim: paket owner tidak mendukung fitur tim', 'team', ['email' => $email], $owner->id, $workspace->id);
                return redirect()->route('login')->with('error', 'Fitur Anggota Tim hanya tersedia untuk workspace dengan paket yang mendukung fitur tim.');
            }

            // Automatically activate the status if it was pending (enforce member limit on accept)
            if ($member->status === 'pending') {
                $teamMax = $entitlements->limit($owner, 'team_members_max', 0);
                $activeCount = WorkspaceMember::where('workspace_id', $workspace->id)->where('status', 'active')->count();
                if ($teamMax < 999999 && $activeCount >= $teamMax) {
                    \App\Services\AuditLogger::log('Penolakan aktivasi undangan tim: batas anggota tercapai', 'team', ['email' => $email], $owner->id, $workspace->id);
                    return redirect()->route('login')->with('error', "Batas maksimal anggota tim untuk workspace ini ({$teamMax}) telah tercapai.");
                }
                $member->update([
                    'status' => 'active',
                    'joined_at' => now(),
                    'invite_token' => null,
                    'invite_expires_at' => null,
                ]);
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
                $user->forceFill(['email_verified_at' => now()])->save();
            } else {
                $user->update([
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                ]);
                if (!$user->hasVerifiedEmail()) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }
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
            $user->forceFill(['email_verified_at' => now()])->save();

            $user->provisionStarterSubscription();
        } else {
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
            ]);
            if (!$user->hasVerifiedEmail()) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
        }

        if ($user->status === 'suspended') {
            return redirect()->route('login')->with('error', 'Akun Anda ditangguhkan. Silakan hubungi admin.');
        }

        if ($user->isAdminUser()) {
            return redirect()->route('login')->with('error', 'Akun admin tidak dapat masuk melalui login pengguna atau Google OAuth.');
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
        $member = null;
        if (!$isOwner) {
            $member = WorkspaceMember::where('workspace_id', $workspace->id)
                ->where('email', $user->email)
                ->whereIn('status', ['active', 'pending'])
                ->first();

            if ($member) {
                $isMember = true;
            }
        }

        if (!$isOwner && !$isMember) {
            abort(403, 'Akses ke workspace ini ditolak.');
        }

        // Enforce team_feature entitlement for team workspace
        if (!$isOwner) {
            $owner = $workspace->owner;
            $entitlements = app(\App\Services\EntitlementService::class);
            if (!$entitlements->can($owner, 'team_feature')) {
                \App\Services\AuditLogger::log('Penolakan akses workspace tim: paket owner tidak mendukung fitur tim', 'team', ['workspace_id' => $workspace->id], $user->id, $workspace->id);
                return redirect()->back()->with('error', 'Fitur Anggota Tim hanya tersedia untuk workspace dengan paket yang mendukung fitur tim.');
            }
            if ($member && $member->isInviteExpired()) {
                \App\Services\AuditLogger::log('Penolakan akses workspace tim: undangan kedaluwarsa', 'team', ['workspace_id' => $workspace->id], $user->id, $workspace->id);
                return redirect()->back()->with('error', 'Undangan tim Anda telah kedaluwarsa.');
            }
            if ($member && $member->status === 'pending') {
                $teamMax = $entitlements->limit($owner, 'team_members_max', 0);
                $activeCount = WorkspaceMember::where('workspace_id', $workspace->id)->where('status', 'active')->count();
                if ($teamMax < 999999 && $activeCount >= $teamMax) {
                    \App\Services\AuditLogger::log('Penolakan aktivasi undangan tim: batas anggota tercapai', 'team', ['workspace_id' => $workspace->id], $user->id, $workspace->id);
                    return redirect()->back()->with('error', "Batas maksimal anggota tim untuk workspace ini ({$teamMax}) telah tercapai.");
                }
                $member->update([
                    'status' => 'active',
                    'joined_at' => now(),
                    'invite_token' => null,
                    'invite_expires_at' => null,
                ]);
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
                    'google_id' => '1234557890_' . rand(1, 1000), // fixed potential syntax issue
                    'avatar' => 'https://avatars.githubusercontent.com/u/10101010?v=4',
                    'status' => 'active'
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();

                $user->provisionStarterSubscription();
            } else {
                if (!$user->hasVerifiedEmail()) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }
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
        $member = null;
        if (!$isOwner) {
            $member = WorkspaceMember::where('workspace_id', $workspace->id)
                ->where('email', $user->email)
                ->whereIn('status', ['active', 'pending'])
                ->first();

            if ($member) {
                $isMember = true;
            }
        }

        if (!$isOwner && !$isMember) {
            abort(403, 'Akses ke workspace ini ditolak.');
        }

        // Enforce team_feature entitlement for team workspace
        if (!$isOwner) {
            $owner = $workspace->owner;
            $entitlements = app(\App\Services\EntitlementService::class);
            if (!$entitlements->can($owner, 'team_feature')) {
                \App\Services\AuditLogger::log('Penolakan akses workspace tim: paket owner tidak mendukung fitur tim', 'team', ['workspace_id' => $workspace->id], $user->id, $workspace->id);
                return redirect()->back()->with('error', 'Fitur Anggota Tim hanya tersedia untuk workspace dengan paket yang mendukung fitur tim.');
            }
            if ($member && $member->isInviteExpired()) {
                \App\Services\AuditLogger::log('Penolakan akses workspace tim: undangan kedaluwarsa', 'team', ['workspace_id' => $workspace->id], $user->id, $workspace->id);
                return redirect()->back()->with('error', 'Undangan tim Anda telah kedaluwarsa.');
            }
            if ($member && $member->status === 'pending') {
                $teamMax = $entitlements->limit($owner, 'team_members_max', 0);
                $activeCount = WorkspaceMember::where('workspace_id', $workspace->id)->where('status', 'active')->count();
                if ($teamMax < 999999 && $activeCount >= $teamMax) {
                    \App\Services\AuditLogger::log('Penolakan aktivasi undangan tim: batas anggota tercapai', 'team', ['workspace_id' => $workspace->id], $user->id, $workspace->id);
                    return redirect()->back()->with('error', "Batas maksimal anggota tim untuk workspace ini ({$teamMax}) telah tercapai.");
                }
                $member->update([
                    'status' => 'active',
                    'joined_at' => now(),
                    'invite_token' => null,
                    'invite_expires_at' => null,
                ]);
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
     * Handle normal login.
     */
    public function login(LoginRequest $request)
    {
        // Rate limiter check
        $throttleKey = Str::lower($request->input('email')) . '|' . $request->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey);
            return redirect()->back()
                ->withInput($request->only('email', 'remember'))
                ->with('error', 'Terlalu banyak percobaan login. Silakan coba lagi dalam ' . $seconds . ' detik.');
        }

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            // Success: clear rate limiter
            \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);

            $request->session()->regenerate();

            $user = Auth::user();
            
            // Check status
            if ($user->status === 'suspended') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->with('error', 'Akun Anda ditangguhkan. Silakan hubungi admin.');
            }

            if ($user->isAdminUser()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->with('error', 'Akun admin harus masuk melalui halaman login admin.');
            }

            ActivityLogger::log('Login sukses via email/password', $user);

            // Set session workspace variables if not set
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

            session([
                'active_workspace_id' => $ownedWorkspace->id,
                'active_workspace_owner_id' => $user->id,
                'original_user_id' => $user->id,
            ]);

            return redirect()->intended('/dashboard');
        }

        // Fail: hit rate limiter
        \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60);

        return redirect()->back()
            ->withInput($request->only('email', 'remember'))
            ->with('error', 'Kredensial yang Anda masukkan salah.');
    }

    /**
     * Handle user registration.
     */
    public function register(RegisterRequest $request)
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'status' => 'active',
        ]);

        $user->provisionStarterSubscription();

        event(new Registered($user));

        Auth::login($user);

        ActivityLogger::log('Pendaftaran akun baru sukses', $user);

        // Create personal workspace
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

        session([
            'active_workspace_id' => $ownedWorkspace->id,
            'active_workspace_owner_id' => $user->id,
            'original_user_id' => $user->id,
        ]);

        return redirect()->route('dashboard');
    }

    /**
     * Show Forgot Password page.
     */
    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    /**
     * Send Reset Password Link.
     */
    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email'], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.exists' => 'Email tidak terdaftar di sistem kami.',
        ]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            $user = User::where('email', $request->email)->first();
            ActivityLogger::log('Permintaan reset password dikirim', $user);

            return redirect()->back()->with('success', 'Tautan untuk mereset password telah dikirim ke email Anda.');
        }

        return redirect()->back()->with('error', 'Gagal mengirim email reset password.');
    }

    /**
     * Show Reset Password form.
     */
    public function showResetPassword(Request $request, $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->email
        ]);
    }

    /**
     * Process Reset Password.
     */
    public function resetPassword(ResetPasswordRequest $request)
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                Auth::login($user);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            $user = Auth::user();
            ActivityLogger::log('Password berhasil direset', $user);

            return redirect()->route('dashboard')->with('success', 'Password Anda berhasil diperbarui.');
        }

        return redirect()->back()
            ->withInput($request->only('email'))
            ->with('error', 'Tautan reset password kedaluwarsa atau tidak valid.');
    }

    /**
     * Show Email Verification notice.
     */
    public function showVerificationNotice()
    {
        return Auth::user()->hasVerifiedEmail()
            ? redirect()->route('dashboard')
            : view('auth.verify-email');
    }

    /**
     * Verify email.
     */
    public function verifyEmail(Request $request)
    {
        $user = User::findOrFail($request->route('id'));

        if (!hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
            abort(403, 'Tautan verifikasi tidak valid.');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard')->with('success', 'Email sudah diverifikasi sebelumnya.');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
            ActivityLogger::log('Email berhasil diverifikasi', $user);
        }

        return redirect()->route('dashboard')->with('success', 'Email Anda berhasil diverifikasi!');
    }

    /**
     * Resend verification email.
     */
    public function resendVerificationEmail(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        ActivityLogger::log('Kirim ulang tautan verifikasi email', $request->user());

        return back()->with('success', 'Tautan verifikasi baru telah dikirim ke alamat email Anda.');
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request)
    {
        if (Auth::check()) {
            \App\Services\AuditLogger::log('Logout dari aplikasi', 'auth');
            ActivityLogger::log('Logout dari aplikasi');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
