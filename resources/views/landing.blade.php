<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>NexaBot AI — Automasi Bisnis Modern dengan AI Chatbot</title>
    <meta name="description"
        content="NexaBot AI membantu bisnis otomatis merespon chat WhatsApp, meningkatkan closing, dan mengelola workflow dengan dashboard premium." />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/logo_title.png') }}" />
    @vite(['resources/css/app.css'])
    <style>
        :root {
            color-scheme: light;
        }

        html,
        body {
            max-width: 100%;
            overflow-x: hidden;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            color: #0f172a;
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(22, 163, 74, 0.12);
        }

        .floating-soft {
            animation: floatSoft 7s ease-in-out infinite;
        }

        @keyframes floatSoft {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-15px);
            }
        }

        /* Scroll Reveal Animation System */
        .reveal-on-scroll {
            opacity: 0;
            transform: translateY(48px);
            transition: opacity 1.2s cubic-bezier(0.16, 1, 0.3, 1), transform 1.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .reveal-on-scroll.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .reveal-up {
            opacity: 0;
            transform: translateY(24px);
            animation: revealUp 1.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes revealUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .whatsapp-shadow {
            box-shadow: 0 28px 80px rgba(22, 163, 74, 0.18);
        }

        details>summary {
            list-style: none;
        }

        details>summary::-webkit-details-marker {
            display: none;
        }

        /* Smooth FAQ Reveal */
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
            0%, 100% {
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

        /* Responsive Hero Image Style */
        .hero-image {
            transform: scale(1.0) translateX(100px) translateY(10px);
            max-height: 400px;
            width: auto;
            object-fit: contain;
            margin-left: auto;
            margin-right: auto;
            transition: transform 0.3s ease;
        }

        @media (min-width: 1024px) {
            .hero-image {
                transform: scale(1.45) translateX(125px) translateY(50px) !important;
                max-height: 1200px !important;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-[#f8fafc] text-[#0f172a]">
    <!-- Elegant Logo Preloader -->
    <div id="preloader" class="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-[#f8fafc] transition-all duration-700 ease-[cubic-bezier(0.16,1,0.3,1)]">
        <div class="relative flex flex-col items-center gap-6">
            <!-- Pulsing Logo -->
            <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-28 w-auto object-contain animate-[pulseSoft_1.8s_infinite_ease-in-out]" alt="NexaBot AI" />
            
            <!-- Modern progress bar line -->
            <div class="h-[3px] w-28 overflow-hidden rounded-full bg-slate-100 relative">
                <div class="absolute h-full bg-[#16a34a] rounded-full animate-[progressSoft_1.5s_infinite_ease-in-out]"></div>
            </div>
        </div>
    </div>
    <div class="sticky top-0 z-50 border-b border-slate-200/80 bg-white/75 backdrop-blur-xl">
        <div
            class="mx-auto flex max-w-[1400px] items-center justify-between gap-2 px-4 py-3 md:px-6 md:py-4 lg:px-10 xl:px-16">
            <a href="#home" class="flex items-center gap-2 md:gap-3 text-sm md:text-base font-semibold tracking-tight text-[#0f172a]">
                <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-7 md:h-9 w-auto object-contain"
                    alt="NexaBot AI Logo" />
                <span>NexaBot AI</span>
            </a>
            <nav class="hidden items-center gap-8 text-sm font-medium text-slate-600 md:flex">
                <a href="#home" class="transition hover:text-[#16a34a]">Home</a>
                <a href="#features" class="transition hover:text-[#16a34a]">Features</a>
                <a href="#pricing" class="transition hover:text-[#16a34a]">Pricing</a>
                <a href="#contact" class="transition hover:text-[#16a34a]">Contact</a>
            </nav>
            <div class="flex items-center gap-2 md:gap-3">
                <a href="https://wa.me/6289605309300?text=Halo%20NexaBot%20AI"
                    class="inline-flex items-center rounded-full bg-[#16a34a] px-3 py-1.5 md:px-5 md:py-2 text-xs md:text-sm font-semibold uppercase tracking-[0.1em] md:tracking-[0.18em] text-white shadow-lg shadow-[#16a34a]/20 transition hover:bg-[#22c55e]">Chat
                    WhatsApp</a>
            </div>
        </div>
    </div>

    <main class="mx-auto w-full max-w-[1400px] px-6 pb-20 pt-10 lg:px-12 xl:px-20" id="home">
        <section class="grid gap-12 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:gap-8">
            <div class="space-y-6 lg:max-w-2xl">
                <span
                    class="inline-flex rounded-full bg-[#ecfdf5] px-4 py-1 text-xs font-semibold uppercase tracking-[0.28em] text-[#16a34a] shadow-[0_16px_40px_rgba(22,163,74,0.08)]">AI
                    Chat Automation</span>
                <h1 class="text-4xl font-semibold tracking-tight text-[#0f172a] sm:text-5xl lg:text-6xl">Automasi Bisnis
                    Modern dengan AI Chatbot</h1>
                <p class="max-w-xl text-base leading-8 text-slate-600 sm:text-lg">Balas customer otomatis, tingkatkan
                    closing, dan hemat waktu operasional bisnis Anda dengan solusi WhatsApp AI yang terintegrasi penuh.
                </p>
                <div class="flex flex-col gap-4 sm:flex-row">
                    <a href="#pricing"
                        class="inline-flex items-center justify-center rounded-full bg-[#16a34a] px-6 py-3 text-sm font-semibold uppercase tracking-[0.18em] text-white shadow-[0_20px_50px_rgba(22,163,74,0.2)] transition hover:bg-[#22c55e]">Request
                        Demo</a>
                    <a href="https://wa.me/6289605309300?text=Halo%20NexaBot%20AI"
                        class="inline-flex items-center justify-center rounded-full border border-[#16a34a] bg-white px-6 py-3 text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a] transition hover:border-[#22c55e] hover:text-[#16a34a]">Chat
                        WhatsApp</a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="group rounded-3xl bg-white border border-slate-200/80 p-5 shadow-[0_15px_45px_rgba(15,23,42,0.04)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_25px_60px_rgba(22,163,74,0.08)] hover:border-[#16a34a]/20">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Respon Otomatis</p>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">Tingkatkan kepuasan customer dengan balasan instan 24/7.</p>
                    </div>
                    <div class="group rounded-3xl bg-white border border-slate-200/80 p-5 shadow-[0_15px_45px_rgba(15,23,42,0.04)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_25px_60px_rgba(22,163,74,0.08)] hover:border-[#16a34a]/20">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Workflow Pintar</p>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">Bangun alur otomatis untuk follow up, notifikasi, dan manajemen lead.</p>
                    </div>
                </div>
            </div>

            <div class="relative lg:mt-0">
                <div class="absolute -right-10 -top-10 h-44 w-44 rounded-full bg-[#22c55e]/10 blur-3xl"></div>
                <div class="absolute -left-10 top-24 h-28 w-28 rounded-full bg-[#16a34a]/10 blur-2xl"></div>
                <div class="overflow-visible bg-transparent floating-soft">
                    <img src="{{ asset('landing_page/image/31.png') }}" alt="NexaBot AI landing image"
                        class="hero-image" />
                </div>
            </div>
        </section>

        <section class="mt-20 space-y-8 reveal-on-scroll" id="problem">
            <div class="max-w-4xl">
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Problem bisnis</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">Masalah yang sering terjadi pada
                    customer support dan penjualan.</h2>
                <p class="mt-4 text-sm leading-7 text-slate-600">NexaBot membantu merapikan alur komunikasi dan
                    memastikan setiap lead direspon dengan cepat.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @php
                    $problems = [
                        ['title' => 'Customer lama dibalas', 'icon' => '/icon/timer.png'],
                        ['title' => 'Banyak chat terlewat', 'icon' => '/icon/chat.png'],
                        ['title' => 'Admin kewalahan', 'icon' => '/icon/admin.png'],
                        ['title' => 'Closing rendah', 'icon' => '/icon/closing.png'],
                        ['title' => 'Follow up tidak konsisten', 'icon' => '/icon/follow_up.png'],
                    ];
                @endphp
                @foreach ($problems as $problem)
                    <div
                        class="group rounded-3xl bg-white p-6 shadow-[0_18px_48px_rgba(15,23,42,0.08)] transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:shadow-[0_30px_70px_rgba(22,163,74,0.12)]">
                        <div class="inline-flex h-12 w-12 items-center justify-center rounded-3xl bg-[#effaf5] text-2xl">
                            <img src="{{ asset($problem['icon']) }}" alt="{{ $problem['title'] }}" class="h-8 w-8">
                        </div>
                        <h3 class="mt-5 text-lg font-semibold text-[#0f172a]">{{ $problem['title'] }}</h3>
                        <p class="mt-3 text-sm leading-7 text-slate-600">NexaBot AI merespon otomatis dan mengembalikan
                            fokus tim Anda ke closing.</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="mt-20 reveal-on-scroll" id="features">
            <div class="max-w-3xl">
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Fitur utama</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">Solusi lengkap untuk
                    operasional chat WhatsApp dan automasi bisnis.</h2>
                <p class="mt-4 text-sm leading-7 text-slate-600">Dari auto reply hingga dashboard monitoring, NexaBot AI
                    menempatkan bisnis Anda dalam kontrol penuh.</p>
            </div>
            <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @php
                    $features = [
                        ['title' => 'Auto Reply WhatsApp', 'description' => 'Jawab pesan otomatis tanpa delay.'],
                        ['title' => 'AI Chatbot 24 Jam', 'description' => 'Customer dapat terlayani kapan saja.'],
                        ['title' => 'Workflow Automation', 'description' => 'Alur follow up dan notifikasi otomatis.'],
                        ['title' => 'Broadcast WhatsApp', 'description' => 'Kirim pesan promosi dengan sekali klik.'],
                        ['title' => 'Dashboard Monitoring', 'description' => 'Lacak performa chat dan closing.'],
                        ['title' => 'Google Sheet Integration', 'description' => 'Simpan data lead secara otomatis.'],
                        ['title' => 'Multi Admin', 'description' => 'Kelola tim tanpa batasan.'],
                        ['title' => 'AI Follow Up', 'description' => 'Follow up cerdas sesuai prioritas lead.'],
                    ];
                @endphp
                @foreach ($features as $feature)
                    <div
                        class="rounded-[2rem] bg-white p-6 shadow-[0_22px_50px_rgba(15,23,42,0.08)] ring-1 ring-slate-200/70 transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:ring-[#16a34a]/40 hover:shadow-[0_30px_70px_rgba(22,163,74,0.08)]">
                        <div
                            class="inline-flex h-12 w-12 items-center justify-center rounded-3xl bg-[#f0fdf4] text-[#16a34a] text-xl shadow-sm">
                            ✔</div>
                        <h3 class="mt-5 text-lg font-semibold text-[#0f172a]">{{ $feature['title'] }}</h3>
                        <p class="mt-3 text-sm leading-7 text-slate-600">{{ $feature['description'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section
            class="mt-24 rounded-[2rem] bg-[#0f172a] p-8 text-white shadow-[0_30px_100px_rgba(15,23,42,0.18)] lg:p-12 reveal-on-scroll"
            id="workflow">
            <div class="grid gap-10 lg:grid-cols-[0.95fr_1.05fr] lg:items-center">
                <div class="space-y-6">
                    <span
                        class="inline-flex rounded-full bg-[#16a34a]/15 px-4 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-[#a8f7b2]">Automation
                        Workflow</span>
                    <h2 class="text-3xl font-semibold tracking-tight text-white sm:text-4xl">Automation Workflow Built
                        for Modern Businesses</h2>
                    <p class="max-w-xl text-sm leading-7 text-slate-300">Rancang alur otomatis dalam tampilan dashboard
                        futuristik yang mudah dipahami dan langsung bisa dijalankan.</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-3xl bg-[#12222b]/90 p-5">
                            <p class="text-xs uppercase tracking-[0.18em] text-[#8ee4b2]">Trigger</p>
                            <p class="mt-2 text-sm font-semibold text-white">Incoming WhatsApp chat</p>
                        </div>
                        <div class="rounded-3xl bg-[#12222b]/90 p-5">
                            <p class="text-xs uppercase tracking-[0.18em] text-[#8ee4b2]">Action</p>
                            <p class="mt-2 text-sm font-semibold text-white">Follow up & broadcast</p>
                        </div>
                    </div>
                </div>
                <div
                    class="relative overflow-hidden rounded-[2rem] border border-white/10 bg-[#12222b]/95 p-6 shadow-[0_32px_90px_rgba(22,163,74,0.22)]">
                    <div class="absolute right-[-5rem] top-[-5rem] h-36 w-36 rounded-full bg-[#16a34a]/10 blur-3xl">
                    </div>
                    <div class="absolute left-[-4rem] bottom-[-4rem] h-36 w-36 rounded-full bg-[#22c55e]/10 blur-3xl">
                    </div>
                    <div class="space-y-6">
                        <div class="rounded-[1.5rem] bg-[#152d38] p-5">
                            <div class="flex items-center justify-between text-sm text-slate-300">
                                <span>Trigger</span>
                                <span class="inline-flex rounded-full bg-[#16a34a]/15 px-3 py-1 text-[#a8f7b2]">AI
                                    Chat</span>
                            </div>
                            <div class="mt-4 grid gap-3">
                                <div class="rounded-3xl bg-[#0e1f26] p-4 ring-1 ring-white/10">Pesan masuk ->
                                    identifikasi intent</div>
                                <div class="rounded-3xl bg-[#0e1f26] p-4 ring-1 ring-white/10">Jawab otomatis atau kirim
                                    follow up</div>
                            </div>
                        </div>
                        <div class="rounded-[1.5rem] bg-[#152d38] p-5">
                            <div class="flex items-center justify-between text-sm text-slate-300">
                                <span>Flowchart</span>
                                <span
                                    class="inline-flex rounded-full bg-[#16a34a]/15 px-3 py-1 text-[#a8f7b2]">Smart</span>
                            </div>
                            <div class="mt-4 grid gap-4">
                                <div class="grid gap-2 rounded-3xl bg-[#0e1f26] p-4 ring-1 ring-white/10">
                                    <p class="text-xs uppercase tracking-[0.18em] text-slate-400">1. Kategori chat</p>
                                    <p class="text-sm text-white">Tanya produk / follow up / pendaftaran</p>
                                </div>
                                <div class="grid gap-2 rounded-3xl bg-[#0e1f26] p-4 ring-1 ring-white/10">
                                    <p class="text-xs uppercase tracking-[0.18em] text-slate-400">2. Kirim respons
                                        otomatis</p>
                                    <p class="text-sm text-white">Template dan pesan natural dalam Bahasa Indonesia.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mt-24 grid gap-10 lg:grid-cols-[0.9fr_1.1fr] lg:items-center reveal-on-scroll" id="demo">
            <div class="space-y-6">
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">AI Chat Demo</p>
                <h2 class="text-3xl font-semibold tracking-tight text-[#0f172a] sm:text-4xl">Simulasi chat WhatsApp yang
                    responsif dan natural.</h2>
                <p class="max-w-xl text-sm leading-7 text-slate-600">Tunjukkan pengalaman pelanggan saat bertanya produk
                    dan menerima jawaban otomatis yang terlihat profesional.</p>
            </div>
            <div
                class="rounded-[2rem] bg-white p-6 shadow-[0_24px_80px_rgba(15,23,42,0.1)] ring-1 ring-slate-200/80 whatsapp-shadow">
                <div class="flex items-center justify-between pb-4">
                    <div>
                        <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Chat WhatsApp</p>
                        <p class="text-sm font-semibold text-[#0f172a]">NexaBot AI</p>
                    </div>
                    <div
                        class="inline-flex h-10 w-10 items-center justify-center rounded-3xl bg-[#f0fdf4] text-[#16a34a]">
                        ✔</div>
                </div>
                <div class="space-y-4 rounded-[2rem] bg-[#f8fafc] p-4">
                    <div class="rounded-3xl bg-white p-4 text-sm text-slate-700 shadow-sm">Halo kak, produk masih ada?
                    </div>
                    <div class="rounded-[2rem] bg-[#16a34a] px-5 py-4 text-sm text-white">Ada. Produk ready stock semua.
                        Mau dibantu pilih paket yang paling cocok untuk usaha Anda?</div>
                    <div class="rounded-3xl bg-white p-4 text-sm text-slate-700">Kira-kira sistem follow upnya seperti
                        apa?</div>
                    <div class="rounded-[2rem] bg-[#16a34a] px-5 py-4 text-sm text-white">NexaBot akan kirim follow up
                        otomatis, mengurutkan lead paling hangat, dan menjaga pesan tetap terstruktur.</div>
                </div>
            </div>
        </section>

        <section class="mt-24 space-y-8 reveal-on-scroll" id="pricing">
            <div class="max-w-3xl">
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Pricing</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">Pilih paket sesuai skala
                    bisnis Anda.</h2>
                <p class="mt-4 text-sm leading-7 text-slate-600">Dari paket Basic hingga sistem Smart Admission, semua
                    dibangun untuk operasional yang lebih cepat dan lebih akurat.</p>
            </div>
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                @php
                    $plans = [
                        ['slug' => 'basic', 'name' => 'Basic', 'price' => 'Rp49.000/bulan', 'features' => ['Auto reply', 'Keyword response', 'Template chat', '1 nomor WhatsApp'], 'highlight' => false],
                        ['slug' => 'pro', 'name' => 'Pro', 'price' => 'Rp149.000/bulan', 'features' => ['Semua fitur Basic', 'Follow up otomatis', 'AI keyword', 'Order notification', 'Custom flow'], 'highlight' => true],
                        ['slug' => 'business', 'name' => 'Business', 'price' => 'Rp399.000/bulan', 'features' => ['Semua fitur Pro', 'Dashboard monitoring', 'Multi admin', 'Database customer', 'Broadcast WhatsApp', 'Google Sheet integration'], 'highlight' => false],
                        ['slug' => 'smart-admission', 'name' => 'Smart Admission System', 'price' => 'Setup Rp500.000+', 'features' => ['Sistem PMB otomatis', 'Dashboard monitoring', 'Landing page pendaftaran', 'Follow up calon siswa', 'Broadcast informasi'], 'highlight' => false],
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
                                    <p class="mt-4 text-2xl font-semibold tracking-tight text-[#0f172a]">{{ $plan['price'] }}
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
                                <a href="/pricing/{{ $plan['slug'] }}"
                                    class="text-sm font-medium inline-flex items-center gap-1.5 text-green-600 hover:text-green-700 transition-all duration-300 hover:translate-x-1 group">
                                    Lihat Detail Paket
                                    <svg class="h-4 w-4 shrink-0 transition-transform duration-300 group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="mt-24 reveal-on-scroll" id="why">
            <div class="max-w-3xl">
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Why choose us</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">Alasan bisnis memilih NexaBot
                    AI sebagai partner automasi.</h2>
                <p class="mt-4 text-sm leading-7 text-slate-600">Teknologi AI, dukungan profesional, dan sistem yang
                    mudah
                    skala membantu pertumbuhan bisnis Anda secara nyata.</p>
            </div>
            <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @php
                    $reasons = ['Modern AI Technology', 'Fast Response', 'Scalable System', 'Professional Support', 'Custom Automation', 'Real Business Workflow'];
                @endphp
                @foreach ($reasons as $reason)
                    <div
                        class="rounded-[2rem] bg-white p-6 shadow-[0_22px_60px_rgba(15,23,42,0.08)] ring-1 ring-slate-200/70 transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] hover:-translate-y-2 hover:shadow-[0_32px_70px_rgba(15,23,42,0.12)]">
                        <div
                            class="inline-flex h-12 w-12 items-center justify-center rounded-3xl bg-[#effaf5] text-[#16a34a] text-xl">
                            ★</div>
                        <h3 class="mt-5 text-lg font-semibold text-[#0f172a]">{{ $reason }}</h3>
                        <p class="mt-3 text-sm leading-7 text-slate-600">Sistem kami dirancang untuk memberikan hasil
                            langsung dengan proses yang jelas dan elegan.</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="mt-24 grid gap-10 lg:grid-cols-[1fr_1.4fr] lg:gap-12 lg:items-start reveal-on-scroll" id="faq">
            <div class="space-y-6">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">FAQ</p>
                    <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#0f172a]">Pertanyaan umum tentang
                        NexaBot AI.</h2>
                    <p class="mt-4 text-sm leading-7 text-slate-600">Temukan informasi mengenai bagaimana NexaBot AI
                        dapat membantu mengotomasi dan mengembangkan bisnis Anda secara instan.</p>
                </div>
                <div
                    class="rounded-3xl bg-[#f0fdf4] p-8 border border-[#16a34a]/10 shadow-[0_22px_60px_rgba(22,163,74,0.05)]">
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
                            <span>Integrasi database & Google Sheet otomatis</span>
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
                            'question' => 'Apa itu chatbot AI?',
                            'answer' => 'Chatbot AI adalah sistem otomatis yang dirancang untuk membantu bisnis membalas pesan customer secara cepat, otomatis, dan lebih profesional tanpa harus selalu dilakukan secara manual oleh admin. Sistem ini dapat bekerja selama 24 jam untuk melayani customer kapan saja dibutuhkan.'
                        ],

                        [
                            'question' => 'Apakah support WhatsApp?',
                            'answer' => 'Ya, NexaBot AI dapat digunakan untuk otomatisasi WhatsApp bisnis seperti auto reply customer, follow up otomatis, broadcast pesan, hingga monitoring percakapan customer agar pelayanan bisnis menjadi lebih cepat dan efisien.'
                        ],

                        [
                            'question' => 'Bisa custom workflow?',
                            'answer' => 'Tentu bisa. Sistem automation dapat disesuaikan dengan kebutuhan bisnis Anda, mulai dari alur chat customer, notifikasi order, follow up otomatis, penyimpanan data customer, hingga integrasi dengan tools bisnis lainnya.'
                        ],

                        [
                            'question' => 'Apakah ada support?',
                            'answer' => 'Tentu. Kami menyediakan dukungan profesional untuk setup, maintenance, dan optimasi sistem agar automation bisnis Anda berjalan dengan stabil, aman, dan optimal.'
                        ],

                        [
                            'question' => 'Bisa integrasi Google Sheet?',
                            'answer' => 'Ya. NexaBot AI dapat terintegrasi dengan Google Sheet untuk menyimpan data customer, lead, order, laporan transaksi, dan monitoring bisnis secara otomatis.'
                        ],

                        [
                            'question' => 'Apakah chatbot bisa bekerja 24 jam?',
                            'answer' => 'Ya. Sistem chatbot dapat aktif selama 24 jam nonstop untuk membantu membalas customer secara otomatis tanpa harus menunggu admin online.'
                        ],

                        [
                            'question' => 'Apakah cocok untuk UMKM?',
                            'answer' => 'Sangat cocok. NexaBot AI dirancang untuk UMKM, online shop, perusahaan, sekolah, hingga bisnis berkembang yang ingin meningkatkan pelayanan customer dan efisiensi operasional.'
                        ],

                        [
                            'question' => 'Apakah bisa digunakan untuk follow up customer?',
                            'answer' => 'Bisa. Sistem dapat membantu melakukan follow up customer secara otomatis agar peluang closing penjualan menjadi lebih tinggi dan customer tidak mudah terlewat.'
                        ],

                        [
                            'question' => 'Berapa lama proses setup?',
                            'answer' => 'Proses setup tergantung kebutuhan sistem dan workflow bisnis. Untuk setup basic biasanya dapat selesai dalam waktu relatif cepat.'
                        ],
                    ];
                @endphp
                @foreach ($faqs as $faq)
                    <details class="group transition-all duration-300">
                        <summary
                            class="flex cursor-pointer items-center justify-between gap-4 p-6 text-base font-semibold text-[#0f172a] hover:bg-slate-50 transition-colors duration-200">
                            <span>{{ $faq['question'] }}</span>
                            <svg class="h-5 w-5 text-slate-400 transition-transform duration-200 group-open:rotate-180"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </summary>
                        <div
                            class="px-6 pb-6 pt-2 text-sm leading-7 text-slate-600 border-t border-slate-100 bg-slate-50/50">
                            {{ $faq['answer'] }}
                        </div>
                    </details>
                @endforeach
            </div>
        </section>

        <section
            class="mt-24 rounded-[2rem] bg-gradient-to-r from-[#16a34a] to-[#22c55e] px-6 py-10 text-white shadow-[0_30px_90px_rgba(22,163,74,0.24)] reveal-on-scroll"
            id="contact">
            <div class="grid gap-8 lg:grid-cols-[1.1fr_0.9fr] lg:items-center">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.18em] text-slate-200">Mulai sekarang</p>
                    <h2 class="mt-3 text-3xl font-semibold tracking-tight text-white sm:text-4xl">Mulai Otomatiskan
                        Bisnis Anda Sekarang</h2>
                    <p class="mt-4 max-w-xl text-sm leading-7 text-slate-100/90">Jangan biarkan customer pindah ke
                        kompetitor karena respon lambat.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <a href="https://wa.me/6289605309300?text=Halo%20NexaBot%20AI%20saya%20ingin%20mulai"
                        class="inline-flex items-center justify-center rounded-full bg-white px-5 py-3 text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a] transition hover:bg-slate-100">Chat
                        WhatsApp</a>
                    <a href="#pricing"
                        class="inline-flex items-center justify-center rounded-full border border-white/80 bg-white/10 px-5 py-3 text-sm font-semibold uppercase tracking-[0.18em] text-white transition hover:bg-white/20">Request
                        Demo</a>
                </div>
            </div>
            <div class="mt-8 text-sm text-slate-100/80">Kontak: <a href="tel:+6289605309300"
                    class="font-semibold text-white">089605309300</a></div>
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
            document.querySelectorAll('a[href^="/pricing/"], a[href="/"]').forEach(link => {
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

            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("visible");
                    }
                });
            }, {
                threshold: 0.05,
                rootMargin: "0px 0px -50px 0px"
            });

            document.querySelectorAll(".reveal-on-scroll").forEach((el) => {
                observer.observe(el);
            });
        });
    </script>
</body>

</html>