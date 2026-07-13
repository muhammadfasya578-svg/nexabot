<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ClientPortalMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string|null  $permission
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Find the client record matching the authenticated user's email
        $client = Client::where('email', $user->email)->first();

        if (!$client) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Akses ditolak. Anda bukan client yang terdaftar.'], 403);
            }
            abort(403, 'Akses ditolak. Anda bukan client yang terdaftar.');
        }

        // Self-heal: ensure the user has the 'Client' role to resolve Spatie permissions
        if (!$user->hasRole('Client')) {
            $user->assignRole('Client');
        }

        // Check required permission if passed
        if ($permission && !$user->can($permission)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Akses ditolak. Anda tidak memiliki izin untuk fitur ini.'], 403);
            }
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk fitur ini.');
        }

        // Store client in request attributes for controllers
        $request->attributes->set('client', $client);

        // Share the current client model globally with all blade views
        view()->share('currentClient', $client);

        return $next($request);
    }
}
