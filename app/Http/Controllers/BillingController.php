<?php

namespace App\Http\Controllers;

use App\Models\AiTransaction;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BillingController extends Controller
{
    /**
     * Show the customer billing dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Eager load active subscription and package details
        $subscription = $user->subscription()->with('package')->first();

        // Get the latest transaction of the user
        $latestTransaction = Transaction::where('user_id', $user->id)
            ->with('package')
            ->orderBy('created_at', 'desc')
            ->first();

        if ($request->expectsJson() || $request->ajax()) {
            $daysLeft = 0;
            $percent = 0;
            $isActive = false;
            
            if ($subscription) {
                $daysLeft = (int) ceil(now()->diffInHours($subscription->expired_at, false) / 24);
                $totalDays = $subscription->started_at->diffInDays($subscription->expired_at) ?: 30;
                $percent = max(0, min(100, round(($daysLeft / $totalDays) * 100)));
                $isActive = $subscription->status === 'active' && $subscription->expired_at->isFuture();
            }

            // Get transactions list for history updates (latest 10)
            $transactionsList = Transaction::where('user_id', $user->id)
                ->with('package')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function($tx) {
                    return [
                        'invoice_number' => $tx->invoice_number,
                        'package_name' => $tx->package->name,
                        'amount_formatted' => 'Rp ' . number_format($tx->amount, 0, ',', '.'),
                        'payment_method' => strtoupper($tx->payment_method),
                        'created_at' => $tx->created_at->format('d M Y H:i'),
                        'status' => $tx->status,
                        'payment_url' => $tx->payment_url,
                        'success_url' => route('payment.success', ['invoice' => $tx->invoice_number]),
                    ];
                });

            return response()->json([
                'has_subscription' => (bool)$subscription,
                'package_name' => $subscription ? $subscription->package->name : null,
                'package_slug' => $subscription ? $subscription->package->slug : null,
                'started_at' => $subscription ? $subscription->started_at->format('d M Y') : null,
                'expired_at' => $subscription ? $subscription->expired_at->format('d M Y') : null,
                'started_at_raw' => $subscription ? $subscription->started_at->toIso8601String() : null,
                'expired_at_raw' => $subscription ? $subscription->expired_at->toIso8601String() : null,
                'days_left' => $daysLeft,
                'percent' => $percent,
                'is_active' => $isActive,
                'latest_transaction' => $latestTransaction ? [
                    'invoice_number' => $latestTransaction->invoice_number,
                    'amount_formatted' => 'Rp ' . number_format($latestTransaction->amount, 0, ',', '.'),
                    'payment_method' => strtoupper($latestTransaction->payment_method),
                    'status' => $latestTransaction->status,
                    'payment_url' => $latestTransaction->payment_url,
                ] : null,
                'transactions' => $transactionsList,
            ]);
        }

        // Get transaction history with pagination
        $transactions = Transaction::where('user_id', $user->id)
            ->with('package')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $aiTransactions = AiTransaction::where('user_id', $user->id)
            ->with('aiPlan')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('dashboard.billing', compact('user', 'subscription', 'latestTransaction', 'transactions', 'aiTransactions'));
    }
}
