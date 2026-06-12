<?php

namespace App\Mail;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SubscriptionExpiringMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $user;
    public $subscription;
    public $daysLeft;

    /**
     * Create a new message instance.
     */
    public function __construct(User $user, Subscription $subscription, int $daysLeft)
    {
        $this->user = $user;
        $this->subscription = $subscription;
        $this->daysLeft = $daysLeft;
    }

    public function build()
    {
        $subject = $this->daysLeft <= 0 
            ? '❌ Masa Aktif Paket ' . $this->subscription->package->name . ' Telah Berakhir — NexaBot AI'
            : '⚠️ Peringatan: Masa Aktif Paket ' . $this->subscription->package->name . ' Segera Berakhir — NexaBot AI';

        return $this->subject($subject)
                    ->markdown('emails.subscription_expiring');
    }
}
