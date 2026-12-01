<?php

namespace App\Http\Controllers;

use App\Models\AiPlan;
use App\Models\AiSubscription;
use App\Models\AiTransaction;
use App\Models\AiUsage;
use App\Models\AIUsageLog;
use App\Services\AiSubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiSubscriptionController extends Controller
{
    protected AiSubscriptionService $service;

    public function __construct(AiSubscriptionService $service)
    {
        $this->service = $service;
    }

    /**
     * Show the AI Subscription dashboard page.
     */
    public function index()
    {
        $user = Auth::user();
        $entitlements = app(\App\Services\EntitlementService::class);
        if ($entitlements->isFullEntitlementPackage($entitlements->plan($user)) && !$user->activeAiSubscription()) {
            $this->service->grantEnterpriseBonusAiCore($user, $user->activeSubscription()?->expired_at);
        }

        $plans = $this->service->getAvailablePlans();
        $activeSub = $this->service->getActiveSubscription($user);
        $usageStats = $this->service->getUsageStats($user);

        return view('dashboard.ai-subscription.index', compact('user', 'plans', 'activeSub', 'usageStats'));
    }

    /**
     * Get AI subscription data as JSON (for AJAX).
     */
    public function getData()
    {
        $user = Auth::user();
        $usageStats = $this->service->getUsageStats($user);
        $activeSub = $this->service->getActiveSubscription($user);

        return response()->json([
            'success' => true,
            'has_subscription' => $usageStats['has_subscription'],
            'plan' => $usageStats['plan'] ? [
                'name' => $usageStats['plan']->name,
                'slug' => $usageStats['plan']->slug,
                'formatted_price' => $usageStats['plan']->formatted_price,
            ] : null,
            'subscription' => $activeSub ? [
                'started_at' => $activeSub->started_at?->format('d M Y'),
                'expired_at' => $activeSub->expired_at?->format('d M Y'),
                'days_left' => $activeSub->days_left,
                'status' => $activeSub->status,
            ] : null,
            'usage' => [
                'text' => $usageStats['text_usage'],
                'vision' => $usageStats['vision_usage'],
                'text_limit' => $usageStats['text_limit'],
                'vision_limit' => $usageStats['vision_limit'],
                'text_percent' => $usageStats['text_percent'],
                'vision_percent' => $usageStats['vision_percent'],
            ],
        ]);
    }

    /**
     * Show AI billing history.
     */
    public function billing()
    {
        return redirect()->route('dashboard.billing');
    }

    /**
     * Show AI usage analytics.
     */
    public function analytics()
    {
        $user = Auth::user();
        $activeSub = $this->service->getActiveSubscription($user);
        $usageStats = $this->service->getUsageStats($user);

        // Get usage breakdown by feature
        $startDate = $activeSub?->started_at ?? now()->startOfMonth();
        $aiSetting = $user->aiSetting;
        $activeModelName = $user->isUsingByokEngine()
            ? ($aiSetting?->activeConnection?->model ?? 'Cloud AI (BYOK)')
            : ($aiSetting?->local_server_model ?: 'Nexa AI');

        $aiUsageFeatures = AiUsage::where('user_id', $user->id)
            ->where('created_at', '>=', $startDate)
            ->selectRaw('feature, usage_type, COUNT(*) as count, SUM(tokens_used) as total_tokens')
            ->groupBy('feature', 'usage_type')
            ->get();

        $logFeatures = AIUsageLog::where('user_id', $user->id)
            ->where('status', 'success')
            ->where('created_at', '>=', $startDate)
            ->selectRaw("COALESCE(request_type, 'auto_reply') as feature, 'text' as usage_type, COUNT(*) as count, SUM(total_tokens) as total_tokens")
            ->groupBy('request_type')
            ->get();

        $featureBreakdown = $logFeatures->sum('count') > $aiUsageFeatures->sum('count')
            ? $logFeatures
            : $aiUsageFeatures;

        // Get usage by model
        $modelBreakdown = AiUsage::where('user_id', $user->id)
            ->where('created_at', '>=', $startDate)
            ->whereNotNull('model_used')
            ->selectRaw('model_used, COUNT(*) as count')
            ->groupBy('model_used')
            ->orderByDesc('count')
            ->limit(10)
            ->get();

        if ($modelBreakdown->isEmpty() && $featureBreakdown->isNotEmpty()) {
            $modelBreakdown = collect([
                (object) [
                    'model_used' => $activeModelName,
                    'count' => (int) $featureBreakdown->sum('count'),
                ],
            ]);
        }

        // Daily usage for chart
        $dailyUsage = AiUsage::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(created_at) as date, usage_type, COUNT(*) as count')
            ->groupBy('date', 'usage_type')
            ->orderBy('date')
            ->get();

        return view('dashboard.ai-subscription.analytics', compact(
            'user', 'activeSub', 'usageStats', 'featureBreakdown', 'modelBreakdown', 'dailyUsage', 'activeModelName'
        ));
    }

    /**
     * Show AI subscription history.
     */
    public function history()
    {
        $user = Auth::user();
        $subscriptions = AiSubscription::where('user_id', $user->id)
            ->with('aiPlan')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('dashboard.ai-subscription.history', compact('user', 'subscriptions'));
    }
}
