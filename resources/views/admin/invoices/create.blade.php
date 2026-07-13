@extends('layouts.admin')

@section('title', 'Buat Invoice Manual')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <a href="{{ route('admin.invoices.index') }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg d-inline-flex align-items-center gap-1.5 font-bold mb-3">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
        </a>
        <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Buat Invoice Manual</h1>
        <p class="text-muted dark:text-slate-400 mb-0">Terbitkan tagihan baru untuk pelanggan secara manual.</p>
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

    <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl" x-data="invoiceCalculator()">
        <div class="card-body p-4">
            <form action="{{ route('admin.invoices.store') }}" method="POST">
                @csrf

                <div class="row g-4">
                    {{-- Client --}}
                    <div class="col-md-6">
                        <label for="client_id" class="form-label font-bold text-slate-700 dark:text-slate-300">Client <span class="text-rose-500">*</span></label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="client_id" name="client_id" required>
                            <option value="">Pilih Client...</option>
                            @foreach($clients as $c)
                                <option value="{{ $c->id }}" {{ old('client_id') == $c->id ? 'selected' : '' }}>{{ $c->company_name }} ({{ $c->email }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Link to Subscription --}}
                    <div class="col-md-6">
                        <label for="subscription_id" class="form-label font-bold text-slate-700 dark:text-slate-300">Link ke Subscription (Opsional)</label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="subscription_id" name="subscription_id">
                            <option value="">Tidak Dikaitkan</option>
                            @foreach($subscriptions as $sub)
                                <option value="{{ $sub->id }}" {{ old('subscription_id') == $sub->id ? 'selected' : '' }}>ID #{{ $sub->id }} - {{ $sub->client->company_name ?? '-' }} ({{ $sub->plan->name ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Subtotal --}}
                    <div class="col-md-4">
                        <label for="subtotal" class="form-label font-bold text-slate-700 dark:text-slate-300">Subtotal <span class="text-rose-500">*</span></label>
                        <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="subtotal" name="subtotal" x-model.number="subtotal" @input="calculateTotal" required>
                    </div>

                    {{-- Discount --}}
                    <div class="col-md-4">
                        <label for="discount" class="form-label font-bold text-slate-700 dark:text-slate-300">Diskon (Rupiah)</label>
                        <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="discount" name="discount" x-model.number="discount" @input="calculateTotal">
                    </div>

                    {{-- Tax --}}
                    <div class="col-md-4">
                        <label for="tax" class="form-label font-bold text-slate-700 dark:text-slate-300">Pajak (Rupiah)</label>
                        <input type="number" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="tax" name="tax" x-model.number="tax" @input="calculateTotal">
                    </div>

                    {{-- Total (Read Only / Calculated) --}}
                    <div class="col-md-4">
                        <label for="total" class="form-label font-bold text-slate-700 dark:text-slate-300">Total Tagihan (Rp)</label>
                        <input type="number" class="form-control bg-slate-50 dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5 font-bold" id="total" name="total" x-model="total" readonly>
                    </div>

                    {{-- Due Date --}}
                    <div class="col-md-4">
                        <label for="due_date" class="form-label font-bold text-slate-700 dark:text-slate-300">Jatuh Tempo <span class="text-rose-500">*</span></label>
                        <input type="date" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="due_date" name="due_date" value="{{ old('due_date', date('Y-m-d', strtotime('+7 days'))) }}" required>
                    </div>

                    {{-- Status --}}
                    <div class="col-md-4">
                        <label for="status" class="form-label font-bold text-slate-700 dark:text-slate-300">Status <span class="text-rose-500">*</span></label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="status" name="status" required>
                            <option value="Unpaid" {{ old('status') === 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
                            <option value="Draft" {{ old('status') === 'Draft' ? 'selected' : '' }}>Draft</option>
                            <option value="Paid" {{ old('status') === 'Paid' ? 'selected' : '' }}>Paid (Tandai Lunas)</option>
                            <option value="Cancelled" {{ old('status') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <div class="col-12 mt-4 text-end">
                        <button type="submit" class="btn btn-emerald px-5 py-2.5 rounded-xl font-bold">
                            Terbitkan Invoice
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function invoiceCalculator() {
        return {
            subtotal: 0,
            discount: 0,
            tax: 0,
            total: 0,
            calculateTotal() {
                const sub = isNaN(this.subtotal) ? 0 : this.subtotal;
                const disc = isNaN(this.discount) ? 0 : this.discount;
                const tx = isNaN(this.tax) ? 0 : this.tax;
                this.total = Math.max(0, sub - disc + tx);
            }
        }
    }
</script>
@endsection
