<?php

namespace App\Http\Controllers;

use App\Models\AiPlan;
use App\Models\AiTransaction;
use App\Services\AiSubscriptionService;
use App\Services\Contracts\PaymentServiceInterface;
use App\Services\EntitlementService;
use App\Services\InvoiceGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AiCheckoutController extends Controller
{
    protected PaymentServiceInterface $paymentService;
    protected AiSubscriptionService $aiService;

    public function __construct(PaymentServiceInterface $paymentService, AiSubscriptionService $aiService)
    {
        $this->paymentService = $paymentService;
        $this->aiService = $aiService;
    }

    /**
     * Show the AI checkout page.
     */
    public function showCheckout(AiPlan $aiPlan, EntitlementService $entitlements)
    {
        $user = Auth::user();

        if ($aiPlan->is_enterprise && $entitlements->plan($user)?->is_enterprise) {
            return redirect()->route('dashboard.ai-subscription.index')
                ->with('info', 'Paket Enterprise Anda sudah mencakup semua fitur AI tanpa perlu add-on terpisah.');
        }

        if (!$aiPlan->isPurchasable()) {
            return redirect()->route('dashboard.ai-subscription.index')
                ->with('error', 'Paket AI ini belum tersedia untuk dibeli.');
        }

        if ($aiPlan->is_enterprise) {
            $salesUrl = $entitlements->salesWaUrl("Halo NexaBot AI, saya tertarik dengan paket AI {$aiPlan->name}");
            if ($salesUrl) {
                return redirect()->away($salesUrl);
            }

            return redirect()->route('dashboard.ai-subscription.index')
                ->with('info', 'Untuk paket AI Enterprise, silakan hubungi tim kami untuk penawaran khusus.');
        }

        $channels = $this->paymentService->getPaymentChannels();
        $activeSub = $this->aiService->getActiveSubscription($user);

        if ($activeSub && $activeSub->aiPlan && $aiPlan->price < $activeSub->aiPlan->price) {
            return redirect()->route('dashboard.ai-subscription.index')
                ->with('error', 'Paket AI yang sudah di-upgrade tidak dapat dikembalikan (downgrade) ke paket sebelumnya.');
        }

        return view('checkout.ai', compact('aiPlan', 'user', 'channels', 'activeSub'));
    }

    /**
     * Process AI checkout.
     */
    public function processCheckout(Request $request, AiPlan $aiPlan, EntitlementService $entitlements)
    {
        $user = Auth::user();
        $activeSub = $this->aiService->getActiveSubscription($user);

        if ($activeSub && $activeSub->aiPlan && $aiPlan->price < $activeSub->aiPlan->price) {
            return redirect()->route('dashboard.ai-subscription.index')
                ->with('error', 'Paket AI yang sudah di-upgrade tidak dapat dikembalikan (downgrade) ke paket sebelumnya.');
        }

        if (!$aiPlan->isPurchasable()) {
            return redirect()->route('dashboard.ai-subscription.index')
                ->with('error', 'Paket AI ini belum tersedia untuk dibeli.');
        }

        if ($aiPlan->is_enterprise) {
            $salesUrl = $entitlements->salesWaUrl("Halo NexaBot AI, saya tertarik dengan paket AI {$aiPlan->name}");
            if ($salesUrl) {
                return redirect()->away($salesUrl);
            }

            return redirect()->route('dashboard.ai-subscription.index')
                ->with('info', 'Untuk paket AI Enterprise, silakan hubungi tim kami untuk penawaran khusus.');
        }

        if ((int) $aiPlan->price === 0) {
            $invoiceNumber = InvoiceGenerator::generate();

            $transaction = AiTransaction::create([
                'user_id' => $user->id,
                'ai_plan_id' => $aiPlan->id,
                'invoice_number' => $invoiceNumber,
                'amount' => 0,
                'payment_method' => 'free',
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            $this->aiService->activateSubscription($user, $aiPlan, $transaction);

            \App\Services\AuditLogger::log('Mengaktifkan paket AI gratis: ' . $aiPlan->name, 'ai_billing', [
                'plan' => $aiPlan->name,
                'invoice' => $transaction->invoice_number,
            ]);

            return redirect()->route('dashboard.ai-subscription.index')
                ->with('success', "Paket {$aiPlan->name} berhasil diaktifkan!");
        }

        $channels = $this->paymentService->getPaymentChannels();
        $validCodes = array_values(array_filter(array_column($channels, 'code')));

        $request->validate([
            'payment_method' => ['required', 'string', Rule::in($validCodes)],
        ]);

        // Expire stale pending AI transactions (>24h)
        $cutoff = now()->subHours((int) config('payment.pending_expiry_hours', 24));
        AiTransaction::where('user_id', $user->id)
            ->where('status', 'pending')
            ->where('created_at', '<', $cutoff)
            ->update(['status' => 'expired']);

        $invoiceNumber = InvoiceGenerator::generate();

        $transaction = AiTransaction::create([
            'user_id' => $user->id,
            'ai_plan_id' => $aiPlan->id,
            'invoice_number' => $invoiceNumber,
            'amount' => $aiPlan->price,
            'payment_method' => $request->payment_method,
            'status' => 'pending',
        ]);

        $packageProxy = new \App\Models\Package([
            'name' => $aiPlan->name,
            'slug' => $aiPlan->slug,
            'price' => $aiPlan->price,
            'description' => $aiPlan->description,
        ]);
        $packageProxy->id = $aiPlan->id;

        $response = $this->paymentService->createTransaction(
            $user,
            $packageProxy,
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
     * Handle AI payment success (owner only).
     */
    public function paymentSuccess(Request $request)
    {
        $invoice = $request->query('invoice');
        $transaction = AiTransaction::where('invoice_number', $invoice)
            ->where('user_id', Auth::id())
            ->with(['aiPlan', 'user'])
            ->first();

        if (!$transaction) {
            abort(404);
        }

        if (in_array($transaction->status, ['pending', 'waiting_verification', 'rejected'], true)) {
            return redirect()->route('ai.payment.pending', ['invoice' => $invoice])
                ->with('warning', 'Pembayaran belum diverifikasi. Silakan selesaikan pembayaran Anda.');
        }

        if (in_array($transaction->status, ['failed', 'expired', 'cancelled'], true)) {
            return redirect()->route('ai.payment.failed', ['invoice' => $invoice])
                ->with('error', 'Pembayaran dibatalkan atau kedaluwarsa. Silakan buat transaksi baru.');
        }

        $activeSub = $transaction->user->activeAiSubscription();

        return view('payment.ai-success', compact('transaction', 'activeSub'));
    }

    /**
     * Handle AI payment failure (owner only).
     */
    public function paymentFailed(Request $request)
    {
        $invoice = $request->query('invoice');
        $transaction = AiTransaction::where('invoice_number', $invoice)
            ->where('user_id', Auth::id())
            ->first();

        if (!$transaction) {
            abort(404);
        }

        return view('payment.ai-failed', compact('transaction'));
    }

    /**
     * Handle AI payment pending (owner only).
     */
    public function paymentPending(Request $request)
    {
        $invoice = $request->query('invoice');
        $transaction = AiTransaction::where('invoice_number', $invoice)
            ->where('user_id', Auth::id())
            ->with('aiPlan')
            ->first();

        if (!$transaction) {
            abort(404);
        }

        if ($transaction->status === 'paid') {
            return redirect()->route('ai.payment.success', ['invoice' => $invoice]);
        }

        $accounts = config('payment.accounts', []);
        $selectedAccount = collect($accounts)->firstWhere('code', $transaction->payment_method);

        return view('payment.ai-pending', compact('transaction', 'accounts', 'selectedAccount'));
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

        $transaction = AiTransaction::where('invoice_number', $request->invoice)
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
}
