@extends('dashboard.layout')

@section('title', 'Billing & Invoice')
@section('page_title', 'Billing & Riwayat Invoice')

@section('content')
<div class="space-y-8">
    {{-- Top Overview Row --}}
    <div class="grid grid-cols-1 md:grid-cols-12 gap-8">
        {{-- Subscription Status Card --}}
        <div class="md:col-span-6 bg-white rounded-3xl border border-slate-100 shadow-[0_10px_30px_rgba(15,23,42,0.01)] p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Paket Aktif Saat Ini</span>
                    @if($subscription && $subscription->status === 'active' && $subscription->expired_at->isFuture())
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-500">
                            Tidak Aktif
                        </span>
                    @endif
                </div>

                @if($subscription)
                    <h3 class="text-2xl font-extrabold text-slate-900">Paket {{ $subscription->package->name }}</h3>
                    <p class="text-xs text-slate-400 font-semibold mt-1">Didaftar pada: {{ $subscription->started_at->format('d M Y') }}</p>

                    @php
                        $daysLeft = now()->diffInDays($subscription->expired_at, false);
                        $totalDays = $subscription->started_at->diffInDays($subscription->expired_at) ?: 30;
                        $percent = max(0, min(100, round(($daysLeft / $totalDays) * 100)));
                    @endphp

                    {{-- Progress Bar --}}
                    <div class="mt-6">
                        <div class="flex justify-between items-center text-xs font-bold mb-2">
                            <span class="text-slate-500">Masa Berlaku</span>
                            @if($daysLeft > 0)
                                <span class="text-green-600">{{ $daysLeft }} Hari Tersisa</span>
                            @else
                                <span class="text-red-500">Kedaluwarsa</span>
                            @endif
                        </div>
                        <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                            <div class="bg-green-500 h-full rounded-full transition-all duration-500" style="width: {{ $percent }}%"></div>
                        </div>
                        <div class="flex justify-between items-center text-[10px] text-slate-400 font-bold mt-2">
                            <span>Mulai: {{ $subscription->started_at->format('d M Y') }}</span>
                            <span>Berakhir: {{ $subscription->expired_at->format('d M Y') }}</span>
                        </div>
                    </div>
                @else
                    <div class="text-center py-6">
                        <i data-lucide="alert-circle" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
                        <p class="text-xs font-bold text-slate-500">Anda belum berlangganan paket apa pun.</p>
                        <a href="{{ route('dashboard.subscription') }}" class="mt-3 inline-flex items-center gap-1.5 px-4 py-2 bg-green-600 text-white rounded-xl text-xs font-bold hover:bg-green-700 transition">
                            Pilih Paket Sekarang
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- Latest Invoice Summary --}}
        <div class="md:col-span-6 bg-white rounded-3xl border border-slate-100 shadow-[0_10px_30px_rgba(15,23,42,0.01)] p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Transaksi Terakhir</span>
                    @if($latestTransaction)
                        @if($latestTransaction->status === 'paid')
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-600">Lunas</span>
                        @elseif($latestTransaction->status === 'pending')
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-600 animate-pulse">Menunggu</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-red-50 text-red-600">{{ strtoupper($latestTransaction->status) }}</span>
                        @endif
                    @endif
                </div>

                @if($latestTransaction)
                    <div class="space-y-4">
                        <div>
                            <span class="text-[10px] text-slate-400 font-bold block">Nomor Invoice</span>
                            <span class="text-sm font-extrabold text-slate-800">`{{ $latestTransaction->invoice_number }}`</span>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="text-[10px] text-slate-400 font-bold block">Nominal</span>
                                <span class="text-sm font-extrabold text-slate-800">Rp {{ number_format($latestTransaction->amount, 0, ',', '.') }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-400 font-bold block">Metode Pembayaran</span>
                                <span class="text-xs font-extrabold text-slate-800">{{ strtoupper($latestTransaction->payment_method) }}</span>
                            </div>
                        </div>
                    </div>

                    @if($latestTransaction->status === 'pending' && $latestTransaction->payment_url)
                        <div class="mt-6">
                            <a href="{{ $latestTransaction->payment_url }}" target="_blank" class="w-full flex items-center justify-center gap-1.5 px-4 py-2.5 bg-amber-500 text-white hover:bg-amber-600 rounded-xl text-xs font-extrabold transition">
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                Lanjutkan Pembayaran
                            </a>
                        </div>
                    @endif
                @else
                    <div class="text-center py-8">
                        <i data-lucide="receipt" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
                        <p class="text-xs font-bold text-slate-500">Tidak ada riwayat transaksi.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Full Transaction History Table --}}
    <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_10px_30px_rgba(15,23,42,0.01)] overflow-hidden">
        <div class="p-6 border-b border-slate-50 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-slate-800">Riwayat Transaksi</h3>
                <p class="text-xs text-slate-400 mt-0.5 font-medium">Daftar semua invoice dan status pembayaran Anda.</p>
            </div>
        </div>

        @if($transactions->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                            <th class="px-6 py-4">Nomor Invoice</th>
                            <th class="px-6 py-4">Paket</th>
                            <th class="px-6 py-4">Jumlah</th>
                            <th class="px-6 py-4">Metode</th>
                            <th class="px-6 py-4">Tanggal</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 text-xs font-semibold text-slate-600">
                        @foreach($transactions as $tx)
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="px-6 py-4 font-mono font-bold text-slate-800">`{{ $tx->invoice_number }}`</td>
                                <td class="px-6 py-4 font-bold text-slate-800">Paket {{ $tx->package->name }}</td>
                                <td class="px-6 py-4 font-extrabold text-slate-900">Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
                                <td class="px-6 py-4"><span class="bg-slate-100 px-2 py-0.5 rounded text-[10px] font-bold uppercase">{{ $tx->payment_method }}</span></td>
                                <td class="px-6 py-4 text-slate-400 font-medium">{{ $tx->created_at->format('d M Y H:i') }}</td>
                                <td class="px-6 py-4">
                                    @if($tx->status === 'paid')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[9px] font-extrabold bg-emerald-50 text-emerald-700">
                                            Lunas
                                        </span>
                                    @elseif($tx->status === 'pending')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[9px] font-extrabold bg-amber-50 text-amber-700">
                                            Pending
                                        </span>
                                    @elseif($tx->status === 'expired')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[9px] font-extrabold bg-slate-100 text-slate-500">
                                            Kedaluwarsa
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[9px] font-extrabold bg-red-50 text-red-700">
                                            Gagal
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @if($tx->status === 'pending' && $tx->payment_url)
                                        <a href="{{ $tx->payment_url }}" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-[10px] font-bold transition">
                                            Bayar Sekarang
                                        </a>
                                    @elseif($tx->status === 'paid')
                                        <a href="{{ route('payment.success', ['invoice' => $tx->invoice_number]) }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 rounded-lg text-[10px] font-bold transition">
                                            Lihat Detail
                                        </a>
                                    @else
                                        <span class="text-slate-300 font-bold">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            {{-- Pagination Links --}}
            @if($transactions->hasPages())
                <div class="px-6 py-4 border-t border-slate-50 bg-slate-50/30">
                    {{ $transactions->links() }}
                </div>
            @endif
        @else
            <div class="text-center py-12">
                <i data-lucide="receipt" class="w-12 h-12 text-slate-200 mx-auto mb-3"></i>
                <p class="text-sm font-bold text-slate-400">Tidak ada riwayat billing yang ditemukan.</p>
            </div>
        @endif
    </div>
</div>
@endsection
