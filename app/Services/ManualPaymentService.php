<?php

namespace App\Services;

use App\Models\Package;
use App\Models\User;
use App\Services\Contracts\PaymentServiceInterface;
use Illuminate\Support\Str;

class ManualPaymentService implements PaymentServiceInterface
{
    /**
     * Return all active manual transfer accounts configured in config/payment.php.
     */
    public function getPaymentChannels(): array
    {
        return config('payment.accounts', []);
    }

    /**
     * Find a configured account by its channel code.
     */
    public function findAccount(string $code): ?array
    {
        foreach ($this->getPaymentChannels() as $account) {
            if (($account['code'] ?? null) === $code) {
                return $account;
            }
        }

        return null;
    }

    /**
     * Create local manual transfer reference & pending instruction URL (no external HTTP calls).
     */
    public function createTransaction(User $user, Package $package, string $paymentMethod, string $invoiceNumber): array
    {
        $account = $this->findAccount($paymentMethod);
        if (!$account) {
            return [
                'success' => false,
                'message' => 'Metode pembayaran transfer manual tidak valid atau tidak tersedia.',
            ];
        }

        $isAi = request()->routeIs('ai.*') || request()->is('ai/*') || $package->slug === 'ai-subscription';
        $paymentUrl = $isAi
            ? route('ai.payment.pending', ['invoice' => $invoiceNumber])
            : route('payment.pending', ['invoice' => $invoiceNumber]);

        return [
            'success' => true,
            'reference' => 'MANUAL-' . strtoupper(Str::random(10)),
            'payment_url' => $paymentUrl,
            'amount' => (int) round($package->price),
            'status' => 'pending',
        ];
    }
}
