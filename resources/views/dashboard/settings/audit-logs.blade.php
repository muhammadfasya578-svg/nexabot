@extends('dashboard.layout')

@section('title', 'Audit Log Aktivitas')
@section('page_title', 'Audit Log Aktivitas')

@section('content')
<div class="p-6 space-y-6 max-h-screen overflow-y-auto">
    {{-- Package Status Header --}}
    <div class="bg-gradient-to-r from-slate-800 to-slate-900 text-white rounded-3xl p-6 shadow-md flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-xl font-bold tracking-tight">Audit Log Keamanan Workspace</h2>
            <p class="text-xs text-slate-300 font-medium mt-1">
                Pantau setiap aksi penting yang dilakukan oleh Pemilik dan Anggota Tim untuk menjamin keamanan workspace.
            </p>
        </div>
        <div class="bg-white/10 backdrop-blur-md px-4 py-2 rounded-2xl border border-white/15 text-xs font-bold">
            Paket: <span class="capitalize font-black text-emerald-400">Business Exclusive</span>
        </div>
    </div>

    {{-- Log Table Card --}}
    <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i data-lucide="history" class="w-5 h-5 text-slate-500"></i>
                Riwayat Aktivitas Terkini
            </h3>
            <span class="text-xs text-slate-400 font-medium">Menampilkan 50 aktivitas terbaru</span>
        </div>

        @if($logs->isEmpty())
            <div class="py-16 text-center">
                <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400">
                    <i data-lucide="file-text" class="w-8 h-8"></i>
                </div>
                <p class="text-sm font-bold text-slate-500">Belum ada log aktivitas</p>
                <p class="text-xs text-slate-400 mt-1">Aktivitas penting anggota tim Anda akan tercatat di sini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100">
                            <th class="pb-3 text-xs font-bold text-slate-400 uppercase tracking-wider">Waktu</th>
                            <th class="pb-3 text-xs font-bold text-slate-400 uppercase tracking-wider">Aktivitas & Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach($logs as $log)
                            <tr>
                                <td class="py-4 whitespace-nowrap text-xs font-semibold text-slate-400">
                                    {{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB
                                </td>
                                <td class="py-4">
                                    <div class="flex items-center gap-2.5">
                                        {{-- Visual indicator based on action type --}}
                                        @if(Str::contains($log->action, 'menghapus'))
                                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0"></span>
                                        @elseif(Str::contains($log->action, 'mengubah') || Str::contains($log->action, 'edit'))
                                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                                        @elseif(Str::contains($log->action, 'mengirim') || Str::contains($log->action, 'tambah'))
                                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                                        @else
                                            <span class="w-2.5 h-2.5 rounded-full bg-blue-500 shrink-0"></span>
                                        @endif
                                        
                                        <span class="text-sm font-semibold text-slate-700">
                                            {{ $log->action }}
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination Links --}}
            <div class="mt-6">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
