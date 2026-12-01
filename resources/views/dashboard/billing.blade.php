@extends('dashboard.layout')

@section('title', 'Billing & Invoice')
@section('page_title', 'Billing & Riwayat Invoice')

@section('content')
<div class="space-y-8">
    {{-- Top Overview Row (Latest Invoice Summary) --}}
    <div class="grid grid-cols-1 gap-8">
        {{-- Latest Invoice Summary --}}
        <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_10px_30px_rgba(15,23,42,0.01)] p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Transaksi Terakhir</span>
                    <div id="latest-transaction-status-badge">
                        @if($latestTransaction)
                            @if($latestTransaction->status === 'paid')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-600">Lunas</span>
                            @elseif($latestTransaction->status === 'waiting_verification')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-50 text-blue-600">Menunggu Verifikasi</span>
                            @elseif($latestTransaction->status === 'pending')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-600 animate-pulse">Menunggu</span>
                            @elseif($latestTransaction->status === 'rejected')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-600">Ditolak</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-red-50 text-red-600">{{ strtoupper($latestTransaction->status) }}</span>
                            @endif
                        @endif
                    </div>
                </div>

                <div id="latest-transaction-details">
                    @if($latestTransaction)
                        <div class="space-y-4">
                            <div>
                                <span class="text-[10px] text-slate-400 font-bold block">Nomor Invoice</span>
                                <span class="text-sm font-mono font-extrabold text-slate-800">{{ $latestTransaction->invoice_number }}</span>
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
                            @if($latestTransaction->status === 'rejected' && $latestTransaction->reject_reason)
                                <div class="p-3 rounded-xl bg-rose-50 border border-rose-100 text-xs text-rose-700 font-semibold">
                                    Alasan ditolak: {{ $latestTransaction->reject_reason }}
                                </div>
                            @endif
                        </div>

                        @if(in_array($latestTransaction->status, ['pending', 'rejected'], true))
                            <div class="mt-6">
                                <a href="{{ route('payment.pending', ['invoice' => $latestTransaction->invoice_number]) }}" class="w-full flex items-center justify-center gap-1.5 px-4 py-2.5 bg-amber-500 text-white hover:bg-amber-600 rounded-xl text-xs font-extrabold transition">
                                    <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                                    {{ $latestTransaction->status === 'rejected' ? 'Upload Ulang Bukti' : 'Upload Bukti Pembayaran' }}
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
    </div>

    {{-- Tabbed Transaction History --}}
    <div x-data="{ historyTab: 'platform' }" class="space-y-4">
        <div class="flex items-center gap-2 border-b border-slate-100 pb-px">
            <button type="button" @click="historyTab = 'platform'"
                :class="historyTab === 'platform' ? 'border-emerald-600 text-emerald-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 font-semibold'"
                class="px-4 py-2 border-b-2 text-sm transition cursor-pointer inline-flex items-center gap-2">
                <span>Paket Platform</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums"
                    :class="historyTab === 'platform' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'">
                    {{ $transactions->total() }}
                </span>
            </button>
            <button type="button" @click="historyTab = 'ai'"
                :class="historyTab === 'ai' ? 'border-purple-600 text-purple-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 font-semibold'"
                class="px-4 py-2 border-b-2 text-sm transition cursor-pointer inline-flex items-center gap-2">
                <span>AI Add-on</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums"
                    :class="historyTab === 'ai' ? 'bg-purple-50 text-purple-700' : 'bg-slate-100 text-slate-500'">
                    {{ ($aiTransactions ?? collect())->count() }}
                </span>
            </button>
        </div>

        {{-- Full Transaction History Table (Platform) --}}
        <div x-show="historyTab === 'platform'" class="bg-white rounded-3xl border border-slate-100 shadow-[0_10px_30px_rgba(15,23,42,0.01)] overflow-hidden">
            <div class="p-6 border-b border-slate-50 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold text-slate-800">Riwayat Transaksi Paket Platform</h3>
                    <p class="text-xs text-slate-400 mt-0.5 font-medium">Daftar semua invoice dan status pembayaran paket utama Anda.</p>
                </div>
            </div>

        @if($transactions->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                            <th class="pl-6 pr-4 py-3.5 whitespace-nowrap">Nomor Invoice</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Paket</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Jumlah</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Metode</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Tanggal</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
                            <th class="pl-4 pr-6 py-3.5 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="transaction-history-rows" class="divide-y divide-slate-50 text-xs font-semibold text-slate-600">
                        @foreach($transactions as $tx)
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="pl-6 pr-4 py-3.5 align-middle font-mono font-bold text-slate-800 whitespace-nowrap">{{ $tx->invoice_number }}</td>
                                <td class="px-4 py-3.5 align-middle font-bold text-slate-800 whitespace-nowrap">Paket {{ $tx->package->name }}</td>
                                <td class="px-4 py-3.5 align-middle font-extrabold text-slate-900 tabular-nums whitespace-nowrap">Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3.5 align-middle whitespace-nowrap"><span class="bg-slate-100 px-2.5 py-1 rounded-md text-[10px] font-bold uppercase whitespace-nowrap">{{ $tx->payment_method }}</span></td>
                                <td class="px-4 py-3.5 align-middle text-slate-400 font-medium tabular-nums whitespace-nowrap">{{ $tx->created_at->format('d M Y H:i') }}</td>
                                <td class="px-4 py-3.5 align-middle whitespace-nowrap">
                                    @if($tx->status === 'paid')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 whitespace-nowrap">
                                            Lunas
                                        </span>
                                    @elseif($tx->status === 'waiting_verification')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-blue-50 text-blue-700 whitespace-nowrap">
                                            Menunggu Verifikasi
                                        </span>
                                    @elseif($tx->status === 'pending')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-700 whitespace-nowrap">
                                            Pending
                                        </span>
                                    @elseif($tx->status === 'rejected')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 whitespace-nowrap">
                                            Ditolak
                                        </span>
                                        @if($tx->reject_reason)
                                            <div class="mt-1 text-[10px] text-rose-600">{{ $tx->reject_reason }}</div>
                                        @endif
                                    @elseif($tx->status === 'expired')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-500 whitespace-nowrap">
                                            Kedaluwarsa
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-red-50 text-red-700 whitespace-nowrap">
                                            {{ strtoupper($tx->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="pl-4 pr-6 py-3.5 align-middle text-right whitespace-nowrap">
                                    @if(in_array($tx->status, ['pending', 'rejected'], true))
                                        <a href="{{ route('payment.pending', ['invoice' => $tx->invoice_number]) }}" class="inline-flex items-center justify-center gap-1 px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-[10px] font-bold transition whitespace-nowrap">
                                            {{ $tx->status === 'rejected' ? 'Upload Ulang' : 'Upload Bukti' }}
                                        </a>
                                    @elseif($tx->status === 'waiting_verification')
                                        <a href="{{ route('payment.pending', ['invoice' => $tx->invoice_number]) }}" class="inline-flex items-center justify-center gap-1 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-[10px] font-bold transition whitespace-nowrap">
                                            Lihat Status
                                        </a>
                                    @elseif($tx->status === 'paid')
                                        <a href="{{ route('payment.success', ['invoice' => $tx->invoice_number]) }}" class="inline-flex items-center justify-center gap-1 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-[10px] font-bold transition whitespace-nowrap">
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
            
            {{-- Custom Pagination --}}
            @if($transactions->hasPages())
                <div class="px-6 py-4 border-t border-slate-50 bg-slate-50/30 flex flex-col sm:flex-row justify-between items-center gap-4">
                    <span class="text-xs text-slate-400 font-bold">
                        Menampilkan <span class="text-slate-700 font-extrabold">{{ $transactions->firstItem() ?? 0 }}</span> - <span class="text-slate-700 font-extrabold">{{ $transactions->lastItem() ?? 0 }}</span> dari <span class="text-slate-700 font-extrabold">{{ $transactions->total() }}</span> data
                    </span>
                    
                    <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center gap-1.5">
                        {{-- Previous Page Link --}}
                        @if($transactions->onFirstPage())
                            <span class="flex items-center justify-center w-8 h-8 rounded-xl border border-slate-100 text-slate-300 cursor-not-allowed">
                                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                            </span>
                        @else
                            <a href="{{ $transactions->previousPageUrl() }}" 
                               class="flex items-center justify-center w-8 h-8 rounded-xl border border-slate-100 bg-white text-slate-600 hover:bg-slate-50 hover:text-emerald-600 transition-all duration-200">
                                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                            </a>
                        @endif

                        {{-- Pagination Elements --}}
                        @foreach ($transactions->getUrlRange(1, $transactions->lastPage()) as $page => $url)
                            @if ($page == $transactions->currentPage())
                                <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-emerald-600 text-white text-xs font-extrabold shadow-md shadow-emerald-600/10">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" 
                                   class="flex items-center justify-center w-8 h-8 rounded-xl border border-slate-100 bg-white text-slate-600 text-xs font-bold hover:border-emerald-100 hover:bg-emerald-50/30 hover:text-emerald-600 transition-all duration-200">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach

                        {{-- Next Page Link --}}
                        @if($transactions->hasMorePages())
                            <a href="{{ $transactions->nextPageUrl() }}" 
                               class="flex items-center justify-center w-8 h-8 rounded-xl border border-slate-100 bg-white text-slate-600 hover:bg-slate-50 hover:text-emerald-600 transition-all duration-200">
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </a>
                        @else
                            <span class="flex items-center justify-center w-8 h-8 rounded-xl border border-slate-100 text-slate-300 cursor-not-allowed">
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </span>
                        @endif
                    </nav>
                </div>
            @else
                <div class="px-6 py-4 border-t border-slate-50 bg-slate-50/30 flex justify-between items-center">
                    <span class="text-xs text-slate-400 font-bold">
                        Menampilkan <span class="text-slate-700 font-extrabold">{{ $transactions->firstItem() ?? 0 }}</span> - <span class="text-slate-700 font-extrabold">{{ $transactions->lastItem() ?? 0 }}</span> dari <span class="text-slate-700 font-extrabold">{{ $transactions->total() }}</span> data
                    </span>
                </div>
            @endif
        @else
            <div class="text-center py-12">
                <i data-lucide="receipt" class="w-12 h-12 text-slate-200 mx-auto mb-3"></i>
                <p class="text-sm font-bold text-slate-400">Tidak ada riwayat billing yang ditemukan.</p>
            </div>
        @endif
    </div>

    {{-- AI Add-on Transaction History --}}
    <div x-show="historyTab === 'ai'" x-cloak class="bg-white rounded-3xl border border-slate-100 shadow-[0_10px_30px_rgba(15,23,42,0.01)] overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Riwayat Pembayaran AI Add-on</h3>
                <p class="text-xs text-slate-400 font-medium mt-0.5">Daftar transaksi pembayaran untuk layanan AI Subscription Anda.</p>
            </div>
            <span class="px-3 py-1 bg-purple-50 text-purple-700 text-xs font-bold rounded-full border border-purple-100 tabular-nums shrink-0">
                Total Transaksi: {{ ($aiTransactions ?? collect())->count() }}
            </span>
        </div>

        @if(($aiTransactions ?? collect())->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/50 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                            <th class="pl-6 pr-4 py-3.5 whitespace-nowrap">Nomor Invoice</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Paket AI</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Total Bayar</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Metode</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Tanggal Transaksi</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
                            <th class="pl-4 pr-6 py-3.5 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 text-xs font-semibold text-slate-600">
                        @foreach($aiTransactions as $aiTx)
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="pl-6 pr-4 py-3.5 align-middle font-mono font-bold text-slate-800 whitespace-nowrap">{{ $aiTx->invoice_number }}</td>
                                <td class="px-4 py-3.5 align-middle font-bold text-slate-800 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                                        {{ $aiTx->aiPlan?->name ?? 'Paket AI' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 align-middle font-extrabold text-slate-900 tabular-nums whitespace-nowrap">Rp {{ number_format($aiTx->amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3.5 align-middle whitespace-nowrap"><span class="bg-slate-100 px-2.5 py-1 rounded-md text-[10px] font-bold uppercase whitespace-nowrap">{{ str_replace('_', ' ', $aiTx->payment_method) }}</span></td>
                                <td class="px-4 py-3.5 align-middle text-slate-400 font-medium tabular-nums whitespace-nowrap">{{ $aiTx->created_at->format('d M Y, H:i') }} WIB</td>
                                <td class="px-4 py-3.5 align-middle whitespace-nowrap">
                                    @if($aiTx->status === 'paid')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 whitespace-nowrap">Berhasil</span>
                                    @elseif($aiTx->status === 'waiting_verification')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-blue-50 text-blue-700 whitespace-nowrap">Menunggu Verifikasi</span>
                                    @elseif($aiTx->status === 'pending')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-700 whitespace-nowrap">Pending</span>
                                    @elseif($aiTx->status === 'rejected')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 whitespace-nowrap">Ditolak</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-500 whitespace-nowrap">{{ strtoupper($aiTx->status) }}</span>
                                    @endif
                                </td>
                                <td class="pl-4 pr-6 py-3.5 align-middle text-right whitespace-nowrap">
                                    @if(in_array($aiTx->status, ['pending', 'rejected'], true))
                                        <a href="{{ route('ai.payment.pending', ['invoice' => $aiTx->invoice_number]) }}" class="inline-flex items-center justify-center gap-1 px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-[10px] font-bold transition whitespace-nowrap">
                                            {{ $aiTx->status === 'rejected' ? 'Upload Ulang' : 'Upload Bukti' }}
                                        </a>
                                    @elseif($aiTx->status === 'waiting_verification')
                                        <a href="{{ route('ai.payment.pending', ['invoice' => $aiTx->invoice_number]) }}" class="inline-flex items-center justify-center gap-1 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-[10px] font-bold transition whitespace-nowrap">
                                            Lihat Status
                                        </a>
                                    @elseif($aiTx->status === 'paid')
                                        <span class="text-xs italic text-slate-400">Terbayar</span>
                                    @else
                                        <span class="text-slate-300 font-bold">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-10">
                <i data-lucide="sparkles" class="w-10 h-10 text-slate-200 mx-auto mb-2.5"></i>
                <p class="text-xs font-bold text-slate-400">Belum ada riwayat pembayaran AI Add-on.</p>
            </div>
        @endif
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const billingUrl = '{{ route("dashboard.billing") }}';
        let countdownInterval = null;

        function startCountdown(startedAtStr, expiredAtStr) {
            if (countdownInterval) clearInterval(countdownInterval);
            if (!startedAtStr || !expiredAtStr) return;

            const startedAt = new Date(startedAtStr);
            const expiredAt = new Date(expiredAtStr);

            function tick() {
                const now = new Date();
                const totalDuration = expiredAt - startedAt;
                const remaining = expiredAt - now;

                const daysLeftLabel = document.getElementById('days-left-label');
                const barFill = document.getElementById('progress-bar-fill');
                const reactivateBtn = document.getElementById('reactivate-button-container');
                const statusBadge = document.getElementById('subscription-status-badge');

                if (remaining <= 0) {
                    if (daysLeftLabel) {
                        daysLeftLabel.innerHTML = `<span class="text-red-500 font-extrabold">Kedaluwarsa</span>`;
                    }
                    if (barFill) {
                        barFill.style.width = '0%';
                        barFill.className = 'h-full rounded-full transition-all duration-500 bg-slate-300';
                    }
                    if (statusBadge) {
                        statusBadge.innerHTML = `
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-500">
                                Tidak Aktif
                            </span>
                        `;
                    }
                    if (reactivateBtn) {
                        const pkgSlug = document.getElementById('subscription-package-name')?.getAttribute('data-package-slug') || 'business';
                        const checkoutUrl = `{{ url('/checkout') }}/${pkgSlug}`;
                        reactivateBtn.innerHTML = `
                            <div class="mt-6">
                                <a href="${checkoutUrl}" class="w-full flex items-center justify-center gap-1.5 px-4 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl text-xs font-extrabold transition duration-200 shadow-md shadow-emerald-600/10">
                                    <i data-lucide="refresh-cw" class="w-4 h-4 mr-1"></i>
                                    Aktifkan Kembali Paket Ini
                                </a>
                            </div>
                        `;
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    }
                    return;
                }

                // Calculate time units
                const diffDays = Math.floor(remaining / (1000 * 60 * 60 * 24));
                const diffHours = Math.floor((remaining % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const diffMinutes = Math.floor((remaining % (1000 * 60 * 60)) / (1000 * 60));
                const diffSeconds = Math.floor((remaining % (1000 * 60)) / 1000);

                // Dynamically show renew button if expiring within 3 days
                if (reactivateBtn) {
                    if (diffDays <= 3) {
                        if (!reactivateBtn.querySelector('a') || reactivateBtn.querySelector('a').innerText.includes('Aktifkan')) {
                            const pkgSlug = document.getElementById('subscription-package-name')?.getAttribute('data-package-slug') || 'business';
                            const checkoutUrl = `{{ url('/checkout') }}/${pkgSlug}`;
                            reactivateBtn.innerHTML = `
                                <div class="mt-6">
                                    <a href="${checkoutUrl}" class="w-full flex items-center justify-center gap-1.5 px-4 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl text-xs font-extrabold transition duration-200 shadow-md shadow-emerald-600/10">
                                        <i data-lucide="refresh-cw" class="w-4 h-4 mr-1"></i>
                                        Perpanjang Paket Ini Sekarang
                                    </a>
                                </div>
                            `;
                            if (typeof lucide !== 'undefined') lucide.createIcons();
                        }
                    } else {
                        reactivateBtn.innerHTML = '';
                    }
                }

                // Calculate percentage
                const percent = Math.max(0, Math.min(100, Math.round((remaining / totalDuration) * 100)));
                if (barFill) {
                    barFill.style.width = `${percent}%`;
                    barFill.className = `h-full rounded-full transition-all duration-500 ${diffDays <= 3 ? 'bg-red-500 animate-pulse' : 'bg-green-500'}`;
                }

                // Construct display text
                let displayText = "";
                if (diffDays > 0) {
                    displayText += `${diffDays} Hari `;
                }
                displayText += `${diffHours} Jam ${diffMinutes} Menit ${diffSeconds} Detik`;

                if (daysLeftLabel) {
                    if (diffDays <= 3) {
                        daysLeftLabel.innerHTML = `<span class="text-red-500 animate-pulse font-extrabold">${displayText} Tersisa (Hampir Habis!)</span>`;
                    } else {
                        daysLeftLabel.innerHTML = `<span class="text-green-600">${displayText} Tersisa</span>`;
                    }
                }
            }

            tick();
            countdownInterval = setInterval(tick, 1000);
        }

        // Initialize countdown on page load
        const detailsWrapper = document.getElementById('subscription-details-wrapper');
        if (detailsWrapper) {
            const startVal = detailsWrapper.getAttribute('data-started-at');
            const expireVal = detailsWrapper.getAttribute('data-expired-at');
            startCountdown(startVal, expireVal);
        }

        function pollBillingStatus() {
            fetch(billingUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                // 1. Update active subscription badge
                const statusBadge = document.getElementById('subscription-status-badge');
                if (statusBadge) {
                    if (data.is_active) {
                        statusBadge.innerHTML = `
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Aktif
                            </span>
                        `;
                    } else {
                        statusBadge.innerHTML = `
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-500">
                                Tidak Aktif
                            </span>
                        `;
                    }
                }

                // 2. Update subscription details wrapper and restart countdown if dates changed
                const detailsWrapper = document.getElementById('subscription-details-wrapper');
                if (detailsWrapper && data.has_subscription) {
                    const oldExpire = detailsWrapper.getAttribute('data-expired-at');
                    
                    if (oldExpire !== data.expired_at_raw) {
                        detailsWrapper.setAttribute('data-started-at', data.started_at_raw);
                        detailsWrapper.setAttribute('data-expired-at', data.expired_at_raw);
                        startCountdown(data.started_at_raw, data.expired_at_raw);
                    }

                    const pkgName = document.getElementById('subscription-package-name');
                    if (pkgName) {
                        pkgName.innerText = `Paket ${data.package_name}`;
                        pkgName.setAttribute('data-package-slug', data.package_slug);
                    }

                    const startedDate = document.getElementById('subscription-started-date');
                    if (startedDate) startedDate.innerText = `Didaftar pada: ${data.started_at}`;

                    const startText = document.getElementById('subscription-start-text');
                    if (startText) startText.innerText = `Mulai: ${data.started_at}`;

                    const expireText = document.getElementById('subscription-expire-text');
                    if (expireText) expireText.innerText = `Berakhir: ${data.expired_at}`;
                }

                // 3. Update Latest Transaction Card
                const txBadge = document.getElementById('latest-transaction-status-badge');
                if (txBadge && data.latest_transaction) {
                    const status = data.latest_transaction.status;
                    if (status === 'paid') {
                        txBadge.innerHTML = `<span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-600">Lunas</span>`;
                    } else if (status === 'pending') {
                        txBadge.innerHTML = `<span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-600 animate-pulse">Menunggu</span>`;
                    } else {
                        txBadge.innerHTML = `<span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-red-50 text-red-600">${status.toUpperCase()}</span>`;
                    }
                }

                const txDetails = document.getElementById('latest-transaction-details');
                if (txDetails && data.latest_transaction) {
                    let btnHtml = '';
                    if (data.latest_transaction.status === 'pending' && data.latest_transaction.payment_url) {
                        btnHtml = `
                            <div class="mt-6">
                                <a href="${data.latest_transaction.payment_url}" target="_blank" class="w-full flex items-center justify-center gap-1.5 px-4 py-2.5 bg-amber-500 text-white hover:bg-amber-600 rounded-xl text-xs font-extrabold transition">
                                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                    Lanjutkan Pembayaran
                                </a>
                            </div>
                        `;
                    }

                    txDetails.innerHTML = `
                        <div class="space-y-4">
                            <div>
                                <span class="text-[10px] text-slate-400 font-bold block">Nomor Invoice</span>
                                <span class="text-sm font-mono font-extrabold text-slate-800">${data.latest_transaction.invoice_number}</span>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <span class="text-[10px] text-slate-400 font-bold block">Nominal</span>
                                    <span class="text-sm font-extrabold text-slate-800">${data.latest_transaction.amount_formatted}</span>
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-400 font-bold block">Metode Pembayaran</span>
                                    <span class="text-xs font-extrabold text-slate-800">${data.latest_transaction.payment_method}</span>
                                </div>
                            </div>
                        </div>
                        ${btnHtml}
                    `;
                }

                // 4. Update Transaction Table rows
                const tableRows = document.getElementById('transaction-history-rows');
                if (tableRows && data.transactions && data.transactions.length > 0) {
                    let html = '';
                    data.transactions.forEach(tx => {
                        let statusBadge = '';
                        if (tx.status === 'paid') {
                            statusBadge = `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[9px] font-extrabold bg-emerald-50 text-emerald-700">Lunas</span>`;
                        } else if (tx.status === 'pending') {
                            statusBadge = `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[9px] font-extrabold bg-amber-50 text-amber-700">Pending</span>`;
                        } else if (tx.status === 'expired') {
                            statusBadge = `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[9px] font-extrabold bg-slate-100 text-slate-500">Kedaluwarsa</span>`;
                        } else {
                            statusBadge = `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[9px] font-extrabold bg-red-50 text-red-700">Gagal</span>`;
                        }

                        let actionBtn = '';
                        if (tx.status === 'pending' && tx.payment_url) {
                            actionBtn = `
                                <a href="${tx.payment_url}" target="_blank" class="inline-flex items-center justify-center gap-1 px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-[10px] font-bold transition whitespace-nowrap">
                                    Bayar Sekarang
                                </a>
                            `;
                        } else if (tx.status === 'paid') {
                            actionBtn = `
                                <a href="${tx.success_url}" class="inline-flex items-center justify-center gap-1 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-[10px] font-bold transition whitespace-nowrap">
                                    Lihat Detail
                                </a>
                            `;
                        } else {
                            actionBtn = `<span class="text-slate-300 font-bold">-</span>`;
                        }

                        html += `
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="pl-6 pr-4 py-3.5 align-middle font-mono font-bold text-slate-800 whitespace-nowrap">${tx.invoice_number}</td>
                                <td class="px-4 py-3.5 align-middle font-bold text-slate-800 whitespace-nowrap">Paket ${tx.package_name}</td>
                                <td class="px-4 py-3.5 align-middle font-extrabold text-slate-900 tabular-nums whitespace-nowrap">${tx.amount_formatted}</td>
                                <td class="px-4 py-3.5 align-middle whitespace-nowrap"><span class="bg-slate-100 px-2.5 py-1 rounded-md text-[10px] font-bold uppercase whitespace-nowrap">${tx.payment_method}</span></td>
                                <td class="px-4 py-3.5 align-middle text-slate-400 font-medium tabular-nums whitespace-nowrap">${tx.created_at}</td>
                                <td class="px-4 py-3.5 align-middle whitespace-nowrap">${statusBadge}</td>
                                <td class="pl-4 pr-6 py-3.5 align-middle text-right whitespace-nowrap">${actionBtn}</td>
                            </tr>
                        `;
                    });
                    tableRows.innerHTML = html;
                }

                // Re-initialize Lucide Icons if any new elements have been rendered
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            })
            .catch(error => console.error('Error polling billing status:', error));
        }

        // Poll every 5 seconds
        setInterval(pollBillingStatus, 5000);
    });
</script>
@endsection
