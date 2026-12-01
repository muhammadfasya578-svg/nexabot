<?php

namespace App\Services;

use App\Models\AiPlan;
use App\Models\AiSubscription;
use App\Models\AiTransaction;
use App\Models\AiUsage;
use App\Models\AIUsageLog;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AiSubscriptionService
{
    /**
     * Get all available AI plans for display.
     */
    public function getAvailablePlans()
    {
        return AiPlan::available()->get();
    }

    /**
     * Get purchasable AI plans (excludes coming soon).
     */
    public function getPurchasablePlans()
    {
        return AiPlan::purchasable()->get();
    }

    /**
     * Get user's active AI subscription.
     */
    public function getActiveSubscription(User $user): ?AiSubscription
    {
        return $user->activeAiSubscription();
    }

    /**
     * Activate an AI subscription for a user.
     */
    public function activateSubscription(User $user, AiPlan $plan, ?AiTransaction $transaction = null): AiSubscription
    {
        return DB::transaction(function () use ($user, $plan, $transaction) {
            // Check for existing active subscription
            $existingSub = $user->activeAiSubscription();

            if ($existingSub) {
                // If upgrading or same plan, extend from current expiry
                if ($existingSub->aiPlan && $existingSub->expired_at && $existingSub->expired_at->isFuture()) {
                    $baseDate = $existingSub->expired_at;
                } else {
                    $baseDate = now();
                }

                $existingSub->update([
                    'ai_plan_id' => $plan->id,
                    'expired_at' => $baseDate->copy()->addDays($plan->duration_days),
                    'status' => 'active',
                ]);

                // Also update legacy ai_expired_at for backward compatibility
                $user->update([
                    'ai_expired_at' => $existingSub->expired_at,
                ]);

                return $existingSub->fresh('aiPlan');
            }

            // Create new subscription
            $subscription = AiSubscription::create([
                'user_id' => $user->id,
                'ai_plan_id' => $plan->id,
                'started_at' => now(),
                'expired_at' => now()->addDays($plan->duration_days),
                'status' => 'active',
            ]);

            // Also update legacy ai_expired_at for backward compatibility
            $user->update([
                'ai_expired_at' => $subscription->expired_at,
            ]);

            // Send activation notification
            $this->sendNotification($user, 'ai_subscription_activated', 'AI Subscription Aktif', 
                "Paket {$plan->name} telah berhasil diaktifkan. Selamat menggunakan fitur AI NexaBot!", [
                    'plan_name' => $plan->name,
                    'expired_at' => $subscription->expired_at->format('d M Y'),
                ]);

            return $subscription->load('aiPlan');
        });
    }

    /**
     * Record AI usage.
     */
    public function recordUsage(User $user, string $type, string $feature, ?string $modelUsed = null, int $tokens = 0, array $metadata = []): ?AiUsage
    {
        $activeSub = $user->activeAiSubscription();

        // Do not record vision usage if the plan does not include Vision (vision_limit = 0)
        if ($type === 'vision' && $activeSub?->aiPlan && (int) $activeSub->aiPlan->vision_limit === 0) {
            return null;
        }

        return AiUsage::create([
            'user_id' => $user->id,
            'ai_subscription_id' => $activeSub?->id,
            'usage_type' => $type,
            'feature' => $feature,
            'model_used' => $modelUsed,
            'tokens_used' => $tokens,
            'metadata' => !empty($metadata) ? $metadata : null,
        ]);
    }

    /**
     * Check and send usage threshold notifications.
     */
    public function checkUsageThresholds(User $user): void
    {
        $activeSub = $user->activeAiSubscription();
        if (!$activeSub || !$activeSub->aiPlan) {
            return;
        }

        $plan = $activeSub->aiPlan;
        
        // Check vision usage
        if ($plan->vision_limit > 0) {
            $visionUsage = $activeSub->vision_usage_count;
            $visionLimit = $plan->vision_limit;
            $visionPercent = round(($visionUsage / $visionLimit) * 100);

            if ($visionPercent >= 100) {
                $this->sendNotification($user, 'ai_vision_exhausted', 'Vision AI Habis',
                    "Kuota Vision AI Anda telah habis ({$visionUsage}/{$visionLimit}). Upgrade paket untuk melanjutkan.", [
                        'usage' => $visionUsage,
                        'limit' => $visionLimit,
                    ]);
            } elseif ($visionPercent >= 80) {
                $this->sendNotification($user, 'ai_vision_warning', 'Vision AI Hampir Habis',
                    "Kuota Vision AI Anda hampir habis ({$visionUsage}/{$visionLimit}). Pertimbangkan untuk upgrade.", [
                        'usage' => $visionUsage,
                        'limit' => $visionLimit,
                    ]);
            }
        }
    }

    /**
     * Check for expiring subscriptions and send notifications.
     */
    public function checkExpiringSubscriptions(): void
    {
        // Find subscriptions expiring in 3 days
        $expiringSubs = AiSubscription::with(['user', 'aiPlan'])
            ->where('status', 'active')
            ->whereBetween('expired_at', [now(), now()->addDays(3)])
            ->get();

        foreach ($expiringSubs as $sub) {
            $daysLeft = max(1, (int) ceil(now()->diffInHours($sub->expired_at, false) / 24));
            
            $this->sendNotification($sub->user, 'ai_subscription_expiring', 'AI Subscription Akan Berakhir',
                "Paket AI {$sub->aiPlan->name} Anda akan berakhir dalam {$daysLeft} hari. Perpanjang sekarang agar layanan AI tetap aktif.", [
                    'plan_name' => $sub->aiPlan->name,
                    'expired_at' => $sub->expired_at->format('d M Y'),
                    'days_left' => $daysLeft,
                ]);
        }

        // Find expired subscriptions
        $expiredSubs = AiSubscription::with(['user', 'aiPlan'])
            ->where('status', 'active')
            ->where('expired_at', '<', now())
            ->get();

        foreach ($expiredSubs as $sub) {
            $sub->update(['status' => 'expired']);

            $this->sendNotification($sub->user, 'ai_subscription_expired', 'AI Subscription Berakhir',
                "Paket AI {$sub->aiPlan->name} Anda telah berakhir. Fitur AI tidak dapat digunakan. Perpanjang untuk mengaktifkan kembali.", [
                    'plan_name' => $sub->aiPlan->name,
                ]);
        }
    }

    /**
     * Get usage statistics for a user.
     */
    public function getUsageStats(User $user): array
    {
        $activeSub = $user->activeAiSubscription();
        
        if (!$activeSub) {
            return [
                'has_subscription' => false,
                'plan' => null,
                'text_usage' => 0,
                'vision_usage' => 0,
                'token_usage' => 0,
                'text_limit' => 0,
                'vision_limit' => 0,
                'token_limit' => 0,
                'text_percent' => 0,
                'vision_percent' => 0,
                'token_percent' => 0,
            ];
        }

        $plan = $activeSub->aiPlan;
        $startDate = $activeSub->started_at ?? now()->startOfMonth();

        $aiUsageTextCount = AiUsage::where('user_id', $user->id)
            ->where('usage_type', 'text')
            ->where('created_at', '>=', $startDate)
            ->count();

        $logTextCount = AIUsageLog::where('user_id', $user->id)
            ->where('status', 'success')
            ->where('created_at', '>=', $startDate)
            ->count();

        $textUsage = max($aiUsageTextCount, $logTextCount);

        $visionUsage = AiUsage::where('user_id', $user->id)
            ->where('usage_type', 'vision')
            ->where('created_at', '>=', $startDate)
            ->count();

        $aiUsageTokens = (int) AiUsage::where('user_id', $user->id)
            ->where('created_at', '>=', $startDate)
            ->sum('tokens_used');

        $logTokens = (int) AIUsageLog::where('user_id', $user->id)
            ->where('status', 'success')
            ->where('created_at', '>=', $startDate)
            ->sum('total_tokens');

        $tokenUsage = max($aiUsageTokens, $logTokens);

        $textLimit = (int) ($plan->text_limit ?? -1);
        $visionLimit = (int) ($plan->vision_limit ?? 0);
        $tokenLimit = (int) ($plan->token_limit ?? -1);

        return [
            'has_subscription' => true,
            'plan' => $plan,
            'subscription' => $activeSub,
            'text_usage' => $textUsage,
            'vision_usage' => $visionUsage,
            'token_usage' => $tokenUsage,
            'text_limit' => $textLimit,
            'vision_limit' => $visionLimit,
            'token_limit' => $tokenLimit,
            'text_percent' => $textLimit > 0 ? min(100, round(($textUsage / $textLimit) * 100)) : 0,
            'vision_percent' => $visionLimit > 0 ? min(100, round(($visionUsage / $visionLimit) * 100)) : 0,
            'token_percent' => $tokenLimit > 0 ? min(100, round(($tokenUsage / $tokenLimit) * 100)) : 0,
            'days_left' => $activeSub->days_left,
            'expired_at' => $activeSub->expired_at?->format('d M Y'),
        ];
    }

    /**
     * Check if a Nexa AI user has exceeded their monthly reply, token, or vision quota.
     * Cloud AI (BYOK) has no NexaBot quota limit.
     */
    public function isNexaAiQuotaExceeded(User $user, bool $isVision = false): ?string
    {
        if ($user->isUsingByokEngine()) {
            return null;
        }

        $stats = $this->getUsageStats($user);
        if (!$stats['has_subscription']) {
            return 'Anda memerlukan AI Subscription aktif untuk menggunakan Nexa AI.';
        }

        if ($stats['text_limit'] > 0 && $stats['text_usage'] >= $stats['text_limit']) {
            return "Kuota balasan Nexa AI bulan ini sudah habis ({$stats['text_usage']}/{$stats['text_limit']}). Silakan upgrade paket AI Anda atau gunakan Cloud AI (BYOK).";
        }

        if ($stats['token_limit'] > 0 && $stats['token_usage'] >= $stats['token_limit']) {
            return 'Kuota token Nexa AI bulan ini sudah habis. Silakan upgrade paket AI Anda atau gunakan Cloud AI (BYOK).';
        }

        if ($isVision) {
            if ((int) $stats['vision_limit'] === 0) {
                return 'Paket AI Anda tidak mencakup fitur Vision AI (0 Vision/bln). Silakan upgrade paket AI Anda atau gunakan Cloud AI (BYOK).';
            }

            if ($stats['vision_limit'] > 0 && $stats['vision_usage'] >= $stats['vision_limit']) {
                return "Kuota Vision AI bulan ini sudah habis ({$stats['vision_usage']}/{$stats['vision_limit']}). Silakan upgrade paket AI Anda atau gunakan Cloud AI (BYOK).";
            }
        }

        return null;
    }

    /**
     * Grant bonus AI Core subscription when a user activates an Enterprise platform plan,
     * unless they already have an active AI subscription (which may be a higher tier).
     */
    public function grantEnterpriseBonusAiCore(User $user, ?\Carbon\Carbon $expiredAt = null): ?AiSubscription
    {
        $existingSub = $user->activeAiSubscription();
        if ($existingSub) {
            return $existingSub;
        }

        $aiCore = AiPlan::where('slug', 'ai-core')->first();
        if (!$aiCore) {
            return null;
        }

        $expiry = $expiredAt && $expiredAt->isFuture()
            ? $expiredAt->copy()
            : now()->addDays($aiCore->duration_days);

        $subscription = AiSubscription::create([
            'user_id' => $user->id,
            'ai_plan_id' => $aiCore->id,
            'started_at' => now(),
            'expired_at' => $expiry,
            'status' => 'active',
        ]);

        $user->update(['ai_expired_at' => $subscription->expired_at]);

        return $subscription->fresh('aiPlan');
    }

    /**
     * Send a notification (with dedup via cache).
     */
    protected function sendNotification(User $user, string $type, string $title, string $message, array $data = []): void
    {
        try {
            $cacheKey = "ai_notif_{$user->id}_{$type}_" . now()->format('Y-m-d');
            if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
                return;
            }

            Notification::create([
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => $data,
            ]);

            \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addDay());
        } catch (\Exception $e) {
            Log::error("Failed to send AI notification: " . $e->getMessage());
        }
    }
}
