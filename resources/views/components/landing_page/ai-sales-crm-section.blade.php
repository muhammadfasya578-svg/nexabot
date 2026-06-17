<section class="mt-24 reveal-on-scroll" id="ai-sales-crm">
    <div
        class="overflow-hidden rounded-[2rem] bg-[#0b1b18] p-6 text-white shadow-[0_30px_100px_rgba(15,23,42,0.2)] ring-1 ring-[#16a34a]/20 lg:p-10">
        <div class="grid gap-10 lg:grid-cols-[0.95fr_1.05fr] lg:items-center">
            <div class="space-y-5">
                <span
                    class="inline-flex rounded-full bg-[#16a34a]/15 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.18em] text-[#a8f7b2]">AI
                    Sales & CRM Automation</span>
                <h2 class="text-3xl font-semibold tracking-tight text-white sm:text-4xl">
                    Ubah WhatsApp menjadi mesin penjualan otomatis yang bekerja 24 jam.
                </h2>
                <p class="max-w-xl text-sm leading-7 text-slate-300">
                    NexaBot tidak hanya membalas pesan pelanggan, tetapi juga membantu mengelola prospek dan
                    menganalisis peluang penjualan menggunakan Artificial Intelligence.
                </p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-3xl border border-white/10 bg-white/[0.04] p-4">
                        <p class="text-xs uppercase tracking-[0.18em] text-[#8ee4b2]">CRM Signal</p>
                        <p class="mt-2 text-sm font-semibold text-white">Prospek, Negosiasi, Closing, Tidak Jadi</p>
                    </div>
                    <div class="rounded-3xl border border-white/10 bg-white/[0.04] p-4">
                        <p class="text-xs uppercase tracking-[0.18em] text-[#8ee4b2]">AI Insight</p>
                        <p class="mt-2 text-sm font-semibold text-white">Rekomendasi tindakan berbasis isi chat</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                @php
                    $salesCards = [
                        [
                            'icon' => 'users',
                            'title' => 'Smart Lead Tracking',
                            'desc' => 'AI membantu mengelompokkan pelanggan berdasarkan tingkat minat dan kesiapan membeli.'
                        ],
                        [
                            'icon' => 'badge-percent',
                            'title' => 'Automatic Lead Scoring',
                            'desc' => 'Sistem menganalisis percakapan dan memberikan tingkat potensi closing secara otomatis.'
                        ],
                        [
                            'icon' => 'kanban',
                            'title' => 'Sales Pipeline Management',
                            'desc' => 'Kelola perjalanan pelanggan dari awal masuk hingga closing dalam satu dashboard.'
                        ],
                        [
                            'icon' => 'sparkles',
                            'title' => 'Real-Time Recommendations',
                            'desc' => 'AI memberikan rekomendasi tindakan yang dapat meningkatkan peluang penjualan.'
                        ],
                    ];
                @endphp

                @foreach ($salesCards as $card)
                    <div
                        class="group rounded-[1.5rem] border border-white/10 bg-white/[0.06] p-5 shadow-[0_18px_50px_rgba(0,0,0,0.16)] transition-all duration-300 hover:-translate-y-1 hover:border-[#22c55e]/50 hover:bg-white/[0.09]">
                        <div
                            class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-[#16a34a]/15 text-[#a8f7b2] ring-1 ring-[#16a34a]/20 transition group-hover:bg-[#16a34a] group-hover:text-white">
                            <i data-lucide="{{ $card['icon'] }}" class="h-5 w-5"></i>
                        </div>
                        <h3 class="mt-4 text-base font-semibold text-white">{{ $card['title'] }}</h3>
                        <p class="mt-3 text-sm leading-7 text-slate-300">{{ $card['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="mt-8 rounded-[1.5rem] border border-white/10 bg-white/[0.05] p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-sm font-semibold text-white">Satu Dashboard untuk Seluruh Operasional</p>
                    <p class="mt-2 max-w-2xl text-sm leading-7 text-slate-300">
                        Kelola AI Chatbot, CRM, Leads Management, AI Lead Assistant, Analytics, Live Monitoring,
                        Follow Up, Broadcast, dan Automation dari satu dashboard terintegrasi.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs font-medium text-[#a8f7b2]">
                    <span class="rounded-full bg-[#16a34a]/15 px-3 py-1.5">AI Chatbot</span>
                    <span class="rounded-full bg-[#16a34a]/15 px-3 py-1.5">CRM</span>
                    <span class="rounded-full bg-[#16a34a]/15 px-3 py-1.5">Analytics</span>
                    <span class="rounded-full bg-[#16a34a]/15 px-3 py-1.5">Live Monitoring</span>
                    <span class="rounded-full bg-[#16a34a]/15 px-3 py-1.5">Automation</span>
                </div>
            </div>
        </div>
    </div>
</section>
