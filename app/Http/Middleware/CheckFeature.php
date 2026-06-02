<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFeature
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $subscription = $user->activeSubscription();
        
        if (!$subscription) {
            return redirect()->route('dashboard.subscription')
                ->with('error', 'Anda memerlukan paket aktif untuk mengakses fitur ini.');
        }

        // Check if feature is available in package
        if (!$this->hasFeature($subscription->package->slug, $feature)) {
            return redirect()->back()
                ->with('error', 'Fitur ini tidak tersedia di paket Anda. Silakan upgrade untuk mengakses.');
        }

        return $next($request);
    }

    /**
     * Check if package has specific feature.
     */
    private function hasFeature(string $packageSlug, string $feature): bool
    {
        $features = [
            'basic' => [
                'ai_reply',
                'device_limit_1',
                'daily_reply_100',
            ],
            'pro' => [
                'ai_reply',
                'device_limit_3',
                'daily_reply_1000',
                'knowledge_base',
                'broadcast',
            ],
            'business' => [
                'ai_reply',
                'device_limit_10',
                'daily_reply_unlimited',
                'knowledge_base',
                'broadcast',
                'automation',
                'api_access',
                'analytics',
                'team_members',
            ],
        ];

        return isset($features[$packageSlug]) && in_array($feature, $features[$packageSlug]);
    }
}
