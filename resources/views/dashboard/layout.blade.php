<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>@yield('title', 'Dashboard') — NexaBot AI</title>
    <meta name="description" content="Dashboard Customer NexaBot AI - Kelola WhatsApp Chatbot dan AI Automation." />
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Alpine.js CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] {
            display: none !important;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
        }

        .whatsapp-green-gradient {
            background: linear-gradient(135deg, #128C7E 0%, #25D366 100%);
        }

        .sidebar-active {
            background-color: rgba(22, 163, 74, 0.08);
            color: #16a34a;
            border-left: 4px solid #16a34a;
        }

        .sidebar-inactive {
            color: #64748b;
            border-left: 4px solid transparent;
        }

        .sidebar-inactive:hover {
            background-color: #f1f5f9;
            color: #334155;
        }

        .coming-soon-btn {
            opacity: 0.65;
            cursor: not-allowed;
        }
    </style>
</head>
                        <div
                            class="absolute right-0 mt-2 bg-white border border-slate-100 rounded-2xl shadow-xl p-2 opacity-0 invisible scale-95 group-hover:opacity-100 group-hover:visible group-hover:scale-100 transition-all duration-200 z-50 w-48">
                            <a href="{{ route('dashboard.profile') }}"
                                class="flex items-center gap-2 px-3 py-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700">
                                <i data-lucide="user" class="w-4 h-4 text-slate-400"></i> Profil Saya
                            </a>
                            <a href="{{ route('dashboard.subscription') }}"
                                class="flex items-center gap-2 px-3 py-2 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700">
                                <i data-lucide="credit-card" class="w-4 h-4 text-slate-400"></i> Langganan
                            </a>
                            <div class="h-px bg-slate-50 my-1"></div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="w-full flex items-center gap-2 px-3 py-2 hover:bg-red-50 text-red-600 rounded-xl text-xs font-bold text-left cursor-pointer">
                                    <i data-lucide="log-out" class="w-4 h-4 text-red-400"></i> Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>
        @endif

        {{-- Content Area --}}
        <main
            class="flex-1 {{ (Auth::check() && Auth::user()->onboarding_completed) ? 'overflow-y-auto p-6 md:p-8 pb-12' : 'overflow-y-auto p-0 m-0' }}">
            {{-- Alerts / Success / Warning Messages --}}
            @if(Auth::check() && Auth::user()->onboarding_completed)
                @if (session('success'))
                    <div
                        class="mb-6 p-4 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-2xl flex items-start gap-3 text-sm animate-fadeIn">
                        <i data-lucide="check-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <div class="font-semibold">{{ session('success') }}</div>
                    </div>
                @endif

                @if (session('warning'))
                    <div
                        class="mb-6 p-4 bg-amber-50 border border-amber-100 text-amber-700 rounded-2xl flex items-start gap-3 text-sm animate-fadeIn animate-pulse">
                        <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <div class="font-semibold">{{ session('warning') }}</div>
                    </div>
                @endif

                @if (session('error'))
                    <div
                        class="mb-6 p-4 bg-red-50 border border-red-100 text-red-700 rounded-2xl flex items-start gap-3 text-sm animate-fadeIn">
                        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <div class="font-semibold">{{ session('error') }}</div>
                    </div>
                @endif
            @endif

            @yield('content')
        </main>

    </div>

    {{-- Help Center Modal --}}
    <div id="help-center-modal"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[9999] hidden flex items-center justify-center p-4">
        <div
            class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl overflow-hidden border border-slate-100 flex flex-col max-h-[85vh]">
            {{-- Modal Header --}}
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="help-circle" class="w-5 h-5 text-green-650"></i>
                    <h3 class="text-base font-extrabold text-slate-800">Pusat Bantuan NexaBot</h3>
                </div>
                <button onclick="closeHelpModal()"
                    class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            {{-- Tabs --}}
            <div class="flex border-b border-slate-100 px-6 bg-slate-50/30">
                <button id="tab-btn-panduan" onclick="switchHelpTab('panduan')"
                    class="px-4 py-3 text-xs font-bold border-b-2 border-green-600 text-green-600 focus:outline-none transition">
                    Panduan Memulai
                </button>
                <button id="tab-btn-faq" onclick="switchHelpTab('faq')"
                    class="px-4 py-3 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-700 focus:outline-none transition">
                    FAQ Bantuan
                </button>
            </div>

            {{-- Content Panel --}}
            <div class="flex-1 overflow-y-auto p-6 space-y-6">
                {{-- Panduan Content --}}
                <div id="help-content-panduan" class="space-y-4">
                    <h4 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <span
                            class="w-5 h-5 rounded-full bg-green-550/10 flex items-center justify-center text-green-600 text-xs font-extrabold">1</span>
                        Hubungkan WhatsApp Anda
                    </h4>
                    <p class="text-xs text-slate-500 leading-relaxed ml-7">
                        Pergi ke menu <strong>WhatsApp Devices</strong>, lalu hubungkan nomor WhatsApp Anda. Pindai kode
                        QR yang muncul menggunakan aplikasi WhatsApp di ponsel Anda melalui fitur Linked Devices.
                    </p>

                    <h4 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <span
                            class="w-5 h-5 rounded-full bg-green-550/10 flex items-center justify-center text-green-600 text-xs font-extrabold">2</span>
                        Konfigurasikan AI Settings & Provider
                    </h4>
                    <p class="text-xs text-slate-500 leading-relaxed ml-7">
                        Pilih provider AI Anda (seperti Google Gemini, Grok, OpenRouter, atau Ollama) di halaman
                        <strong>AI Settings</strong>. Hubungkan API key Anda atau gunakan key default untuk memulai.
                        Ketik system prompt untuk menentukan kepribadian AI Anda.
                    </p>

                    <h4 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <span
                            class="w-5 h-5 rounded-full bg-green-550/10 flex items-center justify-center text-green-600 text-xs font-extrabold">3</span>
                        Latih AI dengan Data Bisnis Anda
                    </h4>
                    <p class="text-xs text-slate-500 leading-relaxed ml-7">
                        Di menu <strong>Data AI</strong>, tambahkan informasi dasar bisnis Anda seperti jam operasional,
                        nama bisnis, deskripsi layanan, dan kebijakan pengembalian. AI akan otomatis membaca data ini
                        untuk membalas pertanyaan pelanggan secara akurat.
                    </p>

                    <h4 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <span
                            class="w-5 h-5 rounded-full bg-green-550/10 flex items-center justify-center text-green-600 text-xs font-extrabold">4</span>
                        Uji Coba AI
                    </h4>
                    <p class="text-xs text-slate-500 leading-relaxed ml-7">
                        Gunakan fitur <strong>Test Chat</strong> di halaman <strong>AI Settings</strong> untuk
                        mensimulasikan obrolan dengan asisten AI Anda secara real-time berdasarkan Data Bisnis yang
                        telah dimasukkan.
                    </p>
                </div>

                {{-- FAQ Content --}}
                <div id="help-content-faq" class="space-y-4 hidden">
                    <div class="border border-slate-100 rounded-2xl p-4 bg-slate-50/30">
                        <h5 class="text-xs font-extrabold text-slate-800">Bagaimana cara kerja Auto Reply WhatsApp
                            NexaBot?</h5>
                        <p class="text-[11px] text-slate-500 mt-2 leading-relaxed">
                            Ketika pelanggan mengirim pesan ke nomor WhatsApp Anda yang terhubung, web-hook dari NexaBot
                            akan menerima pesan tersebut, menanyakannya ke AI yang sudah dilatih dengan Data Bisnis
                            Anda, lalu mengirimkan jawabannya kembali secara otomatis.
                        </p>
                    </div>

                    <div class="border border-slate-100 rounded-2xl p-4 bg-slate-50/30">
                        <h5 class="text-xs font-extrabold text-slate-800">Apakah saya perlu membiarkan browser tetap
                            terbuka?</h5>
                        <p class="text-[11px] text-slate-500 mt-2 leading-relaxed">
                            Tidak. Setelah WhatsApp Anda terhubung dan statusnya "Connected", semua proses berjalan di
                            server cloud kami secara 24/7 tanpa perlu menyalakan PC atau browser Anda.
                        </p>
                    </div>

                    <div class="border border-slate-100 rounded-2xl p-4 bg-slate-50/30">
                        <h5 class="text-xs font-extrabold text-slate-800">Bagaimana cara menghentikan AI saat ingin
                            membalas manual?</h5>
                        <p class="text-[11px] text-slate-500 mt-2 leading-relaxed">
                            Anda bisa membalas chat secara manual langsung dari menu <strong>Inbox</strong>. Jika Anda
                            mengirim chat manual, AI akan berhenti otomatis selama beberapa menit agar tidak menimpa
                            balasan Anda. Anda juga bisa menonaktifkan AI sementara dari halaman AI Settings.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex justify-end">
                <button onclick="closeHelpModal()"
                    class="px-5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
        // Toggle Mobile Sidebar
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('mobile-backdrop');

            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        // Help Modal Logic
        function showHelpModal(tab = 'panduan') {
            const modal = document.getElementById('help-center-modal');
            modal.classList.remove('hidden');
            switchHelpTab(tab);
        }

        function closeHelpModal() {
            const modal = document.getElementById('help-center-modal');
            modal.classList.add('hidden');
        }

        function switchHelpTab(tab) {
            const tabPanduan = document.getElementById('tab-btn-panduan');
            const tabFaq = document.getElementById('tab-btn-faq');
            const contentPanduan = document.getElementById('help-content-panduan');
            const contentFaq = document.getElementById('help-content-faq');

            if (tab === 'panduan') {
                tabPanduan.className = "px-4 py-3 text-xs font-bold border-b-2 border-green-600 text-green-600 focus:outline-none transition cursor-pointer";
                tabFaq.className = "px-4 py-3 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-700 focus:outline-none transition cursor-pointer";
                contentPanduan.classList.remove('hidden');
                contentFaq.classList.add('hidden');
            } else {
                tabPanduan.className = "px-4 py-3 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-700 focus:outline-none transition cursor-pointer";
                tabFaq.className = "px-4 py-3 text-xs font-bold border-b-2 border-green-600 text-green-600 focus:outline-none transition cursor-pointer";
                contentPanduan.classList.add('hidden');
                contentFaq.classList.remove('hidden');
            }
        }

        // Initialize Lucide Icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</body>

</html>