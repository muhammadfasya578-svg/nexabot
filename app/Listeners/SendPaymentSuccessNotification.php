<?php

namespace App\Listeners;

use App\Events\PaymentSuccess;
use App\Mail\PaymentSuccessMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class SendPaymentSuccessNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Handle the event.
     */
    public function handle(PaymentSuccess $event): void
    {
        $transaction = $event->transaction;
        
        // Asynchronously send the email to the client
        Mail::to($transaction->user->email)->send(new PaymentSuccessMail($transaction));
    }
}
