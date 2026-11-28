@extends('dashboard.layout')

@section('title', 'AI Billing History')
@section('page_title', 'AI Billing & Invoice')

@section('content')
<div class="px-6 py-6 max-w-7xl mx-auto space-y-8 overflow-y-auto h-[calc(100vh-5rem)]">
    
    {{-- Top navigation tabs for AI Sub --}}
    <div class="flex items-center gap-2 border-b border-slate-100 pb-px">
        <a href="{{ route('dashboard.ai-subscription.index') }}" class="px-4 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-medium text-sm transition font-semibold">
            Overview & Upgrade
        </a>
        <a href="{{ route('dashboard.ai-subscription.analytics') }}" class="px-4 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-medium text-sm transition font-semibold">
            Usage Analytics
        </a>
        <a href="{{ route('dashboard.ai-subscription.billing') }}" class="px-4 py-2 border-b-2 border-purple-600 text-purple-600 font-bold text-sm transition">
            Billing History
        </a>
    </div>

    {{-- Billing Table Card --}}
    <div class="bg-white border border-slate-100 rounded-[2rem] shadow-sm overflow-hidden">
        <div class="px-8 py-6 border-b border-slate-50 flex items-center justify-between">
            <div>
                <h3 class="font-extrabold text-slate-900 text-lg">Riwayat Pembayaran AI</h3>
                <p class="text-xs text-slate-400 mt-1">Daftar transaksi pembayaran untuk layanan AI Subscription Anda.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-slate-50 border border-slate-100 text-xs font-bold text-slate-600 rounded-full">
                Total Transaksi: {{ $transactions->total() }}
            </span>
        </div>

        @if($transactions->isEmpty())
            <div class="px-8 py-16 text-center space-y-3">
                <div class="w-12 h-12 bg-slate-50 text-slate-400 rounded-full flex items-center justify-center mx-auto">
                    <i data-lucide="receipt" class="w-6 h-6"></i>
                </div>
                <h4 class="font-bold text-slate-700">Belum Ada Transaksi</h4>
                <p class="text-xs text-slate-400 max-w-sm mx-auto">Anda belum pernah melakukan transaksi untuk paket AI Subscription.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/50 border-b border-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                            <th class="pl-6 pr-4 py-3.5 whitespace-nowrap">Nomor Invoice</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Paket AI</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Metode</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Total Bayar</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Tanggal Transaksi</th>
                            <th class="pl-4 pr-6 py-3.5 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 text-xs font-medium text-slate-600">
                        @foreach($transactions as $tx)
                            <tr class="hover:bg-slate-50/30 transition">
                                <td class="pl-6 pr-4 py-3.5 align-middle font-mono font-bold text-slate-800 whitespace-nowrap">
                                    {{ $tx->invoice_number }}
                                </td>
                                <td class="px-4 py-3.5 align-middle whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2 whitespace-nowrap">
                                        <span class="w-2 h-2 rounded-full bg-purple-500 shrink-0"></span>
                                        <span class="font-bold text-slate-700">{{ $tx->aiPlan->name ?? 'AI Package' }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 align-middle uppercase whitespace-nowrap">
                                    <span class="bg-slate-100 px-2.5 py-1 rounded-md text-[10px] font-bold whitespace-nowrap">{{ str_replace('_', ' ', $tx->payment_method ?? '-') }}</span>
                                </td>
                                <td class="px-4 py-3.5 align-middle font-extrabold text-slate-800 tabular-nums whitespace-nowrap">
                                    {{ $tx->formatted_amount }}
                                </td>
                                <td class="px-4 py-3.5 align-middle whitespace-nowrap">
                                    @if($tx->status === 'paid')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-full text-[10px] font-extrabold uppercase tracking-wider whitespace-nowrap">
                                            Berhasil
                                        </span>
                                    @elseif($tx->status === 'waiting_verification')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-blue-50 text-blue-700 border border-blue-100 rounded-full text-[10px] font-extrabold uppercase tracking-wider whitespace-nowrap">
                                            Menunggu Verifikasi
                                        </span>
                                    @elseif($tx->status === 'pending')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-100 rounded-full text-[10px] font-extrabold uppercase tracking-wider whitespace-nowrap">
                                            Pending
                                        </span>
                                    @elseif($tx->status === 'rejected')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-50 text-rose-700 border border-rose-100 rounded-full text-[10px] font-extrabold uppercase tracking-wider whitespace-nowrap">
                                            Ditolak
                                        </span>
                                        @if($tx->reject_reason)
                                            <div class="mt-1 text-[10px] text-rose-600">{{ $tx->reject_reason }}</div>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-700 border border-slate-200 rounded-full text-[10px] font-extrabold uppercase tracking-wider whitespace-nowrap">
                                            {{ strtoupper($tx->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-middle tabular-nums whitespace-nowrap">
                                    {{ $tx->created_at?->format('d M Y, H:i') }} WIB
                                </td>
                                <td class="pl-4 pr-6 py-3.5 align-middle text-right whitespace-nowrap">
                                    @if(in_array($tx->status, ['pending', 'rejected'], true))
                                        <a href="{{ route('ai.payment.pending', ['invoice' => $tx->invoice_number]) }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-[10px] font-bold transition whitespace-nowrap">
                                            {{ $tx->status === 'rejected' ? 'Upload Ulang' : 'Upload Bukti' }}
                                            <i data-lucide="upload-cloud" class="w-3 h-3 shrink-0"></i>
                                        </a>
                                    @elseif($tx->status === 'waiting_verification')
                                        <a href="{{ route('ai.payment.pending', ['invoice' => $tx->invoice_number]) }}" class="text-[10px] text-blue-600 font-bold hover:underline whitespace-nowrap">Lihat Detail</a>
                                    @elseif($tx->status === 'paid')
                                        <span class="text-[10px] text-slate-400 italic whitespace-nowrap">Terbayar</span>
                                    @else
                                        <span class="text-[10px] text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-8 py-4 border-t border-slate-50">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
