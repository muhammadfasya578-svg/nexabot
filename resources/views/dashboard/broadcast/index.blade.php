@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 md:mb-8 gap-4">
            <div>
                <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight mb-1.5">WhatsApp Broadcast</h1>
                <p class="text-slate-600 text-sm">Kelola dan pantau kampanye broadcast WhatsApp Anda</p>
            </div>
            <div>
                <a href="{{ route('dashboard.broadcast.create') }}"
                   class="inline-flex items-center justify-center min-h-[44px] px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl font-bold text-xs transition duration-200 gap-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Broadcast Baru
                </a>
            </div>
        </div>

        <!-- Package Info -->
        <div class="mb-6 p-5 bg-white border border-slate-200 rounded-xl">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-slate-600 mb-1">Paket Saat Ini</p>
                    <p class="text-lg font-bold text-slate-900">{{ $packageName }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs font-semibold text-slate-600 mb-1">Penggunaan Bulanan</p>
                    <p class="text-lg font-bold text-slate-900">
                        {{ $stats['monthly_usage'] }}
                        @if($monthlyLimit)
                            <span class="text-slate-600 font-normal">/ {{ $monthlyLimit }}</span>
                        @else
                            <span class="text-slate-600 font-normal">/ Tidak Terbatas</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-5 mb-6 md:mb-8">
            <div class="bg-white border border-slate-200 rounded-xl p-4 md:p-5 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-600 mb-1">Total Dikirim</p>
                    <p class="text-2xl md:text-3xl font-extrabold text-slate-900">{{ $stats['total_sent'] }}</p>
                </div>
                <div class="w-10 h-10 bg-slate-100 text-slate-700 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 md:p-5 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-600 mb-1">Total Terkirim</p>
                    <p class="text-2xl md:text-3xl font-extrabold text-emerald-700">{{ $stats['total_delivered'] }}</p>
                </div>
                <div class="w-10 h-10 bg-emerald-50 text-emerald-700 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 md:p-5 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-600 mb-1">Total Gagal</p>
                    <p class="text-2xl md:text-3xl font-extrabold text-rose-700">{{ $stats['total_failed'] }}</p>
                </div>
                <div class="w-10 h-10 bg-rose-50 text-rose-700 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 md:p-5 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-600 mb-1">Total Penerima</p>
                    <p class="text-2xl md:text-3xl font-extrabold text-slate-900">{{ $stats['total_recipients'] }}</p>
                </div>
                <div class="w-10 h-10 bg-slate-100 text-slate-700 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.856-1.487M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 0a1 1 0 11-2 0 1 1 0 012 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Campaigns List -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
                <h2 class="text-base font-bold text-slate-900">Kampanye Terbaru</h2>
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
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-700 font-semibold border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3.5 text-left text-xs font-bold">Kampanye</th>
                                <th class="px-5 py-3.5 text-left text-xs font-bold">Dibuat</th>
                                <th class="px-5 py-3.5 text-left text-xs font-bold">Perangkat</th>
                                <th class="px-5 py-3.5 text-left text-xs font-bold">Penerima</th>
                                <th class="px-5 py-3.5 text-left text-xs font-bold">Status</th>
                                <th class="px-5 py-3.5 text-left text-xs font-bold">Rasio Sukses</th>
                                <th class="px-5 py-3.5 text-left text-xs font-bold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach($broadcasts as $broadcast)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-5 py-3.5">
                                        <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}"
                                           class="font-bold text-slate-900 hover:text-emerald-700 transition focus-visible:outline-2 focus-visible:outline-emerald-700 rounded">
                                            {{ $broadcast->campaign_name }}
                                        </a>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-600 text-xs">
                                        {{ $broadcast->created_at->format('d M Y H:i') }}
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-700 font-medium">
                                        {{ $broadcast->device?->phone_number ? explode('@', $broadcast->device->phone_number)[0] : 'N/A' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-900 font-bold">
                                        {{ $broadcast->total_recipients }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="px-2.5 py-1 rounded-md text-xs font-bold border
                                            @if($broadcast->status === 'sent') bg-emerald-50 text-emerald-800 border-emerald-200
                                            @elseif($broadcast->status === 'queued' || $broadcast->status === 'scheduled') bg-blue-50 text-blue-800 border-blue-200
                                            @elseif($broadcast->status === 'draft') bg-amber-50 text-amber-800 border-amber-200
                                            @else bg-rose-50 text-rose-800 border-rose-200
                                            @endif">
                                            @if($broadcast->status === 'sent') Terkirim
                                            @elseif($broadcast->status === 'queued') Mengantri
                                            @elseif($broadcast->status === 'scheduled') Terjadwal
                                            @elseif($broadcast->status === 'draft') Draf
                                            @else Gagal
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-900 font-bold">
                                        {{ $broadcast->successRate() }}%
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-1">
                                            <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}"
                                               aria-label="Lihat detail {{ $broadcast->campaign_name }}"
                                               class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center text-slate-600 hover:text-emerald-700 hover:bg-slate-100 rounded-lg transition focus-visible:outline-2 focus-visible:outline-emerald-700">
                                                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </a>
                                            @if($broadcast->status === 'draft')
                                                <a href="{{ route('dashboard.broadcast.edit', $broadcast->id) }}"
                                                   aria-label="Ubah {{ $broadcast->campaign_name }}"
                                                   class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center text-slate-600 hover:text-amber-700 hover:bg-amber-50 rounded-lg transition focus-visible:outline-2 focus-visible:outline-emerald-700">
                                                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </a>
                                            @endif
                                            <form action="{{ route('dashboard.broadcast.destroy', $broadcast->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus broadcast ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Hapus {{ $broadcast->campaign_name }}"
                                                        class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center text-slate-600 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition focus-visible:outline-2 focus-visible:outline-emerald-700">
                                                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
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
                    <div class="px-5 py-4 border-t border-slate-200">
                        {{ $broadcasts->links() }}
                    </div>
                @endif
            @else
                <div class="px-6 py-16 text-center">
                    <div class="w-14 h-14 bg-slate-100 rounded-xl flex items-center justify-center mx-auto mb-4 border border-slate-200">
                        <svg class="w-7 h-7 text-slate-600" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <p class="text-slate-700 font-medium mb-5 text-sm">Belum ada kampanye broadcast yang dibuat.</p>
                    <a href="{{ route('dashboard.broadcast.create') }}"
                       class="inline-flex items-center min-h-[44px] px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl font-bold text-xs transition duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                        Buat Kampanye Pertama Anda
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
