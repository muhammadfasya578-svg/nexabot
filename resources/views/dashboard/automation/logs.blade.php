@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-7xl mx-auto">
        <!-- Breadcrumbs -->
        <nav class="flex text-xs font-bold text-slate-400 mb-6 gap-1.5 uppercase tracking-wider">
            <a href="{{ route('dashboard.automation.index') }}" class="hover:text-slate-800 transition">Automation</a>
            <span class="text-slate-355 text-slate-300">/</span>
            <span class="text-slate-800">{{ $automation->name }}</span>
            <span class="text-slate-355 text-slate-300">/</span>
            <span class="text-slate-400">Execution History</span>
        </nav>

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mb-2">Execution Logs: {{ $automation->name }}</h1>
                <p class="text-slate-500 text-sm">Track runs, trace node actions, inspect JSON data payloads, and debug errors</p>
            </div>
            <div class="mt-4 md:mt-0 flex gap-2">
                <a href="{{ route('dashboard.automation.builder', $automation->id) }}" class="inline-flex items-center px-4 py-2.5 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 hover:text-slate-950 transition font-bold text-xs shadow-sm gap-2">
                    <i data-lucide="edit-2" class="w-4 h-4 text-emerald-600"></i>
                    Open Canvas
                </a>
                <a href="{{ route('dashboard.automation.index') }}" class="inline-flex items-center px-4 py-2.5 border border-slate-200 text-slate-650 hover:bg-slate-50 rounded-xl font-bold text-xs transition">
                    Back to Overview
                </a>
            </div>
        </div>

        <!-- History Table -->
        <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm">
            <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-800">Runs History Log</h2>
            </div>

            @if($executions->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Execution ID</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Status</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Start Time</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">End Time</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Runtime</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Trace</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($executions as $run)
                                <tr class="hover:bg-slate-50/30 transition-colors">
                                    <td class="px-6 py-4 font-mono text-xs text-slate-400">
                                        #{{ str_pad($run->id, 6, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center text-xs font-bold 
                                            @if($run->status === 'completed') text-emerald-600
                                            @elseif($run->status === 'running') text-amber-600
                                            @else text-rose-600
                                            @endif">
                                            <span class="w-1.5 h-1.5 rounded-full mr-1.5 
                                                @if($run->status === 'completed') bg-emerald-500
                                                @elseif($run->status === 'running') bg-amber-500
                                                @else bg-rose-500
                                                @endif"></span>
                                            {{ ucfirst($run->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-700 font-medium">
                                        {{ $run->started_at->format('d M Y H:i:s') }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-500">
                                        {{ $run->completed_at ? $run->completed_at->format('d M Y H:i:s') : '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 font-mono text-xs">
                                        {{ $run->execution_time }} ms
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('dashboard.automation.execution-details', $run->id) }}" 
                                           class="inline-flex items-center gap-1 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-lg font-bold text-xs transition">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            <span>Trace Steps</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @if($executions->hasPages())
                    <div class="px-6 py-4 border-t border-slate-100">
                        {{ $executions->links() }}
                    </div>
                @endif
            @else
                <div class="px-6 py-16 text-center text-slate-500">
                    <i data-lucide="database-backup" class="w-12 h-12 mx-auto mb-4 text-slate-400"></i>
                    <p class="text-sm">No execution logs found for this workflow yet.</p>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endsection
