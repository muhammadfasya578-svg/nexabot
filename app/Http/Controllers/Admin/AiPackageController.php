<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiPlan;
use App\Models\AiSubscription;
use App\Models\AiTransaction;
use App\Models\AiUsage;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiPackageController extends Controller
{
    /**
     * List all AI packages.
     */
    public function index()
    {
        $plans = AiPlan::orderBy('sort_order')->get();
        
        $stats = [
            'total_plans' => $plans->count(),
            'active_plans' => $plans->where('status', 'active')->count(),
            'total_subscriptions' => AiSubscription::where('status', 'active')->count(),
            'total_revenue' => AiTransaction::where('status', 'paid')->sum('amount'),
        ];

        return view('admin.ai-packages.index', compact('plans', 'stats'));
    }

    /**
     * Show form to create a new AI package.
     */
    public function create()
    {
        return view('admin.ai-packages.create');
    }

    /**
     * Store a new AI package.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:ai_plans,slug',
            'description' => 'nullable|string',
            'price' => 'required|integer|min:0',
            'duration_days' => 'required|integer|min:1',
            'vision_limit' => 'required|integer|min:-1',
            'text_limit' => 'required|integer|min:-1',
            'status' => 'required|in:active,coming_soon,inactive',
            'sort_order' => 'required|integer|min:0',
        ]);

        // Collect boolean feature flags
        $features = [
            'has_ai_chat', 'has_ai_auto_reply', 'has_faq', 'has_knowledge_base',
            'has_basic_prompt', 'has_ai_reply_suggestions', 'has_ai_memory',
            'has_conversation_context', 'has_translation', 'has_summary',
            'has_vision_ai', 'has_ocr', 'has_document_reader', 'has_invoice_reader',
            'has_screenshot_reader', 'has_product_image_analysis', 'has_identity_card_reader',
            'has_ai_lead_scoring', 'has_ai_sentiment_analysis', 'has_ai_business_insight',
            'has_ai_recommendation_engine', 'has_dedicated_ai_resource',
            'has_priority_processing', 'has_dedicated_ai_model', 'has_topup_credits',
        ];

        foreach ($features as $feature) {
            $validated[$feature] = $request->boolean($feature);
        }

        $validated['is_popular'] = $request->boolean('is_popular');
        $validated['is_enterprise'] = $request->boolean('is_enterprise');

        $plan = AiPlan::create($validated);

        AuditLogger::logSystem('Buat AI Package: ' . $plan->name, 'admin_ai_package', [
            'ai_plan_id' => $plan->id,
            'slug' => $plan->slug,
            'price' => $plan->price,
        ], Auth::guard('admin')->id());

        return redirect()->route('admin.ai-packages.index')
            ->with('success', 'AI Package berhasil dibuat.');
    }

    /**
     * Show form to edit an AI package.
     */
    public function edit(AiPlan $aiPackage)
    {
        $subscriberCount = AiSubscription::where('ai_plan_id', $aiPackage->id)
            ->where('status', 'active')
            ->count();

        return view('admin.ai-packages.edit', compact('aiPackage', 'subscriberCount'));
    }

    /**
     * Update an AI package.
     */
    public function update(Request $request, AiPlan $aiPackage)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:ai_plans,slug,' . $aiPackage->id,
            'description' => 'nullable|string',
            'price' => 'required|integer|min:0',
            'duration_days' => 'required|integer|min:1',
            'vision_limit' => 'required|integer|min:-1',
            'text_limit' => 'required|integer|min:-1',
            'status' => 'required|in:active,coming_soon,inactive',
            'sort_order' => 'required|integer|min:0',
        ]);

        $features = [
            'has_ai_chat', 'has_ai_auto_reply', 'has_faq', 'has_knowledge_base',
            'has_basic_prompt', 'has_ai_reply_suggestions', 'has_ai_memory',
            'has_conversation_context', 'has_translation', 'has_summary',
            'has_vision_ai', 'has_ocr', 'has_document_reader', 'has_invoice_reader',
            'has_screenshot_reader', 'has_product_image_analysis', 'has_identity_card_reader',
            'has_ai_lead_scoring', 'has_ai_sentiment_analysis', 'has_ai_business_insight',
            'has_ai_recommendation_engine', 'has_dedicated_ai_resource',
            'has_priority_processing', 'has_dedicated_ai_model', 'has_topup_credits',
        ];

        foreach ($features as $feature) {
            $validated[$feature] = $request->boolean($feature);
        }

        $validated['is_popular'] = $request->boolean('is_popular');
        $validated['is_enterprise'] = $request->boolean('is_enterprise');

        $old = ['name' => $aiPackage->name, 'price' => $aiPackage->price, 'status' => $aiPackage->status];
        $aiPackage->update($validated);

        AuditLogger::logSystem('Update AI Package: ' . $aiPackage->name, 'admin_ai_package', [
            'ai_plan_id' => $aiPackage->id,
            'old' => $old,
            'new' => ['name' => $aiPackage->name, 'price' => $aiPackage->price, 'status' => $aiPackage->status],
        ], Auth::guard('admin')->id());

        return redirect()->route('admin.ai-packages.index')
            ->with('success', 'AI Package berhasil diupdate.');
    }

    /**
     * Delete an AI package.
     */
    public function destroy(AiPlan $aiPackage)
    {
        // Check if any active subscriptions exist
        $activeCount = AiSubscription::where('ai_plan_id', $aiPackage->id)
            ->where('status', 'active')
            ->count();

        if ($activeCount > 0) {
            return redirect()->route('admin.ai-packages.index')
                ->with('error', "Tidak dapat menghapus paket dengan {$activeCount} subscriber aktif.");
        }

        $planId = $aiPackage->id;
        $planName = $aiPackage->name;
        $aiPackage->delete();

        AuditLogger::logSystem('Hapus AI Package: ' . $planName, 'admin_ai_package', [
            'ai_plan_id' => $planId,
            'name' => $planName,
        ], Auth::guard('admin')->id());

        return redirect()->route('admin.ai-packages.index')
            ->with('success', 'AI Package berhasil dihapus.');
    }

    /**
     * Toggle coming soon status.
     */
    public function toggleComingSoon(AiPlan $aiPackage)
    {
        $oldStatus = $aiPackage->status;
        $newStatus = $aiPackage->status === 'coming_soon' ? 'active' : 'coming_soon';
        $aiPackage->update(['status' => $newStatus]);

        AuditLogger::logSystem('Toggle Status AI Package: ' . $aiPackage->name, 'admin_ai_package', [
            'ai_plan_id' => $aiPackage->id,
            'old' => ['status' => $oldStatus],
            'new' => ['status' => $newStatus],
        ], Auth::guard('admin')->id());

        return redirect()->route('admin.ai-packages.index')
            ->with('success', "Status berubah ke {$newStatus}.");
    }

    /**
     * Show AI subscription analytics overview.
     */
    public function analytics()
    {
        $totalRevenue = AiTransaction::where('status', 'paid')->sum('amount');
        $monthlyRevenue = AiTransaction::where('status', 'paid')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('amount');

        $activeSubscriptions = AiSubscription::where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>', now());
            })
            ->count();

        $planDistribution = AiSubscription::where('status', 'active')
            ->join('ai_plans', 'ai_subscriptions.ai_plan_id', '=', 'ai_plans.id')
            ->selectRaw('ai_plans.name, ai_plans.slug, COUNT(*) as count')
            ->groupBy('ai_plans.name', 'ai_plans.slug')
            ->get();

        $recentTransactions = AiTransaction::with(['user', 'aiPlan'])
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        $totalVisionUsage = AiUsage::where('usage_type', 'vision')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $totalTextUsage = AiUsage::where('usage_type', 'text')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        return view('admin.ai-packages.analytics', compact(
            'totalRevenue', 'monthlyRevenue', 'activeSubscriptions',
            'planDistribution', 'recentTransactions', 'totalVisionUsage', 'totalTextUsage'
        ));
    }
}
