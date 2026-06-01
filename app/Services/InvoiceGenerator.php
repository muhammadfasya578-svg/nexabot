<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;

class InvoiceGenerator
{
    /**
     * Generate a unique invoice number.
     */
    public static function generate(): string
    {
        $today = Carbon::today()->format('Ymd');
        $prefix = 'INV-' . $today . '-';

        // Query the latest transaction of today
        $latestTransaction = Transaction::where('invoice_number', 'like', $prefix . '%')
            ->orderBy('invoice_number', 'desc')
            ->first();

        if ($latestTransaction) {
            // Extract the last 4 digits and increment
            $lastSequence = substr($latestTransaction->invoice_number, -4);
            $nextSequence = str_pad((int)$lastSequence + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextSequence = '0001';
        }

        return $prefix . $nextSequence;
    }
}
