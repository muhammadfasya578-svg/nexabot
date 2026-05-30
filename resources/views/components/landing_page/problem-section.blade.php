<section class="mt-20 space-y-8 reveal-on-scroll" id="problem">
    <div class="max-w-4xl">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">
            Problem Bisnis
        </p>

        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">
            Masalah Customer Support WhatsApp dan Penjualan yang Sering Terjadi
        </h2>

        <p class="mt-4 text-sm leading-7 text-slate-600">
            Banyak bisnis kehilangan calon pelanggan karena respon yang lambat,
            chat yang terlewat, dan follow up yang tidak konsisten.
            NexaBot AI membantu mengotomatisasi WhatsApp agar setiap customer
            mendapatkan respon lebih cepat dan peluang closing meningkat.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @php
            $problems = [
                [
                    'title' => 'Customer Lama Dibalas',
                    'icon' => '/icon/timer.png',
                    'description' => 'Customer harus menunggu lama karena admin sedang sibuk atau tidak selalu online untuk membalas pesan.'
                ],
                [
                    'title' => 'Banyak Chat Terlewat',
                    'icon' => '/icon/chat.png',
                    'description' => 'Pesan masuk yang menumpuk membuat banyak calon pelanggan tidak mendapatkan respon tepat waktu.'
                ],
                [
                    'title' => 'Admin Kewalahan',
                    'icon' => '/icon/admin.png',
                    'description' => 'Volume chat yang tinggi membuat admin kesulitan melayani seluruh customer secara maksimal.'
                ],
                [
                    'title' => 'Closing Penjualan Rendah',
                    'icon' => '/icon/closing.png',
                    'description' => 'Lead yang sudah tertarik gagal menjadi pelanggan karena respon lambat dan proses follow up yang kurang optimal.'
                ],
                [
                    'title' => 'Follow Up Tidak Konsisten',
                    'icon' => '/icon/follow_up.png',
                    'description' => 'Banyak prospek potensial terlupakan karena tidak adanya sistem follow up otomatis yang berjalan secara teratur.'
                ],
                [
                    'title' => 'Operasional Tidak Efisien',
                    'icon' => '/icon/workflow.png',
                    'description' => 'Banyak pekerjaan dilakukan secara manual sehingga menghabiskan waktu dan mengurangi produktivitas tim.'
                ],
            ];
        @endphp

        @foreach ($problems as $problem)
            <div
                class="group rounded-3xl bg-white p-6 shadow-[0_18px_48px_rgba(15,23,42,0.08)] transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:shadow-[0_30px_70px_rgba(22,163,74,0.12)]">

                <div class="inline-flex h-12 w-12 items-center justify-center rounded-3xl bg-[#effaf5]">
                    <img src="{{ asset($problem['icon']) }}"
                         alt="{{ $problem['title'] }}"
                         class="h-8 w-8">
                </div>

                <h3 class="mt-5 text-lg font-semibold text-[#0f172a]">
                    {{ $problem['title'] }}
                </h3>

                <p class="mt-3 text-sm leading-7 text-slate-600">
                    {{ $problem['description'] }}
                </p>

            </div>
        @endforeach
    </div>
</section>