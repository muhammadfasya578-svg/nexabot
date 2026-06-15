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

        /* Feature Selector Button Styling */
        .feature-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            position: relative;
        }

        .feature-btn::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }

        .feature-btn.active::after,
        .feature-btn:hover::after {
            opacity: 0.1;
        }

        /* Package Button Styling */
        .package-btn {
            position: relative;
            overflow: hidden;
        }

        .package-btn::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, transparent 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }

        .package-btn:hover::before {
            opacity: 1;
        }

        /* Fade Transition for Content */
        .fade-transition {
            transition: opacity 0.3s ease-in-out;
        }

        /* Chat and Workflow Container Transitions */
        #chat-messages,
        .flex-1 {
            transition: opacity 0.3s ease-in-out;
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
                <a href="{{ route('login') }}"
                    class="inline-flex items-center gap-2 rounded-full bg-[#16a34a] text-white px-5 py-2.5 text-xs font-semibold uppercase tracking-[1.5px] shadow-md shadow-[#16a34a]/15 hover:bg-[#22c55e] hover:scale-[1.02] active:scale-[0.98] transition duration-300">
                    <span>Masuk Dashboard</span>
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
                    <a href="https://wa.me/628132024295?text=Halo%20NexaBot%20AI%20-%20Saya%20tertarik%20dengan%20solusi%20NexaBot%20dari%20halaman%20Simulasi%20Demo" target="_blank" rel="noopener noreferrer"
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
                <p class="text-xs font-bold text-slate-400 uppercase tracking-[2px]">Pilih Paket Simulasi</p>
                <div class="inline-flex rounded-full bg-white p-1.5 border border-slate-200/80 shadow-sm relative">
                    <button onclick="switchPackage('basic')" id="pkg-basic"
                        class="package-btn px-8 py-3 rounded-full text-xs font-bold uppercase tracking-[1.5px] transition-all duration-300 bg-[#16a34a] text-white shadow-sm">
                        Free
                    </button>
                    <button onclick="switchPackage('pro')" id="pkg-pro"
                        class="package-btn px-8 py-3 rounded-full text-xs font-bold uppercase tracking-[1.5px] text-slate-500 hover:text-[#16a34a] transition-all duration-300">
                        Pro
                    </button>
                    <button onclick="switchPackage('business')" id="pkg-business"
                        class="package-btn px-8 py-3 rounded-full text-xs font-bold uppercase tracking-[1.5px] text-slate-500 hover:text-[#16a34a] transition-all duration-300">
                        Business
                    </button>
                </div>
            </div>

            <!-- Feature Selector (Dynamic) -->
            <div class="text-center space-y-4 transition-all duration-300">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-[2px]">Pilih Simulasi Fitur</p>
                <div id="feature-selector" class="flex flex-wrap justify-center gap-2">
                    <!-- Features injected dynamically -->
                </div>
                <p id="feature-description" class="text-xs text-slate-500 italic mt-3 h-5"></p>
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
                            Free Active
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
                    <a href="{{ route('register') }}"
                        class="inline-flex items-center gap-2 rounded-full bg-[#16a34a] text-white px-8 py-4 text-xs font-semibold uppercase tracking-[2px] shadow-md shadow-[#16a34a]/15 hover:bg-[#22c55e] hover:scale-[1.03] transition duration-300">
                        <i data-lucide="zap" class="h-5 w-5"></i>
                        <span>Mulai Sekarang (Gratis)</span>
                    </a>
                    <a href="https://wa.me/628132024295?text=Halo%20NexaBot%20AI%20-%20Saya%20tertarik%20dengan%20layanan%20NexaBot%20setelah%20mencoba%20simulasi" target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-full bg-white border border-slate-200 px-8 py-4 text-xs font-semibold uppercase tracking-[2px] text-slate-700 hover:text-[#16a34a] hover:border-[#16a34a]/30 transition duration-300">
                        <i data-lucide="message-circle" class="h-4 w-4"></i>
                        <span>Hubungi Support</span>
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
        // Comprehensive Feature Simulation Data Matrix
        const packageFeatures = {
            basic: {
                features: {
                    'auto-reply': {
                        name: 'Auto Reply',
                        description: 'Respons otomatis untuk pesan masuk customer',
                        icon: 'send',
                        badge: 'Free: Auto Reply',
                        speed: '1.8s',
                        leads: '120',
                        accuracy: 'Static Rules',
                        broadcast: 'Disabled',
                        automation: '25%',
                        chat: [
                            { sender: 'customer', text: 'Halo kak, produk ready?' },
                            { sender: 'ai', text: 'Halo 👋 Produk masih tersedia kak. Mau dibantu pilih paket terbaik?' }
                        ],
                        logs: [
                            'SYSTEM_BOOT: Free Mode - Auto Reply Engine',
                            'TRIGGER: Incoming WhatsApp message detected',
                            'CLASSIFIER: Auto-reply template matched',
                            'ACTION_01: Sent instant automated reply template',
                            'STATUS: Auto Reply complete in 1.8s. Ready for next message.'
                        ],
                        activeNodes: ['node-customer', 'node-ai'],
                        activeConns: ['conn-1'],
                        nodeDetails: {
                            'node-ai': { desc: 'Auto-reply template active', locked: false },
                            'node-sheet': { desc: 'Sync disabled', locked: true },
                            'node-admin': { desc: 'Alert disabled', locked: true },
                            'node-followup': { desc: 'Follow-up disabled', locked: true }
                        }
                    },
                    'keyword-response': {
                        name: 'Keyword Response',
                        description: 'Deteksi keyword dan balas dengan template spesifik',
                        icon: 'search',
                        badge: 'Free: Keyword Response',
                        speed: '2.3s',
                        leads: '85',
                        accuracy: 'Keyword Match',
                        broadcast: 'Disabled',
                        automation: '30%',
                        chat: [
                            { sender: 'customer', text: 'Harga paket Pro berapa?' },
                            { sender: 'ai', text: 'Paket Pro tersedia mulai Rp149.000/bulan dengan fitur automation lengkap.' },
                            { sender: 'system', text: '🔍 Keyword terdeteksi: "harga" → Template pricing sent' }
                        ],
                        logs: [
                            'SYSTEM_BOOT: Free Mode - Keyword Detection',
                            'TRIGGER: Incoming WhatsApp message detected',
                            'CLASSIFIER: Scanning keywords from message...',
                            'KEYWORD_MATCH: Found "harga" keyword (confidence 98%)',
                            'ACTION_01: Matched to pricing template',
                            'ACTION_02: Sent pre-defined pricing response',
                            'STATUS: Keyword response sent in 2.3s.'
                        ],
                        activeNodes: ['node-customer', 'node-ai'],
                        activeConns: ['conn-1'],
                        nodeDetails: {
                            'node-ai': { desc: 'Keyword classifier active', locked: false },
                            'node-sheet': { desc: 'Sync disabled', locked: true },
                            'node-admin': { desc: 'Alert disabled', locked: true },
                            'node-followup': { desc: 'Follow-up disabled', locked: true }
                        }
                    }
                },
                default: 'auto-reply'
            },
            pro: {
                features: {
                    'follow-up': {
                        name: 'Follow Up Otomatis',
                        description: 'Pengingat otomatis jika customer tidak membalas',
                        icon: 'clock',
                        badge: 'Pro: Follow Up Otomatis',
                        speed: '0.9s',
                        leads: '320',
                        accuracy: 'AI Active (v1)',
                        broadcast: 'Disabled',
                        automation: '65%',
                        chat: [
                            { sender: 'customer', text: 'Tertarik dengan paket Pro nih' },
                            { sender: 'ai', text: 'Mantap! Paket Pro kami cocok untuk bisnis yang sudah berkembang dengan automation penuh.' },
                            { sender: 'system', text: '⏰ Auto Follow-up Scheduled: "Halo kak 👋 apakah masih tertarik dengan paket NexaBot AI?" (dalam 1 jam)' }
                        ],
                        logs: [
                            'SYSTEM_BOOT: Pro Mode - Follow-up Scheduler',
                            'TRIGGER: Customer message received from +62811****88',
                            'CLASSIFIER: Intent classified as "interest" with 92% confidence',
                            'ACTION_01: Response generated via AI Engine',
                            'ACTION_02: Setting auto-follow-up timer (3600 sec)',
                            'SCHEDULER: Follow-up task queued in cron scheduler',
                            'STATUS: Follow-up scheduled. Pro workflow active.'
                        ],
                        activeNodes: ['node-customer', 'node-ai', 'node-followup'],
                        activeConns: ['conn-1', 'conn-4'],
                        nodeDetails: {
                            'node-ai': { desc: 'AI Brain Active (Confidence 92%)', locked: false },
                            'node-sheet': { desc: 'Sync disabled', locked: true },
                            'node-admin': { desc: 'Alert disabled', locked: true },
                            'node-followup': { desc: 'Follow-up Scheduled (1 hour)', locked: false }
                        }
                    },
                    'order-notification': {
                        name: 'Order Notification',
                        description: 'Notifikasi pesanan real-time ke admin',
                        icon: 'package',
                        badge: 'Pro: Order Notification',
                        speed: '0.7s',
                        leads: '280',
                        accuracy: 'AI Active (v1)',
                        broadcast: 'Disabled',
                        automation: '70%',
                        chat: [
                            { sender: 'customer', text: 'Saya mau order paket Pro sekarang' },
                            { sender: 'ai', text: 'Baik kak! Pesanan Anda sedang diproses. Akan kami konfirmasi dalam 5 menit.' },
                            { sender: 'system', text: '🔔 Admin Notification: New Order Received - Order #PRO-2026-001' }
                        ],
                        logs: [
                            'SYSTEM_BOOT: Pro Mode - Order Detection',
                            'TRIGGER: Order message detected from customer',
                            'CLASSIFIER: Intent classified as "purchase" with 95% confidence',
                            'ACTION_01: Order parsed and validated',
                            'ACTION_02: Confirmation message sent to customer',
                            'ADMIN_NOTIFY: Telegram webhook triggered to sales team',
                            'STATUS: Order notification sent. Admin alerted.'
                        ],
                        activeNodes: ['node-customer', 'node-ai', 'node-admin'],
                        activeConns: ['conn-1', 'conn-3'],
                        nodeDetails: {
                            'node-ai': { desc: 'Order Processor Active', locked: false },
                            'node-sheet': { desc: 'Sync disabled', locked: true },
                            'node-admin': { desc: 'Order Alert Sent to Admin', locked: false },
                            'node-followup': { desc: 'Follow-up disabled', locked: true }
                        }
                    },
                    'ai-reply': {
                        name: 'AI Reply',
                        description: 'Respons cerdas berbasis AI untuk pertanyaan kompleks',
                        icon: 'brain',
                        badge: 'Pro: AI Reply',
                        speed: '0.8s',
                        leads: '450',
                        accuracy: 'AI Active (v1)',
                        broadcast: 'Disabled',
                        automation: '75%',
                        chat: [
                            { sender: 'customer', text: 'Paket yang cocok untuk kampus apa ya?' },
                            { sender: 'ai', text: 'Untuk kebutuhan kampus, kami sarankan Paket Pro karena memiliki dashboard monitoring, auto follow-up, dan AI reply yang bisa handle pertanyaan kompleks dari mahasiswa.' },
                            { sender: 'system', text: '🧠 AI Analysis: Question classified as "recommendation" - Smart response generated' }
                        ],
                        logs: [
                            'SYSTEM_BOOT: Pro Mode - AI Reply Engine',
                            'TRIGGER: Complex question received from customer',
                            'CLASSIFIER: Intent classified as "product_recommendation" (88% confidence)',
                            'AI_ENGINE: Running OpenAI context analysis...',
                            'ACTION_01: Generated contextual response with business logic',
                            'ACTION_02: Response confidence: 88% - Approved for send',
                            'STATUS: AI reply sent successfully. Pro workflow complete.'
                        ],
                        activeNodes: ['node-customer', 'node-ai'],
                        activeConns: ['conn-1'],
                        nodeDetails: {
                            'node-ai': { desc: 'AI Brain Active (Confidence 88%)', locked: false },
                            'node-sheet': { desc: 'Sync disabled', locked: true },
                            'node-admin': { desc: 'Alert disabled', locked: true },
                            'node-followup': { desc: 'Follow-up disabled', locked: true }
                        }
                    }
                },
                default: 'follow-up'
            },
            business: {
                features: {
                    'broadcast-whatsapp': {
                        name: 'Broadcast WhatsApp',
                        description: 'Kirim broadcast ke ribuan nomor dengan tracking real-time',
                        icon: 'send',
                        badge: 'Business: Broadcast WhatsApp',
                        speed: '0.4s',
                        leads: '1,200',
                        accuracy: 'AI Active (v2)',
                        broadcast: '2,500 / Hari',
                        automation: '95%',
                        chat: [
                            { sender: 'customer', text: 'Saya mau broadcast promo ke 1000 user' },
                            { sender: 'ai', text: 'Siap! Sistem NexaBot akan mengirim broadcast ke 1000 nomor dengan tracking delivery real-time.' },
                            { sender: 'system', text: '📤 Broadcast Queue: 1000 messages queued for delivery' },
                            { sender: 'system', text: '📊 Progress: 856/1000 delivered (85.6%) | Processing...' }
                        ],
                        logs: [
                            'SYSTEM_BOOT: Business Mode - Broadcast Engine',
                            'TRIGGER: Broadcast command received',
                            'VALIDATION: Processing 1000 recipient numbers...',
                            'ACTION_01: Batch message queue created',
                            'BROADCAST: Initiating bulk send via WhatsApp API',
                            'DELIVERY_01: 250 messages delivered (25%)',
                            'DELIVERY_02: 500 messages delivered (50%)',
                            'DELIVERY_03: 850 messages delivered (85%)',
                            'STATUS: Broadcast campaign in progress. 1000 messages queued.'
                        ],
                        activeNodes: ['node-customer', 'node-ai', 'node-followup'],
                        activeConns: ['conn-1', 'conn-4'],
                        nodeDetails: {
                            'node-ai': { desc: 'Broadcast Engine Processing', locked: false },
                            'node-sheet': { desc: 'Sync disabled', locked: true },
                            'node-admin': { desc: 'Alert disabled', locked: true },
                            'node-followup': { desc: '1000 Broadcast Messages Sent', locked: false }
                        }
                    },
                    'dashboard-monitoring': {
                        name: 'Dashboard Monitoring',
                        description: 'Pantau semua metrik dan automasi di satu dashboard',
                        icon: 'bar-chart-3',
                        badge: 'Business: Dashboard Monitoring',
                        speed: '0.3s',
                        leads: '1,840',
                        accuracy: 'AI Active (v2)',
                        broadcast: '2,000 / Hari',
                        automation: '100%',
                        chat: [
                            { sender: 'customer', text: 'Bagaimana cara monitor performance automation?' },
                            { sender: 'ai', text: 'Anda mendapat akses penuh ke Dashboard Business kami dengan real-time analytics, lead tracking, dan automation performance metrics.' },
                            { sender: 'system', text: '📊 Dashboard Access Granted: Premium Analytics Suite Activated' }
                        ],
                        logs: [
                            'SYSTEM_BOOT: Business Mode - Dashboard Monitoring',
                            'TRIGGER: Dashboard metrics sync initiated',
                            'METRIC_01: Leads today: 1,840',
                            'METRIC_02: Response speed average: 0.3s',
                            'METRIC_03: Automation rate: 100%',
                            'METRIC_04: AI accuracy: 96% (v2 Model)',
                            'METRIC_05: Broadcast delivered today: 2,000',
                            'STATUS: All dashboard metrics synced and live.'
                        ],
                        activeNodes: ['node-customer', 'node-ai', 'node-sheet', 'node-admin'],
                        activeConns: ['conn-1', 'conn-2', 'conn-3'],
                        nodeDetails: {
                            'node-ai': { desc: 'AI Brain Active (Confidence 96%)', locked: false },
                            'node-sheet': { desc: 'Dashboard Data Synced', locked: false },
                            'node-admin': { desc: 'Premium Analytics Active', locked: false },
                            'node-followup': { desc: 'Follow-up disabled', locked: true }
                        }
                    },
                    'google-sheet-integration': {
                        name: 'Google Sheet Integration',
                        description: 'Sinkronisasi data lead otomatis ke Google Sheet',
                        icon: 'database',
                        badge: 'Business: Google Sheet Integration',
                        speed: '0.35s',
                        leads: '1,620',
                        accuracy: 'AI Active (v2)',
                        broadcast: '1,800 / Hari',
                        automation: '98%',
                        chat: [
                            { sender: 'customer', text: 'Saya mau data lead otomatis masuk ke Google Sheet kami' },
                            { sender: 'ai', text: 'Setiap customer yang masuk akan otomatis tercatat di Google Sheet Anda dengan format yang rapi dan terstruktur.' },
                            { sender: 'system', text: '📊 Database Saved: Baris 412 ditambahkan di Google Sheet "NexaBot Leads"' },
                            { sender: 'system', text: '✅ Spreadsheet Sync Active - Real-time integration enabled' }
                        ],
                        logs: [
                            'SYSTEM_BOOT: Business Mode - Google Sheets Integration',
                            'TRIGGER: Lead data captured from WhatsApp',
                            'PARSE: Extracting customer info and interaction data',
                            'SHEETS_API: Connecting to Google Sheets API...',
                            'VALIDATE: Data schema validation passed',
                            'INSERT_ROW: Row #412 inserted successfully',
                            'SYNC_STATUS: Spreadsheet row synced (NexaBot Leads sheet)',
                            'STATUS: Lead data synced to Google Sheets. Real-time integration active.'
                        ],
                        activeNodes: ['node-customer', 'node-ai', 'node-sheet'],
                        activeConns: ['conn-1', 'conn-2'],
                        nodeDetails: {
                            'node-ai': { desc: 'AI Brain Active (Confidence 96%)', locked: false },
                            'node-sheet': { desc: 'Google Sheets Sync Active (Row 412)', locked: false },
                            'node-admin': { desc: 'Alert disabled', locked: true },
                            'node-followup': { desc: 'Follow-up disabled', locked: true }
                        }
                    },
                    'multi-admin': {
                        name: 'Multi Admin',
                        description: 'Distribusi lead ke multiple admin dengan smart routing',
                        icon: 'users',
                        badge: 'Business: Multi Admin',
                        speed: '0.32s',
                        leads: '2,100',
                        accuracy: 'AI Active (v2)',
                        broadcast: '2,500 / Hari',
                        automation: '100%',
                        chat: [
                            { sender: 'customer', text: 'Kami punya 3 tim sales, bisa nggak langsung di-assign ke tim masing-masing?' },
                            { sender: 'ai', text: 'Tentu! Sistem kami akan otomatis mendistribusikan lead ke team A, B, atau C berdasarkan workload balancing dan specialization.' },
                            { sender: 'system', text: '👥 Lead Assignment: Customer assigned to Team C (Sales Lead Distribution)' },
                            { sender: 'system', text: '🔔 Notification sent to: Admin A, Admin B, Admin C' }
                        ],
                        logs: [
                            'SYSTEM_BOOT: Business Mode - Multi-Admin Distribution',
                            'TRIGGER: Lead received from customer channel',
                            'CLASSIFICATION: Lead type identified as "premium" (enterprise query)',
                            'LOAD_BALANCE: Checking admin workloads...',
                            'TEAM_A: Current load 8/10 tasks',
                            'TEAM_B: Current load 9/10 tasks',
                            'TEAM_C: Current load 6/10 tasks - SELECTED',
                            'ACTION_01: Lead routed to Team C',
                            'ACTION_02: Notification dispatched to all admins',
                            'STATUS: Lead distributed. Multi-admin routing complete.'
                        ],
                        activeNodes: ['node-customer', 'node-ai', 'node-admin'],
                        activeConns: ['conn-1', 'conn-3'],
                        nodeDetails: {
                            'node-ai': { desc: 'AI Brain Active (Confidence 98%)', locked: false },
                            'node-sheet': { desc: 'Sync disabled', locked: true },
                            'node-admin': { desc: 'Multi-Admin Dispatcher Active (Team C)', locked: false },
                            'node-followup': { desc: 'Follow-up disabled', locked: true }
                        }
                    }
                },
                default: 'broadcast-whatsapp'
            }
        };

        // Active State Tracker
        let currentPackage = 'basic';
        let currentFeature = 'auto-reply';

        // Initial setup
        window.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();
            initializeFeatureSelector('basic');
            runSimulation('basic', 'auto-reply');
        });

        // Initialize feature selector UI
        function initializeFeatureSelector(pkg) {
            const selector = document.getElementById('feature-selector');
            selector.innerHTML = ''; // Clear

            const features = packageFeatures[pkg].features;
            const defaultFeature = packageFeatures[pkg].default;

            Object.entries(features).forEach(([key, feature]) => {
                const btn = document.createElement('button');
                btn.id = `feature-${key}`;
                btn.className = `feature-btn transition-all duration-300 px-6 py-2 rounded-full text-xs font-semibold uppercase tracking-widest whitespace-nowrap ${
                    key === defaultFeature
                        ? 'bg-[#16a34a] text-white shadow-sm'
                        : 'bg-white border border-slate-200 text-slate-600 hover:text-[#16a34a] hover:border-[#16a34a]/30'
                }`;
                btn.onclick = () => switchFeature(pkg, key);
                btn.innerHTML = `<span>${feature.name}</span>`;
                selector.appendChild(btn);
            });
        }

        // Switch Package
        function switchPackage(pkg) {
            if (pkg === currentPackage) return;

            // Update package buttons
            const pkgBtns = document.querySelectorAll('.package-btn');
            pkgBtns.forEach(btn => {
                btn.className = 'package-btn px-8 py-3 rounded-full text-xs font-bold uppercase tracking-[1.5px] text-slate-500 hover:text-[#16a34a] transition-all duration-300';
            });

            const newPkgBtn = document.getElementById(`pkg-${pkg}`);
            newPkgBtn.className = 'package-btn px-8 py-3 rounded-full text-xs font-bold uppercase tracking-[1.5px] transition-all duration-300 bg-[#16a34a] text-white shadow-sm';

            currentPackage = pkg;
            currentFeature = packageFeatures[pkg].default;

            // Re-initialize feature selector with fade transition
            const featureSelector = document.getElementById('feature-selector');
            featureSelector.style.opacity = '0';
            setTimeout(() => {
                initializeFeatureSelector(pkg);
                featureSelector.style.opacity = '1';
            }, 150);

            runSimulation(pkg, currentFeature);
        }

        // Switch Feature
        function switchFeature(pkg, feature) {
            if (currentFeature === feature) return;

            // Update feature buttons
            const featureBtns = document.querySelectorAll('.feature-btn');
            featureBtns.forEach(btn => {
                btn.className = 'feature-btn transition-all duration-300 px-6 py-2 rounded-full text-xs font-semibold uppercase tracking-widest whitespace-nowrap bg-white border border-slate-200 text-slate-600 hover:text-[#16a34a] hover:border-[#16a34a]/30';
            });

            const newFeatureBtn = document.getElementById(`feature-${feature}`);
            newFeatureBtn.className = 'feature-btn transition-all duration-300 px-6 py-2 rounded-full text-xs font-semibold uppercase tracking-widest whitespace-nowrap bg-[#16a34a] text-white shadow-sm';

            currentFeature = feature;
            runSimulation(pkg, feature);
        }

        // Main Simulation Runner
        function runSimulation(pkg, feature) {
            const featureData = packageFeatures[pkg].features[feature];
            
            // Update description
            const descEl = document.getElementById('feature-description');
            descEl.style.opacity = '0';
            setTimeout(() => {
                descEl.innerText = featureData.description;
                descEl.style.opacity = '1';
            }, 150);

            // 1. Update Badge & Execution Speed
            document.getElementById('active-flow-badge').innerText = featureData.badge;
            document.getElementById('flow-execution-time').innerText = `latency: ${featureData.speed}`;

            // 2. Update Stats Counter
            document.getElementById('stat-leads').innerText = featureData.leads;
            document.getElementById('stat-accuracy').innerText = featureData.accuracy;
            document.getElementById('stat-speed').innerText = featureData.speed;
            document.getElementById('stat-broadcast').innerText = featureData.broadcast;
            document.getElementById('stat-automation').innerText = featureData.automation;

            // 3. Apply fade transition to chat and workflow
            const chatWrapper = document.getElementById('chat-messages');
            const workflowContainer = document.querySelector('[id="node-customer"]').parentElement;
            
            chatWrapper.style.opacity = '0';
            workflowContainer.style.opacity = '0';

            setTimeout(() => {
                // Clear Chat
                chatWrapper.innerHTML = '';

                // Update Nodes
                const allNodes = ['node-customer', 'node-ai', 'node-sheet', 'node-admin', 'node-followup'];
                allNodes.forEach(nodeId => {
                    const nodeEl = document.getElementById(nodeId);
                    const isActive = featureData.activeNodes.includes(nodeId);

                    if (isActive) {
                        nodeEl.classList.remove('locked');
                        nodeEl.classList.add('active');
                    } else {
                        nodeEl.classList.remove('active');
                        nodeEl.classList.add('locked');
                    }

                    // Update descriptions
                    if (featureData.nodeDetails && featureData.nodeDetails[nodeId]) {
                        const descEl = document.getElementById(`${nodeId}-desc`);
                        if (descEl) {
                            descEl.innerText = featureData.nodeDetails[nodeId].desc;
                            descEl.className = featureData.nodeDetails[nodeId].locked
                                ? 'text-[9px] text-slate-400 truncate'
                                : 'text-[9px] text-[#16a34a] font-medium truncate';
                        }

                        const lockEl = nodeEl.querySelector('.lock-indicator');
                        if (lockEl) {
                            lockEl.style.display = featureData.nodeDetails[nodeId].locked ? 'block' : 'none';
                        }
                    }
                });

                // Update Connections
                const allConns = ['conn-1', 'conn-2', 'conn-3', 'conn-4'];
                allConns.forEach(connId => {
                    const connLine = document.getElementById(connId);
                    const isActive = featureData.activeConns.includes(connId);

                    if (isActive) {
                        connLine.style.display = 'block';
                        // Speed-dependent animation
                        if (featureData.speed.includes('0.3') || featureData.speed.includes('0.32')) {
                            connLine.setAttribute('class', 'glow-path-fast');
                        } else if (featureData.speed.includes('0.4') || featureData.speed.includes('0.7') || featureData.speed.includes('0.8') || featureData.speed.includes('0.9')) {
                            connLine.setAttribute('class', 'glow-path');
                        } else {
                            connLine.setAttribute('class', 'glow-path-slow');
                        }
                    } else {
                        connLine.style.display = 'none';
                    }
                });

                // Simulate typing messages
                let currentMsgIndex = 0;
                const typingIndicator = document.getElementById('typing-indicator');
                typingIndicator.classList.add('hidden');

                function typeNextMessage() {
                    if (currentMsgIndex >= featureData.chat.length) {
                        typingIndicator.classList.add('hidden');
                        chatWrapper.style.opacity = '1';
                        workflowContainer.style.opacity = '1';
                        return;
                    }

                    const msg = featureData.chat[currentMsgIndex];

                    if (msg.sender === 'customer') {
                        appendMessage(msg.sender, msg.text);
                        currentMsgIndex++;
                        setTimeout(() => {
                            typingIndicator.classList.remove('hidden');
                            setTimeout(typeNextMessage, 1200);
                        }, 400);
                    } else {
                        typingIndicator.classList.add('hidden');
                        appendMessage(msg.sender, msg.text);
                        currentMsgIndex++;
                        setTimeout(typeNextMessage, 800);
                    }
                }

                typeNextMessage();

                // Simulate Terminal Logs
                const terminal = document.getElementById('terminal-feed');
                terminal.innerHTML = '';

                featureData.logs.forEach((logText, idx) => {
                    setTimeout(() => {
                        const logLine = document.createElement('div');
                        logLine.className = 'flex items-start gap-2 py-0.5 border-b border-slate-50';

                        let prefixColor = 'text-slate-700';
                        let logStyle = 'font-mono text-slate-600';
                        if (logText.includes('TRIGGER') || logText.includes('BROADCAST') || logText.includes('DELIVERY')) {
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
                        terminal.scrollTop = terminal.scrollHeight;
                    }, idx * 300);
                });

                chatWrapper.style.opacity = '1';
                workflowContainer.style.opacity = '1';
            }, 200);
        }

        // Append message helper
        function appendMessage(sender, text) {
            const chatWrapper = document.getElementById('chat-messages');
            const msgDiv = document.createElement('div');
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
                msgDiv.className = 'flex justify-center py-1';
                msgDiv.innerHTML = `
                    <div class="chat-bubble-system max-w-[90%] font-medium">
                        <p class="leading-tight">${text}</p>
                    </div>
                `;
            }

            chatWrapper.appendChild(msgDiv);
            lucide.createIcons();
            chatWrapper.scrollTop = chatWrapper.scrollHeight;
        }

        // Add smooth transitions to feature selector
        const style = document.createElement('style');
        style.innerHTML = `
            #feature-selector {
                transition: opacity 0.3s ease;
            }
            #feature-description {
                transition: opacity 0.3s ease;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>

</html>