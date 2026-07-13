@extends('layouts.admin')

@section('title', 'Payments')

@section('content')
<div class="container-fluid py-4">
    {{-- Header --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Payments</h1>
            <p class="text-muted dark:text-slate-400 mb-0">Verifikasi riwayat pembayaran masuk dari client SaaS NexaBot.</p>
        </div>
        <div class="d-flex gap-2 w-100 w-sm-auto">
            <div class="dropdown">
                <button class="btn btn-outline-slate dark:btn-outline-slate-700 dropdown-toggle font-bold d-flex align-items-center gap-1.5 rounded-xl py-2" type="button" data-bs-toggle="dropdown">
                    <i data-lucide="download" class="w-4 h-4"></i> Export
                </button>
                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm rounded-xl">
                    <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.payments.export', ['format' => 'csv']) }}"><i data-lucide="file-text" class="w-4 h-4"></i> Export CSV</a></li>
                    <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.payments.export', ['format' => 'excel']) }}"><i data-lucide="sheet" class="w-4 h-4"></i> Export Excel</a></li>
                    <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.payments.export', ['format' => 'pdf']) }}" target="_blank"><i data-lucide="file" class="w-4 h-4"></i> Print / PDF</a></li>
                </ul>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-emerald alert-dismissible fade show mb-4" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Filter Panel --}}
    <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl mb-4">
        <div class="card-body p-4">
            <form action="{{ route('admin.payments.index') }}" method="GET" class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-start-xl"><i data-lucide="search" class="w-4 h-4 text-slate-400"></i></span>
                        <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-end-xl py-2" name="search" value="{{ request('search') }}" placeholder="Cari ID transaksi, No. Invoice, client...">
                    </div>
                </div>

                <div class="col-md-3">
                    <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2" name="status">
                        <option value="">Semua Status</option>
                        <option value="Success" {{ request('status') === 'Success' ? 'selected' : '' }}>Success</option>
                        <option value="Pending" {{ request('status') === 'Pending' ? 'selected' : '' }}>Pending</option>
                        <option value="Failed" {{ request('status') === 'Failed' ? 'selected' : '' }}>Failed</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2" name="method">
                        <option value="">Semua Metode</option>
                        <option value="Bank Transfer" {{ request('method') === 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer</option>
                        <option value="Cash" {{ request('method') === 'Cash' ? 'selected' : '' }}>Cash (Tunai)</option>
                        <option value="Credit Card" {{ request('method') === 'Credit Card' ? 'selected' : '' }}>Credit Card</option>
                        <option value="E-Wallet" {{ request('method') === 'E-Wallet' ? 'selected' : '' }}>E-Wallet</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-slate dark:btn-slate-700 w-100 py-2 rounded-xl font-bold">
                        Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Payments Table --}}
    <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 dark:text-slate-200">
                <thead class="bg-slate-50 dark:bg-slate-900/50 text-slate-500 font-bold border-bottom">
                    <tr>
                        <th class="ps-4 py-3">ID Transaksi</th>
                        <th class="py-3">Invoice</th>
                        <th class="py-3">Client</th>
                        <th class="py-3">Metode & Gateway</th>
                        <th class="py-3">Jumlah</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-end pe-4">Tanggal Pembayaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($payments as $pay)
                    <tr>
                        <td class="ps-4 py-3 font-mono font-bold text-slate-800 dark:text-slate-100">
                            {{ $pay->transaction_id ?? '-' }}
                        </td>
                        <td class="py-3">
                            @if($pay->invoice)
                            <a href="{{ route('admin.invoices.show', $pay->invoice) }}" class="font-bold text-slate-800 dark:text-slate-200 hover:text-emerald-500">
                                {{ $pay->invoice->invoice_number }}
                            </a>
                            @else
                            -
                            @endif
                        </td>
                        <td class="py-3">
                            <div>
                                <div class="font-bold text-slate-800 dark:text-slate-200">{{ $pay->invoice->client->company_name ?? 'Deleted Client' }}</div>
                                <div class="text-xs text-muted dark:text-slate-400">{{ $pay->invoice->client->owner_name ?? '-' }}</div>
                            </div>
                        </td>
                        <td class="py-3">
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ $pay->payment_method }}</span>
                            <div class="text-[10px] text-muted dark:text-slate-500">{{ $pay->payment_gateway ?? 'Manual' }}</div>
                        </td>
                        <td class="py-3">
                            <span class="font-black text-slate-800 dark:text-slate-100">Rp{{ number_format($pay->amount, 0, ',', '.') }}</span>
                        </td>
                        <td class="py-3">
                            <span class="badge rounded-pill px-3 py-1.5 font-bold text-xs uppercase
                                @if($pay->status === 'Success') bg-emerald-500/10 text-emerald-500
                                @elseif($pay->status === 'Pending') bg-amber-500/10 text-amber-500
                                @else bg-rose-500/10 text-rose-500
                                @endif">
                                {{ $pay->status }}
                            </span>
                        </td>
                        <td class="py-3 text-end pe-4 text-sm">
                            {{ $pay->paid_at ? $pay->paid_at->format('d M Y H:i') : '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <i data-lucide="inbox" class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3 mx-auto"></i>
                            <h3 class="h5 font-bold text-slate-700 dark:text-slate-300">Tidak Ada Pembayaran</h3>
                            <p class="text-muted dark:text-slate-500 mb-0">Belum ada riwayat transaksi yang masuk atau kecocokan filter.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div class="mt-4">
        {{ $payments->links() }}
    </div>
</div>
@endsection
