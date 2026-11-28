@extends('layouts.admin')

@section('title', 'Tambah Langganan Baru')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg d-inline-flex align-items-center gap-1.5 font-bold mb-3">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
        </a>
        <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Tambah Langganan Baru</h1>
        <p class="text-muted dark:text-slate-400 mb-0">Aktifkan paket langganan secara manual untuk client.</p>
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
            <form action="{{ route('admin.subscriptions.store') }}" method="POST" x-data="subForm()">
                @csrf

                <div class="row g-4">
                    {{-- Select Client --}}
                    <div class="col-md-6">
                        <label for="client_id" class="form-label font-bold text-slate-700 dark:text-slate-300">Client <span class="text-rose-500">*</span></label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="client_id" name="client_id" required>
                            <option value="">Pilih Client...</option>
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}" {{ old('client_id') == $client->id ? 'selected' : '' }}>{{ $client->company_name }} ({{ $client->owner_name }} - {{ $client->email }})</option>
                            @endforeach
                        </select>
                        <div class="form-text text-muted dark:text-slate-500 text-xs">Hanya menampilkan client yang belum memiliki langganan aktif/trial.</div>
                    </div>

                    {{-- Select Plan --}}
                    <div class="col-md-6">
                        <label for="plan_id" class="form-label font-bold text-slate-700 dark:text-slate-300">Paket Langganan <span class="text-rose-500">*</span></label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="plan_id" name="plan_id" @change="updatePlanCycle" required>
                            <option value="">Pilih Paket...</option>
                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" data-cycle="{{ $plan->billing_cycle }}" {{ old('plan_id') == $plan->id ? 'selected' : '' }}>{{ $plan->name }} (Rp{{ number_format($plan->price, 0, ',', '.') }} / {{ $plan->billing_cycle }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Optional Target User & Package (overrides) --}}
                    <div class="col-md-6">
                        <label for="user_id" class="form-label font-bold text-slate-700 dark:text-slate-300">Target User (Opsional)</label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="user_id" name="user_id">
                            <option value="">Otomatis cocokkan dari email client</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="package_id" class="form-label font-bold text-slate-700 dark:text-slate-300">Package Platform (Opsional)</label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="package_id" name="package_id">
                            <option value="">Otomatis petakan dari slug plan</option>
                            @foreach($packages as $pkg)
                                <option value="{{ $pkg->id }}" {{ old('package_id') == $pkg->id ? 'selected' : '' }}>{{ $pkg->name }} ({{ $pkg->slug }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Start Date --}}
                    <div class="col-md-6">
                        <label for="start_date" class="form-label font-bold text-slate-700 dark:text-slate-300">Tanggal Mulai <span class="text-rose-500">*</span></label>
                        <input type="date" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="start_date" name="start_date" value="{{ old('start_date', date('Y-m-d')) }}" @change="recalculateEndDate" required>
                    </div>

                    {{-- End Date --}}
                    <div class="col-md-6">
                        <label for="end_date" class="form-label font-bold text-slate-700 dark:text-slate-300">Tanggal Berakhir</label>
                        <input type="date" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="end_date" name="end_date" value="{{ old('end_date') }}">
                        <div class="form-text text-muted dark:text-slate-500 text-xs">Kosongkan untuk menghitung otomatis berdasarkan siklus tagihan paket (Bulanan = +30 Hari, Tahunan = +365 Hari).</div>
                    </div>

                    {{-- Status --}}
                    <div class="col-md-6">
                        <label for="status" class="form-label font-bold text-slate-700 dark:text-slate-300">Status Langganan <span class="text-rose-500">*</span></label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="status" name="status" required>
                            <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="trial" {{ old('status') === 'trial' ? 'selected' : '' }}>Trial</option>
                            <option value="expired" {{ old('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="cancelled" {{ old('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                    </div>

                    {{-- Auto Renew --}}
                    <div class="col-md-6 d-flex align-items-center mt-md-5">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="auto_renew" name="auto_renew" value="1" {{ old('auto_renew') ? 'checked' : '' }}>
                            <label class="form-check-label font-bold text-slate-700 dark:text-slate-300" for="auto_renew">Perpanjang Otomatis (Auto Renew)</label>
                        </div>
                    </div>

                    <div class="col-12 mt-4 text-end">
                        <button type="submit" class="btn btn-emerald px-5 py-2.5 rounded-xl font-bold">
                            Buat Langganan & Terbitkan Invoice
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function subForm() {
        return {
            cycle: 'monthly',
            updatePlanCycle(e) {
                const selectedOption = e.target.options[e.target.selectedIndex];
                if (selectedOption) {
                    this.cycle = selectedOption.dataset.cycle || 'monthly';
                }
                this.recalculateEndDate();
            },
            recalculateEndDate() {
                const startDateVal = document.getElementById('start_date').value;
                if (!startDateVal) return;

                const startDate = new Date(startDateVal);
                const daysToAdd = this.cycle === 'yearly' ? 365 : 30;
                
                startDate.setDate(startDate.getDate() + daysToAdd);
                
                const yyyy = startDate.getFullYear();
                let mm = startDate.getMonth() + 1;
                let dd = startDate.getDate();

                if (dd < 10) dd = '0' + dd;
                if (mm < 10) mm = '0' + mm;

                document.getElementById('end_date').value = yyyy + '-' + mm + '-' + dd;
            }
        }
    }
</script>
@endsection
