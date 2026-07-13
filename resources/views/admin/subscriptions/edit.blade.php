@extends('layouts.admin')

@section('title', 'Edit Langganan')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg d-inline-flex align-items-center gap-1.5 font-bold mb-3">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
        </a>
        <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Edit Langganan: {{ $subscription->client->company_name ?? 'Deleted Client' }}</h1>
        <p class="text-muted dark:text-slate-400 mb-0">Ubah detail dan konfigurasi paket langganan aktif.</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <h5 class="alert-heading font-bold text-sm mb-1">Periksa Inputan Anda!</h5>
            <ul class="mb-0 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl">
        <div class="card-body p-4">
            <form action="{{ route('admin.subscriptions.update', $subscription) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-4">
                    {{-- Client Name (Read Only) --}}
                    <div class="col-md-6">
                        <label class="form-label font-bold text-slate-700 dark:text-slate-300">Client</label>
                        <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" value="{{ $subscription->client->company_name ?? 'Deleted Client' }}" readonly>
                    </div>

                    {{-- Select Plan --}}
                    <div class="col-md-6">
                        <label for="plan_id" class="form-label font-bold text-slate-700 dark:text-slate-300">Paket Langganan <span class="text-rose-500">*</span></label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="plan_id" name="plan_id" required>
                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" {{ old('plan_id', $subscription->plan_id) == $plan->id ? 'selected' : '' }}>{{ $plan->name }} (Rp{{ number_format($plan->price, 0, ',', '.') }} / {{ $plan->billing_cycle }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Start Date --}}
                    <div class="col-md-6">
                        <label for="start_date" class="form-label font-bold text-slate-700 dark:text-slate-300">Tanggal Mulai <span class="text-rose-500">*</span></label>
                        <input type="date" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="start_date" name="start_date" value="{{ old('start_date', $subscription->start_date ? $subscription->start_date->format('Y-m-d') : '') }}" required>
                    </div>

                    {{-- End Date --}}
                    <div class="col-md-6">
                        <label for="end_date" class="form-label font-bold text-slate-700 dark:text-slate-300">Tanggal Berakhir</label>
                        <input type="date" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="end_date" name="end_date" value="{{ old('end_date', $subscription->end_date ? $subscription->end_date->format('Y-m-d') : '') }}">
                    </div>

                    {{-- Status --}}
                    <div class="col-md-6">
                        <label for="status" class="form-label font-bold text-slate-700 dark:text-slate-300">Status Langganan <span class="text-rose-500">*</span></label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="status" name="status" required>
                            <option value="Active" {{ old('status', $subscription->status) === 'Active' ? 'selected' : '' }}>Active</option>
                            <option value="Trial" {{ old('status', $subscription->status) === 'Trial' ? 'selected' : '' }}>Trial</option>
                            <option value="Expired" {{ old('status', $subscription->status) === 'Expired' ? 'selected' : '' }}>Expired</option>
                            <option value="Cancelled" {{ old('status', $subscription->status) === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                            <option value="Suspended" {{ old('status', $subscription->status) === 'Suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                    </div>

                    {{-- Auto Renew --}}
                    <div class="col-md-6 d-flex align-items-center mt-md-5">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="auto_renew" name="auto_renew" value="1" {{ old('auto_renew', $subscription->auto_renew) ? 'checked' : '' }}>
                            <label class="form-check-label font-bold text-slate-700 dark:text-slate-300" for="auto_renew">Perpanjang Otomatis (Auto Renew)</label>
                        </div>
                    </div>

                    <div class="col-12 mt-4 text-end">
                        <button type="submit" class="btn btn-emerald px-5 py-2.5 rounded-xl font-bold">
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
