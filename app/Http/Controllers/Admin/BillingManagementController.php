<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Subscription;
use App\Models\Workspace;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BillingManagementController extends Controller
{
    /**
     * Show all transactions for admin.
     */
    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = Transaction::with(['user', 'package'])->orderByDesc('created_at');

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhereHas('user', function($qu) use ($search) {
                      $qu->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $transactions = $query->paginate(15)->withQueryString();

        return view('admin.billing.index', compact('transactions', 'status', 'search'));
    }

    /**
     * Confirm a pending manual/gateway transaction as paid.
     */
    public function confirmPayment(Request $request, Transaction $transaction)
    {
        if ($transaction->status === 'paid') {
            return redirect()->back()->with('info', 'Transaksi ini sudah lunas.');
        }

        try {
            DB::transaction(function () use ($transaction) {
                // Reload transaction record with pessimistic lock
                $lockedTransaction = Transaction::where('id', $transaction->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedTransaction->status === 'paid') {
                    return;
                }

                // Update Transaction Status to Paid
                $lockedTransaction->update([
                    'status' => 'paid',
                    'reference' => 'ADMIN-' . strtoupper(bin2hex(random_bytes(6))),
                    'paid_at' => now(),
                ]);

                $user = $lockedTransaction->user;
                $package = $lockedTransaction->package;

                // Retrieve existing subscription
                $existingSub = $user->subscription;

                // Subscription Activation Logic
                if ($existingSub && $existingSub->status === 'active' && $existingSub->expired_at && $existingSub->expired_at->isFuture()) {
                    // Extension: Add days from current expiry date
                    $expiredAt = $existingSub->expired_at->addDays($package->duration_days);
                    
                    $existingSub->update([
                        'package_id' => $package->id,
                        'expired_at' => $expiredAt,
                    ]);
                    
                    $subscription = $existingSub;
                } else {
                    // New activation starting today
                    $expiredAt = now()->addDays($package->duration_days);

                    if ($existingSub) {
                        $existingSub->update([
                            'package_id' => $package->id,
                            'started_at' => now(),
                            'expired_at' => $expiredAt,
                            'status' => 'active',
                        ]);
                        $subscription = $existingSub;
                    } else {
                        $subscription = $user->subscription()->create([
                            'package_id' => $package->id,
                            'started_at' => now(),
                            'expired_at' => $expiredAt,
                            'status' => 'active',
                        ]);
                    }
                }

                // Log audit trail
                $workspaceId = Workspace::where('owner_id', $user->id)->value('id');
                if ($workspaceId) {
                    AuditLogger::log(
                        'Pembayaran manual dikonfirmasi oleh Admin & Subscription Aktif: ' . $package->name,
                        'billing',
                        [
                            'package' => $package->name,
                            'invoice' => $lockedTransaction->invoice_number,
                            'amount' => $lockedTransaction->amount,
                            'confirmed_by' => auth()->user()->name ?? 'System Admin',
                        ],
                        $user->id,
                        $workspaceId
                    );
                }

                // Dispatch Success events
                event(new \App\Events\PaymentSuccess($lockedTransaction));
                event(new \App\Events\SubscriptionActivated($subscription));
            });

            return redirect()->back()->with('success', 'Pembayaran transaksi #' . $transaction->invoice_number . ' berhasil dikonfirmasi sebagai PAID.');

        } catch (\Exception $e) {
            Log::error('Admin Payment Confirmation Failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal mengonfirmasi pembayaran: ' . $e->getMessage());
        }
    }
}
