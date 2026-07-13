@extends('layouts.admin')

@section('title', 'Invoices')

@section('content')
<div class="container-fluid py-4">
    {{-- Header --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Invoices</h1>
            <p class="text-muted dark:text-slate-400 mb-0">Kelola tagihan, invoice bulanan/tahunan, dan pelunasan pembayaran client.</p>
        </div>
        <div class="d-flex gap-2 w-100 w-sm-auto">
            @can('invoice.create')
            <a href="{{ route('admin.invoices.create') }}" class="btn btn-emerald d-flex align-items-center gap-2 font-bold px-3 py-2 rounded-xl">
                <i data-lucide="plus" class="w-4 h-4"></i> Buat Invoice Manual
            </a>
            @endcan

            <div class="dropdown">
                <button class="btn btn-outline-slate dark:btn-outline-slate-700 dropdown-toggle font-bold d-flex align-items-center gap-1.5 rounded-xl py-2" type="button" data-bs-toggle="dropdown">
                    <i data-lucide="download" class="w-4 h-4"></i> Export
                </button>
                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm rounded-xl">
                    <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.invoices.export', ['format' => 'csv']) }}"><i data-lucide="file-text" class="w-4 h-4"></i> Export CSV</a></li>
                    <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.invoices.export', ['format' => 'excel']) }}"><i data-lucide="sheet" class="w-4 h-4"></i> Export Excel</a></li>
                    <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.invoices.export', ['format' => 'pdf']) }}" target="_blank"><i data-lucide="file" class="w-4 h-4"></i> Print / PDF</a></li>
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
            <form action="{{ route('admin.invoices.index') }}" method="GET" class="row g-3">
                <div class="col-md-3">
                    <div class="input-group">
                        <span class="input-group-text dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-start-xl"><i data-lucide="search" class="w-4 h-4 text-slate-400"></i></span>
                        <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-end-xl py-2" name="search" value="{{ request('search') }}" placeholder="No. Invoice, nama client...">
                    </div>
                </div>

                <div class="col-md-2">
                    <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2" name="status">
                        <option value="">Semua Status</option>
                        <option value="Draft" {{ request('status') === 'Draft' ? 'selected' : '' }}>Draft</option>
                        <option value="Unpaid" {{ request('status') === 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="Paid" {{ request('status') === 'Paid' ? 'selected' : '' }}>Paid</option>
                        <option value="Overdue" {{ request('status') === 'Overdue' ? 'selected' : '' }}>Overdue</option>
                        <option value="Cancelled" {{ request('status') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2" name="client">
                        <option value="">Semua Client</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}" {{ request('client') == $c->id ? 'selected' : '' }}>{{ $c->company_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <input type="date" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2" name="date" value="{{ request('date') }}" placeholder="Tanggal Tagihan">
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-slate dark:btn-slate-700 w-100 py-2 rounded-xl font-bold">
                        Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Invoices Table --}}
    <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 dark:text-slate-200">
                <thead class="bg-slate-50 dark:bg-slate-900/50 text-slate-500 font-bold border-bottom">
                    <tr>
                        <th class="ps-4 py-3">Nomor Invoice</th>
                        <th class="py-3">Client</th>
                        <th class="py-3">Total Tagihan</th>
                        <th class="py-3">Status</th>
                        <th class="py-3">Jatuh Tempo</th>
                        <th class="py-3 text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($invoices as $inv)
                    <tr>
                        <td class="ps-4 py-3">
                            <span class="font-extrabold text-slate-800 dark:text-slate-100">{{ $inv->invoice_number }}</span>
                            <div class="text-[10px] text-muted dark:text-slate-500 font-bold uppercase">{{ $inv->created_at->format('d M Y') }}</div>
                        </td>
                        <td class="py-3">
                            <div>
                                <div class="font-bold text-slate-800 dark:text-slate-200">{{ $inv->client->company_name ?? 'Deleted Client' }}</div>
                                <div class="text-xs text-muted dark:text-slate-400">{{ $inv->client->email ?? '-' }}</div>
                            </div>
                        </td>
                        <td class="py-3">
                            <span class="font-black text-slate-800 dark:text-slate-100">Rp{{ number_format($inv->total, 0, ',', '.') }}</span>
                            <div class="text-[10px] text-slate-400">Subtotal: Rp{{ number_format($inv->subtotal, 0, ',', '.') }}</div>
                        </td>
                        <td class="py-3">
                            <span class="badge rounded-pill px-3 py-1.5 font-bold text-xs uppercase
                                @if($inv->status === 'Paid') bg-emerald-500/10 text-emerald-500
                                @elseif($inv->status === 'Unpaid') bg-amber-500/10 text-amber-500
                                @elseif($inv->status === 'Draft') bg-slate-500/10 text-slate-500
                                @else bg-rose-500/10 text-rose-500
                                @endif">
                                {{ $inv->status }}
                            </span>
                        </td>
                        <td class="py-3 text-sm">
                            {{ $inv->due_date ? $inv->due_date->format('d M Y') : '-' }}
                        </td>
                        <td class="py-3 text-end pe-4">
                            <div class="d-flex justify-content-end gap-1.5">
                                @can('invoice.view')
                                <a href="{{ route('admin.invoices.show', $inv) }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg p-1.5" title="Detail Invoice">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                                @endcan

                                @can('invoice.edit')
                                <a href="{{ route('admin.invoices.edit', $inv) }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg p-1.5" title="Edit">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </a>
                                @endcan

                                @can('invoice.delete')
                                <form action="{{ route('admin.invoices.destroy', $inv) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus invoice ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-lg p-1.5" title="Hapus">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <i data-lucide="inbox" class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3 mx-auto"></i>
                            <h3 class="h5 font-bold text-slate-700 dark:text-slate-300">Tidak Ada Invoice</h3>
                            <p class="text-muted dark:text-slate-500 mb-0">Belum ada tagihan terbit atau kecocokan filter.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div class="mt-4">
        {{ $invoices->links() }}
    </div>
</div>
@endsection
