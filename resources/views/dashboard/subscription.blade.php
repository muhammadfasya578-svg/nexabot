@extends('dashboard.layout')

@section('title', 'Subscription Status')
@section('page_title', 'Langganan Saya')

@section('content')
    @php
        $isSubscriptionActive = $subscription && $subscription->status === 'active' && (!$subscription->expired_at || $subscription->expired_at->isFuture());
    @endphp
    <div class="space-y-8 animate-fadeIn">

        {{-- Subscription Detail Card --}}
        <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
            <div class="p-6 md:p-8 border-b border-slate-50 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Status Paket Saat Ini</h3>
                    <p class="text-xs text-slate-400 mt-1 font-medium">Informasi paket langganan NexaBot Anda.</p>
                </div>
                <div class="p-2.5 bg-slate-50 rounded-2xl">
                    <i data-lucide="shield-check" class="w-6 h-6 text-slate-400"></i>
                </div>
            </div>

            <div class="p-6 md:p-8">
                @if ($subscription)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-6">
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Nama Paket</label>
                            <p class="text-base font-extrabold text-slate-800">{{ $subscription->package->name }}</p>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Harga Paket</label>
                            <p class="text-base font-extrabold text-slate-800">Rp {{ number_format($subscription->package->price, 0, ',', '.') }}<span class="text-xs font-medium text-slate-400">/bln</span></p>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Tanggal Berakhir</label>
                            <p class="text-sm font-bold text-slate-800">
                                {{ $subscription->expired_at ? $subscription->expired_at->format('d M Y') : '-' }}</p>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">AI Included</label>
                            <p class="text-sm font-bold text-slate-800">
                                @if($aiIncluded)
                                    <span class="inline-flex items-center gap-1 text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full text-xs font-bold border border-emerald-100">
                                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i> AI Included
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-slate-500 bg-slate-50 px-2.5 py-1 rounded-full text-xs font-bold border border-slate-200">
                                        BYOK Only
                                    </span>
                                @endif
                            </p>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Kuota AI</label>
                            <p class="text-sm font-bold text-slate-800">
                                {{ $aiQuota }}
                            </p>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Sisa Kuota AI</label>
                            <p class="text-sm font-bold text-slate-800">
                                {{ $aiRemaining }}
                            </p>
                        </div>
                    </div>

                    @if($aiIncluded)
                        @php
                            $limitVal = (strpos($subscription->package->slug, 'pro-ai') !== false) ? 10000000 : 33300000;
                            $percent = min(100, round(($aiUsage / $limitVal) * 100, 2));
                        @endphp
                        <div class="mt-6 pt-6 border-t border-slate-150 space-y-2">
                            <div class="flex justify-between items-center text-xs">
                                <span class="font-bold text-slate-500">Progress Penggunaan Kuota AI</span>
                                <span class="font-extrabold text-slate-800">{{ number_format($aiUsage, 0, ',', '.') }} / {{ $aiQuota }} ({{ $percent }}%)</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden">
                                <div class="bg-indigo-600 h-3 rounded-full transition-all duration-500" style="width: {{ $percent }}%"></div>
                            </div>
                        </div>
                    @endif

                    <div class="mt-6 pt-6 border-t border-slate-50 flex items-center justify-between">
                        <div>
                            @if ($isSubscriptionActive)
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-green-50 text-green-700 border border-green-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                    Active
                                </span>
                            @elseif ($subscription->status === 'cancelled')
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-slate-50 text-slate-600 border border-slate-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                    Cancelled
                                </span>
                            @elseif ($subscription->status === 'pending')
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Pending
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                    Expired
                                </span>
                            @endif
                        </div>
                        <span class="text-xs text-slate-400 font-medium">Auto-renew tidak aktif (Staging Mode)</span>
                    </div>
                @else
                    <div class="text-center py-10">
                        <div
                            class="w-14 h-14 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-4 border border-amber-100">
                            <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                        </div>
                        <h4 class="text-base font-extrabold text-slate-800">Belum memiliki paket aktif</h4>
                        <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto font-medium">Silakan pilih paket berlangganan di
                            bawah ini untuk mengaktifkan akses penuh ke dashboard.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Package Selection --}}
        <div class="space-y-6">
            <div>
                <h3 class="text-lg font-extrabold text-slate-800 tracking-tight">Pilih Paket Berlangganan</h3>
                <p class="text-xs text-slate-400 mt-1 font-medium">Dapatkan akses instan ke automasi WhatsApp dan AI Agent
                    dengan memilih paket pilihan Anda.</p>
            </div>

            {{-- BYOK Packages Row --}}
            <div class="space-y-4">
                <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                    <div>
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest flex items-center gap-2">
                            <i data-lucide="key" class="w-4 h-4 text-emerald-600"></i>
                            Gunakan API Key Sendiri (BYOK)
                        </h4>
                        <p class="text-[11px] text-slate-400 mt-0.5">Sangat hemat. Hubungkan API Key OpenAI atau Gemini milik Anda sendiri.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($packages->filter(fn($p) => in_array($p->slug, ['basic', 'pro', 'business'])) as $pkg)
                        @php
                            $features = [];
                            $notIncluded = [];

                            if ($pkg->slug === 'basic') {
                                $features = [
                                    '1 WhatsApp Device',
                                    'AI Auto Reply (Tanpa Batas)',
                                    'CRM Leads',
                                    'Live Monitoring',
                                    '1 Automation Workflow',
                                    '3 Aksi & 1 Kata Kunci/Automation'
                                ];
                                $notIncluded = [
                                    'Knowledge Base & AI Settings',
                                    'Broadcast & AI Follow Up',
                                    'Multi User & Team Management',
                                    'Audit Log & Team Performance',
                                    'AI Included (BYOK/Quota)'
                                ];
                            } elseif ($pkg->slug === 'pro') {
                                $features = [
                                    '2 WhatsApp Devices',
                                    'AI Chatbot',
                                    'CRM Leads & AI Lead Assistant',
                                    'Broadcast & Follow Up',
                                    'Analytics Dashboard & Live Monitoring',
                                    'Knowledge Base & AI Settings',
                                    'Workflow Automation',
                                    'Menggunakan API AI milik sendiri (BYOK)'
                                ];
                                $notIncluded = [
                                    'Multi User & Permission Management',
                                    'Audit Log & Team Performance',
                                    'Workspace Activity & AI Included'
                                ];
                            } elseif ($pkg->slug === 'pro-ai') {
                                $features = [
                                    '2 WhatsApp Devices',
                                    'AI Chatbot',
                                    'CRM Leads & AI Lead Assistant',
                                    'Broadcast & Follow Up',
                                    'Analytics Dashboard & Live Monitoring',
                                    'Knowledge Base & AI Settings',
                                    'Workflow Automation',
                                    'Termasuk 10.000.000 Token AI / Bulan'
                                ];
                                $notIncluded = [
                                    'Multi User & Permission Management',
                                    'Audit Log & Team Performance',
                                    'Workspace Activity & API AI BYOK'
                                ];
                            } elseif ($pkg->slug === 'business') {
                                $features = [
                                    'Semua Fitur Pro',
                                    'Multi User & Permission Management',
                                    'Audit Log & Workspace Activity',
                                    'Team Performance Monitoring',
                                    '5 WhatsApp Devices',
                                    'Menggunakan API AI milik sendiri (BYOK)'
                                ];
                                $notIncluded = [
                                    'AI Included (10M / 33.3M Token)'
                                ];
                            } elseif ($pkg->slug === 'business-ai') {
                                $features = [
                                    'Semua Fitur Pro',
                                    'Multi User & Permission Management',
                                    'Audit Log & Workspace Activity',
                                    'Team Performance Monitoring',
                                    '5 WhatsApp Devices',
                                    'Termasuk 33.300.000 Token AI / Bulan'
                                ];
                                $notIncluded = [
                                    'API AI BYOK'
                                ];
                            } else {
                                $features = [
                                    '1 WhatsApp Device',
                                    'AI Chatbot',
                                    'CRM Leads',
                                    'Broadcast & Follow Up',
                                    'Knowledge Base'
                                ];
                                $notIncluded = [];
                            }

                            $cardStyle = 'border-slate-100 hover:border-slate-200';
                            if ($pkg->status === 'coming_soon') {
                                $cardStyle = 'border-amber-200 bg-amber-50/20 opacity-80';
                            } elseif ($isSubscriptionActive && $subscription->package_id === $pkg->id) {
                                $cardStyle = 'border-emerald-500 ring-4 ring-emerald-500/10';
                            }
                        @endphp

                        <div class="bg-white border rounded-3xl p-6 shadow-sm flex flex-col justify-between h-full min-h-[480px] transition-all duration-300 hover:shadow-lg {{ $cardStyle }}">
                            <div class="flex-1 flex flex-col">
                                {{-- Badges --}}
                                <div class="flex flex-wrap gap-1.5 mb-3">
                                    @if($pkg->status === 'coming_soon')
                                        <span class="bg-amber-500 text-white text-[9px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-wider">🚀 Coming Soon</span>
                                    @elseif($isSubscriptionActive && $subscription->package_id === $pkg->id)
                                        <span class="bg-emerald-500 text-white text-[9px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-wider">Aktif</span>
                                    @endif

                                    @if($pkg->slug === 'basic')
                                        <span class="bg-blue-600 text-white text-[9px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-wider">Free Plan</span>
                                    @endif
                                </div>

                                <h4 class="text-base font-extrabold {{ $pkg->status === 'coming_soon' ? 'text-amber-800' : 'text-slate-900' }}">{{ $pkg->name }}</h4>
                                <p class="text-xs text-slate-400 font-medium mt-1 leading-relaxed">{{ $pkg->description }}</p>

                                <div class="mt-4 mb-4">
                                    @if($pkg->status === 'coming_soon')
                                        <span class="text-lg font-extrabold text-amber-700">Segera Hadir</span>
                                    @elseif($pkg->price == 0)
                                        <span class="text-2xl font-extrabold text-slate-900">Gratis</span>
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

                                @if($pkg->status === 'coming_soon')
                                    <button type="button" disabled class="w-full py-3 px-4 bg-amber-50 border border-amber-200 text-amber-600 rounded-2xl text-xs font-extrabold text-center cursor-not-allowed">
                                        🚀 Coming Soon
                                    </button>
                                @elseif($isSubscriptionActive && $subscription->package_id === $pkg->id)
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

            {{-- AI Included Packages Row --}}
            <div class="space-y-4 pt-6">
                <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                    <div>
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest flex items-center gap-2">
                            <i data-lucide="sparkles" class="w-4 h-4 text-indigo-650"></i>
                            Sudah Termasuk AI (AI Included)
                        </h4>
                        <p class="text-[11px] text-slate-400 mt-0.5">Praktis & siap pakai. Sudah termasuk kuota token AI bulanan dari NexaBot tanpa setup API tambahan.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl">
                    @foreach($packages->filter(fn($p) => in_array($p->slug, ['pro-ai', 'business-ai'])) as $pkg)
                        @php
                            $features = [];
                            $notIncluded = [];

                            if ($pkg->slug === 'pro-ai') {
                                $features = [
                                    'Semua Fitur Pro',
                                    'AI Included (10 Juta Token / Bulan)',
                                    'Tampilkan badge AI Included',
                                    '2 WhatsApp Devices',
                                    'CRM Leads & AI Lead Assistant',
                                    'Broadcast & Follow Up',
                                    'Workflow Automation & Knowledge Base'
                                ];
                            } elseif ($pkg->slug === 'business-ai') {
                                $features = [
                                    'Semua Fitur Business',
                                    'AI Included (33.3 Juta Token / Bulan)',
                                    'Tampilkan badge AI Included',
                                    'Multi User & Permission Management',
                                    'Audit Log & Workspace Activity',
                                    '5 WhatsApp Devices'
                                ];
                            }

                            $cardStyle = 'border-indigo-200 hover:border-indigo-350 bg-gradient-to-b from-indigo-50/10 to-transparent';
                            if ($pkg->slug === 'business-ai') {
                                $cardStyle = 'border-purple-200 hover:border-purple-350 bg-gradient-to-b from-purple-50/10 to-transparent';
                            }
                            if ($pkg->status === 'coming_soon') {
                                $cardStyle = 'border-amber-200 bg-amber-50/20 opacity-80';
                            } elseif ($isSubscriptionActive && $subscription->package_id === $pkg->id) {
                                $cardStyle = 'border-emerald-500 ring-4 ring-emerald-500/10';
                            }
                        @endphp

                        <div class="bg-white border rounded-3xl p-6 shadow-sm flex flex-col justify-between h-full min-h-[480px] transition-all duration-300 hover:shadow-lg {{ $cardStyle }}">
                            <div class="flex-1 flex flex-col">
                                {{-- Badges --}}
                                <div class="flex flex-wrap gap-1.5 mb-3">
                                    @if($pkg->status === 'coming_soon')
                                        <span class="bg-amber-500 text-white text-[9px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-wider">🚀 Coming Soon</span>
                                    @elseif($isSubscriptionActive && $subscription->package_id === $pkg->id)
                                        <span class="bg-emerald-500 text-white text-[9px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-wider">Aktif</span>
                                    @endif

                                    <span class="bg-indigo-600 text-white text-[9px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-wider inline-flex items-center gap-0.5">
                                        <i data-lucide="sparkles" class="w-2.5 h-2.5"></i> AI Included
                                    </span>
                                </div>

                                <h4 class="text-base font-extrabold {{ $pkg->status === 'coming_soon' ? 'text-amber-800' : 'text-slate-900' }}">{{ $pkg->name }}</h4>
                                <p class="text-xs text-slate-400 font-medium mt-1 leading-relaxed">{{ $pkg->description }}</p>

                                <div class="mt-4 mb-4">
                                    @if($pkg->status === 'coming_soon')
                                        <span class="text-lg font-extrabold text-amber-700">Segera Hadir</span>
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
                                </ul>

                                @if($pkg->status === 'coming_soon')
                                    <button type="button" disabled class="w-full py-3 px-4 bg-amber-50 border border-amber-200 text-amber-600 rounded-2xl text-xs font-extrabold text-center cursor-not-allowed">
                                        🚀 Coming Soon
                                    </button>
                                @elseif($isSubscriptionActive && $subscription->package_id === $pkg->id)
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