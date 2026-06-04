@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8 gap-4">
            <div>
                <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight mb-2">WhatsApp Broadcast</h1>
                <p class="text-slate-500 text-sm">Kelola dan pantau kampanye broadcast WhatsApp Anda</p>
            </div>
            <div>
                <a href="{{ route('dashboard.broadcast.create') }}" class="inline-flex items-center px-5 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 shadow-md shadow-emerald-500/10 gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Broadcast Baru
                </a>
            </div>
        </div>

        <!-- Package Info -->
        <div class="mb-8 p-5 bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-100/50 rounded-2xl shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Paket Saat Ini</p>
                    <p class="text-lg font-bold text-slate-800">{{ $packageName }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Penggunaan Bulanan</p>
                    <p class="text-lg font-bold text-slate-800">
                        {{ $stats['monthly_usage'] }} @if($monthlyLimit) <span class="text-slate-400 font-normal">/ {{ $monthlyLimit }}</span> @else <span class="text-slate-400 font-normal">/ Tidak Terbatas</span> @endif
                    </p>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Card Sent -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Total Dikirim</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['total_sent'] }}</p>
                </div>
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                </div>
            </div>

            <!-- Card Delivered -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Total Terkirim</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['total_delivered'] }}</p>
                </div>
                <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            </div>

            <!-- Card Failed -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Total Gagal</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['total_failed'] }}</p>
                </div>
                <div class="w-12 h-12 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
            </div>

            <!-- Card Recipients -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Total Penerima</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $stats['total_recipients'] }}</p>
                </div>
                <div class="w-12 h-12 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.856-1.487M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 0a1 1 0 11-2 0 1 1 0 012 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Campaigns Table -->
        <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-800">Kampanye Terbaru</h2>
            </div>

            @if($broadcasts->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Kampanye</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Dibuat</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Perangkat</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Penerima</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Status</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Rasio Sukses</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($broadcasts as $broadcast)
                                <tr class="hover:bg-slate-50/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}" class="font-bold text-slate-800 hover:text-emerald-600 transition">
                                            {{ $broadcast->campaign_name }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 text-xs">
                                        {{ $broadcast->created_at->format('d M Y H:i') }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 font-medium">
                                        {{ $broadcast->device?->phone_number ?? 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-800 font-bold">
                                        {{ $broadcast->total_recipients }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-3 py-1 rounded-full text-xs font-bold border 
                                            @if($broadcast->status === 'sent') bg-emerald-50 text-emerald-700 border-emerald-100
                                            @elseif($broadcast->status === 'queued' || $broadcast->status === 'scheduled') bg-blue-50 text-blue-700 border-blue-100
                                            @elseif($broadcast->status === 'draft') bg-amber-50 text-amber-700 border-amber-100
                                            @else bg-rose-50 text-rose-700 border-rose-100
                                            @endif">
                                            @if($broadcast->status === 'sent') Terkirim
                                            @elseif($broadcast->status === 'queued') Mengantri
                                            @elseif($broadcast->status === 'scheduled') Terjadwal
                                            @elseif($broadcast->status === 'draft') Draf
                                            @else Gagal
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-800 font-bold">
                                        {{ $broadcast->successRate() }}%
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}" class="text-slate-400 hover:text-emerald-600 transition" title="Lihat">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </a>
                                            @if($broadcast->status === 'draft')
                                                <a href="{{ route('dashboard.broadcast.edit', $broadcast->id) }}" class="text-slate-400 hover:text-amber-600 transition" title="Ubah">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </a>
                                            @endif
                                            <form action="{{ route('dashboard.broadcast.destroy', $broadcast->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus broadcast?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-slate-400 hover:text-rose-600 transition" title="Hapus">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                                        Belum ada broadcast yang dibuat. Mulai dengan membuat kampanye pertama Anda!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @if($broadcasts->hasPages())
                    <div class="px-6 py-4 border-t border-slate-100">
                        {{ $broadcasts->links() }}
                    </div>
                @endif
            @else
                <div class="px-6 py-16 text-center">
                    <div class="w-16 h-16 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-slate-100">
                        <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <p class="text-slate-500 mb-6 text-sm">Belum ada broadcast yang dibuat</p>
                    <a href="{{ route('dashboard.broadcast.create') }}" class="inline-flex items-center px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 shadow-md shadow-emerald-500/10">
                        Buat Kampanye Pertama Anda
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
