<?php

namespace App\Services\Contracts;

use App\Models\Package;
use App\Models\User;

interface PaymentServiceInterface
{
    /**
     * Get all active manual payment channels from config.
     */
    public function getPaymentChannels(): array;

    /**
     * Create a manual payment instruction reference and local pending URL.
     */
    public function createTransaction(User $user, Package $package, string $paymentMethod, string $invoiceNumber): array;
}
