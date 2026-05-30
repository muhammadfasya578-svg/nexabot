<section class="mt-24 reveal-on-scroll" id="why">
    <div class="max-w-3xl">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Why choose us</p>
        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">
            Mengapa Memilih NexaBot AI untuk WhatsApp Automation?
        </h2>

        <p class="mt-4 text-sm leading-7 text-slate-600">
            NexaBot AI membantu bisnis mengotomatisasi customer service,
            follow up pelanggan, WhatsApp broadcast, lead management,
            dan integrasi Google Sheets dalam satu platform yang mudah digunakan.
        </p>
    </div>
    <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @php
            $reasons = [
                [
                    'title' => 'WhatsApp Chatbot AI',
                    'desc' => 'Balas chat pelanggan otomatis 24 jam dengan respon cepat dan natural menggunakan AI.'
                ],
                [
                    'title' => 'Follow Up Otomatis',
                    'desc' => 'Kirim follow up WhatsApp otomatis untuk meningkatkan peluang closing tanpa pekerjaan manual.'
                ],
                [
                    'title' => 'WhatsApp Broadcast',
                    'desc' => 'Kirim promosi, informasi, dan penawaran ke banyak pelanggan dalam satu klik.'
                ],
                [
                    'title' => 'Lead Management',
                    'desc' => 'Kelola data prospek dan pelanggan dengan lebih rapi dalam satu dashboard terintegrasi.'
                ],
                [
                    'title' => 'Google Sheets Integration',
                    'desc' => 'Simpan data customer, order, dan aktivitas chatbot otomatis ke Google Sheets.'
                ],
                [
                    'title' => 'Custom Business Automation',
                    'desc' => 'Workflow dapat disesuaikan dengan kebutuhan bisnis, sekolah, klinik, dan toko online.'
                ],
            ];
        @endphp
        @foreach ($reasons as $reason)
            <div
                class="rounded-[2rem] bg-white p-6 shadow-[0_22px_60px_rgba(15,23,42,0.08)] ring-1 ring-slate-200/70 transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:shadow-[0_32px_70px_rgba(15,23,42,0.12)]">
                <div
                    class="inline-flex h-12 w-12 items-center justify-center rounded-3xl bg-[#effaf5] text-[#16a34a] text-xl">
                    ★</div>
                <h3 class="mt-5 text-lg font-semibold text-[#0f172a]">{{ $reason['title'] }}</h3>
                <p class="mt-3 text-sm leading-7 text-slate-600">{{ $reason['desc'] }}</p>
            </div>
        @endforeach
    </div>
</section>