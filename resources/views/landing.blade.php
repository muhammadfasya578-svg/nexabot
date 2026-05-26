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
    <script src="https://unpkg.com/lucide@latest"></script>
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

        /* Responsive Hero Image Style */
        .hero-image {
            transform: scale(1.0) translateX(10px) translateY(-10px);
            max-height: 400px;
            width: auto;
            object-fit: contain;
            margin-left: auto;
            margin-right: auto;
            transition: transform 0.3s ease;
        }

        @media (min-width: 1024px) {
            .hero-image {
                transform: scale(0.75) translateX(30px) translateY(-50px) !important;
                max-height: 1200px !important;
            }
        }

        /* Trust & Credibility Section Styles */
        .glow-spot-green {
            filter: blur(120px);
            background: radial-gradient(circle, rgba(34, 197, 94, 0.12) 0%, rgba(22, 163, 74, 0.02) 100%);
        }

        @keyframes floatUp {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-12px) rotate(3deg); }
        }
        @keyframes floatDown {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(12px) rotate(-3deg); }
        }
        @keyframes floatLeftRight {
            0%, 100% { transform: translateX(0px) translateY(0px); }
            50% { transform: translateX(-8px) translateY(-8px); }
        }
        .animate-float-slow-1 { animation: floatUp 8s ease-in-out infinite; }
        .animate-float-slow-2 { animation: floatDown 7s ease-in-out infinite; }
        .animate-float-slow-3 { animation: floatLeftRight 9s ease-in-out infinite; }

        @keyframes glowPulse {
            0%, 100% { opacity: 0.15; transform: scale(1); }
            50% { opacity: 0.3; transform: scale(1.1); }
        }
        .animate-glow-pulse {
            animation: glowPulse 4s ease-in-out infinite;
        }

        @keyframes dash {
            to {
                stroke-dashoffset: -40;
            }
        }
        .animate-svg-dash {
            stroke-dasharray: 8, 12;
            animation: dash 3s linear infinite;
        }
        .animate-svg-dash-fast {
            stroke-dasharray: 6, 10;
            animation: dash 1.8s linear infinite;
        }
        .animate-svg-dash-slow {
            stroke-dasharray: 10, 15;
            animation: dash 4.5s linear infinite;
        }

        @keyframes pulseParticle {
            0%, 100% { opacity: 0.2; transform: scale(0.8) translate(0, 0); }
            50% { opacity: 0.6; transform: scale(1.2) translate(8px, -8px); }
        }
        .animate-pulse-particle {
            animation: pulseParticle 6s ease-in-out infinite;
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
    <div class="sticky top-0 z-50 border-b border-slate-200/80 bg-white/75 backdrop-blur-xl">
        <div
            class="mx-auto flex max-w-[1400px] items-center justify-between gap-2 px-4 py-3 md:px-6 md:py-4 lg:px-10 xl:px-16">
            <a href="#home"
                class="flex items-center gap-2 md:gap-3 text-sm md:text-base font-semibold tracking-tight text-[#0f172a]">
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
                    <div
                        class="group rounded-3xl bg-white border border-slate-200/80 p-5 shadow-[0_15px_45px_rgba(15,23,42,0.04)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_25px_60px_rgba(22,163,74,0.08)] hover:border-[#16a34a]/20">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Respon Otomatis</p>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">Tingkatkan kepuasan customer dengan
                            balasan instan 24/7.</p>
                    </div>
                    <div
                        class="group rounded-3xl bg-white border border-slate-200/80 p-5 shadow-[0_15px_45px_rgba(15,23,42,0.04)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_25px_60px_rgba(22,163,74,0.08)] hover:border-[#16a34a]/20">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Workflow Pintar</p>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">Bangun alur otomatis untuk follow up,
                            notifikasi, dan manajemen lead.</p>
                    </div>
                </div>
            </div>

            <div class="relative lg:mt-0">
                <div class="absolute -right-10 -top-10 h-44 w-44 rounded-full bg-[#22c55e]/10 blur-3xl"></div>
                <div class="absolute -left-10 top-24 h-28 w-28 rounded-full bg-[#16a34a]/10 blur-2xl"></div>
                <div class="overflow-visible bg-transparent floating-soft">
                    <img src="{{ asset('landing_page/image/31.png') }}?v={{ time() }}" alt="NexaBot AI landing image"
                        class="hero-image" />
                </div>
                </div>
            </div>
        </section>

        <!-- Trust & Credibility Section -->
        <section class="my-24 lg:my-32 relative reveal-on-scroll" id="trust-credibility">
            <!-- Subtle background glows -->
            <div class="absolute -left-20 top-1/4 h-80 w-80 rounded-full glow-spot-green pointer-events-none"></div>
            <div class="absolute -right-20 bottom-1/4 h-96 w-96 rounded-full glow-spot-green pointer-events-none"></div>

            <div class="grid gap-12 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:gap-16">
                <!-- LEFT COLUMN: Content, Stats & Use Cases -->
                <div class="space-y-8 lg:max-w-2xl">
                    <!-- Micro copy badge -->
                    <div class="flex flex-col gap-3">
                        <div class="inline-flex items-center self-start gap-2 rounded-full bg-emerald-50 px-5 py-2 text-xs font-semibold tracking-[0.18em] text-emerald-700 ring-1 ring-emerald-500/15 shadow-[0_4px_16px_rgba(16,185,129,0.06)] uppercase transition-all duration-300 hover:bg-emerald-100/50">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                            </span>
                            <span>Built for scalable business automation</span>
                        </div>
                        <h2 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-[#0f172a] leading-[1.15]">
                            Dipercaya untuk <br class="hidden sm:inline" />
                            <span class="bg-gradient-to-r from-emerald-600 to-green-500 bg-clip-text text-transparent">Automasi Bisnis Modern</span>
                        </h2>
                        <p class="text-slate-600 text-sm sm:text-base leading-relaxed max-w-xl">
                            NexaBot AI membantu bisnis meningkatkan kecepatan respon, efisiensi operasional, dan kualitas pelayanan customer melalui sistem automation modern.
                        </p>
                    </div>

                    <!-- Trust Badges -->
                    <div class="space-y-3">
                        <p class="text-xs font-medium uppercase tracking-[0.2em] text-slate-400">Core Capabilities</p>
                        <div class="flex flex-wrap gap-2.5">
                            @php
                                $trustBadges = [
                                    ['label' => 'AI Powered', 'icon' => 'cpu'],
                                    ['label' => 'WhatsApp Automation', 'icon' => 'message-square'],
                                    ['label' => 'Workflow System', 'icon' => 'git-branch'],
                                    ['label' => 'Real-time Monitoring', 'icon' => 'activity'],
                                    ['label' => 'Secure Integration', 'icon' => 'shield'],
                                    ['label' => 'Smart Automation', 'icon' => 'zap']
                                ];
                            @endphp
                            @foreach($trustBadges as $badge)
                                <div class="inline-flex items-center gap-2 rounded-full bg-white/80 backdrop-blur-md px-4.5 py-2 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 shadow-[0_2px_12px_rgba(0,0,0,0.03)] transition-all duration-300 hover:ring-emerald-500/40 hover:bg-emerald-50/60 hover:text-emerald-700 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-emerald-500/10">
                                    <i data-lucide="{{ $badge['icon'] }}" class="h-4 w-4 text-slate-400 group-hover:text-emerald-500 transition-colors"></i>
                                    <span>{{ $badge['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Modern Stats Counters -->
                    <div class="grid grid-cols-2 gap-4 sm:gap-6">
                        <!-- Card 1 -->
                        <div class="group rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-[0_12px_36px_rgba(15,23,42,0.03)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_48px_rgba(16,185,129,0.06)] hover:border-emerald-500/20 relative overflow-hidden">
                            <div class="absolute -right-6 -top-6 h-12 w-12 rounded-full bg-emerald-500/5 blur-md group-hover:bg-emerald-500/10 transition-all duration-500"></div>
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/5 group-hover:bg-emerald-500 group-hover:text-white transition-all duration-300">
                                    <i data-lucide="clock" class="h-5 w-5"></i>
                                </div>
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-emerald-700 transition-colors">Automation Active</span>
                            </div>
                            <div class="mt-4">
                                <span class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 font-sans counter-value" data-target="24">0</span><span class="text-2xl sm:text-3xl font-bold tracking-tight text-emerald-600">/7</span>
                                <p class="mt-2 text-xs text-slate-500 leading-relaxed">Operasional non-stop 24 jam penuh.</p>
                            </div>
                        </div>

                        <!-- Card 2 -->
                        <div class="group rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-[0_12px_36px_rgba(15,23,42,0.03)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_48px_rgba(16,185,129,0.06)] hover:border-emerald-500/20 relative overflow-hidden">
                            <div class="absolute -right-6 -top-6 h-12 w-12 rounded-full bg-emerald-500/5 blur-md group-hover:bg-emerald-500/10 transition-all duration-500"></div>
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/5 group-hover:bg-emerald-500 group-hover:text-white transition-all duration-300">
                                    <i data-lucide="zap" class="h-5 w-5"></i>
                                </div>
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-emerald-700 transition-colors">Faster Response</span>
                            </div>
                            <div class="mt-4">
                                <span class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 font-sans counter-value" data-target="80">0</span><span class="text-2xl sm:text-3xl font-bold tracking-tight text-emerald-600">%</span>
                                <p class="mt-2 text-xs text-slate-500 leading-relaxed">Mengurangi delay respon chat.</p>
                            </div>
                        </div>

                        <!-- Card 3 -->
                        <div class="group rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-[0_12px_36px_rgba(15,23,42,0.03)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_48px_rgba(16,185,129,0.06)] hover:border-emerald-500/20 relative overflow-hidden">
                            <div class="absolute -right-6 -top-6 h-12 w-12 rounded-full bg-emerald-500/5 blur-md group-hover:bg-emerald-500/10 transition-all duration-500"></div>
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/5 group-hover:bg-emerald-500 group-hover:text-white transition-all duration-300">
                                    <i data-lucide="cpu" class="h-5 w-5"></i>
                                </div>
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-emerald-700 transition-colors">Workflow System</span>
                            </div>
                            <div class="mt-4">
                                <span class="text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900 font-sans">AI Powered</span>
                                <p class="mt-2 text-xs text-slate-500 leading-relaxed">Sistem cerdas berbasis kecerdasan buatan.</p>
                            </div>
                        </div>

                        <!-- Card 4 -->
                        <div class="group rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-[0_12px_36px_rgba(15,23,42,0.03)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_48px_rgba(16,185,129,0.06)] hover:border-emerald-500/20 relative overflow-hidden">
                            <div class="absolute -right-6 -top-6 h-12 w-12 rounded-full bg-emerald-500/5 blur-md group-hover:bg-emerald-500/10 transition-all duration-500"></div>
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/5 group-hover:bg-emerald-500 group-hover:text-white transition-all duration-300">
                                    <i data-lucide="layers" class="h-5 w-5"></i>
                                </div>
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-emerald-700 transition-colors">Platform Integrations</span>
                            </div>
                            <div class="mt-4">
                                <span class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 font-sans counter-value" data-target="10">0</span><span class="text-2xl sm:text-3xl font-bold tracking-tight text-emerald-600">+</span>
                                <p class="mt-2 text-xs text-slate-500 leading-relaxed">Terhubung ke seluruh saluran bisnis Anda.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Use Cases: Cocok Untuk -->
                    <div class="space-y-3 pt-2">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">Cocok Untuk</span>
                            <div class="h-px flex-1 bg-slate-200/80"></div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @php
                                $useCases = [
                                    ['label' => 'UMKM', 'icon' => 'store'],
                                    ['label' => 'Online Shop', 'icon' => 'shopping-bag'],
                                    ['label' => 'Kampus', 'icon' => 'graduation-cap'],
                                    ['label' => 'Sekolah', 'icon' => 'book-open'],
                                    ['label' => 'Agency', 'icon' => 'briefcase'],
                                    ['label' => 'Customer Service', 'icon' => 'users']
                                ];
                            @endphp
                            @foreach($useCases as $useCase)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3.5 py-1.5 text-xs font-medium text-slate-600 transition-all duration-300 hover:bg-emerald-500 hover:text-white hover:-translate-y-0.5 cursor-default">
                                    <i data-lucide="{{ $useCase['icon'] }}" class="h-3.5 w-3.5"></i>
                                    <span>{{ $useCase['label'] }}</span>
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <!-- New Mini Testimonial Quote Card -->
                    <div class="bg-white/60 backdrop-blur-md border border-slate-200/80 shadow-[0_12px_40px_rgba(0,0,0,0.03)] rounded-2xl p-5 mt-8 flex gap-4 items-start relative overflow-hidden transition-all duration-300 hover:shadow-[0_20px_50px_rgba(16,185,129,0.06)] hover:border-emerald-500/10">
                        <!-- Top corner tiny green highlight line -->
                        <div class="absolute top-0 left-0 w-1.5 h-full bg-gradient-to-b from-emerald-500 to-green-400"></div>
                        
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/10">
                            <i data-lucide="quote" class="h-5 w-5"></i>
                        </div>
                        <div class="space-y-2">
                            <p class="text-slate-600 text-xs sm:text-sm italic leading-relaxed">
                                "Automation membantu mempercepat respon customer dan mengurangi chat terlewat secara signifikan."
                            </p>
                            <div class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Client Review</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: Futuristic Dashboard & n8n Workflow Preview -->
                <div class="relative flex flex-col items-center justify-center lg:mt-0">
                    <!-- Micro Copy Overlay Label -->
                    <div class="absolute -top-6 right-6 z-10 hidden sm:flex items-center gap-2 rounded-full bg-slate-900 px-4 py-1.5 text-[10.5px] font-semibold uppercase tracking-[0.15em] text-[#a8f7b2] ring-1 ring-white/10 shadow-lg">
                        <i data-lucide="monitor" class="h-3.5 w-3.5"></i>
                        <span>Modern workflow system designed for fast-growing businesses</span>
                    </div>

                    <!-- Main Premium Dark-Transparent Card -->
                    <div class="w-full relative overflow-hidden rounded-[2.5rem] border border-white/[0.08] bg-[#071317] p-6 sm:p-8 shadow-2xl shadow-emerald-950/20 max-w-lg lg:max-w-xl">
                        <!-- Ambient glows -->
                        <div class="absolute -right-20 -bottom-20 h-48 w-48 rounded-full bg-emerald-500/10 blur-[80px] animate-glow-pulse"></div>
                        <div class="absolute -left-20 -top-20 h-48 w-48 rounded-full bg-emerald-600/10 blur-[80px] animate-glow-pulse" style="animation-delay: 2s"></div>

                        <!-- Floating particles -->
                        <div class="absolute top-1/4 left-1/3 h-2 w-2 rounded-full bg-emerald-400/30 blur-[1px] animate-pulse-particle"></div>
                        <div class="absolute bottom-1/3 right-1/4 h-3 w-3 rounded-full bg-emerald-500/20 blur-[2px] animate-pulse-particle" style="animation-delay: 2.5s;"></div>
                        <div class="absolute top-1/2 right-1/3 h-1.5 w-1.5 rounded-full bg-green-400/40 blur-[1px] animate-pulse-particle" style="animation-delay: 4s;"></div>

                        <!-- Top Browser Mockup -->
                        <div class="flex items-center justify-between pb-6 border-b border-white/[0.06] mb-6">
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-3 rounded-full bg-[#ff5f56]"></span>
                                <span class="h-3 w-3 rounded-full bg-[#ffbd2e]"></span>
                                <span class="h-3 w-3 rounded-full bg-[#27c93f]"></span>
                                <span class="ml-2 text-xs font-mono text-slate-500 tracking-wider">nexabot-flow-engine.v2</span>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-[10px] font-medium tracking-wider text-[#a8f7b2] uppercase">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                Live Engine
                            </span>
                        </div>

                        <!-- n8n Workflow Visualizer Container -->
                        <div class="space-y-8 relative">
                            <!-- SVG Animated Connecting Lines -->
                            <svg class="absolute inset-0 w-full h-full pointer-events-none hidden sm:block" xmlns="http://www.w3.org/2000/svg">
                                <!-- Webhook to AI Agent (Trigger line - double spark) -->
                                <path d="M 120,38 L 220,95" fill="none" stroke="rgba(16, 185, 129, 0.15)" stroke-width="2"/>
                                <path d="M 120,38 L 220,95" fill="none" stroke="#10b981" stroke-width="2" class="animate-svg-dash-fast"/>
                                <path d="M 120,38 L 220,95" fill="none" stroke="#34d399" stroke-width="2" class="animate-svg-dash-slow" style="animation-delay: 0.8s;"/>
                                
                                <!-- AI Agent to WhatsApp -->
                                <path d="M 330,105 L 140,210" fill="none" stroke="rgba(16, 185, 129, 0.15)" stroke-width="2"/>
                                <path d="M 330,105 L 140,210" fill="none" stroke="#10b981" stroke-width="2" class="animate-svg-dash" style="animation-delay: 1s"/>
                                
                                <!-- AI Agent to Google Sheets -->
                                <path d="M 330,120 L 370,210" fill="none" stroke="rgba(16, 185, 129, 0.15)" stroke-width="2"/>
                                <path d="M 330,120 L 370,210" fill="none" stroke="#10b981" stroke-width="2" class="animate-svg-dash-slow" style="animation-delay: 1.5s"/>
                            </svg>

                            <!-- Node Row 1: Trigger -->
                            <div class="flex justify-start relative z-10 animate-float-slow-1">
                                <div class="rounded-2xl border border-white/[0.08] bg-[#0b1b22]/90 p-4 shadow-xl max-w-[220px] flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-400">
                                        <i data-lucide="webhook" class="h-4.5 w-4.5"></i>
                                    </div>
                                    <div class="space-y-0.5">
                                        <p class="text-[9px] uppercase tracking-wider text-slate-500 font-bold">Trigger Node</p>
                                        <p class="text-xs font-semibold text-white">WhatsApp Webhook</p>
                                        <span class="inline-flex items-center gap-1 text-[8.5px] font-bold text-emerald-400 font-mono">
                                            <span class="h-1 w-1 rounded-full bg-emerald-400 animate-ping"></span>
                                            Connected
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Node Row 2: AI Processor -->
                            <div class="flex justify-end relative z-10 animate-float-slow-2" style="animation-delay: 1s;">
                                <div class="rounded-2xl border border-emerald-500/30 bg-[#0d262b]/95 p-4 shadow-xl max-w-[220px] flex items-center gap-3 ring-4 ring-emerald-500/5">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-white shadow-[0_0_15px_rgba(16,185,129,0.4)]">
                                        <i data-lucide="bot" class="h-5 w-5 animate-pulse"></i>
                                    </div>
                                    <div class="space-y-0.5">
                                        <p class="text-[9px] uppercase tracking-wider text-emerald-400 font-bold">AI Processor</p>
                                        <p class="text-xs font-semibold text-white">NexaBot AI Core</p>
                                        <span class="inline-flex items-center gap-1 text-[8.5px] font-bold text-emerald-400 font-mono animate-pulse">
                                            AI Processing
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Node Row 3: Action Nodes (Split Output) -->
                            <div class="grid grid-cols-2 gap-4 relative z-10 pt-2">
                                <!-- Action A: WhatsApp Response -->
                                <div class="rounded-2xl border border-white/[0.08] bg-[#0b1b22]/90 p-4 shadow-xl flex items-center gap-3 animate-float-slow-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#25D366]/10 text-[#25D366]">
                                        <i data-lucide="message-square" class="h-4.5 w-4.5"></i>
                                    </div>
                                    <div class="space-y-0.5">
                                        <p class="text-[9px] uppercase tracking-wider text-slate-500 font-bold">Action 01</p>
                                        <p class="text-xs font-semibold text-white">Auto Reply Sent</p>
                                        <span class="inline-flex items-center text-[8px] font-bold text-emerald-400/90 font-mono bg-emerald-500/10 px-1.5 py-0.5 rounded">
                                            Active
                                        </span>
                                    </div>
                                </div>

                                <!-- Action B: Google Sheet Update -->
                                <div class="rounded-2xl border border-white/[0.08] bg-[#0b1b22]/90 p-4 shadow-xl flex items-center gap-3 animate-float-slow-1" style="animation-delay: 2s;">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#107c41]/10 text-[#107c41]">
                                        <i data-lucide="database" class="h-4.5 w-4.5"></i>
                                    </div>
                                    <div class="space-y-0.5">
                                        <p class="text-[9px] uppercase tracking-wider text-slate-500 font-bold">Action 02</p>
                                        <p class="text-xs font-semibold text-white">GSheet Logging</p>
                                        <span class="inline-flex items-center text-[8px] font-bold text-sky-400 font-mono bg-sky-500/10 px-1.5 py-0.5 rounded">
                                            Live Sync
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Real-time Live Actions Terminal Widget -->
                        <div class="mt-6 rounded-2xl bg-black/40 border border-white/[0.04] p-4 font-mono text-[11px] text-slate-400 space-y-2">
                            <div class="flex justify-between items-center text-emerald-400">
                                <span class="flex items-center gap-1.5 font-bold uppercase tracking-wider">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                    System Active
                                </span>
                                <span class="font-bold">100% SUCCESS RATE</span>
                            </div>
                            <div class="space-y-1.5 border-t border-white/[0.04] pt-2">
                                <div class="flex items-center gap-2 text-slate-300">
                                    <span class="text-emerald-500">✔</span>
                                    <span>[07:06:12] Trigger: Incoming message from +62896***</span>
                                </div>
                                <div class="flex items-center gap-2 text-slate-300">
                                    <span class="text-emerald-500">✔</span>
                                    <span>[07:06:13] AI Processing: Classifier intent -> order_inquiry</span>
                                </div>
                                <div class="flex items-center gap-2 text-slate-500">
                                    <span class="text-slate-600">➔</span>
                                    <span>[07:06:14] Action: Auto reply sent & Google Sheet synced</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Floating WhatsApp Chat Preview Overlay -->
                    <div class="absolute bottom-[-20px] left-[-20px] sm:left-[-32px] z-20 rounded-2xl bg-white p-4 shadow-2xl border border-slate-200/80 max-w-[240px] animate-float-slow-3">
                        <div class="flex items-center gap-2 pb-2 mb-2 border-b border-slate-100">
                            <span class="h-2 w-2 rounded-full bg-[#25D366] animate-pulse"></span>
                            <span class="text-[11px] font-bold text-slate-800">WhatsApp Automation</span>
                        </div>
                        <div class="space-y-2">
                            <div class="rounded-xl rounded-tl-none bg-slate-100 p-2.5 text-[10px] text-slate-700 leading-normal">
                                Berapa harga paket Pro NexaBot AI?
                            </div>
                            <div class="rounded-xl rounded-tr-none bg-emerald-500 p-2.5 text-[10px] text-white leading-normal">
                                Paket Pro hanya Rp149rb/bulan kak! Lengkap dengan follow up otomatis & custom workflow.
                            </div>
                        </div>
                    </div>

                    <!-- Orbiting Integration Floating Badges -->
                    <div class="absolute -top-12 -left-12 h-11 w-11 rounded-full bg-[#0061ff]/10 border border-[#0061ff]/20 flex items-center justify-center shadow-lg animate-float-slow-1 z-0">
                        <i data-lucide="share-2" class="h-4.5 w-4.5 text-[#0061ff]"></i>
                    </div>
                    <div class="absolute top-1/2 -right-8 h-10 w-10 rounded-full bg-[#ea4335]/10 border border-[#ea4335]/20 flex items-center justify-center shadow-lg animate-float-slow-2 z-0">
                        <i data-lucide="mail" class="h-4 w-4 text-[#ea4335]"></i>
                    </div>
                </div>
            </div>

            <!-- Integration Proof Section -->
            <div class="mt-20 pt-10 border-t border-slate-200/60">
                <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="space-y-1 text-center md:text-left">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">Integration Ecosystem</p>
                        <p class="text-xs text-slate-500 leading-relaxed">Integrated with modern automation tools & powered by AI workflow engine</p>
                    </div>
                    
                    <!-- Monochrome Integration Icons Row -->
                    <div class="flex flex-wrap justify-center items-center gap-6 sm:gap-8">
                        <!-- WhatsApp -->
                        <div class="group flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-default">
                            <i data-lucide="message-circle" class="h-5 w-5 text-slate-800 group-hover:text-[#25D366] transition-colors"></i>
                            <span class="text-xs font-bold text-slate-800 tracking-wider">WhatsApp</span>
                        </div>
                        
                        <!-- Google Sheets -->
                        <div class="group flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-default">
                            <i data-lucide="sheet" class="h-5 w-5 text-slate-800 group-hover:text-[#107c41] transition-colors"></i>
                            <span class="text-xs font-bold text-slate-800 tracking-wider">GSheets</span>
                        </div>
                        
                        <!-- OpenAI -->
                        <div class="group flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-default">
                            <i data-lucide="cpu" class="h-5 w-5 text-slate-800 group-hover:text-[#10a37f] transition-colors"></i>
                            <span class="text-xs font-bold text-slate-800 tracking-wider">OpenAI</span>
                        </div>
                        
                        <!-- n8n -->
                        <div class="group flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-default">
                            <i data-lucide="git-merge" class="h-5 w-5 text-slate-800 group-hover:text-[#FF6C37] transition-colors"></i>
                            <span class="text-xs font-bold text-slate-800 tracking-wider">n8n</span>
                        </div>
                        
                        <!-- Gmail -->
                        <div class="group flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-default">
                            <i data-lucide="mail" class="h-5 w-5 text-slate-800 group-hover:text-[#ea4335] transition-colors"></i>
                            <span class="text-xs font-bold text-slate-800 tracking-wider">Gmail</span>
                        </div>
                    </div>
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

        </section>

        <!-- Interactive Demo Preview Section -->
        <section class="my-24 lg:my-32 relative reveal-on-scroll" id="interactive-demo-preview">
            <!-- Subtle background glows -->
            <div class="absolute -left-20 top-1/4 h-80 w-80 rounded-full glow-spot-green pointer-events-none"></div>
            <div class="absolute -right-20 bottom-1/4 h-96 w-96 rounded-full glow-spot-green pointer-events-none"></div>

            <div class="grid gap-12 lg:grid-cols-[1fr_1.1fr] lg:items-center lg:gap-16">
                <!-- LEFT COLUMN: Content & Interactive CTA -->
                <div class="space-y-6 lg:max-w-xl">
                    <!-- Micro copy badge -->
                    <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-4 py-1.5 text-xs font-semibold tracking-wider text-emerald-700 ring-1 ring-emerald-500/10 uppercase">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span>Interactive Product Showcase</span>
                    </div>

                    <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-[#0f172a] leading-tight">
                        Lihat Simulasi Cara Kerja <span class="bg-gradient-to-r from-emerald-600 to-green-500 bg-clip-text text-transparent">NexaBot AI</span>
                    </h2>
                    
                    <p class="text-slate-600 text-sm sm:text-base leading-relaxed">
                        Lihat bagaimana AI chatbot dan workflow automation bekerja secara otomatis untuk membantu operasional bisnis Anda. Coba langsung simulator interaktif kami untuk melihat kecepatan respon dan integrasi database secara real-time.
                    </p>

                    <!-- Premium Decorated CTA Button Showcase -->
                    <div class="pt-2">
                        <div class="relative inline-block group">
                            <!-- Glowing outer background blur -->
                            <div class="absolute -inset-1 rounded-full bg-gradient-to-r from-emerald-600 to-green-500 opacity-70 blur-md group-hover:opacity-100 transition duration-1000 group-hover:duration-200 animate-pulse"></div>
                            
                            <!-- Main Button -->
                            <a href="/demo" class="relative inline-flex items-center gap-3 rounded-full bg-gradient-to-r from-emerald-600 to-green-500 px-8 py-4.5 text-sm sm:text-base font-bold text-white shadow-xl transition-all duration-300 hover:scale-[1.03] hover:shadow-emerald-500/25">
                                <i data-lucide="play" class="h-4.5 w-4.5 fill-current"></i>
                                <span>Coba Simulasi Workflow</span>
                                <i data-lucide="arrow-right" class="h-5 w-5 transition-transform duration-300 group-hover:translate-x-1.5"></i>
                            </a>
                        </div>
                        
                        <!-- Mini Explanation & Badge -->
                        <div class="flex items-center gap-3 mt-4 flex-wrap">
                            <span class="inline-flex items-center gap-1 rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600 uppercase tracking-wider ring-1 ring-slate-200">
                                Sandbox Mode
                            </span>
                            <p class="text-xs text-slate-400 flex items-center gap-1">
                                <i data-lucide="info" class="h-3.5 w-3.5"></i>
                                <span>Membuka simulator sandbox interaktif. Tanpa pendaftaran.</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: Futuristic Mockup Preview -->
                <div class="relative flex flex-col items-center justify-center lg:mt-0">
                    <!-- Subtle background glows inside card canvas -->
                    <div class="absolute -right-16 -bottom-16 h-64 w-64 rounded-full bg-emerald-500/10 blur-[80px] animate-glow-pulse"></div>
                    <div class="absolute -left-16 -top-16 h-64 w-64 rounded-full bg-emerald-600/10 blur-[80px] animate-glow-pulse" style="animation-delay: 2s"></div>

                    <!-- Floating Particles -->
                    <div class="absolute top-1/4 left-1/3 h-2 w-2 rounded-full bg-emerald-400/30 blur-[1px] animate-pulse-particle"></div>
                    <div class="absolute bottom-1/3 right-1/4 h-3 w-3 rounded-full bg-emerald-500/20 blur-[2px] animate-pulse-particle" style="animation-delay: 2.5s;"></div>

                    <!-- Main Card -->
                    <div class="w-full relative overflow-hidden rounded-[2.5rem] border border-white/[0.08] bg-[#071317] p-6 sm:p-8 shadow-2xl shadow-emerald-950/20 max-w-lg lg:max-w-xl">
                        <!-- Top Browser Mockup Header -->
                        <div class="flex items-center justify-between pb-6 border-b border-white/[0.06] mb-6">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full bg-[#ff5f56]"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-[#ffbd2e]"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-[#27c93f]"></span>
                                <span class="ml-2 text-[10px] font-mono text-slate-500 tracking-wider">nexabot-sandbox-preview</span>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-[10px] font-medium tracking-wider text-[#a8f7b2] uppercase">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                Live Workflow
                            </span>
                        </div>

                        <!-- n8n Workflow visualizer inside demo preview -->
                        <div class="space-y-8 relative">
                            <!-- SVG lines linking nodes -->
                            <svg class="absolute inset-0 w-full h-full pointer-events-none hidden sm:block" xmlns="http://www.w3.org/2000/svg">
                                <path d="M 120,38 L 220,95" fill="none" stroke="rgba(16, 185, 129, 0.15)" stroke-width="2"/>
                                <path d="M 120,38 L 220,95" fill="none" stroke="#10b981" stroke-width="2" class="animate-svg-dash-fast"/>

                                <path d="M 330,105 L 140,210" fill="none" stroke="rgba(16, 185, 129, 0.15)" stroke-width="2"/>
                                <path d="M 330,105 L 140,210" fill="none" stroke="#10b981" stroke-width="2" class="animate-svg-dash" style="animation-delay: 0.5s;"/>

                                <path d="M 330,120 L 370,210" fill="none" stroke="rgba(16, 185, 129, 0.15)" stroke-width="2"/>
                                <path d="M 330,120 L 370,210" fill="none" stroke="#10b981" stroke-width="2" class="animate-svg-dash-slow" style="animation-delay: 1.2s;"/>
                            </svg>

                            <!-- Node Row 1: Chat Trigger -->
                            <div class="flex justify-start relative z-10 animate-float-slow-1">
                                <div class="rounded-2xl border border-white/[0.08] bg-[#0b1b22]/90 p-4 shadow-xl max-w-[210px] flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-400">
                                        <i data-lucide="message-square" class="h-5 w-5"></i>
                                    </div>
                                    <div>
                                        <p class="text-[9px] uppercase tracking-wider text-slate-500 font-bold">Trigger</p>
                                        <p class="text-xs font-semibold text-white">"Mau daftar paket Pro"</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Node Row 2: AI Core brain -->
                            <div class="flex justify-end relative z-10 animate-float-slow-2" style="animation-delay: 1s;">
                                <div class="rounded-2xl border border-emerald-500/30 bg-[#0d262b]/95 p-4 shadow-xl max-w-[210px] flex items-center gap-3 ring-4 ring-emerald-500/5">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-white shadow-[0_0_15px_rgba(16,185,129,0.4)]">
                                        <i data-lucide="bot" class="h-5 w-5 animate-pulse"></i>
                                    </div>
                                    <div>
                                        <p class="text-[9px] uppercase tracking-wider text-emerald-400 font-bold">AI Core</p>
                                        <p class="text-xs font-semibold text-white">Classifier & Router</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Node Row 3: Action Nodes -->
                            <div class="grid grid-cols-2 gap-4 relative z-10 pt-2">
                                <!-- Action A: Auto Response -->
                                <div class="rounded-2xl border border-white/[0.08] bg-[#0b1b22]/90 p-4 shadow-xl flex items-center gap-3 animate-float-slow-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#25D366]/10 text-[#25D366]">
                                        <i data-lucide="check" class="h-5 w-5"></i>
                                    </div>
                                    <div>
                                        <p class="text-[9px] uppercase tracking-wider text-slate-500 font-bold">Action 01</p>
                                        <p class="text-xs font-semibold text-white">Link Invoice Sent</p>
                                    </div>
                                </div>

                                <!-- Action B: CRM Update -->
                                <div class="rounded-2xl border border-white/[0.08] bg-[#0b1b22]/90 p-4 shadow-xl flex items-center gap-3 animate-float-slow-1" style="animation-delay: 2s;">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#107c41]/10 text-[#107c41]">
                                        <i data-lucide="database" class="h-4.5 w-4.5"></i>
                                    </div>
                                    <div>
                                        <p class="text-[9px] uppercase tracking-wider text-slate-500 font-bold">Action 02</p>
                                        <p class="text-xs font-semibold text-white">GSheet Saved</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Live simulation stats bar -->
                        <div class="mt-6 flex items-center justify-between border-t border-white/[0.06] pt-4 text-slate-500 text-[10px]">
                            <span class="flex items-center gap-1.5 font-bold uppercase tracking-wider text-[#a8f7b2]">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                simulation engine active
                            </span>
                            <span>latency: 12ms</span>
                        </div>
                    </div>

                    <!-- Orbiting badges -->
                    <div class="absolute -top-10 -left-10 h-10 w-10 rounded-full bg-[#25D366]/10 border border-[#25D366]/20 flex items-center justify-center shadow-lg animate-float-slow-1">
                        <i data-lucide="message-square" class="h-4.5 w-4.5 text-[#25D366]"></i>
                    </div>
                    <div class="absolute top-1/2 -right-6 h-9 w-9 rounded-full bg-[#107c41]/10 border border-[#107c41]/20 flex items-center justify-center shadow-lg animate-float-slow-2">
                        <i data-lucide="sheet" class="h-4 w-4 text-[#107c41]"></i>
                    </div>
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
                                    <p class="mt-4 text-2xl font-semibold tracking-tight text-[#0f172a]">
                                        {{ $plan['price'] }}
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
                                    <svg class="h-4 w-4 shrink-0 transition-transform duration-300 group-hover:translate-x-1"
                                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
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

            // Initialize Lucide Icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Stats Count-Up Animation System
            const counterObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const target = entry.target;
                        const targetValue = parseFloat(target.getAttribute('data-target'));
                        const duration = 2000; // 2 seconds
                        const startTime = performance.now();

                        const animate = (currentTime) => {
                            const elapsedTime = currentTime - startTime;
                            const progress = Math.min(elapsedTime / duration, 1);
                            
                            // Easing function (easeOutQuad)
                            const easeProgress = progress * (2 - progress);
                            
                            let currentValue;
                            if (targetValue % 1 === 0) {
                                currentValue = Math.floor(easeProgress * targetValue);
                            } else {
                                currentValue = (easeProgress * targetValue).toFixed(1);
                            }
                            
                            target.innerText = currentValue;

                            if (progress < 1) {
                                requestAnimationFrame(animate);
                            } else {
                                target.innerText = targetValue;
                            }
                        };
                        
                        requestAnimationFrame(animate);
                        observer.unobserve(target);
                    }
                });
            }, {
                threshold: 0.2
            });

            document.querySelectorAll('.counter-value').forEach(el => {
                counterObserver.observe(el);
            });
        });
    </script>
</body>

</html>