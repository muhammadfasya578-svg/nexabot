<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\SubscriptionExpiringMail;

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

        if ($user) {
            $this->checkSubscriptionWarning($user);
        }

        $originalUserId = session('original_user_id') ?? ($user ? $user->id : null);
        $ownerId = session('active_workspace_owner_id') ?? ($user ? $user->id : null);
        $isTeamMember = $originalUserId && $ownerId && ($originalUserId !== $ownerId);

        if ($user && !$user->onboarding_completed && !$isTeamMember) {
            // Check if route is allowed during onboarding
            $allowedRoutes = [
                'dashboard',
                'dashboard.subscription',
                'dashboard.subscription.activate',
                'dashboard.billing',
                'dashboard.profile',
                'dashboard.profile.update',
                'dashboard.profile.logout-others',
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

    /**
     * Check if user's subscription is expiring soon and send an email notification.
     */
    protected function checkSubscriptionWarning($user): void
    {
        try {
            $activeSub = $user->subscription()->with('package')->first();
            if ($activeSub && $activeSub->expired_at) {
                $expiringDaysLeft = (int) ceil(now()->diffInHours($activeSub->expired_at, false) / 24);

                // Scenario 1: Expiring in 1 to 3 days
                if ($expiringDaysLeft > 0 && $expiringDaysLeft <= 3 && $activeSub->status === 'active') {
                    $cacheKey = "user_{$user->id}_sub_warning_sent_{$activeSub->id}_{$expiringDaysLeft}";
                    if (!Cache::has($cacheKey)) {
                        Mail::to($user->email)->send(
                            new SubscriptionExpiringMail($user, $activeSub, $expiringDaysLeft)
                        );

                        // Save notification in database
                        $msg = $activeSub->package->price == 0 
                            ? "Masa aktif paket gratis {$activeSub->package->name} Anda tersisa {$expiringDaysLeft} hari lagi (berakhir pada {$activeSub->expired_at->format('d M Y')}). Silakan aktifkan kembali paket Anda."
                            : "Masa aktif paket {$activeSub->package->name} Anda tersisa {$expiringDaysLeft} hari lagi (berakhir pada {$activeSub->expired_at->format('d M Y')}). Silakan lakukan perpanjangan.";

                        \App\Models\Notification::create([
                            'user_id' => $user->id,
                            'type' => 'subscription_expiring',
                            'title' => 'Peringatan Langganan',
                            'message' => $msg,
                            'data' => [
                                'subscription_id' => $activeSub->id,
                                'days_left' => $expiringDaysLeft
                            ]
                        ]);

                        Cache::put($cacheKey, true, now()->addDay());
                    }
                }
                // Scenario 2: Already expired (days left <= 0 or status is not active)
                elseif ($expiringDaysLeft <= 0 || $activeSub->status !== 'active') {
                    $cacheKey = "user_{$user->id}_sub_expired_sent_{$activeSub->id}";
                    if (!Cache::has($cacheKey)) {
                        Mail::to($user->email)->send(
                            new SubscriptionExpiringMail($user, $activeSub, 0)
                        );

                        // Save expired notification in database
                        $msg = $activeSub->package->price == 0 
                            ? "Masa aktif paket gratis {$activeSub->package->name} Anda telah berakhir. Silakan aktifkan kembali paket Anda agar layanan chatbot tetap aktif."
                            : "Masa aktif paket {$activeSub->package->name} Anda telah berakhir. Silakan lakukan perpanjangan agar layanan chatbot tidak terhenti.";

                        \App\Models\Notification::create([
                            'user_id' => $user->id,
                            'type' => 'subscription_expired',
                            'title' => 'Paket Telah Berakhir',
                            'message' => $msg,
                            'data' => [
                                'subscription_id' => $activeSub->id,
                                'days_left' => 0
                            ]
                        ]);

                        Cache::put($cacheKey, true, now()->addDays(7));
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed to check subscription warning or send email: " . $e->getMessage());
        }
    }
}

