<?php

namespace App\Http\Controllers;

use App\Models\AiPlan;
use App\Models\AiTransaction;
use App\Services\AiSubscriptionService;
use App\Services\Contracts\PaymentServiceInterface;
use App\Services\InvoiceGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
    public function showCheckout(AiPlan $aiPlan)
    {
        $user = Auth::user();

        if ($aiPlan->is_enterprise && app(\App\Services\EntitlementService::class)->plan($user)?->is_enterprise) {
            return redirect()->route('dashboard.ai-subscription.index')
                ->with('info', 'Paket Enterprise Anda sudah mencakup semua fitur AI tanpa perlu add-on terpisah.');
        }

        // Block checkout for coming soon or inactive plans
        if (!$aiPlan->isPurchasable()) {
            return redirect()->route('dashboard.ai-subscription.index')
                ->with('error', 'Paket AI ini belum tersedia untuk dibeli.');
        }

        $channels = $this->paymentService->getPaymentChannels();
        $activeSub = $this->aiService->getActiveSubscription($user);

        return view('checkout.ai', compact('aiPlan', 'user', 'channels', 'activeSub'));
    }

    /**
     * Process AI checkout.
     */
    public function processCheckout(Request $request, AiPlan $aiPlan)
    {
        $user = Auth::user();

        // Block checkout for coming soon or inactive plans
        if (!$aiPlan->isPurchasable()) {
            return redirect()->route('dashboard.ai-subscription.index')
                ->with('error', 'Paket AI ini belum tersedia untuk dibeli.');
        }

        // Enterprise plan: redirect to contact/custom flow
        if ($aiPlan->is_enterprise) {
            return redirect()->route('dashboard.ai-subscription.index')
                ->with('info', 'Untuk paket AI Enterprise, silakan hubungi tim kami untuk penawaran khusus.');
        }

        // If plan is free (price == 0), activate directly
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

        $request->validate([
            'payment_method' => 'required|string',
        ]);

        $invoiceNumber = InvoiceGenerator::generate();

        // Create AI transaction (pending)
        $transaction = AiTransaction::create([
            'user_id' => $user->id,
            'ai_plan_id' => $aiPlan->id,
            'invoice_number' => $invoiceNumber,
            'amount' => $aiPlan->price,
            'payment_method' => $request->payment_method,
            'status' => 'pending',
        ]);

        // We need to create a temporary Package object for the payment service
        // This maintains compatibility with the existing payment flow and satisfies the type hint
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

        if (isset($response['success']) && $response['success']) {
            $transaction->update([
                'reference' => $response['reference'],
                'payment_url' => $response['payment_url'],
                'status' => $response['status'] ?? 'pending',
            ]);

            return redirect()->away($response['payment_url']);
        }

        $transaction->update(['status' => 'failed']);

        return redirect()->back()
            ->with('error', $response['message'] ?? 'Gagal memproses pembayaran. Silakan coba metode pembayaran lain.');
    }

    /**
     * Handle AI payment success (return URL from payment gateway).
     */
    public function paymentSuccess(Request $request)
    {
        $invoice = $request->query('invoice');
        $transaction = AiTransaction::where('invoice_number', $invoice)
            ->with(['aiPlan', 'user'])
            ->first();

        if (!$transaction) {
            return redirect()->route('dashboard.ai-subscription.index')
                ->with('info', 'Tidak ada transaksi ditemukan.');
        }

        if ($transaction->status === 'pending') {
            return redirect()->route('ai.payment.pending', ['invoice' => $invoice])
                ->with('warning', 'Pembayaran belum selesai. Silakan selesaikan pembayaran Anda.');
        }

        if (in_array($transaction->status, ['failed', 'expired'])) {
            return redirect()->route('ai.payment.failed', ['invoice' => $invoice])
                ->with('error', 'Pembayaran gagal atau kadaluarsa. Silakan coba lagi.');
        }

        $activeSub = $transaction->user->activeAiSubscription();

        return view('payment.ai-success', compact('transaction', 'activeSub'));
    }

    /**
     * Handle AI payment failure.
     */
    public function paymentFailed(Request $request)
    {
        $invoice = $request->query('invoice');
        $transaction = AiTransaction::where('invoice_number', $invoice)->first();

        return view('payment.ai-failed', compact('transaction'));
    }

    /**
     * Handle AI payment pending.
     */
    public function paymentPending(Request $request)
    {
        $invoice = $request->query('invoice');
        $transaction = AiTransaction::where('invoice_number', $invoice)->with('aiPlan')->first();

        if (!$transaction) {
            return redirect()->route('dashboard.ai-subscription.index');
        }

        return view('payment.ai-pending', compact('transaction'));
    }

    /**
     * Upload proof of payment.
     */
    public function uploadProof(Request $request)
    {
        $request->validate([
            'invoice' => 'required|string|exists:ai_transactions,invoice_number',
            'proof_of_payment' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $transaction = AiTransaction::where('invoice_number', $request->invoice)->firstOrFail();

        if ($request->hasFile('proof_of_payment')) {
            // Delete old proof if exists
            if ($transaction->proof_of_payment) {
                @unlink(public_path($transaction->proof_of_payment));
            }

            $file = $request->file('proof_of_payment');
            $fileName = 'proof_ai_' . $transaction->invoice_number . '_' . time() . '.' . $file->getClientOriginalExtension();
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
