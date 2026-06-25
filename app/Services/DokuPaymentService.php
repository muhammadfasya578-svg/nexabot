<?php

namespace App\Services;

use App\Models\User;
use App\Models\Package;
use App\Services\Contracts\PaymentServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DokuPaymentService implements PaymentServiceInterface
{
    protected string $clientId;
    protected string $secretKey;
    protected string $returnUrl;
    protected string $apiUrl = 'https://api.doku.com';

    public function __construct()
    {
        $this->clientId  = trim(config('services.doku.client_id', ''));
        $this->secretKey = trim(config('services.doku.secret_key', ''));
        $this->returnUrl = config('services.doku.return_url', url('/payment/success'));
    }

    /**
     * Get available payment channels shown on the checkout page.
     */
    public function getPaymentChannels(): array
    {
        return [
            [
                'code'  => 'doku_qris',
                'name'  => 'QRIS (DOKU)',
                'group' => 'DOKU Payment Gateway',
                'fee'   => 0,
            ],
            [
                'code'  => 'doku_va',
                'name'  => 'Virtual Account (BCA, Mandiri, BRI, BNI)',
                'group' => 'DOKU Payment Gateway',
                'fee'   => 2000,
            ],
            [
                'code'  => 'doku_ewallet',
                'name'  => 'E-Wallet (OVO, ShopeePay)',
                'group' => 'DOKU Payment Gateway',
                'fee'   => 1500,
            ],
            [
                'code'  => 'doku_card',
                'name'  => 'Credit / Debit Card',
                'group' => 'DOKU Payment Gateway',
                'fee'   => 3000,
            ],
        ];
    }

    /**
     * Create a DOKU Checkout transaction and return the hosted payment URL.
     */
    public function createTransaction(User $user, Package $package, string $paymentMethod, string $invoiceNumber): array
    {
        $amount = (int) round($package->price);

        // Manual transfer — redirect to local pending instructions page
        if (str_starts_with($paymentMethod, 'manual_')) {
            return [
                'success'     => true,
                'reference'   => 'MANUAL-' . strtoupper(Str::random(10)),
                'payment_url' => route('payment.pending', ['invoice' => $invoiceNumber]),
                'amount'      => $amount,
                'status'      => 'pending',
            ];
        }

        // Build request payload — no payment_method_types filter,
        // DOKU will show all channels active on the merchant's account.
        $returnUrl   = rtrim($this->returnUrl, '?') . '?invoice=' . $invoiceNumber;
        $callbackUrl = config('services.doku.callback_url', url('/api/doku/callback'));

        $payload = [
            'order' => [
                'invoice_number'      => $invoiceNumber,
                'amount'              => $amount,
                'currency'            => 'IDR',
                'callback_url'        => $returnUrl,
                'callback_url_cancel' => route('payment.failed', ['invoice' => $invoiceNumber]),
            ],
            'payment' => [
                'payment_due_date' => 60,
            ],
            'customer' => [
                'name'  => $user->name,
                'email' => $user->email,
            ],
            'notification_urls' => [
                [
                    'url'                    => $callbackUrl,
                    'method'                 => 'POST',
                    'include_payment_params' => false,
                ],
            ],
        ];

        // Sign the request
        [$requestId, $timestamp, $signature] = $this->sign('/checkout/v1/payment', $payload);

        try {
            $response = Http::withHeaders([
                'Client-Id'         => $this->clientId,
                'Request-Id'        => $requestId,
                'Request-Timestamp' => $timestamp,
                'Signature'         => 'HMACSHA256=' . $signature,
                'Content-Type'      => 'application/json',
                'Accept'            => 'application/json',
            ])->post($this->apiUrl . '/checkout/v1/payment', $payload);

            $data = $response->json();

            // DOKU wraps the actual result under 'response' key
            $paymentUrl = $data['response']['payment']['url'] ?? $data['payment']['url'] ?? null;
            $token      = $data['response']['payment']['token_id']
                ?? $data['response']['payment']['token']
                ?? $data['payment']['token']
                ?? null;

            if ($paymentUrl) {
                Log::info('DOKU Transaction Created', [
                    'invoice'     => $invoiceNumber,
                    'payment_url' => $paymentUrl,
                    'method'      => $paymentMethod,
                ]);

                return [
                    'success'     => true,
                    'reference'   => $token ?? $requestId,
                    'payment_url' => $paymentUrl,
                    'amount'      => $amount,
                    'status'      => 'pending',
                ];
            }

            // Extract the most informative error message from DOKU response
            $errMsg = $data['error']['message']
                ?? (isset($data['message']) ? implode(', ', (array) $data['message']) : null)
                ?? 'Gagal membuat transaksi di DOKU.';

            Log::error('DOKU Transaction Failed', [
                'invoice'  => $invoiceNumber,
                'method'   => $paymentMethod,
                'response' => $data,
            ]);

            return ['success' => false, 'message' => $errMsg];

        } catch (\Exception $e) {
            Log::error('DOKU Exception', ['message' => $e->getMessage()]);

            return ['success' => false, 'message' => 'Koneksi ke DOKU gagal. Silakan coba lagi.'];
        }
    }

    /**
     * Verify an incoming DOKU webhook signature and decode the payload.
     */
    public function verifyWebhook(array $headers, string $jsonPayload): ?array
    {
        $clientId       = $this->header($headers, 'Client-Id');
        $requestId      = $this->header($headers, 'Request-Id');
        $timestamp      = $this->header($headers, 'Request-Timestamp');
        $sigHeader      = $this->header($headers, 'Signature');
        $requestTarget  = $this->header($headers, 'Request-Target') ?? '/api/doku/callback';

        if (!$clientId || !$requestId || !$timestamp || !$sigHeader) {
            Log::warning('DOKU Webhook: Missing security headers');
            return null;
        }

        if (!str_starts_with($sigHeader, 'HMACSHA256=')) {
            Log::warning('DOKU Webhook: Invalid signature prefix');
            return null;
        }

        $received = substr($sigHeader, 11);
        $digest   = base64_encode(hash('sha256', $jsonPayload, true));

        $stringToSign = "Client-Id:{$clientId}\n"
            . "Request-Id:{$requestId}\n"
            . "Request-Timestamp:{$timestamp}\n"
            . "Request-Target:{$requestTarget}\n"
            . "Digest:{$digest}";

        $expected = base64_encode(hash_hmac('sha256', $stringToSign, $this->secretKey, true));

        if (!hash_equals($expected, $received)) {
            Log::warning('DOKU Webhook: Signature mismatch');
            return null;
        }

        $payload = json_decode($jsonPayload, true);

        if (!$payload) {
            Log::warning('DOKU Webhook: Invalid JSON payload');
            return null;
        }

        $invoiceNumber = $payload['order']['invoice_number'] ?? null;
        $rawStatus     = strtoupper($payload['transaction']['status'] ?? $payload['payment']['status'] ?? '');
        $reference     = $payload['transaction']['id'] ?? $requestId;

        $status = match (true) {
            in_array($rawStatus, ['SUCCESS', 'PAID', 'SETTLEMENT']) => 'PAID',
            in_array($rawStatus, ['FAILED', 'DENY', 'CANCEL'])      => 'FAILED',
            $rawStatus === 'EXPIRED'                                 => 'EXPIRED',
            default                                                  => 'pending',
        };

        return [
            'merchant_ref' => $invoiceNumber,
            'reference'    => $reference,
            'status'       => $status,
        ];
    }

    /**
     * Build HMAC-SHA256 signature for a DOKU API request.
     * Returns [$requestId, $timestamp, $signature].
     */
    private function sign(string $requestTarget, array $payload): array
    {
        $requestId    = (string) Str::uuid();
        $timestamp    = gmdate('Y-m-d\TH:i:s\Z');
        $jsonPayload  = json_encode($payload);
        $digest       = base64_encode(hash('sha256', $jsonPayload, true));

        $stringToSign = "Client-Id:{$this->clientId}\n"
            . "Request-Id:{$requestId}\n"
            . "Request-Timestamp:{$timestamp}\n"
            . "Request-Target:{$requestTarget}\n"
            . "Digest:{$digest}";

        $signature = base64_encode(hash_hmac('sha256', $stringToSign, $this->secretKey, true));

        return [$requestId, $timestamp, $signature];
    }

    /**
     * Case-insensitive header value lookup.
     */
    private function header(array $headers, string $name): ?string
    {
        $key = strtolower($name);
        foreach ($headers as $k => $v) {
            if (strtolower($k) === $key) {
                return is_array($v) ? ($v[0] ?? null) : $v;
            }
        }
        return null;
    }
}
