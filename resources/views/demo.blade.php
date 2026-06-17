<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Demo Fitur NexaBot AI</title>
    <meta name="description"
        content="Coba simulasi fitur NexaBot untuk WhatsApp automation, CRM, AI assistant, follow up, broadcast, analytics, dan live monitoring dalam satu dashboard." />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap"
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
            background: #f8fafc;
            color: #0f172a;
            font-family: 'Inter', sans-serif;
            scroll-behavior: smooth;
        }

        .font-poppins {
            font-family: 'Poppins', sans-serif;
        }

        .grid-overlay {
            background-image: radial-gradient(rgba(22, 163, 74, 0.05) 1px, transparent 1px);
            background-size: 24px 24px;
        }

        .glow-spot {
            position: absolute;
            border-radius: 9999px;
            filter: blur(120px);
            background: radial-gradient(circle, rgba(34, 197, 94, 0.11) 0%, rgba(22, 163, 74, 0.01) 68%);
            pointer-events: none;
        }

        .feature-card.active {
            border-color: rgba(22, 163, 74, 0.55);
            background: #f0fdf4;
            box-shadow: 0 22px 60px rgba(22, 163, 74, 0.12);
            transform: translateY(-2px);
        }

        .chat-bubble-incoming {
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #f1f5f9;
            border-radius: 18px;
            border-top-left-radius: 4px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }

        .chat-bubble-outgoing {
            background: #16a34a;
            color: #ffffff;
            border-radius: 18px;
            border-top-right-radius: 4px;
            box-shadow: 0 3px 10px rgba(22, 163, 74, 0.15);
        }

        .chat-bubble-system {
            background: #f0fdf4;
            border: 1px solid #dcfce7;
            color: #15803d;
            border-radius: 14px;
        }

        .panel-fade {
            transition: opacity 0.22s ease, transform 0.22s ease;
        }

        .panel-fade.is-changing {
            opacity: 0;
            transform: translateY(8px);
        }

        @keyframes pulseActive {
            0%, 100% {
                opacity: 0.55;
                transform: scale(1);
            }

            50% {
                opacity: 1;
                transform: scale(1.22);
            }
        }

        .pulse-dot {
            animation: pulseActive 2s ease-in-out infinite;
        }
    </style>
</head>

<body class="relative min-h-screen grid-overlay">
    <div class="glow-spot left-[-12%] top-[-12%] h-[560px] w-[560px]"></div>
    <div class="glow-spot right-[-16%] top-[24%] h-[680px] w-[680px]"></div>
    <div class="glow-spot bottom-[-16%] left-[18%] h-[560px] w-[560px]"></div>

    <header class="sticky top-0 z-50 w-full border-b border-slate-200/80 bg-white/80 backdrop-blur-xl">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
            <a href="/" class="flex items-center gap-3 group">
                <div
                    class="flex h-9 w-9 items-center justify-center rounded-full border border-[#dcfce7] bg-[#f0fdf4] transition group-hover:border-[#16a34a]/40">
                    <img src="{{ asset('landing_page/image/logo/logo_title.png') }}" alt="NexaBot Logo"
                        class="h-6 w-auto" />
                </div>
                <span class="font-poppins text-lg font-bold tracking-tight text-[#0f172a]">NexaBot <span
                        class="text-[#16a34a]">AI</span></span>
            </a>
            <div class="flex items-center gap-4">
                <a href="/"
                    class="hidden text-xs font-bold uppercase tracking-[1.5px] text-slate-500 transition hover:text-[#16a34a] sm:inline-flex">
                    Kembali ke Home
                </a>
                <a href="{{ route('login') }}"
                    class="inline-flex items-center gap-2 rounded-full bg-[#16a34a] px-5 py-2.5 text-xs font-semibold uppercase tracking-[1.5px] text-white shadow-md shadow-[#16a34a]/15 transition hover:bg-[#22c55e]">
                    <span>Masuk Dashboard</span>
                </a>
            </div>
        </div>
    </header>

    <main class="relative z-10 mx-auto max-w-7xl space-y-12 px-6 py-12">
        <section class="grid gap-10 lg:grid-cols-[1.05fr_0.95fr] lg:items-center">
            <div class="space-y-6">
                <div
                    class="inline-flex items-center gap-2 rounded-full border border-[#dcfce7] bg-[#f0fdf4] px-4 py-1.5 text-xs font-bold uppercase tracking-[0.18em] text-[#16a34a]">
                    <span class="relative flex h-2 w-2">
                        <span
                            class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                    </span>
                    Live Feature Simulation
                </div>

                <h1 class="font-poppins text-4xl font-semibold leading-tight tracking-tight text-[#0f172a] sm:text-5xl lg:text-6xl">
                    Coba Fitur NexaBot dari
                    <span class="bg-gradient-to-r from-[#16a34a] to-[#22c55e] bg-clip-text text-transparent">Satu Dashboard</span>
                </h1>

                <p class="max-w-2xl text-base leading-8 text-slate-600 sm:text-lg">
                    NexaBot adalah platform mandiri untuk WhatsApp Automation, CRM, AI Assistant, Follow Up, Broadcast,
                    Analytics, dan Live Monitoring. Semua simulasi berjalan langsung dari dashboard NexaBot.
                </p>

                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="#playground-section"
                        class="inline-flex items-center gap-2 rounded-full bg-[#16a34a] px-7 py-3.5 text-xs font-semibold uppercase tracking-[0.18em] text-white shadow-lg shadow-[#16a34a]/20 transition hover:bg-[#22c55e]">
                        <span>Mulai Demo</span>
                        <i data-lucide="arrow-down" class="h-4 w-4"></i>
                    </a>
                    <a href="https://wa.me/628132024295?text=Halo%20NexaBot%20AI%20-%20Saya%20tertarik%20dengan%20fitur%20NexaBot%20dari%20halaman%20demo"
                        target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-7 py-3.5 text-xs font-semibold uppercase tracking-[0.18em] text-slate-700 transition hover:border-[#16a34a]/30 hover:text-[#16a34a]">
                        <i data-lucide="message-square" class="h-4 w-4"></i>
                        <span>Jadwalkan Demo</span>
                    </a>
                </div>
            </div>

            <div class="rounded-[2rem] border border-[#dcfce7] bg-white p-6 shadow-[0_24px_80px_rgba(15,23,42,0.08)]">
                <div class="mb-5 flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#16a34a]">Dashboard NexaBot</p>
                        <p class="mt-1 text-sm text-slate-500">All-in-one business automation</p>
                    </div>
                    <span
                        class="rounded-full bg-[#f0fdf4] px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-[#16a34a]">Online</span>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    @php
                        $heroModules = [
                            ['icon' => 'bot', 'label' => 'AI Chatbot'],
                            ['icon' => 'kanban', 'label' => 'Leads CRM'],
                            ['icon' => 'sparkles', 'label' => 'AI Assistant'],
                            ['icon' => 'bar-chart-3', 'label' => 'Analytics'],
                            ['icon' => 'radio', 'label' => 'Live Monitoring'],
                            ['icon' => 'send', 'label' => 'Broadcast'],
                        ];
                    @endphp
                    @foreach ($heroModules as $module)
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <div class="flex items-center gap-3">
                                <span
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-[#f0fdf4] text-[#16a34a]">
                                    <i data-lucide="{{ $module['icon'] }}" class="h-4.5 w-4.5"></i>
                                </span>
                                <span class="text-sm font-semibold text-slate-800">{{ $module['label'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="playground-section" class="scroll-mt-24 space-y-8">
            <div class="text-center">
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-[#16a34a]">Pilih Simulasi Fitur</p>
                <h2 class="mt-3 font-poppins text-3xl font-semibold tracking-tight text-[#0f172a]">Coba langsung fitur-fitur NexaBot secara interaktif.</h2>
            </div>

            <div id="feature-selector" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <!-- Feature cards injected by JavaScript -->
            </div>

            <div class="grid gap-8 lg:grid-cols-[0.82fr_1.18fr]">
                <div class="flex flex-col items-center">
                    <div
                        class="flex h-[610px] w-full max-w-[350px] flex-col overflow-hidden rounded-[3rem] border-[10px] border-slate-200 border-b-[14px] border-t-[14px] bg-white shadow-xl">
                        <div class="relative flex h-full flex-col overflow-hidden bg-slate-50 pt-5">
                            <div
                                class="absolute left-1/2 top-0 z-40 flex h-5 w-32 -translate-x-1/2 items-center justify-center rounded-b-2xl bg-slate-200">
                                <span class="h-1 w-12 rounded-full bg-slate-300"></span>
                            </div>

                            <div class="flex items-center justify-between border-b border-slate-100 bg-white px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="relative">
                                        <div
                                            class="flex h-9 w-9 items-center justify-center rounded-full border border-[#dcfce7] bg-[#f0fdf4] text-xs font-bold text-[#16a34a]">
                                            NB
                                        </div>
                                        <span
                                            class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full border-2 border-white bg-emerald-500"></span>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold leading-tight text-slate-800">NexaBot AI</p>
                                        <p class="flex items-center gap-1 text-[9px] font-medium text-[#16a34a]">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 pulse-dot"></span>
                                            online
                                        </p>
                                    </div>
                                </div>
                                <div class="flex gap-3.5 text-slate-400">
                                    <i data-lucide="phone" class="h-3.5 w-3.5"></i>
                                    <i data-lucide="video" class="h-3.5 w-3.5"></i>
                                </div>
                            </div>

                            <div id="chat-messages" class="panel-fade flex-1 space-y-4 overflow-y-auto p-4 text-xs"></div>

                            <div id="typing-indicator"
                                class="mx-4 mb-2 hidden shrink-0 items-center gap-2 rounded-xl border border-slate-100 bg-white px-4 py-2 text-[10px] italic text-slate-500 shadow-sm">
                                <div class="flex gap-1">
                                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-[#16a34a]"></span>
                                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-[#16a34a]"
                                        style="animation-delay: 0.1s"></span>
                                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-[#16a34a]"
                                        style="animation-delay: 0.2s"></span>
                                </div>
                                <span>NexaBot sedang memproses...</span>
                            </div>

                            <div class="flex shrink-0 items-center gap-2 border-t border-slate-100 bg-white p-3">
                                <div class="flex flex-1 items-center justify-between rounded-full bg-slate-50 px-4 py-2 text-[11px] text-slate-400">
                                    <span>Tulis pesan balasan...</span>
                                    <i data-lucide="smile" class="h-3.5 w-3.5"></i>
                                </div>
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#16a34a] text-white">
                                    <i data-lucide="send" class="h-3.5 w-3.5"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="rounded-[2rem] border border-[#dcfce7] bg-white p-6 shadow-sm">
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <p id="demo-kicker" class="text-xs font-bold uppercase tracking-[0.18em] text-[#16a34a]">AI Chatbot</p>
                                <h3 id="demo-title" class="mt-1 font-poppins text-2xl font-semibold text-slate-800">AI Chatbot</h3>
                            </div>
                            <span id="demo-badge"
                                class="rounded-full bg-[#f0fdf4] px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-[#16a34a]">Running</span>
                        </div>
                        <p id="demo-description" class="text-sm leading-7 text-slate-600"></p>
                        <div id="visual-panel" class="panel-fade mt-6"></div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="rounded-2xl border border-[#dcfce7] bg-white p-5">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Chat Hari Ini</span>
                                <i data-lucide="message-circle" class="h-4 w-4 text-[#16a34a]"></i>
                            </div>
                            <p id="stat-chat" class="mt-3 text-2xl font-bold text-slate-800">128</p>
                        </div>
                        <div class="rounded-2xl border border-[#dcfce7] bg-white p-5">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Leads Baru</span>
                                <i data-lucide="target" class="h-4 w-4 text-[#16a34a]"></i>
                            </div>
                            <p id="stat-leads" class="mt-3 text-2xl font-bold text-slate-800">36</p>
                        </div>
                        <div class="rounded-2xl border border-[#dcfce7] bg-white p-5">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Automation</span>
                                <i data-lucide="workflow" class="h-4 w-4 text-[#16a34a]"></i>
                            </div>
                            <p id="stat-automation" class="mt-3 text-2xl font-bold text-slate-800">12</p>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#dcfce7] bg-white p-5 shadow-sm">
                        <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-[#16a34a] pulse-dot"></span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">nexabot-dashboard-engine</span>
                            </div>
                            <span class="rounded bg-[#f0fdf4] px-2 py-0.5 font-mono text-[9px] text-[#16a34a]">ONLINE</span>
                        </div>
                        <div id="activity-feed" class="h-[170px] space-y-2 overflow-y-auto pr-1 font-mono text-xs text-slate-600"></div>
                    </div>
                </div>
            </div>
        </section>

        <section
            class="relative overflow-hidden rounded-[2.5rem] border border-[#dcfce7] bg-gradient-to-br from-[#f0fdf4] to-white p-8 text-center shadow-sm sm:p-12">
            <div class="relative z-10 mx-auto max-w-2xl space-y-5">
                <h3 class="font-poppins text-3xl font-semibold text-slate-800 sm:text-4xl">Siap Mencoba NexaBot di Bisnis Anda?</h3>
                <p class="text-sm leading-7 text-slate-600 sm:text-base">
                    Kelola WhatsApp Automation, CRM, AI Assistant, Follow Up, Broadcast, Analytics, dan Monitoring dalam
                    satu dashboard yang siap dipakai.
                </p>
                <div class="flex flex-wrap justify-center gap-4 pt-3">
                    <a href="{{ route('register') }}"
                        class="inline-flex items-center gap-2 rounded-full bg-[#16a34a] px-8 py-4 text-xs font-semibold uppercase tracking-[0.18em] text-white shadow-md shadow-[#16a34a]/15 transition hover:bg-[#22c55e]">
                        <i data-lucide="zap" class="h-5 w-5"></i>
                        <span>Mulai Sekarang</span>
                    </a>
                    <a href="https://wa.me/628132024295?text=Halo%20NexaBot%20AI%20-%20Saya%20ingin%20menjadwalkan%20demo"
                        target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-8 py-4 text-xs font-semibold uppercase tracking-[0.18em] text-slate-700 transition hover:border-[#16a34a]/30 hover:text-[#16a34a]">
                        <i data-lucide="message-circle" class="h-4 w-4"></i>
                        <span>Jadwalkan Demo</span>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="mt-16 border-t border-slate-200/70 bg-white/85 backdrop-blur-xl">
        <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:grid-cols-[1.25fr_0.9fr_0.9fr_1fr]">
            <div>
                <a href="/" class="inline-flex items-center gap-3">
                    <span
                        class="flex h-10 w-10 items-center justify-center rounded-2xl bg-[#16a34a] shadow-[0_10px_30px_rgba(22,163,74,0.18)]">
                        <img src="{{ asset('landing_page/image/logo/logo.png') }}" alt="NexaBot AI"
                            class="h-6 w-auto brightness-0 invert" />
                    </span>
                    <span class="font-poppins text-lg font-bold text-slate-900">NexaBot AI</span>
                </a>
                <p class="mt-4 max-w-sm text-sm leading-7 text-slate-600">
                    Platform AI WhatsApp Automation untuk mengelola chatbot, CRM, follow up, broadcast, analytics, dan
                    live monitoring dalam satu dashboard.
                </p>
            </div>

            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Fitur</p>
                <div class="mt-4 space-y-3 text-sm text-slate-600">
                    <p>AI Chatbot</p>
                    <p>Leads CRM</p>
                    <p>AI Lead Assistant</p>
                    <p>Live Monitoring</p>
                </div>
            </div>

            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Platform</p>
                <div class="mt-4 space-y-3 text-sm text-slate-600">
                    <p>WhatsApp Automation</p>
                    <p>AI Follow Up</p>
                    <p>Broadcast WhatsApp</p>
                    <p>Analytics Dashboard</p>
                </div>
            </div>

            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Mulai</p>
                <p class="mt-4 text-sm leading-7 text-slate-600">
                    Siap melihat NexaBot bekerja untuk bisnis Anda?
                </p>
                <div class="mt-5 flex flex-col gap-3">
                    <a href="{{ route('register') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-full bg-[#16a34a] px-5 py-3 text-xs font-semibold uppercase tracking-[0.16em] text-white transition hover:bg-[#22c55e]">
                        <i data-lucide="zap" class="h-4 w-4"></i>
                        <span>Mulai Sekarang</span>
                    </a>
                    <a href="https://wa.me/628132024295?text=Halo%20NexaBot%20AI%20-%20Saya%20ingin%20menjadwalkan%20demo"
                        target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-2 rounded-full border border-slate-200 bg-white px-5 py-3 text-xs font-semibold uppercase tracking-[0.16em] text-slate-700 transition hover:border-[#16a34a]/40 hover:text-[#16a34a]">
                        <i data-lucide="message-circle" class="h-4 w-4"></i>
                        <span>Jadwalkan Demo</span>
                    </a>
                </div>
            </div>
        </div>
        <div class="border-t border-slate-200/70 px-6 py-5 text-center text-xs text-slate-500">
            <p>&copy; 2026 NexaBot AI. All-in-One Business Automation Platform.</p>
        </div>
    </footer>

    <script>
        const simulations = {
            chatbot: {
                icon: 'bot',
                label: 'AI Chatbot',
                description: 'AI menjawab pertanyaan pelanggan secara otomatis melalui WhatsApp.',
                stats: { chat: '128', leads: '36', automation: '12' },
                messages: [
                    { sender: 'customer', text: 'Halo, apakah produk masih tersedia?' },
                    { sender: 'ai', text: 'Halo kak, produk masih tersedia. Mau saya bantu cek varian atau paket yang paling sesuai?' },
                    { sender: 'system', text: 'AI Chatbot membalas otomatis dari dashboard NexaBot.' }
                ],
                visual: `
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-2xl bg-[#f0fdf4] p-5">
                            <p class="text-xs font-bold uppercase tracking-wider text-[#16a34a]">Intent</p>
                            <p class="mt-2 text-lg font-semibold text-slate-800">Product Availability</p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-5">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Response Time</p>
                            <p class="mt-2 text-lg font-semibold text-slate-800">0.8s</p>
                        </div>
                    </div>
                `,
                logs: [
                    'TRIGGER: Pesan WhatsApp masuk dari customer',
                    'AI_CORE: Intent terdeteksi sebagai pertanyaan stok produk',
                    'ACTION: Balasan otomatis dikirim ke WhatsApp',
                    'STATUS: AI Chatbot selesai memproses percakapan'
                ]
            },
            followup: {
                icon: 'refresh-cw',
                label: 'AI Follow Up',
                description: 'Sistem mengirim follow up otomatis sesuai jadwal ketika customer belum merespon.',
                stats: { chat: '96', leads: '28', automation: '18' },
                messages: [
                    { sender: 'customer', text: 'Saya pertimbangkan dulu ya kak.' },
                    { sender: 'system', text: 'Customer belum merespon selama 1 jam. Follow up otomatis dijadwalkan.' },
                    { sender: 'ai', text: 'Halo kak, saya bantu follow up. Apakah masih tertarik dengan paket NexaBot hari ini?' }
                ],
                visual: `
                    <div class="space-y-3">
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 p-4">
                            <span class="text-sm font-semibold text-slate-700">Customer belum merespon</span>
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">Waiting</span>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-[#f0fdf4] p-4">
                            <span class="text-sm font-semibold text-slate-700">Follow up otomatis</span>
                            <span class="rounded-full bg-[#16a34a] px-3 py-1 text-xs font-bold text-white">Scheduled</span>
                        </div>
                    </div>
                `,
                logs: [
                    'SCHEDULER: Customer belum membalas setelah durasi yang ditentukan',
                    'FOLLOW_UP: Template follow up dipilih otomatis',
                    'ACTION: Follow up WhatsApp dikirim sesuai jadwal',
                    'STATUS: Follow up tercatat di dashboard NexaBot'
                ]
            },
            broadcast: {
                icon: 'megaphone',
                label: 'Broadcast WhatsApp',
                description: 'Kirim pesan massal ke pelanggan dan pantau progres pengiriman dari dashboard.',
                stats: { chat: '214', leads: '42', automation: '24' },
                messages: [
                    { sender: 'system', text: 'Campaign broadcast promo akhir bulan dibuat.' },
                    { sender: 'ai', text: 'Broadcast dikirim ke 1.250 target. Progress pengiriman sedang berjalan.' },
                    { sender: 'system', text: 'Terkirim 1.184, gagal 16, progress 96%.' }
                ],
                visual: `
                    <div class="space-y-5">
                        <div class="grid gap-3 sm:grid-cols-4">
                            <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs text-slate-400">Target</p><p class="mt-1 text-xl font-bold text-slate-800">1.250</p></div>
                            <div class="rounded-2xl bg-[#f0fdf4] p-4"><p class="text-xs text-[#16a34a]">Terkirim</p><p class="mt-1 text-xl font-bold text-slate-800">1.184</p></div>
                            <div class="rounded-2xl bg-rose-50 p-4"><p class="text-xs text-rose-500">Gagal</p><p class="mt-1 text-xl font-bold text-slate-800">16</p></div>
                            <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs text-slate-400">Progress</p><p class="mt-1 text-xl font-bold text-slate-800">96%</p></div>
                        </div>
                        <div class="h-3 overflow-hidden rounded-full bg-slate-100"><div class="h-full w-[96%] rounded-full bg-[#16a34a]"></div></div>
                    </div>
                `,
                logs: [
                    'BROADCAST: Campaign dibuat dari dashboard NexaBot',
                    'QUEUE: 1.250 nomor masuk antrean pengiriman',
                    'DELIVERY: 1.184 pesan terkirim, 16 gagal',
                    'STATUS: Progress broadcast 96%'
                ]
            },
            crm: {
                icon: 'target',
                label: 'Leads CRM',
                description: 'Customer masuk, lead otomatis dibuat, lalu status bergerak di pipeline penjualan.',
                stats: { chat: '142', leads: '51', automation: '16' },
                messages: [
                    { sender: 'customer', text: 'Saya mau konsultasi paket untuk toko online.' },
                    { sender: 'system', text: 'Lead baru dibuat otomatis di CRM NexaBot.' },
                    { sender: 'ai', text: 'Baik kak, saya bantu catat kebutuhan toko online Anda dan arahkan ke paket yang sesuai.' }
                ],
                visual: `
                    <div class="grid gap-3 sm:grid-cols-4">
                        ${['Lead Baru', 'Prospek', 'Negosiasi', 'Closing'].map((stage, index) => `
                            <div class="rounded-2xl ${index === 0 ? 'bg-[#f0fdf4] ring-1 ring-[#16a34a]/20' : 'bg-slate-50'} p-4">
                                <p class="text-xs font-bold uppercase tracking-wider ${index === 0 ? 'text-[#16a34a]' : 'text-slate-400'}">${stage}</p>
                                <div class="mt-4 h-2 rounded-full ${index <= 2 ? 'bg-[#16a34a]' : 'bg-slate-200'}"></div>
                            </div>
                        `).join('')}
                    </div>
                `,
                logs: [
                    'CRM: Customer baru masuk dari WhatsApp',
                    'LEAD: Data lead dibuat otomatis',
                    'PIPELINE: Status awal Lead Baru',
                    'STATUS: Lead siap diproses oleh tim sales'
                ]
            },
            assistant: {
                icon: 'sparkles',
                label: 'AI Lead Assistant',
                description: 'AI menganalisis isi chat dan memberi rekomendasi status lead.',
                stats: { chat: '118', leads: '39', automation: '15' },
                messages: [
                    { sender: 'customer', text: 'Saya tertarik, bisa kirim pricelist?' },
                    { sender: 'system', text: 'AI Lead Assistant menganalisis percakapan.' },
                    { sender: 'ai', text: 'Rekomendasi: Prospek. Confidence 92%. Customer menunjukkan minat terhadap produk.' }
                ],
                visual: `
                    <div class="rounded-2xl bg-[#f0fdf4] p-6 ring-1 ring-[#16a34a]/15">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#16a34a]">Rekomendasi</p>
                        <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
                            <div>
                                <p class="text-3xl font-bold text-slate-900">Prospek</p>
                                <p class="mt-2 text-sm text-slate-600">Customer menunjukkan minat terhadap produk.</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Confidence</p>
                                <p class="text-3xl font-bold text-[#16a34a]">92%</p>
                            </div>
                        </div>
                    </div>
                `,
                logs: [
                    'AI_ASSISTANT: Chat dianalisis otomatis',
                    'SIGNAL: Customer meminta pricelist',
                    'RECOMMENDATION: Status lead Prospek',
                    'CONFIDENCE: 92%'
                ]
            },
            analytics: {
                icon: 'bar-chart-3',
                label: 'Analytics Dashboard',
                description: 'Pantau performa bisnis dalam visual dashboard real-time.',
                stats: { chat: '186', leads: '44', automation: '21' },
                messages: [
                    { sender: 'system', text: 'Dashboard analytics diperbarui real-time.' },
                    { sender: 'ai', text: 'Hari ini ada 186 chat, 44 leads baru, 76 follow up terkirim, dan 1.184 broadcast terkirim.' }
                ],
                visual: `
                    <div class="grid gap-3 sm:grid-cols-3">
                        ${[
                            ['Chat Hari Ini', '186'],
                            ['Leads Baru', '44'],
                            ['Follow Up Terkirim', '76'],
                            ['Broadcast Terkirim', '1.184'],
                            ['AI Response', '98%'],
                            ['Automation Berjalan', '21']
                        ].map(([label, value]) => `
                            <div class="rounded-2xl bg-slate-50 p-4">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">${label}</p>
                                <p class="mt-2 text-2xl font-bold text-slate-800">${value}</p>
                            </div>
                        `).join('')}
                    </div>
                `,
                logs: [
                    'ANALYTICS: Mengambil metrik dashboard',
                    'METRIC: Chat hari ini 186',
                    'METRIC: Leads baru 44',
                    'STATUS: Dashboard analytics diperbarui'
                ]
            },
            monitoring: {
                icon: 'radio',
                label: 'Live Monitoring',
                description: 'Pantau percakapan WhatsApp, status AI, dan status admin secara real-time.',
                stats: { chat: '203', leads: '47', automation: '19' },
                messages: [
                    { sender: 'customer', text: 'Halo admin, saya butuh info paket Business.' },
                    { sender: 'system', text: 'Percakapan baru masuk di Live Monitoring.' },
                    { sender: 'ai', text: 'AI aktif membantu menjawab sambil admin dapat memantau percakapan.' }
                ],
                visual: `
                    <div class="space-y-3">
                        ${[
                            ['Rani Putri', '09:42', 'AI Aktif', 'Admin Monitoring'],
                            ['Bima Store', '09:44', 'AI Menjawab', 'Belum Diambil'],
                            ['Klinik Sehat', '09:45', 'AI Aktif', 'Admin Online']
                        ].map(([name, time, ai, admin]) => `
                            <div class="grid gap-3 rounded-2xl bg-slate-50 p-4 sm:grid-cols-4 sm:items-center">
                                <p class="text-sm font-semibold text-slate-800">${name}</p>
                                <p class="text-xs text-slate-500">${time}</p>
                                <span class="rounded-full bg-[#f0fdf4] px-3 py-1 text-xs font-bold text-[#16a34a]">${ai}</span>
                                <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-slate-600 ring-1 ring-slate-200">${admin}</span>
                            </div>
                        `).join('')}
                    </div>
                `,
                logs: [
                    'MONITOR: Percakapan WhatsApp baru masuk',
                    'AI_STATUS: AI aktif merespon customer',
                    'ADMIN_STATUS: Admin dapat memantau dari dashboard',
                    'STATUS: Live monitoring berjalan real-time'
                ]
            }
        };

        let currentFeature = 'chatbot';

        window.addEventListener('DOMContentLoaded', () => {
            renderFeatureCards();
            runSimulation(currentFeature);
            lucide.createIcons();
        });

        function renderFeatureCards() {
            const selector = document.getElementById('feature-selector');
            selector.innerHTML = '';

            Object.entries(simulations).forEach(([key, feature]) => {
                const card = document.createElement('button');
                card.type = 'button';
                card.id = `feature-${key}`;
                card.className = `feature-card rounded-2xl border bg-white p-5 text-left shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-[#16a34a]/40 hover:shadow-[0_20px_50px_rgba(22,163,74,0.08)] ${key === currentFeature ? 'active' : 'border-slate-200'}`;
                card.onclick = () => runSimulation(key);
                card.innerHTML = `
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-[#f0fdf4] text-[#16a34a]">
                            <i data-lucide="${feature.icon}" class="h-5 w-5"></i>
                        </span>
                        <div>
                            <p class="text-base font-semibold text-slate-900">${feature.label}</p>
                            <p class="mt-1 text-xs leading-5 text-slate-500">${feature.description}</p>
                        </div>
                    </div>
                `;
                selector.appendChild(card);
            });
        }

        function runSimulation(featureKey) {
            currentFeature = featureKey;
            const feature = simulations[featureKey];
            const chat = document.getElementById('chat-messages');
            const visual = document.getElementById('visual-panel');

            document.querySelectorAll('.feature-card').forEach((card) => card.classList.remove('active'));
            const activeCard = document.getElementById(`feature-${featureKey}`);
            if (activeCard) activeCard.classList.add('active');

            chat.classList.add('is-changing');
            visual.classList.add('is-changing');

            setTimeout(() => {
                document.getElementById('demo-kicker').innerText = feature.label;
                document.getElementById('demo-title').innerText = feature.label;
                document.getElementById('demo-description').innerText = feature.description;
                document.getElementById('demo-badge').innerText = 'Demo Aktif';
                document.getElementById('stat-chat').innerText = feature.stats.chat;
                document.getElementById('stat-leads').innerText = feature.stats.leads;
                document.getElementById('stat-automation').innerText = feature.stats.automation;
                visual.innerHTML = feature.visual;
                chat.innerHTML = '';
                renderMessages(feature.messages);
                renderLogs(feature.logs);

                chat.classList.remove('is-changing');
                visual.classList.remove('is-changing');
                lucide.createIcons();
            }, 180);
        }

        function renderMessages(messages) {
            const chat = document.getElementById('chat-messages');
            const typing = document.getElementById('typing-indicator');
            let index = 0;

            typing.classList.add('hidden');

            function next() {
                if (index >= messages.length) {
                    typing.classList.add('hidden');
                    return;
                }

                const message = messages[index];
                if (message.sender !== 'system' && index > 0) {
                    typing.classList.remove('hidden');
                    setTimeout(() => {
                        typing.classList.add('hidden');
                        appendMessage(message);
                        index++;
                        setTimeout(next, 520);
                    }, 720);
                    return;
                }

                appendMessage(message);
                index++;
                setTimeout(next, 520);
            }

            next();
        }

        function appendMessage(message) {
            const chat = document.getElementById('chat-messages');
            const wrapper = document.createElement('div');
            const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

            if (message.sender === 'customer') {
                wrapper.className = 'flex justify-end';
                wrapper.innerHTML = `
                    <div class="chat-bubble-outgoing max-w-[85%] px-3.5 py-2.5">
                        <p class="text-[11px] leading-relaxed">${message.text}</p>
                        <div class="mt-1 flex items-center justify-end gap-1 text-[8px] text-[#f0fdf4]/80">
                            <span>${time}</span>
                            <i data-lucide="check-check" class="h-3 w-3 text-sky-200"></i>
                        </div>
                    </div>
                `;
            } else if (message.sender === 'ai') {
                wrapper.className = 'flex justify-start';
                wrapper.innerHTML = `
                    <div class="chat-bubble-incoming max-w-[85%] px-3.5 py-2.5">
                        <p class="text-[11px] leading-relaxed">${message.text}</p>
                        <div class="mt-1 flex justify-end text-[8px] text-slate-400">${time}</div>
                    </div>
                `;
            } else {
                wrapper.className = 'flex justify-center py-1';
                wrapper.innerHTML = `
                    <div class="chat-bubble-system max-w-[90%] px-3.5 py-2 text-center text-[10px] font-medium">
                        ${message.text}
                    </div>
                `;
            }

            chat.appendChild(wrapper);
            chat.scrollTop = chat.scrollHeight;
            lucide.createIcons();
        }

        function renderLogs(logs) {
            const feed = document.getElementById('activity-feed');
            feed.innerHTML = '';

            logs.forEach((log, index) => {
                setTimeout(() => {
                    const line = document.createElement('div');
                    line.className = 'flex items-start gap-2 border-b border-slate-50 py-1';
                    line.innerHTML = `
                        <i data-lucide="chevron-right" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#16a34a]"></i>
                        <span>${log}</span>
                    `;
                    feed.appendChild(line);
                    feed.scrollTop = feed.scrollHeight;
                }, index * 220);
            });
        }
    </script>
</body>

</html>
