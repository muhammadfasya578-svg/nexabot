<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminSessionMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*')) {
            config([
                'session.cookie' => config('auth.admin_session_cookie', 'nexabot-admin-session'),
                'session.path' => '/admin',
            ]);
        }

        return $next($request);
    }
}
