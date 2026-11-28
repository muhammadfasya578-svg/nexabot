@extends('dashboard.layout')

@section('title', 'WhatsApp Broadcast')
@section('page_title', 'WhatsApp Broadcast')

@section('content')
<div class="space-y-6 animate-fadeIn">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">WhatsApp Broadcast</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 font-medium">Kelola dan pantau kampanye broadcast WhatsApp Anda.</p>
        </div>
        <div class="shrink-0">
            <a href="{{ route('dashboard.broadcast.create') }}"
               class="inline-flex items-center justify-center px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 gap-2 shadow-sm shadow-emerald-600/20 whitespace-nowrap">
                <i data-lucide="plus" class="w-4 h-4 shrink-0"></i>
                <span>Broadcast Baru</span>
            </a>
        </div>
    </div>

    <!-- Package Info -->
    <div class="p-5 bg-white border border-slate-100 rounded-2xl shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Paket Saat Ini</p>
                <p class="text-lg font-extrabold text-slate-900">{{ $packageName }}</p>
            </div>
            <div class="sm:text-right">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Penggunaan Bulanan</p>
                <p class="text-lg font-extrabold text-slate-900 tabular-nums">
                    {{ $stats['monthly_usage'] }}
                    @if($monthlyLimit)
                        <span class="text-slate-400 font-semibold text-sm">/ {{ $monthlyLimit }}</span>
                    @else
                        <span class="text-slate-400 font-semibold text-sm">/ Tidak Terbatas</span>
                    @endif
                </p>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-5">
        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Total Dikirim</p>
                <p class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['total_sent'] }}</p>
            </div>
            <div class="w-11 h-11 bg-slate-50 text-slate-600 rounded-2xl flex items-center justify-center shrink-0">
                <i data-lucide="send" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Total Terkirim</p>
                <p class="text-2xl font-extrabold text-emerald-600 tabular-nums">{{ $stats['total_delivered'] }}</p>
            </div>
            <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center shrink-0">
                <i data-lucide="check-circle-2" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Total Gagal</p>
                <p class="text-2xl font-extrabold text-rose-600 tabular-nums">{{ $stats['total_failed'] }}</p>
            </div>
            <div class="w-11 h-11 bg-rose-50 text-rose-600 rounded-2xl flex items-center justify-center shrink-0">
                <i data-lucide="x-circle" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Total Penerima</p>
                <p class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['total_recipients'] }}</p>
            </div>
            <div class="w-11 h-11 bg-slate-50 text-slate-600 rounded-2xl flex items-center justify-center shrink-0">
                <i data-lucide="users" class="w-5 h-5"></i>
            </div>
        </div>
    </div>

    <!-- Campaigns List -->
    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-base font-extrabold text-slate-900">Kampanye Terbaru</h2>
        </div>

            @if($broadcasts->count() > 0)
                <!-- Mobile Reflow Cards -->
                <div class="md:hidden divide-y divide-slate-200">
                    @foreach($broadcasts as $broadcast)
                        @php
                            $statusLabel = match($broadcast->status) {
                                'sent' => 'Terkirim',
                                'queued' => 'Mengantri',
                                'scheduled' => 'Terjadwal',
                                'draft' => 'Draf',
                                default => 'Gagal',
                            };
                            $statusCls = match($broadcast->status) {
                                'sent' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                'queued', 'scheduled' => 'bg-blue-50 text-blue-800 border-blue-200',
                                'draft' => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-rose-50 text-rose-800 border-rose-200',
                            };
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}"
                                       class="font-bold text-slate-900 hover:text-emerald-700 break-words focus-visible:outline-2 focus-visible:outline-emerald-700">
                                        {{ $broadcast->campaign_name }}
                                    </a>
                                    <p class="text-xs text-slate-600 mt-0.5">{{ $broadcast->created_at->format('d M Y H:i') }}</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-md text-xs font-bold border shrink-0 {{ $statusCls }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>

                            <div class="grid grid-cols-3 gap-2 text-xs bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                                <div>
                                    <span class="block text-slate-600">Perangkat</span>
                                    <span class="font-semibold text-slate-900 truncate block">{{ $broadcast->device?->phone_number ? explode('@', $broadcast->device->phone_number)[0] : 'N/A' }}</span>
                                </div>
                                <div>
                                    <span class="block text-slate-600">Penerima</span>
                                    <span class="font-bold text-slate-900">{{ $broadcast->total_recipients }}</span>
                                </div>
                                <div>
                                    <span class="block text-slate-600">Sukses</span>
                                    <span class="font-bold text-slate-900">{{ $broadcast->successRate() }}%</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 pt-1">
                                <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}"
                                   class="flex-1 min-h-[44px] inline-flex items-center justify-center px-3 py-2 border border-slate-300 rounded-lg text-xs font-bold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-emerald-700">
                                    Detail
                                </a>
                                @if($broadcast->status === 'draft')
                                    <a href="{{ route('dashboard.broadcast.edit', $broadcast->id) }}"
                                       class="flex-1 min-h-[44px] inline-flex items-center justify-center px-3 py-2 border border-amber-300 bg-amber-50 rounded-lg text-xs font-bold text-amber-800 hover:bg-amber-100 focus-visible:outline-2 focus-visible:outline-emerald-700">
                                        Ubah
                                    </a>
                                @endif
                                <form action="{{ route('dashboard.broadcast.destroy', $broadcast->id) }}" method="POST" onsubmit="return confirm('Hapus broadcast ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Hapus kampanye {{ $broadcast->campaign_name }}"
                                            class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center border border-rose-200 text-rose-700 hover:bg-rose-50 rounded-lg focus-visible:outline-2 focus-visible:outline-emerald-700">
                                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Desktop Table -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-slate-50/70 border-b border-slate-100">
                            <tr class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                <th class="pl-6 pr-4 py-3.5 text-left whitespace-nowrap">Kampanye</th>
                                <th class="px-4 py-3.5 text-left whitespace-nowrap">Dibuat</th>
                                <th class="px-4 py-3.5 text-left whitespace-nowrap">Perangkat</th>
                                <th class="px-4 py-3.5 text-left whitespace-nowrap">Penerima</th>
                                <th class="px-4 py-3.5 text-left whitespace-nowrap">Status</th>
                                <th class="px-4 py-3.5 text-left whitespace-nowrap">Rasio Sukses</th>
                                <th class="pl-4 pr-6 py-3.5 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($broadcasts as $broadcast)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="pl-6 pr-4 py-3.5 align-middle whitespace-nowrap">
                                        <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}"
                                           class="font-bold text-slate-900 hover:text-emerald-600 transition rounded">
                                            {{ $broadcast->campaign_name }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-slate-500 tabular-nums whitespace-nowrap">
                                        {{ $broadcast->created_at->format('d M Y H:i') }}
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-slate-700 font-medium tabular-nums whitespace-nowrap">
                                        {{ $broadcast->device?->phone_number ? explode('@', $broadcast->device->phone_number)[0] : 'N/A' }}
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-slate-900 font-bold tabular-nums whitespace-nowrap">
                                        {{ $broadcast->total_recipients }}
                                    </td>
                                    <td class="px-4 py-3.5 align-middle whitespace-nowrap">
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-bold border whitespace-nowrap
                                            @if($broadcast->status === 'sent') bg-emerald-50 text-emerald-700 border-emerald-200
                                            @elseif($broadcast->status === 'queued' || $broadcast->status === 'scheduled') bg-blue-50 text-blue-700 border-blue-200
                                            @elseif($broadcast->status === 'draft') bg-amber-50 text-amber-700 border-amber-200
                                            @else bg-rose-50 text-rose-700 border-rose-200
                                            @endif">
                                            @if($broadcast->status === 'sent') Terkirim
                                            @elseif($broadcast->status === 'queued') Mengantri
                                            @elseif($broadcast->status === 'scheduled') Terjadwal
                                            @elseif($broadcast->status === 'draft') Draf
                                            @else Gagal
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle text-slate-900 font-bold tabular-nums whitespace-nowrap">
                                        {{ $broadcast->successRate() }}%
                                    </td>
                                    <td class="pl-4 pr-6 py-3.5 align-middle text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}"
                                               title="Lihat Detail"
                                               class="p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition">
                                                <i data-lucide="eye" class="w-4 h-4"></i>
                                            </a>
                                            @if($broadcast->status === 'draft')
                                                <a href="{{ route('dashboard.broadcast.edit', $broadcast->id) }}"
                                                   title="Ubah"
                                                   class="p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition">
                                                    <i data-lucide="edit" class="w-4 h-4"></i>
                                                </a>
                                            @endif
                                            <form action="{{ route('dashboard.broadcast.destroy', $broadcast->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus broadcast ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus"
                                                        class="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($broadcasts->hasPages())
                    <div class="px-6 py-4 border-t border-slate-100">
                        {{ $broadcasts->links() }}
                    </div>
                @endif
            @else
                <div class="px-6 py-16 text-center">
                    <div class="w-14 h-14 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-emerald-100">
                        <i data-lucide="send" class="w-6 h-6"></i>
                    </div>
                    <p class="text-slate-500 font-medium mb-5 text-sm">Belum ada kampanye broadcast yang dibuat.</p>
                    <a href="{{ route('dashboard.broadcast.create') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 shadow-sm shadow-emerald-600/20">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Buat Kampanye Pertama Anda</span>
                    </a>
                </div>
            @endif
    </div>
</div>
@endsection
