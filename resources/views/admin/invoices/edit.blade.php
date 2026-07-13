@extends('layouts.admin')

@section('title', 'Edit Invoice')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <a href="{{ route('admin.invoices.index') }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg d-inline-flex align-items-center gap-1.5 font-bold mb-3">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
        </a>
        <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Edit Invoice: {{ $invoice->invoice_number }}</h1>
        <p class="text-muted dark:text-slate-400 mb-0">Ubah status pelunasan atau tanggal jatuh tempo invoice.</p>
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
            <form action="{{ route('admin.invoices.update', $invoice) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-4">
                    {{-- Invoice Number (Read Only) --}}
                    <div class="col-md-6">
                        <label class="form-label font-bold text-slate-700 dark:text-slate-300">Nomor Invoice</label>
                        <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" value="{{ $invoice->invoice_number }}" readonly>
                    </div>

                    {{-- Client Name (Read Only) --}}
                    <div class="col-md-6">
                        <label class="form-label font-bold text-slate-700 dark:text-slate-300">Client</label>
                        <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" value="{{ $invoice->client->company_name ?? 'Deleted Client' }}" readonly>
                    </div>

                    {{-- Total (Read Only) --}}
                    <div class="col-md-4">
                        <label class="form-label font-bold text-slate-700 dark:text-slate-300">Total Tagihan (Rp)</label>
                        <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" value="Rp{{ number_format($invoice->total, 0, ',', '.') }}" readonly>
                    </div>

                    {{-- Due Date --}}
                    <div class="col-md-4">
                        <label for="due_date" class="form-label font-bold text-slate-700 dark:text-slate-300">Jatuh Tempo <span class="text-rose-500">*</span></label>
                        <input type="date" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="due_date" name="due_date" value="{{ old('due_date', $invoice->due_date ? $invoice->due_date->format('Y-m-d') : '') }}" required>
                    </div>

                    {{-- Status --}}
                    <div class="col-md-4">
                        <label for="status" class="form-label font-bold text-slate-700 dark:text-slate-300">Status <span class="text-rose-500">*</span></label>
                        <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2.5" id="status" name="status" required>
                            <option value="Unpaid" {{ old('status', $invoice->status) === 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
                            <option value="Draft" {{ old('status', $invoice->status) === 'Draft' ? 'selected' : '' }}>Draft</option>
                            <option value="Paid" {{ old('status', $invoice->status) === 'Paid' ? 'selected' : '' }}>Paid</option>
                            <option value="Overdue" {{ old('status', $invoice->status) === 'Overdue' ? 'selected' : '' }}>Overdue</option>
                            <option value="Cancelled" {{ old('status', $invoice->status) === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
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
