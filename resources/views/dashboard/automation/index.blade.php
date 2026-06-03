@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8 gap-4">
            <div>
                <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight mb-2">Visual Automation Builder</h1>
                <p class="text-slate-500 text-sm">Create smart, visual, no-code workflows to automate your WhatsApp communication</p>
            </div>
            <div class="mt-4 md:mt-0 flex flex-wrap gap-2.5">
                <a href="{{ route('dashboard.automation.sheets.index') }}" class="inline-flex items-center px-4 py-2.5 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 hover:text-slate-950 transition font-bold text-xs shadow-sm gap-2">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    Mock Sheets ({{ $mockSheetsCount }})
                </a>
                <a href="{{ route('dashboard.automation.create') }}" class="inline-flex items-center px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl transition shadow-md shadow-emerald-500/10 font-bold text-xs gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    New Workflow
                </a>
            </div>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Total Workflows</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $totalWorkflows }}</p>
                </div>
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center shrink-0">
                    <i data-lucide="workflow" class="w-5 h-5"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Active Bots</p>
                    <p class="text-3xl font-extrabold text-emerald-600">{{ $activeWorkflows }}</p>
                </div>
                <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center shrink-0">
                    <i data-lucide="toggle-right" class="w-5 h-5"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Executed Today</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $executedToday }}</p>
                </div>
                <div class="w-12 h-12 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center shrink-0">
                    <i data-lucide="play" class="w-5 h-5"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Success Rate</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $successRate }}%</p>
                </div>
                <div class="w-12 h-12 bg-sky-50 text-sky-600 rounded-xl flex items-center justify-center shrink-0">
                    <i data-lucide="activity" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 text-emerald-800 rounded-xl text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 bg-rose-50 border border-rose-100 text-rose-800 rounded-xl text-sm">
                {{ session('error') }}
            </div>
        @endif

        <!-- Workflows Table -->
        <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden mb-8">
            <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <h2 class="text-lg font-bold text-slate-800">Your Automated Workflows</h2>
            </div>

            @if($workflows->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Workflow Name</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Status</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Total Runs</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Created</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($workflows as $workflow)
                                <tr class="hover:bg-slate-50/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-slate-800 text-base">{{ $workflow->name }}</div>
                                        <div class="text-slate-400 text-xs mt-0.5">{{ Str::limit($workflow->description ?: 'No description provided', 60) }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border 
                                            {{ $workflow->status === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-slate-50 text-slate-500 border-slate-200' }}">
                                            <span class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $workflow->status === 'active' ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ ucfirst($workflow->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-slate-700">
                                        {{ $workflow->executions_count }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-400 text-xs">
                                        {{ $workflow->created_at->format('d M Y H:i') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3.5">
                                            <!-- Toggle Status -->
                                            <form action="{{ route('dashboard.automation.toggle', $workflow->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="text-xs px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg font-bold transition">
                                                    {{ $workflow->status === 'active' ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>

                                            <!-- Builder -->
                                            <a href="{{ route('dashboard.automation.builder', $workflow->id) }}" class="text-blue-600 hover:text-blue-700 font-bold flex items-center gap-1 text-xs">
                                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                                                <span>Canvas</span>
                                            </a>

                                            <!-- Logs -->
                                            <a href="{{ route('dashboard.automation.logs', $workflow->id) }}" class="text-purple-600 hover:text-purple-700 font-bold flex items-center gap-1 text-xs">
                                                <i data-lucide="history" class="w-4 h-4"></i>
                                                <span>Logs</span>
                                            </a>

                                            <!-- Duplicate -->
                                            <form action="{{ route('dashboard.automation.duplicate', $workflow->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="text-slate-450 text-slate-400 hover:text-slate-600 transition" title="Duplicate">
                                                    <i data-lucide="copy" class="w-4 h-4"></i>
                                                </button>
                                            </form>

                                            <!-- Delete -->
                                            <form action="{{ route('dashboard.automation.destroy', $workflow->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete workflow permanent?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-slate-400 hover:text-rose-600 transition" title="Delete">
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
                
                <!-- Pagination -->
                @if($workflows->hasPages())
                    <div class="px-6 py-4 border-t border-slate-100">
                        {{ $workflows->links() }}
                    </div>
                @endif
            @else
                <div class="px-6 py-16 text-center">
                    <div class="w-16 h-16 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-slate-100">
                        <i data-lucide="git-branch" class="w-8 h-8 text-slate-400"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 mb-1">No Workflows Created</h3>
                    <p class="text-slate-500 mb-6 max-w-sm mx-auto text-sm">Automate WhatsApp replies, contact tags, AI triggers, and external sheets in seconds.</p>
                    <a href="{{ route('dashboard.automation.create') }}" class="inline-flex items-center px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl transition font-bold text-xs shadow-md shadow-emerald-500/10">
                        Create Your First Workflow
                    </a>
                </div>
            @endif
        </div>

        <!-- Recent Runs Activity -->
        <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-800">Live Execution Activity</h2>
            </div>
            
            @if($recentActivity->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase">Execution ID</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase">Workflow</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase">Trigger</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase">Execution Status</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase">Duration</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase">Executed At</th>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase">Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($recentActivity as $run)
                                <tr class="hover:bg-slate-50/30 transition-colors">
                                    <td class="px-6 py-4 font-mono text-xs text-slate-400">
                                        #{{ str_pad($run->id, 6, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td class="px-6 py-4 font-bold text-slate-800">
                                        {{ $run->automation->name }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 bg-slate-50 border border-slate-200 text-slate-600 rounded-lg text-xs font-semibold">
                                            Message Received
                                        </span>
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
                                        {{ $run->execution_time }} ms
                                    </td>
                                    <td class="px-6 py-4 text-slate-400 text-xs">
                                        {{ $run->created_at->diffForHumans() }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('dashboard.automation.execution-details', $run->id) }}" class="text-blue-600 hover:text-blue-700 font-bold text-xs flex items-center gap-1">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            <span>Trace</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-12 text-center text-slate-450 text-slate-400">
                    No recent executions. Trigger your workflows to monitor execution logs in real-time.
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
