@extends('dashboard.layout')

@section('title', 'AI Lead Assistant Terkunci')
@section('page_title', 'AI Lead Assistant & Rekomendasi Pintar')

@section('content')
<div class="p-6 space-y-8 max-h-screen overflow-y-auto">

    {{-- Locked Hero Section --}}
    <div class="relative overflow-hidden bg-slate-900 text-white rounded-3xl p-8 lg:p-12 shadow-xl shadow-slate-950/20 border border-slate-800">
        <!-- Glossy Gradients -->
        <div class="absolute -right-20 -top-20 w-80 h-80 rounded-full bg-gradient-to-br from-purple-500/20 to-indigo-600/30 blur-3xl pointer-events-none"></div>
        <div class="absolute -left-10 -bottom-10 w-60 h-60 rounded-full bg-gradient-to-tr from-green-500/10 to-teal-600/20 blur-2xl pointer-events-none"></div>

        <div class="relative z-10 max-w-3xl space-y-6">
            <span class="inline-flex items-center gap-1.5 bg-indigo-550/20 text-indigo-400 text-xs font-extrabold uppercase px-3.5 py-1.5 rounded-full border border-indigo-550/30 tracking-wide">
                <i data-lucide="lock" class="w-3.5 h-3.5 animate-pulse"></i> Fitur Premium Khusus Paket Pro & Bisnis
            </span>
            
            <h1 class="text-3xl lg:text-4xl font-black tracking-tight leading-tight">
                Ubah Chat WhatsApp Menjadi Penjualan dengan <span class="bg-gradient-to-r from-indigo-400 to-purple-300 bg-clip-text text-transparent">AI Lead Assistant</span>
            </h1>
            
            <p class="text-slate-300 text-sm lg:text-base leading-relaxed">
                Biarkan kecerdasan buatan menganalisis pesan masuk secara otomatis, mendeteksi minat beli, memberikan skor kualitas prospek, dan merekomendasikan langkah follow-up terbaik untuk tim sales Anda.
            </p>

            <div class="flex flex-wrap gap-4 pt-2">
                <a href="{{ route('dashboard.subscription') }}" 
                   class="inline-flex items-center gap-2 px-6 py-3.5 bg-gradient-to-r from-indigo-500 to-purple-600 hover:from-indigo-600 hover:to-purple-700 text-white font-extrabold text-sm rounded-2xl shadow-lg shadow-indigo-500/20 transition-all duration-300 transform hover:-translate-y-0.5">
                    🚀 Tingkatkan ke Paket Pro / Bisnis Sekarang
                </a>
                <a href="https://wa.me/628132024295" target="_blank" 
                   class="inline-flex items-center gap-2 px-6 py-3.5 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-sm rounded-2xl transition">
                    💬 Konsultasi Fitur AI
                </a>
            </div>
        </div>
    </div>

    {{-- Features Showcases Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Feature 1 -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/50 hover:shadow-md transition duration-300 flex flex-col justify-between group">
            <div class="space-y-4">
                <div class="w-12 h-12 rounded-2xl bg-indigo-550/10 flex items-center justify-center text-indigo-600 group-hover:scale-110 transition duration-300">
                    <i data-lucide="sparkles" class="w-6 h-6"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-800">Skor Prospek Otomatis</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    AI menganalisis intensitas interaksi dan kata kunci untuk menghitung nilai ketertarikan (Lead Score). Sales Anda bisa fokus pada prospek terpanas terlebih dahulu.
                </p>
            </div>
            <div class="pt-4 border-t border-slate-50 mt-6 flex justify-between items-center text-xs font-bold text-slate-400">
                <span>Analisis Minat</span>
                <span class="text-indigo-650 bg-indigo-550/10 px-2 py-0.5 rounded-md">Otomatis & Real-Time</span>
            </div>
        </div>

        <!-- Feature 2 -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/50 hover:shadow-md transition duration-300 flex flex-col justify-between group">
            <div class="space-y-4">
                <div class="w-12 h-12 rounded-2xl bg-purple-50/80 flex items-center justify-center text-purple-600 group-hover:scale-110 transition duration-300">
                    <i data-lucide="git-pull-request" class="w-6 h-6"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-800">Rekomendasi Tahapan Pipeline</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Ketika mendeteksi pembicaraan yang mengarah pada kesepakatan (misal mengirim bukti transfer), AI akan langsung merekomendasikan pemindahan status lead ke kolom yang tepat.
                </p>
            </div>
            <div class="pt-4 border-t border-slate-50 mt-6 flex justify-between items-center text-xs font-bold text-slate-400">
                <span>Rekomendasi Pipeline</span>
                <span class="text-purple-650 bg-purple-50 px-2 py-0.5 rounded-md">Smart Suggestion</span>
            </div>
        </div>

        <!-- Feature 3 -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/50 hover:shadow-md transition duration-300 flex flex-col justify-between group">
            <div class="space-y-4">
                <div class="w-12 h-12 rounded-2xl bg-teal-50/80 flex items-center justify-center text-teal-600 group-hover:scale-110 transition duration-300">
                    <i data-lucide="message-square-dashed" class="w-6 h-6"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-800">Deteksi Intent & Konteks</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Ketahui maksud pelanggan (tanya harga, komplain, atau janji temu) bahkan sebelum Anda membuka chatnya. Ringkasan AI membantu Anda memahami konteks secara instan.
                </p>
            </div>
            <div class="pt-4 border-t border-slate-50 mt-6 flex justify-between items-center text-xs font-bold text-slate-400">
                <span>Deteksi Intent</span>
                <span class="text-teal-650 bg-teal-50 px-2 py-0.5 rounded-md">Multi-Language</span>
            </div>
        </div>
    </div>

    {{-- Interactive Live Preview Mockup --}}
    <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/50 relative overflow-hidden">
        <div class="absolute inset-0 bg-slate-900/5 backdrop-blur-[2px] z-10 flex flex-col items-center justify-center text-center p-6">
            <div class="bg-white/95 backdrop-blur-md rounded-2xl p-6 shadow-xl max-w-sm border border-slate-100/50 scale-95 md:scale-100">
                <i data-lucide="lock" class="w-10 h-10 text-indigo-650 mx-auto mb-3 animate-bounce"></i>
                <h4 class="font-extrabold text-slate-800 text-sm mb-1.5">Tampilan Rekomendasi AI</h4>
                <p class="text-slate-500 text-[11px] leading-relaxed mb-4">Optimalkan alur kerja tim CS & Sales Anda dengan kecerdasan buatan.</p>
                <a href="{{ route('dashboard.subscription') }}" class="block w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-600/10">
                    Aktifkan AI Lead Assistant
                </a>
            </div>
        </div>

        <div class="opacity-30 select-none pointer-events-none max-w-md mx-auto">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm relative">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <h4 class="text-xs font-bold text-slate-800 truncate">Customer Budi Prasetyo</h4>
                    <span class="px-2 py-0.5 bg-slate-100 text-slate-500 rounded text-[9px] font-bold">New Lead</span>
                </div>
                
                <div class="mt-3 p-2.5 rounded-xl border border-indigo-100 bg-indigo-50/50 text-[10px] space-y-2">
                    <div class="flex items-center justify-between font-extrabold uppercase tracking-wider text-[8px] text-indigo-700">
                        <span class="flex items-center gap-1">
                            <i data-lucide="sparkles" class="w-3 h-3"></i>
                            Rekomendasi AI
                        </span>
                        <span>Confidence: 95%</span>
                    </div>
                    <p class="font-bold leading-normal text-indigo-900">
                        Status kemungkinan <strong>Closing</strong>. Customer telah mengirimkan bukti pembayaran via chat.
                    </p>
                    <div class="flex items-center gap-1.5 pt-1">
                        <button class="flex-1 py-1 px-2 bg-indigo-600 text-white rounded-lg font-extrabold text-[9px]">
                            Setujui
                        </button>
                        <button class="flex-1 py-1 px-2 bg-white text-slate-700 rounded-lg font-extrabold text-[9px] border border-slate-200">
                            Abaikan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
