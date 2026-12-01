<?php

namespace App\Services;

use App\Events\PaymentSuccess;
use App\Events\SubscriptionActivated;
use App\Mail\PaymentStatusMail;
use App\Models\AiTransaction;
use App\Models\Notification;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BillingVerificationService
{
    public function __construct(
        protected AiSubscriptionService $aiSubscriptionService
    ) {
    }

    /**
     * Approve a pending/waiting_verification platform or AI transaction atomically.
     */
    public function approve(Model $transaction, User $admin): Model
    {
        if (!$transaction instanceof Transaction && !$transaction instanceof AiTransaction) {
            throw new \InvalidArgumentException('Unsupported transaction model.');
        }

        $isAi = $transaction instanceof AiTransaction;

        return DB::transaction(function () use ($transaction, $admin, $isAi) {
            $modelClass = $isAi ? AiTransaction::class : Transaction::class;
            $locked = $modelClass::where('id', $transaction->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'paid') {
                throw new \DomainException('Transaksi ini sudah disetujui sebelumnya.');
            }

            if (!in_array($locked->status, ['pending', 'waiting_verification'], true)) {
                throw new \DomainException('Hanya transaksi berstatus pending atau waiting_verification yang dapat disetujui.');
            }

            $locked->update([
                'status' => 'paid',
                'reference' => $locked->reference ?: (($isAi ? 'ADMIN-AI-' : 'ADMIN-') . strtoupper(bin2hex(random_bytes(6)))),
                'paid_at' => now(),
                'reject_reason' => null,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            $user = $locked->user;

            if ($isAi) {
                $plan = $locked->aiPlan;
                $this->aiSubscriptionService->activateSubscription($user, $plan, $locked);
                $itemName = $plan?->name ?? 'AI Plan';
            } else {
                $package = $locked->package;
                $itemName = $package?->name ?? 'Paket';

                if ($package && $package->slug === 'ai-subscription') {
                    $baseDate = ($user->ai_expired_at && $user->ai_expired_at->isFuture()) ? $user->ai_expired_at : now();
                    $user->ai_expired_at = Carbon::instance($baseDate->copy()->addDays($package->duration_days ?? 30));
                    $user->save();
                } elseif ($package) {
                    $subscription = $this->activateSinglePlatformSubscription($user, $package->id, (int) ($package->duration_days ?? 30));
                    event(new SubscriptionActivated($subscription));
                }

                event(new PaymentSuccess($locked));
            }

            $workspaceId = Workspace::where('owner_id', $user->id)->value('id');
            if ($workspaceId) {
                AuditLogger::log(
                    'Pembayaran manual disetujui oleh Admin: ' . $itemName,
                    'billing',
                    [
                        'decision' => 'approved',
                        'type' => $isAi ? 'ai' : 'platform',
                        'package' => $itemName,
                        'invoice' => $locked->invoice_number,
                        'amount' => $locked->amount,
                        'admin_id' => $admin->id,
                        'confirmed_by' => $admin->name,
                    ],
                    $admin->id,
                    $workspaceId
                );
            }

            $this->notifyUser($user, $locked, $itemName, 'approved');

            return $locked->fresh();
        });
    }

    /**
     * Reject a pending/waiting_verification platform or AI transaction with a mandatory reason.
     */
    public function reject(Model $transaction, User $admin, string $reason): Model
    {
        if (!$transaction instanceof Transaction && !$transaction instanceof AiTransaction) {
            throw new \InvalidArgumentException('Unsupported transaction model.');
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        $isAi = $transaction instanceof AiTransaction;

        return DB::transaction(function () use ($transaction, $admin, $reason, $isAi) {
            $modelClass = $isAi ? AiTransaction::class : Transaction::class;
            $locked = $modelClass::where('id', $transaction->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'paid') {
                throw new \DomainException('Transaksi yang sudah lunas tidak dapat ditolak.');
            }

            if (!in_array($locked->status, ['pending', 'waiting_verification'], true)) {
                throw new \DomainException('Transaksi dengan status saat ini tidak dapat ditolak.');
            }

            $locked->update([
                'status' => 'rejected',
                'reject_reason' => $reason,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            $user = $locked->user;
            $itemName = $isAi
                ? ($locked->aiPlan?->name ?? 'AI Plan')
                : ($locked->package?->name ?? 'Paket');

            $workspaceId = Workspace::where('owner_id', $user->id)->value('id');
            if ($workspaceId) {
                AuditLogger::log(
                    'Pembayaran manual ditolak oleh Admin: ' . $itemName,
                    'billing',
                    [
                        'decision' => 'rejected',
                        'reason' => $reason,
                        'type' => $isAi ? 'ai' : 'platform',
                        'package' => $itemName,
                        'invoice' => $locked->invoice_number,
                        'amount' => $locked->amount,
                        'admin_id' => $admin->id,
                        'confirmed_by' => $admin->name,
                    ],
                    $admin->id,
                    $workspaceId
                );
            }

            $this->notifyUser($user, $locked, $itemName, 'rejected', $reason);

            return $locked->fresh();
        });
    }

    /**
     * Ensure only one active platform subscription exists per user and extend/activate it.
     */
    protected function activateSinglePlatformSubscription(User $user, int $packageId, int $durationDays): Subscription
    {
        $activeSubs = Subscription::where('user_id', $user->id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->get();

        $primary = $activeSubs->first();

        // Mark any extra active subscriptions as expired so only one remains active
        if ($activeSubs->count() > 1) {
            Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->where('id', '!=', $primary->id)
                ->update(['status' => 'expired']);
        }

        if ($primary && $primary->expired_at && $primary->expired_at->isFuture()) {
            $primary->update([
                'package_id' => $packageId,
                'expired_at' => $primary->expired_at->copy()->addDays($durationDays),
            ]);

            $subscription = $primary->fresh('package');
            $this->grantBonusAiIfEnterprise($user, $subscription);

            return $subscription;
        }

        $latest = $primary ?? Subscription::where('user_id', $user->id)->latest('id')->first();
        $expiredAt = now()->addDays($durationDays);

        if ($latest) {
            $latest->update([
                'package_id' => $packageId,
                'started_at' => now(),
                'expired_at' => $expiredAt,
                'status' => 'active',
            ]);

            $subscription = $latest->fresh('package');
            $this->grantBonusAiIfEnterprise($user, $subscription);

            return $subscription;
        }

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'package_id' => $packageId,
            'started_at' => now(),
            'expired_at' => $expiredAt,
            'status' => 'active',
        ]);

        $this->grantBonusAiIfEnterprise($user, $subscription->fresh('package'));

        return $subscription;
    }

    /**
     * Enterprise platform plans grant a bonus AI Core add-on (upgradeable to higher AI tiers).
     */
    protected function grantBonusAiIfEnterprise(User $user, ?Subscription $subscription): void
    {
        if (!$subscription || !$subscription->package) {
            return;
        }

        if (app(EntitlementService::class)->isFullEntitlementPackage($subscription->package)) {
            app(AiSubscriptionService::class)->grantEnterpriseBonusAiCore($user, $subscription->expired_at);
        }
    }

    /**
     * Send in-app notification and email (if mail succeeds) for approval/rejection.
     */
    protected function notifyUser(User $user, Model $transaction, string $itemName, string $decision, ?string $reason = null): void
    {
        $isApproved = $decision === 'approved';
        $type = $isApproved ? 'payment_approved' : 'payment_rejected';
        $title = $isApproved ? 'Pembayaran Disetujui' : 'Pembayaran Ditolak';
        $message = $isApproved
            ? "Pembayaran untuk {$itemName} (Invoice #{$transaction->invoice_number}) telah diverifikasi dan disetujui. Layanan Anda kini aktif."
            : "Pembayaran untuk {$itemName} (Invoice #{$transaction->invoice_number}) ditolak. Alasan: {$reason}. Silakan unggah ulang bukti transfer yang valid.";

        Notification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => [
                'invoice_number' => $transaction->invoice_number,
                'decision' => $decision,
                'reason' => $reason,
            ],
        ]);

        try {
            if (!empty($user->email)) {
                Mail::to($user->email)->send(new PaymentStatusMail(
                    userName: $user->name,
                    invoiceNumber: $transaction->invoice_number,
                    itemName: $itemName,
                    amount: (int) $transaction->amount,
                    decision: $decision,
                    reason: $reason
                ));
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to send payment status email', [
                'user_id' => $user->id,
                'invoice' => $transaction->invoice_number,
                'decision' => $decision,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
