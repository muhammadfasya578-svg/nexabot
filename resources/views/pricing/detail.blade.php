@php
    $packageData = [
        'starter' => [
            'title' => 'WhatsApp Chatbot AI Starter - NexaBot AI',
            'name' => 'Starter',
            'badge' => 'Starter Package',
            'price' => 'Rp99.000',
            'original_price' => 'Rp199.000',
            'period' => '/bulan',
            'description' => 'Paket Starter sangat cocok untuk personal brand, bisnis kecil, atau UMKM pemula yang ingin mengotomatisasi percakapan WhatsApp dasar dengan 1 device.',
            'features' => [
                'Auto Reply WhatsApp 24/7 otomatis',
                'Response berdasarkan Keyword',
                'Template chat default & personalisasi nama',
                'Koneksi 1 nomor WhatsApp aktif',
                'Penyimpanan database kontak (hingga 100 Lead)',
                'Response instan tanpa delay',
                'Anti-blocking delay management standar'
            ],
            'benefits' => [
                'Menghemat waktu admin hingga 3+ jam setiap hari.',
                'Customer langsung dilayani seketika tanpa perlu antre.',
                'Menghindari resiko kehilangan prospek potensial di luar jam kerja.'
            ],
            'workflow' => [
                'trigger' => 'Pesan Masuk WhatsApp',
                'trigger_desc' => 'Customer bertanya "Halo, jam buka toko?"',
                'action' => 'Response Instan Otomatis',
                'action_desc' => 'Sistem mendeteksi kata kunci "jam buka" dan membalas secara instan: "Halo Kak! Toko kami buka setiap hari jam 08.00 - 21.00 WIB. Silakan berkunjung!"'
            ],
            'faqs' => [
                ['q' => 'Berapa banyak nomor WhatsApp yang bisa dihubungkan?', 'a' => 'Untuk paket Starter, Anda bisa menghubungkan 1 nomor WhatsApp aktif.'],
                ['q' => 'Apakah ada batasan jumlah admin/tim?', 'a' => 'Paket Starter dibatasi untuk 1 anggota tim (owner sendiri).'],
                ['q' => 'Apakah paket ini mendukung fitur AI?', 'a' => 'Tidak, paket Starter adalah paket dasar non-AI. Untuk mengaktifkan fitur AI, Anda dapat membeli AI Add-on secara terpisah.']
            ],
            'cta_url' => 'https://wa.me/628132024295?text=Halo%20NexaBot%20AI%2C%20saya%20tertarik%20dengan%20paket%20Starter'
        ],
        'professional' => [
            'title' => 'WhatsApp Chatbot AI Professional - NexaBot AI',
            'name' => 'Professional',
            'badge' => 'Professional Package',
            'price' => 'Rp299.000',
            'original_price' => 'Rp499.000',
            'period' => '/bulan',
            'description' => 'Paket Professional didesain untuk bisnis yang berkembang pesat yang membutuhkan kolaborasi tim kecil dan multi-device WhatsApp.',
            'features' => [
                'Semua Fitur Paket Starter',
                'Koneksi 2 nomor WhatsApp aktif',
                'Kolaborasi Tim (Maksimal 3 Anggota)',
                'Custom Variables & Advanced Prompting',
                'Custom Response Style & Length',
                'Penyimpanan database kontak (hingga 1000 Lead)',
                'Prioritas prioritas Customer Support'
            ],
            'benefits' => [
                'Kolaborasi tim CS kecil menjadi lebih mudah dan terorganisir.',
                'Menggunakan dua nomor WhatsApp secara bersamaan untuk pembagian tugas.',
                'Kustomisasi gaya respon chat agar sesuai dengan tone of voice brand Anda.'
            ],
            'workflow' => [
                'trigger' => 'Pesan Masuk Multi-Device',
                'trigger_desc' => 'Customer mengirimkan chat ke salah satu nomor WhatsApp terhubung.',
                'action' => 'Response & CS Routing',
                'action_desc' => 'Pesan dibalas otomatis sesuai custom rules, dan dapat dipantau langsung oleh 3 anggota tim dari dashboard.'
            ],
            'faqs' => [
                ['q' => 'Berapa banyak nomor WhatsApp yang bisa dihubungkan?', 'a' => 'Untuk paket Professional, Anda bisa menghubungkan hingga 2 nomor WhatsApp aktif.'],
                ['q' => 'Berapa jumlah anggota tim yang didukung?', 'a' => 'Paket Professional mendukung hingga 3 anggota tim.'],
                ['q' => 'Bagaimana cara menambahkan AI ke paket ini?', 'a' => 'Anda bisa mengaktifkan AI Add-on seharga Rp149.000/bulan untuk mendapatkan akses ke semua fitur kecerdasan buatan.']
            ],
            'cta_url' => 'https://wa.me/628132024295?text=Halo%20NexaBot%20AI%2C%20saya%20tertarik%20dengan%20paket%20Professional'
        ],
        'business' => [
            'title' => 'WhatsApp Chatbot AI Business - NexaBot AI',
            'name' => 'Business',
            'badge' => 'Business Package',
            'price' => 'Rp699.000',
            'original_price' => 'Rp1.199.000',
            'period' => '/bulan',
            'description' => 'Solusi terlengkap untuk manajemen CS skala menengah, kampanye follow-up otomatis, analitik performa closing, dan broadcast massal.',
            'features' => [
                'Semua Fitur Paket Professional',
                'Koneksi 5 nomor WhatsApp aktif',
                'Kolaborasi Tim (Maksimal 10 Anggota)',
                'Campaign Follow Up Otomatis (Maks 5 Campaign, 5 Steps)',
                'WhatsApp Broadcast Massal Terjadwal',
                'Dashboard Analitik Performa Closing & Chat',
                'Akses Tim Granular & Audit Logs',
                'API Webhook Premium & Zapier integration'
            ],
            'benefits' => [
                'Meningkatkan persentase Closing Penjualan hingga 40% dengan follow-up otomatis.',
                'Mengirim pesan promosi massal (broadcast) dengan aman menggunakan algoritma anti-ban.',
                'Pantau kinerja seluruh staf CS Anda lewat dashboard analitik terpadu.'
            ],
            'workflow' => [
                'trigger' => 'Pesan Masuk & Delay Event',
                'trigger_desc' => 'Customer bertanya harga -> tidak membalas lagi selama 2 jam.',
                'action' => 'Smart Follow Up',
                'action_desc' => 'Sistem mengirimkan pesan otomatis: "Halo Kak! Keranjang belanjanya masih menanti nih. Ada yang bisa kami bantu untuk menyelesaikan orderan?"'
            ],
            'faqs' => [
                ['q' => 'Berapa banyak nomor WhatsApp yang bisa dihubungkan?', 'a' => 'Untuk paket Business, Anda bisa menghubungkan hingga 5 nomor WhatsApp aktif.'],
                ['q' => 'Berapa jumlah anggota tim yang didukung?', 'a' => 'Paket Business mendukung hingga 10 anggota tim.'],
                ['q' => 'Apakah follow-up otomatis sudah termasuk?', 'a' => 'Ya, paket Business menyertakan fitur Campaign Follow Up otomatis hingga 5 campaign aktif dengan masing-masing 5 langkah pesan.']
            ],
            'cta_url' => 'https://wa.me/628132024295?text=Halo%20NexaBot%20AI%2C%20saya%20tertarik%20dengan%20paket%20Business'
        ],
        'enterprise' => [
            'title' => 'WhatsApp Chatbot AI Enterprise - NexaBot AI',
            'name' => 'Enterprise',
            'badge' => 'Enterprise Package',
            'price' => 'Custom',
            'original_price' => null,
            'period' => '',
            'description' => 'Paket khusus untuk perusahaan besar, instansi, atau korporasi yang membutuhkan kapasitas tidak terbatas, integrasi khusus, dan dukungan SLA prioritas.',
            'features' => [
                'Semua Fitur Paket Business',
                'Koneksi Nomor WhatsApp Unlimited',
                'Anggota Tim/User Unlimited',
                'Campaign Follow Up Unlimited',
                'Advanced Analytics & Segmentation',
                'Multi-Agent & AI Routing',
                'SLA & Dedicated Account Manager',
                'Custom Integrasi Sistem Internal'
            ],
            'benefits' => [
                'Kapasitas tanpa batas untuk menangani volume pesan skala korporasi.',
                'Dukungan dedicated engineering team untuk kustomisasi dan integrasi API.',
                'Jaminan uptime tinggi dengan SLA resmi.'
            ],
            'workflow' => [
                'trigger' => 'Integrasi API internal / Custom Event',
                'trigger_desc' => 'Sistem ERP perusahaan memicu pengiriman notifikasi pengiriman barang.',
                'action' => 'Broadcast Custom Real-time',
                'action_desc' => 'NexaBot otomatis mengirim pesan notifikasi lengkap dengan resi dan link tracking secara aman ke pelanggan.'
            ],
            'faqs' => [
                ['q' => 'Bagaimana cara mendaftar paket Enterprise?', 'a' => 'Silakan klik tombol Konsultasi untuk berdiskusi dengan tim sales kami guna menyusun penawaran custom sesuai kebutuhan Anda.'],
                ['q' => 'Apakah bisa diintegrasikan dengan CRM/ERP kami?', 'a' => 'Sangat bisa. Kami menyediakan custom API integration khusus untuk pelanggan Enterprise.']
            ],
            'cta_url' => 'https://wa.me/628132024295?text=Halo%20NexaBot%20AI%2C%20saya%20tertarik%20dengan%20paket%20Enterprise'
        ],
        'ai-subscription' => [
            'title' => 'NexaBot AI Add-on - NexaBot AI',
            'name' => 'AI Add-on',
            'badge' => 'Decoupled AI Add-on',
            'price' => 'Rp149.000',
            'original_price' => 'Rp299.000',
            'period' => '/bulan',
            'description' => 'Aktifkan kecerdasan buatan super canggih untuk NexaBot Anda. AI Add-on ini dapat digabungkan dengan paket Starter, Professional, maupun Business secara independen.',
            'features' => [
                'Akses Penuh Fitur AI Center',
                'Smart AI Auto Reply & Contextual Responses',
                'RAG Knowledge Base Integration (Markdown & JSON)',
                'AI Follow Up Campaign generator',
                'AI Lead Assistant Gating',
                'AI Reply Suggestions di Inbox Agent',
                'Anti-Down Fallback AI system'
            ],
            'benefits' => [
                'Membantu membalas chat secara natural layaknya CS manusia profesional.',
                'Melatih bot menggunakan data produk Anda sendiri via Knowledge Base.',
                'Meningkatkan efisiensi agen CS dengan saran balasan cerdas.'
            ],
            'workflow' => [
                'trigger' => 'Pesan Masuk tentang Produk/Layanan',
                'trigger_desc' => 'Customer bertanya spesifikasi detail produk atau kebijakan retur.',
                'action' => 'AI RAG Response',
                'action_desc' => 'AI membaca dokumen di Knowledge Base Anda, mengekstrak informasi yang relevan, dan membalas secara akurat dan sopan dalam hitungan milidetik.'
            ],
            'faqs' => [
                ['q' => 'Apakah AI Add-on memerlukan paket dasar?', 'a' => 'Ya, AI Add-on bekerja berdampingan dengan paket dasar (Starter, Professional, atau Business) untuk mengaktifkan kecerdasan buatan.'],
                ['q' => 'Bagaimana jika masa aktif AI Add-on habis?', 'a' => 'Fitur-fitur AI akan terkunci sementara, namun fitur dasar paket utama Anda (seperti WhatsApp device & team member) tetap berjalan normal.'],
                ['q' => 'Apakah saya bisa menggunakan API Key sendiri?', 'a' => 'Ya, sistem mendukung Bring Your Own Key (BYOK) untuk fleksibilitas maksimal.']
            ],
            'cta_url' => 'https://wa.me/628132024295?text=Halo%20NexaBot%20AI%2C%20saya%20tertarik%20dengan%20paket%20AI%20Add-on'
        ]
    ];

    $packageKey = (isset($package) && is_string($package)) ? $package : 'starter';
    $data = $packageData[$packageKey] ?? $packageData['starter'];
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description"
        content="WhatsApp Chatbot AI untuk UMKM. Auto reply WhatsApp, respon otomatis pelanggan, dan automation bisnis 24 jam dengan NexaBot AI.">
    <meta name="google-site-verification" content="tC84irlrN-pP3Hc7be00RWq8VPBDGeWJwpobq6zTpfA" />
    <title>{{ $data['title'] }}</title>
    <meta name="description" content="{{ $data['description'] }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    @vite(['resources/css/app.css'])
    <style>
        :root {
            color-scheme: light;
        }

        body {
            max-width: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            color: #0f172a;
        }

        .reveal-up {
            opacity: 0;
            transform: translateY(24px);
            animation: revealUp 1s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes revealUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        details>summary {
            list-style: none;
        }

        details>summary::-webkit-details-marker {
            display: none;
        }

        details[open] summary~* {
            animation: accordionReveal 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes accordionReveal {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Preloader Animations */
        @keyframes pulseSoft {

            0%,
            100% {
                transform: scale(0.95);
                filter: drop-shadow(0 0 0px rgba(22, 163, 74, 0));
            }

            50% {
                transform: scale(1.05);
                filter: drop-shadow(0 10px 30px rgba(22, 163, 74, 0.2));
            }
        }

        @keyframes progressSoft {
            0% {
                left: -100%;
                width: 100%;
            }

            50% {
                left: 0%;
                width: 40%;
            }

            100% {
                left: 100%;
                width: 100%;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-[#f8fafc] text-[#0f172a]">
    <!-- Elegant Logo Preloader -->
    <div id="preloader"
        class="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-[#f8fafc] transition-all duration-700 ease-[cubic-bezier(0.16,1,0.3,1)]">
        <div class="relative flex flex-col items-center gap-6">
            <!-- Pulsing Logo -->
            <img src="{{ asset('landing_page/image/logo/logo.png') }}"
                class="h-28 w-auto object-contain animate-[pulseSoft_1.8s_infinite_ease-in-out]" alt="NexaBot AI" />

            <!-- Modern progress bar line -->
            <div class="h-[3px] w-28 overflow-hidden rounded-full bg-slate-100 relative">
                <div class="absolute h-full bg-[#16a34a] rounded-full animate-[progressSoft_1.5s_infinite_ease-in-out]">
                </div>
            </div>
        </div>
    </div>
    <!-- Navigation Header -->
    <div class="sticky top-0 z-50 border-b border-slate-200/80 bg-white/75 backdrop-blur-xl">
        <div class="mx-auto flex max-w-[1400px] items-center justify-between px-6 py-4 lg:px-10 xl:px-16">
            <a href="/" class="flex items-center gap-3 text-base font-semibold tracking-tight text-[#0f172a]">
                <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-9 w-auto object-contain"
                    alt="NexaBot AI Logo" />
                <span>NexaBot AI</span>
            </a>
            <a href="/#pricing"
                class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 transition hover:text-[#16a34a]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali
            </a>
        </div>
    </div>

    <!-- Main Container -->
    <main class="mx-auto w-full max-w-[1400px] px-6 pb-24 pt-12 lg:px-12 xl:px-20">
        <!-- Floating Blur Orbs -->
        <div class="relative">
            <div class="absolute -left-20 top-0 -z-10 h-72 w-72 rounded-full bg-[#16a34a]/5 blur-3xl"></div>
            <div class="absolute -right-20 top-20 -z-10 h-72 w-72 rounded-full bg-[#22c55e]/5 blur-3xl"></div>
        </div>

        <!-- Hero Section -->
        <section class="reveal-up text-center max-w-4xl mx-auto space-y-6">
            <span
                class="inline-flex rounded-full bg-[#ecfdf5] px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.2em] text-[#16a34a] shadow-[0_10px_30px_rgba(22,163,74,0.05)] border border-[#16a34a]/10">
                {{ $data['badge'] }}
            </span>
            <h1 class="text-4xl font-bold tracking-tight text-[#0f172a] sm:text-5xl lg:text-6xl">
                Paket {{ $data['name'] }}
            </h1>
            <p class="max-w-2xl mx-auto text-base sm:text-lg text-slate-600 leading-8">
                {{ $data['description'] }}
            </p>

            <div
                class="inline-block rounded-3xl bg-white border border-slate-200/80 p-6 shadow-[0_30px_80px_rgba(15,23,42,0.05)] mt-4">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-400 font-semibold">Harga Investasi</p>
                <div class="mt-2 flex flex-col items-center justify-center">
                    @if(!empty($data['original_price']))
                        <span class="text-sm line-through text-slate-400 font-medium mb-1">{{ $data['original_price'] }}{{ $data['period'] }}</span>
                    @endif
                    <div class="flex items-baseline justify-center gap-1">
                        <span class="text-4xl font-bold text-[#0f172a]">{{ $data['price'] }}</span>
                        <span class="text-sm font-semibold text-slate-500">{{ $data['period'] }}</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-4 justify-center items-center pt-4">
                    <a href="{{ route('checkout', ['package' => $packageKey]) }}"
                        class="inline-flex w-full sm:w-auto items-center justify-center rounded-full bg-[#16a34a] px-8 py-4 text-sm font-semibold uppercase tracking-[0.18em] text-white shadow-[0_20px_50px_rgba(22,163,74,0.25)] transition-all duration-300 hover:bg-[#22c55e] hover:scale-[1.02]">
                        Pilih Paket Sekarang
                    </a>
                    <a href="https://wa.me/628132024295?text=Halo%20NexaBot%20AI%20-%20Saya%20tertarik%20konsultasi%20paket%20{{ urlencode($data['name']) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-full sm:w-auto items-center justify-center rounded-full border border-slate-300 bg-white px-8 py-4 text-sm font-semibold uppercase tracking-[0.18em] text-slate-700 transition-all duration-300 hover:border-[#16a34a] hover:text-[#16a34a]">
                        Konsultasi & Demo
                    </a>
            </div>
        </section>

        <!-- Feature & Benefit + Workflow Grid -->
        <section class="mt-24 grid gap-12 lg:grid-cols-2 lg:items-start reveal-up" style="animation-delay: 150ms;">
            <!-- Left Side: Features & Benefits -->
            <div class="space-y-12">
                <!-- Features Card -->
                <div
                    class="rounded-[2rem] border border-slate-200/80 bg-white p-8 shadow-[0_20px_60px_rgba(15,23,42,0.03)]">
                    <h3 class="text-xl font-bold text-[#0f172a] flex items-center gap-3">
                        <span
                            class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#f0fdf4] text-[#16a34a]">✔</span>
                        Fitur Lengkap yang Anda Dapatkan
                    </h3>
                    <ul class="mt-8 space-y-4">
                        @foreach ($data['features'] as $feature)
                            <li class="flex items-start gap-3 text-sm sm:text-base text-slate-600 font-medium">
                                <span
                                    class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#f0fdf4] text-[#16a34a] font-bold text-xs">✓</span>
                                <span>{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <!-- Benefits Card -->
                <div
                    class="rounded-[2rem] border border-slate-200/80 bg-gradient-to-br from-white to-[#f8fafc] p-8 shadow-[0_20px_60px_rgba(15,23,42,0.03)]">
                    <h3 class="text-xl font-bold text-[#0f172a] flex items-center gap-3">
                        <span
                            class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#effaf5] text-[#16a34a]">★</span>
                        Benefit Riil untuk Bisnis Anda
                    </h3>
                    <div class="mt-8 space-y-6">
                        @foreach ($data['benefits'] as $idx => $benefit)
                            <div class="flex gap-4">
                                <span
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-2xl bg-[#16a34a]/10 text-[#16a34a] text-sm font-bold">
                                    0{{ $idx + 1 }}
                                </span>
                                <p class="text-sm sm:text-base leading-7 text-slate-600 font-medium">
                                    {{ $benefit }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Right Side: Workflow & FAQ -->
            <div class="space-y-12">
                <!-- Workflow Card -->
                <div
                    class="rounded-[2rem] border border-slate-800 bg-[#0f172a] p-8 text-white shadow-[0_30px_90px_rgba(15,23,42,0.15)] relative overflow-hidden">
                    <div class="absolute right-[-3rem] top-[-3rem] h-28 w-28 rounded-full bg-[#16a34a]/10 blur-2xl">
                    </div>

                    <h3 class="text-lg font-semibold uppercase tracking-[0.2em] text-[#8ee4b2]">Workflow Automation</h3>
                    <p class="text-xs text-slate-400 mt-1">Gambaran singkat alur respon otomatis sistem Anda.</p>

                    <div class="mt-8 space-y-6">
                        <!-- Step 1: Trigger -->
                        <div class="rounded-[1.25rem] bg-[#152d38] p-5 ring-1 ring-white/15">
                            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-[#8ee4b2]">Trigger
                                Event</span>
                            <h4 class="text-base font-bold text-white mt-1">{{ $data['workflow']['trigger'] }}</h4>
                            <p class="text-sm text-slate-300 mt-2 italic">"{{ $data['workflow']['trigger_desc'] }}"</p>
                        </div>

                        <!-- Arrow Connection -->
                        <div class="flex justify-center my-2">
                            <svg class="h-6 w-6 text-[#16a34a] animate-bounce" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M19 13l-7 7-7-7m14-6l-7 7-7-7" />
                            </svg>
                        </div>

                        <!-- Step 2: Action -->
                        <div class="rounded-[1.25rem] bg-[#152d38] p-5 ring-1 ring-white/15">
                            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-[#8ee4b2]">Immediate
                                Action</span>
                            <h4 class="text-base font-bold text-white mt-1">{{ $data['workflow']['action'] }}</h4>
                            <p class="text-sm text-slate-300 mt-2 leading-relaxed">
                                {{ $data['workflow']['action_desc'] }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- FAQ Card -->
                <div class="space-y-6">
                    <h3 class="text-xl font-bold text-[#0f172a] px-2">FAQ Khusus Paket {{ $data['name'] }}</h3>
                    <div
                        class="border border-slate-200 bg-white rounded-[2rem] divide-y divide-slate-200 overflow-hidden shadow-[0_20px_50px_rgba(15,23,42,0.03)]">
                        @foreach ($data['faqs'] as $faq)
                            <details class="group transition-all duration-300">
                                <summary
                                    class="flex cursor-pointer items-center justify-between gap-4 p-6 text-sm sm:text-base font-semibold text-[#0f172a] hover:bg-slate-50 transition-colors duration-200">
                                    <span>{{ $faq['q'] }}</span>
                                    <svg class="h-5 w-5 text-slate-400 transition-transform duration-200 group-open:rotate-180"
                                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </summary>
                                <div
                                    class="px-6 pb-6 pt-2 text-xs sm:text-sm leading-7 text-slate-600 border-t border-slate-100 bg-slate-50/50">
                                    {{ $faq['a'] }}
                                </div>
                            </details>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section
            class="mt-24 rounded-[2rem] bg-gradient-to-r from-[#16a34a] to-[#22c55e] px-8 py-12 text-white shadow-[0_30px_90px_rgba(22,163,74,0.2)] text-center max-w-4xl mx-auto space-y-6 reveal-up">
            <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">Siap Memulai Transformasi Bisnis Anda?</h2>
            <p class="max-w-xl mx-auto text-sm sm:text-base text-slate-100/90 leading-7">
                Setup instan dan dipandu langsung oleh tim profesional NexaBot AI hingga sistem Anda online sepenuhnya.
            </p>
            <div class="pt-2">
                    <a href="{{ route('checkout', ['package' => $packageKey]) }}"
                        class="inline-flex items-center justify-center rounded-full bg-white px-8 py-4 text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a] shadow-lg transition-all duration-300 hover:bg-slate-100 hover:scale-105">
                        Order Paket {{ $data['name'] }}
                    </a>
            </div>
        </section>
    </main>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            // Elegant Preloader Fadeout
            const preloader = document.getElementById("preloader");
            if (preloader) {
                setTimeout(() => {
                    preloader.classList.add("opacity-0", "pointer-events-none");
                    setTimeout(() => {
                        preloader.remove();
                    }, 700);
                }, 1000);
            }

            // Custom Page Transition for internal links
            document.querySelectorAll('a[href="/"], a[href="/#pricing"], a[href^="/pricing/"]').forEach(link => {
                link.addEventListener("click", function (e) {
                    const href = this.getAttribute("href");
                    if (e.metaKey || e.ctrlKey || e.shiftKey || this.getAttribute("target") === "_blank") {
                        return;
                    }
                    e.preventDefault();

                    // Create and append preloader immediately
                    const loader = document.createElement("div");
                    loader.className = "fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-[#f8fafc] opacity-0 transition-opacity duration-300";
                    loader.innerHTML = `
                        <div class="relative flex flex-col items-center gap-6">
                            <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-28 w-auto object-contain animate-[pulseSoft_1.8s_infinite_ease-in-out]" alt="NexaBot AI" />
                            <div class="h-[3px] w-28 overflow-hidden rounded-full bg-slate-100 relative">
                                <div class="absolute h-full bg-[#16a34a] rounded-full animate-[progressSoft_1.5s_infinite_ease-in-out]"></div>
                            </div>
                        </div>
                    `;
                    document.body.appendChild(loader);

                    // Trigger reflow
                    loader.offsetHeight;

                    // Fade in
                    loader.classList.remove("opacity-0");

                    setTimeout(() => {
                        window.location.href = href;
                    }, 300);
                });
            });
        });
    </script>
</body>

</html>