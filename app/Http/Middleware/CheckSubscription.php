<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->hasActiveSubscription()) {
            return redirect()->route('dashboard.subscription')
                ->with('error', 'Silakan aktifkan paket langganan untuk melanjutkan.');
        }

        return $next($request);
    }
}
