<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Client;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\AIUsageLog;
use App\Models\AiUsage;
use App\Models\FoundingPartnerRequest;
use App\Models\KnowledgeBase;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    /**
     * Show the Super Admin Dashboard.
     */
    public function index(Request $request)
    {
        // 1. Total Clients (all active users other than super admin)
        $totalClients = User::where('email', '!=', 'admin@nexabot.click')->count();
        
        // 2. Active Clients (active status users)
        $activeClients = User::where('email', '!=', 'admin@nexabot.click')->where('status', 'active')->count();

        // 3. Monthly Recurring Revenue (MRR) - total paid in the last 30 days
        $revenueMonthly = Transaction::where('status', 'paid')
            ->where('paid_at', '>=', now()->subDays(30))
            ->sum('amount');

        // 4. Growth calculations
        $currentMonthRevenue = Transaction::where('status', 'paid')
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('amount');
        $lastMonthRevenue = Transaction::where('status', 'paid')
            ->whereBetween('paid_at', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()])
            ->sum('amount');
        $revenueGrowth = null;
        if ($lastMonthRevenue > 0) {
            $revenueGrowth = round((($currentMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 1);
        }

        // 5. Active Subscriptions
        $activeSubscriptions = Subscription::where('status', 'active')->count();

        // 6. AI Usage Statistics
        $aiChatsTotal = AIUsageLog::count();
        $aiChatsToday = AIUsageLog::whereDate('created_at', today())->count();

        // 7. Queue counts & stats
        $partnersWaiting = FoundingPartnerRequest::where('status', 'Waiting')->count();
        $kbArticles = KnowledgeBase::count();

        $stats = [
            'total_clients' => $totalClients,
            'active_clients' => $activeClients,
            'revenue_monthly' => (int) $revenueMonthly,
            'revenue_growth' => $revenueGrowth,
            'active_subscriptions' => $activeSubscriptions,
            'ai_chats_total' => $aiChatsTotal,
            'ai_chats_today' => $aiChatsToday,
            'partners_waiting' => $partnersWaiting,
            'kb_articles' => $kbArticles,
        ];

        // 9. Real Recent Activities from ActivityLog
        $logs = ActivityLog::with('user')->orderBy('created_at', 'desc')->take(5)->get();
        $recentActivities = [];
        foreach ($logs as $log) {
            $userDesc = $log->user ? $log->user->name : 'System';
            $description = $userDesc . ' melakukan aksi: ' . $log->action;
            
            $icon = 'activity';
            $color = 'text-slate-550 bg-slate-50 dark:bg-slate-950/30';
            
            $actionLower = strtolower($log->action);
            if (str_contains($actionLower, 'login')) {
                $icon = 'log-in';
                $color = 'text-emerald-500 bg-emerald-50 dark:bg-emerald-950/30';
            } elseif (str_contains($actionLower, 'logout')) {
                $icon = 'log-out';
                $color = 'text-slate-500 bg-slate-50 dark:bg-slate-950/30';
            } elseif (str_contains($actionLower, 'create') || str_contains($actionLower, 'add') || str_contains($actionLower, 'tambah')) {
                $icon = 'plus-circle';
                $color = 'text-indigo-500 bg-indigo-50 dark:bg-indigo-950/30';
            } elseif (str_contains($actionLower, 'edit') || str_contains($actionLower, 'update') || str_contains($actionLower, 'ubah')) {
                $icon = 'pencil';
                $color = 'text-sky-500 bg-sky-50 dark:bg-sky-950/30';
            } elseif (str_contains($actionLower, 'delete') || str_contains($actionLower, 'remove') || str_contains($actionLower, 'hapus') || str_contains($actionLower, 'suspend')) {
                $icon = 'trash-2';
                $color = 'text-rose-500 bg-rose-50 dark:bg-rose-950/30';
            }
            
            $recentActivities[] = [
                'type' => $log->action,
                'description' => $description,
                'time' => $log->created_at ? $log->created_at->diffForHumans() : 'Baru saja',
                'icon' => $icon,
                'color' => $color
            ];
        }

        // If no activities exist, fallback to clean mock list to prevent empty display
        if (empty($recentActivities)) {
            $recentActivities = [
                [
                    'type' => 'login',
                    'description' => 'System log: Menunggu aktivitas platform...',
                    'time' => 'Baru saja',
                    'icon' => 'activity',
                    'color' => 'text-slate-500 bg-slate-50 dark:bg-slate-950/30'
                ]
            ];
        }

        // 10. AI Overview from real logs
        $avgResponseMs = AIUsageLog::where('status', 'success')->avg('response_time_ms');
        $aiOverview = [
            'total_chat' => $aiChatsTotal,
            'vision_requests' => max(
                AIUsageLog::where('request_type', 'vision')->count(),
                AiUsage::where('usage_type', 'vision')->count()
            ),
            'ocr_requests' => AIUsageLog::where('request_type', 'ocr')->count(),
            'avg_response_time' => $avgResponseMs ? round($avgResponseMs / 1000, 2) : 0,
            'queue_count' => DB::table('jobs')->count(),
        ];

        if ($request->wantsJson() || $request->boolean('ajax')) {
            return response()->json([
                'stats' => $stats,
                'aiOverview' => $aiOverview,
            ]);
        }

        return view('admin.dashboard', compact('stats', 'recentActivities', 'aiOverview'));
    }
}
