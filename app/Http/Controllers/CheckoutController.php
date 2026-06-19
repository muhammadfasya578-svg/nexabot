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
        if ($package->status !== 'active') {
            return redirect()->route('home')->with('error', 'Paket tidak tersedia.');
        }

        $channels = $this->paymentService->getPaymentChannels();

        return view('checkout.index', compact('package', 'user', 'channels'));
    }

    /**
     * Process the checkout request.
     */
    public function processCheckout(Request $request, Package $package)
    {
        $user = Auth::user();

        // Block checkout if package is inactive
        if ($package->status !== 'active') {
            return redirect()->route('home')->with('error', 'Paket tidak tersedia.');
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
        $invoice = $request->query('invoice');
        $transaction = Transaction::where('invoice_number', $invoice)
            ->with(['package', 'user'])
            ->first();

        if (!$transaction) {
            return redirect()->route('dashboard')->with('success', 'Pembayaran berhasil dikonfirmasi!');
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

        $isMidtrans = $this->paymentService instanceof \App\Services\MidtransPaymentService;

        if ($isMidtrans) {
            // 1. Setup mock payload matching Midtrans standard callback structure
            $payload = [
                'order_id' => $transaction->invoice_number,
                'status_code' => '200',
                'gross_amount' => (string)round($transaction->amount) . '.00',
                'transaction_status' => 'settlement',
                'transaction_id' => 'MID-SIM-' . strtoupper(bin2hex(random_bytes(6))),
            ];

            // 2. Generate SHA512 signature key: SHA512(order_id + status_code + gross_amount + ServerKey)
            $serverKey = env('MIDTRANS_SERVER_KEY', 'default_server_key');
            $signature = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . $serverKey);
            $payload['signature_key'] = $signature;

            $jsonPayload = json_encode($payload);

            // 3. Programmatically instantiate a signed Laravel request internally
            $webhookController = app(\App\Http\Controllers\WebhookController::class);
            $fakeRequest = Request::create(
                route('api.midtrans.callback'),
                'POST',
                [],
                [],
                [],
                [
                    'CONTENT_TYPE' => 'application/json',
                ],
                $jsonPayload
            );
        } else {
            // 1. Setup mock payload matching Tripay's standard callback structure
            $payload = [
                'merchant_ref' => $transaction->invoice_number,
                'reference' => 'SIM-REF-' . strtoupper(bin2hex(random_bytes(6))),
                'status' => 'PAID',
                'amount' => $transaction->amount,
            ];

            $jsonPayload = json_encode($payload);
            
            // 2. Compute a valid HMAC-SHA256 signature using our private key
            $privateKey = env('TRIPAY_PRIVATE_KEY', 'default_private_key');
            $signature = hash_hmac('sha256', $jsonPayload, $privateKey);

            // 3. Programmatically instantiate a signed Laravel request internally
            $webhookController = app(\App\Http\Controllers\WebhookController::class);
            $fakeRequest = Request::create(
                route('api.tripay.callback'),
                'POST',
                [],
                [],
                [],
                [
                    'HTTP_X_CALLBACK_SIGNATURE' => $signature,
                    'CONTENT_TYPE' => 'application/json',
                ],
                $jsonPayload
            );
        }

        $webhookController->handleCallback($fakeRequest);

        return redirect()->route('payment.success', ['invoice' => $invoice])
            ->with('success', 'Simulasi Pembayaran Berhasil! Paket Anda telah aktif secara otomatis.');
    }
}
