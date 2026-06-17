<section class="mt-24 grid gap-10 lg:grid-cols-[1fr_1.4fr] lg:gap-12 lg:items-start reveal-on-scroll" id="faq">
    <div class="space-y-6">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">FAQ</p>
            <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">
                FAQ WhatsApp Chatbot AI & WhatsApp Automation
            </h2>

            <p class="mt-4 text-sm leading-7 text-slate-600">
                Temukan jawaban seputar WhatsApp Chatbot AI, WhatsApp Automation,
                AI Follow Up, WhatsApp Broadcast, Lead Management,
                Centralized Data Management, Analytics, Live Monitoring, dan fitur NexaBot AI lainnya.
            </p>
        </div>
        <div class="rounded-3xl bg-[#f0fdf4] p-8 border border-[#16a34a]/10 shadow-[0_22px_60px_rgba(22,163,74,0.05)]">
            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Keunikan NexaBot</p>
            <h3 class="mt-2 font-semibold text-[#0f172a] text-xl">5 Keunggulan NexaBot AI</h3>
            <ul class="mt-6 space-y-4 text-sm text-slate-600">
                <li class="flex items-center gap-3">
                    <span
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#16a34a] text-white text-xs font-semibold">1</span>
                    <span>Respon otomatis cerdas 24/7 tanpa delay</span>
                </li>
                <li class="flex items-center gap-3">
                    <span
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#16a34a] text-white text-xs font-semibold">2</span>
                    <span>Workflow kustomisasi alur chat yang fleksibel</span>
                </li>
                <li class="flex items-center gap-3">
                    <span
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#16a34a] text-white text-xs font-semibold">3</span>
                    <span>Database pelanggan, lead, dan aktivitas bisnis terpusat</span>
                </li>
                <li class="flex items-center gap-3">
                    <span
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#16a34a] text-white text-xs font-semibold">4</span>
                    <span>Dukungan setup & maintenance profesional</span>
                </li>
                <li class="flex items-center gap-3">
                    <span
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#16a34a] text-white text-xs font-semibold">5</span>
                    <span>Sangat cocok untuk scale up bisnis & UMKM</span>
                </li>
            </ul>
        </div>
    </div>

    <div
        class="border border-slate-200 bg-white rounded-[2rem] divide-y divide-slate-200 overflow-hidden shadow-[0_20px_50px_rgba(15,23,42,0.03)]">
        @php
            $faqs = [
                [
                    'question' => 'Apa itu WhatsApp Chatbot AI?',
                    'answer' => 'WhatsApp Chatbot AI adalah sistem otomatis yang mampu membalas chat pelanggan secara instan
                                menggunakan kecerdasan buatan. NexaBot AI membantu bisnis melayani customer 24 jam tanpa harus selalu dibalas
                                manual oleh admin.',
                ],

                [
                    'question' => 'Bagaimana cara kerja WhatsApp Automation?',
                    'answer' => 'WhatsApp Automation bekerja dengan membuat alur otomatis seperti auto reply, follow up pelanggan,
                                notifikasi order, broadcast WhatsApp, dan penyimpanan data customer sehingga proses bisnis menjadi lebih
                                efisien.',
                ],

                [
                    'question' => 'Apakah NexaBot AI mendukung auto reply WhatsApp?',
                    'answer' => 'Ya. NexaBot AI dapat membalas pesan WhatsApp secara otomatis berdasarkan keyword, kategori
                                pertanyaan, maupun AI yang memahami konteks percakapan pelanggan.',
                ],

                [
                    'question' => 'Apakah chatbot bisa melakukan follow up otomatis?',
                    'answer' => 'Bisa. NexaBot AI dapat mengirim follow up WhatsApp otomatis berdasarkan status lead, aktivitas
                                pelanggan, atau jadwal yang telah ditentukan.',
                ],

                [
                    'question' => 'Apakah NexaBot AI mendukung WhatsApp Broadcast?',
                    'answer' => 'Ya. Anda dapat mengirim pesan promosi, informasi produk, pengumuman, dan kampanye marketing ke
                                banyak pelanggan sekaligus menggunakan fitur WhatsApp Broadcast.',
                ],

                [
                    'question' => 'Apakah tersedia fitur Lead Management?',
                    'answer' => 'Ya. NexaBot AI membantu mengelola data lead dan pelanggan agar lebih rapi sehingga memudahkan
                                proses monitoring dan meningkatkan peluang closing penjualan.',
                ],

                [
                    'question' => 'Apakah data pelanggan tersimpan langsung di NexaBot?',
                    'answer' => 'Ya. Seluruh data pelanggan, lead, riwayat percakapan, follow up, dan statistik bisnis
                                tersimpan langsung di dashboard NexaBot sehingga mudah dianalisis dan dipantau.',
                ],

                [
                    'question' => 'Apakah bisa membuat workflow automation custom?',
                    'answer' => 'Tentu. Workflow dapat dibuat langsung dari dashboard NexaBot untuk kebutuhan pendaftaran pelanggan, order
                                produk, follow up otomatis, customer support, hingga sistem PMB sekolah tanpa tool tambahan.',
                ],

                [
                    'question' => 'Apakah WhatsApp Chatbot AI cocok untuk UMKM?',
                    'answer' => 'Sangat cocok. NexaBot AI banyak digunakan oleh UMKM, toko online, klinik, sekolah, travel, agency,
                                dan berbagai jenis bisnis yang ingin meningkatkan efisiensi operasional.',
                ],

                [
                    'question' => 'Berapa biaya WhatsApp Chatbot AI NexaBot?',
                    'answer' => 'NexaBot AI menyediakan berbagai pilihan paket mulai dari paket Free hingga Business yang dapat
                                disesuaikan dengan kebutuhan dan skala bisnis Anda.',
                ],
            ];
        @endphp
        @foreach ($faqs as $faq)
            <details class="group transition-all duration-300">
                <summary
                    class="flex cursor-pointer items-center justify-between gap-4 p-6 text-base font-semibold text-[#0f172a] hover:bg-slate-50 transition-colors duration-200">
                    <span>{{ $faq['question'] }}</span>
                    <svg class="h-5 w-5 text-slate-400 transition-transform duration-200 group-open:rotate-180" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </summary>
                <div class="px-6 pb-6 pt-2 text-sm leading-7 text-slate-600 border-t border-slate-100 bg-slate-50/50">
                    {{ $faq['answer'] }}
                </div>
            </details>
        @endforeach
    </div>
</section>
