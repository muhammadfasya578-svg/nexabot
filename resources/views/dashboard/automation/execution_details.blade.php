@extends('dashboard.layout')

@section('title', 'Detail Eksekusi: #' . $execution->id)
@section('page_title', 'Detail Eksekusi')

@section('content')
<div class="space-y-8 animate-fadeIn text-slate-800">
    <!-- Breadcrumbs -->
    <nav class="flex text-[10px] font-bold text-slate-400 mb-6 gap-1.5 uppercase tracking-wider">
        <a href="{{ route('dashboard.automation.index') }}" class="hover:text-slate-800 transition">Otomasi</a>
        <span class="text-slate-300">/</span>
        <a href="{{ route('dashboard.automation.logs', $automation->id) }}" class="hover:text-slate-800 transition">{{ $automation->name }}</a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-850">Eksekusi #{{ $execution->id }}</span>
    </nav>

    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between pb-6 border-b border-slate-100 gap-4">
        <div>
            <div class="flex items-center gap-3 mb-2 flex-wrap">
                <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Trace Eksekusi #{{ str_pad($execution->id, 6, '0', STR_PAD_LEFT) }}</h1>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold border 
                    @if($execution->status === 'completed') bg-emerald-50 text-emerald-700 border-emerald-100
                    @elseif($execution->status === 'running') bg-amber-50 text-amber-700 border-amber-100
                    @else bg-rose-50 text-rose-700 border-rose-100
                    @endif">
                    {{ $execution->status === 'completed' ? 'Sukses' : ($execution->status === 'running' ? 'Berjalan' : 'Gagal') }}
                </span>
            </div>
            <p class="text-slate-400 text-xs font-medium">
                Workflow: <span class="text-slate-800 font-bold">{{ $automation->name }}</span> &bull; 
                Runtime: <span class="text-slate-800 font-bold">{{ $execution->execution_time }} ms</span>
            </p>
        </div>
        <div>
            <a href="{{ route('dashboard.automation.logs', $automation->id) }}" class="px-4 py-2.5 bg-white border border-slate-150 text-slate-600 hover:bg-slate-50 rounded-2xl font-bold text-xs transition duration-200 shadow-sm">
                Kembali ke Logs
            </a>
        </div>
    </div>

    <!-- Node executions trace -->
    <div class="space-y-6 max-w-4xl">
        <h2 class="text-sm font-extrabold text-slate-800 mb-4">Langkah Alur Kerja yang Dilalui</h2>

        @forelse($logs as $index => $log)
            @php
                $node = $automation->nodes()->where('node_id', $log->node_id)->first();
                $nodeType = $node ? $node->node_type : 'unknown';
                $labels = [
                    'message_received' => 'Pelanggan Mengirim Pesan',
                    'contact_created' => 'Ada Pelanggan Baru',
                    'contains_text' => 'Pesan Mengandung Kata Tertentu',
                    'has_tag' => 'Pelanggan Memiliki Label',
                    'send_message' => 'Kirim Pesan WhatsApp',
                    'generate_ai_reply' => 'Biarkan AI Membalas',
                    'delay' => 'Tunggu Sebelum Lanjut',
                    'add_tag' => 'Tambahkan Label Pelanggan',
                    'sheets_write' => 'Simpan ke Data Tersimpan',
                    'webhook' => 'Kirim Data ke Aplikasi Lain',
                    'wait_reply' => 'Tunggu Balasan Pelanggan',
                    'notify_admin' => 'Kirim Notifikasi Admin'
                ];
                $indLabel = $labels[$nodeType] ?? str_replace('_', ' ', ucfirst($nodeType));
            @endphp
            <div class="flex gap-4">
                <!-- Progress Timeline Line -->
                <div class="flex flex-col items-center">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs shadow-sm shrink-0 border
                        @if($log->status === 'completed') bg-emerald-50 text-emerald-600 border-emerald-200
                        @elseif($log->status === 'running') bg-amber-50 text-amber-600 border-amber-200
                        @else bg-rose-50 text-rose-600 border-rose-200
                        @endif">
                        {{ $index + 1 }}
                    </div>
                    @if(!$loop->last)
                        <div class="w-0.5 grow bg-slate-100 my-2"></div>
                    @endif
                </div>

                <!-- Node Card -->
                <div class="grow bg-white border border-slate-100 rounded-3xl p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
                        <div>
                            <h3 class="font-extrabold text-slate-800 text-sm">
                                {{ $indLabel }} 
                                <span class="text-[10px] font-mono font-normal text-slate-400 ml-1">({{ $log->node_id }})</span>
                            </h3>
                            <p class="text-[9px] text-slate-450 text-slate-400 font-mono mt-0.5">{{ $log->created_at->format('Y-m-d H:i:s.u') }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-xl text-[10px] font-bold uppercase tracking-wider
                            @if($log->status === 'completed') bg-emerald-50 text-emerald-700
                            @elseif($log->status === 'running') bg-amber-50 text-amber-700
                            @else bg-rose-50 text-rose-700
                            @endif">
                            {{ $log->status === 'completed' ? 'Sukses' : ($log->status === 'running' ? 'Berjalan' : 'Gagal') }}
                        </span>
                    </div>

                    <!-- Error Message if present -->
                    @if($log->error_message)
                        <div class="mb-4 p-3.5 bg-rose-55 bg-rose-50 border border-rose-100 rounded-2xl text-[11px] text-rose-700 font-mono leading-relaxed">
                            <span class="font-bold block mb-1">⚠️ Detail Error:</span>
                            {{ $log->error_message }}
                        </div>
                    @endif

                    <!-- Collapsible Input/Output Logs -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3" x-data="{ openIn: false, openOut: false }">
                        <!-- Input Payload -->
                        <div class="bg-slate-50 border border-slate-50 rounded-2xl p-3.5">
                            <div class="flex justify-between items-center mb-1">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Payload Input</span>
                                <button @click="openIn = !openIn" class="text-[10px] text-emerald-600 hover:text-emerald-700 font-bold transition">
                                    <span x-show="!openIn">Lihat JSON</span>
                                    <span x-show="openIn">Sembunyikan</span>
                                </button>
                            </div>
                            <div x-show="openIn" class="mt-2 text-xs font-mono bg-slate-900 p-2.5 rounded-xl overflow-x-auto text-slate-200 max-h-48 shadow-inner">
                                <pre>{{ json_encode($log->input_data, JSON_PRETTY_PRINT) }}</pre>
                            </div>
                            <div x-show="!openIn" class="text-xs text-slate-800 font-medium truncate mt-1">
                                @if(isset($log->input_data['text']))
                                    Pesan Masuk: <span class="text-slate-500 font-normal">"{{ $log->input_data['text'] }}"</span>
                                @else
                                    Context Payload Pemicu
                                @endif
                            </div>
                        </div>

                        <!-- Output Payload -->
                        <div class="bg-slate-50 border border-slate-50 rounded-2xl p-3.5">
                            <div class="flex justify-between items-center mb-1">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Output Modul</span>
                                <button @click="openOut = !openOut" class="text-[10px] text-emerald-600 hover:text-emerald-700 font-bold transition">
                                    <span x-show="!openOut">Lihat JSON</span>
                                    <span x-show="openOut">Sembunyikan</span>
                                </button>
                            </div>
                            <div x-show="openOut" class="mt-2 text-xs font-mono bg-slate-900 p-2.5 rounded-xl overflow-x-auto text-slate-200 max-h-48 shadow-inner">
                                <pre>{{ json_encode($log->output_data, JSON_PRETTY_PRINT) }}</pre>
                            </div>
                            <div x-show="!openOut" class="text-xs text-slate-800 font-medium truncate mt-1">
                                @if(isset($log->output_data['message']))
                                    @if(in_array($nodeType, ['message_received', 'contact_created', 'manual_trigger']))
                                        Pesan Diterima: <span class="text-slate-500 font-normal">"{{ $log->output_data['message'] }}"</span>
                                    @else
                                        Pesan Keluar: <span class="text-slate-500 font-normal">"{{ $log->output_data['message'] }}"</span>
                                    @endif
                                @elseif(isset($log->output_data['ai_reply']))
                                    Draft Balasan AI: <span class="text-slate-500 font-normal">"{{ $log->output_data['ai_reply'] }}"</span>
                                @else
                                    -
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-12 text-slate-400 bg-white border border-slate-100 rounded-3xl font-medium">
                Belum ada langkah eksekusi yang dijalankan.
            </div>
        @endforelse
    </div>
</div>
@endsection
