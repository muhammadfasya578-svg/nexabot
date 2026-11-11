@extends('layouts.client')

@section('title', 'Riwayat Tagihan')
@section('page_title', 'Riwayat Tagihan & Invoice')

@section('content')
<div class="space-y-6">

    {{-- Billing metrics --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="glass-panel p-6 rounded-3xl border-l-4 border-l-emerald-500">
            <span class="text-[10px] text-slate-500 uppercase font-extrabold tracking-wider block">Total Tagihan Terbayar</span>
            <span class="text-2xl font-extrabold text-slate-900 dark:text-white block mt-1">
                Rp {{ number_format($totalPaid, 0, ',', '.') }}
            </span>
        </div>
        
        <div class="glass-panel p-6 rounded-3xl border-l-4 border-l-amber-500">
            <span class="text-[10px] text-slate-500 uppercase font-extrabold tracking-wider block">Tagihan Belum Dibayar</span>
            <span class="text-2xl font-extrabold text-slate-900 dark:text-white block mt-1">
                Rp {{ number_format($totalUnpaid, 0, ',', '.') }}
            </span>
        </div>
    </div>

    {{-- Invoices Table --}}
    <div class="glass-panel p-6 rounded-3xl">
        <div class="flex items-center justify-between mb-6">
            <h4 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Semua Invoice</h4>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                        <th class="py-3.5 font-bold">Nomor Invoice</th>
                        <th class="py-3.5 font-bold">Deskripsi Layanan</th>
                        <th class="py-3.5 font-bold">Tanggal Dibuat</th>
                        <th class="py-3.5 font-bold">Jatuh Tempo</th>
                        <th class="py-3.5 font-bold">Total Biaya</th>
                        <th class="py-3.5 font-bold text-center">Status</th>
                        <th class="py-3.5 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                        <tr class="border-b border-slate-50 dark:border-slate-850 hover:bg-slate-50/50 dark:hover:bg-slate-850/30 transition">
                            <td class="py-3.5 font-extrabold text-slate-950 dark:text-white">#{{ $inv->invoice_number }}</td>
                            <td class="py-3.5 text-slate-650 dark:text-slate-300">
                                {{ $inv->subscription && $inv->subscription->package ? 'Langganan Paket ' . $inv->subscription->package->name : 'Tagihan Layanan NexaBot' }}
                            </td>
                            <td class="py-3.5 text-slate-500">{{ $inv->created_at->format('d M Y') }}</td>
                            <td class="py-3.5 text-slate-500">
                                {{ $inv->due_at ? $inv->due_at->format('d M Y') : $inv->created_at->addDays(7)->format('d M Y') }}
                            </td>
                            <td class="py-3.5 font-bold text-slate-850 dark:text-slate-200">
                                Rp {{ number_format($inv->total, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 text-center">
                                @if($inv->status === 'Paid')
                                    <span class="px-2.5 py-1 bg-emerald-500/10 text-emerald-600 dark:text-emerald-450 rounded-full font-bold text-[10px]">Lunas</span>
                                @elseif($inv->status === 'Unpaid')
                                    <span class="px-2.5 py-1 bg-amber-500/10 text-amber-600 dark:text-amber-450 rounded-full font-bold text-[10px]">Menunggu Pembayaran</span>
                                @else
                                    <span class="px-2.5 py-1 bg-rose-500/10 text-rose-600 dark:text-rose-450 rounded-full font-bold text-[10px]">{{ $inv->status }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('client.billing.invoice', $inv) }}" target="_blank" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-500 dark:bg-slate-800 dark:hover:bg-emerald-600 text-slate-600 dark:text-slate-300 hover:text-white dark:hover:text-white rounded-lg transition font-semibold text-[10px] flex items-center gap-1">
                                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                        <span>Print Invoice</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 dark:text-slate-500 font-medium">Belum ada invoice/tagihan terbit.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($invoices->hasPages())
            <div class="mt-6">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
