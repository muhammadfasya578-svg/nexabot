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
            <strong>Google Sheets Integration</strong>
            untuk membantu bisnis membalas pelanggan otomatis, mengelola prospek,
            meningkatkan closing penjualan, dan menghemat waktu operasional.
        </p>

        <p class="mt-4 text-sm leading-7 text-slate-600">
            Pilih paket WhatsApp Chatbot sesuai kebutuhan bisnis Anda. Cocok untuk
            UMKM, toko online, klinik, sekolah, agen properti, travel, hingga
            perusahaan yang membutuhkan sistem customer service otomatis 24 jam.
        </p>
    </div>
    <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
        @php
            $plans = [
                ['slug' => 'Basic Chatbot', 'name' => 'Basic', 'price' => 'Rp49.000/bulan', 'features' => ['Auto reply', 'Keyword response', 'Template chat', '1 nomor WhatsApp'], 'highlight' => false , 'url' => 'basic'],
                ['slug' => 'Pro Automation', 'name' => 'Pro', 'price' => 'Rp149.000/bulan', 'features' => ['Semua fitur Basic', 'Follow up otomatis', 'AI keyword', 'Order notification', 'Custom flow'], 'highlight' => true, 'url' => 'pro'],
                ['slug' => 'Business AI Suite', 'name' => 'Business', 'price' => 'Rp399.000/bulan', 'features' => ['Semua fitur Pro', 'Dashboard monitoring', 'Multi admin', 'Database customer', 'Broadcast WhatsApp', 'Google Sheet integration'], 'highlight' => false, 'url' => 'business'],
                ['slug' => 'smart-admission', 'name' => 'Smart Admission System', 'price' => 'Setup Rp500.000+', 'features' => ['Sistem PMB otomatis', 'Dashboard monitoring', 'Landing page pendaftaran', 'Follow up calon siswa', 'Broadcast informasi'], 'highlight' => false, 'url' => 'smart-admission'],
            ];
        @endphp
        @foreach ($plans as $plan)
            @php
                $cardClass = $plan['highlight'] ? 'border border-[#16a34a]/20 bg-[#f0fdf4]' : 'bg-white';
            @endphp
            <div
                class="rounded-[2rem] p-8 shadow-[0_30px_100px_rgba(15,23,42,0.1)] transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:shadow-[0_40px_80px_rgba(15,23,42,0.15)] {{ $cardClass }} flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">
                                {{ $plan['name'] }}
                            </p>
                            <p class="mt-4 text-2xl font-semibold tracking-tight text-[#0f172a]">
                                {{ $plan['price'] }}
                            </p>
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
                                    class="mt-1 inline-flex h-6 w-6 items-center justify-center rounded-2xl bg-[#effaf5] text-[#16a34a]">✓</span>
                                <span>{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <a href="https://wa.me/6289605309300?text=Saya%20ingin%20paket%20{{ urlencode($plan['name']) }}%20NexaBot%20AI"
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
                </div>
            </div>
        @endforeach
    </div>
</section>