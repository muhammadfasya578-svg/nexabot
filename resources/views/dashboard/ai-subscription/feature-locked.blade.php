@extends('dashboard.layout')

@section('title', 'Fitur AI Tidak Didukung')
@section('page_title', 'Upgrade Paket AI Diperlukan')

@section('content')
<div class="px-6 py-12 max-w-2xl mx-auto text-center space-y-6 h-[calc(100vh-5rem)] flex flex-col justify-center items-center">
    
    <div class="relative">
        <div class="absolute inset-0 bg-purple-500/10 rounded-full blur-2xl pointer-events-none scale-150"></div>
        <div class="relative w-20 h-20 bg-purple-55 text-purple-600 border border-purple-100 rounded-3xl flex items-center justify-center mx-auto shadow-sm">
            <i data-lucide="shield-alert" class="w-10 h-10"></i>
        </div>
    </div>

    <div class="space-y-2 max-w-lg">
        <span class="px-3 py-1 bg-purple-50 border border-purple-100 rounded-full text-purple-600 font-extrabold text-[10px] uppercase tracking-wider">Upgrade Required</span>
        <h2 class="text-2xl font-extrabold text-slate-900">Tingkatkan Paket AI Anda</h2>
        <p class="text-sm text-slate-500 leading-relaxed">
            Paket AI Anda saat ini (**{{ Auth::user()->activeAiSubscription()?->aiPlan?->name ?? 'AI Core' }}**) tidak mendukung fitur **{{ request()->query('feature') ?? 'Khusus' }}**.
        </p>
    </div>

    <div class="p-6 bg-slate-50 border border-slate-100 rounded-3xl w-full max-w-md text-left space-y-4">
        <h4 class="font-bold text-slate-800 text-sm">Fitur ini tersedia di paket:</h4>
        <ul class="space-y-2.5 text-xs text-slate-600">
            <li class="flex items-center gap-2">
                <span class="w-4 h-4 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">✓</span>
                <span class="font-semibold text-slate-850">AI Standard / Vision / Enterprise</span>
            </li>
        </ul>
        <p class="text-[11px] text-slate-400">Silakan upgrade paket AI Anda untuk membuka pembatasan fitur ini secara instan.</p>
    </div>

    <div class="flex flex-col sm:flex-row items-center gap-4 pt-2">
        <a href="{{ route('dashboard.ai-subscription.index') }}" class="px-6 py-3 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-sm font-bold shadow-sm transition">
            Lihat Pilihan Paket AI
        </a>
        <a href="{{ route('dashboard') }}" class="px-6 py-3 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl text-sm font-bold transition">
            Kembali ke Dashboard
        </a>
    </div>
</div>
@endsection
