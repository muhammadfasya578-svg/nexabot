<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\AiTransaction;
use App\Services\AiSubscriptionService;
use App\Services\Contracts\PaymentServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentServiceInterface $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Handlesecure Tripay callback webhook.
     */
    public function handleCallback(Request $request)
    {
        $headers = $request->headers->all();
        $payload = $request->getContent();

        // 1. Verify Callback Authenticity (HMAC Signature Verification)
        $data = $this->paymentService->verifyWebhook($headers, $payload);

        if (!$data) {
            return response()->json([
                'success' => false,
                'message' => 'Tanda tangan tidak valid. Akses ditolak.'
            ], 400);
        }

        $merchantRef = $data['merchant_ref'] ?? null;
        $reference = $data['reference'] ?? null;
        $status = strtoupper($data['status'] ?? '');

        if (!$merchantRef) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter merchant_ref kosong.'
            ], 400);
        }

        // 2. Fetch the corresponding local Transaction
        $transaction = Transaction::where('invoice_number', $merchantRef)->first();

        if (!$transaction) {
            // Check if this is an AI subscription transaction
            return $this->handleAiCallback($merchantRef, $reference, $status);
        }

        // Idempotency: If already paid, return success immediately
        if ($transaction->status === 'paid') {
            return response()->json(['success' => true]);
        }

        // 3. Process Payment Confirmation
        if ($status === 'PAID') {
            try {
                // Use DB Transaction with Exclusive Row Locks to guarantee thread safety
                DB::transaction(function () use ($transaction, $reference) {
                    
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
                        'reference' => $reference,
                        'paid_at' => now(),
                    ]);

                    $user = $lockedTransaction->user;
                    $package = $lockedTransaction->package;

                    if ($package->slug === 'ai-subscription') {
                        // Activate/Extend AI Subscription
                        if ($user->ai_expired_at && $user->ai_expired_at->isFuture()) {
                            $user->ai_expired_at = $user->ai_expired_at->addDays($package->duration_days);
                        } else {
                            $user->ai_expired_at = now()->addDays($package->duration_days);
                        }
                        $user->save();

                        // Retrieve user's workspace
                        $workspaceId = \App\Models\Workspace::where('owner_id', $user->id)->value('id');
                        if ($workspaceId) {
                            \App\Services\AuditLogger::log(
                                'Pembayaran berhasil & AI Add-on Aktif: ' . $package->name,
                                'billing',
                                [
                                    'package' => $package->name,
                                    'invoice' => $lockedTransaction->invoice_number,
                                    'amount' => $lockedTransaction->amount,
                                ],
                                $user->id,
                                $workspaceId
                            );
                        }

                        // Dispatch Phase 3 events
                        event(new \App\Events\PaymentSuccess($lockedTransaction));
                        return;
                    }

                    // Retrieve existing subscription (if any)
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

                    // Retrieve user's workspace
                    $workspaceId = \App\Models\Workspace::where('owner_id', $user->id)->value('id');
                    if ($workspaceId) {
                        \App\Services\AuditLogger::log(
                            'Pembayaran berhasil & Subscription Aktif: ' . $package->name,
                            'billing',
                            [
                                'package' => $package->name,
                                'invoice' => $lockedTransaction->invoice_number,
                                'amount' => $lockedTransaction->amount,
                            ],
                            $user->id,
                            $workspaceId
                        );
                    }

                    // Dispatch Phase 3 events
                    event(new \App\Events\PaymentSuccess($lockedTransaction));
                    event(new \App\Events\SubscriptionActivated($subscription));
                });

                return response()->json(['success' => true]);

            } catch (\Exception $e) {
                Log::error('Callback Subscription Activation Failed: ' . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memproses aktivasi paket.'
                ], 500);
            }
        } elseif (in_array($status, ['EXPIRED', 'FAILED'])) {
            $transaction->update(['status' => strtolower($status)]);
            return response()->json(['success' => true]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status transaksi pending.'
        ]);
    }

    /**
     * Handle webhook callbacks specifically for AI subscription transactions.
     */
    protected function handleAiCallback($merchantRef, $reference, $status)
    {
        $transaction = AiTransaction::where('invoice_number', $merchantRef)->first();

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan.'
            ], 404);
        }

        // Idempotency: If already paid, return success immediately
        if ($transaction->status === 'paid') {
            return response()->json(['success' => true]);
        }

        if ($status === 'PAID') {
            try {
                DB::transaction(function () use ($transaction, $reference) {
                    $lockedTransaction = AiTransaction::where('id', $transaction->id)
                        ->lockForUpdate()
                        ->first();

                    if ($lockedTransaction->status === 'paid') {
                        return;
                    }

                    // Update transaction state
                    $lockedTransaction->update([
                        'status' => 'paid',
                        'reference' => $reference,
                        'paid_at' => now(),
                    ]);

                    // Activate the AI Subscription using the service
                    $service = app(AiSubscriptionService::class);
                    $service->activateSubscription($lockedTransaction->user, $lockedTransaction->aiPlan, $lockedTransaction);

                    // Log audit log
                    $user = $lockedTransaction->user;
                    $workspaceId = \App\Models\Workspace::where('owner_id', $user->id)->value('id');
                    if ($workspaceId) {
                        \App\Services\AuditLogger::log(
                            'Pembayaran AI berhasil & AI Subscription Aktif: ' . $lockedTransaction->aiPlan->name,
                            'billing',
                            [
                                'plan' => $lockedTransaction->aiPlan->name,
                                'invoice' => $lockedTransaction->invoice_number,
                                'amount' => $lockedTransaction->amount,
                            ],
                            $user->id,
                            $workspaceId
                        );
                    }
                });

                return response()->json(['success' => true]);
            } catch (\Exception $e) {
                Log::error('Callback AI Subscription Activation Failed: ' . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memproses aktivasi paket AI.'
                ], 500);
            }
        } elseif (in_array($status, ['EXPIRED', 'FAILED'])) {
            $transaction->update(['status' => strtolower($status)]);
            return response()->json(['success' => true]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status transaksi AI pending.'
        ]);
    }
}
