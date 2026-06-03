@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-5xl mx-auto">
        <!-- Breadcrumbs -->
        <nav class="flex text-xs font-bold text-slate-400 mb-6 gap-1.5 uppercase tracking-wider">
            <a href="{{ route('dashboard.automation.index') }}" class="hover:text-slate-800 transition">Automation</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-800">Mock Spreadsheets</span>
        </nav>

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mb-2">Mock Google Sheets</h1>
                <p class="text-slate-500 text-sm">Data written by <strong class="text-slate-700">Sheets Write</strong> nodes during workflow execution appears here as simulated spreadsheet rows.</p>
            </div>
            <div class="mt-4 md:mt-0">
                <a href="{{ route('dashboard.automation.index') }}" class="inline-flex items-center px-4 py-2.5 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 hover:text-slate-950 transition font-bold text-xs shadow-sm gap-2">
                    <i data-lucide="arrow-left" class="w-4 h-4 text-emerald-600"></i>
                    Back to Automation
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 text-emerald-800 rounded-xl text-sm">
                {{ session('success') }}
            </div>
        @endif

        <!-- Sheets List -->
        <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm">
            <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50 flex items-center gap-3">
                <i data-lucide="table" class="w-5 h-5 text-emerald-600"></i>
                <h2 class="text-lg font-bold text-slate-800">Your Mock Spreadsheets</h2>
            </div>

            @if($sheets->count() > 0)
                <div class="divide-y divide-slate-100">
                    @foreach($sheets as $sheet)
                        <div class="flex items-center justify-between px-6 py-5 hover:bg-slate-50/30 transition-colors">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 bg-emerald-50 border border-emerald-100 rounded-xl flex items-center justify-center shrink-0">
                                    <i data-lucide="file-spreadsheet" class="w-5 h-5 text-emerald-600"></i>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-800 text-base">{{ $sheet->name }}</div>
                                    <div class="text-xs text-slate-400 mt-1 font-medium">
                                        {{ count($sheet->data ?? []) }} rows &bull; Last updated {{ $sheet->updated_at->diffForHumans() }}
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <a href="{{ route('dashboard.automation.sheets.show', $sheet->id) }}" 
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-lg font-bold text-xs transition">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    <span>View Rows</span>
                                </a>
                                <form action="{{ route('dashboard.automation.sheets.destroy', $sheet->id) }}" method="POST" onsubmit="return confirm('Delete this mock spreadsheet? All rows will be lost.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg font-bold text-xs transition">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        <span>Delete</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                @if($sheets->hasPages())
                    <div class="px-6 py-4 border-t border-slate-100">
                        {{ $sheets->links() }}
                    </div>
                @endif
            @else
                <div class="px-6 py-16 text-center">
                    <div class="w-16 h-16 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-slate-100">
                        <i data-lucide="file-spreadsheet" class="w-8 h-8 text-slate-400"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 mb-1">No Spreadsheets Yet</h3>
                    <p class="text-slate-500 text-sm max-w-sm mx-auto mb-6">
                        Mock spreadsheets are created automatically when a <strong class="text-slate-700">Sheets Write</strong> node runs in your workflow. Build a workflow that includes a Sheets Write node and trigger it to see data here.
                    </p>
                    <a href="{{ route('dashboard.automation.index') }}" class="inline-flex items-center px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl transition font-bold text-xs shadow-md shadow-emerald-500/10">
                        Go to Workflows
                    </a>
                </div>
            @endif
        </div>

        <!-- Explanation Card -->
        <div class="mt-6 bg-amber-50 border border-amber-100/50 rounded-2xl p-5 shadow-sm">
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 bg-amber-100 border border-amber-200 rounded-xl flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="info" class="w-5 h-5 text-amber-700"></i>
                </div>
                <div>
                    <h3 class="font-bold text-amber-800 text-sm mb-1">About Mock Google Sheets</h3>
                    <p class="text-amber-700/90 text-sm leading-relaxed">
                        This feature simulates Google Sheets integration. In production, you would connect a real Google Service Account OAuth token. For now, all data written by the <strong class="text-amber-900">Sheets Write</strong> node is stored in the database and displayed here in a spreadsheet-like view so you can verify your automation logic is working correctly.
                    </p>
                </div>
            </div>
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
