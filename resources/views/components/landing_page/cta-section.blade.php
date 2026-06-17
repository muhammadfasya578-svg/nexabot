<section class="mt-24 reveal-on-scroll" id="why">
    <div class="max-w-3xl">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Why NexaBot</p>
        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">
            Mengapa Memilih NexaBot?
        </h2>

        <p class="mt-4 text-sm leading-7 text-slate-600">
            Satu platform untuk otomatisasi WhatsApp, AI chatbot, CRM, analytics,
            dan monitoring real-time agar tim sales bergerak lebih cepat.
        </p>
    </div>
    <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @php
            $reasons = [
                [
                    'icon' => 'message-square',
                    'title' => 'WhatsApp Automation',
                    'desc' => 'Balas chat otomatis 24 jam.'
                ],
                [
                    'icon' => 'bot',
                    'title' => 'AI Chatbot',
                    'desc' => 'Respon cerdas menggunakan AI.'
                ],
                [
                    'icon' => 'kanban',
                    'title' => 'CRM Terintegrasi',
                    'desc' => 'Kelola prospek pelanggan lebih mudah.'
                ],
                [
                    'icon' => 'sparkles',
                    'title' => 'AI Lead Assistant',
                    'desc' => 'Deteksi peluang closing otomatis.'
                ],
                [
                    'icon' => 'bar-chart-3',
                    'title' => 'Analytics Dashboard',
                    'desc' => 'Pantau performa bisnis secara real-time.'
                ],
                [
                    'icon' => 'activity',
                    'title' => 'Live Monitoring',
                    'desc' => 'Awasi aktivitas WhatsApp secara langsung.'
                ],
            ];
        @endphp
        @foreach ($reasons as $reason)
            <div
                class="rounded-[2rem] bg-white p-6 shadow-[0_22px_60px_rgba(15,23,42,0.08)] ring-1 ring-slate-200/70 transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:shadow-[0_32px_70px_rgba(15,23,42,0.12)]">
                <div
                    class="inline-flex h-12 w-12 items-center justify-center rounded-3xl bg-[#effaf5] text-[#16a34a] text-xl">
                    <i data-lucide="{{ $reason['icon'] }}" class="h-5 w-5"></i></div>
                <h3 class="mt-5 text-lg font-semibold text-[#0f172a]">{{ $reason['title'] }}</h3>
                <p class="mt-3 text-sm leading-7 text-slate-600">{{ $reason['desc'] }}</p>
            </div>
        @endforeach
    </div>
</section>
