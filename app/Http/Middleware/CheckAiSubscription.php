<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAiSubscription
{
    /**
     * Handle an incoming request.
     * 
     * This middleware checks if the user has an active AI Subscription.
     * It is SEPARATE from the platform subscription check.
     * 
     * If no AI subscription is found, AI features are locked
     * but the platform continues to work normally.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string|null  $feature  Optional specific AI feature to check
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, ?string $feature = null): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }
            return redirect()->route('login');
        }

        $entitlements = app(\App\Services\EntitlementService::class);

        // Check if user has any active AI subscription (new system, legacy ai_expired_at, or grandfathered pro-ai/business-ai)
        if (!$entitlements->hasActiveAi($user)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'error' => 'Anda memerlukan AI Subscription aktif untuk menggunakan fitur ini.',
                    'ai_subscription_required' => true,
                    'upgrade_url' => route('dashboard.ai-subscription.index'),
                ], 403);
            }

            return response()->view('dashboard.ai-subscription.locked', [
                'user' => $user,
                'feature' => $feature,
            ]);
        }

        // If a specific feature is requested, check package entitlement AND AI plan capability
        if ($feature) {
            $hasPlatformAccess = match ($feature) {
                'ai_follow_up' => $entitlements->can($user, 'followup_enabled'),
                'knowledge_base' => $entitlements->limit($user, 'data_ai_entries_max', 0) > 0 || $entitlements->limit($user, 'kb_documents_max', 0) > 0,
                default => true,
            };

            $aiCheckKey = $feature === 'ai_follow_up' ? 'ai_auto_reply' : $feature;

            if (!$hasPlatformAccess || !$entitlements->can($user, $aiCheckKey)) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'error' => 'Fitur ini tidak tersedia di paket AI Anda saat ini. Silakan upgrade.',
                        'feature_locked' => true,
                        'feature' => $feature,
                        'upgrade_url' => route('dashboard.ai-subscription.index'),
                    ], 403);
                }

                return response()->view('dashboard.ai-subscription.feature-locked', [
                    'user' => $user,
                    'feature' => $feature,
                    'currentPlan' => $user->getActiveAiPlan(),
                ]);
            }

            // Check vision limit for vision-related features
            if (in_array($feature, ['vision_ai', 'ocr', 'document_reader', 'invoice_reader', 'screenshot_reader', 'product_image_analysis', 'identity_card_reader'])) {
                if ($user->isAiVisionLimitReached()) {
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'error' => 'Kuota Vision AI Anda telah habis untuk bulan ini. Upgrade paket untuk mendapatkan lebih banyak kuota.',
                            'vision_limit_reached' => true,
                            'upgrade_url' => route('dashboard.ai-subscription.index'),
                        ], 403);
                    }

                    return response()->view('dashboard.ai-subscription.vision-limit', [
                        'user' => $user,
                        'currentPlan' => $user->getActiveAiPlan(),
                    ]);
                }
            }
        }

        return $next($request);
    }
}
