@extends('layouts.admin')

@section('title', 'Subscription Details')

@section('content')
<div class="container-fluid py-4" x-data="{ activeTab: 'overview' }">
    {{-- Back Link --}}
    <div class="mb-4 d-flex justify-content-between align-items-center">
        <div>
            <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg d-inline-flex align-items-center gap-1.5 font-bold mb-3">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Daftar Langganan
            </a>
            <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Detail Langganan client</h1>
        </div>
        <div class="d-flex gap-2">
            @if($subscription->status !== 'Suspended')
                <button type="button" class="btn btn-outline-warning font-bold rounded-xl px-3 py-2" data-bs-toggle="modal" data-bs-target="#suspendModal">
                    <i data-lucide="pause-circle" class="w-4 h-4 me-1 d-inline-block"></i> Suspend
                </button>
            @else
                <form action="{{ route('admin.subscriptions.activate', $subscription) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-success font-bold rounded-xl px-3 py-2">
                        <i data-lucide="play-circle" class="w-4 h-4 me-1 d-inline-block"></i> Aktifkan
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.subscriptions.edit', $subscription) }}" class="btn btn-slate dark:btn-slate-700 font-bold rounded-xl px-3 py-2">
                <i data-lucide="edit-2" class="w-4 h-4 me-1 d-inline-block"></i> Edit
            </a>
        </div>
    </div>

    {{-- Info Card Header --}}
    <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center g-3">
                <div class="col-md-auto">
                    @if($subscription->client && $subscription->client->company_logo)
                        <img src="{{ asset('storage/' . $subscription->client->company_logo) }}" class="w-16 h-16 rounded-2xl object-cover bg-slate-50 dark:bg-slate-900 p-2" alt="Company Logo">
                    @else
                        <div class="w-16 h-16 rounded-2xl bg-emerald-500/10 text-emerald-500 d-flex align-items-center justify-content-center font-extrabold text-2xl">
                            {{ substr($subscription->client->company_name ?? 'C', 0, 1) }}
                        </div>
                    @endif
                </div>
                <div class="col">
                    <h2 class="h4 font-extrabold text-slate-800 dark:text-slate-100 mb-1">{{ $subscription->client->company_name ?? 'Deleted Client' }}</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mb-0 d-flex flex-wrap align-items-center gap-x-3 gap-y-1">
                        <span><i data-lucide="user" class="w-4 h-4 d-inline text-slate-400 me-1"></i>{{ $subscription->client->owner_name ?? '-' }}</span>
                        <span><i data-lucide="mail" class="w-4 h-4 d-inline text-slate-400 me-1"></i>{{ $subscription->client->email ?? '-' }}</span>
                        <span><i data-lucide="phone" class="w-4 h-4 d-inline text-slate-400 me-1"></i>{{ $subscription->client->phone ?? '-' }}</span>
                    </p>
                </div>
                <div class="col-md-auto text-md-end">
                    <span class="badge rounded-pill px-3 py-1.5 font-bold text-xs uppercase d-inline-block mb-2
                        @if($subscription->status === 'Active') bg-emerald-500/10 text-emerald-500
                        @elseif($subscription->status === 'Trial') bg-blue-500/10 text-blue-500
                        @elseif($subscription->status === 'Suspended') bg-amber-500/10 text-amber-500
                        @else bg-rose-500/10 text-rose-500
                        @endif">
                        {{ $subscription->status }}
                    </span>
                    <div class="text-xs text-muted dark:text-slate-400">Jatuh tempo: <strong>{{ $subscription->end_date ? $subscription->end_date->format('d M Y') : '-' }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabs Navigation --}}
    <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl mb-4 overflow-hidden">
        <div class="border-bottom dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/20 px-4">
            <ul class="nav nav-tabs border-0 flex-nowrap overflow-x-auto gap-4">
                <li class="nav-item">
                    <button class="nav-link border-0 px-1 py-3 font-bold text-sm bg-transparent position-relative transition" 
                            :class="activeTab === 'overview' ? 'text-emerald-500 active' : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-300'"
                            @click="activeTab = 'overview'">
                        Overview
                        <div x-show="activeTab === 'overview'" class="position-absolute bottom-0 start-0 w-100 bg-emerald-500" style="height: 2px;"></div>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link border-0 px-1 py-3 font-bold text-sm bg-transparent position-relative transition"
                            :class="activeTab === 'invoices' ? 'text-emerald-500 active' : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-300'"
                            @click="activeTab = 'invoices'">
                        Invoices
                        <div x-show="activeTab === 'invoices'" class="position-absolute bottom-0 start-0 w-100 bg-emerald-500" style="height: 2px;"></div>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link border-0 px-1 py-3 font-bold text-sm bg-transparent position-relative transition"
                            :class="activeTab === 'payments' ? 'text-emerald-500 active' : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-300'"
                            @click="activeTab = 'payments'">
                        Payments
                        <div x-show="activeTab === 'payments'" class="position-absolute bottom-0 start-0 w-100 bg-emerald-500" style="height: 2px;"></div>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link border-0 px-1 py-3 font-bold text-sm bg-transparent position-relative transition"
                            :class="activeTab === 'activity' ? 'text-emerald-500 active' : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-300'"
                            @click="activeTab = 'activity'">
                        Activity Log
                        <div x-show="activeTab === 'activity'" class="position-absolute bottom-0 start-0 w-100 bg-emerald-500" style="height: 2px;"></div>
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-4">
            {{-- Overview Tab --}}
            <div x-show="activeTab === 'overview'" class="space-y-6">
                <div class="row g-4">
                    {{-- Plan info --}}
                    <div class="col-md-6">
                        <h3 class="h6 font-extrabold text-slate-800 dark:text-slate-100 uppercase tracking-wider mb-3">Rincian Paket</h3>
                        <div class="p-4 bg-slate-50 dark:bg-slate-900 rounded-xl">
                            <table class="table table-borderless table-sm mb-0 align-middle">
                                <tbody>
                                    <tr>
                                        <td class="text-slate-500 py-2">Nama Paket</td>
                                        <td class="font-extrabold text-slate-800 dark:text-slate-200 py-2">{{ $subscription->plan->name ?? 'Custom' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-slate-500 py-2">Harga Paket</td>
                                        <td class="font-bold text-emerald-500 py-2">Rp{{ number_format($subscription->plan->price ?? 0, 0, ',', '.') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-slate-500 py-2">Siklus Tagihan</td>
                                        <td class="text-slate-800 dark:text-slate-200 py-2 uppercase font-semibold text-xs">{{ $subscription->plan->billing_cycle ?? 'monthly' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-slate-500 py-2">Masa Aktif</td>
                                        <td class="text-slate-800 dark:text-slate-200 py-2">
                                            {{ $subscription->start_date ? $subscription->start_date->format('d M Y') : '-' }} s/d 
                                            {{ $subscription->end_date ? $subscription->end_date->format('d M Y') : '-' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-slate-500 py-2">Auto Renew</td>
                                        <td class="py-2">
                                            <span class="badge {{ $subscription->auto_renew ? 'bg-emerald-500/10 text-emerald-500' : 'bg-slate-500/10 text-slate-500' }} font-bold text-xs">
                                                {{ $subscription->auto_renew ? 'YA' : 'TIDAK' }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Resource limits --}}
                    <div class="col-md-6">
                        <h3 class="h6 font-extrabold text-slate-800 dark:text-slate-100 uppercase tracking-wider mb-3">Batasan Kapasitas (Plan Limits)</h3>
                        <div class="p-4 bg-slate-50 dark:bg-slate-900 rounded-xl space-y-3">
                            <div>
                                <div class="d-flex justify-content-between text-sm mb-1.5">
                                    <span class="text-slate-500">WhatsApp Devices</span>
                                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $subscription->plan->max_whatsapp_device ?? 0 }} Device JID</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-emerald-500" role="progressbar" style="width: 50%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between text-sm mb-1.5">
                                    <span class="text-slate-500">CS Admin / Users</span>
                                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $subscription->plan->max_user ?? 0 }} Admin</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-emerald-500" role="progressbar" style="width: 30%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between text-sm mb-1.5">
                                    <span class="text-slate-500">AI Request Kuota</span>
                                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ number_format($subscription->plan->max_ai_request ?? 0, 0, ',', '.') }} token</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-emerald-500" role="progressbar" style="width: 15%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Invoices Tab --}}
            <div x-show="activeTab === 'invoices'">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 dark:text-slate-200">
                        <thead class="bg-slate-50 dark:bg-slate-900/50 text-slate-500 font-bold border-bottom">
                            <tr>
                                <th>No. Invoice</th>
                                <th>Total Tagihan</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @forelse($invoices as $inv)
                            <tr>
                                <td class="font-bold text-slate-800 dark:text-slate-100">{{ $inv->invoice_number }}</td>
                                <td class="font-extrabold text-slate-800 dark:text-slate-100">Rp{{ number_format($inv->total, 0, ',', '.') }}</td>
                                <td class="text-sm">{{ $inv->due_date ? $inv->due_date->format('d M Y') : '-' }}</td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-1 font-bold text-xs uppercase
                                        @if($inv->status === 'Paid') bg-emerald-500/10 text-emerald-500
                                        @elseif($inv->status === 'Unpaid') bg-amber-500/10 text-amber-500
                                        @else bg-rose-500/10 text-rose-500
                                        @endif">
                                        {{ $inv->status }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.invoices.show', $inv) }}" class="btn btn-outline-slate dark:btn-outline-slate-700 btn-sm rounded-lg p-1.5" title="Lihat">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-slate-400">Tidak ada invoice untuk subscription ini.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Payments Tab --}}
            <div x-show="activeTab === 'payments'">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 dark:text-slate-200">
                        <thead class="bg-slate-50 dark:bg-slate-900/50 text-slate-500 font-bold border-bottom">
                            <tr>
                                <th>ID Transaksi</th>
                                <th>Invoice</th>
                                <th>Metode</th>
                                <th>Jumlah</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @php $hasPayments = false; @endphp
                            @foreach($invoices as $inv)
                                @foreach($inv->payments as $pay)
                                @php $hasPayments = true; @endphp
                                <tr>
                                    <td class="font-bold text-slate-800 dark:text-slate-100">{{ $pay->transaction_id ?? '-' }}</td>
                                    <td>{{ $inv->invoice_number }}</td>
                                    <td>{{ $pay->payment_method }}</td>
                                    <td class="font-extrabold text-slate-800 dark:text-slate-100">Rp{{ number_format($pay->amount, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="badge rounded-pill px-3 py-1 font-bold text-xs uppercase
                                            @if($pay->status === 'Success') bg-emerald-500/10 text-emerald-500
                                            @elseif($pay->status === 'Pending') bg-amber-500/10 text-amber-500
                                            @else bg-rose-500/10 text-rose-500
                                            @endif">
                                            {{ $pay->status }}
                                        </span>
                                    </td>
                                    <td class="text-sm">{{ $pay->paid_at ? $pay->paid_at->format('d M Y H:i') : '-' }}</td>
                                </tr>
                                @endforeach
                            @endforeach
                            @if(!$hasPayments)
                            <tr>
                                <td colspan="6" class="text-center py-4 text-slate-400">Tidak ada riwayat pembayaran yang tercatat.</td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Activity Tab --}}
            <div x-show="activeTab === 'activity'">
                <div class="relative border-start border-slate-200 dark:border-slate-700 ms-3 space-y-6 py-2">
                    @forelse($activities as $act)
                    <div class="relative ps-6">
                        <div class="absolute start-0 top-1.5 w-3 h-3 rounded-full bg-emerald-500 transform -translate-x-1.5"></div>
                        <div class="text-sm font-extrabold text-slate-800 dark:text-slate-100">{{ $act->action }}</div>
                        <div class="text-xs text-muted dark:text-slate-400 mb-1">{{ $act->created_at->format('d M Y - H:i') }}</div>
                        @if($act->changes)
                            <div class="text-xs p-2 bg-slate-50 dark:bg-slate-900 rounded-lg max-w-lg mt-1 font-mono text-slate-600 dark:text-slate-400">
                                @foreach($act->changes as $k => $v)
                                    <div>{{ $k }}: {{ is_array($v) ? json_encode($v) : $v }}</div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @empty
                    <div class="ps-6 text-slate-400 text-sm">Belum ada riwayat aktivitas.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Suspend Modal --}}
<div class="modal fade" id="suspendModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow dark:bg-slate-800 rounded-xl">
            <div class="modal-header border-bottom dark:border-slate-700">
                <h5 class="modal-title font-extrabold text-slate-800 dark:text-slate-100">Tangguhkan Langganan Client</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.subscriptions.suspend', $subscription) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="reason" class="form-label font-bold text-slate-700 dark:text-slate-300">Alasan Penangguhan <span class="text-rose-500">*</span></label>
                        <textarea class="form-control dark:bg-slate-900 dark:border-slate-700 dark:text-white rounded-xl" name="reason" rows="3" placeholder="Contoh: Pembayaran invoice terlambat, dll..." required></textarea>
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
@endsection
