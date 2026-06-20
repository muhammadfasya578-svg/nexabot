@extends('dashboard.layout')

@section('title', 'Detail Campaign Follow Up')
@section('page_title', 'Detail Campaign Follow Up')

@section('content')
<div class="space-y-8 animate-fadeIn">

    {{-- Back Link & Campaign Meta --}}
    <div class="flex flex-col gap-4">
        <a href="{{ route('dashboard.follow-up.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-slate-800 transition">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            Kembali ke AI Follow Up
        </a>
        
        <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="space-y-2">
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $campaign->name }}</h1>
                    @if($campaign->is_active)
                        <span class="px-2.5 py-0.5 bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold rounded-full uppercase tracking-wider">Aktif</span>
                    @else
                        <span class="px-2.5 py-0.5 bg-slate-100 border border-slate-200 text-slate-500 text-[10px] font-bold rounded-full uppercase tracking-wider">Muted</span>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-semibold text-slate-400">
                    <span class="flex items-center gap-1.5"><i data-lucide="help-circle" class="w-3.5 h-3.5"></i> Kondisi: {{ ucfirst(str_replace('_', ' ', $campaign->run_condition)) }}</span>
                    <span class="flex items-center gap-1.5"><i data-lucide="clock" class="w-3.5 h-3.5"></i> Delay: {{ $campaign->delay_value }} {{ $campaign->delay_unit }}</span>
                    <span class="flex items-center gap-1.5"><i data-lucide="repeat" class="w-3.5 h-3.5"></i> Maks: {{ $campaign->max_follow_up }}x</span>
                    <span class="flex items-center gap-1.5"><i data-lucide="compass" class="w-3.5 h-3.5"></i> Mode: {{ $campaign->follow_up_mode === 'once' ? 'Sekali Saja' : ($campaign->follow_up_mode === 'periodic' ? 'Berkala' : 'Setiap Kali Diam') }}</span>
                    <span class="flex items-center gap-1.5"><i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Mulai Ulang Setelah Dibalas: {{ $campaign->reset_on_reply ? 'Ya' : 'Tidak' }}</span>
                    @if(($campaign->follow_up_mode ?? 'once') === 'continuous')
                        <span class="flex items-center gap-1.5"><i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Maks Pengulangan: {{ $campaign->max_cycles == 999999 ? 'Unlimited' : $campaign->max_cycles . 'x' }}</span>
                    @endif
                    <span class="flex items-center gap-1.5"><i data-lucide="sparkles" class="w-3.5 h-3.5"></i> AI Adaptif: {{ $campaign->adaptive_ai ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
            </div>
            <div class="flex gap-3 shrink-0">
                <a href="{{ route('dashboard.follow-up.edit', $campaign->id) }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition duration-200 flex items-center gap-2">
                    <i data-lucide="edit" class="w-4 h-4"></i>
                    Edit Setelan
                </a>
            </div>
        </div>
    </div>

    {{-- AI Instruction Card --}}
    <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm">
        <h3 class="font-extrabold text-slate-900 text-sm mb-3">Instruksi AI Agent</h3>
        <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 text-xs font-medium text-slate-600 leading-relaxed italic">
            "{{ $campaign->ai_instruction }}"
        </div>
    </div>

    {{-- Tracked Customers list --}}
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-50 flex items-center justify-between">
            <h3 class="font-extrabold text-slate-900 text-base">Pelanggan yang Sedang Diikuti</h3>
            <span class="text-xs font-semibold text-slate-400">Total: {{ $customers->total() }}</span>
        </div>

        @if($customers->isEmpty())
            <div class="py-16 text-center">
                <div class="w-14 h-14 bg-slate-50 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="users" class="w-7 h-7"></i>
                </div>
                <h4 class="font-extrabold text-slate-800 text-sm">Belum Ada Pelanggan</h4>
                <p class="text-xs text-slate-400 max-w-sm mx-auto mt-2">Sistem follow-up akan otomatis memasukkan pelanggan yang memenuhi kriteria campaign ini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-100">
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider">Nama Pelanggan</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider text-center">Jumlah Follow Up</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider">Terakhir Follow Up</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider">Jadwal Berikutnya</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider text-center">Status</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach($customers as $item)
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900 text-sm">{{ $item->contact->name ?? 'Pelanggan' }}</div>
                                    <div class="text-[10px] text-slate-400 font-semibold mt-0.5">{{ $item->contact->display_phone }}</div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="text-xs font-extrabold text-slate-800">{{ $item->follow_up_count }} / {{ $campaign->max_follow_up }}</div>
                                    @if(($campaign->follow_up_mode ?? 'once') === 'continuous')
                                        <div class="text-[9px] text-slate-400 font-bold mt-0.5">Pengulangan: {{ $item->cycle_count }} / {{ $campaign->max_cycles == 999999 ? '∞' : $campaign->max_cycles }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs font-semibold text-slate-500">
                                    {{ $item->last_follow_up_at ? $item->last_follow_up_at->format('d/m/Y H:i') : '-' }}
                                </td>
                                <td class="px-6 py-4 text-xs font-semibold text-slate-500">
                                    {{ $item->next_follow_up_at ? $item->next_follow_up_at->format('d/m/Y H:i') : '-' }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    @php
                                        $badgeClass = match($item->status) {
                                            'scheduled' => 'bg-blue-50 border-blue-200 text-blue-700',
                                            'waiting' => 'bg-amber-50 border-amber-200 text-amber-700',
                                            'replied' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
                                            'converted' => 'bg-teal-50 border-teal-200 text-teal-700',
                                            'completed' => 'bg-slate-50 border-slate-200 text-slate-600',
                                            'stopped' => 'bg-rose-50 border-rose-200 text-rose-700',
                                            default => 'bg-slate-50 border-slate-200 text-slate-600'
                                        };
                                        $statusText = match($item->status) {
                                            'scheduled' => 'Scheduled',
                                            'waiting' => 'Waiting',
                                            'replied' => 'Replied',
                                            'converted' => 'Converted',
                                            'completed' => 'Completed',
                                            'stopped' => 'Stopped',
                                            default => ucfirst($item->status)
                                        };
                                    @endphp
                                    <span class="inline-flex px-2 py-0.5 border {{ $badgeClass }} text-[10px] font-bold rounded-full uppercase tracking-wider">
                                        {{ $statusText }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('dashboard.follow-up.customer', $item->id) }}" class="p-1.5 hover:bg-slate-100 text-slate-500 hover:text-slate-800 rounded-lg transition" title="Lihat History & Chat">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                        @if(in_array($item->status, ['waiting', 'scheduled']))
                                            <form action="{{ route('dashboard.follow-up.customer.stop', $item->id) }}" method="POST" onsubmit="return confirm('Hentikan follow-up otomatis untuk pelanggan ini?')" class="inline">
                                                @csrf
                                                <button type="submit" class="p-1.5 hover:bg-rose-50 text-slate-500 hover:text-rose-600 rounded-lg transition" title="Hentikan Follow Up">
                                                    <i data-lucide="ban" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($customers->hasPages())
                <div class="px-6 py-4 border-t border-slate-50">
                    {{ $customers->links() }}
                </div>
            @endif
        @endif
    </div>

</div>
@endsection
