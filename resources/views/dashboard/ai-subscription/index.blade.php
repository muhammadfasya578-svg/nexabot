@extends('dashboard.layout')

@section('title', 'AI Subscription')
@section('page_title', 'AI Subscription Center')

@section('content')
<div class="px-6 py-6 max-w-7xl mx-auto space-y-8 overflow-y-auto h-[calc(100vh-5rem)]">
    
    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-emerald-800 text-sm flex items-center gap-3 animate-fade-in shadow-sm">
            <i data-lucide="check-circle" class="w-5 h-5 shrink-0 text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-rose-800 text-sm flex items-center gap-3 animate-fade-in shadow-sm">
            <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if(session('info'))
        <div class="p-4 bg-blue-50 border border-blue-200 rounded-2xl text-blue-800 text-sm flex items-center gap-3 animate-fade-in shadow-sm">
            <i data-lucide="info" class="w-5 h-5 shrink-0 text-blue-600"></i>
            <span>{{ session('info') }}</span>
        </div>
    @endif

    {{-- Top navigation tabs for AI Sub --}}
    <div class="flex items-center gap-2 border-b border-slate-100 pb-px">
        <a href="{{ route('dashboard.ai-subscription.index') }}" class="px-4 py-2 border-b-2 border-purple-600 text-purple-600 font-bold text-sm transition">
            Overview & Upgrade
        </a>
        <a href="{{ route('dashboard.ai-subscription.analytics') }}" class="px-4 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-medium text-sm transition font-semibold">
            Usage Analytics
        </a>
        <a href="{{ route('dashboard.ai-subscription.billing') }}" class="px-4 py-2 border-b-2 border-transparent text-slate-500 hover:text-slate-700 font-medium text-sm transition font-semibold">
            Billing History
        </a>
    </div>

    {{-- Active Subscription Card --}}
    @if($usageStats['has_subscription'] && $activeSub)
        @php
            $plan = $activeSub->aiPlan;
        @endphp
        <div class="relative overflow-hidden rounded-[2rem] border border-purple-500/10 bg-gradient-to-br from-purple-900/5 via-indigo-900/5 to-white p-8 shadow-[0_30px_100px_rgba(99,102,241,0.05)]">
            <div class="absolute right-0 top-0 w-96 h-96 bg-purple-500/5 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -left-12 -bottom-12 w-64 h-64 bg-indigo-500/5 rounded-full blur-2xl pointer-events-none"></div>
            
            <div class="relative grid gap-8 md:grid-cols-[1.5fr_1fr]">
                <div class="space-y-6">
                    <div class="flex items-center gap-4">
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-purple-100 text-purple-600 animate-pulse">
                            <i data-lucide="sparkles" class="w-6 h-6"></i>
                        </span>
                        <div>
                            <span class="text-xs font-bold text-purple-600 uppercase tracking-widest">Active Plan</span>
                            <h3 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $plan->name }}</h3>
                        </div>
                    </div>
                    
                    <p class="text-sm text-slate-600 leading-relaxed max-w-xl">
                        {{ $plan->description }}
                    </p>

                    <div class="grid grid-cols-2 gap-6 pt-2">
                        <div class="p-4 bg-white/60 backdrop-blur border border-slate-100 rounded-2xl">
                            <span class="text-xs font-medium text-slate-400">Dimulai Pada</span>
                            <p class="text-sm font-bold text-slate-800 mt-1">{{ $activeSub->started_at?->format('d M Y') }}</p>
                        </div>
                        <div class="p-4 bg-white/60 backdrop-blur border border-slate-100 rounded-2xl">
                            <span class="text-xs font-medium text-slate-400">Berakhir Pada</span>
                            <p class="text-sm font-bold text-slate-800 mt-1">{{ $activeSub->expired_at?->format('d M Y') }}</p>
                        </div>
                    </div>
                </div>

                {{-- Usage Progress Section --}}
                <div class="flex flex-col justify-between p-6 bg-white border border-slate-100 rounded-2xl shadow-sm">
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Vision AI Usage</span>
                            <span class="text-xs font-extrabold text-slate-700 bg-slate-50 px-2.5 py-1 rounded-full border border-slate-100">
                                @if($plan->hasUnlimitedVision())
                                    {{ $usageStats['vision_usage'] }} / Unlimited
                                @else
                                    {{ $usageStats['vision_usage'] }} / {{ $plan->vision_limit }}
                                @endif
                            </span>
                        </div>
                        @if(!$plan->hasUnlimitedVision())
                            <div class="relative w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                                <div class="absolute h-full bg-gradient-to-r from-purple-500 to-indigo-500 rounded-full transition-all duration-500" style="width: {{ $usageStats['vision_percent'] }}%"></div>
                            </div>
                            <div class="flex justify-between text-[10px] text-slate-400 font-semibold">
                                <span>{{ $usageStats['vision_percent'] }}% Terpakai</span>
                                <span>Tersisa {{ max(0, $plan->vision_limit - $usageStats['vision_usage']) }} Kredit</span>
                            </div>
                        @else
                            <div class="relative w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                                <div class="absolute h-full bg-gradient-to-r from-emerald-500 to-teal-500 rounded-full" style="width: 100%"></div>
                            </div>
                            <div class="text-[10px] text-emerald-600 font-semibold">
                                Unlimited / Flexible Credit
                            </div>
                        @endif
                    </div>

                    <div class="border-t border-slate-100 pt-4 mt-6 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i data-lucide="clock" class="w-4 h-4 text-purple-500"></i>
                            <span class="text-xs font-bold text-slate-600">Sisa {{ $activeSub->days_left }} Hari</span>
                        </div>
                        <a href="#plans-section" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-xs font-bold transition">
                            Perpanjang atau Upgrade
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- No Active AI Sub --}}
        <div class="relative overflow-hidden rounded-[2rem] border border-amber-500/10 bg-gradient-to-br from-amber-500/5 via-orange-500/5 to-white p-8 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-2">
                    <h3 class="text-xl font-extrabold text-slate-900 flex items-center gap-2">
                        <i data-lucide="shield-alert" class="w-5 h-5 text-amber-500"></i>
                        AI Subscription Belum Aktif
                    </h3>
                    <p class="text-sm text-slate-600 max-w-xl">
                        Aktifkan AI Subscription secara terpisah untuk membuka asisten cerdas AI WhatsApp, Knowledge Base, Vision AI, dan tools analisis prospek.
                    </p>
                </div>
                <a href="#plans-section" class="px-6 py-3 bg-gradient-to-r from-purple-600 to-indigo-600 text-white rounded-xl text-sm font-extrabold shadow-md hover:from-purple-700 hover:to-indigo-700 transition">
                    Pilih Paket AI Sekarang
                </a>
            </div>
        </div>
    @endif

    {{-- Package Showcase Section --}}
    <div id="plans-section" class="space-y-6 pt-4">
        <div class="text-center max-w-3xl mx-auto space-y-2">
            <span class="px-3 py-1 bg-purple-50 border border-purple-100 rounded-full text-purple-600 font-extrabold text-[10px] uppercase tracking-wider">AI Packages</span>
            <h2 class="text-3xl font-extrabold text-slate-900">Temukan Paket AI yang Sesuai</h2>
            <p class="text-sm text-slate-500">
                Pilih paket AI yang terpisah dan dapat berjalan bersamaan dengan paket Platform Subscription Anda.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-6 pt-4 justify-center">
            @foreach($plans as $plan)
                @php
                    $isCurrent = $activeSub && $activeSub->ai_plan_id == $plan->id;
                    $cardBorder = $plan->is_popular 
                        ? 'border-2 border-purple-500 bg-purple-50/5 shadow-[0_20px_50px_rgba(147,51,234,0.06)]' 
                        : ($plan->isComingSoon() ? 'border border-slate-200 bg-slate-50/50' : 'border border-slate-100 bg-white shadow-sm');
                @endphp
                <div class="relative rounded-[2rem] p-6 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-md {{ $cardBorder }}">
                    
                    @if($plan->is_popular)
                        <span class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-3 py-1 bg-purple-600 text-white text-[9px] font-extrabold rounded-full uppercase tracking-wider">Paling Populer</span>
                    @endif

                    <div class="space-y-5">
                        <div class="space-y-1">
                            <span class="text-[10px] font-extrabold text-purple-500 uppercase tracking-widest">NexaBot AI</span>
                            <h3 class="text-lg font-extrabold text-slate-950 flex items-center gap-1.5">
                                {{ $plan->name }}
                                @if($plan->isComingSoon())
                                    <span class="bg-amber-500 text-white text-[8px] font-extrabold px-1.5 py-0.5 rounded uppercase tracking-wider">Soon</span>
                                @endif
                            </h3>
                        </div>

                        <div class="flex flex-col">
                            @if($plan->isComingSoon())
                                <span class="text-xl font-extrabold text-slate-400">Segera Hadir</span>
                            @elseif($plan->is_enterprise)
                                <span class="text-lg font-extrabold text-purple-600">Hubungi Kami</span>
                            @else
                                <span class="text-2xl font-extrabold text-slate-950">
                                    Rp {{ number_format($plan->price, 0, ',', '.') }}
                                </span>
                                <span class="text-[10px] text-slate-400 font-medium">/ 30 Hari</span>
                            @endif
                        </div>

                        <div class="border-t border-slate-100 pt-4">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-3">Fitur Utama</p>
                            <ul class="space-y-2.5 text-xs text-slate-600">
                                <li class="flex items-center gap-2">
                                    <span class="w-4 h-4 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">✓</span>
                                    <span>AI Auto Reply & Chat</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="w-4 h-4 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">✓</span>
                                    <span>Knowledge Base AI</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    @if($plan->vision_limit > 0)
                                        <span class="w-4 h-4 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">✓</span>
                                        <span class="font-semibold text-purple-700">{{ $plan->vision_limit }} Vision AI / bln</span>
                                    @elseif($plan->hasUnlimitedVision())
                                        <span class="w-4 h-4 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">✓</span>
                                        <span class="font-semibold text-purple-700">Unlimited Vision AI</span>
                                    @else
                                        <span class="w-4 h-4 rounded-full bg-slate-100 flex items-center justify-center shrink-0 text-slate-400">✕</span>
                                        <span class="text-slate-400 line-through">Tanpa Vision AI</span>
                                    @endif
                                </li>
                                @if($plan->has_ai_reply_suggestions)
                                    <li class="flex items-center gap-2">
                                        <span class="w-4 h-4 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">✓</span>
                                        <span>AI Reply Suggestion</span>
                                    </li>
                                @endif
                                @if($plan->has_ocr)
                                    <li class="flex items-center gap-2">
                                        <span class="w-4 h-4 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">✓</span>
                                        <span>OCR & Document Reader</span>
                                    </li>
                                @endif
                                @if($plan->has_dedicated_ai_resource)
                                    <li class="flex items-center gap-2">
                                        <span class="w-4 h-4 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">✓</span>
                                        <span class="font-semibold text-indigo-700 text-[10px]">Dedicated AI Resource</span>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    </div>

                    <div class="pt-6">
                        @if($isCurrent)
                            <button disabled class="w-full py-2.5 bg-slate-100 border border-slate-200 text-slate-400 font-bold text-xs rounded-xl cursor-not-allowed uppercase tracking-wider flex items-center justify-center gap-1">
                                <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                Paket Aktif
                            </button>
                        @elseif($plan->isComingSoon())
                            <button disabled class="w-full py-2.5 bg-amber-50 border border-amber-200 text-amber-600 font-bold text-xs rounded-xl cursor-not-allowed uppercase tracking-wider">
                                Coming Soon
                            </button>
                        @elseif($plan->is_enterprise)
                            <a href="https://wa.me/628132024295" target="_blank" class="block w-full py-2.5 text-center bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl uppercase tracking-wider transition">
                                Hubungi Sales
                            </a>
                        @else
                            <a href="{{ route('ai.checkout', ['aiPlan' => $plan->slug]) }}" class="block w-full py-2.5 text-center bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-xl uppercase tracking-wider transition shadow-sm">
                                Pilih Paket
                            </a>
                        @endif
                    </div>

                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
