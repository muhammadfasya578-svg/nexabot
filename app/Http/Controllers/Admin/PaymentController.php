<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaymentRequest;
use App\Models\Payment;
use App\Models\Invoice;
use App\Models\Client;
use App\Models\ActivityLog;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with('invoice.client');

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                  ->orWhereHas('invoice', function($qi) use ($search) {
                      $qi->where('invoice_number', 'like', "%{$search}%")
                         ->orWhereHas('client', function($qc) use ($search) {
                             $qc->where('company_name', 'like', "%{$search}%")
                                ->orWhere('owner_name', 'like', "%{$search}%");
                         });
                  });
            });
        }

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('method')) {
            $query->where('payment_method', $request->query('method'));
        }

        $payments = $query->latest()->paginate(10)->withQueryString();

        return view('admin.payments.index', compact('payments'));
    }

    public function store(StorePaymentRequest $request)
    {
        $data = $request->validated();
        
        $payment = Payment::create($data);

        // Update corresponding invoice to Paid if payment is successful
        if ($payment->status === Payment::STATUS_SUCCESS) {
            $invoice = Invoice::findOrFail($payment->invoice_id);
            $invoice->update([
                'status' => Invoice::STATUS_PAID,
                'paid_at' => $payment->paid_at ?? now(),
            ]);

            // Extend subscription from expired_at if still active
            if ($invoice->subscription) {
                $sub = $invoice->subscription;
                $plan = $sub->plan;
                $days = ($plan && $plan->billing_cycle === 'yearly') ? 365 : 30;
                $baseDate = $sub->expired_at ?? $sub->end_date ?? now();
                if ($baseDate->isPast()) {
                    $baseDate = now();
                }
                $newEnd = $baseDate->copy()->addDays($days);
                
                $sub->update([
                    'status' => 'active',
                    'end_date' => $newEnd,
                    'expired_at' => $newEnd,
                ]);
            }
        }

        AuditLogger::logSystem('Catat Payment #' . $payment->id, 'admin_payment', [
            'payment_id' => $payment->id,
            'invoice_id' => $payment->invoice_id,
            'amount' => $payment->amount,
            'status' => $payment->status,
        ], Auth::guard('admin')->id());

        return redirect()->back()->with('success', 'Pembayaran berhasil dicatat!');
    }

    public function export(Request $request)
    {
        $format = $request->query('format', 'csv');
        $payments = Payment::with('invoice.client')->get();

        if ($format === 'pdf') {
            return view('admin.payments.pdf-preview', compact('payments'));
        }

        $filename = 'payments-export-' . date('Ymd-His') . '.' . ($format === 'excel' ? 'csv' : 'csv');

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($payments) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
            
            fputcsv($file, [
                'ID',
                'Invoice Number',
                'Client Name',
                'Payment Method',
                'Transaction ID',
                'Amount',
                'Status',
                'Paid At'
            ]);

            foreach ($payments as $pay) {
                fputcsv($file, [
                    $pay->id,
                    $pay->invoice->invoice_number ?? '-',
                    $pay->invoice->client->company_name ?? '-',
                    $pay->payment_method,
                    $pay->transaction_id ?? '-',
                    $pay->amount,
                    $pay->status,
                    $pay->paid_at ? $pay->paid_at->format('Y-m-d H:i:s') : '-'
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }
}
