<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInvoiceRequest;
use App\Models\Invoice;
use App\Models\Client;
use App\Models\Subscription;
use App\Models\Payment;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Invoice::with(['client', 'subscription.plan']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('client', function($qc) use ($search) {
                      $qc->where('company_name', 'like', "%{$search}%")
                         ->orWhere('owner_name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('client')) {
            $query->where('client_id', $request->client);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $invoices = $query->latest()->paginate(10)->withQueryString();
        $clients = Client::all();

        return view('admin.invoices.index', compact('invoices', 'clients'));
    }

    public function create()
    {
        $clients = Client::all();
        $subscriptions = Subscription::with('plan')->whereIn('status', ['Active', 'Trial'])->get();
        return view('admin.invoices.create', compact('clients', 'subscriptions'));
    }

    public function store(StoreInvoiceRequest $request)
    {
        $data = $request->validated();
        if (empty($data['invoice_number'])) {
            $data['invoice_number'] = 'INV-' . strtoupper(Str::random(4)) . '-' . date('YmdHis');
        }

        $invoice = Invoice::create($data);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'Buat Invoice',
            'model_type' => Invoice::class,
            'model_id' => $invoice->id,
            'changes' => $invoice->toArray(),
        ]);

        return redirect()->route('admin.invoices.index')
            ->with('success', 'Invoice berhasil dibuat!');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['client', 'subscription.plan', 'payments']);
        return view('admin.invoices.show', compact('invoice'));
    }

    public function edit(Invoice $invoice)
    {
        $clients = Client::all();
        $subscriptions = Subscription::with('plan')->get();
        return view('admin.invoices.edit', compact('invoice', 'clients', 'subscriptions'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'status' => 'required|string|in:Draft,Unpaid,Paid,Overdue,Cancelled',
            'due_date' => 'required|date',
        ]);

        $invoice->update($data);

        if ($data['status'] === 'Paid' && !$invoice->paid_at) {
            $invoice->update(['paid_at' => now()]);
        }

        return redirect()->route('admin.invoices.index')
            ->with('success', 'Invoice berhasil diperbarui!');
    }

    public function destroy(Invoice $invoice)
    {
        $invoice->delete();
        return redirect()->route('admin.invoices.index')
            ->with('success', 'Invoice berhasil dihapus!');
    }

    public function pay(Request $request, Invoice $invoice)
    {
        $request->validate([
            'payment_method' => 'required|string|max:255',
            'payment_gateway' => 'nullable|string|max:255',
            'transaction_id' => 'nullable|string|max:255',
        ]);

        // Update Invoice status
        $invoice->update([
            'status' => Invoice::STATUS_PAID,
            'paid_at' => now(),
        ]);

        // Create Payment
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'payment_method' => $request->payment_method,
            'payment_gateway' => $request->payment_gateway ?? 'Manual Admin Portal',
            'transaction_id' => $request->transaction_id ?? 'TX-' . strtoupper(Str::random(10)),
            'amount' => $invoice->total,
            'status' => Payment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        // If invoice is linked to a subscription, renew the subscription!
        if ($invoice->subscription) {
            $sub = $invoice->subscription;
            $plan = $sub->plan;
            
            $daysToAdd = ($plan && $plan->billing_cycle === 'yearly') ? 365 : 30;
            $currentEndDate = $sub->end_date ?? now();
            if ($currentEndDate->isPast()) {
                $currentEndDate = now();
            }
            $newEndDate = $currentEndDate->addDays($daysToAdd);

            $sub->update([
                'status' => 'Active',
                'end_date' => $newEndDate,
                'expired_at' => $newEndDate, // backward compatibility
            ]);

            // Log subscription renewal
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'Perpanjang Subscription',
                'model_type' => Subscription::class,
                'model_id' => $sub->id,
                'changes' => [
                    'extended_days' => $daysToAdd,
                    'new_end_date' => $newEndDate->format('Y-m-d H:i:s'),
                ],
            ]);
        }

        // Log Invoice payment
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'Bayar Invoice',
            'model_type' => Invoice::class,
            'model_id' => $invoice->id,
            'changes' => $payment->toArray(),
        ]);

        return redirect()->back()->with('success', 'Invoice berhasil diselesaikan (Paid) dan langganan diperpanjang!');
    }

    public function export(Request $request)
    {
        $format = $request->query('format', 'csv');
        $invoices = Invoice::with('client')->get();

        if ($format === 'pdf') {
            return view('admin.invoices.pdf-preview', compact('invoices'));
        }

        $filename = 'invoices-export-' . date('Ymd-His') . '.' . ($format === 'excel' ? 'csv' : 'csv');

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($invoices) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
            
            fputcsv($file, [
                'ID',
                'Invoice Number',
                'Client Name',
                'Subtotal',
                'Discount',
                'Tax',
                'Total',
                'Status',
                'Due Date',
                'Paid At'
            ]);

            foreach ($invoices as $inv) {
                fputcsv($file, [
                    $inv->id,
                    $inv->invoice_number,
                    $inv->client->company_name ?? '-',
                    $inv->subtotal,
                    $inv->discount,
                    $inv->tax,
                    $inv->total,
                    $inv->status,
                    $inv->due_date ? $inv->due_date->format('Y-m-d') : '-',
                    $inv->paid_at ? $inv->paid_at->format('Y-m-d H:i:s') : '-'
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }
}
