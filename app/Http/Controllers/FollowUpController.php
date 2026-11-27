<?php

namespace App\Http\Controllers;

use App\Models\FollowUpCampaign;
use App\Models\FollowUpCustomer;
use App\Models\FollowUpLog;
use App\Models\Contact;
use App\Services\AI\FollowUpEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class FollowUpController extends Controller
{
    protected FollowUpEngine $engine;

    public function __construct(FollowUpEngine $engine)
    {
        $this->engine = $engine;
    }

    /**
     * Display a listing of follow up campaigns & stats.
     */
    public function index()
    {
        $user = Auth::user();
        $entitlements = app(\App\Services\EntitlementService::class);
        $packageSlug = $entitlements->plan($user)?->slug ?? 'default';

        $isProOrHigher = $entitlements->can($user, 'broadcast_enabled');
        $isBusinessOrHigher = $entitlements->can($user, 'followup_adaptive_ai');

        // Retrieve package capabilities via EntitlementService
        $capabilities = [
            'follow_up_enabled' => $entitlements->can($user, 'followup_enabled'),
            'campaigns_max' => $entitlements->limit($user, 'followup_campaigns_max', 0),
            'steps_max' => $entitlements->limit($user, 'followup_steps_max', 0),
            'delay_fixed' => !$isProOrHigher,
            'prompt_max' => $entitlements->limit($user, 'prompt_max_length', 0),
            'analytics_enabled' => $isProOrHigher,
            'advanced_analytics' => $isBusinessOrHigher,
            'segmentation_enabled' => $isBusinessOrHigher,
            'tag_based' => $isProOrHigher,
        ];

        // Stats calculation
        $totalCampaigns = FollowUpCampaign::where('user_id', $user->id)->count();
        $activeCampaigns = FollowUpCampaign::where('user_id', $user->id)->where('is_active', true)->count();
        $customersInFollowUp = FollowUpCustomer::where('user_id', $user->id)->whereIn('status', ['waiting', 'scheduled'])->count();
        $messagesSent = FollowUpLog::where('user_id', $user->id)->count();

        // Conversion and Reply rates
        $totalCustomers = FollowUpCustomer::where('user_id', $user->id)->count();
        $repliedCustomers = FollowUpCustomer::where('user_id', $user->id)->whereIn('status', ['replied', 'converted'])->count();
        $convertedCustomers = FollowUpCustomer::where('user_id', $user->id)->where('status', 'converted')->count();

        $replyRate = $totalCustomers > 0 ? round(($repliedCustomers / $totalCustomers) * 100, 1) : 0;
        $conversionRate = $totalCustomers > 0 ? round(($convertedCustomers / $totalCustomers) * 100, 1) : 0;

        $campaigns = FollowUpCampaign::where('user_id', $user->id)
            ->withCount('customers')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('dashboard.follow-up.index', compact(
            'capabilities',
            'campaigns',
            'totalCampaigns',
            'activeCampaigns',
            'customersInFollowUp',
            'messagesSent',
            'replyRate',
            'conversionRate',
            'packageSlug'
        ));
    }

    /**
     * Show the form for creating a new campaign.
     */
    public function create()
    {
        $user = Auth::user();
        $entitlements = app(\App\Services\EntitlementService::class);
        $packageSlug = $entitlements->plan($user)?->slug ?? 'default';

        // Limit check
        $campaignsCount = FollowUpCampaign::where('user_id', $user->id)->count();
        $maxCampaigns = $entitlements->limit($user, 'followup_campaigns_max', 0);

        if ($campaignsCount >= $maxCampaigns) {
            return redirect()->route('dashboard.follow-up.index')
                ->with('error', "Batas pembuatan campaign untuk paket Anda ({$maxCampaigns}) telah tercapai. Silakan upgrade paket Anda.");
        }

        $isProOrHigher = $entitlements->can($user, 'broadcast_enabled');
        $limits = [
            'steps_max' => $entitlements->limit($user, 'followup_steps_max', 1),
            'delay_fixed' => !$isProOrHigher,
            'prompt_max' => $entitlements->limit($user, 'prompt_max_length', 300),
            'tag_based' => $isProOrHigher,
        ];

        $templates = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('follow_up_templates')) {
            $templates = \App\Models\FollowUpTemplate::all()->map(function($t) use ($limits, $packageSlug) {
                $t->prompt_length = strlen($t->prompt);
                
                $badgeLower = strtolower($t->badge);
                $tplType = 'basic';
                if ($badgeLower === 'pro') {
                    $tplType = 'pro';
                } elseif ($badgeLower === 'business' || $badgeLower === 'smart-admission') {
                    $tplType = 'business';
                }
                
                $userLevel = \App\Models\AITemplate::resolveTierLevel($packageSlug);
                $tplLevel = \App\Models\AITemplate::resolveTierLevel($tplType);
                
                $t->is_accessible = ($userLevel >= $tplLevel) && ($limits['prompt_max'] >= 200000 || $t->prompt_length <= $limits['prompt_max']);
                $t->package_type = $tplType;
                return $t;
            });
        }

        return view('dashboard.follow-up.create', compact('limits', 'packageSlug', 'templates'));
    }

    /**
     * Store a newly created campaign in storage.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $entitlements = app(\App\Services\EntitlementService::class);

        // Limit Check
        $campaignsCount = FollowUpCampaign::where('user_id', $user->id)->count();
        $maxCampaigns = $entitlements->limit($user, 'followup_campaigns_max', 0);

        if ($campaignsCount >= $maxCampaigns) {
            return redirect()->route('dashboard.follow-up.index')
                ->with('error', "Batas pembuatan campaign untuk paket Anda telah tercapai.");
        }

        // Capabilities limits
        $isProOrHigher = $entitlements->can($user, 'broadcast_enabled');
        $adaptiveAllowed = $entitlements->can($user, 'followup_adaptive_ai');
        $stepsMax = $entitlements->limit($user, 'followup_steps_max', 1);
        $promptMax = $entitlements->limit($user, 'prompt_max_length', 300);
        $delayFixed = !$isProOrHigher;

        $modesAllowed = $adaptiveAllowed ? ['once', 'periodic', 'continuous'] : ($isProOrHigher ? ['once', 'periodic'] : ['once']);
        $maxCyclesAllowed = $adaptiveAllowed ? 999999 : ($isProOrHigher ? 3 : 1);

        // Validation rules
        $rules = [
            'name' => 'required|string|max:255',
            'delay_value' => 'required|integer|min:1',
            'delay_unit' => 'required|in:minutes,hours,days',
            'max_follow_up' => 'required|integer|min:1|max:' . $stepsMax,
            'run_condition' => 'required|string|in:no_reply,no_buy,no_respond_offer,all_prospects,custom',
            'ai_instruction' => 'required|string|max:' . $promptMax,
            'follow_up_mode' => 'required|string|in:' . implode(',', $modesAllowed),
            'max_cycles' => 'required|integer|min:1|max:' . $maxCyclesAllowed,
        ];

        $validated = $request->validate($rules);

        // Force Fixed Delay rule for Basic Plan
        if ($delayFixed) {
            $validated['delay_value'] = 24;
            $validated['delay_unit'] = 'hours';
            $validated['max_follow_up'] = 1;
            $validated['follow_up_mode'] = 'once';
            $validated['max_cycles'] = 1;
        }

        // Force limits based on mode
        if (($validated['follow_up_mode'] ?? 'once') === 'once') {
            $validated['max_follow_up'] = 1;
            $validated['max_cycles'] = 1;
        }

        $validated['reset_on_reply'] = $request->has('reset_on_reply');
        $validated['adaptive_ai'] = $request->has('adaptive_ai') && $adaptiveAllowed;
        $validated['user_id'] = $user->id;
        $validated['is_active'] = true;

        FollowUpCampaign::create($validated);

        return redirect()->route('dashboard.follow-up.index')->with('success', 'Campaign Follow Up berhasil dibuat!');
    }

    /**
     * Display campaign details and tracked customers list.
     */
    public function show(FollowUpCampaign $campaign)
    {
        $this->authorizeCampaign($campaign);

        $customers = FollowUpCustomer::where('campaign_id', $campaign->id)
            ->with('contact')
            ->orderBy('updated_at', 'desc')
            ->paginate(15);

        return view('dashboard.follow-up.detail', compact('campaign', 'customers'));
    }

    /**
     * Show the form for editing the specified campaign.
     */
    public function edit(FollowUpCampaign $campaign)
    {
        $this->authorizeCampaign($campaign);

        $user = Auth::user();
        $entitlements = app(\App\Services\EntitlementService::class);
        $packageSlug = $entitlements->plan($user)?->slug ?? 'default';
        $isProOrHigher = $entitlements->can($user, 'broadcast_enabled');

        $limits = [
            'steps_max' => $entitlements->limit($user, 'followup_steps_max', 1),
            'delay_fixed' => !$isProOrHigher,
            'prompt_max' => $entitlements->limit($user, 'prompt_max_length', 300),
            'tag_based' => $isProOrHigher,
        ];

        $templates = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('follow_up_templates')) {
            $templates = \App\Models\FollowUpTemplate::all()->map(function($t) use ($limits, $packageSlug) {
                $t->prompt_length = strlen($t->prompt);
                
                $badgeLower = strtolower($t->badge);
                $tplType = 'basic';
                if ($badgeLower === 'pro') {
                    $tplType = 'pro';
                } elseif ($badgeLower === 'business' || $badgeLower === 'smart-admission') {
                    $tplType = 'business';
                }
                
                $userLevel = \App\Models\AITemplate::resolveTierLevel($packageSlug);
                $tplLevel = \App\Models\AITemplate::resolveTierLevel($tplType);
                
                $t->is_accessible = ($userLevel >= $tplLevel) && ($limits['prompt_max'] >= 200000 || $t->prompt_length <= $limits['prompt_max']);
                $t->package_type = $tplType;
                return $t;
            });
        }

        return view('dashboard.follow-up.edit', compact('campaign', 'limits', 'packageSlug', 'templates'));
    }

    /**
     * Update the campaign configuration.
     */
    public function update(Request $request, FollowUpCampaign $campaign)
    {
        $this->authorizeCampaign($campaign);

        $user = Auth::user();
        $entitlements = app(\App\Services\EntitlementService::class);
        $isProOrHigher = $entitlements->can($user, 'broadcast_enabled');
        $adaptiveAllowed = $entitlements->can($user, 'followup_adaptive_ai');

        // Capabilities limits
        $stepsMax = $entitlements->limit($user, 'followup_steps_max', 1);
        $promptMax = $entitlements->limit($user, 'prompt_max_length', 300);
        $delayFixed = !$isProOrHigher;

        $modesAllowed = $adaptiveAllowed ? ['once', 'periodic', 'continuous'] : ($isProOrHigher ? ['once', 'periodic'] : ['once']);
        $maxCyclesAllowed = $adaptiveAllowed ? 999999 : ($isProOrHigher ? 3 : 1);

        $rules = [
            'name' => 'required|string|max:255',
            'delay_value' => 'required|integer|min:1',
            'delay_unit' => 'required|in:minutes,hours,days',
            'max_follow_up' => 'required|integer|min:1|max:' . $stepsMax,
            'run_condition' => 'required|string|in:no_reply,no_buy,no_respond_offer,all_prospects,custom',
            'ai_instruction' => 'required|string|max:' . $promptMax,
            'follow_up_mode' => 'required|string|in:' . implode(',', $modesAllowed),
            'max_cycles' => 'required|integer|min:1|max:' . $maxCyclesAllowed,
        ];

        $validated = $request->validate($rules);

        if ($delayFixed) {
            $validated['delay_value'] = 24;
            $validated['delay_unit'] = 'hours';
            $validated['max_follow_up'] = 1;
            $validated['follow_up_mode'] = 'once';
            $validated['max_cycles'] = 1;
        }

        // Force limits based on mode
        if (($validated['follow_up_mode'] ?? 'once') === 'once') {
            $validated['max_follow_up'] = 1;
            $validated['max_cycles'] = 1;
        }

        $validated['reset_on_reply'] = $request->has('reset_on_reply');
        $validated['adaptive_ai'] = $request->has('adaptive_ai') && $adaptiveAllowed;

        $campaign->update($validated);

        return redirect()->route('dashboard.follow-up.index')->with('success', 'Campaign Follow Up berhasil diperbarui!');
    }

    /**
     * Remove the campaign.
     */
    public function destroy(FollowUpCampaign $campaign)
    {
        $this->authorizeCampaign($campaign);
        $campaign->delete();

        return redirect()->route('dashboard.follow-up.index')->with('success', 'Campaign berhasil dihapus.');
    }

    /**
     * Toggle campaign active status.
     */
    public function toggle(FollowUpCampaign $campaign)
    {
        $this->authorizeCampaign($campaign);
        $campaign->update([
            'is_active' => !$campaign->is_active,
        ]);

        return response()->json([
            'success' => true,
            'is_active' => $campaign->is_active,
        ]);
    }

    /**
     * Show tracking details of a single customer.
     */
    public function customerDetail(FollowUpCustomer $customer)
    {
        if ($customer->user_id !== Auth::id()) {
            abort(403);
        }

        $customer->load(['contact', 'campaign', 'logs' => function($q) {
            $q->orderBy('sent_at', 'desc');
        }]);

        // Get full chat messages history for visualization
        $messages = \App\Models\Message::where('contact_id', $customer->contact_id)
            ->orderBy('created_at', 'asc')
            ->get();

        return view('dashboard.follow-up.customer', compact('customer', 'messages'));
    }

    /**
     * Manually stop follow up for a customer.
     */
    public function stopCustomer(FollowUpCustomer $customer)
    {
        if ($customer->user_id !== Auth::id()) {
            abort(403);
        }

        $customer->update(['status' => 'stopped']);

        return redirect()->back()->with('success', 'Follow Up untuk pelanggan ini berhasil dihentikan.');
    }

    /**
     * Display all follow up logs history.
     */
    public function history()
    {
        $user = Auth::user();

        $logs = FollowUpLog::where('user_id', $user->id)
            ->with(['campaign', 'contact'])
            ->orderBy('sent_at', 'desc')
            ->paginate(20);

        return view('dashboard.follow-up.history', compact('logs'));
    }

    /**
     * Generate real-time follow up message preview using AI.
     */
    public function preview(Request $request)
    {
        $user = Auth::user();
        $promptMax = app(\App\Services\EntitlementService::class)->limit($user, 'prompt_max_length', 300);

        $validated = $request->validate([
            'ai_instruction' => 'required|string|max:' . $promptMax,
        ]);

        $message = $this->engine->generatePreviewMessage($user, $validated['ai_instruction']);

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    /**
     * Ensure the logged in user owns the campaign.
     */
    protected function authorizeCampaign(FollowUpCampaign $campaign)
    {
        if ($campaign->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }
    }
}
