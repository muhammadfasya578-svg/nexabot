<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Interactive AI Sandbox — NexaBot AI</title>
    <meta name="description"
        content="Coba simulasi interaktif NexaBot AI untuk melihat alur kerja otomatisasi WhatsApp, integrasi data, dan respons berbasis AI secara realtime." />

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
            background-color: #f8fafc;
            color: #0f172a;
            font-family: 'Inter', sans-serif;
            scroll-behavior: smooth;
        }

        .font-poppins {
            font-family: 'Poppins', sans-serif;
        }

        /* Ambient glow spots - soft green blur */
        .glow-spot-green {
            position: absolute;
            border-radius: 50%;
            filter: blur(120px);
            background: radial-gradient(circle, rgba(34, 197, 94, 0.08) 0%, rgba(22, 163, 74, 0.01) 100%);
            pointer-events: none;
            z-index: 0;
        }

        /* Faint Dot Grid Pattern Overlay */
        .grid-overlay {
            background-image: radial-gradient(rgba(22, 163, 74, 0.04) 1px, transparent 1px);
            background-size: 24px 24px;
        }

        /* Glassmorphism panel standard - light, clean style */
        .glass-panel {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(22, 163, 74, 0.12);
        }

        /* Premium soft shadows */
        .soft-shadow {
            box-shadow: 0 15px 45px rgba(15, 23, 42, 0.03), 0 4px 12px rgba(34, 197, 94, 0.02);
        }

        .soft-shadow-hover:hover {
            box-shadow: 0 25px 60px rgba(22, 163, 74, 0.08), 0 4px 16px rgba(22, 163, 74, 0.03);
            border-color: rgba(22, 163, 74, 0.25);
            transform: translateY(-2px);
        }

        /* Active glow border */
        .active-glow {
            border-color: rgba(22, 163, 74, 0.35) !important;
            box-shadow: 0 0 25px rgba(22, 163, 74, 0.1) !important;
        }

        /* Premium floating animation */
        @keyframes float {

            0%,
            100% {
                transform: translateY(0px) rotate(0deg);
            }

            50% {
                transform: translateY(-10px) rotate(0.5deg);
            }
        }

        .animate-float {
            animation: float 6s ease-in-out infinite;
        }

        @keyframes pulse-active {

            0%,
            100% {
                transform: scale(1);
                opacity: 0.6;
            }

            50% {
                transform: scale(1.2);
                opacity: 1;
            }
        }

        .pulse-dot {
            animation: pulse-active 2s infinite;
        }

        /* Connection line animated dash */
        @keyframes lineDash {
            to {
                stroke-dashoffset: -20;
            }
        }

        .glow-path {
            stroke-dasharray: 6 8;
            animation: lineDash 1.2s linear infinite;
        }

        .glow-path-fast {
            stroke-dasharray: 4 6;
            animation: lineDash 0.6s linear infinite;
        }

        .glow-path-slow {
            stroke-dasharray: 8 10;
            animation: lineDash 2.4s linear infinite;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f8fafc;
        }

        ::-webkit-scrollbar-thumb {
            background: #e2e8f0;
            border-radius: 9999px;
            border: 2px solid #f8fafc;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #16a34a;
        }

        /* WhatsApp Bubble styling - Light Theme */
        .chat-bubble-incoming {
            background-color: #ffffff;
            color: #0f172a;
            border-radius: 18px;
            border-top-left-radius: 4px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            border: 1px solid #f1f5f9;
        }

        .chat-bubble-outgoing {
            background-color: #16a34a;
            color: #ffffff;
            border-radius: 18px;
            border-top-right-radius: 4px;
            box-shadow: 0 3px 10px rgba(22, 163, 74, 0.15);
        }

        .chat-bubble-system {
            background-color: #f0fdf4;
            border: 1px solid #dcfce7;
            color: #16a34a;
            border-radius: 12px;
            font-size: 11px;
            padding: 8px 14px;
            text-align: center;
        }

        /* Node workflow transition helper */
        .workflow-node {
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .workflow-node.locked {
            opacity: 0.45;
            filter: grayscale(60%);
            border-color: #e2e8f0;
            background: #ffffff;
        }

        .workflow-node.active {
            opacity: 1;
            filter: none;
            border-color: #dcfce7;
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(22, 163, 74, 0.05);
        }
    </style>
</head>

<body class="relative min-h-screen grid-overlay">

    <!-- Ambient glowing lights -->
    <div class="glow-spot-green top-[-10%] left-[-10%] h-[600px] w-[600px]"></div>
    <div class="glow-spot-green top-[30%] right-[-10%] h-[700px] w-[700px]"></div>
    <div class="glow-spot-green bottom-[-10%] left-[20%] h-[600px] w-[600px]"></div>

    <!-- Navigation Header (Sticky, Glass Navbar) -->
    <header class="sticky top-0 z-50 w-full border-b border-slate-200/80 bg-white/75 backdrop-blur-xl">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
            <a href="/" class="flex items-center gap-3 group">
                <div
                    class="relative flex h-9 w-9 items-center justify-center rounded-full bg-[#f0fdf4] border border-[#dcfce7] group-hover:border-emerald-500/30 transition duration-300">
                    <img src="{{ asset('landing_page/image/logo/logo_title.png') }}" alt="NexaBot Logo"
                        class="h-6 w-auto" />
                </div>
                <span class="font-poppins text-lg font-bold tracking-tight text-[#0f172a]">NexaBot <span
                        class="text-[#16a34a]">AI</span></span>
            </a>
            <div class="flex items-center gap-6">
                <a href="/"
                    class="text-xs font-bold text-slate-500 hover:text-[#16a34a] uppercase tracking-[1.5px] transition duration-200">
                    Kembali ke Home
                </a>
                <a href="https://wa.me/628123456789" target="_blank"
                    class="inline-flex items-center gap-2 rounded-full bg-[#16a34a] text-white px-5 py-2.5 text-xs font-semibold uppercase tracking-[1.5px] shadow-md shadow-[#16a34a]/15 hover:bg-[#22c55e] hover:scale-[1.02] active:scale-[0.98] transition duration-300">
                    <i data-lucide="message-circle" class="h-3.5 w-3.5 fill-current"></i>
                    <span>Chat WhatsApp</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Sandbox Container -->
    <main class="relative z-10 mx-auto max-w-7xl px-6 py-12 space-y-16">

        <!-- HERO SECTION -->
        <section class="grid gap-12 lg:grid-cols-[1.1fr_0.9fr] lg:items-center py-4">
            <div class="space-y-6">
                <!-- Live Status Badge -->
                <div
                    class="inline-flex items-center gap-2 rounded-full bg-[#f0fdf4] px-4 py-1.5 text-xs font-bold tracking-widest text-[#16a34a] border border-[#dcfce7] uppercase">
                    <span class="relative flex h-2 w-2">
                        <span
                            class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span>Live Simulation Mode</span>
                </div>

                <h1
                    class="font-poppins text-4xl sm:text-5xl lg:text-6xl font-semibold tracking-tight text-[#0f172a] leading-tight">
                    Lihat Cara Kerja <br class="hidden sm:inline" />
                    <span class="bg-gradient-to-r from-[#16a34a] to-[#22c55e] bg-clip-text text-transparent">NexaBot AI
                        Secara Interaktif</span>
                </h1>

                <p class="text-slate-600 text-base sm:text-lg leading-relaxed max-w-2xl font-light">
                    Simulasi modern untuk melihat bagaimana automation bekerja membantu operasional bisnis Anda. Pilih
                    paket di bawah untuk melihat perbedaan alur kerja AI dalam membalas customer, mencatat lead, dan
                    melakukan follow-up otomatis.
                </p>

                <div class="flex flex-wrap gap-4 pt-2">
                    <a href="#playground-section"
                        class="inline-flex items-center gap-2 rounded-full bg-[#16a34a] text-white px-8 py-4 text-xs font-semibold uppercase tracking-[2px] shadow-lg shadow-[#16a34a]/20 transition-all duration-300 hover:scale-[1.03] hover:bg-[#22c55e] hover:shadow-[#16a34a]/30">
                        <span>Mulai Simulasi</span>
                        <i data-lucide="arrow-down" class="h-4 w-4"></i>
                    </a>
                    <a href="https://wa.me/628123456789" target="_blank"
                        class="inline-flex items-center gap-2 rounded-full bg-white border border-slate-200 px-8 py-4 text-xs font-semibold uppercase tracking-[2px] text-slate-700 hover:text-[#16a34a] hover:border-[#16a34a]/30 transition duration-300">
                        <i data-lucide="message-square" class="h-4 w-4"></i>
                        <span>Hubungi Sales</span>
                    </a>
                </div>
            </div>

            <!-- Hero Right Side: Floating Workflow Mockup -->
            <div class="relative flex items-center justify-center">
                <!-- Glowing effect -->
                <div class="absolute -inset-4 rounded-3xl bg-emerald-500/5 opacity-50 blur-2xl animate-pulse"></div>

                <!-- Premium Automation Card Preview -->
                <div
                    class="w-full max-w-md rounded-3xl border border-[#dcfce7] bg-white p-6 shadow-xl space-y-5 animate-float relative z-10">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-[#16a34a]"></span>
                            <span class="text-xs font-bold text-slate-700 tracking-wider uppercase">Automation Core
                                v2.1</span>
                        </div>
                        <span
                            class="text-[10px] font-mono bg-[#f0fdf4] text-[#16a34a] border border-[#dcfce7] px-2 py-0.5 rounded">Active</span>
                    </div>

                    <!-- Flow representation inside hero preview -->
                    <div class="space-y-3.5">
                        <div
                            class="rounded-xl bg-slate-50 p-3.5 border border-slate-100 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-8 w-8 rounded-lg bg-[#f0fdf4] text-[#16a34a] flex items-center justify-center shrink-0">
                                    <i data-lucide="message-square" class="h-4 w-4"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold text-slate-800">Lead Trigger</p>
                                    <p class="text-[10px] text-slate-500">WhatsApp Chat Received</p>
                                </div>
                            </div>
                            <span class="text-[10px] font-mono text-[#16a34a] font-bold">0.0s</span>
                        </div>

                        <div class="flex justify-center my-1 text-slate-300">
                            <i data-lucide="arrow-down" class="h-4 w-4 animate-bounce"></i>
                        </div>

                        <div
                            class="rounded-xl bg-slate-50 p-3.5 border border-slate-100 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-8 w-8 rounded-lg bg-[#f0fdf4] text-[#16a34a] flex items-center justify-center shrink-0">
                                    <i data-lucide="bot" class="h-4 w-4"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold text-slate-800">AI Reply Generator</p>
                                    <p class="text-[10px] text-slate-500">Analyzing Intent & Responding</p>
                                </div>
                            </div>
                            <span class="text-[10px] font-mono text-[#16a34a] font-bold">0.2s</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- PLAYGROUND WORKSPACE -->
        <section id="playground-section" class="scroll-mt-24 space-y-12">

            <!-- Package Tabs Switcher -->
            <div class="text-center space-y-4">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-[2px]">Pilih Skala Simulasi</p>
                <div class="inline-flex rounded-full bg-white p-1.5 border border-slate-200/80 shadow-sm relative">
                    <button onclick="switchTab('basic')" id="tab-basic"
                        class="tab-btn px-8 py-3 rounded-full text-xs font-bold uppercase tracking-[1.5px] transition-all duration-300 bg-[#16a34a] text-white shadow-sm">
                        Basic
                    </button>
                    <button onclick="switchTab('pro')" id="tab-pro"
                        class="tab-btn px-8 py-3 rounded-full text-xs font-bold uppercase tracking-[1.5px] text-slate-500 hover:text-[#16a34a] transition-all duration-300">
                        Pro
                    </button>
                    <button onclick="switchTab('business')" id="tab-business"
                        class="tab-btn px-8 py-3 rounded-full text-xs font-bold uppercase tracking-[1.5px] text-slate-500 hover:text-[#16a34a] transition-all duration-300">
                        Business
                    </button>
                </div>
            </div>

            <!-- Dynamic Workspace Grid: 2 COLUMN -->
            <div class="grid gap-8 lg:grid-cols-[0.9fr_1.1fr] items-stretch">

                <!-- COLUMN 1: WHATSAPP SIMULATION (LEFT) -->
                <div class="flex flex-col items-center">
                    <!-- Phone Frame in Light Theme -->
                    <div
                        class="w-full max-w-[340px] rounded-[3rem] border-[10px] border-slate-200 bg-white shadow-xl overflow-hidden relative border-b-[14px] border-t-[14px] flex flex-col h-[580px]">
                        <!-- Camera Notch -->
                        <div
                            class="absolute top-0 left-1/2 -translate-x-1/2 h-5 w-32 bg-slate-200 rounded-b-2xl z-40 flex items-center justify-center">
                            <span class="w-12 h-1 bg-slate-300 rounded-full"></span>
                        </div>

                        <!-- Phone Contents -->
                        <div class="pt-5 relative flex flex-col h-full bg-slate-50 overflow-hidden">
                            <!-- WhatsApp Header -->
                            <div
                                class="bg-white px-4 py-3 flex items-center justify-between border-b border-slate-100 shrink-0">
                                <div class="flex items-center gap-3">
                                    <div class="relative">
                                        <div
                                            class="h-9 w-9 rounded-full bg-[#f0fdf4] border border-[#dcfce7] flex items-center justify-center text-[#16a34a] font-bold text-xs">
                                            NB
                                        </div>
                                        <span
                                            class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full bg-emerald-500 border-2 border-white"></span>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-slate-800 leading-tight">NexaBot AI</p>
                                        <p class="text-[9px] text-[#16a34a] flex items-center gap-1 font-medium">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            online
                                        </p>
                                    </div>
                                </div>
                                <div class="flex gap-3.5 text-slate-400">
                                    <i data-lucide="phone"
                                        class="h-3.5 w-3.5 hover:text-slate-600 cursor-pointer transition"></i>
                                    <i data-lucide="video"
                                        class="h-3.5 w-3.5 hover:text-slate-600 cursor-pointer transition"></i>
                                </div>
                            </div>

                            <!-- Chat Messages Wrapper -->
                            <div id="chat-messages" class="flex-1 p-4 overflow-y-auto space-y-4 text-xs">
                                <!-- Messages injected dynamically -->
                            </div>

                            <!-- Floating Typing Indicator -->
                            <div id="typing-indicator"
                                class="hidden px-4 py-2 mx-4 mb-2 bg-white border border-slate-100 rounded-xl text-[10px] text-slate-500 italic flex items-center gap-2 shrink-0 animate-bounce shadow-sm">
                                <div class="flex gap-1">
                                    <span class="h-1.5 w-1.5 bg-[#16a34a] rounded-full animate-bounce"
                                        style="animation-delay: 0.1s"></span>
                                    <span class="h-1.5 w-1.5 bg-[#16a34a] rounded-full animate-bounce"
                                        style="animation-delay: 0.2s"></span>
                                    <span class="h-1.5 w-1.5 bg-[#16a34a] rounded-full animate-bounce"
                                        style="animation-delay: 0.3s"></span>
                                </div>
                                <span>NexaBot sedang mengetik...</span>
                            </div>

                            <!-- Input Bar Mockup -->
                            <div class="bg-white p-3 border-t border-slate-100 flex items-center gap-2 shrink-0">
                                <div
                                    class="flex-1 rounded-full bg-slate-50 px-4 py-2 text-[11px] text-slate-400 flex justify-between items-center">
                                    <span>Tulis pesan balasan...</span>
                                    <i data-lucide="smile" class="h-3.5 w-3.5 cursor-pointer hover:text-slate-500"></i>
                                </div>
                                <div
                                    class="h-8 w-8 rounded-full bg-[#16a34a] flex items-center justify-center text-white hover:bg-[#22c55e] cursor-pointer transition">
                                    <i data-lucide="send" class="h-3.5 w-3.5"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COLUMN 2: WORKFLOW AUTOMATION (RIGHT) -->
                <div
                    class="glass-panel rounded-3xl p-6 sm:p-8 flex flex-col justify-between shadow-sm overflow-hidden min-h-[500px]">
                    <!-- Header -->
                    <div class="flex justify-between items-center border-b border-slate-100 pb-4 mb-6 relative z-10">
                        <div class="flex items-center gap-2">
                            <i data-lucide="git-branch" class="text-[#16a34a] h-5 w-5"></i>
                            <span class="text-sm font-bold text-slate-800 uppercase tracking-wider">Workflow
                                Studio</span>
                        </div>
                        <span id="active-flow-badge"
                            class="text-[9px] bg-[#f0fdf4] text-[#16a34a] border border-[#dcfce7] px-2.5 py-1 rounded-full font-bold uppercase tracking-wider">
                            Basic Active
                        </span>
                    </div>

                    <!-- Flow Canvas Container -->
                    <div class="flex-1 flex flex-col items-center justify-center relative py-2 z-10">
                        <!-- Node 1: Customer Message -->
                        <div id="node-customer"
                            class="workflow-node active w-full max-w-[320px] rounded-2xl border border-slate-100 bg-white p-3.5 flex items-center gap-3.5 shadow-[0_4px_12px_rgba(0,0,0,0.01)] relative">
                            <div
                                class="h-10 w-10 rounded-xl bg-[#f0fdf4] text-[#16a34a] flex items-center justify-center shrink-0 border border-[#dcfce7]">
                                <i data-lucide="message-square" class="h-5 w-5"></i>
                            </div>
                            <div class="overflow-hidden flex-1">
                                <p class="text-[9px] uppercase tracking-widest text-slate-400 font-bold">Trigger</p>
                                <p class="text-xs font-bold text-slate-800 truncate">Customer Message</p>
                                <p class="text-[9px] text-[#16a34a] font-medium truncate">WA Chat Inbound</p>
                            </div>
                        </div>

                        <!-- Connector 1 -->
                        <div class="my-1.5 flex justify-center h-8">
                            <svg class="w-1.5 h-full" viewBox="0 0 6 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <line x1="3" y1="0" x2="3" y2="32" stroke="#e2e8f0" stroke-width="2" />
                                <line id="conn-1" x1="3" y1="0" x2="3" y2="32" stroke="#16a34a" stroke-width="2"
                                    class="glow-path" />
                            </svg>
                        </div>

                        <!-- Node 2: AI Reply -->
                        <div id="node-ai"
                            class="workflow-node locked w-full max-w-[320px] rounded-2xl border border-slate-100 bg-white p-3.5 flex items-center gap-3.5 shadow-[0_4px_12px_rgba(0,0,0,0.01)] relative">
                            <div
                                class="h-10 w-10 rounded-xl bg-[#f0fdf4] text-[#16a34a] flex items-center justify-center shrink-0 border border-[#dcfce7]">
                                <i data-lucide="bot" class="h-5 w-5"></i>
                            </div>
                            <div class="overflow-hidden flex-1">
                                <p class="text-[9px] uppercase tracking-widest text-slate-400 font-bold">AI Core</p>
                                <p class="text-xs font-bold text-slate-800 truncate">AI Reply Classifier</p>
                                <p id="node-ai-desc" class="text-[9px] text-slate-400 truncate">Keyword fallback routing
                                </p>
                            </div>
                            <div class="lock-indicator shrink-0">
                                <i data-lucide="lock" class="h-3.5 w-3.5 text-slate-400"></i>
                            </div>
                        </div>

                        <!-- Connector 2 -->
                        <div class="my-1.5 flex justify-center h-8">
                            <svg class="w-1.5 h-full" viewBox="0 0 6 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <line x1="3" y1="0" x2="3" y2="32" stroke="#e2e8f0" stroke-width="2" />
                                <line id="conn-2" x1="3" y1="0" x2="3" y2="32" stroke="#16a34a" stroke-width="2"
                                    class="glow-path" />
                            </svg>
                        </div>

                        <!-- Node 3: Google Sheets -->
                        <div id="node-sheet"
                            class="workflow-node locked w-full max-w-[320px] rounded-2xl border border-slate-100 bg-white p-3.5 flex items-center gap-3.5 shadow-[0_4px_12px_rgba(0,0,0,0.01)] relative">
                            <div
                                class="h-10 w-10 rounded-xl bg-[#f0fdf4] text-[#16a34a] flex items-center justify-center shrink-0 border border-[#dcfce7]">
                                <i data-lucide="database" class="h-5 w-5"></i>
                            </div>
                            <div class="overflow-hidden flex-1">
                                <p class="text-[9px] uppercase tracking-widest text-slate-400 font-bold">Database</p>
                                <p class="text-xs font-bold text-slate-800 truncate">Google Sheet Log</p>
                                <p id="node-sheet-desc" class="text-[9px] text-slate-400 truncate">Sync disabled</p>
                            </div>
                            <div class="lock-indicator shrink-0">
                                <i data-lucide="lock" class="h-3.5 w-3.5 text-slate-400"></i>
                            </div>
                        </div>

                        <!-- Connector 3 -->
                        <div class="my-1.5 flex justify-center h-8">
                            <svg class="w-1.5 h-full" viewBox="0 0 6 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <line x1="3" y1="0" x2="3" y2="32" stroke="#e2e8f0" stroke-width="2" />
                                <line id="conn-3" x1="3" y1="0" x2="3" y2="32" stroke="#16a34a" stroke-width="2"
                                    class="glow-path" />
                            </svg>
                        </div>

                        <!-- Node 4: Admin Notification -->
                        <div id="node-admin"
                            class="workflow-node locked w-full max-w-[320px] rounded-2xl border border-slate-100 bg-white p-3.5 flex items-center gap-3.5 shadow-[0_4px_12px_rgba(0,0,0,0.01)] relative">
                            <div
                                class="h-10 w-10 rounded-xl bg-[#f0fdf4] text-[#16a34a] flex items-center justify-center shrink-0 border border-[#dcfce7]">
                                <i data-lucide="bell" class="h-5 w-5"></i>
                            </div>
                            <div class="overflow-hidden flex-1">
                                <p class="text-[9px] uppercase tracking-widest text-slate-400 font-bold">Routing</p>
                                <p class="text-xs font-bold text-slate-800 truncate">Admin Notification</p>
                                <p id="node-admin-desc" class="text-[9px] text-slate-400 truncate">Alert disabled</p>
                            </div>
                            <div class="lock-indicator shrink-0">
                                <i data-lucide="lock" class="h-3.5 w-3.5 text-slate-400"></i>
                            </div>
                        </div>

                        <!-- Connector 4 -->
                        <div class="my-1.5 flex justify-center h-8">
                            <svg class="w-1.5 h-full" viewBox="0 0 6 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <line x1="3" y1="0" x2="3" y2="32" stroke="#e2e8f0" stroke-width="2" />
                                <line id="conn-4" x1="3" y1="0" x2="3" y2="32" stroke="#16a34a" stroke-width="2"
                                    class="glow-path" />
                            </svg>
                        </div>

                        <!-- Node 5: Follow Up -->
                        <div id="node-followup"
                            class="workflow-node locked w-full max-w-[320px] rounded-2xl border border-slate-100 bg-white p-3.5 flex items-center gap-3.5 shadow-[0_4px_12px_rgba(0,0,0,0.01)] relative">
                            <div
                                class="h-10 w-10 rounded-xl bg-[#f0fdf4] text-[#16a34a] flex items-center justify-center shrink-0 border border-[#dcfce7]">
                                <i data-lucide="send" class="h-5 w-5"></i>
                            </div>
                            <div class="overflow-hidden flex-1">
                                <p class="text-[9px] uppercase tracking-widest text-slate-400 font-bold">Campaign</p>
                                <p class="text-xs font-bold text-slate-800 truncate">Broadcast Follow Up</p>
                                <p id="node-followup-desc" class="text-[9px] text-slate-400 truncate">Follow-up disabled
                                </p>
                            </div>
                            <div class="lock-indicator shrink-0">
                                <i data-lucide="lock" class="h-3.5 w-3.5 text-slate-400"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Flow Footer Info -->
                    <div
                        class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-slate-400 text-[11px] relative z-10">
                        <span class="flex items-center gap-1.5 font-bold uppercase tracking-wider text-[#16a34a]">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 pulse-dot"></span>
                            Simulation Engine Active
                        </span>
                        <span id="flow-execution-time" class="font-mono text-slate-500">latency: 2.1s</span>
                    </div>
                </div>

            </div>
        </section>

        <!-- DASHBOARD MONITORING SECTION -->
        <section class="space-y-6">
            <div class="text-center sm:text-left">
                <p class="text-xs font-bold text-[#16a34a] uppercase tracking-widest">Dashboard Simulation</p>
                <h3 class="font-poppins text-2xl font-semibold text-slate-800 mt-1">Live Performance Counters</h3>
            </div>

            <!-- 5 Columns Dashboard Grid -->
            <div class="grid gap-4 grid-cols-2 md:grid-cols-5">
                <!-- Leads Masuk Hari Ini -->
                <div
                    class="rounded-2xl border border-[#dcfce7] bg-white p-5 space-y-2 shadow-[0_4px_12px_rgba(0,0,0,0.01)] transition hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Leads Hari
                            Ini</span>
                        <i data-lucide="users" class="h-4 w-4 text-[#16a34a]"></i>
                    </div>
                    <p id="stat-leads" class="text-2xl sm:text-3xl font-bold text-slate-800">120</p>
                    <div class="flex items-center gap-1 text-[10px] text-[#16a34a] font-medium">
                        <i data-lucide="trending-up" class="h-3 w-3"></i>
                        <span>+12% vs kemarin</span>
                    </div>
                </div>

                <!-- Avg. Response Speed -->
                <div
                    class="rounded-2xl border border-[#dcfce7] bg-white p-5 space-y-2 shadow-[0_4px_12px_rgba(0,0,0,0.01)] transition hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Response
                            Speed</span>
                        <i data-lucide="zap" class="h-4 w-4 text-[#16a34a]"></i>
                    </div>
                    <p id="stat-speed" class="text-2xl sm:text-3xl font-bold text-slate-800">2.1s</p>
                    <div class="flex items-center gap-1 text-[10px] text-[#16a34a] font-medium">
                        <span>Sangat Cepat</span>
                    </div>
                </div>

                <!-- AI Active -->
                <div
                    class="rounded-2xl border border-[#dcfce7] bg-white p-5 space-y-2 shadow-[0_4px_12px_rgba(0,0,0,0.01)] transition hover:shadow-md col-span-1">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">AI Classifier</span>
                        <i data-lucide="bot" class="h-4 w-4 text-[#16a34a]"></i>
                    </div>
                    <p id="stat-accuracy" class="text-base sm:text-lg font-bold text-slate-800 truncate">Static Rules
                    </p>
                    <div class="flex items-center gap-1 text-[10px] text-slate-400">
                        <span>Klasifikasi intent</span>
                    </div>
                </div>

                <!-- Workflow Running -->
                <div
                    class="rounded-2xl border border-[#dcfce7] bg-white p-5 space-y-2 shadow-[0_4px_12px_rgba(0,0,0,0.01)] transition hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Workflow
                            Active</span>
                        <i data-lucide="git-branch" class="h-4 w-4 text-[#16a34a]"></i>
                    </div>
                    <p id="stat-automation" class="text-2xl sm:text-3xl font-bold text-slate-800">25%</p>
                    <div class="flex items-center gap-1 text-[10px] text-slate-400">
                        <span>Automated rate</span>
                    </div>
                </div>

                <!-- Broadcast Sent -->
                <div
                    class="rounded-2xl border border-[#dcfce7] bg-white p-5 space-y-2 shadow-[0_4px_12px_rgba(0,0,0,0.01)] transition hover:shadow-md col-span-2 md:col-span-1">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Broadcast
                            Sent</span>
                        <i data-lucide="send" class="h-4 w-4 text-[#16a34a]"></i>
                    </div>
                    <p id="stat-broadcast" class="text-2xl sm:text-3xl font-bold text-slate-800">Disabled</p>
                    <div class="flex items-center gap-1 text-[10px] text-slate-400">
                        <span>Broadcast follow-up</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- LIVE ACTIVITY FEED (LIGHT PANEL) -->
        <section class="space-y-4">
            <div>
                <p class="text-xs font-bold text-[#16a34a] uppercase tracking-widest">Realtime Activity Feed</p>
                <h3 class="font-poppins text-lg font-semibold text-slate-800 mt-0.5">Live System Logs</h3>
            </div>

            <!-- Light Panel Feed -->
            <div
                class="rounded-2xl border border-[#dcfce7] bg-white p-5 shadow-sm relative overflow-hidden flex flex-col h-[220px]">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3 shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-[#16a34a] pulse-dot"></span>
                        <span
                            class="text-[10px] font-bold text-slate-500 tracking-wider uppercase">nexabot-activity-engine</span>
                    </div>
                    <span
                        class="text-[9px] bg-[#f0fdf4] text-[#16a34a] border border-[#dcfce7] px-2 py-0.5 rounded font-mono">100%
                        ONLINE</span>
                </div>

                <!-- Feed Log Outputs -->
                <div class="font-mono text-xs text-slate-600 space-y-2 overflow-y-auto flex-1 pr-1" id="terminal-feed">
                    <!-- Logs injected dynamically -->
                </div>
            </div>
        </section>

        <!-- PREMIUM CTA WRAPPER (Light soft gradient) -->
        <section
            class="relative overflow-hidden rounded-[2.5rem] border border-[#dcfce7] bg-gradient-to-br from-[#f0fdf4] to-white p-8 sm:p-12 text-center space-y-6 shadow-sm">
            <div class="absolute -right-20 -top-20 h-60 w-60 rounded-full bg-emerald-500/5 blur-[80px]"></div>
            <div class="absolute -left-20 -bottom-20 h-60 w-60 rounded-full bg-emerald-600/5 blur-[80px]"></div>

            <div class="max-w-2xl mx-auto space-y-5 relative z-10">
                <h3 class="font-poppins text-3xl sm:text-4xl font-semibold text-slate-800">Siap Mengotomatiskan Bisnis
                    Anda?</h3>
                <p class="text-slate-600 text-sm sm:text-base leading-relaxed font-light">
                    Dapatkan sistem AI Automation premium yang terintegrasi secara profesional ke operasional WhatsApp
                    dan CRM Anda.
                </p>
                <div class="flex flex-wrap gap-4 justify-center pt-4">
                    <a href="https://wa.me/628123456789" target="_blank"
                        class="inline-flex items-center gap-2 rounded-full bg-[#16a34a] text-white px-8 py-4 text-xs font-semibold uppercase tracking-[2px] shadow-md shadow-[#16a34a]/15 hover:bg-[#22c55e] hover:scale-[1.03] transition duration-300">
                        <i data-lucide="message-circle" class="h-5 w-5 fill-current"></i>
                        <span>Mulai Chat Sekarang</span>
                    </a>
                    <a href="/#pricing"
                        class="inline-flex items-center gap-2 rounded-full bg-white border border-slate-200 px-8 py-4 text-xs font-semibold uppercase tracking-[2px] text-slate-700 hover:text-[#16a34a] hover:border-[#16a34a]/30 transition duration-300">
                        <span>Pilih Paket Pro</span>
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </a>
                </div>
            </div>
        </section>

    </main>

    <!-- Simple Footer -->
    <footer class="border-t border-slate-200/60 py-10 text-center text-xs text-slate-500">
        <p>&copy; 2026 NexaBot AI. Premium Artificial Intelligence Automation. All Rights Reserved.</p>
    </footer>

    <!-- INTERACTIVE SIMULATION JAVASCRIPT CONTROLLER -->
    <script>
        // Simulation Data Matrix
        const flows = {
            basic: {
                badge: 'Basic Active',
                speed: '2.1s',
                leads: '120',
                accuracy: 'Static Rules',
                broadcast: 'Disabled',
                automation: '25%',
                chat: [
                    { sender: 'customer', text: 'Halo kak, paket chatbot yang cocok apa?' },
                    { sender: 'ai', text: 'Halo 👋 NexaBot AI siap membantu. Kami memiliki beberapa paket automation sesuai kebutuhan bisnis Anda.' }
                ],
                logs: [
                    'SYSTEM_BOOT: Sandbox engine initialized in Basic Mode.',
                    'TRIGGER: Incoming WhatsApp message detected from host +62852****01',
                    'CLASSIFIER: AI Classifier bypassed. Running static reply rules.',
                    'ACTION_01: Sent instant automated reply template.',
                    'STATUS: Basic Workflow finished in 2.1s. Memory clean.'
                ],
                // Nodes to mark active
                activeNodes: ['node-customer', 'node-ai'],
                // Lines to animate (other lines will be faint/inactive)
                activeConns: ['conn-1'],
                // Custom node labels and descriptions
                nodeDetails: {
                    'node-ai': { desc: 'Static auto-reply active', locked: false },
                    'node-sheet': { desc: 'Sync disabled', locked: true },
                    'node-admin': { desc: 'Alert disabled', locked: true },
                    'node-followup': { desc: 'Follow-up disabled', locked: true }
                }
            },
            pro: {
                badge: 'Pro Active',
                speed: '0.8s',
                leads: '450',
                accuracy: 'AI Active (v1)',
                broadcast: 'Disabled',
                automation: '75%',
                chat: [
                    { sender: 'customer', text: 'Bisa custom integration dengan CRM?' },
                    { sender: 'ai', text: 'Tentu bisa kak! Paket Pro kami sudah dilengkapi dengan custom AI logic dan router integrator yang terhubung ke dashboard admin.' },
                    { sender: 'system', text: '⏰ Auto Follow-up scheduled: "Hi kak, apakah penjelasan CRM tadi sudah jelas?" (dalam 2 jam)' },
                    { sender: 'system', text: '🔔 Notifikasi Admin terkirim ke Telegram' }
                ],
                logs: [
                    'SYSTEM_BOOT: Sandbox engine upgraded to Pro Mode.',
                    'TRIGGER: Incoming WhatsApp message detected from host +62811****88',
                    'CLASSIFIER: Intent classified as "crm_integration" with 94% confidence.',
                    'ACTION_01: Generated contextual response with OpenAI Engine.',
                    'ACTION_02: Set scheduler follow up task inside cron scheduler.',
                    'ACTION_03: Triggered Telegram dispatch webhook to sales admin.',
                    'STATUS: Pro Workflow finished in 0.8s.'
                ],
                activeNodes: ['node-customer', 'node-ai', 'node-admin', 'node-followup'],
                // Conn 1 (Customer -> AI), Conn 3 (Sheet -> Admin), Conn 4 (Admin -> Followup)
                activeConns: ['conn-1', 'conn-3', 'conn-4'],
                nodeDetails: {
                    'node-ai': { desc: 'AI Brain Active (Confidence 94%)', locked: false },
                    'node-sheet': { desc: 'Sync disabled (Upgrade to Business)', locked: true },
                    'node-admin': { desc: 'Telegram Notification Sent', locked: false },
                    'node-followup': { desc: 'Follow-up Scheduled', locked: false }
                }
            },
            business: {
                badge: 'Business Active',
                speed: '0.3s',
                leads: '1,840',
                accuracy: 'AI Active (v2)',
                broadcast: '1,500 / Hari',
                automation: '100%',
                chat: [
                    { sender: 'customer', text: 'Saya mau kirim broadcast ke 1000 user dan update datanya otomatis' },
                    { sender: 'ai', text: 'Siap! NexaBot Business memproses broadcast 1000 nomor, mencatat response langsung ke Google Sheets secara real-time, dan mengalokasikan lead ke tim CS.' },
                    { sender: 'system', text: '📊 Database Saved: Baris 412 ditambahkan di Google Sheet "NexaBot Leads"' },
                    { sender: 'system', text: '👥 Lead ditugaskan ke Multi-Admin "Team C"' }
                ],
                logs: [
                    'SYSTEM_BOOT: Sandbox engine running Business Mode.',
                    'TRIGGER: Incoming WhatsApp message detected from host +62899****99',
                    'CLASSIFIER: Intent classified as "broadcast_sheets" with 98% confidence.',
                    'ACTION_01: Invoking Google Sheets Row insertion API...',
                    'SHEETS_API: Status 200 OK. Inserted row to spreadsheet NexaBot Leads.',
                    'ACTION_02: Balancing workload. Dispatched lead context to Multi-Admin Routing Queue.',
                    'ACTION_03: Generated and triggered broadcast scheduler campaign.',
                    'STATUS: Business Workflow finished in 0.3s. System fully optimized.'
                ],
                activeNodes: ['node-customer', 'node-ai', 'node-sheet', 'node-admin', 'node-followup'],
                activeConns: ['conn-1', 'conn-2', 'conn-3', 'conn-4'],
                nodeDetails: {
                    'node-ai': { desc: 'AI Brain Active (Confidence 98%)', locked: false },
                    'node-sheet': { desc: 'Sync Active (Spreadsheet Logged)', locked: false },
                    'node-admin': { desc: 'Multi-Admin Dispatcher Active', locked: false },
                    'node-followup': { desc: '1,000 nomor Broadcast Sent', locked: false }
                }
            }
        };

        // Active State Tracker
        let currentActive = 'basic';

        // Initial setup
        window.addEventListener('DOMContentLoaded', () => {
            // Re-trigger Lucide Icons
            lucide.createIcons();
            // Start default basic simulation
            runSimulation('basic');
        });

        // Tab switcher function
        function switchTab(target) {
            if (target === currentActive) return;

            // Remove active classes from old button
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(btn => {
                btn.className = 'tab-btn px-8 py-3 rounded-full text-xs font-bold uppercase tracking-[1.5px] text-slate-500 hover:text-[#16a34a] transition-all duration-300';
            });

            // Set active class to new button
            const newActiveBtn = document.getElementById(`tab-${target}`);
            newActiveBtn.className = 'tab-btn px-8 py-3 rounded-full text-xs font-bold uppercase tracking-[1.5px] transition-all duration-300 bg-[#16a34a] text-white shadow-sm';

            currentActive = target;
            runSimulation(target);
        }

        // Main Simulation Runner
        function runSimulation(plan) {
            const data = flows[plan];

            // 1. Update Badge & Execution Speed details
            document.getElementById('active-flow-badge').innerText = data.badge;
            document.getElementById('flow-execution-time').innerText = `latency: ${data.speed}`;

            // 2. Update Stats Counter UI
            document.getElementById('stat-leads').innerText = data.leads;
            document.getElementById('stat-accuracy').innerText = data.accuracy;
            document.getElementById('stat-speed').innerText = data.speed;
            document.getElementById('stat-broadcast').innerText = data.broadcast;
            document.getElementById('stat-automation').innerText = `${data.automation}`;

            // 3. Clear Chat screen and start simulated message typing
            const chatWrapper = document.getElementById('chat-messages');
            chatWrapper.innerHTML = ''; // Reset chat

            const typingIndicator = document.getElementById('typing-indicator');
            typingIndicator.classList.add('hidden');

            // 4. Update Node visibility states and Lock/Unlock status
            const allNodes = ['node-customer', 'node-ai', 'node-sheet', 'node-admin', 'node-followup'];

            // Set Node active/locked states
            allNodes.forEach(nodeId => {
                const nodeEl = document.getElementById(nodeId);
                const isActive = data.activeNodes.includes(nodeId);

                if (isActive) {
                    nodeEl.classList.remove('locked');
                    nodeEl.classList.add('active');
                } else {
                    nodeEl.classList.remove('active');
                    nodeEl.classList.add('locked');
                }

                // If node details exist, update description and lock indicator visibility
                if (data.nodeDetails && data.nodeDetails[nodeId]) {
                    const descEl = document.getElementById(`${nodeId}-desc`);
                    if (descEl) {
                        descEl.innerText = data.nodeDetails[nodeId].desc;
                        if (data.nodeDetails[nodeId].locked) {
                            descEl.className = 'text-[9px] text-slate-400 truncate';
                        } else {
                            descEl.className = 'text-[9px] text-[#16a34a] font-medium truncate';
                        }
                    }
                    const lockEl = nodeEl.querySelector('.lock-indicator');
                    if (lockEl) {
                        lockEl.style.display = data.nodeDetails[nodeId].locked ? 'block' : 'none';
                    }
                }
            });

            // Set Connector Line styles
            const allConns = ['conn-1', 'conn-2', 'conn-3', 'conn-4'];
            allConns.forEach(connId => {
                const connLine = document.getElementById(connId);
                const isActive = data.activeConns.includes(connId);

                if (isActive) {
                    connLine.style.display = 'block';
                    // Speed-dependent animation styling
                    if (plan === 'basic') {
                        connLine.setAttribute('class', 'glow-path-slow');
                    } else if (plan === 'pro') {
                        connLine.setAttribute('class', 'glow-path');
                    } else {
                        connLine.setAttribute('class', 'glow-path-fast');
                    }
                } else {
                    connLine.style.display = 'none';
                }
            });

            // 5. Simulating WhatsApp messages sequential typing
            let currentMsgIndex = 0;

            function typeNextMessage() {
                if (currentMsgIndex >= data.chat.length) {
                    typingIndicator.classList.add('hidden');
                    return;
                }

                const msg = data.chat[currentMsgIndex];

                if (msg.sender === 'customer') {
                    // Instantly append customer messages
                    appendMessage(msg.sender, msg.text);
                    currentMsgIndex++;
                    // Trigger typing delay for next message (AI Response)
                    setTimeout(() => {
                        typingIndicator.classList.remove('hidden');
                        setTimeout(typeNextMessage, 1500);
                    }, 400);
                } else {
                    // Mute typing indicator & append response
                    typingIndicator.classList.add('hidden');
                    appendMessage(msg.sender, msg.text);
                    currentMsgIndex++;
                    // Check if there are more automated system cards to follow
                    setTimeout(typeNextMessage, 1000);
                }
            }

            typeNextMessage();

            // 6. Simulating Terminal Log Prints
            const terminal = document.getElementById('terminal-feed');
            terminal.innerHTML = ''; // reset terminal

            data.logs.forEach((logText, idx) => {
                setTimeout(() => {
                    const logLine = document.createElement('div');
                    logLine.className = 'flex items-start gap-2 py-0.5 border-b border-slate-50';

                    let prefixColor = 'text-slate-700';
                    let logStyle = 'font-mono text-slate-600';
                    if (logText.includes('TRIGGER')) {
                        prefixColor = 'text-[#16a34a] font-bold';
                        logStyle = 'font-mono text-[#16a34a] font-semibold';
                    }
                    if (logText.includes('STATUS')) {
                        prefixColor = 'text-amber-600 font-bold';
                        logStyle = 'font-mono text-amber-700';
                    }
                    if (logText.includes('SYSTEM')) {
                        prefixColor = 'text-slate-400';
                        logStyle = 'font-mono text-slate-400';
                    }

                    logLine.innerHTML = `
                        <span class="${prefixColor} shrink-0">➔</span>
                        <span class="${logStyle}">${logText}</span>
                    `;
                    terminal.appendChild(logLine);
                    // scroll to bottom
                    terminal.scrollTop = terminal.scrollHeight;
                }, idx * 500);
            });
        }

        // Append message wrapper in WhatsApp device mockup
        function appendMessage(sender, text) {
            const chatWrapper = document.getElementById('chat-messages');
            const msgDiv = document.createElement('div');

            // Current Time (Hour:Minute format)
            const now = new Date();
            const timeString = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

            if (sender === 'customer') {
                msgDiv.className = 'flex justify-end';
                msgDiv.innerHTML = `
                    <div class="chat-bubble-outgoing py-2.5 px-3.5 max-w-[85%] relative">
                        <p class="leading-relaxed text-[11px]">${text}</p>
                        <div class="flex justify-end items-center gap-1 mt-1 text-[8px] text-[#f0fdf4]/80">
                            <span>${timeString}</span>
                            <i data-lucide="check-check" class="h-3 w-3 fill-current text-sky-200"></i>
                        </div>
                    </div>
                `;
            } else if (sender === 'ai') {
                msgDiv.className = 'flex justify-start';
                msgDiv.innerHTML = `
                    <div class="chat-bubble-incoming py-2.5 px-3.5 max-w-[85%] relative">
                        <p class="leading-relaxed text-[11px]">${text}</p>
                        <div class="flex justify-end items-center gap-1 mt-1 text-[8px] text-slate-400">
                            <span>${timeString}</span>
                        </div>
                    </div>
                `;
            } else {
                // System notification bubble
                msgDiv.className = 'flex justify-center py-1';
                msgDiv.innerHTML = `
                    <div class="chat-bubble-system max-w-[90%] font-medium">
                        <p class="leading-tight">${text}</p>
                    </div>
                `;
            }

            chatWrapper.appendChild(msgDiv);
            lucide.createIcons(); // re-init icons for checkmarks
            chatWrapper.scrollTop = chatWrapper.scrollHeight;
        }
    </script>
</body>

</html>