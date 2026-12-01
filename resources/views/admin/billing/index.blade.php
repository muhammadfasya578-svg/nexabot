@extends('layouts.admin')

@section('title', 'Admin Billing & Riwayat Transaksi')

@section('content')
@php
    $adminUser = auth('admin')->user();
    $canEditBilling = $adminUser?->can('billing.edit');
    $baseQuery = [
        'type' => $type,
        'search' => $search,
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
    ];
    $tabs = [
        'waiting_verification' => ['label' => 'Menunggu Verifikasi', 'count' => $tabCounts['waiting_verification'] ?? 0],
        'paid' => ['label' => 'Disetujui', 'count' => $tabCounts['paid'] ?? 0],
        'rejected' => ['label' => 'Ditolak', 'count' => $tabCounts['rejected'] ?? 0],
        'expired_cancelled' => ['label' => 'Kedaluwarsa / Dibatalkan', 'count' => $tabCounts['expired_cancelled'] ?? 0],
        'all' => ['label' => 'Semua', 'count' => $tabCounts['all'] ?? 0],
    ];
@endphp
<div class="space-y-6 animate-fadeIn">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="!text-2xl !font-extrabold tracking-tight text-slate-900 dark:text-white !mb-1">Billing &amp; Riwayat Transaksi</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Verifikasi transfer manual dan pantau riwayat pembayaran Platform serta Add-on AI.</p>
        </div>
        @if($adminUser?->can('billing.view'))
            <a href="{{ route('admin.billing.export', request()->query()) }}"
                class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2.5 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition shadow-sm whitespace-nowrap shrink-0">
                <i data-lucide="download" class="w-4 h-4 text-emerald-600"></i>
                <span>Export CSV</span>
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 dark:bg-emerald-950/20 dark:border-emerald-900/50 p-4 text-xs font-bold text-emerald-700 dark:text-emerald-400 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-2xl border border-rose-100 bg-rose-50 dark:bg-rose-950/20 dark:border-rose-900/50 p-4 text-xs font-bold text-rose-700 dark:text-rose-400 shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    @if(session('info'))
        <div class="rounded-2xl border border-blue-100 bg-blue-50 dark:bg-blue-950/20 dark:border-blue-900/50 p-4 text-xs font-bold text-blue-700 dark:text-blue-400 shadow-sm">
            {{ session('info') }}
        </div>
    @endif

    {{-- Summary Cards (real data only) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="rounded-3xl bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800/80 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Subscribe Paket Aktif</p>
            <p class="mt-2 text-2xl font-black text-sky-600 dark:text-sky-400 tabular-nums">{{ number_format($summary['active_platform_subscriptions'] ?? 0) }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Langganan Platform aktif saat ini</p>
        </div>
        <div class="rounded-3xl bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800/80 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Subscribe AI Aktif</p>
            <p class="mt-2 text-2xl font-black text-purple-600 dark:text-purple-400 tabular-nums">{{ number_format($summary['active_ai_subscriptions'] ?? 0) }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Langganan AI Add-on aktif saat ini</p>
        </div>
        <div class="rounded-3xl bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800/80 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Menunggu Verifikasi</p>
            <p class="mt-2 text-2xl font-black text-blue-600 dark:text-blue-400 tabular-nums">{{ number_format($summary['waiting_count']) }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Antrean verifikasi saat ini</p>
        </div>
        <div class="rounded-3xl bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800/80 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Disetujui Paket (Bulan Ini)</p>
            <p class="mt-2 text-2xl font-black text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($summary['approved_platform_amount_this_month'] ?? 0, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Pendapatan Paket Platform disetujui</p>
        </div>
        <div class="rounded-3xl bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800/80 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Disetujui AI Add-on (Bulan Ini)</p>
            <p class="mt-2 text-2xl font-black text-purple-600 dark:text-purple-400 tabular-nums">Rp {{ number_format($summary['approved_ai_amount_this_month'] ?? 0, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Pendapatan AI Add-on disetujui</p>
        </div>
        <div class="rounded-3xl bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800/80 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Ditolak Bulan Ini</p>
            <p class="mt-2 text-2xl font-black text-rose-600 dark:text-rose-400 tabular-nums">{{ number_format($summary['rejected_count_this_month']) }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Transaksi ditolak bulan berjalan</p>
        </div>
    </div>

    {{-- Filters & Search --}}
    <div class="rounded-3xl bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800/80 shadow-sm">
        <form action="{{ route('admin.billing.index') }}" method="GET" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="status" value="{{ $status }}" />
            <div class="flex-1 min-w-[220px]">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Pencarian</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari invoice, referensi, nama atau email..."
                    class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100 placeholder-slate-400" />
            </div>
            <div class="w-full sm:w-36 shrink-0">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Jenis</label>
                <select name="type" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-3.5 py-2.5 text-xs font-bold outline-none focus:border-emerald-500 text-slate-700 dark:text-slate-300">
                    <option value="all" {{ $type === 'all' ? 'selected' : '' }}>Semua Jenis</option>
                    <option value="platform" {{ $type === 'platform' ? 'selected' : '' }}>Platform</option>
                    <option value="ai" {{ $type === 'ai' ? 'selected' : '' }}>AI Add-on</option>
                </select>
            </div>
            <div class="w-full sm:w-40 shrink-0">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}"
                    class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-3.5 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-700 dark:text-slate-300" />
            </div>
            <div class="w-full sm:w-40 shrink-0">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" value="{{ $dateTo }}"
                    class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-3.5 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-700 dark:text-slate-300" />
            </div>
            <div class="flex gap-2 shrink-0">
                <button type="submit" class="btn btn-emerald rounded-2xl px-5 py-2.5 text-xs font-bold transition shadow-sm cursor-pointer whitespace-nowrap">Filter</button>
                @if($search || $type !== 'all' || $dateFrom || $dateTo)
                    <a href="{{ route('admin.billing.index', ['status' => $status]) }}" class="btn btn-outline-slate rounded-2xl px-4 py-2.5 text-xs font-bold transition whitespace-nowrap">Reset</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Status Tabs with Counts --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-100 dark:border-slate-800/80 pb-2">
        @foreach($tabs as $tabKey => $tab)
            <a href="{{ route('admin.billing.index', array_merge($baseQuery, ['status' => $tabKey])) }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-bold rounded-xl transition whitespace-nowrap {{ $status === $tabKey ? 'bg-slate-900 text-white dark:bg-slate-800' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800/50' }}">
                <span>{{ $tab['label'] }}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums {{ $status === $tabKey ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                    {{ $tab['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- Unified Transactions Table --}}
    <div class="overflow-hidden rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                <thead class="bg-slate-50/70 dark:bg-slate-900/50 text-left text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400 font-extrabold">
                    <tr>
                        <th class="pl-5 pr-3 py-3.5 whitespace-nowrap">Tanggal</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Invoice / Jenis</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">User / Workspace</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Paket</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Nominal</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Status</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Verifikasi &amp; Bukti</th>
                        <th class="pl-3 pr-5 py-3.5 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($transactions as $item)
                        @php
                            $tx = $item['model'];
                            $itemKind = $item['kind'];
                        @endphp
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition align-middle">
                            <td class="pl-5 pr-3 py-3.5 whitespace-nowrap text-xs text-slate-600 dark:text-slate-400 tabular-nums">
                                <div class="font-semibold text-slate-700 dark:text-slate-300">{{ $item['created_at']?->format('d M Y') ?? '-' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $item['created_at']?->format('H:i') ?? '' }}</div>
                            </td>
                            <td class="px-3 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide {{ $itemKind === 'ai' ? 'bg-purple-500/10 text-purple-700 dark:text-purple-400' : 'bg-sky-500/10 text-sky-700 dark:text-sky-400' }}">
                                        {{ $itemKind === 'ai' ? 'AI Add-on' : 'Platform' }}
                                    </span>
                                </div>
                                <div class="mt-1 font-mono text-[11px] font-bold text-slate-800 dark:text-slate-200">{{ $item['invoice_number'] }}</div>
                                @if($item['reference'])
                                    <div class="mt-0.5 text-[10px] text-slate-400 font-mono truncate max-w-[160px]" title="{{ $item['reference'] }}">Ref: {{ $item['reference'] }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 max-w-[180px]">
                                <div class="font-bold text-slate-800 dark:text-slate-200 truncate" title="{{ $item['user_name'] }}">{{ $item['user_name'] }}</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate" title="{{ $item['user_email'] }}">{{ $item['user_email'] }}</div>
                                @if($item['workspace_name'])
                                    <div class="mt-0.5 text-[10px] text-slate-400 font-medium truncate" title="{{ $item['workspace_name'] }}">WS: {{ $item['workspace_name'] }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[10px] font-extrabold text-slate-700 dark:text-slate-300 uppercase tracking-wide">
                                    {{ $item['package_name'] }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 whitespace-nowrap tabular-nums">
                                <div class="font-extrabold text-slate-900 dark:text-slate-100">Rp {{ number_format($item['amount'], 0, ',', '.') }}</div>
                                @if(!is_null($item['package_price']))
                                    <div class="mt-0.5 text-[10px] text-slate-400 font-medium">Harga: Rp {{ number_format($item['package_price'], 0, ',', '.') }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 whitespace-nowrap">
                                @if($item['status'] === 'paid')
                                    <span class="inline-flex items-center px-2.5 py-1 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 text-[10px] font-extrabold rounded-full">PAID</span>
                                @elseif($item['status'] === 'waiting_verification')
                                    <span class="inline-flex items-center px-2.5 py-1 bg-blue-500/10 text-blue-700 dark:text-blue-400 text-[10px] font-extrabold rounded-full">WAITING VERIFICATION</span>
                                @elseif($item['status'] === 'pending')
                                    <span class="inline-flex items-center px-2.5 py-1 bg-amber-500/10 text-amber-700 dark:text-amber-400 text-[10px] font-extrabold rounded-full">PENDING</span>
                                @elseif($item['status'] === 'rejected')
                                    <span class="inline-flex items-center px-2.5 py-1 bg-rose-500/10 text-rose-700 dark:text-rose-400 text-[10px] font-extrabold rounded-full">REJECTED</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 text-[10px] font-extrabold rounded-full">{{ strtoupper($item['status']) }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 max-w-[170px] text-xs">
                                @if($item['verifier_name'])
                                    <div class="font-semibold text-slate-700 dark:text-slate-200 truncate" title="{{ $item['verifier_name'] }}">Oleh: {{ $item['verifier_name'] }}</div>
                                @endif
                                @if($item['verified_at'])
                                    <div class="text-[10px] text-slate-400 tabular-nums">{{ $item['verified_at']->format('d M Y H:i') }}</div>
                                @endif
                                @if($item['reject_reason'])
                                    <div class="mt-0.5 text-[10px] text-rose-600 truncate" title="{{ $item['reject_reason'] }}">Alasan: {{ $item['reject_reason'] }}</div>
                                @endif
                                @if($item['proof_of_payment'])
                                    <div class="mt-1">
                                        <a href="{{ route('admin.billing.proof', ['type' => $itemKind, 'invoice' => $item['invoice_number']]) }}" target="_blank"
                                            class="inline-flex items-center gap-1 text-[11px] text-emerald-700 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 font-bold bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/60 dark:border-emerald-800/50 px-2 py-0.5 rounded-lg transition whitespace-nowrap">
                                            <i data-lucide="image" class="w-3 h-3 shrink-0"></i>
                                            <span>Lihat Bukti</span>
                                        </a>
                                    </div>
                                @else
                                    <div class="mt-0.5 text-[11px] text-slate-400 italic">Tanpa bukti</div>
                                @endif
                            </td>
                            <td class="pl-3 pr-5 py-3.5 text-right whitespace-nowrap" x-data="{ rejecting: false }">
                                @if($item['status'] === 'waiting_verification' && $canEditBilling)
                                    @php
                                        $confirmRoute = $itemKind === 'ai'
                                            ? route('admin.billing.ai.confirm', $tx)
                                            : route('admin.billing.confirm', $tx);
                                        $rejectRoute = $itemKind === 'ai'
                                            ? route('admin.billing.ai.reject', $tx)
                                            : route('admin.billing.reject', $tx);
                                    @endphp
                                    <div class="flex items-center justify-end gap-2" x-show="!rejecting">
                                        <form action="{{ $confirmRoute }}" method="POST" class="inline-block"
                                            onsubmit="return confirm('Setujui pembayaran Rp {{ number_format($item['amount'], 0, ',', '.') }} untuk invoice {{ $item['invoice_number'] }}?');">
                                            @csrf
                                            <button type="submit"
                                                class="btn btn-emerald rounded-xl px-3.5 py-1.5 text-xs font-bold transition shadow-sm cursor-pointer whitespace-nowrap">
                                                Setujui
                                            </button>
                                        </form>
                                        <button type="button" @click="rejecting = true"
                                            class="rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 px-3.5 py-1.5 text-xs font-bold transition cursor-pointer whitespace-nowrap">
                                            Tolak
                                        </button>
                                    </div>
                                    <form action="{{ $rejectRoute }}" method="POST" x-show="rejecting" x-cloak class="flex flex-col items-end gap-1.5 min-w-[200px]">
                                        @csrf
                                        <input type="text" name="reject_reason" required placeholder="Alasan tolak..."
                                            class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-1.5 text-xs text-slate-700 dark:text-slate-200 outline-none focus:border-rose-500" />
                                        <div class="flex items-center gap-1.5">
                                            <button type="button" @click="rejecting = false"
                                                class="rounded-lg px-2.5 py-1 text-[11px] font-semibold text-slate-500 hover:bg-slate-100 cursor-pointer">
                                                Batal
                                            </button>
                                            <button type="submit"
                                                class="rounded-lg bg-rose-600 hover:bg-rose-700 text-white px-3 py-1 text-[11px] font-bold transition cursor-pointer">
                                                Konfirmasi Tolak
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400 dark:text-slate-500 font-semibold">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">Tidak ada transaksi ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $transactions->links() }}
    </div>
</div>
@endsection
