@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-4xl mx-auto">
        <!-- Breadcrumbs -->
        <nav class="flex text-xs font-bold text-slate-400 mb-6 gap-1.5 uppercase tracking-wider">
            <a href="{{ route('dashboard.automation.index') }}" class="hover:text-slate-800 transition">Automation</a>
            <span class="text-slate-300">/</span>
            <a href="{{ route('dashboard.automation.logs', $automation->id) }}" class="hover:text-slate-800 transition">{{ $automation->name }}</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-400">Run #{{ $execution->id }}</span>
        </nav>

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8 pb-6 border-b border-slate-200 gap-4">
            <div>
                <div class="flex items-center gap-3 mb-2 flex-wrap">
                    <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Execution Trace #{{ str_pad($execution->id, 6, '0', STR_PAD_LEFT) }}</h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border 
                        @if($execution->status === 'completed') bg-emerald-50 text-emerald-700 border-emerald-100
                        @elseif($execution->status === 'running') bg-amber-50 text-amber-700 border-amber-100
                        @else bg-rose-50 text-rose-700 border-rose-100
                        @endif">
                        {{ ucfirst($execution->status) }}
                    </span>
                </div>
                <p class="text-slate-500 text-sm">
                    Workflow: <span class="text-slate-800 font-bold">{{ $automation->name }}</span> &bull; 
                    Runtime: <span class="text-slate-800 font-bold">{{ $execution->execution_time }} ms</span>
                </p>
            </div>
            <div class="mt-4 md:mt-0">
                <a href="{{ route('dashboard.automation.logs', $automation->id) }}" class="px-4 py-2.5 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl font-bold text-xs transition duration-200 shadow-sm">
                    Back to Logs
                </a>
            </div>
        </div>

        <!-- Node executions trace -->
        <div class="space-y-6">
            <h2 class="text-lg font-bold text-slate-800 mb-4">Step-by-Step Flow Path</h2>

            @forelse($logs as $index => $log)
                @php
                    $node = $automation->nodes()->where('node_id', $log->node_id)->first();
                    $nodeType = $node ? $node->node_type : 'unknown';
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
                            <div class="w-0.5 grow bg-slate-200 my-2"></div>
                        @endif
                    </div>

                    <!-- Node Card -->
                    <div class="grow bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                        <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
                            <div>
                                <h3 class="font-bold text-slate-800 text-base">
                                    {{ str_replace('_', ' ', ucfirst($nodeType)) }} 
                                    <span class="text-xs font-mono font-normal text-slate-400 ml-1">({{ $log->node_id }})</span>
                                </h3>
                                <p class="text-[10px] text-slate-400 font-mono mt-0.5">{{ $log->created_at->format('Y-m-d H:i:s.u') }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded text-[10px] font-bold uppercase tracking-wider
                                @if($log->status === 'completed') bg-emerald-50 text-emerald-700
                                @elseif($log->status === 'running') bg-amber-50 text-amber-700
                                @else bg-rose-50 text-rose-700
                                @endif">
                                {{ $log->status }}
                            </span>
                        </div>

                        <!-- Error Message if present -->
                        @if($log->error_message)
                            <div class="mb-4 p-3.5 bg-rose-50 border border-rose-100 rounded-xl text-xs text-rose-700 font-mono leading-relaxed">
                                <span class="font-bold block mb-1">⚠️ Error Details:</span>
                                {{ $log->error_message }}
                            </div>
                        @endif

                        <!-- Collapsible Input/Output Logs -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3" x-data="{ openIn: false, openOut: false }">
                            <!-- Input Payload -->
                            <div class="bg-slate-50 border border-slate-100 rounded-xl p-3.5">
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-xs font-bold text-slate-450 text-slate-450 text-slate-400 uppercase tracking-wider">Input Context</span>
                                    <button @click="openIn = !openIn" class="text-[10px] text-emerald-600 hover:text-emerald-700 font-bold transition">
                                        <span x-show="!openIn">Show JSON</span>
                                        <span x-show="openIn">Hide</span>
                                    </button>
                                </div>
                                <div x-show="openIn" class="mt-2 text-xs font-mono bg-slate-900 p-2.5 rounded-lg overflow-x-auto text-slate-200 max-h-48 shadow-inner">
                                    <pre>{{ json_encode($log->input_data, JSON_PRETTY_PRINT) }}</pre>
                                </div>
                                <div x-show="!openIn" class="text-xs text-slate-800 font-medium truncate mt-1">
                                    @if(isset($log->input_data['text']))
                                        Incoming: <span class="text-slate-650 font-normal">"{{ $log->input_data['text'] }}"</span>
                                    @else
                                        Trigger Payload Context
                                    @endif
                                </div>
                            </div>

                            <!-- Output Payload -->
                            <div class="bg-slate-50 border border-slate-100 rounded-xl p-3.5">
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Node Output</span>
                                    <button @click="openOut = !openOut" class="text-[10px] text-emerald-600 hover:text-emerald-700 font-bold transition">
                                        <span x-show="!openOut">Show JSON</span>
                                        <span x-show="openOut">Hide</span>
                                    </button>
                                </div>
                                <div x-show="openOut" class="mt-2 text-xs font-mono bg-slate-900 p-2.5 rounded-lg overflow-x-auto text-slate-200 max-h-48 shadow-inner">
                                    <pre>{{ json_encode($log->output_data, JSON_PRETTY_PRINT) }}</pre>
                                </div>
                                <div x-show="!openOut" class="text-xs text-slate-800 font-medium truncate mt-1">
                                    @if(isset($log->output_data['message']))
                                        Outbound Message: <span class="text-slate-650 font-normal">"{{ $log->output_data['message'] }}"</span>
                                    @elseif(isset($log->output_data['ai_reply']))
                                        AI Reply: <span class="text-slate-650 font-normal">"{{ $log->output_data['ai_reply'] }}"</span>
                                    @elseif(isset($log->output_data['match']))
                                        Match Result: <span class="text-slate-650 font-bold">{{ $log->output_data['match'] ? 'True' : 'False' }}</span>
                                    @elseif(isset($log->output_data['status']))
                                        Status: <span class="text-slate-650 font-semibold">{{ $log->output_data['status'] }}</span>
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-12 text-slate-500 bg-white border border-slate-100 rounded-2xl">
                    No steps have run for this execution yet.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
