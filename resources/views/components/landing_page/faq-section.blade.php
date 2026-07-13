<section class="mt-24 space-y-8 reveal-on-scroll" id="pricing">
    <div class="max-w-4xl">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">
            Pricing
        </p>

        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">
            Harga WhatsApp Chatbot AI & Automation untuk Bisnis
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
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3 justify-center">
        @php
            $plans = [
                ['slug' => 'Basic Chatbot', 'name' => 'Free', 'price' => 'Gratis/bulan', 'original_price' => null, 'features' => ['Auto reply', 'Keyword response', 'Template chat', '1 nomor WhatsApp'], 'highlight' => false , 'url' => 'basic', 'coming_soon' => false],
                ['slug' => 'Pro Automation', 'name' => 'Pro', 'price' => 'Rp149.000/bulan', 'original_price' => 'Rp299.000/bulan', 'features' => ['Semua fitur Free', '2 nomor WhatsApp', 'Follow up otomatis', 'AI keyword', 'Custom flow', 'Manajemen Tim (2 Anggota)'], 'highlight' => false, 'url' => 'pro', 'coming_soon' => false],
                ['slug' => 'Pro + AI', 'name' => 'Pro + AI', 'price' => 'Rp249.000/bulan', 'original_price' => 'Rp499.000/bulan', 'features' => ['Semua fitur Pro', '2 nomor WhatsApp', 'AI Included (10M Token)', 'Tidak perlu setup API AI sendiri'], 'highlight' => true, 'url' => 'pro-ai', 'coming_soon' => false],
                ['slug' => 'Business AI Suite', 'name' => 'Business', 'price' => 'Rp349.000/bulan', 'original_price' => 'Rp699.000/bulan', 'features' => ['Semua fitur Pro', '5 nomor WhatsApp', 'Analytics & Live Monitor', 'Broadcast WhatsApp', 'Akses Tim Granular (10 Anggota)', 'Audit Logs'], 'highlight' => false, 'url' => 'business', 'coming_soon' => false],
                ['slug' => 'Business + AI', 'name' => 'Business + AI', 'price' => 'Rp499.000/bulan', 'original_price' => 'Rp999.000/bulan', 'features' => ['Semua fitur Business', '5 nomor WhatsApp', 'AI Included (33.3M Token)', 'Tidak perlu setup API AI sendiri'], 'highlight' => false, 'url' => 'business-ai', 'coming_soon' => false],
            ];
        @endphp
        @foreach ($plans as $plan)
            @php
                $cardClass = $plan['highlight']
                    ? 'border border-[#16a34a]/20 bg-[#f0fdf4]'
                    : ($plan['coming_soon'] ? 'border border-amber-200 bg-amber-50/40' : 'bg-white');
            @endphp
            <div
                class="w-full max-w-md mx-auto rounded-[2rem] p-8 shadow-[0_30px_100px_rgba(15,23,42,0.1)] transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:shadow-[0_40px_80px_rgba(15,23,42,0.15)] {{ $cardClass }} flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.18em] {{ $plan['coming_soon'] ? 'text-amber-600' : 'text-[#16a34a]' }} flex items-center gap-2">
                                {{ $plan['name'] }}
                                @if ($plan['coming_soon'])
                                    <span class="bg-amber-500 text-white text-[9px] font-extrabold px-2 py-0.5 rounded-full uppercase tracking-wider">Soon</span>
                                @endif
                            </p>
                            <div class="mt-4 flex flex-col justify-start">
                                @if(!empty($plan['original_price']))
                                    <span class="text-xs line-through text-slate-400 font-medium mb-0.5">{{ $plan['original_price'] }}</span>
                                @endif
                                <p class="text-2xl font-bold tracking-tight text-[#0f172a]">
                                    @if(!empty($plan['price'])) {{ $plan['price'] }} @endif
                                </p>
                            </div>
                        </div>
                        @if ($plan['highlight'])
                            <span
                                class="rounded-full bg-[#16a34a] px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-white">Popular</span>
                        @endif
                    </div>
                    <ul class="mt-6 space-y-3 text-sm text-slate-600">
                        @foreach ($plan['features'] as $feature)
                            <li class="flex items-start gap-3">
                                <span
                                    class="mt-1 inline-flex h-6 w-6 items-center justify-center rounded-2xl {{ $plan['coming_soon'] ? 'bg-amber-100 text-amber-600' : 'bg-[#effaf5] text-[#16a34a]' }}">✓</span>
                                <span>{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    @if ($plan['coming_soon'])
                        <button disabled
                            class="mt-8 inline-flex w-full items-center justify-center rounded-full bg-amber-100 border border-amber-200 px-5 py-3 text-sm font-semibold uppercase tracking-[0.18em] text-amber-600 cursor-not-allowed select-none">
                            🚀 Coming Soon
                        </button>
                        <div class="mt-4 text-center">
                            <span class="text-sm font-medium text-slate-400 italic">
                                Segera tersedia — nantikan peluncurannya
                            </span>
                        </div>
                    @else
                        <a href="{{ route('checkout', ['package' => $plan['url']]) }}"
                            class="mt-8 inline-flex w-full items-center justify-center rounded-full bg-[#16a34a] px-5 py-3 text-sm font-semibold uppercase tracking-[0.18em] text-white transition hover:bg-[#22c55e]">Pilih
                            Paket</a>
                        <div class="mt-4 text-center">
                            <a href="/pricing/{{ $plan['url'] }}"
                                class="text-sm font-medium inline-flex items-center gap-1.5 text-green-600 hover:text-green-700 transition-all duration-300 hover:translate-x-1 group">
                                Lihat Detail Paket
                                <svg class="h-4 w-4 shrink-0 transition-transform duration-300 group-hover:translate-x-1"
                                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</section>
