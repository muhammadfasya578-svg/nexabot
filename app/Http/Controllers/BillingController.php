<?php

namespace App\Http\Controllers;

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

        // Get transaction history with pagination
        $transactions = Transaction::where('user_id', $user->id)
            ->with('package')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('dashboard.billing', compact('user', 'subscription', 'latestTransaction', 'transactions'));
    }
}
