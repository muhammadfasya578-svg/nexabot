@extends('dashboard.layout')

@section('title', 'Riwayat AI Follow Up')
@section('page_title', 'Riwayat AI Follow Up')

@section('content')
<div class="space-y-8 animate-fadeIn">

    {{-- Back Link & Header --}}
    <div class="flex flex-col gap-4">
        <a href="{{ route('dashboard.follow-up.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-slate-800 transition">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            Kembali ke AI Follow Up
        </a>
        <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm">
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Riwayat Log Jangkauan</h1>
            <p class="text-sm text-slate-500 font-medium mt-1">Daftar lengkap seluruh pesan follow-up otomatis yang dihasilkan oleh AI Engine dan dikirim ke pelanggan.</p>
        </div>
    </div>

    {{-- Log table --}}
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-50 flex items-center justify-between">
            <h3 class="font-extrabold text-slate-900 text-base">Log Jangkauan Terkirim</h3>
            <span class="text-xs font-semibold text-slate-400">Total: {{ $logs->total() }}</span>
        </div>

        @if($logs->isEmpty())
            <div class="py-16 text-center">
                <div class="w-14 h-14 bg-slate-50 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="send" class="w-7 h-7"></i>
                </div>
                <h4 class="font-extrabold text-slate-800 text-sm">Belum Ada Riwayat Pesan</h4>
                <p class="text-xs text-slate-400 max-w-sm mx-auto mt-2">Seluruh pesan yang dikirim oleh modul follow up akan tercatat di sini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-100">
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider">Pelanggan</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider">Campaign</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider">Isi Pesan Follow-Up</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider">Waktu Kirim</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider text-center">Status</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach($logs as $log)
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900 text-sm">{{ $log->contact->name ?? 'Pelanggan' }}</div>
                                    <div class="text-[10px] text-slate-400 font-semibold mt-0.5">{{ $log->contact->display_phone }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    @if($log->campaign)
                                        <a href="{{ route('dashboard.follow-up.show', $log->campaign->id) }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 hover:underline">
                                            {{ $log->campaign->name }}
                                        </a>
                                    @else
                                        <span class="text-xs font-semibold text-slate-400">Campaign Dihapus</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 max-w-sm">
                                    <p class="text-xs text-slate-600 font-semibold leading-relaxed truncate" title="{{ $log->message_text }}">
                                        {{ $log->message_text }}
                                    </p>
                                </td>
                                <td class="px-6 py-4 text-xs font-semibold text-slate-500">
                                    {{ $log->sent_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    @if($log->status === 'success')
                                        <span class="inline-flex px-2.5 py-0.5 bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold rounded-full uppercase tracking-wider">
                                            Success
                                        </span>
                                    @else
                                        <span class="inline-flex px-2.5 py-0.5 bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold rounded-full uppercase tracking-wider" title="Silakan cek koneksi perangkat Anda.">
                                            Failed
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('dashboard.follow-up.customer', $log->follow_up_customer_id) }}" class="inline-flex px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition">
                                        Lihat Chat
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="px-6 py-4 border-t border-slate-50">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </div>

</div>
@endsection
