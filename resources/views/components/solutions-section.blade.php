@php
$solutions = [
    [
        'icon' => 'terminal',
        'title' => 'WhatsApp Chatbot AI',
        'description' => 'Balas chat pelanggan otomatis 24 jam, menjawab pertanyaan umum, memberikan informasi produk, dan meningkatkan pengalaman pelanggan secara instan.',
        'features' => ['Auto Reply', 'AI Response', 'Customer Support 24/7'],
        'url' => '/whatsapp-chatbot',
        'delay' => 'delay-100',
        'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>'
    ],
    [
        'icon' => 'message',
        'title' => 'WhatsApp Automation',
        'description' => 'Otomatisasi proses bisnis melalui follow up, reminder, lead management, dan workflow WhatsApp yang berjalan tanpa campur tangan admin.',
        'features' => ['Follow Up Otomatis', 'Workflow Automation', 'Lead Management'],
        'url' => '/whatsapp-automation',
        'delay' => 'delay-200',
        'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>'
    ],
    [
        'icon' => 'reply',
        'title' => 'Auto Reply WhatsApp',
        'description' => 'Sistem balasan otomatis yang membantu bisnis merespon pelanggan lebih cepat dan mengurangi kehilangan calon pembeli.',
        'features' => ['Keyword Response', 'Instant Reply', 'WhatsApp Business Support'],
        'url' => '/auto-reply-whatsapp',
        'delay' => 'delay-300',
        'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h10a8 8 0 018 8v2M3 10l6-6m0 16l-6-6"/>'
    ],
    [
        'icon' => 'graduation',
        'title' => 'PPDB Online Otomatis',
        'description' => 'Sistem penerimaan siswa baru berbasis WhatsApp AI untuk sekolah dan kampus yang ingin mengelola pendaftaran secara otomatis dan profesional.',
        'features' => ['PPDB Online', 'Follow Up Pendaftar', 'Dashboard Monitoring'],
        'url' => '/ppdb-online',
        'delay' => 'delay-400',
        'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 14l9-5-9-5-9 5m0 0l9 5m-9-5v10l9 5m0 0l9-5m-9 5v-10m0 0l-9-5m9 5l9-5"/>'
    ]
];
@endphp

<section id="solutions" class="py-16 md:py-20 lg:py-24 bg-transparent scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 md:px-6 lg:px-8">
        <header class="mb-12 md:mb-16 text-center">
            <h2 class="text-3xl md:text-4xl lg:text-5xl font-bold text-gray-900 mb-4 tracking-tight">
                Solusi WhatsApp Chatbot AI dan Automation untuk Bisnis
            </h2>
            <p class="text-base md:text-lg text-gray-600 max-w-3xl mx-auto leading-relaxed">
                Automasi WhatsApp berbasis AI untuk meningkatkan pelayanan pelanggan, mempercepat respon, meningkatkan closing penjualan, dan mengelola data secara otomatis
            </p>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 md:gap-8">
            @foreach($solutions as $solution)
            <div class="solution-card group h-full fade-up-animation {{ $solution['delay'] }}">
                <div class="h-full flex flex-col rounded-[2rem] bg-white border border-slate-200/80 p-8 shadow-[0_15px_40px_-15px_rgba(15,23,42,0.05)] hover:border-green-200 hover:bg-green-50/30 hover:shadow-[0_20px_50px_-12px_rgba(22,163,74,0.12)] hover:-translate-y-1.5 transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)]">
                    
                    {{-- Icon Container --}}
                    <div class="w-14 h-14 rounded-2xl border border-slate-200 flex items-center justify-center text-green-600 bg-white mx-auto mb-6 group-hover:scale-110 group-hover:border-green-200 transition-all duration-300">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            {!! $solution['svg'] !!}
                        </svg>
                    </div>

                    {{-- Content --}}
                    <div class="flex-1 flex flex-col text-center">
                        <h3 class="text-lg font-bold text-slate-800 mb-3 tracking-tight">
                            {{ $solution['title'] }}
                        </h3>
                        <p class="text-slate-500 text-sm leading-relaxed mb-6">
                            {{ $solution['description'] }}
                        </p>
                        
                        {{-- Features Bullet Points --}}
                        <div class="mb-8 flex justify-center">
                            <ul class="space-y-2.5 inline-block text-left">
                                @foreach($solution['features'] as $feature)
                                <li class="flex items-center text-xs font-semibold text-slate-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500 mr-2.5 shrink-0"></span>
                                    {{ $feature }}
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        
                        {{-- Button --}}
                        <a href="{{ $solution['url'] }}"
                           class="mt-auto inline-flex items-center justify-center gap-3 w-full py-2.5 px-6 bg-[#16a34a] hover:bg-green-700 text-white rounded-full transition-all duration-300 shadow-md shadow-green-600/10 hover:shadow-lg hover:shadow-green-600/20 active:scale-[0.98]">
                            <div class="flex flex-col items-center text-center">
                                <span class="text-[8px] uppercase tracking-[0.22em] font-medium text-green-150 mb-0.5 leading-none">Pelajari</span>
                                <span class="text-[11px] uppercase tracking-[0.12em] font-extrabold text-white leading-none">Selengkapnya</span>
                            </div>
                            <svg class="w-3 h-3 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<style>
@verbatim
    @media (prefers-reduced-motion: no-preference) {
        @keyframes fadeUpAnimation {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .fade-up-animation { animation: fadeUpAnimation 0.6s ease-out forwards; opacity: 0; }
        .fade-up-animation.delay-100 { animation-delay: 0.1s; }
        .fade-up-animation.delay-200 { animation-delay: 0.2s; }
        .fade-up-animation.delay-300 { animation-delay: 0.3s; }
        .fade-up-animation.delay-400 { animation-delay: 0.4s; }
    }
@endverbatim
</style>
