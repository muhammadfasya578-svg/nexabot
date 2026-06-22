<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login — NexaBot AI</title>
    <meta name="description" content="Masuk ke dashboard NexaBot AI menggunakan akun Google Anda." />
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
        }

        .whatsapp-green-gradient {
            background: linear-gradient(135deg, #128C7E 0%, #25D366 100%);
        }
    </style>
</head>

<body class="min-h-screen bg-slate-50">
    <div class="min-h-screen w-full relative overflow-hidden flex items-center justify-center p-4 sm:p-6 lg:p-8">
        {{-- Decorative Background Glows --}}
        <div
            class="absolute top-0 left-0 w-96 h-96 bg-green-200/30 rounded-full blur-3xl -translate-x-1/2 -translate-y-1/2 pointer-events-none">
        </div>
        <div
            class="absolute bottom-0 right-0 w-96 h-96 bg-emerald-200/20 rounded-full blur-3xl translate-x-1/2 translate-y-1/2 pointer-events-none">
        </div>

        <div class="w-full max-w-md relative z-10">
        {{-- Card Container --}}
        <div
            class="bg-white rounded-3xl border border-slate-100 shadow-[0_20px_50px_-12px_rgba(15,23,42,0.08)] overflow-hidden">

            {{-- Header/Banner --}}
            <div class="p-8 text-center border-b border-slate-50 bg-slate-50/50">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 mb-4 hover:opacity-90 transition">
                    <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-10 w-auto object-contain"
                        alt="NexaBot AI Logo" />
                    <span class="font-bold text-lg text-slate-900">NexaBot <span class="text-green-600">AI</span></span>
                </a>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                    {{ (request()->routeIs('register') || request()->query('mode') === 'register') ? 'Daftar Akun Baru' : 'Selamat Datang Kembali' }}
                </h1>
                <p class="text-xs text-slate-400 mt-1.5 font-medium">
                    {{ (request()->routeIs('register') || request()->query('mode') === 'register') ? 'Mulai otomatisasi WhatsApp bisnis Anda secara instan' : 'Masuk ke Dashboard Customer NexaBot AI' }}
                </p>
            </div>

            {{-- Body --}}
            <div class="p-8">
                {{-- Status / Error Flash Messages --}}
                @if (session('error'))
                    <div
                        class="mb-6 p-4 bg-red-50 border border-red-100 rounded-2xl flex items-start gap-3 text-red-600 animate-fadeIn">
                        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <div class="text-xs font-semibold leading-relaxed">
                            {{ session('error') }}
                        </div>
                    </div>
                @endif

                @if (session('success'))
                    <div
                        class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-2xl flex items-start gap-3 text-emerald-600 animate-fadeIn">
                        <i data-lucide="check-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <div class="text-xs font-semibold leading-relaxed">
                            {{ session('success') }}
                        </div>
                    </div>
                @endif

                {{-- Sign In Buttons --}}
                <div id="normal-login-section" class="space-y-4">
                    <a href="{{ route('auth.google') }}"
                        class="w-full flex items-center justify-center gap-3 px-6 py-3.5 border border-slate-200 rounded-2xl bg-white hover:bg-slate-50 active:scale-[0.98] font-bold text-sm text-slate-700 shadow-sm transition-all duration-200">
                        {{-- Custom Google Icon --}}
                        <svg class="h-5 w-5" viewBox="0 0 24 24" width="24" height="24"
                            xmlns="http://www.w3.org/2000/svg">
                            <g transform="matrix(1, 0, 0, 1, 0, 0)">
                                <path
                                    d="M21.35,11.1H12v2.7h5.38C16.88,16.63,14.7,18,12,18c-3.3,0-6-2.7-6-6s2.7-6,6-6c1.55,0,2.97,0.59,4.05,1.55l2-2C16.3,3.75,14.28,3,12,3C7.03,3,3,7.03,3,12s4.03,9,9,9c4.75,0,8.75-3.43,8.75-8.9C20.75,11.75,21.35,11.1,21.35,11.1z"
                                    fill="#4285F4" />
                                <path
                                    d="M3.18,7.66l2.7,1.98C6.63,8.08,8.08,6.63,10,6.63c1.55,0,2.97,0.59,4.05,1.55l2-2C14.3,4.35,12.28,3.6,10,3.6C6.68,3.6,3.88,5.27,3.18,7.66z"
                                    fill="#EA4335" />
                                <path
                                    d="M12,20.4c2.28,0,4.3-0.75,6.05-2.03l-2.03-2.03c-1.08,0.96-2.5,1.55-4.02,1.55c-1.92,0-3.37-1.45-4.12-3.02l-2.7,1.98C3.88,18.73,6.68,20.4,12,20.4z"
                                    fill="#34A853" />
                                <path
                                    d="M20.75,12.1c0-0.55-0.05-1.1-0.15-1.63H12v3.1h4.92c-0.21,1.11-0.83,2.05-1.78,2.68l2.03,2.03C18.98,16.8,20.75,14.65,20.75,12.1z"
                                    fill="#FBBC05" />
                            </g>
                        </svg>
                        {{ (request()->routeIs('register') || request()->query('mode') === 'register') ? 'Daftar dengan Google' : 'Masuk dengan Google' }}
                    </a>

                    @if(!request()->routeIs('register') && request()->query('mode') !== 'register')
                        <button type="button" onclick="toggleLoginMode('team')"
                            class="w-full flex items-center justify-center gap-3 px-6 py-3.5 border border-dashed border-slate-200 rounded-2xl bg-slate-50/30 hover:bg-slate-50 hover:border-slate-300 active:scale-[0.98] font-bold text-sm text-slate-600 transition-all duration-200">
                            <i data-lucide="users" class="w-4 h-4 text-slate-500"></i>
                            Login Sebagai Anggota Tim
                        </button>
                    @endif
                </div>

                {{-- Team Login Mode --}}
                <form id="team-login-section" action="{{ route('login.team.submit') }}" method="POST"
                    class="hidden space-y-4">
                    @csrf
                    <div>
                        <label for="workspace_slug"
                            class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Workspace
                            Slug</label>
                        <input type="text" id="workspace_slug" name="workspace_slug" required
                            placeholder="Contoh: Nexabot Team"
                            class="w-full px-4 py-3 border border-slate-200 rounded-2xl text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all" />
                    </div>
                    <div>
                        <label for="email"
                            class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Email
                            Terdaftar</label>
                        <input type="email" id="email" name="email" required placeholder="Contoh: cs@gmail.com"
                            class="w-full px-4 py-3 border border-slate-200 rounded-2xl text-sm focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all" />
                    </div>

                    {{-- Panduan Login Tim --}}
                    <div class="p-4 bg-slate-50 border border-slate-150 rounded-2xl text-[11px] leading-relaxed text-slate-500 space-y-1.5">
                        <span class="font-bold text-slate-700 block">💡 Panduan Login Anggota Tim:</span>
                        <ul class="list-decimal pl-4 space-y-1">
                            <li>Dapatkan <strong>Workspace Slug</strong> dari pemilik akun (bisa dilihat di dashboard menu Tim).</li>
                            <li>Masukkan <strong>Email Anda</strong> yang telah didaftarkan/diundang oleh pemilik.</li>
                            <li>Gunakan login dengan Google yang terhubung ke email tersebut.</li>
                        </ul>
                    </div>

                    <button type="submit"
                        class="w-full flex items-center justify-center gap-3 px-6 py-3.5 bg-green-600 hover:bg-green-700 active:scale-[0.98] font-bold text-sm text-white rounded-2xl shadow-md hover:shadow-lg transition-all duration-200">
                        {{-- Custom Google Icon (White) --}}
                        <svg class="h-5 w-5 fill-current" viewBox="0 0 24 24" width="24" height="24"
                            xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M21.35,11.1H12v2.7h5.38C16.88,16.63,14.7,18,12,18c-3.3,0-6-2.7-6-6s2.7-6,6-6c1.55,0,2.97,0.59,4.05,1.55l2-2C16.3,3.75,14.28,3,12,3C7.03,3,3,7.03,3,12s4.03,9,9,9c4.75,0,8.75-3.43,8.75-8.9C20.75,11.75,21.35,11.1,21.35,11.1z" />
                        </svg>
                        Login Tim dengan Google
                    </button>

                    <button type="button" onclick="toggleLoginMode('normal')"
                        class="w-full text-center text-xs font-semibold text-slate-400 hover:text-slate-600 transition pt-2">
                        ← Kembali ke Login Utama
                    </button>
                </form>

                {{-- Feature list --}}
                <div class="mt-8 pt-6 border-t border-slate-50 space-y-3">
                    <div class="flex items-center gap-3 text-slate-500">
                        <div
                            class="w-6 h-6 rounded-full bg-green-50 text-green-600 flex items-center justify-center shrink-0">
                            <i data-lucide="check" class="w-4 h-4"></i>
                        </div>
                        <span class="text-xs font-semibold">Akses Dashboard SaaS Instan</span>
                    </div>
                    <div class="flex items-center gap-3 text-slate-500">
                        <div
                            class="w-6 h-6 rounded-full bg-green-50 text-green-600 flex items-center justify-center shrink-0">
                            <i data-lucide="check" class="w-4 h-4"></i>
                        </div>
                        <span class="text-xs font-semibold">Integrasi WhatsApp & AI Termudah</span>
                    </div>
                    <div class="flex items-center gap-3 text-slate-500">
                        <div
                            class="w-6 h-6 rounded-full bg-green-50 text-green-600 flex items-center justify-center shrink-0">
                            <i data-lucide="check" class="w-4 h-4"></i>
                        </div>
                        <span class="text-xs font-semibold">Manajemen Paket Berlangganan</span>
                    </div>
                </div>
            </div>

            {{-- Footer inside card --}}
            <div
                class="px-8 py-4 bg-slate-50/50 border-t border-slate-50 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                @if(request()->routeIs('register') || request()->query('mode') === 'register')
                    <span>Sudah punya akun? <a href="{{ route('login') }}"
                            class="text-green-600 font-bold hover:underline">Masuk</a></span>
                @else
                    <span>Belum punya akun? <a href="{{ route('register') }}"
                            class="text-green-600 font-bold hover:underline">Daftar</a></span>
                @endif
                <a href="{{ route('home') }}" class="hover:text-green-600 transition">Kembali ke Beranda</a>
            </div>
        </div>
    </div>
</div>

    <script>
        // Initialize Lucide Icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        function toggleLoginMode(mode) {
            const normal = document.getElementById('normal-login-section');
            const team = document.getElementById('team-login-section');
            if (mode === 'team') {
                normal.classList.add('hidden');
                team.classList.remove('hidden');
            } else {
                team.classList.add('hidden');
                normal.classList.remove('hidden');
            }
        }
    </script>
</body>

</html>