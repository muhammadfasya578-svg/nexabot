@extends('dashboard.layout')

@section('title', $title)
@section('page_title', $title)

@section('content')
<div class="max-w-5xl mx-auto py-12 px-4 animate-fadeIn">
    <div class="bg-white border border-slate-100 rounded-3xl shadow-[0_15px_40px_rgba(15,23,42,0.04)] overflow-hidden p-8 md:p-12 relative">
        <div class="absolute -top-24 -left-24 w-48 h-48 bg-indigo-500/5 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -right-24 w-48 h-48 bg-purple-500/5 rounded-full blur-3xl"></div>

        <div class="max-w-2xl mx-auto text-center relative z-10">
            <div class="w-20 h-20 bg-gradient-to-br from-indigo-50 to-purple-50 text-indigo-650 rounded-full flex items-center justify-center mx-auto mb-6 shadow-sm border border-indigo-100/50">
                <i data-lucide="sparkles" class="w-8 h-8 animate-pulse"></i>
            </div>

            <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight mb-3">Fitur Ini Belum Tersedia di Paket Anda</h1>
            <p class="text-slate-500 text-sm md:text-base leading-relaxed mb-6">{{ $description }}</p>

            @php
                $lower = strtolower($title ?? '');
                $isBroadcast = str_contains($lower, 'broadcast') || str_contains($lower, 'siaran');
                $isAutomation = str_contains($lower, 'automation') || str_contains($lower, 'automasi');
                $currPkg = $user->activeSubscription()?->package?->name ?? 'Starter';
                $currSlug = $user->activeSubscription()?->package?->slug ?? 'starter';
            @endphp

            @if($isAutomation)
                <p class="text-xs text-indigo-600 font-bold mb-4 bg-indigo-50 inline-block px-4 py-1.5 rounded-full">💡 Modul Automasi tersedia di paket <strong>Professional</strong> & <strong>Business</strong>.</p>
            @elseif($isBroadcast)
                <p class="text-xs text-indigo-600 font-bold mb-4 bg-indigo-50 inline-block px-4 py-1.5 rounded-full">💡 Modul Siaran Massal tersedia di paket <strong>Professional</strong> & <strong>Business</strong>.</p>
            @endif

            <div class="bg-gradient-to-br from-slate-50 to-slate-100/55 border border-slate-200 rounded-2xl p-6 text-left mb-8 shadow-sm">
                <div class="relative">
                    <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-200/60">
                        <div>
                            <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Paket Aktif Anda</p>
                            <p class="font-extrabold text-slate-800 text-base">{{ $currPkg }}</p>
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-slate-200 text-xs font-bold text-slate-600 shadow-sm">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                                {{ $currSlug }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">

                        {{-- Basic --}}
                        <div class="p-4 bg-white rounded-xl border border-slate-100/80 shadow-sm relative overflow-hidden">
                            <span class="absolute top-2 right-2 text-[8px] font-extrabold uppercase px-1.5 py-0.5 bg-slate-100 text-slate-500 rounded">Gratis</span>
                            <h4 class="font-extrabold text-xs text-slate-700 mb-3">Basic</h4>
                            <ul class="text-[11px] text-slate-500 space-y-2 font-semibold">
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0"></i> 1 Device WA</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0"></i> 50 CRM Leads</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="x" class="w-3 h-3 text-red-400 shrink-0"></i> Broadcast</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="x" class="w-3 h-3 text-red-400 shrink-0"></i> Workflow Automation</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="x" class="w-3 h-3 text-red-400 shrink-0"></i> AI Lead Assistant</li>
                            </ul>
                        </div>

                        {{-- Pro --}}
                        <div class="p-4 bg-gradient-to-b from-indigo-50/50 to-indigo-50/20 rounded-xl border border-indigo-100 shadow-sm relative overflow-hidden">
                            <span class="absolute top-2 right-2 text-[8px] font-extrabold uppercase px-1.5 py-0.5 bg-indigo-100 text-indigo-700 rounded">Populer</span>
                            <h4 class="font-extrabold text-xs text-indigo-950 mb-1">Pro</h4>
                            <p class="text-[10px] text-indigo-400 font-bold mb-3">Rp 149.000/bln</p>
                            <ul class="text-[11px] text-indigo-950 space-y-2 font-bold">
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-indigo-500 shrink-0"></i> 2 Device WA</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-indigo-500 shrink-0"></i> 500 CRM Leads</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-indigo-500 shrink-0"></i> Broadcast 1.000/bln</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-indigo-500 shrink-0"></i> Workflow Automation</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-indigo-500 shrink-0"></i> AI Lead Assistant</li>
                            </ul>
                        </div>

                        {{-- Business --}}
                        <div class="p-4 bg-white rounded-xl border border-slate-100/80 shadow-sm relative overflow-hidden">
                            <span class="absolute top-2 right-2 text-[8px] font-extrabold uppercase px-1.5 py-0.5 bg-purple-100 text-purple-700 rounded">Bisnis</span>
                            <h4 class="font-extrabold text-xs text-slate-700 mb-1">Business</h4>
                            <p class="text-[10px] text-slate-400 font-bold mb-3">Rp 349.000/bln</p>
                            <ul class="text-[11px] text-slate-600 space-y-2 font-semibold">
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0"></i> 5 Device WA</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0"></i> Unlimited Leads</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0"></i> Broadcast Tak Terbatas</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0"></i> Automation Unlimited</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0"></i> Adaptive AI Follow-Up</li>
                            </ul>
                        </div>

                        {{-- Enterprise --}}
                        <div class="p-4 bg-white rounded-xl border border-slate-100/80 shadow-sm relative overflow-hidden">
                            <span class="absolute top-2 right-2 text-[8px] font-extrabold uppercase px-1.5 py-0.5 bg-amber-100 text-amber-700 rounded">Korporat</span>
                            <h4 class="font-extrabold text-xs text-slate-700 mb-1">Enterprise</h4>
                            <p class="text-[10px] text-slate-400 font-bold mb-3">Rp 569.000/bln</p>
                            <ul class="text-[11px] text-slate-600 space-y-2 font-semibold">
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0"></i> Device Tak Terbatas</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0"></i> Bonus AI Core</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0"></i> Semua Fitur Business</li>
                                <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0"></i> Dedicated Support</li>
                            </ul>
                        </div>

                    </div>

                    <div class="mt-6 text-center">
                        <a href="{{ route('dashboard.subscription') }}" class="inline-flex items-center gap-2 px-6 py-3.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white rounded-xl font-extrabold text-sm shadow-lg shadow-indigo-600/20 transition-all duration-200 hover:-translate-y-0.5">
                            <i data-lucide="arrow-up-circle" class="w-4 h-4"></i> Lihat Paket & Upgrade
                        </a>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-8">
                <div class="p-5 bg-white rounded-2xl border border-slate-100/80 text-center shadow-sm hover:shadow-md transition">
                    <i data-lucide="zap" class="w-6 h-6 mx-auto text-indigo-500 mb-3 animate-pulse"></i>
                    <h5 class="font-bold text-xs mb-1.5 text-slate-800">Automasi Instan</h5>
                    <p class="text-[10px] text-slate-400 leading-relaxed">Buat alur percakapan otomatis berdasarkan pemicu kata kunci.</p>
                </div>

                <div class="p-5 bg-white rounded-2xl border border-slate-100/80 text-center shadow-sm hover:shadow-md transition">
                    <i data-lucide="send" class="w-6 h-6 mx-auto text-indigo-500 mb-3"></i>
                    <h5 class="font-bold text-xs mb-1.5 text-slate-800">Siaran Massal</h5>
                    <p class="text-[10px] text-slate-400 leading-relaxed">Kirim kampanye ke ribuan kontak WhatsApp hanya dengan sekali klik.</p>
                </div>

                <div class="p-5 bg-white rounded-2xl border border-slate-100/80 text-center shadow-sm hover:shadow-md transition">
                    <i data-lucide="sparkles" class="w-6 h-6 mx-auto text-indigo-500 mb-3"></i>
                    <h5 class="font-bold text-xs mb-1.5 text-slate-800">AI Sales Agent</h5>
                    <p class="text-[10px] text-slate-400 leading-relaxed">AI terlatih yang membalas chat dan follow-up lead secara otomatis.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
