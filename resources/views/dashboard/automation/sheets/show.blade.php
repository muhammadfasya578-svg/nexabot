@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-7xl mx-auto">
        <!-- Breadcrumbs -->
        <nav class="flex text-xs font-bold text-slate-400 mb-6 gap-1.5 uppercase tracking-wider">
            <a href="{{ route('dashboard.automation.index') }}" class="hover:text-slate-800 transition">Automation</a>
            <span class="text-slate-300">/</span>
            <a href="{{ route('dashboard.automation.sheets.index') }}" class="hover:text-slate-800 transition">Mock Spreadsheets</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-850 text-slate-800">{{ $sheet->name }}</span>
        </nav>

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mb-2">{{ $sheet->name }}</h1>
                <p class="text-slate-500 text-sm">Showing simulated row records inside this mock Google Spreadsheet.</p>
            </div>
            <div class="mt-4 md:mt-0">
                <a href="{{ route('dashboard.automation.sheets.index') }}" class="inline-flex items-center px-4 py-2.5 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 hover:text-slate-950 transition font-bold text-xs shadow-sm gap-2">
                    <i data-lucide="arrow-left" class="w-4 h-4 text-emerald-600"></i>
                    Back to Spreadsheets
                </a>
            </div>
        </div>

        <!-- Table Display -->
        <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm">
            <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <div class="flex items-center gap-3">
                    <i data-lucide="table-properties" class="w-5 h-5 text-emerald-600"></i>
                    <h2 class="text-lg font-bold text-slate-800">Spreadsheet Rows ({{ count($sheet->data ?? []) }})</h2>
                </div>
            </div>

            @if(count($sheet->data ?? []) > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        @php
                            // Inspect keys of first row for headers
                            $headers = array_keys($sheet->data[0]);
                        @endphp
                        <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider"># Row</th>
                                @foreach($headers as $header)
                                    <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider">{{ ucfirst($header) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($sheet->data as $index => $row)
                                <tr class="hover:bg-slate-50/30 transition-colors">
                                    <td class="px-6 py-4 text-slate-400 font-mono text-xs">{{ $index + 1 }}</td>
                                    @foreach($headers as $header)
                                        <td class="px-6 py-4 text-slate-800 font-semibold">
                                            @if(is_array($row[$header]))
                                                <span class="text-[11px] font-mono text-slate-500 bg-slate-100 px-2 py-1 rounded">
                                                    {{ json_encode($row[$header]) }}
                                                </span>
                                            @else
                                                {{ $row[$header] }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-16 text-center text-slate-500">
                    <i data-lucide="info" class="w-12 h-12 mx-auto mb-4 text-slate-400"></i>
                    <p class="text-sm">This spreadsheet is empty. No rows have been written yet.</p>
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
