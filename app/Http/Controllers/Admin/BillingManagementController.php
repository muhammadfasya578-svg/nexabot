<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\AiTransaction;
use App\Models\Subscription;
use App\Models\Workspace;
use App\Services\AuditLogger;
use App\Services\AiSubscriptionService;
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
        $type = $request->query('type', 'platform');

        if ($type === 'ai') {
            $query = AiTransaction::with(['user', 'aiPlan'])->orderByDesc('created_at');
        } else {
            $query = Transaction::with(['user', 'package'])->orderByDesc('created_at');
        }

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

        return view('admin.billing.index', compact('transactions', 'status', 'search', 'type'));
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

                // Send WhatsApp notification
                $this->sendWaNotification($user, 'Paket ' . $package->name, $lockedTransaction->invoice_number);
            });

            return redirect()->back()->with('success', 'Pembayaran transaksi #' . $transaction->invoice_number . ' berhasil dikonfirmasi sebagai PAID.');

        } catch (\Exception $e) {
            Log::error('Admin Payment Confirmation Failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal mengonfirmasi pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Confirm a pending manual/gateway AI transaction as paid.
     */
    public function confirmAiPayment(Request $request, AiTransaction $transaction)
    {
        if ($transaction->status === 'paid') {
            return redirect()->back()->with('info', 'Transaksi AI ini sudah lunas.');
        }

        try {
            DB::transaction(function () use ($transaction) {
                // Reload transaction record with pessimistic lock
                $lockedTransaction = AiTransaction::where('id', $transaction->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedTransaction->status === 'paid') {
                    return;
                }

                // Update Transaction Status to Paid
                $lockedTransaction->update([
                    'status' => 'paid',
                    'reference' => 'ADMIN-AI-' . strtoupper(bin2hex(random_bytes(6))),
                    'paid_at' => now(),
                ]);

                // Activate the AI Subscription using the service
                $service = app(AiSubscriptionService::class);
                $service->activateSubscription($lockedTransaction->user, $lockedTransaction->aiPlan, $lockedTransaction);

                $user = $lockedTransaction->user;
                $aiPlan = $lockedTransaction->aiPlan;

                // Log audit trail
                $workspaceId = Workspace::where('owner_id', $user->id)->value('id');
                if ($workspaceId) {
                    AuditLogger::log(
                        'Pembayaran manual AI dikonfirmasi oleh Admin & Subscription AI Aktif: ' . $aiPlan->name,
                        'billing',
                        [
                            'plan' => $aiPlan->name,
                            'invoice' => $lockedTransaction->invoice_number,
                            'amount' => $lockedTransaction->amount,
                            'confirmed_by' => auth()->user()->name ?? 'System Admin',
                        ],
                        $user->id,
                        $workspaceId
                    );
                }

                // Send WhatsApp notification
                $this->sendWaNotification($user, 'Paket AI ' . $aiPlan->name, $lockedTransaction->invoice_number);
            });

            return redirect()->back()->with('success', 'Pembayaran transaksi AI #' . $transaction->invoice_number . ' berhasil dikonfirmasi sebagai PAID.');

        } catch (\Exception $e) {
            Log::error('Admin AI Payment Confirmation Failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal mengonfirmasi pembayaran AI: ' . $e->getMessage());
        }
    }

    /**
     * Send WhatsApp notification if a connected device is available.
     */
    protected function sendWaNotification($user, $packageName, $invoiceNumber)
    {
        if (empty($user->phone)) {
            return;
        }

        try {
            // Find any active/connected WhatsApp device in the system to act as a sender
            $device = \App\Models\WhatsappDevice::where('status', 'connected')->first();
            if (!$device) {
                Log::info("WhatsApp Notification skipped: No connected WhatsappDevice found in the system.");
                return;
            }

            // Format phone number
            $recipient = preg_replace('/[^0-9]/', '', $user->phone);
            if (str_starts_with($recipient, '0')) {
                $recipient = '62' . substr($recipient, 1);
            } elseif (str_starts_with($recipient, '8')) {
                $recipient = '62' . $recipient;
            }

            $message = "Halo *{$user->name}*,\n\n"
                     . "Terima kasih! Pembayaran manual Anda untuk *{$packageName}* (Invoice: #{$invoiceNumber}) telah berhasil dikonfirmasi oleh Admin.\n\n"
                     . "Paket Anda kini telah *AKTIF*. Silakan masuk ke dashboard Anda untuk mulai menggunakan layanan.\n\n"
                     . "Salam,\n"
                     . "Team NexaBot";

            $apiService = app(\App\Services\EvolutionApiService::class);
            $result = $apiService->sendMessage($device->session_name, $recipient, $message);
            
            if (!empty($result['success'])) {
                Log::info("WhatsApp Notification sent to {$recipient} successfully via device {$device->session_name}.");
            } else {
                Log::error("WhatsApp Notification failed: " . json_encode($result));
            }
        } catch (\Exception $e) {
            Log::error("Failed to send WhatsApp Notification: " . $e->getMessage());
        }
    }
}
