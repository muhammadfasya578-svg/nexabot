@extends('dashboard.layout')

@section('title', $title)
@section('page_title', $title)

@section('content')
<div class="max-w-4xl mx-auto py-12 px-4 animate-fadeIn">
    <div class="bg-white border border-slate-100 rounded-3xl shadow-[0_15px_40px_rgba(15,23,42,0.04)] overflow-hidden text-center p-8 md:p-12">
        @if ($hasActiveSubscription)
            {{-- Staging Soon State (Subscribed, Feature not yet built) --}}
            <div class="w-20 h-20 bg-emerald-50 text-emerald-500 rounded-3xl flex items-center justify-center mx-auto mb-6 shadow-sm">
                <i data-lucide="{{ $icon }}" class="w-10 h-10"></i>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mb-3">Fitur akan segera tersedia</h1>
            <p class="text-slate-500 text-sm max-w-md mx-auto leading-relaxed mb-8">
                {{ $description }} Fitur ini sedang dikembangkan untuk rilis pada Phase 4 WhatsApp Connection & AI.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
                <a href="{{ route('dashboard') }}" class="px-6 py-3 bg-slate-900 hover:bg-slate-800 text-white rounded-2xl font-bold text-xs transition duration-200 shadow-sm flex items-center gap-2">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Kembali ke Dashboard
                </a>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-100 uppercase tracking-wide">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                    Phase 4 Development
                </span>
            </div>
        @else
            {{-- Locked State (No Subscription) --}}
            <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-3xl flex items-center justify-center mx-auto mb-6 shadow-sm border border-rose-100 relative">
                <i data-lucide="{{ $icon }}" class="w-10 h-10 blur-[1px]"></i>
                <div class="absolute -bottom-1 -right-1 w-7 h-7 bg-rose-600 text-white rounded-full flex items-center justify-center shadow-md">
                    <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mb-3">Upgrade Paket untuk Menggunakan Fitur Ini</h1>
            <p class="text-slate-500 text-sm max-w-md mx-auto leading-relaxed mb-8">
                Akses ke modul <strong class="text-slate-800 font-bold">{{ $title }}</strong> memerlukan paket berlangganan NexaBot AI yang aktif. Buka potensi penuh automasi bisnis Anda sekarang.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="{{ route('dashboard.subscription') }}" class="px-6 py-3 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-emerald-500/10 flex items-center gap-2">
                    <i data-lucide="sparkles" class="w-4 h-4"></i>
                    Pilih Paket Langganan
                </a>
                <a href="{{ route('dashboard') }}" class="px-6 py-3 border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-2xl font-bold text-xs transition duration-200">
                    Kembali
                </a>
            </div>
        @endif
    </div>
</div>
@endsection
