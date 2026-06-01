<!-- 
    CONTOH IMPLEMENTASI SOLUTIONS SECTION
    
    Tempat di Welcome Blade: Setelah section fitur utama, sebelum pricing section
    
    Opsi 1: Include Component (Rekomendasi)
    @include('components.solutions-section')
    
    Opsi 2: Embed langsung (Jika perlu customization)
    Copy seluruh kode dari solutions-section.blade.php
-->

<!-- ====================================
     SOLUTIONS SECTION - PRODUCTION READY
     ==================================== -->

@php
    $solutions = [
        [
            'icon' => 'bot',
            'title' => 'WhatsApp Chatbot AI',
            'description' => 'Balas chat pelanggan otomatis 24 jam, menjawab pertanyaan umum, memberikan informasi produk, dan meningkatkan pengalaman pelanggan secara instan.',
            'features' => ['Auto Reply', 'AI Response', 'Customer Support 24/7'],
            'url' => 'https://nexabot.click/whatsapp-chatbot',
            'delay' => 'delay-100'
        ],
        [
            'icon' => 'message-square-more',
            'title' => 'WhatsApp Automation',
            'description' => 'Otomatisasi proses bisnis melalui follow up, reminder, lead management, dan workflow WhatsApp yang berjalan tanpa campur tangan admin.',
            'features' => ['Follow Up Otomatis', 'Workflow Automation', 'Lead Management'],
            'url' => 'https://nexabot.click/whatsapp-automation',
            'delay' => 'delay-200'
        ],
        [
            'icon' => 'reply',
            'title' => 'Auto Reply WhatsApp',
            'description' => 'Sistem balasan otomatis yang membantu bisnis merespon pelanggan lebih cepat dan mengurangi kehilangan calon pembeli.',
            'features' => ['Keyword Response', 'Instant Reply', 'WhatsApp Business Support'],
            'url' => 'https://nexabot.click/auto-reply-whatsapp',
            'delay' => 'delay-300'
        ],
        [
            'icon' => 'graduation-cap',
            'title' => 'PPDB Online Otomatis',
            'description' => 'Sistem penerimaan siswa baru berbasis WhatsApp AI untuk sekolah dan kampus yang ingin mengelola pendaftaran secara otomatis dan profesional.',
            'features' => ['PPDB Online', 'Follow Up Pendaftar', 'Dashboard Monitoring'],
            'url' => 'https://nexabot.click/ppdb-online',
            'delay' => 'delay-400'
        ]
    ];
@endphp

<section id="solutions" class="py-16 md:py-20 lg:py-24 bg-white scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 md:px-6 lg:px-8">
        <!-- Header Section -->
        <header class="mb-12 md:mb-16 text-center">
            <h2 class="text-3xl md:text-4xl lg:text-5xl font-bold text-gray-900 mb-4 tracking-tight">
                Solusi WhatsApp Chatbot AI dan Automation untuk Bisnis
            </h2>
            <p class="text-base md:text-lg text-gray-600 max-w-3xl mx-auto leading-relaxed">
                Automasi WhatsApp berbasis AI untuk meningkatkan pelayanan pelanggan, mempercepat respon, meningkatkan closing penjualan, dan mengelola data secara otomatis
            </p>
        </header>

        <!-- Solutions Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 md:gap-8">
            @foreach($solutions as $index => $solution)
            <div class="solution-card group h-full fade-up-animation {{ $solution['delay'] }}"
                 data-solution="{{ strtolower(str_replace(' ', '-', $solution['title'])) }}"
                 aria-label="Solution: {{ $solution['title'] }}">
                
                <!-- Card Container -->
                <div class="h-full flex flex-col rounded-xl bg-white border border-gray-200 shadow-sm hover:shadow-lg hover:border-green-200 transition-all duration-300 ease-out overflow-hidden">
                    
                    <!-- Icon Container -->
                    <div class="p-6 bg-gradient-to-br from-green-50 to-white flex items-center justify-center min-h-32 group-hover:from-green-100 transition-colors duration-300">
                        @switch($solution['icon'])
                            @case('bot')
                                <svg class="w-16 h-16 text-green-600 group-hover:scale-110 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                @break
                            @case('message-square-more')
                                <svg class="w-16 h-16 text-green-600 group-hover:scale-110 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                                </svg>
                                @break
                            @case('reply')
                                <svg class="w-16 h-16 text-green-600 group-hover:scale-110 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h10a8 8 0 018 8v2M3 10l6-6m0 16l-6-6"/>
                                </svg>
                                @break
                            @case('graduation-cap')
                                <svg class="w-16 h-16 text-green-600 group-hover:scale-110 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 14l9-5-9-5-9 5m0 0l9 5m-9-5v10l9 5m0 0l9-5m-9 5v-10m0 0l-9-5m9 5l9-5"/>
                                </svg>
                                @break
                        @endswitch
                    </div>

                    <!-- Card Content -->
                    <div class="flex-1 flex flex-col p-6">
                        <!-- Title -->
                        <h3 class="text-xl font-bold text-gray-900 mb-3 leading-tight">
                            {{ $solution['title'] }}
                        </h3>

                        <!-- Description -->
                        <p class="text-gray-600 text-sm leading-relaxed mb-5">
                            {{ $solution['description'] }}
                        </p>

                        <!-- Features List -->
                        <div class="flex-1 mb-6">
                            <ul class="space-y-2">
                                @foreach($solution['features'] as $feature)
                                <li class="flex items-center text-sm text-gray-700">
                                    <span class="flex-shrink-0 w-1.5 h-1.5 rounded-full bg-green-500 mr-3"></span>
                                    {{ $feature }}
                                </li>
                                @endforeach
                            </ul>
                        </div>

                        <!-- CTA Button -->
                        <a href="{{ $solution['url'] }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="Pelajari Selengkapnya tentang {{ $solution['title'] }}"
                           class="inline-flex items-center justify-center w-full py-3 px-4 bg-green-600 hover:bg-green-700 text-white font-semibold text-sm rounded-lg transition-all duration-300 ease-out transform hover:scale-105 hover:shadow-md active:scale-95">
                            <span>Pelajari Selengkapnya</span>
                            <svg class="w-4 h-4 ml-2 group-hover:translate-x-1 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- SEO Schema Markup -->
        @push('scripts')
        <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "CollectionPage",
            "name": "Solusi NexaBot AI untuk Bisnis & Pendidikan",
            "description": "Automasi WhatsApp berbasis AI untuk meningkatkan pelayanan pelanggan, mempercepat respon, meningkatkan closing penjualan",
            "url": "{{ url('/') }}#solutions",
            "mainEntity": {
                "@type": "ItemList",
                "itemListElement": [
                    {
                        "@type": "ListItem",
                        "position": 1,
                        "item": {
                            "@type": "Product",
                            "name": "WhatsApp Chatbot AI",
                            "description": "Balas chat pelanggan otomatis 24 jam dengan AI",
                            "url": "https://nexabot.click/whatsapp-chatbot"
                        }
                    },
                    {
                        "@type": "ListItem",
                        "position": 2,
                        "item": {
                            "@type": "Product",
                            "name": "WhatsApp Automation",
                            "description": "Otomatisasi proses bisnis melalui WhatsApp",
                            "url": "https://nexabot.click/whatsapp-automation"
                        }
                    },
                    {
                        "@type": "ListItem",
                        "position": 3,
                        "item": {
                            "@type": "Product",
                            "name": "Auto Reply WhatsApp",
                            "description": "Sistem balasan otomatis yang cepat dan profesional",
                            "url": "https://nexabot.click/auto-reply-whatsapp"
                        }
                    },
                    {
                        "@type": "ListItem",
                        "position": 4,
                        "item": {
                            "@type": "Product",
                            "name": "PPDB Online Otomatis",
                            "description": "Sistem penerimaan siswa berbasis WhatsApp AI",
                            "url": "https://nexabot.click/ppdb-online"
                        }
                    }
                ]
            }
        }
        </script>
        @endpush
    </div>
</section>

<style>
    @media (prefers-reduced-motion: no-preference) {
        @keyframes fadeUpAnimation {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-up-animation {
            animation: fadeUpAnimation 0.6s ease-out forwards;
            opacity: 0;
        }

        .fade-up-animation.delay-100 {
            animation-delay: 0.1s;
        }

        .fade-up-animation.delay-200 {
            animation-delay: 0.2s;
        }

        .fade-up-animation.delay-300 {
            animation-delay: 0.3s;
        }

        .fade-up-animation.delay-400 {
            animation-delay: 0.4s;
        }

        /* Intersection Observer untuk trigger animasi saat scroll */
        .fade-up-animation.in-view {
            animation: fadeUpAnimation 0.6s ease-out forwards;
        }
    }

    /* Smooth scroll behavior */
    html {
        scroll-behavior: smooth;
    }

    /* Focus styles untuk accessibility */
    .solution-card:focus-within a {
        outline: 2px solid #16a34a;
        outline-offset: 2px;
    }
</style>

<script defer>
document.addEventListener('DOMContentLoaded', function() {
    // Intersection Observer untuk animasi fade-up saat scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('in-view');
            }
        });
    }, observerOptions);

    // Observe semua solution cards
    document.querySelectorAll('.solution-card').forEach(card => {
        observer.observe(card);
    });

    // Smooth scroll to solutions
    const solutionsLink = document.querySelector('a[href="#solutions"]');
    if (solutionsLink) {
        solutionsLink.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector('#solutions');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    }
});
</script>

<!-- ====================================
     END OF SOLUTIONS SECTION EXAMPLE
     ==================================== -->
