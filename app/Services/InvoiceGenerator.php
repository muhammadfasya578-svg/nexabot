<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;

class InvoiceGenerator
{
    public static function generate(): string
    {
        $today = Carbon::today()->format('Ymd');
        $prefix = 'INV-' . $today . '-';

        // Query the latest standard transaction of today
        $latestTransaction = Transaction::where('invoice_number', 'like', $prefix . '%')
            ->orderBy('invoice_number', 'desc')
            ->first();

        // Query the latest AI transaction of today
        $latestAiTransaction = \App\Models\AiTransaction::where('invoice_number', 'like', $prefix . '%')
            ->orderBy('invoice_number', 'desc')
            ->first();

        $maxSequence = 0;

        if ($latestTransaction) {
            $lastSequence = (int) substr($latestTransaction->invoice_number, -4);
            if ($lastSequence > $maxSequence) {
                $maxSequence = $lastSequence;
            }
        }

        if ($latestAiTransaction) {
            $lastAiSequence = (int) substr($latestAiTransaction->invoice_number, -4);
            if ($lastAiSequence > $maxSequence) {
                $maxSequence = $lastAiSequence;
            }
        }

        $nextSequence = str_pad($maxSequence + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $nextSequence;
    }
}
