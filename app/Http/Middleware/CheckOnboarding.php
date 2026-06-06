<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckOnboarding
{
    /**
     * Handle an incoming request.
     *
     * NOTE: The activation checklist completion check (celebration redirect)
     * has intentionally been removed from this middleware.
     * It now only runs in two specific intentional places:
     *   1. DashboardController@index  — when user opens the main dashboard page
     *   2. AISettingController@testChat — when the bot replies to a test chat
     *
     * This prevents false positives from old DB data causing premature redirects.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->onboarding_completed) {
            // Check if route is allowed during onboarding
            $allowedRoutes = [
                'dashboard',
                'dashboard.subscription',
                'dashboard.subscription.activate',
                'dashboard.billing',
                'dashboard.profile',
                'dashboard.profile.update',
                'logout',
            ];

            $routeName = $request->route()?->getName();

            // Always allow any dashboard.onboarding.* route
            $isOnboardingRoute = $routeName && str_starts_with($routeName, 'dashboard.onboarding.');

            // Also allow AI settings API routes so user can connect AI during onboarding wizard
            $isAiSettingsApi = $routeName && in_array($routeName, [
                'dashboard.ai-settings.connection',
                'dashboard.ai-settings.validate',
                'dashboard.ai-settings.fetch-models',
                'dashboard.ai-settings.select-model',
            ]);

            if (!$isOnboardingRoute && !$isAiSettingsApi && $routeName && !in_array($routeName, $allowedRoutes)) {
                // For AJAX/JSON requests, return 403 JSON instead of a redirect
                if ($request->expectsJson() || $request->is('dashboard/onboarding/*')) {
                    return response()->json(['error' => 'Onboarding belum selesai.'], 403);
                }
                return redirect()->route('dashboard')
                    ->with('warning', 'Silakan selesaikan konfigurasi awal (onboarding wizard) terlebih dahulu.');
            }
        }

        return $next($request);
    }
}
