<section class="mt-24 space-y-8 reveal-on-scroll" id="pricing">
    @php
        $entitlementService = app(\App\Services\EntitlementService::class);
        $platformPackages = \App\Models\Package::active()->with('entitlements')->get();
        $aiPlansDb = \App\Models\AiPlan::available()->get();
    @endphp

    <div class="max-w-4xl">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">
            Pricing
        </p>

        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">
            Harga WhatsApp Chatbot AI &amp; Automation untuk Bisnis
        </h2>

        <p class="mt-4 text-base leading-8 text-slate-600">
            Solusi automasi chat WhatsApp terpadu untuk membalas pesan pelanggan 24/7, mengelola alur prospek,
            dan meningkatkan konversi penjualan tanpa menambah beban kerja tim operasional Anda.
        </p>
    </div>

    {{-- ─────────────────────────── PLATFORM PLANS ─────────────────────────── --}}
    <div class="space-y-4">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-500 flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/>
            </svg>
            Paket Platform
        </p>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-4">
            @foreach($platformPackages as $pkg)
                @php
                    $cardClass = $pkg->is_popular
                        ? 'border border-[#16a34a]/20 bg-[#f0fdf4]'
                        : 'bg-white border border-slate-100';
                    $formatted = $entitlementService->formatUiFeatures($pkg);
                @endphp
                <div class="w-full rounded-[2rem] p-6 shadow-[0_30px_100px_rgba(15,23,42,0.08)] transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:shadow-[0_40px_80px_rgba(15,23,42,0.14)] {{ $cardClass }} flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#16a34a]">{{ $pkg->name }}</p>
                            @if($pkg->is_popular)
                                <span class="rounded-full bg-[#16a34a] px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-white">Popular</span>
                            @endif
                        </div>
                        <div class="mt-3 flex flex-col">
                            @if(!empty($pkg->original_price) && $pkg->original_price > $pkg->price)
                                <span class="text-xs line-through text-slate-500">Rp{{ number_format($pkg->original_price, 0, ',', '.') }}/bulan</span>
                            @endif
                            @if($pkg->is_enterprise)
                                <p class="text-2xl font-bold tracking-tight text-[#0f172a]">Custom</p>
                            @elseif((int) $pkg->price === 0)
                                <p class="text-2xl font-bold tracking-tight text-[#0f172a]">Gratis<span class="text-sm font-medium text-slate-500">/bulan</span></p>
                            @else
                                <p class="text-2xl font-bold tracking-tight text-[#0f172a]">
                                    Rp{{ number_format($pkg->price, 0, ',', '.') }}<span class="text-sm font-medium text-slate-500">/bulan</span>
                                </p>
                            @endif
                        </div>

                        <ul class="mt-5 space-y-2.5 text-xs text-slate-600">
                            @foreach($formatted['included'] as $feat)
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-xl bg-[#effaf5] text-[#16a34a] text-[10px] font-bold">✓</span>
                                    <span>{{ $feat }}</span>
                                </li>
                            @endforeach
                            @foreach($formatted['excluded'] as $feat)
                                <li class="flex items-start gap-2.5 text-slate-400 line-through opacity-70">
                                    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-400 text-[10px] font-bold">✕</span>
                                    <span>{{ $feat }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="mt-6">
                        @if($pkg->is_enterprise || ((int) $pkg->price === 0 && $pkg->slug !== 'basic'))
                            @php $salesUrl = $entitlementService->salesWaUrl('Halo NexaBot saya tertarik paket ' . $pkg->name); @endphp
                            @if($salesUrl)
                                <a href="{{ $salesUrl }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex w-full items-center justify-center rounded-full bg-slate-900 hover:bg-slate-700 px-5 py-3 text-xs font-bold uppercase tracking-wider text-white transition">
                                    Hubungi Sales
                                </a>
                            @else
                                <button type="button" disabled
                                    class="inline-flex w-full items-center justify-center rounded-full bg-slate-200 px-5 py-3 text-xs font-bold uppercase tracking-wider text-slate-500 cursor-not-allowed">
                                    Hubungi kami
                                </button>
                            @endif
                        @else
                            <a href="{{ route('checkout', ['package' => $pkg->slug]) }}"
                                class="inline-flex w-full items-center justify-center rounded-full bg-[#16a34a] hover:bg-[#22c55e] px-5 py-3 text-xs font-bold uppercase tracking-wider text-white transition">
                                Pilih Paket
                            </a>
                        @endif
                        <div class="mt-3 text-center">
                            <a href="{{ route('pricing.detail', ['package' => $pkg->slug]) }}" class="text-xs font-medium inline-flex items-center gap-1 text-green-600 hover:text-green-700 transition group">
                                Lihat Detail
                                <svg class="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- ─────────────────────────── AI SUBSCRIPTION PLANS ─────────────────────────── --}}
    <div class="mt-16 space-y-6 pt-10 border-t border-slate-100">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-purple-600 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.346.9H8.02l-.347-.9z"/>
                    </svg>
                    AI Subscription — Terpisah &amp; Fleksibel
                </p>
                <h3 class="mt-2 text-2xl font-bold tracking-tight text-[#0f172a]">Tambahkan Kecerdasan AI ke Bisnis Anda</h3>
                <p class="mt-2 text-sm text-slate-500 max-w-2xl">AI Subscription adalah layanan <strong>terpisah dari paket platform</strong>. Bisa digabungkan dengan paket platform mana pun secara independen.</p>
            </div>
            <div class="shrink-0">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 border border-purple-200 px-4 py-2 text-xs font-semibold text-purple-700">
                    Bebas Kombinasi
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-5">
            @php $isEnterpriseViewer = auth()->check() && $entitlementService->plan(auth()->user())?->is_enterprise; @endphp
            @foreach($aiPlansDb as $ai)
                @continue($ai->is_enterprise && $isEnterpriseViewer)
                @php
                    $isComingSoon = $ai->status === 'coming_soon';
                    $isEnterpriseAi = (bool) $ai->is_enterprise;
                    $isPopularAi = (bool) $ai->is_popular;

                    if ($isComingSoon) {
                        $aiCard   = 'border border-amber-200 bg-amber-50/30';
                        $accent   = 'text-amber-600';
                        $checkBg  = 'bg-amber-100 text-amber-600';
                        $isDark   = false;
                    } elseif ($isPopularAi) {
                        $aiCard   = 'border-2 border-purple-500 bg-gradient-to-b from-purple-50/40 to-white ring-4 ring-purple-500/10';
                        $accent   = 'text-purple-600';
                        $checkBg  = 'bg-purple-100 text-purple-600';
                        $isDark   = false;
                    } elseif ($isEnterpriseAi) {
                        $aiCard   = 'border border-slate-200 bg-gradient-to-b from-slate-800 to-slate-900';
                        $accent   = 'text-purple-300';
                        $checkBg  = 'bg-purple-900/40 text-purple-300';
                        $isDark   = true;
                    } else {
                        $aiCard   = 'border border-purple-100 bg-white';
                        $accent   = 'text-purple-600';
                        $checkBg  = 'bg-purple-50 text-purple-600';
                        $isDark   = false;
                    }
                    $aiFeatures = $entitlementService->formatAiPlanFeatures($ai);
                @endphp
                <div class="rounded-[2rem] p-6 shadow-[0_20px_60px_rgba(15,23,42,0.08)] transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:shadow-[0_40px_80px_rgba(88,28,135,0.15)] {{ $aiCard }} flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold uppercase tracking-[0.15em] {{ $accent }}">{{ $ai->name }}</p>
                            @if($isComingSoon)
                                <span class="rounded-full bg-amber-500 px-2.5 py-1 text-[9px] font-extrabold uppercase tracking-wider text-white">Coming Soon</span>
                            @elseif($isPopularAi)
                                <span class="rounded-full bg-purple-600 px-2.5 py-1 text-[9px] font-extrabold uppercase tracking-wider text-white">Popular</span>
                            @endif
                        </div>

                        <p class="mt-1 text-[11px] {{ $isDark ? 'text-slate-400' : 'text-slate-500' }}">{{ $ai->description }}</p>

                        <div class="mt-3 flex flex-col">
                            @if($isComingSoon)
                                <p class="text-xl font-bold tracking-tight text-amber-600">Coming Soon</p>
                            @elseif($isEnterpriseAi)
                                <p class="text-2xl font-bold tracking-tight text-white">
                                    Rp{{ number_format($ai->price, 0, ',', '.') }}<span class="text-sm font-medium text-slate-400">/bulan</span>
                                </p>
                            @else
                                <p class="text-2xl font-bold tracking-tight text-[#0f172a]">
                                    Rp{{ number_format($ai->price, 0, ',', '.') }}<span class="text-sm font-medium text-slate-500">/bulan</span>
                                </p>
                            @endif
                        </div>

                        <ul class="mt-5 space-y-2 text-xs {{ $isDark ? 'text-slate-300' : 'text-slate-600' }}">
                            @foreach($aiFeatures as $feat)
                                <li class="flex items-start gap-2">
                                    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-xl {{ $checkBg }} text-[10px] font-bold">✓</span>
                                    <span>{{ $feat }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="mt-6">
                        @if($isComingSoon)
                            <button disabled class="inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-amber-100 border border-amber-200 px-5 py-3 text-xs font-bold uppercase tracking-wider text-amber-700 cursor-not-allowed select-none">
                                <span>Coming Soon</span>
                            </button>
                        @elseif($isEnterpriseAi)
                            @php $aiSalesUrl = $entitlementService->salesWaUrl('Halo NexaBot saya tertarik ' . $ai->name); @endphp
                            @if($aiSalesUrl)
                                <a href="{{ $aiSalesUrl }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex w-full items-center justify-center rounded-full bg-white hover:bg-slate-100 px-5 py-3 text-xs font-bold uppercase tracking-wider text-slate-900 transition">
                                    Hubungi Sales
                                </a>
                            @else
                                <button type="button" disabled
                                    class="inline-flex w-full items-center justify-center rounded-full bg-slate-700 px-5 py-3 text-xs font-bold uppercase tracking-wider text-slate-300 cursor-not-allowed">
                                    Hubungi kami
                                </button>
                            @endif
                        @else
                            <a href="{{ route('ai.checkout', ['aiPlan' => $ai->slug]) }}"
                                class="inline-flex w-full items-center justify-center rounded-full {{ $isPopularAi ? 'bg-purple-600 hover:bg-purple-700 shadow-lg shadow-purple-500/25' : 'bg-purple-500 hover:bg-purple-600' }} px-5 py-3 text-xs font-bold uppercase tracking-wider text-white transition">
                                Aktifkan AI
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
