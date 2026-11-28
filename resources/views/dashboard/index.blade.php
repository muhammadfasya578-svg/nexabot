@extends('dashboard.layout')

@section('title', 'Dashboard Overview')
@section('page_title', 'Dashboard Overview')

@section('content')

@php
    $originalUserId = session('original_user_id') ?? auth()->id();
    $ownerId = session('active_workspace_owner_id') ?? auth()->id();
    $isTeamMember = ($originalUserId !== $ownerId);
@endphp

@if(!$user->onboarding_completed && !$isTeamMember)
    @include('dashboard.onboarding.splash')
    @include('dashboard.onboarding.wizard')
    @include('dashboard.onboarding.scripts')
@else

    {{-- NORMAL DASHBOARD OVERVIEW (ONBOARDING COMPLETED) --}}
    <div class="space-y-8 animate-fadeIn">
        
        {{-- ONBOARDING ACTIVATION CHECKLIST WIDGET --}}
        @if($checklistProgress < 100)
            <div class="bg-white border border-slate-100 rounded-3xl p-5 sm:p-6 md:p-7 shadow-sm space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="space-y-1">
                        <h2 class="text-lg font-extrabold text-slate-800 flex items-center gap-2">
                            <i data-lucide="list-todo" class="w-5 h-5 text-emerald-600 shrink-0"></i>
                            <span>Langkah Aktivasi Akun NexaBot</span>
                        </h2>
                        <p class="text-xs text-slate-500 font-medium">Selesaikan checklist ini untuk mengaktifkan seluruh fitur asisten AI Anda sepenuhnya.</p>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="text-xs font-bold text-slate-600 whitespace-nowrap">{{ round($checklistProgress) }}% Selesai</span>
                        <div class="h-2.5 w-32 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-emerald-500 to-emerald-400 rounded-full transition-all duration-500" style="width: {{ $checklistProgress }}%"></div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3.5">
                    @foreach($checklistTasks as $task)
                        <div class="border {{ $task['completed'] ? 'border-emerald-200/80 bg-emerald-50/30' : 'border-slate-200/80 bg-white hover:border-slate-300 hover:shadow-sm' }} rounded-2xl p-4 flex flex-col justify-between transition duration-200">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <div class="w-8 h-8 rounded-xl {{ $task['completed'] ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center shrink-0">
                                        <i data-lucide="{{ $task['completed'] ? 'check' : $task['icon'] }}" class="w-4 h-4"></i>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase tracking-wider whitespace-nowrap {{ $task['completed'] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $task['completed'] ? 'Selesai' : 'Pending' }}
                                    </span>
                                </div>
                                <h3 class="text-[13px] font-extrabold text-slate-800 leading-snug">{{ $task['title'] }}</h3>
                                <p class="text-[11px] text-slate-500 leading-relaxed font-medium mt-1.5">{{ $task['desc'] }}</p>
                            </div>
                            <div class="mt-4 pt-3 border-t {{ $task['completed'] ? 'border-emerald-100' : 'border-slate-100' }}">
                                @if(!$task['completed'])
                                    <a href="{{ $task['link'] }}" class="text-[11px] font-bold text-emerald-600 hover:text-emerald-700 inline-flex items-center gap-1 transition group">
                                        <span>Siapkan Sekarang</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5 transition group-hover:translate-x-0.5"></i>
                                    </a>
                                @else
                                    <span class="text-[11px] font-bold text-emerald-600 inline-flex items-center gap-1">
                                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                                        <span>Sudah aktif</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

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
            @php
                $expiringDaysLeft = 0;
                $isExpiringSoon = false;
                if ($activeSubscription->expired_at) {
                    $expiringDaysLeft = (int) ceil(now()->diffInHours($activeSubscription->expired_at, false) / 24);
                    if ($expiringDaysLeft >= 0 && $expiringDaysLeft <= 3) {
                        $isExpiringSoon = true;
                    }
                }
            @endphp

            @if($isExpiringSoon)
                <div class="bg-gradient-to-r from-rose-50 to-amber-50 border border-rose-100 rounded-3xl p-6 md:p-8 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-6 relative overflow-hidden">
                    <div class="absolute -right-12 -bottom-12 w-40 h-40 bg-rose-500/5 rounded-full blur-2xl"></div>
                    <div class="space-y-1.5 z-10">
                        <span class="inline-flex items-center gap-1 text-[10px] bg-rose-600 text-white px-2.5 py-0.5 rounded-full font-extrabold uppercase animate-pulse">
                            ⚠️ Perlu Tindakan
                        </span>
                        <h2 class="text-lg md:text-xl font-extrabold text-slate-900 tracking-tight">
                            Masa Aktif Paket {{ $activeSubscription->package->name }} Segera Berakhir!
                        </h2>
                        <p class="text-xs text-rose-700 leading-relaxed font-semibold">
                            Paket Anda tersisa <strong class="text-rose-950">{{ $expiringDaysLeft }} hari</strong> lagi (berakhir pada {{ $activeSubscription->expired_at->format('d F Y') }}). Perpanjang sekarang agar chatbot WhatsApp AI Anda tetap aktif merespon pelanggan secara otomatis.
                        </p>
                    </div>
                    <a href="{{ route('checkout', ['package' => $activeSubscription->package->slug]) }}" 
                       class="inline-flex items-center gap-1.5 px-6 py-3.5 bg-rose-600 hover:bg-rose-700 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-rose-600/10 hover:-translate-y-0.5 transform z-10">
                        <i data-lucide="credit-card" class="w-4 h-4"></i>
                        <span>Perpanjang Sekarang</span>
                    </a>
                </div>
            @else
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
            @endif
        @else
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

        {{-- AI RECOMMENDATION WIDGET --}}
        @if(isset($pendingRecommendationsCount) && $pendingRecommendationsCount > 0)
            <div class="bg-gradient-to-br from-slate-900 via-slate-950 to-emerald-950 border border-emerald-500/20 rounded-3xl p-6 md:p-8 shadow-xl text-white relative overflow-hidden flex flex-col md:flex-row md:items-center justify-between gap-6">
                <!-- Decorative Glow -->
                <div class="absolute right-0 top-0 -mt-16 -mr-16 w-64 h-64 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute left-0 bottom-0 -mb-16 -ml-16 w-64 h-64 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>

                <div class="space-y-3 relative z-10">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold uppercase bg-emerald-500/25 text-emerald-300 border border-emerald-500/30 tracking-wider">
                            <i data-lucide="sparkles" class="w-3.5 h-3.5 text-emerald-400"></i>
                            AI Lead Assistant
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-amber-500/25 text-amber-300 border border-amber-500/30 tracking-wider animate-pulse">
                            <i data-lucide="bell" class="w-3.5 h-3.5 text-amber-400"></i>
                            {{ $pendingRecommendationsCount }} Rekomendasi Baru
                        </span>
                    </div>
                    <h2 class="text-xl md:text-2xl font-extrabold tracking-tight">Deteksi Aktivitas Prospek AI</h2>
                    <p class="text-xs text-slate-300 leading-relaxed max-w-xl font-medium">
                        AI mendeteksi aktivitas percakapan prospek Anda:
                        <span class="block mt-1 text-emerald-400 font-bold">
                            @php
                                $statusLabels = [
                                    'new' => 'Lead Baru',
                                    'prospect' => 'Prospek',
                                    'follow_up' => 'Follow Up',
                                    'negotiation' => 'Negosiasi',
                                    'closing' => 'Closing',
                                    'lost' => 'Tidak Jadi'
                                ];
                                $summaryParts = [];
                                foreach($pendingRecommendationsGrouped as $statusKey => $total) {
                                    $label = $statusLabels[$statusKey] ?? ucfirst($statusKey);
                                    $summaryParts[] = $total . ' Lead kemungkinan ' . $label;
                                }
                                if ($pendingRecommendationsCount > 100) {
                                    echo 'Terdeteksi ' . $pendingRecommendationsCount . ' aktivitas (' . implode(', ', array_slice($summaryParts, 0, 3)) . ', dan status lainnya).';
                                } else {
                                    echo implode(', ', $summaryParts);
                                }
                            @endphp
                        </span>
                    </p>
                </div>
                <div class="relative z-10 shrink-0">
                    <a href="{{ route('dashboard.leads.index') }}" 
                       class="inline-flex items-center gap-2 px-6 py-3.5 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-lg shadow-emerald-500/20 hover:-translate-y-0.5 transform">
                        <span>Lihat Semua</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
        @endif

        {{-- Stats Cards Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            
            {{-- Card: Active Package --}}
            <div class="bg-white border border-slate-100 rounded-3xl p-5 sm:p-6 shadow-sm flex flex-col justify-between min-h-[148px]">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider leading-snug pt-1">Paket Saat Ini</span>
                    <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-2xl shrink-0">
                        <i data-lucide="package" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-tight truncate">
                        {{ $activeSubscription ? $activeSubscription->package->name : 'Tidak Ada Paket' }}
                    </h3>
                    <p class="text-xs text-slate-400 mt-1.5 font-medium">Status: <span class="{{ $activeSubscription ? 'text-emerald-600 font-bold' : 'text-slate-400' }}">{{ $activeSubscription ? 'Aktif' : 'Non-aktif' }}</span></p>
                </div>
            </div>

            {{-- Card: Connected Devices --}}
            <div class="bg-white border border-slate-100 rounded-3xl p-5 sm:p-6 shadow-sm flex flex-col justify-between min-h-[148px]">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider leading-snug pt-1">WhatsApp Terhubung</span>
                    <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-2xl shrink-0">
                        <i data-lucide="message-square" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-tight tabular-nums">
                        {{ $whatsappCount }} Device Aktif
                    </h3>
                    <p class="text-xs text-slate-400 mt-1.5 font-medium">Status: <span class="{{ $whatsappCount > 0 ? 'text-emerald-600 font-bold' : 'text-slate-400' }}">{{ $whatsappCount > 0 ? 'Online' : 'Offline' }}</span></p>
                </div>
            </div>

            {{-- Card: Data AI --}}
            <div class="bg-white border border-slate-100 rounded-3xl p-5 sm:p-6 shadow-sm flex flex-col justify-between min-h-[148px]">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider leading-snug pt-1">Data AI</span>
                    <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-2xl shrink-0">
                        <i data-lucide="brain" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-tight tabular-nums">
                        {{ $totalData }} / {{ $limitData >= 999999 ? '∞' : $limitData }} Data
                    </h3>
                    <p class="text-xs text-slate-500 mt-1.5 font-medium truncate">
                        {{ $storageUsedText }} / {{ $limitStorageText }} <span class="text-slate-300 mx-0.5">|</span> <span class="text-[11px] text-slate-400">{{ $lastUpdatedText }}</span>
                    </p>
                </div>
            </div>

            {{-- Card: Expiration --}}
            <div class="bg-white border border-slate-100 rounded-3xl p-5 sm:p-6 shadow-sm flex flex-col justify-between min-h-[148px]">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider leading-snug pt-1">Tanggal Berakhir</span>
                    <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-2xl shrink-0">
                        <i data-lucide="calendar" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-tight tabular-nums">
                        {{ $activeSubscription && $activeSubscription->expired_at ? $activeSubscription->expired_at->format('Y-m-d') : '-' }}
                    </h3>
                    <p class="text-xs text-slate-400 mt-1.5 font-medium">Batas pemakaian aktif</p>
                </div>
            </div>

        </div>

        {{-- Main Modules Navigation Cards --}}
        <div>
            <h3 class="text-xs font-extrabold text-slate-500 uppercase tracking-widest block mb-4">Akses Cepat Modul</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
                
                {{-- Module: Subscription --}}
                <a href="{{ route('dashboard.subscription') }}" class="bg-white border border-slate-100 hover:border-emerald-200 hover:shadow-md rounded-3xl p-5 sm:p-6 transition duration-200 flex flex-col justify-between h-full group">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center transition-transform group-hover:scale-105">
                                <i data-lucide="credit-card" class="w-5 h-5"></i>
                            </div>
                            <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-300 group-hover:text-emerald-600 transition"></i>
                        </div>
                        <h4 class="font-extrabold text-slate-900 text-sm">Subscription</h4>
                        <p class="text-xs text-slate-500 font-medium mt-1.5 leading-relaxed">Upgrade paket, aktifkan lisensi, dan lihat info langganan aktif.</p>
                    </div>
                </a>

                {{-- Module: WhatsApp Connection --}}
                <a href="{{ route('dashboard.devices.index') }}" class="bg-white border border-slate-100 hover:border-emerald-200 hover:shadow-md rounded-3xl p-5 sm:p-6 transition duration-200 flex flex-col justify-between h-full group">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center transition-transform group-hover:scale-105">
                                <i data-lucide="qr-code" class="w-5 h-5"></i>
                            </div>
                            <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-300 group-hover:text-emerald-600 transition"></i>
                        </div>
                        <h4 class="font-extrabold text-slate-900 text-sm">WhatsApp Devices</h4>
                        <p class="text-xs text-slate-500 font-medium mt-1.5 leading-relaxed">Kelola perangkat WhatsApp terhubung, lakukan scan QR code, dan cek status.</p>
                    </div>
                </a>

                {{-- Module: AI Configuration --}}
                <a href="{{ route('dashboard.ai-settings') }}" class="bg-white border border-slate-100 hover:border-emerald-200 hover:shadow-md rounded-3xl p-5 sm:p-6 transition duration-200 flex flex-col justify-between h-full group">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center transition-transform group-hover:scale-105">
                                <i data-lucide="settings" class="w-5 h-5"></i>
                            </div>
                            <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-300 group-hover:text-emerald-600 transition"></i>
                        </div>
                        <h4 class="font-extrabold text-slate-900 text-sm">AI Configuration</h4>
                        <p class="text-xs text-slate-500 font-medium mt-1.5 leading-relaxed">Atur prompt AI Agent dan sesuaikan kepribadian respon chatbot.</p>
                    </div>
                </a>

                {{-- Module: Billing & Invoice --}}
                <a href="{{ route('dashboard.billing') }}" class="bg-white border border-slate-100 hover:border-emerald-200 hover:shadow-md rounded-3xl p-5 sm:p-6 transition duration-200 flex flex-col justify-between h-full group">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center transition-transform group-hover:scale-105">
                                <i data-lucide="receipt" class="w-5 h-5"></i>
                            </div>
                            <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-300 group-hover:text-emerald-600 transition"></i>
                        </div>
                        <h4 class="font-extrabold text-slate-900 text-sm">Billing & Invoice</h4>
                        <p class="text-xs text-slate-500 font-medium mt-1.5 leading-relaxed">Cari daftar riwayat transaksi, kelola tagihan, dan unduh kwitansi.</p>
                    </div>
                </a>

            </div>
        </div>

    </div>

    {{-- INTERACTIVE GUIDED TOUR SPOTLIGHT backdrop & popup --}}
    @if(!$user->dashboard_tour_completed)
        <style>
            .tour-highlight {
                position: relative !important;
                z-index: 10002 !important;
                pointer-events: none !important;
                box-shadow: 0 0 0 9999px rgba(15, 23, 42, 0.75) !important;
                border-radius: 12px;
                background-color: white !important;
                transition: all 0.3s ease-in-out;
            }
            #tour-card {
                position: fixed !important;
                z-index: 99999999 !important;
                background-color: #ffffff !important;
                border-radius: 16px !important;
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25) !important;
                padding: 20px !important;
                border: 1px solid #e2e8f0 !important;
                max-width: 340px !important;
                width: calc(100% - 32px) !important;
                display: none;
                font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif !important;
            }
            .tour-header {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                margin-bottom: 12px !important;
                width: 100% !important;
            }
            .tour-step-badge {
                font-size: 10px !important;
                font-weight: 850 !important;
                background-color: rgba(16, 185, 129, 0.1) !important;
                color: #059669 !important;
                padding: 4px 10px !important;
                border-radius: 9999px !important;
                text-transform: uppercase !important;
                letter-spacing: 0.05em !important;
            }
            .tour-skip-link {
                font-size: 10px !important;
                font-weight: 850 !important;
                color: #94a3b8 !important;
                background: none !important;
                border: none !important;
                cursor: pointer !important;
                text-decoration: none !important;
                padding: 0 !important;
            }
            .tour-skip-link:hover {
                color: #475569 !important;
            }
            .tour-main-title {
                font-size: 14px !important;
                font-weight: 800 !important;
                color: #0f172a !important;
                margin: 0 0 6px 0 !important;
                line-height: 1.4 !important;
                text-align: left !important;
            }
            .tour-main-desc {
                font-size: 11px !important;
                font-weight: 600 !important;
                color: #475569 !important;
                margin: 0 0 16px 0 !important;
                line-height: 1.6 !important;
                text-align: left !important;
            }
            .tour-actions-wrapper {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                border-top: 1px solid #f1f5f9 !important;
                padding-top: 12px !important;
                margin-top: 12px !important;
                width: 100% !important;
            }
            .tour-action-btn {
                font-size: 10px !important;
                font-weight: 850 !important;
                padding: 8px 16px !important;
                border-radius: 8px !important;
                border: none !important;
                cursor: pointer !important;
                transition: all 0.2s !important;
                display: inline-block !important;
            }
            .tour-btn-back {
                background-color: #f1f5f9 !important;
                color: #475569 !important;
            }
            .tour-btn-back:hover {
                background-color: #e2e8f0 !important;
                color: #0f172a !important;
            }
            .tour-btn-next {
                background-color: #10b981 !important;
                color: #ffffff !important;
            }
            .tour-btn-next:hover {
                background-color: #059669 !important;
            }
            .tour-btn-back.invisible {
                visibility: hidden !important;
                pointer-events: none !important;
            }
        </style>

        <div id="tour-card">
            <div class="tour-header">
                <span id="tour-step-indicator" class="tour-step-badge">Langkah 1/6</span>
                <button onclick="skipTour()" class="tour-skip-link">Lewati Tur</button>
            </div>
            <h4 id="tour-title" class="tour-main-title">Judul Tour</h4>
            <p id="tour-desc" class="tour-main-desc">Deskripsi langkah tur.</p>
            <div class="tour-actions-wrapper">
                <button id="tour-prev-btn" onclick="prevTourStep()" class="tour-action-btn tour-btn-back">Kembali</button>
                <button id="tour-next-btn" onclick="nextTourStep()" class="tour-action-btn tour-btn-next">Lanjut</button>
            </div>
        </div>


        <script>
            let currentTourStepIndex = 0;
            const tourSteps = [
                {
                    selector: 'data-tour="dashboard"',
                    title: "👋 Selamat Datang di Dashboard!",
                    desc: "Ini adalah halaman utama NexaBot AI Anda. Di sini Anda bisa memantau statistik pesan, sisa kuota, status koneksi, dan riwayat aktivitas asisten Anda."
                },
                {
                    selector: 'data-tour="whatsapp-devices"',
                    title: "📱 Kelola Koneksi WhatsApp",
                    desc: "WhatsApp Devices adalah tempat utama untuk mendaftarkan dan memantau status HP Anda. Pastikan statusnya selalu 'Connected' agar auto-reply berjalan."
                },
                {
                    selector: 'data-tour="ai-settings"',
                    title: "⚙️ Konfigurasi Setelan AI",
                    desc: "Di menu ini Anda dapat mengubah model AI (seperti Google Gemini atau Groq), system prompt / kepribadian AI, hingga API Key Anda."
                },
                {
                    selector: 'data-tour="data-ai"',
                    title: "🧠 Latih AI Anda (Data AI)",
                    desc: "Unggah berkas PDF, tambahkan teks tanya-jawab, atau data profil produk agar asisten AI Anda mengerti bisnis Anda sedalam mungkin."
                },
                {
                    selector: 'data-tour="ai-follow-up"',
                    title: "🔁 Setup Follow-Up Otomatis",
                    desc: "Atur kampanye pengulangan pesan otomatis agar pelanggan yang tidak merespon chat Anda dipacu kembali hingga mencapai closing."
                },
                {
                    selector: 'data-tour="ai-settings"',
                    title: "🧪 Simulator Chat (Test Chat)",
                    desc: "Di dalam halaman Setelan AI ini, Anda juga dapat menggunakan panel 'Test Chat' untuk mensimulasikan obrolan dengan asisten AI Anda secara real-time sebelum meluncurkannya ke publik."
                }
            ];

            function startTour() {
                // Auto open mobile sidebar when tour starts on mobile/tablets
                const sidebar = document.getElementById('sidebar');
                const backdrop = document.getElementById('mobile-backdrop');
                if (sidebar && backdrop && window.innerWidth < 1024) {
                    if (sidebar.classList.contains('-translate-x-full')) {
                        sidebar.classList.remove('-translate-x-full');
                        backdrop.classList.remove('hidden');
                    }
                }
                showTourStep();
            }

            function showTourStep() {
                // Clean up previous highlights
                document.querySelectorAll('.tour-highlight').forEach(el => {
                    el.classList.remove('tour-highlight');
                });

                const step = tourSteps[currentTourStepIndex];
                const element = document.querySelector(`[${step.selector}]`);
                const card = document.getElementById('tour-card');

                if (!element) {
                    // If element is not found, skip to next
                    console.warn(`Element for selector [${step.selector}] not found, skipping step.`);
                    nextTourStep();
                    return;
                }

                // Move tour-card to document.body to escape parent container transforms/clipping
                if (card && card.parentElement !== document.body) {
                    document.body.appendChild(card);
                }

                // Add spotlight highlight
                element.classList.add('tour-highlight');

                // Update text
                document.getElementById('tour-step-indicator').innerText = `Langkah ${currentTourStepIndex + 1}/${tourSteps.length}`;
                document.getElementById('tour-title').innerText = step.title;
                document.getElementById('tour-desc').innerText = step.desc;

                // Update buttons
                const prevBtn = document.getElementById('tour-prev-btn');
                const nextBtn = document.getElementById('tour-next-btn');

                if (currentTourStepIndex === 0) {
                    prevBtn.classList.add('invisible');
                } else {
                    prevBtn.classList.remove('invisible');
                }

                if (currentTourStepIndex === tourSteps.length - 1) {
                    nextBtn.innerText = "Selesai";
                } else {
                    nextBtn.innerText = "Lanjut";
                }

                // Simple reliable positioning: top-right on desktop, bottom on mobile
                card.style.display = 'block';
                card.style.visibility = 'hidden';

                if (window.innerWidth < 768) {
                    // Mobile: fixed bottom bar
                    card.style.position = 'fixed';
                    card.style.top    = 'auto';
                    card.style.right  = 'auto';
                    card.style.bottom = '16px';
                    card.style.left   = '16px';
                    card.style.right  = '16px';
                    card.style.width  = 'auto';
                    card.style.maxWidth = 'calc(100% - 32px)';
                } else {
                    // Desktop: always top-right of viewport, safely in view
                    card.style.position = 'fixed';
                    card.style.bottom   = 'auto';
                    card.style.left     = 'auto';
                    card.style.top      = '100px';
                    card.style.right    = '24px';
                    card.style.width    = '340px';
                    card.style.maxWidth = '340px';
                }

                card.style.visibility = 'visible';

                if (typeof lucide !== 'undefined') lucide.createIcons();
            }

            function nextTourStep() {
                if (currentTourStepIndex === tourSteps.length - 1) {
                    completeTourBackend();
                } else {
                    currentTourStepIndex++;
                    showTourStep();
                }
            }

            function prevTourStep() {
                if (currentTourStepIndex > 0) {
                    currentTourStepIndex--;
                    showTourStep();
                }
            }

            function skipTour() {
                completeTourBackend();
            }

            function completeTourBackend() {
                // Remove highlight classes
                document.querySelectorAll('.tour-highlight').forEach(el => {
                    el.classList.remove('tour-highlight');
                });
                // Hide card
                const card = document.getElementById('tour-card');
                if (card) {
                    card.style.display = 'none';
                }

                // Auto close mobile sidebar when tour completes on mobile
                const sidebar = document.getElementById('sidebar');
                const backdrop = document.getElementById('mobile-backdrop');
                if (sidebar && backdrop && window.innerWidth < 1024) {
                    sidebar.classList.add('-translate-x-full');
                    backdrop.classList.add('hidden');
                }

                // Send POST to mark completed
                fetch("{{ route('dashboard.onboarding.complete-tour') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    }
                })
                .then(res => res.json())
                .then(data => {
                    console.log('Tour completed status persisted', data);
                })
                .catch(err => console.error('Error saving tour completion:', err));
            }

            // Start tour on page load
            window.addEventListener('DOMContentLoaded', () => {
                setTimeout(startTour, 1000);
            });
        </script>
    @endif

@endif

@endsection
