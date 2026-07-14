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

        // Check if there is actual message history in the last 30 days
        $dbChatsMonth = Message::where('user_id', $userId)->where('created_at', '>=', now()->subDays(30))->count();

        // Check query param for demo toggle
        $demoParam = $request->query('demo');
        if ($demoParam === '1') {
            $useDemoData = true;
        } elseif ($demoParam === '0') {
            $useDemoData = false;
        } else {
            // Default: use demo data if database is empty
            $useDemoData = ($dbChatsMonth === 0);
        }

        // Initialize variables
        $metrics = [];
        $chartData = [
            'labels' => [],
            'values' => []
        ];
        $topBroadcasts = [];
        $topAutomations = [];
        $topFollowUps = [];
        $quickSummary = [];

        // Build 7 days chart labels
        $chartLabels = [];
        for ($i = 6; $i >= 0; $i--) {
            $chartLabels[] = now()->subDays($i)->format('d M');
        }
        $chartData['labels'] = $chartLabels;

        if ($useDemoData) {
            // 1. Metrics Card (Demo)
            $metrics = [
                'chats_today' => 256,
                'chats_week' => 1842,
                'chats_month' => 7490,
                'contacts_active' => 1204,
                'leads_new' => 43,
                'follow_ups_sent' => 127,
                'broadcasts_sent' => 532,
                'automations_running' => 12,
                'ai_responses' => 3420,
                'whatsapp_connected' => 2
            ];

            // 2. Line Chart Values (Demo - fluctuating between 180 and 290)
            $chartData['values'] = [195, 240, 185, 290, 225, 256, 280];

            // 3. Top Performers (Demo)
            $topBroadcasts = [
                ['name' => 'Promo Flash Sale 6.6', 'sent_count' => 1240, 'interaction_rate' => '94.2%'],
                ['name' => 'Follow Up Keranjang Kosong', 'sent_count' => 850, 'interaction_rate' => '88.7%'],
                ['name' => 'Broadcast Edukasi Produk', 'sent_count' => 620, 'interaction_rate' => '82.5%']
            ];

            $topAutomations = [
                ['name' => 'Auto Welcome New Leads', 'executions' => 842, 'success_rate' => '98.5%'],
                ['name' => 'Billing Reminder Flow', 'executions' => 412, 'success_rate' => '96.2%'],
                ['name' => 'FAQ Product Bot', 'executions' => 320, 'success_rate' => '94.8%']
            ];

            $topFollowUps = [
                ['name' => 'Follow Up H+1 Leads', 'target_count' => 450, 'response_rate' => '42.1%'],
                ['name' => 'Follow Up H+3 Penawaran', 'target_count' => 280, 'response_rate' => '35.8%'],
                ['name' => 'Follow Up H+7 Re-engagement', 'target_count' => 190, 'response_rate' => '28.4%']
            ];

            // 4. Quick Summary (Demo)
            $quickSummary = [
                'chats_today' => 256,
                'leads_new' => 43,
                'follow_ups' => 127,
                'broadcasts' => 532
            ];
        } else {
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
        }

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

        // Check if there is actual message history in the last 30 days
        $dbChatsMonth = Message::where('user_id', $userId)->where('created_at', '>=', now()->subDays(30))->count();

        // Check query param for demo toggle
        $demoParam = $request->query('demo');
        if ($demoParam === '1') {
            $useDemoData = true;
        } elseif ($demoParam === '0') {
            $useDemoData = false;
        } else {
            // Default: use demo data if database is empty
            $useDemoData = ($dbChatsMonth === 0);
        }

        // Initialize variables
        $metrics = [];
        $chartData = [
            'labels' => [],
            'values' => []
        ];
        $topBroadcasts = [];
        $topAutomations = [];
        $topFollowUps = [];
        $quickSummary = [];

        // Build 7 days chart labels
        $chartLabels = [];
        for ($i = 6; $i >= 0; $i--) {
            $chartLabels[] = now()->subDays($i)->format('d M');
        }
        $chartData['labels'] = $chartLabels;

        if ($useDemoData) {
            // 1. Metrics Card (Demo)
            $metrics = [
                'chats_today' => 256,
                'chats_week' => 1842,
                'chats_month' => 7490,
                'contacts_active' => 1204,
                'leads_new' => 43,
                'follow_ups_sent' => 127,
                'broadcasts_sent' => 532,
                'automations_running' => 12,
                'ai_responses' => 3420,
                'whatsapp_connected' => 2
            ];

            // 2. Line Chart Values (Demo - fluctuating between 180 and 290)
            $chartData['values'] = [195, 240, 185, 290, 225, 256, 280];

            // 3. Top Performers (Demo)
            $topBroadcasts = [
                ['name' => 'Promo Flash Sale 6.6', 'sent_count' => 1240, 'interaction_rate' => '94.2%'],
                ['name' => 'Follow Up Keranjang Kosong', 'sent_count' => 850, 'interaction_rate' => '88.7%'],
                ['name' => 'Broadcast Edukasi Produk', 'sent_count' => 620, 'interaction_rate' => '82.5%']
            ];

            $topAutomations = [
                ['name' => 'Auto Welcome New Leads', 'executions' => 842, 'success_rate' => '98.5%'],
                ['name' => 'Billing Reminder Flow', 'executions' => 412, 'success_rate' => '96.2%'],
                ['name' => 'FAQ Product Bot', 'executions' => 320, 'success_rate' => '94.8%']
            ];

            $topFollowUps = [
                ['name' => 'Follow Up H+1 Leads', 'target_count' => 450, 'response_rate' => '42.1%'],
                ['name' => 'Follow Up H+3 Penawaran', 'target_count' => 280, 'response_rate' => '35.8%'],
                ['name' => 'Follow Up H+7 Re-engagement', 'target_count' => 190, 'response_rate' => '28.4%']
            ];

            // 4. Quick Summary (Demo)
            $quickSummary = [
                'chats_today' => 256,
                'leads_new' => 43,
                'follow_ups' => 127,
                'broadcasts' => 532
            ];
        } else {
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
        }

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
