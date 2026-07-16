@extends('dashboard.layout')

@section('title', 'Batas Kuota Vision AI Tercapai')
@section('page_title', 'Kuota Vision AI Habis')

@section('content')
<div class="px-6 py-12 max-w-2xl mx-auto text-center space-y-6 h-[calc(100vh-5rem)] flex flex-col justify-center items-center">
    
    <div class="relative">
        <div class="absolute inset-0 bg-rose-500/10 rounded-full blur-2xl pointer-events-none scale-150"></div>
        <div class="relative w-20 h-20 bg-rose-50 text-rose-600 border border-rose-100 rounded-3xl flex items-center justify-center mx-auto shadow-sm">
            <i data-lucide="eye-off" class="w-10 h-10"></i>
        </div>
    </div>

    <div class="space-y-2 max-w-lg">
        <span class="px-3 py-1 bg-rose-50 border border-rose-100 rounded-full text-rose-600 font-extrabold text-[10px] uppercase tracking-wider">Vision AI Limit Reached</span>
        <h2 class="text-2xl font-extrabold text-slate-900">Kuota Vision AI Anda Habis</h2>
        <p class="text-sm text-slate-500 leading-relaxed">
            Anda telah menggunakan seluruh kuota **Vision AI** (analisis gambar/dokumen) untuk siklus penagihan bulan ini.
        </p>
    </div>

    <div class="p-6 bg-slate-50 border border-slate-100 rounded-3xl w-full max-w-md text-left space-y-4">
        <h4 class="font-bold text-slate-800 text-sm">Bagaimana cara menambah kuota?</h4>
        <ul class="space-y-2.5 text-xs text-slate-600">
            <li class="flex items-center gap-2">
                <span class="w-4 h-4 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">✓</span>
                <span>Upgrade ke paket AI yang lebih tinggi (Standard / Vision / Enterprise)</span>
            </li>
            <li class="flex items-center gap-2">
                <span class="w-4 h-4 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">✓</span>
                <span>Tunggu siklus penagihan berikutnya untuk reset kuota otomatis</span>
            </li>
        </ul>
    </div>

    <div class="flex flex-col sm:flex-row items-center gap-4 pt-2">
        <a href="{{ route('dashboard.ai-subscription.index') }}" class="px-6 py-3 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-sm font-bold shadow-sm transition">
            Upgrade Paket AI Sekarang
        </a>
        <a href="{{ route('dashboard') }}" class="px-6 py-3 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl text-sm font-bold transition">
            Kembali ke Dashboard
        </a>
    </div>
</div>
@endsection
