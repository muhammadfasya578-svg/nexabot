<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AdminAuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 60;

    public function showLogin()
    {
        $guard = Auth::guard('admin');
        if ($guard->check() && $guard->user()?->isAdminUser()) {
            return redirect()->route('admin.index');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower(trim($credentials['email']));
        $ip = (string) $request->ip();
        $emailIpKey = "admin_login:{$email}|{$ip}";
        $ipOnlyKey = "admin_login_ip:{$ip}";

        if (
            RateLimiter::tooManyAttempts($emailIpKey, self::MAX_ATTEMPTS)
            || RateLimiter::tooManyAttempts($ipOnlyKey, self::MAX_ATTEMPTS)
        ) {
            $seconds = max(
                RateLimiter::availableIn($emailIpKey),
                RateLimiter::availableIn($ipOnlyKey)
            );

            AuditLogger::logSystem('Login admin diblokir sementara (rate limit/lockout)', 'admin_auth', [
                'email' => $email,
                'retry_after_seconds' => $seconds,
                'user_agent' => (string) $request->userAgent(),
            ]);

            return redirect()->back()
                ->withInput($request->only('email', 'remember'))
                ->with('error', "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.");
        }

        $guard = Auth::guard('admin');
        $remember = $request->boolean('remember');

        if ($guard->attempt(['email' => $email, 'password' => $credentials['password']], $remember)) {
            $user = $guard->user();

            if (!$user || !$user->isAdminUser() || $user->status === 'suspended') {
                $guard->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                RateLimiter::hit($emailIpKey, self::LOCKOUT_SECONDS);
                RateLimiter::hit($ipOnlyKey, self::LOCKOUT_SECONDS);

                AuditLogger::logSystem('Percobaan login admin ditolak (bukan role admin atau ditangguhkan)', 'admin_auth', [
                    'email' => $email,
                    'reason' => $user?->status === 'suspended' ? 'suspended' : 'not_admin_role',
                    'user_agent' => (string) $request->userAgent(),
                ], $user?->id);

                return redirect()->back()
                    ->withInput($request->only('email', 'remember'))
                    ->with('error', 'Email atau password salah, atau akun tidak memiliki akses admin.');
            }

            RateLimiter::clear($emailIpKey);
            RateLimiter::clear($ipOnlyKey);

            $request->session()->regenerate();

            AuditLogger::logSystem('Login admin berhasil', 'admin_auth', [
                'email' => $email,
                'roles' => $user->getRoleNames()->values()->all(),
                'user_agent' => (string) $request->userAgent(),
            ], $user->id);

            return redirect()->intended(route('admin.index'));
        }

        RateLimiter::hit($emailIpKey, self::LOCKOUT_SECONDS);
        RateLimiter::hit($ipOnlyKey, self::LOCKOUT_SECONDS);

        AuditLogger::logSystem('Login admin gagal (kredensial tidak valid)', 'admin_auth', [
            'email' => $email,
            'user_agent' => (string) $request->userAgent(),
        ]);

        return redirect()->back()
            ->withInput($request->only('email', 'remember'))
            ->with('error', 'Email atau password salah, atau akun tidak memiliki akses admin.');
    }

    public function logout(Request $request)
    {
        $guard = Auth::guard('admin');
        $user = $guard->user();

        if ($user) {
            AuditLogger::logSystem('Logout admin', 'admin_auth', [
                'email' => $user->email,
                'user_agent' => (string) $request->userAgent(),
            ], $user->id);
        }

        $guard->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
