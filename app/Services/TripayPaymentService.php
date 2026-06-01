<?php

namespace App\Services;

use App\Models\User;
use App\Models\Package;
use App\Services\Contracts\PaymentServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TripayPaymentService implements PaymentServiceInterface
{
    protected $apiKey;
    protected $privateKey;
    protected $merchantCode;
    protected $apiUrl;

    public function __construct()
    {
        $this->apiKey = env('TRIPAY_API_KEY');
        $this->privateKey = env('TRIPAY_PRIVATE_KEY');
        $this->merchantCode = env('TRIPAY_MERCHANT_CODE');
        $this->apiUrl = env('TRIPAY_API_URL', 'https://tripay.co.id/api-sandbox');
    }

    /**
     * Get all active payment channels from the provider.
     */
    public function getPaymentChannels(): array
    {
        // Graceful mock fallback if credentials are missing
        if (empty($this->apiKey)) {
            return [
                ['code' => 'QRIS', 'name' => 'QRIS (Simulasi)', 'group' => 'E-Wallet', 'fee' => 0],
                ['code' => 'BCAVA', 'name' => 'BCA Virtual Account (Simulasi)', 'group' => 'Virtual Account', 'fee' => 2000],
                ['code' => 'BNIVA', 'name' => 'BNI Virtual Account (Simulasi)', 'group' => 'Virtual Account', 'fee' => 2000],
                ['code' => 'MANDIRIVA', 'name' => 'Mandiri Virtual Account (Simulasi)', 'group' => 'Virtual Account', 'fee' => 2000],
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
            ])->get(rtrim($this->apiUrl, '/') . '/merchant/payment-channel');

            if ($response->successful()) {
                return $response->json()['data'] ?? [];
            }
        } catch (\Exception $e) {
            Log::error('Tripay Payment Channels Fetch Failed: ' . $e->getMessage());
        }

        // Default mock fallback in case API fails
        return [
            ['code' => 'QRIS', 'name' => 'QRIS (Staging)', 'group' => 'E-Wallet', 'fee' => 0],
            ['code' => 'BCAVA', 'name' => 'BCA Virtual Account (Staging)', 'group' => 'Virtual Account', 'fee' => 2000],
        ];
    }

    /**
     * Create a payment transaction with the provider.
     */
    public function createTransaction(User $user, Package $package, string $paymentMethod, string $invoiceNumber): array
    {
        $amount = $package->price;
        
        // Generate Tripay Signature
        $signature = hash_hmac('sha256', $this->merchantCode . $invoiceNumber . $amount, $this->privateKey);

        // Graceful mock fallback if credentials are missing
        if (empty($this->apiKey)) {
            return [
                'success' => true,
                'reference' => 'REF-' . strtoupper(bin2hex(random_bytes(6))),
                'payment_url' => route('payment.pending', ['invoice' => $invoiceNumber]),
                'amount' => $amount,
                'status' => 'pending',
            ];
        }

        $payload = [
            'method' => $paymentMethod,
            'merchant_ref' => $invoiceNumber,
            'amount' => $amount,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '08123456789',
            'order_items' => [
                [
                    'sku' => $package->slug,
                    'name' => 'Paket ' . $package->name,
                    'price' => $amount,
                    'quantity' => 1,
                ]
            ],
            'callback_url' => route('api.tripay.callback'),
            'return_url' => route('payment.success', ['invoice' => $invoiceNumber]),
            'expired_time' => time() + (24 * 3600), // 24 Hours
            'signature' => $signature,
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
            ])->post(rtrim($this->apiUrl, '/') . '/transaction/create', $payload);

            if ($response->successful()) {
                $data = $response->json()['data'] ?? [];
                return [
                    'success' => true,
                    'reference' => $data['reference'] ?? null,
                    'payment_url' => $data['checkout_url'] ?? null,
                    'amount' => $data['amount'] ?? $amount,
                    'status' => strtolower($data['status'] ?? 'pending'),
                ];
            }

            Log::error('Tripay Create Transaction Failed API Response: ' . $response->body());
            return [
                'success' => false,
                'message' => $response->json()['message'] ?? 'Gagal membuat transaksi di Tripay.',
            ];

        } catch (\Exception $e) {
            Log::error('Tripay Create Transaction Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem saat menghubungi payment gateway.',
            ];
        }
    }

    /**
     * Verify the webhook signature and decode the payload.
     */
    public function verifyWebhook(array $headers, string $jsonPayload): ?array
    {
        $signature = $headers['x-callback-signature'][0] ?? $headers['X-Callback-Signature'] ?? null;
        
        if (is_array($signature)) {
            $signature = $signature[0] ?? null;
        }

        if (empty($signature)) {
            Log::warning('Tripay Callback Missing Signature Header');
            return null;
        }

        // Verify HMAC-SHA256 signature
        $expectedSignature = hash_hmac('sha256', $jsonPayload, $this->privateKey);

        if (!hash_equals($expectedSignature, $signature)) {
            Log::warning('Tripay Callback Signature Mismatch.', [
                'expected' => $expectedSignature,
                'received' => $signature,
            ]);
            return null;
        }

        return json_decode($jsonPayload, true);
    }
}
