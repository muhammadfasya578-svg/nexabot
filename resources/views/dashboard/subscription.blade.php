@extends('dashboard.layout')

@section('title', 'Subscription Status')
@section('page_title', 'Langganan Saya')

@section('content')
    @php
        $isSubscriptionActive = $subscription && $subscription->status === 'active' && (!$subscription->expired_at || $subscription->expired_at->isFuture());
    @endphp
    <div class="space-y-8 animate-fadeIn">

        {{-- Subscription Details Section --}}
        <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
            <div class="p-6 md:p-8 border-b border-slate-50 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Status Paket Saat Ini</h3>
                    <p class="text-xs text-slate-400 mt-1 font-medium">Informasi paket langganan platform dan fitur AI Anda.</p>
                </div>
                <div class="p-2.5 bg-slate-50 rounded-2xl">
                    <i data-lucide="shield-check" class="w-6 h-6 text-slate-400"></i>
                </div>
            </div>

            <div class="p-6 md:p-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    {{-- Platform Subscription Detail --}}
                    <div class="space-y-4">
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                            <i data-lucide="layout" class="w-4 h-4 text-indigo-650"></i>
                            Detail Paket Platform
                        </h4>
                        @if ($subscription)
                            <div class="bg-slate-50 rounded-2xl p-5 space-y-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Nama Paket</span>
                                    <span class="text-sm font-extrabold text-slate-800">{{ $subscription->package->name }}</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Harga</span>
                                    <span class="text-sm font-extrabold text-slate-800">
                                        @if($subscription->package->price == 0)
                                            Gratis
                                        @elseif($subscription->package->slug === 'enterprise')
                                            Custom
                                        @else
                                            Rp {{ number_format($subscription->package->price, 0, ',', '.') }}/bln
                                        @endif
                                    </span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Tanggal Berakhir</span>
                                    <span class="text-sm font-bold text-slate-800">{{ $subscription->expired_at ? $subscription->expired_at->format('d M Y') : '-' }}</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Status</span>
                                    @if ($isSubscriptionActive)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-green-50 text-green-700 border border-green-150">Active</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-150">Expired</span>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="bg-slate-50 rounded-2xl p-5 text-center text-xs text-slate-400 font-medium py-8 border border-dashed border-slate-200">
                                Belum memiliki paket platform aktif. Silakan pilih paket di bawah ini.
                            </div>
                        @endif
                    </div>

                    {{-- AI Subscription Detail --}}
                    <div class="space-y-4">
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                            <i data-lucide="sparkles" class="w-4 h-4 text-purple-600"></i>
                            Detail AI Add-on
                        </h4>
                        @if ($user->hasActiveAISubscription())
                            <div class="bg-purple-50/10 border border-purple-100 rounded-2xl p-5 space-y-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Paket</span>
                                    <span class="text-sm font-extrabold text-purple-700">AI Add-on Subscription</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Tanggal Berakhir</span>
                                    <span class="text-sm font-bold text-purple-700">{{ $user->ai_expired_at ? $user->ai_expired_at->format('d M Y') : '-' }}</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Status</span>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-150">Active</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Penggunaan Token Bulan Ini</span>
                                    <span class="text-sm font-extrabold text-slate-800">{{ number_format($aiUsage, 0, ',', '.') }} Token</span>
                                </div>
                            </div>
                        @else
                            <div class="bg-slate-50 rounded-2xl p-5 text-center text-xs text-slate-400 font-medium py-8 border border-dashed border-slate-200">
                                AI Add-on Subscription tidak aktif. Aktifkan add-on di bawah untuk membuka semua fitur AI.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Package Grid Section --}}
        <div class="space-y-12">
            {{-- Platform Plans --}}
            <div class="space-y-6">
                <div>
                    <h3 class="text-lg font-extrabold text-slate-800 tracking-tight">Pilih Paket Langganan Utama</h3>
                    <p class="text-xs text-slate-400 mt-1 font-medium">Pilih paket platform yang sesuai dengan skala bisnis Anda.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($packages->filter(fn($p) => in_array($p->slug, ['starter', 'professional', 'business', 'enterprise'])) as $pkg)
                        @php
                            $features = [];
                            $notIncluded = [];

                            if ($pkg->slug === 'starter') {
                                $features = [
                                    '1 WhatsApp Device',
                                    '1 Team Member',
                                    'Inbox & Live Chat',
                                    'Broadcast & Automasi',
                                    'Tanpa Akses AI Chatbot'
                                ];
                                $notIncluded = [
                                    'CRM Leads',
                                    'Custom Permissions',
                                    'Audit Logs'
                                ];
                            } elseif ($pkg->slug === 'professional') {
                                $features = [
                                    '2 WhatsApp Device',
                                    '3 Team Member',
                                    'Inbox & Live Chat',
                                    'Broadcast & Automasi',
                                    'Tanpa Akses AI Chatbot'
                                ];
                                $notIncluded = [
                                    'CRM Leads',
                                    'Custom Permissions',
                                    'Audit Logs'
                                ];
                            } elseif ($pkg->slug === 'business') {
                                $features = [
                                    '5 WhatsApp Device',
                                    '10 Team Member',
                                    'Inbox & Live Chat',
                                    'Broadcast & Automasi',
                                    'CRM Leads',
                                    'Custom Permissions',
                                    'Audit Logs'
                                ];
                                $notIncluded = [
                                    'Dedicated Support'
                                ];
                            } elseif ($pkg->slug === 'enterprise') {
                                $features = [
                                    'Custom WhatsApp Device',
                                    'Custom Team Member',
                                    'Inbox & Live Chat',
                                    'Broadcast & Automasi',
                                    'CRM Leads',
                                    'Custom Permissions',
                                    'Audit Logs',
                                    'Dedicated Support'
                                ];
                                $notIncluded = [];
                            }

                            $isCurrentPkg = $subscription && $subscription->package_id === $pkg->id;
                            $cardStyle = 'border-slate-100 hover:border-slate-200';
                            if ($isCurrentPkg && $isSubscriptionActive) {
                                $cardStyle = 'border-emerald-500 ring-4 ring-emerald-500/10';
                            }
                        @endphp

                        <div class="bg-white border rounded-3xl p-6 shadow-sm flex flex-col justify-between h-full min-h-[460px] transition-all duration-300 hover:shadow-lg {{ $cardStyle }}">
                            <div class="flex-1 flex flex-col">
                                <div class="flex flex-wrap gap-1.5 mb-3">
                                    @if($isCurrentPkg && $isSubscriptionActive)
                                        <span class="bg-emerald-500 text-white text-[9px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-wider">Aktif</span>
                                    @endif
                                </div>

                                <h4 class="text-base font-extrabold text-slate-900">{{ $pkg->name }}</h4>
                                <p class="text-xs text-slate-400 font-medium mt-1 leading-relaxed">{{ $pkg->description }}</p>

                                <div class="mt-4 mb-4">
                                    @if($pkg->slug === 'enterprise')
                                        <span class="text-2xl font-extrabold text-slate-900">Custom</span>
                                    @else
                                        <span class="text-2xl font-extrabold text-slate-900">Rp {{ number_format($pkg->price, 0, ',', '.') }}</span>
                                        <span class="text-xs text-slate-400 font-medium">/ bulan</span>
                                    @endif
                                </div>
                            </div>

                            <div class="space-y-4 pt-4 border-t border-slate-50">
                                <ul class="space-y-2 text-xs text-slate-500 font-medium">
                                    @foreach($features as $feat)
                                        <li class="flex items-start gap-2">
                                            <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500 shrink-0 mt-0.5"></i>
                                            <span>{{ $feat }}</span>
                                        </li>
                                    @endforeach

                                    @foreach($notIncluded as $feat)
                                        <li class="flex items-start gap-2 text-slate-400 line-through opacity-60">
                                            <i data-lucide="x" class="w-3.5 h-3.5 text-slate-300 shrink-0 mt-0.5"></i>
                                            <span>{{ $feat }}</span>
                                        </li>
                                    @endforeach
                                </ul>

                                @if($pkg->slug === 'enterprise')
                                    <a href="https://wa.me/628123456789?text=Halo%20NexaBot%20saya%20tertarik%20paket%20Enterprise" target="_blank" class="w-full block py-3 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-2xl text-xs font-extrabold text-center transition duration-200">
                                        Hubungi Sales
                                    </a>
                                @elseif($isCurrentPkg && $isSubscriptionActive)
                                    <button type="button" disabled class="w-full py-3 px-4 bg-slate-100 text-slate-400 rounded-2xl text-xs font-extrabold text-center cursor-not-allowed">
                                        Paket Aktif Anda
                                    </button>
                                @else
                                    <a href="{{ route('checkout', ['package' => $pkg->slug]) }}" class="w-full block py-3 px-4 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl text-xs font-extrabold text-center transition duration-200 active:scale-[0.98] shadow-md shadow-emerald-500/10">
                                        Pilih Paket
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

    </div>
@endsection