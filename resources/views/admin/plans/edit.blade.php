@extends('layouts.admin')

@section('title', 'Edit Paket - ' . $plan->name)

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <a href="{{ route('admin.plans.index') }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg d-inline-flex align-items-center gap-1.5 font-bold mb-3">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
        </a>
        <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Edit Paket: {{ $plan->name }}</h1>
        <p class="text-muted dark:text-slate-400 mb-0">Ubah konfigurasi dan batasan paket langganan.</p>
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
            <form action="{{ route('admin.plans.update', $plan) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-4">
                    {{-- Basic Info --}}
                    <div class="col-md-6">
                        <label for="name" class="form-label font-bold text-slate-700 dark:text-slate-300">Nama Paket <span class="text-rose-500">*</span></label>
                        <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="name" name="name" value="{{ old('name', $plan->name) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label for="slug" class="form-label font-bold text-slate-700 dark:text-slate-300">Slug Paket <span class="text-rose-500">*</span></label>
                        <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="slug" name="slug" value="{{ old('slug', $plan->slug) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label for="price" class="form-label font-bold text-slate-700 dark:text-slate-300">Harga Paket (Rupiah) <span class="text-rose-500">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-start-xl">Rp</span>
                            <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-end-xl py-2.5" id="price" name="price" value="{{ old('price', $plan->price) }}" min="0" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="billing_cycle" class="form-label font-bold text-slate-700 dark:text-slate-300">Siklus Tagihan <span class="text-rose-500">*</span></label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="billing_cycle" name="billing_cycle" required>
                            <option value="monthly" {{ old('billing_cycle', $plan->billing_cycle) === 'monthly' ? 'selected' : '' }}>Bulanan (Monthly)</option>
                            <option value="yearly" {{ old('billing_cycle', $plan->billing_cycle) === 'yearly' ? 'selected' : '' }}>Tahunan (Yearly)</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label font-bold text-slate-700 dark:text-slate-300">Deskripsi Paket</label>
                        <textarea class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl" id="description" name="description" rows="3">{{ old('description', $plan->description) }}</textarea>
                    </div>

                    {{-- Resource Limits --}}
                    <div class="col-12 mt-4">
                        <h3 class="h6 font-extrabold text-slate-800 dark:text-slate-100 uppercase tracking-wider mb-0">Batasan Sumber Daya (Limits)</h3>
                        <hr class="border-slate-100 dark:border-slate-700 my-2">
                    </div>

                    <div class="col-md-4">
                        <label for="max_whatsapp_device" class="form-label font-bold text-slate-700 dark:text-slate-300">WhatsApp Device Limit <span class="text-rose-500">*</span></label>
                        <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="max_whatsapp_device" name="max_whatsapp_device" value="{{ old('max_whatsapp_device', $plan->max_whatsapp_device) }}" min="0" required>
                    </div>

                    <div class="col-md-4">
                        <label for="max_user" class="form-label font-bold text-slate-700 dark:text-slate-300">Max Users / Admin Team <span class="text-rose-500">*</span></label>
                        <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="max_user" name="max_user" value="{{ old('max_user', $plan->max_user) }}" min="0" required>
                    </div>

                    <div class="col-md-4">
                        <label for="max_ai_request" class="form-label font-bold text-slate-700 dark:text-slate-300">AI Tokens Limit <span class="text-rose-500">*</span></label>
                        <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="max_ai_request" name="max_ai_request" value="{{ old('max_ai_request', $plan->max_ai_request) }}" min="0" required>
                    </div>

                    <div class="col-md-4">
                        <label for="max_knowledge_base" class="form-label font-bold text-slate-700 dark:text-slate-300">Max Knowledge Base <span class="text-rose-500">*</span></label>
                        <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="max_knowledge_base" name="max_knowledge_base" value="{{ old('max_knowledge_base', $plan->max_knowledge_base) }}" min="0" required>
                    </div>

                    <div class="col-md-4">
                        <label for="max_storage" class="form-label font-bold text-slate-700 dark:text-slate-300">Max Storage (MB) <span class="text-rose-500">*</span></label>
                        <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="max_storage" name="max_storage" value="{{ old('max_storage', $plan->max_storage) }}" min="0" required>
                    </div>

                    <div class="col-md-4">
                        <label for="status" class="form-label font-bold text-slate-700 dark:text-slate-300">Status Aktif <span class="text-rose-500">*</span></label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="status" name="status" required>
                            <option value="active" {{ old('status', $plan->status) === 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="inactive" {{ old('status', $plan->status) === 'inactive' ? 'selected' : '' }}>Tidak Aktif</option>
                        </select>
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
