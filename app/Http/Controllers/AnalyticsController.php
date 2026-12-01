<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Contact;
use App\Models\FollowUpLog;
use App\Models\BroadcastLog;
use App\Models\Broadcast;
use App\Models\Automation;
use App\Models\FollowUpCampaign;
use App\Models\WhatsappDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnalyticsController extends Controller
{
    /**
     * Display the analytics dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $userId = $user->id;

        // Build 7 days chart labels
        $chartLabels = [];
        for ($i = 6; $i >= 0; $i--) {
            $chartLabels[] = now()->subDays($i)->format('d M');
        }

        // Always use real data — no demo mode for real users
        $useDemoData = false;

        // Initialize variables
        $metrics = [];
        $chartData = [
            'labels' => $chartLabels,
            'values' => []
        ];
        $topBroadcasts = [];
        $topAutomations = [];
        $topFollowUps = [];
        $quickSummary = [];

        // 1. Metrics Card (Real DB)
        $metrics = [
                'chats_today' => Message::where('user_id', $userId)->whereDate('created_at', today())->count(),
                'chats_week' => Message::where('user_id', $userId)->where('created_at', '>=', now()->subDays(7))->count(),
                'chats_month' => Message::where('user_id', $userId)->where('created_at', '>=', now()->subDays(30))->count(),
                'contacts_active' => Contact::where('user_id', $userId)->count(),
                'leads_new' => Contact::where('user_id', $userId)->whereDate('created_at', today())->count(),
                'follow_ups_sent' => FollowUpLog::where('user_id', $userId)->count(),
                'broadcasts_sent' => BroadcastLog::whereHas('broadcast', function($q) use ($userId) { $q->where('user_id', $userId); })->count(),
                'automations_running' => Automation::where('user_id', $userId)->where('status', 'active')->count(),
                'ai_responses' => Message::where('user_id', $userId)->where('ai_reply', true)->count(),
                'whatsapp_connected' => WhatsappDevice::where('user_id', $userId)->where('status', 'connected')->count()
            ];

            // 2. Line Chart Values (Real DB)
            $chartValues = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = now()->subDays($i)->format('Y-m-d');
                $chartValues[] = Message::where('user_id', $userId)->whereDate('created_at', $date)->count();
            }
            $chartData['values'] = $chartValues;

            // 3. Top Performers (Real DB)
            $topBroadcasts = Broadcast::where('user_id', $userId)
                ->withCount('logs')
                ->orderBy('logs_count', 'desc')
                ->limit(3)
                ->get()
                ->map(function($b) {
                    $sent = $b->logs_count;
                    $delivered = BroadcastLog::where('broadcast_id', $b->id)->where('status', 'delivered')->count();
                    $rate = $sent > 0 ? round(($delivered / $sent) * 100, 1) . '%' : '0%';
                    return [
                        'name' => $b->name,
                        'sent_count' => $sent,
                        'interaction_rate' => $rate,
                    ];
                })->toArray();
            
            if (empty($topBroadcasts)) {
                $topBroadcasts = [['name' => 'Belum ada data', 'sent_count' => 0, 'interaction_rate' => '0%']];
            }

            $topAutomations = Automation::where('user_id', $userId)
                ->withCount('executions')
                ->orderBy('executions_count', 'desc')
                ->limit(3)
                ->get()
                ->map(function($a) {
                    $execs = $a->executions_count;
                    $success = \App\Models\AutomationExecution::where('automation_id', $a->id)->where('status', 'completed')->count();
                    $rate = $execs > 0 ? round(($success / $execs) * 100, 1) . '%' : '0%';
                    return [
                        'name' => $a->name,
                        'executions' => $execs,
                        'success_rate' => $rate,
                    ];
                })->toArray();

            if (empty($topAutomations)) {
                $topAutomations = [['name' => 'Belum ada data', 'executions' => 0, 'success_rate' => '0%']];
            }

            $topFollowUps = FollowUpCampaign::where('user_id', $userId)
                ->withCount('customers')
                ->orderBy('customers_count', 'desc')
                ->limit(3)
                ->get()
                ->map(function($f) {
                    $targets = $f->customers_count;
                    $responded = \App\Models\FollowUpCustomer::where('campaign_id', $f->id)->where('status', 'completed')->count();
                    $rate = $targets > 0 ? round(($responded / $targets) * 100, 1) . '%' : '0%';
                    return [
                        'name' => $f->name,
                        'target_count' => $targets,
                        'response_rate' => $rate,
                    ];
                })->toArray();

            if (empty($topFollowUps)) {
                $topFollowUps = [['name' => 'Belum ada data', 'target_count' => 0, 'response_rate' => '0%']];
            }

            // 4. Quick Summary (Real DB)
            $quickSummary = [
                'chats_today' => $metrics['chats_today'],
                'leads_new' => $metrics['leads_new'],
                'follow_ups' => FollowUpLog::where('user_id', $userId)->whereDate('created_at', today())->count(),
                'broadcasts' => BroadcastLog::whereHas('broadcast', function($q) use ($userId) { $q->where('user_id', $userId); })->whereDate('created_at', today())->count()
            ];

        return view('dashboard.analytics.index', compact(
            'user',
            'metrics',
            'chartData',
            'topBroadcasts',
            'topAutomations',
            'topFollowUps',
            'quickSummary',
            'useDemoData'
        ));
    }

    /**
     * Get analytics data in JSON format.
     */
    public function apiData(Request $request)
    {
        $user = Auth::user();
        $userId = $user->id;

        // Build 7 days chart labels
        $chartLabels = [];
        for ($i = 6; $i >= 0; $i--) {
            $chartLabels[] = now()->subDays($i)->format('d M');
        }

        // Always use real data — no demo mode for real users
        $useDemoData = false;

        // Initialize variables
        $metrics = [];
        $chartData = [
            'labels' => $chartLabels,
            'values' => []
        ];
        $topBroadcasts = [];
        $topAutomations = [];
        $topFollowUps = [];
        $quickSummary = [];

        // 1. Metrics Card (Real DB)
        $metrics = [
                'chats_today' => Message::where('user_id', $userId)->whereDate('created_at', today())->count(),
                'chats_week' => Message::where('user_id', $userId)->where('created_at', '>=', now()->subDays(7))->count(),
                'chats_month' => Message::where('user_id', $userId)->where('created_at', '>=', now()->subDays(30))->count(),
                'contacts_active' => Contact::where('user_id', $userId)->count(),
                'leads_new' => Contact::where('user_id', $userId)->whereDate('created_at', today())->count(),
                'follow_ups_sent' => FollowUpLog::where('user_id', $userId)->count(),
                'broadcasts_sent' => BroadcastLog::whereHas('broadcast', function($q) use ($userId) { $q->where('user_id', $userId); })->count(),
                'automations_running' => Automation::where('user_id', $userId)->where('status', 'active')->count(),
                'ai_responses' => Message::where('user_id', $userId)->where('ai_reply', true)->count(),
                'whatsapp_connected' => WhatsappDevice::where('user_id', $userId)->where('status', 'connected')->count()
            ];

            // 2. Line Chart Values (Real DB)
            $chartValues = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = now()->subDays($i)->format('Y-m-d');
                $chartValues[] = Message::where('user_id', $userId)->whereDate('created_at', $date)->count();
            }
            $chartData['values'] = $chartValues;

            // 3. Top Performers (Real DB)
            $topBroadcasts = Broadcast::where('user_id', $userId)
                ->withCount('logs')
                ->orderBy('logs_count', 'desc')
                ->limit(3)
                ->get()
                ->map(function($b) {
                    $sent = $b->logs_count;
                    $delivered = BroadcastLog::where('broadcast_id', $b->id)->where('status', 'delivered')->count();
                    $rate = $sent > 0 ? round(($delivered / $sent) * 100, 1) . '%' : '0%';
                    return [
                        'name' => $b->name,
                        'sent_count' => $sent,
                        'interaction_rate' => $rate,
                    ];
                })->toArray();
            
            if (empty($topBroadcasts)) {
                $topBroadcasts = [['name' => 'Belum ada data', 'sent_count' => 0, 'interaction_rate' => '0%']];
            }

            $topAutomations = Automation::where('user_id', $userId)
                ->withCount('executions')
                ->orderBy('executions_count', 'desc')
                ->limit(3)
                ->get()
                ->map(function($a) {
                    $execs = $a->executions_count;
                    $success = \App\Models\AutomationExecution::where('automation_id', $a->id)->where('status', 'completed')->count();
                    $rate = $execs > 0 ? round(($success / $execs) * 100, 1) . '%' : '0%';
                    return [
                        'name' => $a->name,
                        'executions' => $execs,
                        'success_rate' => $rate,
                    ];
                })->toArray();

            if (empty($topAutomations)) {
                $topAutomations = [['name' => 'Belum ada data', 'executions' => 0, 'success_rate' => '0%']];
            }

            $topFollowUps = FollowUpCampaign::where('user_id', $userId)
                ->withCount('customers')
                ->orderBy('customers_count', 'desc')
                ->limit(3)
                ->get()
                ->map(function($f) {
                    $targets = $f->customers_count;
                    $responded = \App\Models\FollowUpCustomer::where('campaign_id', $f->id)->where('status', 'completed')->count();
                    $rate = $targets > 0 ? round(($responded / $targets) * 100, 1) . '%' : '0%';
                    return [
                        'name' => $f->name,
                        'target_count' => $targets,
                        'response_rate' => $rate,
                    ];
                })->toArray();

            if (empty($topFollowUps)) {
                $topFollowUps = [['name' => 'Belum ada data', 'target_count' => 0, 'response_rate' => '0%']];
            }

            // 4. Quick Summary (Real DB)
            $quickSummary = [
                'chats_today' => $metrics['chats_today'],
                'leads_new' => $metrics['leads_new'],
                'follow_ups' => FollowUpLog::where('user_id', $userId)->whereDate('created_at', today())->count(),
                'broadcasts' => BroadcastLog::whereHas('broadcast', function($q) use ($userId) { $q->where('user_id', $userId); })->whereDate('created_at', today())->count()
            ];

        return response()->json([
            'metrics' => $metrics,
            'chartData' => $chartData,
            'topBroadcasts' => $topBroadcasts,
            'topAutomations' => $topAutomations,
            'topFollowUps' => $topFollowUps,
            'quickSummary' => $quickSummary
        ]);
    }
}
