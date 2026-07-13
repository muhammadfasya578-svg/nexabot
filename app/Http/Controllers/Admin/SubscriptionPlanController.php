<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSubscriptionPlanRequest;
use App\Http\Requests\Admin\UpdateSubscriptionPlanRequest;
use App\Models\SubscriptionPlan;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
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

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'Buat Paket',
            'model_type' => SubscriptionPlan::class,
            'model_id' => $plan->id,
            'changes' => $plan->toArray(),
        ]);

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
        $plan->update($data);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'Edit Paket',
            'model_type' => SubscriptionPlan::class,
            'model_id' => $plan->id,
            'changes' => $plan->toArray(),
        ]);

        return redirect()->route('admin.plans.index')
            ->with('success', 'Subscription Plan berhasil diperbarui!');
    }

    public function destroy(SubscriptionPlan $plan)
    {
        $plan->delete();

        return redirect()->route('admin.plans.index')
            ->with('success', 'Subscription Plan berhasil dihapus!');
    }
}
