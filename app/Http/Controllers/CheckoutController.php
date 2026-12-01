<?php

namespace App\Http\Controllers;

use App\Models\AiTransaction;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Services\Contracts\PaymentServiceInterface;
use App\Services\EntitlementService;
use App\Services\InvoiceGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    protected PaymentServiceInterface $paymentService;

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
        $entitlements = app(EntitlementService::class);

        if ($package->status !== 'active' || !$package->is_active) {
            return redirect()->route('home')->with('error', 'Paket tidak tersedia.');
        }

        if ($package->is_enterprise || ((int) $package->price === 0 && $package->slug !== 'basic')) {
            $salesUrl = $entitlements->salesWaUrl("Halo NexaBot AI, saya tertarik dengan paket {$package->name}");
            if ($salesUrl) {
                return redirect()->away($salesUrl);
            }

            return redirect()->route('dashboard.subscription')
                ->with('info', 'Untuk paket Enterprise, silakan hubungi tim sales kami.');
        }

        $channels = $this->paymentService->getPaymentChannels();
        $formattedFeatures = $entitlements->formatUiFeatures($package);
        $activeSub = $user->activeSubscription();

        if ($activeSub && $activeSub->package && $package->price < $activeSub->package->price) {
            return redirect()->route('dashboard.subscription')
                ->with('error', 'Paket yang sudah di-upgrade tidak dapat dikembalikan (downgrade) ke paket sebelumnya.');
        }

        return view('checkout.index', compact('package', 'user', 'channels', 'formattedFeatures', 'activeSub'));
    }

    /**
     * Process the checkout request.
     */
    public function processCheckout(Request $request, Package $package)
    {
        $user = Auth::user();
        $entitlements = app(EntitlementService::class);
        $activeSub = $user->activeSubscription();

        if ($activeSub && $activeSub->package && $package->price < $activeSub->package->price) {
            return redirect()->route('dashboard.subscription')
                ->with('error', 'Paket yang sudah di-upgrade tidak dapat dikembalikan (downgrade) ke paket sebelumnya.');
        }

        if ($package->status !== 'active' || !$package->is_active) {
            return redirect()->route('home')->with('error', 'Paket tidak tersedia.');
        }

        if ($package->is_enterprise || ((int) $package->price === 0 && $package->slug !== 'basic')) {
            $salesUrl = $entitlements->salesWaUrl("Halo NexaBot AI, saya tertarik dengan paket {$package->name}");
            if ($salesUrl) {
                return redirect()->away($salesUrl);
            }

            return redirect()->route('dashboard.subscription')
                ->with('info', 'Untuk paket Enterprise, silakan hubungi tim sales kami.');
        }

        // Free package (e.g. basic) activates immediately
        if ((int) $package->price === 0) {
            $invoiceNumber = InvoiceGenerator::generate();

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
                $user->ai_expired_at = \Illuminate\Support\Carbon::instance($baseDate->copy()->addDays($package->duration_days ?? 30));
                $user->save();

                \App\Services\AuditLogger::log('Mengaktifkan paket free AI: ' . $package->name, 'billing', [
                    'package' => $package->name,
                    'invoice' => $transaction->invoice_number,
                ]);

                event(new \App\Events\PaymentSuccess($transaction));

                return redirect()->route('dashboard')
                    ->with('success', 'Paket Free AI berhasil diaktifkan! Selamat menikmati NexaBot AI.');
            }

            // Ensure only one active platform subscription per user
            Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->update(['status' => 'expired']);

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

            event(new \App\Events\PaymentSuccess($transaction));
            event(new \App\Events\SubscriptionActivated($subscription));

            return redirect()->route('dashboard')
                ->with('success', 'Paket Free berhasil diaktifkan! Selamat menikmati NexaBot.');
        }

        $channels = $this->paymentService->getPaymentChannels();
        $validCodes = array_values(array_filter(array_column($channels, 'code')));

        $request->validate([
            'payment_method' => ['required', 'string', Rule::in($validCodes)],
        ]);

        // Expire stale pending transactions (>24h)
        $cutoff = now()->subHours((int) config('payment.pending_expiry_hours', 24));
        Transaction::where('user_id', $user->id)
            ->where('status', 'pending')
            ->where('created_at', '<', $cutoff)
            ->update(['status' => 'expired']);

        $invoiceNumber = InvoiceGenerator::generate();

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'invoice_number' => $invoiceNumber,
            'amount' => $package->price,
            'payment_method' => $request->payment_method,
            'status' => 'pending',
        ]);

        $response = $this->paymentService->createTransaction(
            $user,
            $package,
            $request->payment_method,
            $invoiceNumber
        );

        if (!empty($response['success'])) {
            $transaction->update([
                'reference' => $response['reference'],
                'payment_url' => $response['payment_url'],
                'status' => $response['status'] ?? 'pending',
            ]);

            return redirect()->to($response['payment_url']);
        }

        $transaction->update(['status' => 'cancelled']);

        return redirect()->back()
            ->with('error', $response['message'] ?? 'Gagal memproses pembayaran. Silakan pilih rekening transfer lain.');
    }

    /**
     * Show the payment success page (owner only).
     */
    public function paymentSuccess(Request $request)
    {
        $invoice = $request->query('invoice');
        $transaction = Transaction::where('invoice_number', $invoice)
            ->where('user_id', Auth::id())
            ->with(['package', 'user'])
            ->first();

        if (!$transaction) {
            abort(404);
        }

        if (in_array($transaction->status, ['pending', 'waiting_verification', 'rejected'], true)) {
            return redirect()
                ->route('payment.pending', ['invoice' => $invoice])
                ->with('warning', 'Pembayaran belum diverifikasi. Silakan selesaikan pembayaran Anda.');
        }

        if (in_array($transaction->status, ['failed', 'expired', 'cancelled'], true)) {
            return redirect()
                ->route('payment.failed', ['invoice' => $invoice])
                ->with('error', 'Pembayaran dibatalkan atau kedaluwarsa. Silakan buat transaksi baru.');
        }

        $subscription = $transaction->user->subscription()->with('package')->first();

        return view('payment.success', compact('transaction', 'subscription'));
    }

    /**
     * Show the payment failed page (owner only).
     */
    public function paymentFailed(Request $request)
    {
        $invoice = $request->query('invoice');
        $transaction = Transaction::where('invoice_number', $invoice)
            ->where('user_id', Auth::id())
            ->first();

        if (!$transaction) {
            abort(404);
        }

        return view('payment.failed', compact('transaction'));
    }

    /**
     * Show the payment pending / transfer instruction page (owner only).
     */
    public function paymentPending(Request $request)
    {
        $invoice = $request->query('invoice');
        $transaction = Transaction::where('invoice_number', $invoice)
            ->where('user_id', Auth::id())
            ->with('package')
            ->first();

        if (!$transaction) {
            abort(404);
        }

        if ($transaction->status === 'paid') {
            return redirect()->route('payment.success', ['invoice' => $invoice]);
        }

        $accounts = config('payment.accounts', []);
        $selectedAccount = collect($accounts)->firstWhere('code', $transaction->payment_method);

        return view('payment.pending', compact('transaction', 'accounts', 'selectedAccount'));
    }

    /**
     * Upload proof of payment (owner only, pending or rejected status, non-public storage).
     */
    public function uploadProof(Request $request)
    {
        $request->validate([
            'invoice' => 'required|string',
            'proof_of_payment' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $transaction = Transaction::where('invoice_number', $request->invoice)
            ->where('user_id', Auth::id())
            ->first();

        if (!$transaction) {
            abort(404);
        }

        if (!in_array($transaction->status, ['pending', 'rejected'], true)) {
            return redirect()->back()->with('error', 'Bukti transfer hanya dapat diunggah saat transaksi berstatus pending atau ditolak.');
        }

        if ($transaction->proof_of_payment) {
            if (Storage::disk('local')->exists($transaction->proof_of_payment)) {
                Storage::disk('local')->delete($transaction->proof_of_payment);
            } elseif (file_exists(public_path($transaction->proof_of_payment))) {
                @unlink(public_path($transaction->proof_of_payment));
            }
        }

        $file = $request->file('proof_of_payment');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $fileName = Str::random(40) . '.' . $ext;
        $storedPath = Storage::disk('local')->putFileAs('payment_proofs', $file, $fileName);

        $transaction->update([
            'proof_of_payment' => $storedPath,
            'status' => 'waiting_verification',
            'reject_reason' => null,
        ]);

        return redirect()->back()->with('success', 'Bukti transfer berhasil diunggah! Menunggu verifikasi admin.');
    }

    /**
     * Serve payment proof securely only to the transaction owner or authorized admin.
     */
    public function showProof(string $type, string $invoice)
    {
        $adminUser = Auth::guard('admin')->user();
        $webUser = Auth::guard('web')->user();
        $user = $adminUser ?? $webUser;

        if (!$user) {
            abort(404);
        }

        $transaction = $type === 'ai'
            ? AiTransaction::where('invoice_number', $invoice)->first()
            : Transaction::where('invoice_number', $invoice)->first();

        if (!$transaction || empty($transaction->proof_of_payment)) {
            abort(404);
        }

        $isOwner = $webUser && (int) $transaction->user_id === (int) $webUser->id;
        $isBillingAdmin = $adminUser && $adminUser->isAdminUser() && ($adminUser->can('billing.view') || $adminUser->can('billing.edit'));

        if (!$isOwner && !$isBillingAdmin) {
            abort(404);
        }

        if (Storage::disk('local')->exists($transaction->proof_of_payment)) {
            return Storage::disk('local')->response($transaction->proof_of_payment);
        }

        $legacyPath = public_path($transaction->proof_of_payment);
        if (file_exists($legacyPath)) {
            return response()->file($legacyPath);
        }

        abort(404);
    }
}
