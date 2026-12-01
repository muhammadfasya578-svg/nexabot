<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiSubscription;
use App\Models\AiTransaction;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\Workspace;
use App\Services\BillingVerificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillingManagementController extends Controller
{
    public function __construct(
        protected BillingVerificationService $verificationService
    ) {
    }

    /**
     * Show unified platform + AI transactions history & verification queue.
     */
    public function index(Request $request)
    {
        $filters = $this->extractFilters($request);

        // Build unified items matching non-status filters so tab counts stay accurate
        $baseItems = $this->collectFilteredItems(
            $filters['type'],
            $filters['search'],
            $filters['date_from'],
            $filters['date_to']
        );

        $tabCounts = [
            'waiting_verification' => $baseItems->where('status', 'waiting_verification')->count(),
            'paid' => $baseItems->where('status', 'paid')->count(),
            'rejected' => $baseItems->where('status', 'rejected')->count(),
            'expired_cancelled' => $baseItems->whereIn('status', ['expired', 'cancelled'])->count(),
            'all' => $baseItems->count(),
        ];

        $filtered = $this->applyStatusFilter($baseItems, $filters['status'])->values();

        $perPage = 20;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $transactions = new LengthAwarePaginator(
            $filtered->forPage($currentPage, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $summary = $this->buildMonthlySummary();

        return view('admin.billing.index', [
            'transactions' => $transactions,
            'status' => $filters['status'],
            'search' => $filters['search'],
            'type' => $filters['type'],
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'tabCounts' => $tabCounts,
            'summary' => $summary,
        ]);
    }

    /**
     * Export filtered transactions (platform + AI) as CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $baseItems = $this->collectFilteredItems(
            $filters['type'],
            $filters['search'],
            $filters['date_from'],
            $filters['date_to']
        );
        $items = $this->applyStatusFilter($baseItems, $filters['status'])->values();

        $filename = 'billing-transactions-' . date('Ymd-His') . '.csv';

        return response()->stream(function () use ($items) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Jenis',
                'Tanggal Dibuat',
                'Invoice',
                'Referensi',
                'User',
                'Email',
                'Workspace',
                'Paket',
                'Nominal',
                'Status',
                'Diverifikasi Oleh',
                'Waktu Verifikasi',
                'Alasan Penolakan',
            ]);

            foreach ($items as $item) {
                fputcsv($handle, [
                    $item['kind'] === 'ai' ? 'AI Add-on' : 'Platform',
                    $item['created_at'] ? $item['created_at']->format('Y-m-d H:i:s') : '-',
                    $item['invoice_number'],
                    $item['reference'] ?? '-',
                    $item['user_name'],
                    $item['user_email'],
                    $item['workspace_name'] ?? '-',
                    $item['package_name'],
                    $item['amount'],
                    $item['status'],
                    $item['verifier_name'] ?? '-',
                    $item['verified_at'] ? $item['verified_at']->format('Y-m-d H:i:s') : '-',
                    $item['reject_reason'] ?? '-',
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Approve a platform manual transaction.
     */
    public function confirmPayment(Request $request, Transaction $transaction)
    {
        try {
            $this->verificationService->approve($transaction, $request->user());

            return redirect()->back()->with('success', 'Pembayaran transaksi #' . $transaction->invoice_number . ' berhasil disetujui (PAID).');
        } catch (\DomainException $e) {
            return redirect()->back()->with('info', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Admin Payment Confirmation Failed: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Gagal menyetujui pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Reject a platform manual transaction with mandatory reason.
     */
    public function rejectPayment(Request $request, Transaction $transaction)
    {
        $validated = $request->validate([
            'reject_reason' => 'required|string|max:500',
        ]);

        try {
            $this->verificationService->reject($transaction, $request->user(), $validated['reject_reason']);

            return redirect()->back()->with('success', 'Pembayaran transaksi #' . $transaction->invoice_number . ' ditolak.');
        } catch (\DomainException $e) {
            return redirect()->back()->with('info', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Admin Payment Rejection Failed: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Gagal menolak pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Approve an AI manual transaction.
     */
    public function confirmAiPayment(Request $request, AiTransaction $transaction)
    {
        try {
            $this->verificationService->approve($transaction, $request->user());

            return redirect()->back()->with('success', 'Pembayaran transaksi AI #' . $transaction->invoice_number . ' berhasil disetujui (PAID).');
        } catch (\DomainException $e) {
            return redirect()->back()->with('info', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Admin AI Payment Confirmation Failed: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Gagal menyetujui pembayaran AI: ' . $e->getMessage());
        }
    }

    /**
     * Reject an AI manual transaction with mandatory reason.
     */
    public function rejectAiPayment(Request $request, AiTransaction $transaction)
    {
        $validated = $request->validate([
            'reject_reason' => 'required|string|max:500',
        ]);

        try {
            $this->verificationService->reject($transaction, $request->user(), $validated['reject_reason']);

            return redirect()->back()->with('success', 'Pembayaran transaksi AI #' . $transaction->invoice_number . ' ditolak.');
        } catch (\DomainException $e) {
            return redirect()->back()->with('info', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Admin AI Payment Rejection Failed: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Gagal menolak pembayaran AI: ' . $e->getMessage());
        }
    }

    private function extractFilters(Request $request): array
    {
        $status = $request->has('status')
            ? (string) $request->query('status')
            : 'waiting_verification';

        $allowedStatuses = ['waiting_verification', 'paid', 'rejected', 'expired_cancelled', 'all'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'waiting_verification';
        }

        $type = (string) $request->query('type', 'all');
        if (!in_array($type, ['all', 'platform', 'ai'], true)) {
            $type = 'all';
        }

        return [
            'status' => $status,
            'type' => $type,
            'search' => trim((string) $request->query('search', '')),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];
    }

    private function collectFilteredItems(string $type, string $search, ?string $dateFrom, ?string $dateTo): Collection
    {
        $items = collect();

        if ($type === 'all' || $type === 'platform') {
            $platformQuery = Transaction::with(['user', 'package', 'verifier']);
            $this->applyCommonFilters($platformQuery, $search, $dateFrom, $dateTo);

            foreach ($platformQuery->get() as $tx) {
                $items->push([
                    'id' => $tx->id,
                    'kind' => 'platform',
                    'model' => $tx,
                    'invoice_number' => $tx->invoice_number,
                    'reference' => $tx->reference,
                    'user_id' => $tx->user_id,
                    'user_name' => $tx->user->name ?? 'User Terhapus',
                    'user_email' => $tx->user->email ?? '-',
                    'user_phone' => $tx->user->phone ?? null,
                    'package_name' => $tx->package->name ?? 'Paket Terhapus',
                    'package_price' => $tx->package->price ?? null,
                    'amount' => (int) $tx->amount,
                    'payment_method' => $tx->payment_method,
                    'proof_of_payment' => $tx->proof_of_payment,
                    'status' => $tx->status,
                    'verifier_name' => $tx->verifier->name ?? null,
                    'verified_at' => $tx->verified_at,
                    'reject_reason' => $tx->reject_reason,
                    'paid_at' => $tx->paid_at,
                    'created_at' => $tx->created_at,
                ]);
            }
        }

        if ($type === 'all' || $type === 'ai') {
            $aiQuery = AiTransaction::with(['user', 'aiPlan', 'verifier']);
            $this->applyCommonFilters($aiQuery, $search, $dateFrom, $dateTo);

            foreach ($aiQuery->get() as $tx) {
                $items->push([
                    'id' => $tx->id,
                    'kind' => 'ai',
                    'model' => $tx,
                    'invoice_number' => $tx->invoice_number,
                    'reference' => $tx->reference,
                    'user_id' => $tx->user_id,
                    'user_name' => $tx->user->name ?? 'User Terhapus',
                    'user_email' => $tx->user->email ?? '-',
                    'user_phone' => $tx->user->phone ?? null,
                    'package_name' => $tx->aiPlan->name ?? 'Plan Terhapus',
                    'package_price' => $tx->aiPlan->price ?? null,
                    'amount' => (int) $tx->amount,
                    'payment_method' => $tx->payment_method,
                    'proof_of_payment' => $tx->proof_of_payment,
                    'status' => $tx->status,
                    'verifier_name' => $tx->verifier->name ?? null,
                    'verified_at' => $tx->verified_at,
                    'reject_reason' => $tx->reject_reason,
                    'paid_at' => $tx->paid_at,
                    'created_at' => $tx->created_at,
                ]);
            }
        }

        $userIds = $items->pluck('user_id')->filter()->unique()->values();
        $workspaces = $userIds->isNotEmpty()
            ? Workspace::whereIn('owner_id', $userIds)->pluck('name', 'owner_id')
            : collect();

        return $items
            ->map(function (array $item) use ($workspaces) {
                $item['workspace_name'] = $item['user_id'] ? ($workspaces[$item['user_id']] ?? null) : null;
                return $item;
            })
            ->sortByDesc(function (array $item) {
                $ts = $item['created_at'] ? $item['created_at']->getTimestamp() : 0;
                return sprintf('%012d-%010d', $ts, $item['id']);
            })
            ->values();
    }

    private function applyCommonFilters($query, string $search, ?string $dateFrom, ?string $dateTo): void
    {
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($qu) use ($search) {
                        $qu->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($dateFrom)) {
            $query->where('created_at', '>=', Carbon::parse($dateFrom)->startOfDay());
        }

        if (!empty($dateTo)) {
            $query->where('created_at', '<=', Carbon::parse($dateTo)->endOfDay());
        }
    }

    private function applyStatusFilter(Collection $items, string $status): Collection
    {
        if ($status === 'all') {
            return $items;
        }

        if ($status === 'expired_cancelled') {
            return $items->whereIn('status', ['expired', 'cancelled']);
        }

        return $items->where('status', $status);
    }

    private function buildMonthlySummary(): array
    {
        $monthStart = now()->startOfMonth();

        $approvedPlatform = (int) Transaction::where('status', 'paid')
            ->where(function ($q) use ($monthStart) {
                $q->where('verified_at', '>=', $monthStart)
                    ->orWhere(function ($sub) use ($monthStart) {
                        $sub->whereNull('verified_at')->where('paid_at', '>=', $monthStart);
                    });
            })
            ->sum('amount');

        $approvedAi = (int) AiTransaction::where('status', 'paid')
            ->where(function ($q) use ($monthStart) {
                $q->where('verified_at', '>=', $monthStart)
                    ->orWhere(function ($sub) use ($monthStart) {
                        $sub->whereNull('verified_at')->where('paid_at', '>=', $monthStart);
                    });
            })
            ->sum('amount');

        $waitingCount = Transaction::where('status', 'waiting_verification')->count()
            + AiTransaction::where('status', 'waiting_verification')->count();

        $rejectedThisMonth = Transaction::where('status', 'rejected')
            ->where(function ($q) use ($monthStart) {
                $q->where('verified_at', '>=', $monthStart)
                    ->orWhere(function ($sub) use ($monthStart) {
                        $sub->whereNull('verified_at')->where('updated_at', '>=', $monthStart);
                    });
            })
            ->count()
            + AiTransaction::where('status', 'rejected')
            ->where(function ($q) use ($monthStart) {
                $q->where('verified_at', '>=', $monthStart)
                    ->orWhere(function ($sub) use ($monthStart) {
                        $sub->whereNull('verified_at')->where('updated_at', '>=', $monthStart);
                    });
            })
            ->count();

        $activePlatformSubs = Subscription::where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>', now());
            })
            ->count();

        $activeAiSubs = AiSubscription::where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>', now());
            })
            ->count();

        return [
            'approved_amount_this_month' => $approvedPlatform + $approvedAi,
            'approved_platform_amount_this_month' => $approvedPlatform,
            'approved_ai_amount_this_month' => $approvedAi,
            'active_platform_subscriptions' => $activePlatformSubs,
            'active_ai_subscriptions' => $activeAiSubs,
            'waiting_count' => $waitingCount,
            'rejected_count_this_month' => $rejectedThisMonth,
        ];
    }
}
