<style>
    @media (max-width: 767px) {
        .mobile-only-btn {
            display: inline-flex !important;
        }

        .desktop-only-btn {
            display: none !important;
        }
    }

    @media (min-width: 768px) {
        .mobile-only-btn {
            display: none !important;
        }

        .desktop-only-btn {
            display: inline-flex !important;
        }
    }
</style>
<header
    class="border-b border-slate-100 bg-white/90 backdrop-blur-md shadow-[0_2px_15px_-3px_rgba(15,23,42,0.03)] sticky top-0 z-50">
    <div class="container mx-auto px-4 sm:px-6 py-4 flex items-center justify-between gap-2 sm:gap-4">

        {{-- Logo --}}
        <a href="/"
            class="flex items-center gap-2 text-sm sm:text-base font-bold tracking-tight text-slate-800 hover:opacity-90 transition duration-200">
            <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-7 sm:h-8 w-auto object-contain"
                alt="NexaBot AI Logo" />
            <span class="font-semibold text-slate-900 tracking-tight">NexaBot <span
                    class="text-green-600">AI</span></span>
        </a>

        {{-- Desktop Nav --}}
        <nav class="hidden md:flex items-center gap-1.5">

            {{-- Dropdown Solusi --}}
            <div class="relative group">
                <button
                    class="flex items-center gap-1.5 text-sm font-medium text-slate-600 px-3.5 py-2 rounded-xl transition duration-200 hover:bg-green-50 hover:text-green-700 group-hover:bg-green-50 group-hover:text-green-700 cursor-pointer">
                    Solusi
                    <svg class="w-4 h-4 transition-transform duration-300 group-hover:rotate-180" fill="none"
                        stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                    </svg>
                </button>

                {{-- Dropdown Menu --}}
                <div class="absolute top-full left-0 mt-2 bg-white border border-slate-100 rounded-2xl shadow-2xl p-3 opacity-0 invisible scale-95 -translate-y-2 group-hover:opacity-100 group-hover:visible group-hover:scale-100 group-hover:translate-y-0 transition-all duration-300 origin-top-left z-50"
                    style="width: 420px; min-width: 420px;">
                    <div class="grid grid-cols-1 gap-1">
                        <!-- WhatsApp Chatbot AI -->
                        <a href="{{ url('/whatsapp-chatbot') }}"
                            class="group/item flex items-start gap-4 p-3 rounded-xl hover:bg-slate-50/80 transition-all duration-200">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-600 group-hover/item:bg-green-600 group-hover/item:text-white transition-all duration-300 shadow-sm">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span
                                        class="text-sm font-semibold text-slate-800 group-hover/item:text-green-700 transition-colors duration-200">
                                        WhatsApp Chatbot AI
                                    </span>
                                    <span
                                        class="inline-flex items-center rounded-full bg-green-50 px-1.5 py-0.5 text-[9px] font-bold text-green-700 border border-green-100 uppercase tracking-wide">
                                        AI
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 font-medium mt-0.5 leading-relaxed">
                                    Balas percakapan pelanggan otomatis 24/7 secara natural dengan AI.
                                </p>
                            </div>
                        </a>

                        <!-- WhatsApp Automation -->
                        <a href="{{ url('/whatsapp-automation') }}"
                            class="group/item flex items-start gap-4 p-3 rounded-xl hover:bg-slate-50/80 transition-all duration-200">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-600 group-hover/item:bg-green-600 group-hover/item:text-white transition-all duration-300 shadow-sm">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span
                                    class="text-sm font-semibold text-slate-800 group-hover/item:text-green-700 transition-colors duration-200">
                                    WhatsApp Automation
                                </span>
                                <p class="text-[11px] text-slate-500 font-medium mt-0.5 leading-relaxed">
                                    Broadcast pesan massal, jadwalkan chat, & buat alur kerja otomatis.
                                </p>
                            </div>
                        </a>

                        <!-- Auto Reply WhatsApp -->
                        <a href="{{ url('/auto-reply-whatsapp') }}"
                            class="group/item flex items-start gap-4 p-3 rounded-xl hover:bg-slate-50/80 transition-all duration-200">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-600 group-hover/item:bg-green-600 group-hover/item:text-white transition-all duration-300 shadow-sm">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M3 10h10a8 8 0 018 8v2M3 10l6-6m0 16l-6-6" />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span
                                    class="text-sm font-semibold text-slate-800 group-hover/item:text-green-700 transition-colors duration-200">
                                    Auto Reply WhatsApp
                                </span>
                                <p class="text-[11px] text-slate-500 font-medium mt-0.5 leading-relaxed">
                                    Kata kunci statis dengan template balasan instan yang super cepat.
                                </p>
                            </div>
                        </a>

                        <!-- PPDB Online Otomatis -->
                        <a href="{{ url('/ppdb-online') }}"
                            class="group/item flex items-start gap-4 p-3 rounded-xl hover:bg-slate-50/80 transition-all duration-200">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-600 group-hover/item:bg-green-600 group-hover/item:text-white transition-all duration-300 shadow-sm">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M12 14l9-5-9-5-9 5m0 0l9 5m-9-5v10l9 5m0 0l9-5m-9 5v-10m0 0l-9-5m9 5l9-5" />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span
                                        class="text-sm font-semibold text-slate-800 group-hover/item:text-green-700 transition-colors duration-200">
                                        PPDB Online Otomatis
                                    </span>
                                    <span
                                        class="inline-flex items-center rounded-full bg-amber-50 px-1.5 py-0.5 text-[9px] font-bold text-amber-700 border border-amber-100 uppercase tracking-wide">
                                        Populer
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 font-medium mt-0.5 leading-relaxed">
                                    Otomatisasi pendaftaran sekolah, verifikasi data, & notifikasi calon siswa.
                                </p>
                            </div>
                        </a>

                        <!-- Manajemen Kolaborasi Tim -->
                        <a href="{{ url('/team-management') }}"
                            class="group/item flex items-start gap-4 p-3 rounded-xl hover:bg-slate-50/80 transition-all duration-200">
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-600 group-hover/item:bg-green-600 group-hover/item:text-white transition-all duration-300 shadow-sm">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span
                                        class="text-sm font-semibold text-slate-800 group-hover/item:text-green-700 transition-colors duration-200">
                                        Manajemen Kolaborasi Tim
                                    </span>
                                    <span
                                        class="inline-flex items-center rounded-full bg-blue-50 px-1.5 py-0.5 text-[9px] font-bold text-blue-700 border border-blue-100 uppercase tracking-wide">
                                        Baru
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 font-medium mt-0.5 leading-relaxed">
                                    Undang CS, admin, & manajer dengan kontrol hak akses granular.
                                </p>
                            </div>
                        </a>
                    </div>

                    <!-- Footer inside dropdown -->
                    <div
                        class="mt-2 pt-3 px-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-medium">
                        <span class="flex items-center gap-1.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Simulasi Interaktif Aktif
                        </span>
                        <a href="{{ url('/demo') }}"
                            class="font-bold text-emerald-700 hover:text-emerald-800 flex items-center gap-0.5 transition duration-200">
                            Coba Demo Gratis
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
            <a href="{{ url('/#home') }}"
                class="text-sm font-medium text-slate-600 px-3.5 py-2 rounded-xl transition duration-200 hover:bg-green-50 hover:text-green-700 {{ Request::is('/') ? 'text-green-700 bg-green-50/50 font-semibold' : '' }}">Beranda</a>
            <a href="{{ url('/#trusted-companies') }}"
                class="text-sm font-medium text-slate-600 px-3.5 py-2 rounded-xl transition duration-200 hover:bg-green-50 hover:text-green-700">Mitra</a>
            <a href="{{ url('/#features') }}"
                class="text-sm font-medium text-slate-600 px-3.5 py-2 rounded-xl transition duration-200 hover:bg-green-50 hover:text-green-700">Fitur</a>
            <a href="{{ url('/#testimonials') }}"
                class="text-sm font-medium text-slate-600 px-3.5 py-2 rounded-xl transition duration-200 hover:bg-green-50 hover:text-green-700">Testimoni</a>
            <a href="{{ url('/#pricing') }}"
                class="text-sm font-medium text-slate-600 px-3.5 py-2 rounded-xl transition duration-200 hover:bg-green-50 hover:text-green-700">Harga</a>
            <a href="{{ url('/#faq') }}"
                class="text-sm font-medium text-slate-600 px-3.5 py-2 rounded-xl transition duration-200 hover:bg-green-50 hover:text-green-700">FAQ</a>
            <!-- <a href="{{ route('founding-partner') }}"
                class="text-sm font-medium text-slate-600 px-3.5 py-2 rounded-xl transition duration-200 hover:bg-green-50 hover:text-green-700 {{ Request::is('founding-partner') ? 'text-green-700 bg-green-50/50 font-semibold' : '' }}">Founding
                Partner</a> -->
            <a href="{{ url('/blog') }}"
                class="text-sm font-medium text-slate-600 px-3.5 py-2 rounded-xl transition duration-200 hover:bg-green-50 hover:text-green-700 {{ Request::is('blog*') ? 'text-green-700 bg-green-50/50 font-semibold' : '' }}">Artikel</a>
        </nav>

        {{-- Mobile CTA --}}
        @auth
            <div class="mobile-only-btn items-center gap-1.5">
                <a href="{{ route('dashboard') }}"
                    class="inline-flex items-center rounded-full bg-green-600 px-3 py-1.5 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-green-700 active:scale-[0.97]">
                    Dashboard
                </a>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                        class="text-[11px] font-extrabold text-red-600 px-1 py-1 hover:text-red-700 transition cursor-pointer">
                        Logout
                    </button>
                </form>
                <img src="{{ Auth::user()->avatar ?? 'https://www.gravatar.com/avatar/' . md5(strtolower(trim(Auth::user()->email))) . '?d=mp' }}"
                    class="h-6 w-6 rounded-full border border-slate-200 object-cover shrink-0"
                    alt="{{ Auth::user()->name }}">
            </div>
        @else
            <div class="mobile-only-btn items-center gap-1.5">
                <a href="{{ route('login') }}"
                    class="inline-flex items-center rounded-full border border-slate-200 px-3 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-50 transition active:scale-[0.97]">
                    Login
                </a>
                <a href="{{ route('register') }}"
                    class="inline-flex items-center gap-1 rounded-full bg-green-600 px-3.5 py-1.5 text-[11px] font-bold text-white transition hover:bg-green-700 active:scale-[0.97]">
                    <span>Mulai</span>
                </a>
            </div>
        @endauth

        {{-- Desktop CTA --}}
        @auth
            <div class="desktop-only-btn items-center gap-4">
                <a href="{{ route('dashboard') }}"
                    class="text-sm font-semibold text-slate-700 px-4 py-2.5 rounded-full border border-slate-200 hover:bg-slate-50 transition hover:scale-[1.02] active:scale-[0.98]">
                    Dashboard
                </a>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                        class="text-sm font-semibold text-red-600 hover:text-red-700 transition cursor-pointer">
                        Logout
                    </button>
                </form>
                <img src="{{ Auth::user()->avatar ?? 'https://www.gravatar.com/avatar/' . md5(strtolower(trim(Auth::user()->email))) . '?d=mp' }}"
                    class="h-9 w-9 rounded-full border border-slate-200 object-cover shrink-0"
                    alt="{{ Auth::user()->name }}">
            </div>
        @else
            <div class="desktop-only-btn items-center gap-3">
                <a href="{{ route('login') }}"
                    class="text-sm font-semibold text-slate-700 px-4 py-2.5 rounded-full border border-slate-200 hover:bg-slate-50 transition hover:scale-[1.02] active:scale-[0.98]">
                    Login
                </a>
                <a href="{{ route('register') }}"
                    class="inline-flex items-center gap-2 rounded-full bg-green-600 px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-green-600/10 transition duration-300 hover:bg-green-700 hover:scale-[1.02] active:scale-[0.98]">
                    Mulai Sekarang
                </a>
            </div>
        @endauth
    </div>
</header>