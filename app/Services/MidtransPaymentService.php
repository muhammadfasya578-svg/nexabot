<?php

namespace App\Services;

use App\Models\User;
use App\Models\Package;
use App\Services\Contracts\PaymentServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MidtransPaymentService implements PaymentServiceInterface
{
    protected $serverKey;
    protected $clientKey;
    protected $isProduction;
    protected $apiUrl;

    public function __construct()
    {
        $this->serverKey = config('services.midtrans.server_key');
        $this->clientKey = config('services.midtrans.client_key');
        $this->isProduction = config('services.midtrans.is_production');
        $this->apiUrl = $this->isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    /**
     * Get active payment channels. For Midtrans SNAP, it is unified under one Snap interface.
     */
    public function getPaymentChannels(): array
    {
        return [
            [
                'code' => 'snap',
                'name' => 'Midtrans Instant Payment (QRIS, E-Wallet, VA, Card)',
                'group' => 'Metode Pembayaran Instan',
                'fee' => 0
            ]
        ];
    }

    /**
     * Create a payment transaction using Midtrans SNAP API.
     */
    public function createTransaction(User $user, Package $package, string $paymentMethod, string $invoiceNumber): array
    {
        $amount = $package->price;

        // Graceful mock fallback if credentials are missing
        if (empty($this->serverKey)) {
            return [
                'success' => true,
                'reference' => 'REF-' . strtoupper(bin2hex(random_bytes(6))),
                'payment_url' => route('payment.pending', ['invoice' => $invoiceNumber]),
                'amount' => $amount,
                'status' => 'pending',
            ];
        }

        // Format raw float amounts to standard integer values for Midtrans API
        $formattedAmount = round($amount);

        $payload = [
            'transaction_details' => [
                'order_id' => $invoiceNumber,
                'gross_amount' => (int)$formattedAmount,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
            ],
            'item_details' => [
                [
                    'id' => $package->slug,
                    'price' => (int)$formattedAmount,
                    'quantity' => 1,
                    'name' => 'Paket ' . $package->name,
                ]
            ],
            'callbacks' => [
                'finish' => route('payment.success', ['invoice' => $invoiceNumber]),
                'unfinish' => route('payment.pending', ['invoice' => $invoiceNumber]),
                'error' => route('payment.failed', ['invoice' => $invoiceNumber]),
            ]
        ];

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])
            ->withBasicAuth($this->serverKey, '')
            ->post($this->apiUrl, $payload);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'reference' => $data['token'] ?? null,
                    'payment_url' => $data['redirect_url'] ?? null,
                    'amount' => $amount,
                    'status' => 'pending',
                ];
            }

            Log::error('Midtrans Create Transaction Failed API Response: ' . $response->body());
            return [
                'success' => false,
                'message' => $response->json()['error_messages'][0] ?? 'Gagal membuat transaksi di Midtrans.',
            ];

        } catch (\Exception $e) {
            Log::error('Midtrans Create Transaction Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem saat menghubungi Midtrans.',
            ];
        }
    }

    /**
     * Verify the webhook signature and decode the payload.
     */
    public function verifyWebhook(array $headers, string $jsonPayload): ?array
    {
        $data = json_decode($jsonPayload, true);
        
        if (!$data) {
            Log::warning('Midtrans Callback Payload is empty or invalid JSON');
            return null;
        }

        $orderId = $data['order_id'] ?? null;
        $statusCode = $data['status_code'] ?? null;
        $grossAmount = $data['gross_amount'] ?? null;
        $signatureKey = $data['signature_key'] ?? null;

        if (!$orderId || !$statusCode || !$grossAmount || !$signatureKey) {
            Log::warning('Midtrans Callback Missing Parameters');
            return null;
        }

        // Verify SHA512 Signature
        // Format: SHA512(order_id + status_code + gross_amount + ServerKey)
        $rawString = $orderId . $statusCode . $grossAmount . $this->serverKey;
        $expectedSignature = hash('sha512', $rawString);

        if (!hash_equals($expectedSignature, $signatureKey)) {
            Log::warning('Midtrans Callback Signature Mismatch.', [
                'expected' => $expectedSignature,
                'received' => $signatureKey,
            ]);
            return null;
        }

        // Map Midtrans statuses to application-level unified statuses
        $transactionStatus = $data['transaction_status'] ?? '';
        $mappedStatus = 'pending';

        if (in_array($transactionStatus, ['settlement', 'capture'])) {
            $mappedStatus = 'PAID';
        } elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'])) {
            $mappedStatus = 'FAILED';
        }

        return [
            'merchant_ref' => $orderId,
            'reference' => $data['transaction_id'] ?? null,
            'status' => $mappedStatus,
        ];
    }
}
