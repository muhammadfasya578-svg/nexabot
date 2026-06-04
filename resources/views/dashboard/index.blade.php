@extends('dashboard.layout')

@section('title', 'Dashboard Overview')
@section('page_title', 'Dashboard Overview')

@section('content')
<div class="space-y-8 animate-fadeIn">
    
    {{-- Welcome Section --}}
    <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="flex items-center gap-4 text-center md:text-left flex-col md:flex-row">
            @php
                $userInitial = substr($user->name ?? 'U', 0, 1);
            @endphp
            <div class="relative h-16 w-16 rounded-full border-2 border-emerald-500/20 shadow-sm overflow-hidden shrink-0">
                @if ($user->avatar)
                    <img src="{{ $user->avatar }}" 
                         class="h-full w-full object-cover" 
                         alt="{{ $user->name }}"
                         onerror="document.getElementById('dashboard-avatar-fallback').style.display='flex'">
                @endif
                <div id="dashboard-avatar-fallback"
                     class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold text-lg {{ $user->avatar ? 'hidden' : '' }}"
                     style="{{ $user->avatar ? 'display:none' : '' }}">
                    {{ $userInitial }}
                </div>
            </div>
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Halo, {{ $user->name }}!</h1>
                <p class="text-sm text-slate-500 font-medium mt-1">Kelola automasi WhatsApp dan setelan AI Anda dalam satu platform terpadu.</p>
            </div>
        </div>
        <div>
            @if ($activeSubscription)
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-100 uppercase tracking-wide">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-ping"></span>
                    Premium Active
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-100 uppercase tracking-wide">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    Menunggu Aktivasi
                </span>
            @endif
        </div>
    </div>

    {{-- Package Status Banner Card --}}
    @if ($activeSubscription)
        {{-- Green active card --}}
        <div class="bg-emerald-50 border border-emerald-100 rounded-3xl p-6 md:p-8 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="space-y-1">
                <span class="text-[10px] bg-emerald-600 text-white px-2 py-0.5 rounded-full font-bold uppercase inline-block">Paket Aktif</span>
                <h2 class="text-xl font-extrabold text-slate-900">Paket Aktif: {{ $activeSubscription->package->name }}</h2>
                <p class="text-xs text-slate-500 font-medium">Berlaku sampai: <strong class="text-slate-800">{{ $activeSubscription->expired_at ? $activeSubscription->expired_at->format('d F Y') : 'Seterusnya' }}</strong></p>
            </div>
            <a href="{{ route('dashboard.subscription') }}" class="px-5 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-emerald-600/10">
                Kelola Langganan
            </a>
        </div>
    @else
        {{-- Red unsubscribed card --}}
        <div class="bg-rose-50 border border-rose-100 rounded-3xl p-6 md:p-8 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="space-y-1">
                <span class="text-[10px] bg-rose-600 text-white px-2 py-0.5 rounded-full font-bold uppercase inline-block">SaaS Info</span>
                <h2 class="text-xl font-extrabold text-slate-900">Belum memiliki paket aktif</h2>
                <p class="text-xs text-slate-500 font-medium">Upgrade paket Anda sekarang untuk membuka fitur WhatsApp Gateway dan Automasi AI.</p>
            </div>
            <a href="{{ route('dashboard.subscription') }}" class="px-5 py-3 bg-rose-600 hover:bg-rose-700 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-rose-600/10">
                Lihat Paket
            </a>
        </div>
    @endif

    {{-- Stats Cards Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        
        {{-- Card: Active Package --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm flex flex-col justify-between h-40">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Paket Saat Ini</span>
                <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-2xl shrink-0">
                    <i data-lucide="package" class="w-5 h-5"></i>
                </div>
            </div>
            <div>
                <h3 class="text-2xl font-extrabold text-slate-900 leading-tight">
                    {{ $activeSubscription ? $activeSubscription->package->name : 'Tidak Ada Paket' }}
                </h3>
                <p class="text-xs text-slate-400 mt-1 font-medium">Status: {{ $activeSubscription ? 'Aktif' : 'Non-aktif' }}</p>
            </div>
        </div>

        {{-- Card: Connected Devices --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm flex flex-col justify-between h-40">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">WhatsApp Terhubung</span>
                <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-2xl shrink-0">
                    <i data-lucide="message-square" class="w-5 h-5"></i>
                </div>
            </div>
            <div>
                <h3 class="text-2xl font-extrabold text-slate-900 leading-tight">
                    {{ $whatsappCount }} Device Aktif
                </h3>
                <p class="text-xs text-slate-400 mt-1 font-semibold">Status: <span class="{{ $whatsappCount > 0 ? 'text-emerald-500 font-bold' : 'text-slate-400' }}">{{ $whatsappCount > 0 ? 'Online' : 'Offline' }}</span></p>
            </div>
        </div>

        {{-- Card: Data AI --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm flex flex-col justify-between h-40">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Data AI</span>
                <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-2xl shrink-0">
                    <i data-lucide="brain" class="w-5 h-5"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-extrabold text-slate-900 leading-tight">
                    {{ $totalData }} / {{ $limitData >= 999999 ? '∞' : $limitData }} Data
                </h3>
                <p class="text-xs text-slate-500 font-medium">
                    {{ $storageUsedText }} / {{ $limitStorageText }} | <span class="text-[10px] text-slate-400">{{ $lastUpdatedText }}</span>
                </p>
            </div>
        </div>

        {{-- Card: Expiration --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm flex flex-col justify-between h-40">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tanggal Berakhir</span>
                <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-2xl shrink-0">
                    <i data-lucide="calendar" class="w-5 h-5"></i>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-extrabold text-slate-900 leading-tight">
                    {{ $activeSubscription && $activeSubscription->expired_at ? $activeSubscription->expired_at->format('Y-m-d') : '-' }}
                </h3>
                <p class="text-xs text-slate-400 mt-1.5 font-medium">Batas pemakaian aktif</p>
            </div>
        </div>

    </div>

    {{-- Main Modules Navigation Cards --}}
    <div>
        <h3 class="text-sm font-extrabold text-slate-800 uppercase tracking-widest block mb-4">Akses Cepat Modul</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            
            {{-- Module: Subscription --}}
            <a href="{{ route('dashboard.subscription') }}" class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-lg rounded-3xl p-6 transition duration-300 block space-y-4 group">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center transition-all group-hover:scale-110">
                    <i data-lucide="credit-card" class="w-6 h-6"></i>
                </div>
                <div>
                    <h4 class="font-bold text-slate-950 text-sm">Subscription</h4>
                    <p class="text-[11px] text-slate-400 font-semibold mt-1 leading-relaxed">Upgrade paket, aktifkan lisensi, dan lihat info langganan aktif.</p>
                </div>
            </a>

            {{-- Module: WhatsApp Connection --}}
            <a href="{{ route('dashboard.devices.index') }}" class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-lg rounded-3xl p-6 transition duration-300 block space-y-4 group">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center transition-all group-hover:scale-110">
                    <i data-lucide="qr-code" class="w-6 h-6"></i>
                </div>
                <div>
                    <h4 class="font-bold text-slate-950 text-sm">WhatsApp Devices</h4>
                    <p class="text-[11px] text-slate-400 font-semibold mt-1 leading-relaxed">Kelola perangkat WhatsApp terhubung, lakukan scan QR code, dan cek status.</p>
                </div>
            </a>

            {{-- Module: AI Configuration --}}
            <a href="{{ route('dashboard.ai-settings') }}" class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-lg rounded-3xl p-6 transition duration-300 block space-y-4 group">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center transition-all group-hover:scale-110">
                    <i data-lucide="settings" class="w-6 h-6"></i>
                </div>
                <div>
                    <h4 class="font-bold text-slate-950 text-sm">AI Configuration</h4>
                    <p class="text-[11px] text-slate-400 font-semibold mt-1 leading-relaxed">Atur prompt AI Agent dan sesuaikan kepribadian respon chatbot.</p>
                </div>
            </a>

            {{-- Module: Billing & Invoice --}}
            <a href="{{ route('dashboard.billing') }}" class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-lg rounded-3xl p-6 transition duration-300 block space-y-4 group">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center transition-all group-hover:scale-110">
                    <i data-lucide="receipt" class="w-6 h-6"></i>
                </div>
                <div>
                    <h4 class="font-bold text-slate-950 text-sm">Billing & Invoice</h4>
                    <p class="text-[11px] text-slate-400 font-semibold mt-1 leading-relaxed">Cari daftar riwayat transaksi, kelola tagihan, dan unduh kwitansi.</p>
                </div>
            </a>

        </div>
    </div>

</div>
@endsection
