<?php

namespace App\Services\Contracts;

use App\Models\User;
use App\Models\Package;

interface PaymentServiceInterface
{
    /**
     * Get all active payment channels from the provider.
     */
    public function getPaymentChannels(): array;

    /**
     * Create a payment transaction with the provider.
     */
    public function createTransaction(User $user, Package $package, string $paymentMethod, string $invoiceNumber): array;

    /**
     * Verify the webhook signature and decode the payload.
     */
    public function verifyWebhook(array $headers, string $jsonPayload): ?array;
}
