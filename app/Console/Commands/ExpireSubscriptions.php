<?php

namespace App\Console\Commands;

use App\Models\AiTransaction;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Services\AiSubscriptionService;
use Illuminate\Console\Command;

class ExpireSubscriptions extends Command
{
    protected $signature = 'nexabot:expire-subscriptions';

    protected $description = 'Mark expired platform/AI subscriptions and stale pending transactions as expired';

    public function handle(AiSubscriptionService $aiSubscriptionService): int
    {
        $expiredPlatform = Subscription::where('status', 'active')
            ->whereNotNull('expired_at')
            ->where('expired_at', '<', now())
            ->update(['status' => 'expired']);

        $aiSubscriptionService->checkExpiringSubscriptions();

        $cutoff = now()->subHours((int) config('payment.pending_expiry_hours', 24));

        $expiredTx = Transaction::where('status', 'pending')
            ->where('created_at', '<', $cutoff)
            ->update(['status' => 'expired']);

        $expiredAiTx = AiTransaction::where('status', 'pending')
            ->where('created_at', '<', $cutoff)
            ->update(['status' => 'expired']);

        $this->info("Expired platform={$expiredPlatform}, tx={$expiredTx}, ai_tx={$expiredAiTx}");

        return self::SUCCESS;
    }
}
