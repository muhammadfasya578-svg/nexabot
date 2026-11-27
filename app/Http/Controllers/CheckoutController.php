<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Transaction;
use App\Services\Contracts\PaymentServiceInterface;
use App\Services\InvoiceGenerator;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckoutController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentServiceInterface $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Show the checkout page.
     */
    public function showCheckout(Package $package)
    {
        $user = Auth::user();
        
        // Block checkout if package is inactive
        if ($package->status !== 'active' || !$package->is_active) {
            return redirect()->route('home')->with('error', 'Paket tidak tersedia.');
        }

        // Enterprise or non-basic zero-price packages must go through WhatsApp CTA
        if ($package->is_enterprise || ((int) $package->price === 0 && $package->slug !== 'basic')) {
            return redirect()->away('https://wa.me/628132024295?text=' . urlencode("Halo NexaBot AI, saya tertarik dengan paket {$package->name}"));
        }

        $channels = $this->paymentService->getPaymentChannels();
        $formattedFeatures = app(\App\Services\EntitlementService::class)->formatUiFeatures($package);

        return view('checkout.index', compact('package', 'user', 'channels', 'formattedFeatures'));
    }

    /**
     * Process the checkout request.
     */
    public function processCheckout(Request $request, Package $package)
    {
        $user = Auth::user();

        // Block checkout if package is inactive
        if ($package->status !== 'active' || !$package->is_active) {
            return redirect()->route('home')->with('error', 'Paket tidak tersedia.');
        }

        // Enterprise or non-basic zero-price packages must NOT auto-activate
        if ($package->is_enterprise || ((int) $package->price === 0 && $package->slug !== 'basic')) {
            return redirect()->away('https://wa.me/628132024295?text=' . urlencode("Halo NexaBot AI, saya tertarik dengan paket {$package->name}"));
        }

        // If package is free (price == 0), bypass payment flow and activate subscription directly
        if ((int)$package->price === 0) {
            // Generate Unique Invoice Number
            $invoiceNumber = InvoiceGenerator::generate();

            // Create completed transaction record
            $transaction = Transaction::create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'invoice_number' => $invoiceNumber,
                'amount' => 0,
                'payment_method' => 'free',
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            if ($package->slug === 'ai-subscription') {
                $baseDate = ($user->ai_expired_at && $user->ai_expired_at->isFuture()) ? $user->ai_expired_at : now();
                $user->ai_expired_at = \Illuminate\Support\Carbon::instance($baseDate->addDays($package->duration_days));
                $user->save();

                \App\Services\AuditLogger::log('Mengaktifkan paket free AI: ' . $package->name, 'billing', [
                    'package' => $package->name,
                    'invoice' => $transaction->invoice_number,
                ]);

                event(new \App\Events\PaymentSuccess($transaction));

                return redirect()->route('dashboard')
                    ->with('success', 'Paket Free AI berhasil diaktifkan! Selamat menikmati NexaBot AI.');
            }

            // Expire existing subscription if any
            if ($user->subscription) {
                $user->subscription->delete();
            }

            // Create active subscription for package duration (fallback to 30 days)
            $duration = $package->duration_days ?? 30;
            $subscription = Subscription::create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'started_at' => now(),
                'expired_at' => now()->addDays($duration),
                'status' => 'active',
            ]);

            \App\Services\AuditLogger::log('Mengaktifkan paket free: ' . $package->name, 'billing', [
                'package' => $package->name,
                'invoice' => $transaction->invoice_number,
            ]);

            // Fire events (for both success email/web notification, and subscription activation)
            event(new \App\Events\PaymentSuccess($transaction));
            event(new \App\Events\SubscriptionActivated($subscription));

            return redirect()->route('dashboard')
                ->with('success', 'Paket Free berhasil diaktifkan! Selamat menikmati NexaBot.');
        }

        $request->validate([
            'payment_method' => 'required|string',
        ]);

        // Generate Unique Invoice Number
        $invoiceNumber = InvoiceGenerator::generate();

        // Create a new local Transaction record (pending)
        $transaction = Transaction::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'invoice_number' => $invoiceNumber,
            'amount' => $package->price,
            'payment_method' => $request->payment_method,
            'status' => 'pending',
        ]);

        // Initiate transaction on Payment Gateway (Tripay)
        $response = $this->paymentService->createTransaction(
            $user,
            $package,
            $request->payment_method,
            $invoiceNumber
        );

        if (isset($response['success']) && $response['success']) {
            // Update local transaction with Tripay reference and payment portal URL
            $transaction->update([
                'reference' => $response['reference'],
                'payment_url' => $response['payment_url'],
                'status' => $response['status'] ?? 'pending',
            ]);

            // Redirect user to Tripay's hosted payment portal
            return redirect()->away($response['payment_url']);
        }

        // On failure, update status to failed and redirect back with error
        $transaction->update(['status' => 'failed']);

        return redirect()->back()
            ->with('error', $response['message'] ?? 'Gagal memproses pembayaran. Silakan coba metode pembayaran lain.');
    }

    /**
     * Show the payment success page.
     */
    public function paymentSuccess(Request $request)
    {
        $invoice     = $request->query('invoice');
        $transaction = Transaction::where('invoice_number', $invoice)
            ->with(['package', 'user'])
            ->first();

        // No transaction found at all — send to dashboard
        if (!$transaction) {
            return redirect()->route('dashboard')->with('info', 'Tidak ada transaksi ditemukan.');
        }

        // Transaction still pending (user pressed back from DOKU before paying)
        if ($transaction->status === 'pending') {
            return redirect()
                ->route('payment.pending', ['invoice' => $invoice])
                ->with('warning', 'Pembayaran belum selesai. Silakan selesaikan pembayaran Anda.');
        }

        // Transaction failed or expired
        if (in_array($transaction->status, ['failed', 'expired'])) {
            return redirect()
                ->route('payment.failed', ['invoice' => $invoice])
                ->with('error', 'Pembayaran gagal atau kadaluarsa. Silakan coba lagi.');
        }

        $subscription = $transaction->user->subscription()->with('package')->first();

        return view('payment.success', compact('transaction', 'subscription'));
    }

    /**
     * Show the payment failed page.
     */
    public function paymentFailed(Request $request)
    {
        $invoice = $request->query('invoice');
        $transaction = Transaction::where('invoice_number', $invoice)->first();

        return view('payment.failed', compact('transaction'));
    }

    /**
     * Show the payment pending page.
     */
    public function paymentPending(Request $request)
    {
        $invoice = $request->query('invoice');
        $transaction = Transaction::where('invoice_number', $invoice)->with('package')->first();

        if (!$transaction) {
            return redirect()->route('dashboard.subscription');
        }

        return view('payment.pending', compact('transaction'));
    }

    /**
     * Simulate payment confirmation for sandbox/staging purposes.
     */
    public function simulateConfirm(Request $request, $invoice)
    {
        $transaction = Transaction::where('invoice_number', $invoice)->firstOrFail();
        
        if ($transaction->status !== 'pending') {
            return redirect()->route('payment.success', ['invoice' => $invoice]);
        }

        // Check if manual payment
        if (str_starts_with($transaction->payment_method, 'manual_')) {
            // For manual payment simulation, directly update status to paid and activate subscription
            \Illuminate\Support\Facades\DB::transaction(function () use ($transaction) {
                $transaction->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);

                $user = $transaction->user;
                $package = $transaction->package;

                if ($package->slug === 'ai-subscription') {
                    $baseDate = ($user->ai_expired_at && $user->ai_expired_at->isFuture()) ? $user->ai_expired_at : now();
                    $user->ai_expired_at = \Illuminate\Support\Carbon::instance($baseDate->addDays($package->duration_days));
                    $user->save();

                    $workspaceId = \App\Models\Workspace::where('owner_id', $user->id)->value('id');
                    if ($workspaceId) {
                        \App\Services\AuditLogger::log(
                            'Pembayaran manual disimulasikan sukses & AI Add-on Aktif: ' . $package->name,
                            'billing',
                            [
                                'package' => $package->name,
                                'invoice' => $transaction->invoice_number,
                                'amount' => $transaction->amount,
                            ],
                            $user->id,
                            $workspaceId
                        );
                    }

                    event(new \App\Events\PaymentSuccess($transaction));
                    return;
                }

                $existingSub = $user->subscription;

                if ($existingSub && $existingSub->status === 'active' && $existingSub->expired_at && $existingSub->expired_at->isFuture()) {
                    $expiredAt = $existingSub->expired_at->addDays($package->duration_days);
                    $existingSub->update([
                        'package_id' => $package->id,
                        'expired_at' => $expiredAt,
                    ]);
                    $subscription = $existingSub;
                } else {
                    $expiredAt = now()->addDays($package->duration_days);
                    if ($existingSub) {
                        $existingSub->update([
                            'package_id' => $package->id,
                            'started_at' => now(),
                            'expired_at' => $expiredAt,
                            'status' => 'active',
                        ]);
                        $subscription = $existingSub;
                    } else {
                        $subscription = $user->subscription()->create([
                            'package_id' => $package->id,
                            'started_at' => now(),
                            'expired_at' => $expiredAt,
                            'status' => 'active',
                        ]);
                    }
                }

                $workspaceId = \App\Models\Workspace::where('owner_id', $user->id)->value('id');
                if ($workspaceId) {
                    \App\Services\AuditLogger::log(
                        'Pembayaran manual disimulasikan sukses & Subscription Aktif: ' . $package->name,
                        'billing',
                        [
                            'package' => $package->name,
                            'invoice' => $transaction->invoice_number,
                            'amount' => $transaction->amount,
                        ],
                        $user->id,
                        $workspaceId
                    );
                }

                event(new \App\Events\PaymentSuccess($transaction));
                event(new \App\Events\SubscriptionActivated($subscription));
            });

            return redirect()->route('payment.success', ['invoice' => $invoice])
                ->with('success', 'Simulasi Pembayaran Manual Berhasil! Paket Anda telah aktif secara otomatis.');
        }

        // 1. Setup mock DOKU payload matching DOKU standard callback structure
        $clientId = trim(env('DOKU_CLIENT_ID', 'BRN-0211-1782362374099'));
        $secretKey = trim(env('DOKU_SECRET_KEY', 'SK-pi24h8W7kWkd7kSULTHA'));
        $requestId = (string)\Illuminate\Support\Str::uuid();
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');

        $payload = [
            'order' => [
                'invoice_number' => $transaction->invoice_number,
                'amount' => (int)round($transaction->amount)
            ],
            'transaction' => [
                'id' => 'DOKU-SIM-' . strtoupper(\Illuminate\Support\Str::random(10)),
                'status' => 'SUCCESS'
            ],
            'payment' => [
                'payment_channel' => 'QRIS',
                'status' => 'SUCCESS'
            ]
        ];

        $jsonPayload = json_encode($payload);
        
        // 2. Generate security headers
        $digest = base64_encode(hash('sha256', $jsonPayload, true));
        $stringToSign = "Client-Id:" . $clientId . "\n" .
                        "Request-Id:" . $requestId . "\n" .
                        "Request-Timestamp:" . $timestamp . "\n" .
                        "Request-Target:/api/doku/callback\n" .
                        "Digest:" . $digest;

        $signature = base64_encode(hash_hmac('sha256', $stringToSign, $secretKey, true));

        // 3. Programmatically instantiate a signed Laravel request internally
        $webhookController = app(\App\Http\Controllers\WebhookController::class);
        $fakeRequest = Request::create(
            route('api.doku.callback'),
            'POST',
            [],
            [],
            [],
            [
                'HTTP_CLIENT_ID' => $clientId,
                'HTTP_REQUEST_ID' => $requestId,
                'HTTP_REQUEST_TIMESTAMP' => $timestamp,
                'HTTP_SIGNATURE' => 'HMACSHA256=' . $signature,
                'HTTP_REQUEST_TARGET' => '/api/doku/callback',
                'CONTENT_TYPE' => 'application/json',
            ],
            $jsonPayload
        );

        $webhookController->handleCallback($fakeRequest);

        return redirect()->route('payment.success', ['invoice' => $invoice])
            ->with('success', 'Simulasi Pembayaran DOKU Berhasil! Paket Anda telah aktif secara otomatis.');
    }

    /**
     * Upload proof of payment.
     */
    public function uploadProof(Request $request)
    {
        $request->validate([
            'invoice' => 'required|string|exists:transactions,invoice_number',
            'proof_of_payment' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $transaction = Transaction::where('invoice_number', $request->invoice)->firstOrFail();

        if ($request->hasFile('proof_of_payment')) {
            // Delete old proof if exists
            if ($transaction->proof_of_payment) {
                @unlink(public_path($transaction->proof_of_payment));
            }

            $file = $request->file('proof_of_payment');
            $fileName = 'proof_' . $transaction->invoice_number . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/payment_proofs'), $fileName);
            
            $transaction->update([
                'proof_of_payment' => 'uploads/payment_proofs/' . $fileName,
                'status' => 'pending',
            ]);

            return redirect()->back()->with('success', 'Bukti transfer berhasil diunggah! Mohon tunggu konfirmasi admin.');
        }

        return redirect()->back()->with('error', 'Gagal mengunggah bukti transfer.');
    }
}
