<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\WorkspaceMember;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $originalUserId = session('original_user_id') ?? Auth::id();
        $ownerId = session('active_workspace_owner_id') ?? Auth::id();

        // 1. If they are the owner, they have full permissions
        if ($originalUserId === $ownerId) {
            return $next($request);
        }

        // 2. Fetch original user's email
        $originalUser = $request->attributes->get('original_user');
        if (!$originalUser) {
            $originalUser = \App\Models\User::find($originalUserId);
        }

        if (!$originalUser) {
            abort(403, 'Akses ditolak. Pengguna asli tidak ditemukan.');
        }

        // 3. Fetch workspace member record
        $member = WorkspaceMember::where('workspace_id', session('active_workspace_id'))
            ->where('email', $originalUser->email)
            ->where('status', 'active')
            ->first();

        if (!$member) {
            abort(403, 'Akses ditolak. Anda bukan anggota aktif dari workspace ini.');
        }

        // 4. Check permission
        if (!$member->hasPermission($permission)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Akses ditolak. Anda tidak memiliki izin untuk fitur ini.'], 403);
            }
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk fitur ini.');
        }

        return $next($request);
    }
}
