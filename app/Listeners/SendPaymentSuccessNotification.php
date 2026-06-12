<?php

namespace App\Listeners;

use App\Events\PaymentSuccess;
use App\Mail\PaymentSuccessMail;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;

class SendPaymentSuccessNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Handle the event.
     */
    public function handle(PaymentSuccess $event): void
    {
        $transaction = $event->transaction;
        $user = $transaction->user;
        $package = $transaction->package;

        // Idempotency: Prevent duplicate execution for the same transaction within 30 seconds
        $lockKey = "payment_success_notified_{$transaction->id}";
        if (Cache::has($lockKey)) {
            return;
        }
        Cache::put($lockKey, true, 30);
        
        // Asynchronously send the email to the client
        Mail::to($user->email)->send(new PaymentSuccessMail($transaction));

        // Save notification in database with dynamic messages (no "transaksi"/"pembayaran" for free package)
        $msg = $package->price == 0 
            ? "Paket gratis {$package->name} Anda telah berhasil diaktifkan secara otomatis! Selamat menikmati layanan NexaBot."
            : "Pembayaran berhasil diproses dan paket {$package->name} Anda telah aktif! Terima kasih atas kepercayaan Anda.";

        Notification::create([
            'user_id' => $user->id,
            'type' => 'payment_success',
            'title' => $package->price == 0 ? 'Paket Gratis Aktif' : 'Pembayaran Berhasil',
            'message' => $msg,
            'data' => [
                'transaction_id' => $transaction->id,
                'package_id' => $package->id
            ]
        ]);
    }
}
