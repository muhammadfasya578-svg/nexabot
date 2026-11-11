@extends('dashboard.layout')

@section('title', 'Log Eksekusi: ' . $automation->name)
@section('page_title', 'Log Eksekusi')

@section('content')
<div class="space-y-8 animate-fadeIn text-slate-800">
    <!-- Breadcrumbs -->
    <nav class="flex text-[10px] font-bold text-slate-400 mb-6 gap-1.5 uppercase tracking-wider">
        <a href="{{ route('dashboard.automation.index') }}" class="hover:text-slate-800 transition">Otomasi</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-800">{{ $automation->name }}</span>
        <span class="text-slate-300">/</span>
        <span class="text-slate-400 text-slate-400">Riwayat Eksekusi</span>
    </nav>

    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Log Eksekusi: {{ $automation->name }}</h1>
            <p class="text-slate-400 text-xs mt-1 font-medium">Pantau jalannya eksekusi, lacak performa modul, periksa payload JSON data, dan cari penyebab error.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('dashboard.automation.builder', $automation->id) }}" class="inline-flex items-center px-4 py-2.5 bg-white border border-slate-200 text-slate-600 rounded-2xl hover:bg-slate-50 transition font-bold text-xs shadow-sm gap-2">
                <i data-lucide="edit-2" class="w-4 h-4 text-emerald-500"></i>
                Buka Canvas
            </a>
            <a href="{{ route('dashboard.automation.index') }}" class="inline-flex items-center px-4 py-2.5 border border-slate-200 text-slate-500 hover:bg-slate-50 rounded-2xl font-bold text-xs transition">
                Kembali
            </a>
        </div>
    </div>

    <!-- History Table -->
    <div class="bg-white border border-slate-100 rounded-3xl overflow-hidden shadow-sm">
        <div class="px-6 py-5 border-b border-slate-50 bg-slate-50/20">
            <h2 class="text-sm font-extrabold text-slate-800 font-bold">Riwayat Log Menit/Detik Eksekusi</h2>
        </div>

        @if($executions->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50/50 text-slate-400 font-bold border-b border-slate-50 text-left uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-4">ID Eksekusi</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Waktu Mulai</th>
                            <th class="px-6 py-4">Waktu Selesai</th>
                            <th class="px-6 py-4">Runtime</th>
                            <th class="px-6 py-4 text-right font-bold">Detail Trace</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach($executions as $run)
                            <tr class="hover:bg-slate-50/30 transition duration-150">
                                <td class="px-6 py-4 font-mono text-slate-400">
                                    #{{ str_pad($run->id, 6, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center text-[10px] font-bold 
                                        @if($run->status === 'completed') text-emerald-600
                                        @elseif($run->status === 'running') text-amber-600
                                        @else text-rose-600
                                        @endif">
                                        <span class="w-1.5 h-1.5 rounded-full mr-1.5 
                                            @if($run->status === 'completed') bg-emerald-500
                                            @elseif($run->status === 'running') bg-amber-500
                                            @else bg-rose-500
                                            @endif"></span>
                                        {{ $run->status === 'completed' ? 'Sukses' : ($run->status === 'running' ? 'Berjalan' : 'Gagal') }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-slate-700 font-bold">
                                    {{ $run->started_at->format('d M Y H:i:s') }}
                                </td>
                                <td class="px-6 py-4 text-slate-400 font-medium">
                                    {{ $run->completed_at ? $run->completed_at->format('d M Y H:i:s') : '-' }}
                                </td>
                                <td class="px-6 py-4 text-slate-600 font-mono font-bold">
                                    {{ $run->execution_time }} ms
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('dashboard.automation.execution-details', $run->id) }}" 
                                       class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-600 rounded-xl font-bold text-xs transition">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        <span>Detail Alur</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($executions->hasPages())
                <div class="px-6 py-4 border-t border-slate-50">
                    {{ $executions->links() }}
                </div>
            @endif
        @else
            <div class="px-6 py-16 text-center text-slate-500 bg-white border border-slate-100 rounded-2xl">
                <i data-lucide="database-backup" class="w-10 h-10 mx-auto mb-4 text-slate-300 text-slate-300"></i>
                <p class="text-xs font-bold text-slate-600">Belum ada riwayat log eksekusi untuk alur kerja ini.</p>
            </div>
        @endif
    </div>
</div>
@endsection
