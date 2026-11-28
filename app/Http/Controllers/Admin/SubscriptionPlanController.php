<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSubscriptionPlanRequest;
use App\Http\Requests\Admin\UpdateSubscriptionPlanRequest;
use App\Models\SubscriptionPlan;
use App\Models\ActivityLog;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SubscriptionPlanController extends Controller
{
    public function index()
    {
        $plans = SubscriptionPlan::latest()->paginate(10);
        return view('admin.plans.index', compact('plans'));
    }

    public function create()
    {
        return view('admin.plans.create');
    }

    public function store(StoreSubscriptionPlanRequest $request)
    {
        $data = $request->validated();
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $plan = SubscriptionPlan::create($data);
        $adminId = Auth::guard('admin')->id();

        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Buat Paket',
            'model_type' => SubscriptionPlan::class,
            'model_id' => $plan->id,
            'changes' => $plan->toArray(),
        ]);

        AuditLogger::logSystem('Buat Subscription Plan: ' . $plan->name, 'admin_plan', [
            'plan_id' => $plan->id,
            'slug' => $plan->slug,
            'price' => $plan->price,
        ], $adminId);

        return redirect()->route('admin.plans.index')
            ->with('success', 'Subscription Plan berhasil dibuat!');
    }

    public function edit(SubscriptionPlan $plan)
    {
        return view('admin.plans.edit', compact('plan'));
    }

    public function update(UpdateSubscriptionPlanRequest $request, SubscriptionPlan $plan)
    {
        $data = $request->validated();
        $old = ['name' => $plan->name, 'price' => $plan->price, 'status' => $plan->status];
        $plan->update($data);
        $adminId = Auth::guard('admin')->id();

        ActivityLog::create([
            'user_id' => $adminId,
            'action' => 'Edit Paket',
            'model_type' => SubscriptionPlan::class,
            'model_id' => $plan->id,
            'changes' => $plan->toArray(),
        ]);

        AuditLogger::logSystem('Edit Subscription Plan: ' . $plan->name, 'admin_plan', [
            'plan_id' => $plan->id,
            'old' => $old,
            'new' => ['name' => $plan->name, 'price' => $plan->price, 'status' => $plan->status],
        ], $adminId);

        return redirect()->route('admin.plans.index')
            ->with('success', 'Subscription Plan berhasil diperbarui!');
    }

    public function destroy(SubscriptionPlan $plan)
    {
        $planId = $plan->id;
        $planName = $plan->name;
        $plan->delete();

        AuditLogger::logSystem('Hapus Subscription Plan: ' . $planName, 'admin_plan', [
            'plan_id' => $planId,
            'name' => $planName,
        ], Auth::guard('admin')->id());

        return redirect()->route('admin.plans.index')
            ->with('success', 'Subscription Plan berhasil dihapus!');
    }
}
