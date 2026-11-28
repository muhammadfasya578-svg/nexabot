<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $userName,
        public string $invoiceNumber,
        public string $itemName,
        public int $amount,
        public string $decision,
        public ?string $reason = null
    ) {
    }

    public function build()
    {
        $subject = $this->decision === 'approved'
            ? "Pembayaran Disetujui (#{$this->invoiceNumber}) — NexaBot AI"
            : "Pembayaran Ditolak (#{$this->invoiceNumber}) — NexaBot AI";

        return $this->subject($subject)
            ->markdown('emails.payment_status');
    }
}
