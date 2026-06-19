<section class="mt-20 reveal-on-scroll" id="features">
    <div class="max-w-3xl">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Fitur utama</p>
        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">Solusi lengkap untuk
            operasional chat WhatsApp dan automasi bisnis.</h2>
        <p class="mt-4 text-sm leading-7 text-slate-600">Dari auto reply, CRM, analytics, hingga live monitoring,
            NexaBot AI menempatkan bisnis Anda dalam kontrol penuh dari satu dashboard mandiri.</p>
    </div>
    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @php
            $features = [
                [
                    'icon' => 'message-circle',
                    'title' => 'Auto Reply WhatsApp',
                    'description' => 'Balas pesan WhatsApp customer secara otomatis selama 24 jam tanpa harus selalu online.'
                ],
                [
                    'icon' => 'bot',
                    'title' => 'AI Chatbot 24 Jam',
                    'description' => 'Chatbot AI mampu menjawab pertanyaan umum customer secara instan kapan saja dibutuhkan.'
                ],
                [
                    'icon' => 'workflow',
                    'title' => 'Smart Automation',
                    'description' => 'Buat alur otomatis langsung dari dashboard NexaBot: trigger otomatis, follow up otomatis, workflow otomatis, CRM automation, dan broadcast automation. Tanpa coding. Tanpa tool tambahan.'
                ],
                [
                    'icon' => 'megaphone',
                    'title' => 'Broadcast WhatsApp',
                    'description' => 'Kirim pesan promosi, informasi, dan follow up ke banyak kontak WhatsApp secara lebih efisien.'
                ],
                [
                    'icon' => 'bar-chart-3',
                    'title' => 'Analytics Dashboard',
                    'description' => 'Pantau performa bisnis Anda melalui dashboard analytics yang mudah dipahami. Lihat jumlah chat, aktivitas pelanggan, performa tim, dan perkembangan bisnis secara real-time.'
                ],
                [
                    'icon' => 'activity',
                    'title' => 'Live Monitoring',
                    'description' => 'Pantau seluruh aktivitas WhatsApp secara langsung. Lihat percakapan yang sedang berlangsung dan aktivitas sistem secara real-time tanpa harus membuka banyak perangkat.'
                ],
                [
                    'icon' => 'target',
                    'title' => 'Leads CRM',
                    'description' => 'Kelola seluruh prospek pelanggan dalam satu pipeline yang terstruktur. Atur status lead, pantau peluang penjualan, dan tingkatkan closing rate dengan lebih mudah.'
                ],
                [
                    'icon' => 'sparkles',
                    'title' => 'AI Lead Assistant',
                    'description' => 'AI akan menganalisis percakapan pelanggan secara otomatis dan memberikan rekomendasi status lead seperti Prospek, Negosiasi, Closing, atau Tidak Jadi berdasarkan isi chat.'
                ],
                [
                    'icon' => 'layout-dashboard',
                    'title' => 'Dashboard Monitoring',
                    'description' => 'Pantau performa chat, jumlah lead masuk, aktivitas chatbot, dan perkembangan bisnis dalam satu dashboard.'
                ],
                [
                    'icon' => 'database',
                    'title' => 'Centralized Data Management',
                    'description' => 'Seluruh data pelanggan, lead, percakapan, follow up, dan statistik bisnis tersimpan langsung di dashboard NexaBot. Semua dalam satu tempat.'
                ],
                [
                    'icon' => 'users',
                    'title' => 'Manajemen Tim & Hak Akses',
                    'description' => 'Undang anggota tim ke workspace Anda dengan kontrol hak akses (permission control) granular untuk masing-masing CS, admin, maupun manajer.'
                ],
                [
                    'icon' => 'refresh-cw',
                    'title' => 'AI Follow Up',
                    'description' => 'Follow up calon pelanggan secara otomatis berdasarkan status dan prioritas lead.'
                ],
            ];
        @endphp
        @foreach ($features as $feature)
            <div
                class="rounded-[2rem] bg-white p-6 shadow-[0_22px_50px_rgba(15,23,42,0.08)] ring-1 ring-slate-200/70 transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:ring-[#16a34a]/40 hover:shadow-[0_30px_70px_rgba(22,163,74,0.08)]">
                <div
                    class="inline-flex h-12 w-12 items-center justify-center rounded-3xl bg-[#f0fdf4] text-[#16a34a] text-xl shadow-sm">
                    <i data-lucide="{{ $feature['icon'] }}" class="h-5 w-5"></i></div>
                <h3 class="mt-5 text-lg font-semibold text-[#0f172a]">{{ $feature['title'] }}</h3>
                <p class="mt-3 text-sm leading-7 text-slate-600">{{ $feature['description'] }}</p>
            </div>
        @endforeach
    </div>
</section>
