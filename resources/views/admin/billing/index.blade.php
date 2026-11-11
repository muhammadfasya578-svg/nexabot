@extends('layouts.admin')

@section('title', 'Admin Billing & Transaksi')

@section('content')
<div class="space-y-6 animate-fadeIn">
    
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Billing & Transaksi</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Verifikasi transfer manual, pantau status transaksi otomatis DOKU, dan atur billing pengguna.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 dark:bg-emerald-950/20 dark:border-emerald-900/50 p-4 text-xs font-bold text-emerald-700 dark:text-emerald-450 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-2xl border border-rose-100 bg-rose-50 dark:bg-rose-950/20 dark:border-rose-900/50 p-4 text-xs font-bold text-rose-700 dark:text-rose-450 shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    @if(session('info'))
        <div class="rounded-2xl border border-blue-100 bg-blue-50 dark:bg-blue-950/20 dark:border-blue-900/50 p-4 text-xs font-bold text-blue-700 dark:text-blue-450 shadow-sm">
            {{ session('info') }}
        </div>
    @endif

    {{-- Filters & Search --}}
    <div class="rounded-3xl bg-white dark:bg-slate-900 p-5 border border-slate-100 dark:border-slate-800/80 shadow-sm">
        <form action="{{ route('admin.billing.index') }}" method="GET" class="flex flex-wrap items-center gap-3 w-full">
            <input type="hidden" name="type" value="{{ $type }}" />
            <div class="flex-1 min-w-[240px]">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari invoice, referensi, nama atau email..."
                    class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 dark:focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:focus:ring-emerald-500 text-slate-800 dark:text-slate-100 placeholder-slate-400" />
            </div>
            <div>
                <select name="status" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-2.5 text-xs font-bold outline-none focus:border-emerald-500 text-slate-700 dark:text-slate-300">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Expired</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-emerald rounded-2xl px-5 py-2.5 text-xs font-bold transition shadow-sm cursor-pointer">Filter & Cari</button>
                @if($search || $status)
                    <a href="{{ route('admin.billing.index', ['type' => $type]) }}" class="btn btn-outline-slate rounded-2xl px-5 py-2.5 text-xs font-bold transition">Reset</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabs --}}
    <div class="flex gap-2 border-b border-slate-100 dark:border-slate-800/80 pb-1.5">
        <a href="{{ route('admin.billing.index', ['type' => 'platform', 'status' => $status, 'search' => $search]) }}" 
           class="px-4 py-2 text-xs font-bold rounded-xl transition {{ $type === 'platform' ? 'bg-slate-900 text-white dark:bg-slate-800' : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800/50' }}">
            Subscription Platform
        </a>
        <a href="{{ route('admin.billing.index', ['type' => 'ai', 'status' => $status, 'search' => $search]) }}" 
           class="px-4 py-2 text-xs font-bold rounded-xl transition {{ $type === 'ai' ? 'bg-slate-900 text-white dark:bg-slate-800' : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800/50' }}">
            AI Subscription
        </a>
    </div>

    {{-- Transactions Table --}}
    <div class="overflow-hidden rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 shadow-sm">
        <table class="w-full min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-sm">
            <thead class="bg-slate-50/50 dark:bg-slate-900/50 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-extrabold">
                <tr>
                    <th class="px-6 py-4">Pengguna & Paket</th>
                    <th class="px-6 py-4">Invoice / Ref</th>
                    <th class="px-6 py-4">Nominal</th>
                    <th class="px-6 py-4">Metode</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Tanggal dibuat</th>
                    <th class="px-6 py-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($transactions as $tx)
                    <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-850/30 transition">
                        <td class="px-6 py-4">
                            <div class="text-[9px] font-extrabold text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-1">ID: #{{ $tx->user->id ?? '-' }}</div>
                            <div class="font-bold text-slate-800 dark:text-slate-200">{{ $tx->user->name ?? 'User Terhapus' }}</div>
                            <div class="text-[11px] text-slate-455 dark:text-slate-500 mt-0.5">{{ $tx->user->email ?? '-' }}</div>
                            @if(!empty($tx->user->phone))
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 font-medium flex items-center gap-1">
                                    <i data-lucide="phone" class="w-3 h-3 text-slate-400"></i> {{ $tx->user->phone }}
                                </div>
                            @endif
                            <div class="mt-2 inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[9px] font-extrabold text-slate-800 dark:text-slate-300 uppercase tracking-wide">
                                {{ $type === 'ai' ? ($tx->aiPlan->name ?? 'Plan Terhapus') : ($tx->package->name ?? 'Paket Terhapus') }}
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-mono text-xs font-bold text-slate-700 dark:text-slate-300">{{ $tx->invoice_number }}</div>
                            @if ($tx->reference)
                                <div class="mt-1 text-[10px] text-slate-400 dark:text-slate-500 font-mono">Ref: {{ $tx->reference }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 font-black text-slate-800 dark:text-slate-200">
                            Rp {{ number_format($tx->amount, 0, ',', '.') }}
                        </td>
                        <td class="px-6 py-4">
                            @if(str_starts_with($tx->payment_method, 'manual_'))
                                <span class="rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-450 px-2.5 py-1 text-[9px] font-extrabold uppercase tracking-wide">
                                    {{ str_replace('manual_', 'MANUAL ', $tx->payment_method) }}
                                </span>
                                @if ($tx->proof_of_payment)
                                    <div class="mt-1.5">
                                        <a href="{{ asset($tx->proof_of_payment) }}" target="_blank" class="inline-flex items-center gap-1 text-[10px] text-emerald-600 dark:text-emerald-450 hover:underline font-bold bg-emerald-50 dark:bg-emerald-950/20 px-2 py-0.5 rounded-lg">
                                            <i data-lucide="image" class="w-3.5 h-3.5"></i> Bukti Transfer
                                        </a>
                                    </div>
                                @else
                                    <div class="mt-1.5 text-[10px] text-slate-400 dark:text-slate-500 font-semibold italic">Belum upload bukti</div>
                                @endif
                            @else
                                <span class="rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400 px-2.5 py-1 text-[9px] font-extrabold uppercase tracking-wide">
                                    {{ str_replace('doku_', 'DOKU ', $tx->payment_method) }}
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($tx->status === 'paid')
                                <span class="px-2.5 py-1 bg-emerald-500/10 text-emerald-600 dark:text-emerald-450 text-[10px] font-extrabold rounded-full">PAID</span>
                            @elseif($tx->status === 'pending')
                                <span class="px-2.5 py-1 bg-amber-500/10 text-amber-600 dark:text-amber-450 text-[10px] font-extrabold rounded-full">PENDING</span>
                            @elseif($tx->status === 'failed')
                                <span class="px-2.5 py-1 bg-rose-500/10 text-rose-600 dark:text-rose-400 text-[10px] font-extrabold rounded-full">FAILED</span>
                            @elseif($tx->status === 'expired')
                                <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-slate-650 dark:text-slate-400 text-[10px] font-extrabold rounded-full">EXPIRED</span>
                            @else
                                <span class="px-2.5 py-1 bg-slate-150 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[10px] font-extrabold rounded-full">{{ strtoupper($tx->status) }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-500 dark:text-slate-400">
                            {{ $tx->created_at->format('d M Y H:i') }}
                            @if($tx->paid_at)
                                <div class="mt-1 text-[10px] text-emerald-500 font-bold">Lunas: {{ $tx->paid_at->format('d M Y H:i') }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            @if($tx->status === 'pending')
                                @php
                                    $confirmRoute = $type === 'ai' 
                                        ? route('admin.billing.ai.confirm', $tx) 
                                        : route('admin.billing.confirm', $tx);
                                @endphp
                                <form action="{{ $confirmRoute }}" method="POST" class="inline-block"
                                    onsubmit="return confirm('Konfirmasi pembayaran manual sebesar Rp {{ number_format($tx->amount, 0, ',', '.') }} untuk invoice {{ $tx->invoice_number }} sebagai LUNAS (PAID)? Tindakan ini akan mengaktifkan paket secara otomatis.');">
                                    @csrf
                                    <button type="submit"
                                        class="btn btn-emerald rounded-xl px-4 py-2 text-xs font-bold transition shadow-sm cursor-pointer">
                                        Konfirmasi Lunas
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400 dark:text-slate-500 font-semibold">Selesai</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">Tidak ada transaksi ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div class="mt-6">
        {{ $transactions->links() }}
    </div>
</div>
@endsection
