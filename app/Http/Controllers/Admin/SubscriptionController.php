<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSubscriptionRequest;
use App\Http\Requests\Admin\UpdateSubscriptionRequest;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\User;
use App\Models\ActivityLog;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
            $q->select('client_id')->from('subscriptions')->whereIn('status', ['active', 'trial']);
        })->get();
        
        $plans = SubscriptionPlan::where('status', 'active')->get();
        $packages = Package::where('status', 'active')->orderBy('sort_order')->get();
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        
        return view('admin.subscriptions.create', compact('clients', 'plans', 'packages', 'users'));
    }

    public function store(StoreSubscriptionRequest $request)
    {
        $data = $request->validated();
        
        $client = Client::findOrFail($data['client_id']);
        $plan = SubscriptionPlan::findOrFail($data['plan_id']);

        $targetUserId = $data['user_id'] ?? User::where('email', $client->email)->value('id');
        if (!$targetUserId) {
            throw ValidationException::withMessages([
                'user_id' => 'User target tidak ditemukan dari email client; silakan pilih user secara manual.',
            ]);
        }

        $targetPackageId = $data['package_id'] ?? $this->resolvePackageIdFromPlan($plan);
        if (!$targetPackageId) {
            throw ValidationException::withMessages([
                'package_id' => 'Package tidak dapat dipetakan dari plan ini; silakan pilih package secara manual.',
            ]);
        }

        $status = strtolower($data['status']);

        $subscription = Subscription::create([
            'client_id' => $data['client_id'],
            'plan_id' => $data['plan_id'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => $status,
            'auto_renew' => $request->boolean('auto_renew'),
            // backward compatibility fields:
            'started_at' => $data['start_date'],
            'expired_at' => $data['end_date'],
            'user_id' => $targetUserId,
            'package_id' => $targetPackageId,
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

        $adminId = Auth::guard('admin')->id();

        // Log Invoice creation
        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Buat Invoice',
            'model_type' => Invoice::class,
            'model_id' => $invoice->id,
            'changes' => $invoice->toArray(),
        ]);

        // Log Subscription creation
        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Buat Subscription',
            'model_type' => Subscription::class,
            'model_id' => $subscription->id,
            'changes' => $subscription->toArray(),
        ]);

        AuditLogger::logSystem('Buat Subscription #' . $subscription->id, 'admin_subscription', [
            'subscription_id' => $subscription->id,
            'user_id' => $targetUserId,
            'package_id' => $targetPackageId,
            'plan_id' => $plan->id,
            'status' => $status,
        ], $adminId);

        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription berhasil dibuat dan Invoice otomatis ditagihkan!');
    }

    private function resolvePackageIdFromPlan(SubscriptionPlan $plan): ?int
    {
        $direct = Package::where('slug', $plan->slug)->value('id');
        if ($direct) {
            return (int) $direct;
        }

        $aliases = [
            'basic-free' => 'basic',
            'pro-monthly' => 'pro',
            'business-yearly' => 'business',
        ];

        $aliasSlug = $aliases[$plan->slug] ?? null;
        if (!$aliasSlug) {
            return null;
        }

        $mapped = Package::where('slug', $aliasSlug)->value('id');

        return $mapped ? (int) $mapped : null;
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
        $oldStatus = $subscription->status;
        $oldPlanId = $subscription->plan_id;
        $status = strtolower($data['status']);

        $subscription->update([
            'plan_id' => $data['plan_id'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => $status,
            'auto_renew' => $request->boolean('auto_renew'),
            // backward compatibility:
            'started_at' => $data['start_date'],
            'expired_at' => $data['end_date'],
        ]);

        $adminId = Auth::guard('admin')->id();

        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Edit Subscription',
            'model_type' => Subscription::class,
            'model_id' => $subscription->id,
            'changes' => $subscription->toArray(),
        ]);

        AuditLogger::logSystem('Edit Subscription #' . $subscription->id, 'admin_subscription', [
            'subscription_id' => $subscription->id,
            'old' => ['status' => $oldStatus, 'plan_id' => $oldPlanId],
            'new' => ['status' => $status, 'plan_id' => $data['plan_id']],
        ], $adminId);

        return redirect()->route('admin.subscriptions.index')
            ->with('success', 'Subscription berhasil diperbarui!');
    }

    public function suspend(Request $request, Subscription $subscription)
    {
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        $oldStatus = $subscription->status;
        $subscription->update(['status' => 'suspended']);
        $adminId = Auth::guard('admin')->id();

        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Suspend Subscription',
            'model_type' => Subscription::class,
            'model_id' => $subscription->id,
            'changes' => ['reason' => $request->reason],
        ]);

        AuditLogger::logSystem('Suspend Subscription #' . $subscription->id, 'admin_subscription', [
            'subscription_id' => $subscription->id,
            'old' => ['status' => $oldStatus],
            'new' => ['status' => 'suspended', 'reason' => $request->reason],
        ], $adminId);

        return redirect()->back()->with('success', 'Subscription berhasil ditangguhkan!');
    }

    public function activate(Subscription $subscription)
    {
        $oldStatus = $subscription->status;
        $subscription->update(['status' => 'active']);
        $adminId = Auth::guard('admin')->id();

        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Activate Subscription',
            'model_type' => Subscription::class,
            'model_id' => $subscription->id,
            'changes' => ['status' => 'active'],
        ]);

        AuditLogger::logSystem('Activate Subscription #' . $subscription->id, 'admin_subscription', [
            'subscription_id' => $subscription->id,
            'old' => ['status' => $oldStatus],
            'new' => ['status' => 'active'],
        ], $adminId);

        return redirect()->back()->with('success', 'Subscription berhasil diaktifkan kembali!');
    }

    public function destroy(Subscription $subscription)
    {
        $subId = $subscription->id;
        $subData = ['user_id' => $subscription->user_id, 'package_id' => $subscription->package_id, 'status' => $subscription->status];
        $subscription->delete();

        AuditLogger::logSystem('Hapus Subscription #' . $subId, 'admin_subscription', [
            'subscription_id' => $subId,
            'deleted' => $subData,
        ], Auth::guard('admin')->id());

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
