@extends('dashboard.layout')

@section('title', 'AI Subscription Analytics')
@section('page_title', 'AI Usage Analytics')

@section('content')
<div class="px-6 py-6 max-w-7xl mx-auto space-y-8 overflow-y-auto h-[calc(100vh-5rem)]">
    
    {{-- Top navigation tabs for AI Sub --}}
    <div class="flex items-center gap-2 border-b border-slate-100 pb-px">
        <a href="{{ route('dashboard.ai-subscription.index') }}" class="px-4 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-medium text-sm transition font-semibold">
            Overview & Upgrade
        </a>
        <a href="{{ route('dashboard.ai-subscription.analytics') }}" class="px-4 py-2 border-b-2 border-purple-600 text-purple-600 font-bold text-sm transition">
            Usage Analytics
        </a>
        <a href="{{ route('dashboard.ai-subscription.billing') }}" class="px-4 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-medium text-sm transition font-semibold">
            Billing History
        </a>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="p-6 bg-white border border-slate-100 rounded-[2rem] shadow-sm flex flex-col justify-between h-full">
            <div class="flex items-start justify-between gap-3">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider leading-snug pt-1">Total Request AI (Bulan Ini)</span>
                <span class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                    <i data-lucide="cpu" class="w-5 h-5"></i>
                </span>
            </div>
            <div class="mt-4">
                <h3 class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ $usageStats['text_usage'] + $usageStats['vision_usage'] }}</h3>
                <p class="text-[11px] text-slate-400 mt-1">Permintaan teks dan gambar diproses.</p>
            </div>
        </div>

        <div class="p-6 bg-white border border-slate-100 rounded-[2rem] shadow-sm flex flex-col justify-between h-full">
            <div class="flex items-start justify-between gap-3">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider leading-snug pt-1">Vision AI Terpakai</span>
                <span class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <i data-lucide="eye" class="w-5 h-5"></i>
                </span>
            </div>
            <div class="mt-4">
                <h3 class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ $usageStats['vision_usage'] }}</h3>
                <p class="text-[11px] text-slate-400 mt-1">
                    @if($usageStats['vision_limit'] > 0)
                        Batas kuota bulanan: {{ $usageStats['vision_limit'] }}
                    @elseif($usageStats['vision_limit'] === -1)
                        Batas kuota bulanan: Unlimited
                    @else
                        Tidak didukung oleh paket Anda.
                    @endif
                </p>
            </div>
        </div>

        <div class="p-6 bg-white border border-slate-100 rounded-[2rem] shadow-sm flex flex-col justify-between h-full">
            <div class="flex items-start justify-between gap-3">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider leading-snug pt-1">Model AI Utama</span>
                <span class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <i data-lucide="sparkles" class="w-5 h-5"></i>
                </span>
            </div>
            <div class="mt-4">
                <h3 class="text-xl font-extrabold text-slate-900 truncate">
                    {{ $modelBreakdown->first()?->model_used ?? 'Gemma-4 / Qwen' }}
                </h3>
                <p class="text-[11px] text-slate-400 mt-1">Model AI paling sering digunakan.</p>
            </div>
        </div>
    </div>

    {{-- Detail breakdown --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        {{-- Feature usage breakdown --}}
        <div class="bg-white border border-slate-100 rounded-[2rem] shadow-sm p-8 space-y-6">
            <div>
                <h4 class="font-extrabold text-slate-900 text-lg">Penggunaan Berdasarkan Fitur</h4>
                <p class="text-xs text-slate-400 mt-1">Detail request AI berdasarkan jenis fitur yang digunakan.</p>
            </div>

            @if($featureBreakdown->isEmpty())
                <div class="py-12 text-center text-slate-400 text-xs">
                    Belum ada data penggunaan fitur AI.
                </div>
            @else
                <div class="space-y-4">
                    @foreach($featureBreakdown as $fb)
                        <div class="space-y-2">
                            <div class="flex justify-between items-center text-xs">
                                <span class="font-bold text-slate-700 uppercase tracking-wider">{{ str_replace('_', ' ', $fb->feature) }}</span>
                                <span class="font-extrabold text-slate-500 bg-slate-50 px-2 py-0.5 rounded border border-slate-100">{{ $fb->count }} request</span>
                            </div>
                            <div class="w-full h-2 bg-slate-50 border border-slate-100 rounded-full overflow-hidden">
                                @php
                                    $maxCount = $featureBreakdown->max('count') ?: 1;
                                    $pct = min(100, round(($fb->count / $maxCount) * 100));
                                @endphp
                                <div class="h-full bg-purple-500 rounded-full" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Model usage breakdown --}}
        <div class="bg-white border border-slate-100 rounded-[2rem] shadow-sm p-8 space-y-6">
            <div>
                <h4 class="font-extrabold text-slate-900 text-lg">Model AI Terpopuler</h4>
                <p class="text-xs text-slate-400 mt-1">Model model AI yang digunakan untuk memproses request.</p>
            </div>

            @if($modelBreakdown->isEmpty())
                <div class="py-12 text-center text-slate-400 text-xs">
                    Belum ada data model AI yang digunakan.
                </div>
            @else
                <div class="space-y-4">
                    @foreach($modelBreakdown as $mb)
                        <div class="flex items-center justify-between p-3.5 bg-slate-50/50 border border-slate-50 rounded-2xl">
                            <div class="flex items-center gap-3">
                                <span class="w-2.5 h-2.5 rounded-full bg-purple-500 shrink-0"></span>
                                <span class="text-xs font-bold text-slate-800">{{ $mb->model_used }}</span>
                            </div>
                            <span class="text-xs font-extrabold text-slate-500">{{ $mb->count }} request</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
