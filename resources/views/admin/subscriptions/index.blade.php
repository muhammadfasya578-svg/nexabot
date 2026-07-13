@extends('layouts.admin')

@section('title', 'Subscriptions')

@section('content')
<div class="container-fluid py-4">
    {{-- Header --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Subscriptions</h1>
            <p class="text-muted dark:text-slate-400 mb-0">Kelola status aktif, jatuh tempo, dan perpanjangan langganan client.</p>
        </div>
        <div class="d-flex gap-2 w-100 w-sm-auto">
            @can('subscription.create')
            <a href="{{ route('admin.subscriptions.create') }}" class="btn btn-emerald d-flex align-items-center gap-2 font-bold px-3 py-2 rounded-xl">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah Langganan
            </a>
            @endcan

            <div class="dropdown">
                <button class="btn btn-outline-slate dark:btn-outline-slate-700 dropdown-toggle font-bold d-flex align-items-center gap-1.5 rounded-xl py-2" type="button" data-bs-toggle="dropdown">
                    <i data-lucide="download" class="w-4 h-4"></i> Export
                </button>
                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm rounded-xl">
                    <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.subscriptions.export', ['format' => 'csv']) }}"><i data-lucide="file-text" class="w-4 h-4"></i> Export CSV</a></li>
                    <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.subscriptions.export', ['format' => 'excel']) }}"><i data-lucide="sheet" class="w-4 h-4"></i> Export Excel</a></li>
                    <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.subscriptions.export', ['format' => 'pdf']) }}" target="_blank"><i data-lucide="file" class="w-4 h-4"></i> Print / PDF</a></li>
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
            <form action="{{ route('admin.subscriptions.index') }}" method="GET" class="row g-3">
                <div class="col-md-3">
                    <div class="input-group">
                        <span class="input-group-text dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-start-xl"><i data-lucide="search" class="w-4 h-4 text-slate-400"></i></span>
                        <input type="text" class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-end-xl py-2" name="search" value="{{ request('search') }}" placeholder="Cari client, owner, email...">
                    </div>
                </div>

                <div class="col-md-2">
                    <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2" name="status">
                        <option value="">Semua Status</option>
                        <option value="Trial" {{ request('status') === 'Trial' ? 'selected' : '' }}>Trial</option>
                        <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
                        <option value="Expired" {{ request('status') === 'Expired' ? 'selected' : '' }}>Expired</option>
                        <option value="Cancelled" {{ request('status') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                        <option value="Suspended" {{ request('status') === 'Suspended' ? 'selected' : '' }}>Suspended</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <select class="form-select dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl py-2" name="plan">
                        <option value="">Semua Paket</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" {{ request('plan') == $plan->id ? 'selected' : '' }}>{{ $plan->name }}</option>
                        @endforeach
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
                    <button type="submit" class="btn btn-slate dark:btn-slate-700 w-100 py-2 rounded-xl font-bold">
                        Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Subscriptions Table --}}
    <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 dark:text-slate-200">
                <thead class="bg-slate-50 dark:bg-slate-900/50 text-slate-500 font-bold border-bottom">
                    <tr>
                        <th class="ps-4 py-3">Client</th>
                        <th class="py-3">Paket</th>
                        <th class="py-3">Mulai</th>
                        <th class="py-3">Berakhir</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-center">Auto Renew</th>
                        <th class="py-3 text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($subscriptions as $sub)
                    <tr>
                        <td class="ps-4 py-3">
                            <div class="d-flex align-items-center gap-3">
                                @if($sub->client && $sub->client->company_logo)
                                    <img src="{{ asset('storage/' . $sub->client->company_logo) }}" class="w-10 h-10 rounded-xl object-cover bg-slate-50 dark:bg-slate-950 p-1" alt="{{ $sub->client->company_name }}">
                                @else
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-900 d-flex align-items-center justify-content-center text-slate-500 font-bold">
                                        {{ substr($sub->client->company_name ?? 'C', 0, 1) }}
                                    </div>
                                @endif
                                <div>
                                    <div class="font-extrabold text-slate-800 dark:text-slate-100">{{ $sub->client->company_name ?? 'Deleted Client' }}</div>
                                    <div class="text-xs text-muted dark:text-slate-400">{{ $sub->client->owner_name ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3">
                            <div>
                                <span class="font-bold text-slate-800 dark:text-slate-200">{{ $sub->plan->name ?? 'Custom Package' }}</span>
                                <div class="text-xs text-emerald-500 font-semibold">Rp{{ number_format($sub->plan->price ?? 0, 0, ',', '.') }} / {{ $sub->plan->billing_cycle ?? 'monthly' }}</div>
                            </div>
                        </td>
                        <td class="py-3 text-sm">
                            {{ $sub->start_date ? $sub->start_date->format('d M Y') : '-' }}
                        </td>
                        <td class="py-3 text-sm">
                            {{ $sub->end_date ? $sub->end_date->format('d M Y') : '-' }}
                        </td>
                        <td class="py-3">
                            <span class="badge rounded-pill px-3 py-1.5 font-bold text-xs uppercase
                                @if($sub->status === 'Active') bg-emerald-500/10 text-emerald-500
                                @elseif($sub->status === 'Trial') bg-blue-500/10 text-blue-500
                                @elseif($sub->status === 'Suspended') bg-amber-500/10 text-amber-500
                                @else bg-rose-500/10 text-rose-500
                                @endif">
                                {{ $sub->status }}
                            </span>
                        </td>
                        <td class="py-3 text-center">
                            @if($sub->auto_renew)
                                <span class="text-emerald-500 font-extrabold text-sm"><i data-lucide="check" class="w-4 h-4 d-inline-block"></i> Aktif</span>
                            @else
                                <span class="text-slate-400 text-sm"><i data-lucide="minus" class="w-4 h-4 d-inline-block"></i> Nonaktif</span>
                            @endif
                        </td>
                        <td class="py-3 text-end pe-4">
                            <div class="d-flex justify-content-end gap-1.5">
                                @can('subscription.view')
                                <a href="{{ route('admin.subscriptions.show', $sub) }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg p-1.5" title="Lihat Detail">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                                @endcan

                                @can('subscription.edit')
                                <a href="{{ route('admin.subscriptions.edit', $sub) }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg p-1.5" title="Edit">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </a>

                                @if($sub->status !== 'Suspended')
                                <button type="button" class="btn btn-outline-warning btn-sm rounded-lg p-1.5" data-bs-toggle="modal" data-bs-target="#suspendModal{{ $sub->id }}" title="Tangguhkan (Suspend)">
                                    <i data-lucide="pause-circle" class="w-4 h-4"></i>
                                </button>
                                @else
                                <form action="{{ route('admin.subscriptions.activate', $sub) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm rounded-lg p-1.5" title="Aktifkan Kembali">
                                        <i data-lucide="play-circle" class="w-4 h-4"></i>
                                    </button>
                                </form>
                                @endif
                                @endcan

                                @can('subscription.delete')
                                <form action="{{ route('admin.subscriptions.destroy', $sub) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus subscription ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-lg p-1.5" title="Hapus">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                                @endcan
                            </div>

                            {{-- Suspend Modal --}}
                            @can('subscription.edit')
                            <div class="modal fade" id="suspendModal{{ $sub->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow dark:bg-slate-800 rounded-xl text-start">
                                        <div class="modal-header border-bottom dark:border-slate-700">
                                            <h5 class="modal-title font-extrabold text-slate-800 dark:text-slate-100">Tangguhkan Langganan Client</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form action="{{ route('admin.subscriptions.suspend', $sub) }}" method="POST">
                                            @csrf
                                            <div class="modal-body p-4">
                                                <div class="mb-3">
                                                    <label for="reason" class="form-label font-bold text-slate-700 dark:text-slate-300">Alasan Penangguhan <span class="text-rose-500">*</span></label>
                                                    <textarea class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl" name="reason" rows="3" placeholder="Masukkan alasan seperti: Pembayaran overdue, Pelanggaran TOS, dll..." required></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer border-top dark:border-slate-700">
                                                <button type="button" class="btn btn-outline-slate dark:btn-outline-slate-700 font-bold rounded-xl" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-warning text-white font-bold rounded-xl px-4">Tangguhkan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <i data-lucide="inbox" class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3 mx-auto"></i>
                            <h3 class="h5 font-bold text-slate-700 dark:text-slate-300">Tidak Ada Data Subscriptions</h3>
                            <p class="text-muted dark:text-slate-500 mb-0">Sesuaikan filter atau tambahkan data langganan baru.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div class="mt-4">
        {{ $subscriptions->links() }}
    </div>
</div>
@endsection
