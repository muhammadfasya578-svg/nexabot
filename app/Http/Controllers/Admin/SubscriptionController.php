<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSubscriptionRequest;
use App\Http\Requests\Admin\UpdateSubscriptionRequest;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $query = Subscription::with(['client', 'plan']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('client', function($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('owner_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('plan')) {
            $query->where('plan_id', $request->plan);
        }

        if ($request->filled('client')) {
            $query->where('client_id', $request->client);
        }

        $subscriptions = $query->latest()->paginate(10)->withQueryString();

        $plans = SubscriptionPlan::where('status', 'active')->get();
        $clients = Client::all();

        return view('admin.subscriptions.index', compact('subscriptions', 'plans', 'clients'));
    }

    public function create()
    {
        $clients = Client::whereNotIn('id', function($q) {
            $q->select('client_id')->from('subscriptions')->whereIn('status', ['Active', 'Trial']);
        })->get();
        
        $plans = SubscriptionPlan::where('status', 'active')->get();
        
        return view('admin.subscriptions.create', compact('clients', 'plans'));
    }

    public function store(StoreSubscriptionRequest $request)
    {
        $data = $request->validated();
        
        // Add default values for original subscriptions table fields if they exist
        $client = Client::findOrFail($data['client_id']);
        $plan = SubscriptionPlan::findOrFail($data['plan_id']);

        $defaultUserId = auth()->id() ?? (\App\Models\User::first()->id ?? 1);
        $defaultPackageId = \DB::table('packages')->first()->id ?? 1;

        $subscription = Subscription::create([
            'client_id' => $data['client_id'],
            'plan_id' => $data['plan_id'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => $data['status'],
            'auto_renew' => $request->boolean('auto_renew'),
            // backward compatibility fields:
            'started_at' => $data['start_date'],
            'expired_at' => $data['end_date'],
            'user_id' => $defaultUserId,
            'package_id' => $defaultPackageId,
        ]);

        // Link client to this subscription
        $client->update(['subscription_id' => $subscription->id]);

        // Generate automatic Invoice
        $invoiceNumber = 'INV-' . strtoupper(Str::random(4)) . '-' . date('YmdHis');
        $invoice = Invoice::create([
            'invoice_number' => $invoiceNumber,
            'client_id' => $client->id,
            'subscription_id' => $subscription->id,
            'subtotal' => $plan->price,
            'discount' => 0,
            'tax' => (int)($plan->price * 0.11), // 11% standard tax
            'total' => (int)($plan->price * 1.11),
            'status' => Invoice::STATUS_UNPAID,
            'due_date' => now()->addDays(7),
        ]);

        // Log Invoice creation
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'Buat Invoice',
            'model_type' => Invoice::class,
            'model_id' => $invoice->id,
            'changes' => $invoice->toArray(),
        ]);

        // Log Subscription creation
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'Buat Subscription',
            'model_type' => Subscription::class,
            'model_id' => $subscription->id,
            'changes' => $subscription->toArray(),
        ]);

        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription berhasil dibuat dan Invoice otomatis ditagihkan!');
    }

    public function show(Subscription $subscription)
    {
        $subscription->load(['client', 'plan', 'invoices.payments']);
        $invoices = $subscription->invoices()->latest()->get();
        $activities = ActivityLog::where('model_type', Subscription::class)
            ->where('model_id', $subscription->id)
            ->latest()
            ->get();

        return view('admin.subscriptions.show', compact('subscription', 'invoices', 'activities'));
    }

    public function edit(Subscription $subscription)
    {
        $plans = SubscriptionPlan::where('status', 'active')->get();
        return view('admin.subscriptions.edit', compact('subscription', 'plans'));
    }

    public function update(UpdateSubscriptionRequest $request, Subscription $subscription)
    {
        $data = $request->validated();
        
        $subscription->update([
            'plan_id' => $data['plan_id'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => $data['status'],
            'auto_renew' => $request->boolean('auto_renew'),
            // backward compatibility:
            'started_at' => $data['start_date'],
            'expired_at' => $data['end_date'],
        ]);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'Edit Subscription',
            'model_type' => Subscription::class,
            'model_id' => $subscription->id,
            'changes' => $subscription->toArray(),
        ]);

        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription berhasil diperbarui!');
    }

    public function suspend(Request $request, Subscription $subscription)
    {
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        $subscription->update(['status' => 'Suspended']);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'Suspend Subscription',
            'model_type' => Subscription::class,
            'model_id' => $subscription->id,
            'changes' => ['reason' => $request->reason],
        ]);

        return redirect()->back()->with('success', 'Subscription berhasil ditangguhkan!');
    }

    public function activate(Subscription $subscription)
    {
        $subscription->update(['status' => 'Active']);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'Activate Subscription',
            'model_type' => Subscription::class,
            'model_id' => $subscription->id,
            'changes' => ['status' => 'Active'],
        ]);

        return redirect()->back()->with('success', 'Subscription berhasil diaktifkan kembali!');
    }

    public function destroy(Subscription $subscription)
    {
        $subscription->delete();
        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription berhasil dihapus!');
    }

    public function export(Request $request)
    {
        $format = $request->query('format', 'csv');
        $subscriptions = Subscription::with(['client', 'plan'])->get();

        if ($format === 'pdf') {
            return view('admin.subscriptions.pdf-preview', compact('subscriptions'));
        }

        $filename = 'subscriptions-export-' . date('Ymd-His') . '.' . ($format === 'excel' ? 'csv' : 'csv');

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($subscriptions) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
            
            fputcsv($file, [
                'ID',
                'Client Name',
                'Plan Name',
                'Start Date',
                'End Date',
                'Status',
                'Auto Renew'
            ]);

            foreach ($subscriptions as $sub) {
                fputcsv($file, [
                    $sub->id,
                    $sub->client->company_name ?? '-',
                    $sub->plan->name ?? '-',
                    $sub->start_date ? $sub->start_date->format('Y-m-d') : '-',
                    $sub->end_date ? $sub->end_date->format('Y-m-d') : '-',
                    $sub->status,
                    $sub->auto_renew ? 'Yes' : 'No'
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }
}
