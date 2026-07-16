<section class="mt-24 space-y-8 reveal-on-scroll" id="pricing">
    <div class="max-w-4xl">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">
            Pricing
        </p>

        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">
            Harga WhatsApp Chatbot AI &amp; Automation untuk Bisnis
        </h2>

        <p class="mt-4 text-base leading-8 text-slate-600">
            NexaBot AI menyediakan layanan
            <strong>WhatsApp Chatbot AI</strong>,
            <strong>WhatsApp Automation</strong>,
            <strong>AI Chatbot</strong>,
            <strong>WhatsApp Broadcast</strong>,
            <strong>Lead Management</strong>,
            <strong>Customer Support Automation</strong>,
            <strong>AI Follow Up</strong>, dan
            <strong>Centralized Data Management</strong>
            untuk membantu bisnis membalas pelanggan otomatis, mengelola prospek,
            meningkatkan closing penjualan, dan menghemat waktu operasional.
        </p>

        <p class="mt-4 text-sm leading-7 text-slate-600">
            Pilih paket WhatsApp Chatbot sesuai kebutuhan bisnis Anda. Cocok untuk
            UMKM, toko online, klinik, sekolah, agen properti, travel, hingga
            perusahaan yang membutuhkan sistem customer service otomatis 24 jam.
        </p>
    </div>

    {{-- ─────────────────────────── PLATFORM PLANS ─────────────────────────── --}}
    <div class="space-y-4">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400 flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/>
            </svg>
            Paket Platform
        </p>
        @php
            $platformPlans = [
                ['name' => 'Starter',      'price' => 'Rp99.000',  'period' => '/bulan', 'original' => 'Rp199.000/bulan', 'highlight' => false, 'url' => 'starter',      'is_enterprise' => false, 'features' => ['1 WhatsApp Device', '1 Team Member', 'Auto reply 24/7', 'Keyword Response', 'Lead Management (100)', 'Basic Campaign']],
                ['name' => 'Professional', 'price' => 'Rp299.000', 'period' => '/bulan', 'original' => 'Rp499.000/bulan', 'highlight' => false, 'url' => 'professional', 'is_enterprise' => false, 'features' => ['2 WhatsApp Device', '3 Team Member', 'Custom Variables & Prompting', 'Custom Response Style', 'Lead Management (1000)', 'Standard Campaign']],
                ['name' => 'Business',     'price' => 'Rp699.000', 'period' => '/bulan', 'original' => 'Rp1.199.000/bulan', 'highlight' => true,  'url' => 'business',     'is_enterprise' => false, 'features' => ['5 WhatsApp Device', '10 Team Member', 'Campaign Follow Up (5 active)', 'WhatsApp Broadcast Massal', 'Analytics & Live Monitor', 'Audit Logs & Team Access']],
                ['name' => 'Enterprise',   'price' => 'Custom',    'period' => '',       'original' => null,               'highlight' => false, 'url' => 'enterprise',   'is_enterprise' => true,  'features' => ['Custom WhatsApp Devices', 'Custom Team Members', 'SLA & Dedicated Account Manager', 'Custom Integration', 'Unlimited Campaign & Follow Ups', 'Advanced Analytics']],
            ];
        @endphp
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-4">
            @foreach($platformPlans as $plan)
                @php
                    $cardClass = $plan['highlight']
                        ? 'border border-[#16a34a]/20 bg-[#f0fdf4]'
                        : 'bg-white border border-slate-100';
                @endphp
                <div class="w-full rounded-[2rem] p-6 shadow-[0_30px_100px_rgba(15,23,42,0.08)] transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:shadow-[0_40px_80px_rgba(15,23,42,0.14)] {{ $cardClass }} flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#16a34a]">{{ $plan['name'] }}</p>
                            @if($plan['highlight'])
                                <span class="rounded-full bg-[#16a34a] px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-white">Popular</span>
                            @endif
                        </div>
                        <div class="mt-3 flex flex-col">
                            @if(!empty($plan['original']))
                                <span class="text-xs line-through text-slate-400">{{ $plan['original'] }}</span>
                            @endif
                            <p class="text-2xl font-bold tracking-tight text-[#0f172a]">
                                {{ $plan['price'] }}<span class="text-sm font-medium text-slate-400">{{ $plan['period'] }}</span>
                            </p>
                        </div>
                        <ul class="mt-5 space-y-2.5 text-xs text-slate-600">
                            @foreach($plan['features'] as $feat)
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-xl bg-[#effaf5] text-[#16a34a] text-[10px] font-bold">✓</span>
                                    {{ $feat }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="mt-6">
                        @if($plan['is_enterprise'])
                            <a href="https://wa.me/628123456789?text=Halo%20NexaBot%20saya%20tertarik%20paket%20Enterprise" target="_blank"
                                class="inline-flex w-full items-center justify-center rounded-full bg-slate-900 hover:bg-slate-700 px-5 py-3 text-xs font-bold uppercase tracking-wider text-white transition">
                                Hubungi Sales
                            </a>
                        @else
                            <a href="{{ route('checkout', ['package' => $plan['url']]) }}"
                                class="inline-flex w-full items-center justify-center rounded-full bg-[#16a34a] hover:bg-[#22c55e] px-5 py-3 text-xs font-bold uppercase tracking-wider text-white transition">
                                Pilih Paket
                            </a>
                        @endif
                        <div class="mt-3 text-center">
                            <a href="/pricing/{{ $plan['url'] }}" class="text-xs font-medium inline-flex items-center gap-1 text-green-600 hover:text-green-700 transition group">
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

        {{-- Section Header --}}
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-purple-600 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.346.9H8.02l-.347-.9z"/>
                    </svg>
                    AI Subscription — Terpisah &amp; Fleksibel
                </p>
                <h3 class="mt-2 text-2xl font-bold tracking-tight text-[#0f172a]">Tambahkan Kecerdasan AI ke Bisnis Anda</h3>
                <p class="mt-2 text-sm text-slate-500 max-w-2xl">AI Subscription adalah layanan <strong>terpisah dari paket platform</strong>. Bisa digabungkan dengan Starter, Professional, maupun Business secara independen — beli platform saja, atau tambah AI kapan saja.</p>
            </div>
            <div class="shrink-0">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 border border-purple-200 px-4 py-2 text-xs font-semibold text-purple-700">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    Bebas Kombinasi
                </span>
            </div>
        </div>

        {{-- AI Plan Cards --}}
        @php
            $aiPlans = [
                [
                    'name'        => 'AI Core',
                    'price'       => 'Rp49.000',
                    'original'    => 'Rp99.000/bulan',
                    'period'      => '/bulan',
                    'tagline'     => 'Mulai perjalanan AI Anda',
                    'highlight'   => false,
                    'coming_soon' => false,
                    'enterprise'  => false,
                    'url'         => 'ai-subscription',
                    'badge'       => null,
                    'features'    => ['AI Auto Reply (Tanpa Batas)', 'AI Reply Suggestions di Inbox', 'Knowledge Base (Text & URL)', 'Basic AI Persona'],
                ],
                [
                    'name'        => 'AI Standard',
                    'price'       => 'Rp149.000',
                    'original'    => 'Rp299.000/bulan',
                    'period'      => '/bulan',
                    'tagline'     => 'AI lengkap untuk tim aktif',
                    'highlight'   => true,
                    'coming_soon' => false,
                    'enterprise'  => false,
                    'url'         => 'ai-subscription',
                    'badge'       => 'Popular',
                    'features'    => ['Semua fitur AI Core', 'Knowledge Base (PDF, Web, Teks)', 'AI Follow-up & Lead Assistant', 'Vision: 50 gambar/bulan', 'Priority AI Processing'],
                ],
                [
                    'name'        => 'AI Vision',
                    'price'       => 'Rp299.000',
                    'original'    => 'Rp499.000/bulan',
                    'period'      => '/bulan',
                    'tagline'     => 'AI yang bisa lihat & analisis gambar',
                    'highlight'   => false,
                    'coming_soon' => false,
                    'enterprise'  => false,
                    'url'         => 'ai-subscription',
                    'badge'       => null,
                    'features'    => ['Semua fitur AI Standard', 'Vision: 100 gambar/bulan', 'Analisis gambar otomatis', 'AI Catalog & Product Vision', 'Deteksi & ekstraksi dokumen'],
                ],
                [
                    'name'        => 'AI Intelligence',
                    'price'       => null,
                    'original'    => null,
                    'period'      => '',
                    'tagline'     => 'AI generasi berikutnya',
                    'highlight'   => false,
                    'coming_soon' => true,
                    'enterprise'  => false,
                    'url'         => 'ai-subscription',
                    'badge'       => 'Soon',
                    'features'    => ['Semua fitur AI Vision', 'Advanced Reasoning & Agent', 'Multi-step Workflow AI', 'Custom AI Training', 'Dedicated AI Compute'],
                ],
                [
                    'name'        => 'AI Enterprise',
                    'price'       => 'Custom',
                    'original'    => null,
                    'period'      => '',
                    'tagline'     => 'Solusi AI skala enterprise',
                    'highlight'   => false,
                    'coming_soon' => false,
                    'enterprise'  => true,
                    'url'         => 'ai-subscription',
                    'badge'       => null,
                    'features'    => ['Semua fitur AI Intelligence', 'Custom Model Fine-tuning', 'On-premise / Private Deploy', 'SLA & Dedicated AI Engineer', 'Unlimited Vision & Token'],
                ],
            ];
        @endphp

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-5">
            @foreach($aiPlans as $ai)
                @php
                    if ($ai['coming_soon']) {
                        $aiCard   = 'border border-amber-200 bg-amber-50/30';
                        $accent   = 'text-amber-600';
                        $checkBg  = 'bg-amber-100 text-amber-600';
                        $isDark   = false;
                    } elseif ($ai['highlight']) {
                        $aiCard   = 'border-2 border-purple-500 bg-gradient-to-b from-purple-50/40 to-white ring-4 ring-purple-500/10';
                        $accent   = 'text-purple-600';
                        $checkBg  = 'bg-purple-100 text-purple-600';
                        $isDark   = false;
                    } elseif ($ai['enterprise']) {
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
                @endphp
                <div class="rounded-[2rem] p-6 shadow-[0_20px_60px_rgba(15,23,42,0.08)] transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:shadow-[0_40px_80px_rgba(88,28,135,0.15)] {{ $aiCard }} flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold uppercase tracking-[0.15em] {{ $accent }}">{{ $ai['name'] }}</p>
                            @if($ai['badge'])
                                @if($ai['coming_soon'])
                                    <span class="rounded-full bg-amber-500 px-2.5 py-1 text-[9px] font-extrabold uppercase tracking-wider text-white">{{ $ai['badge'] }}</span>
                                @else
                                    <span class="rounded-full bg-purple-600 px-2.5 py-1 text-[9px] font-extrabold uppercase tracking-wider text-white">{{ $ai['badge'] }}</span>
                                @endif
                            @endif
                        </div>

                        <p class="mt-1 text-[11px] {{ $isDark ? 'text-slate-400' : 'text-slate-400' }}">{{ $ai['tagline'] }}</p>

                        <div class="mt-3 flex flex-col">
                            @if(!empty($ai['original']))
                                <span class="text-[11px] line-through {{ $isDark ? 'text-slate-500' : 'text-slate-400' }}">{{ $ai['original'] }}</span>
                            @endif
                            @if($ai['coming_soon'])
                                <p class="text-xl font-bold tracking-tight text-amber-600">Segera Hadir</p>
                            @elseif($ai['price'])
                                <p class="text-2xl font-bold tracking-tight {{ $isDark ? 'text-white' : 'text-[#0f172a]' }}">
                                    {{ $ai['price'] }}<span class="text-sm font-medium {{ $isDark ? 'text-slate-400' : 'text-slate-400' }}">{{ $ai['period'] }}</span>
                                </p>
                            @endif
                        </div>

                        <ul class="mt-5 space-y-2 text-xs {{ $isDark ? 'text-slate-300' : 'text-slate-600' }}">
                            @foreach($ai['features'] as $feat)
                                <li class="flex items-start gap-2">
                                    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-xl {{ $checkBg }} text-[10px] font-bold">✓</span>
                                    {{ $feat }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="mt-6">
                        @if($ai['coming_soon'])
                            <button disabled class="inline-flex w-full items-center justify-center rounded-full bg-amber-100 border border-amber-200 px-5 py-3 text-xs font-bold uppercase tracking-wider text-amber-600 cursor-not-allowed select-none">
                                🚀 Coming Soon
                            </button>
                        @elseif($ai['enterprise'])
                            <a href="https://wa.me/628123456789?text=Halo%20NexaBot%20saya%20tertarik%20AI%20Enterprise" target="_blank"
                                class="inline-flex w-full items-center justify-center rounded-full bg-white hover:bg-slate-100 px-5 py-3 text-xs font-bold uppercase tracking-wider text-slate-900 transition">
                                Hubungi Sales
                            </a>
                        @else
                            <a href="{{ route('checkout', ['package' => $ai['url']]) }}"
                                class="inline-flex w-full items-center justify-center rounded-full {{ $ai['highlight'] ? 'bg-purple-600 hover:bg-purple-700 shadow-lg shadow-purple-500/25' : 'bg-purple-500 hover:bg-purple-600' }} px-5 py-3 text-xs font-bold uppercase tracking-wider text-white transition">
                                Aktifkan AI
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Kombinasi note --}}
        <div class="mt-4 rounded-2xl border border-purple-100 bg-purple-50/40 px-6 py-4 flex flex-col sm:flex-row items-start sm:items-center gap-3">
            <svg class="w-5 h-5 text-purple-500 shrink-0 mt-0.5 sm:mt-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-xs text-purple-700 leading-relaxed">
                <strong>Cara kerja:</strong> Pilih paket Platform (Starter/Professional/Business), lalu tambahkan AI Subscription kapan saja secara terpisah. Keduanya berjalan bersamaan. Contoh: <span class="font-semibold">Business + AI Standard</span> atau <span class="font-semibold">Starter + AI Vision</span>.
            </p>
        </div>
    </div>
</section>
