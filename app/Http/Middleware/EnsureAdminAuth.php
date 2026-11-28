<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse('admin');

        $guard = Auth::guard('admin');

        if (!$guard->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->guest(route('admin.login'));
        }

        $user = $guard->user();

        if (!$user || !$user->isAdminUser() || $user->status === 'suspended') {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }

            return redirect()->route('admin.login')
                ->with('error', 'Sesi admin tidak valid atau akun tidak memiliki akses admin.');
        }

        return $next($request);
    }
}
