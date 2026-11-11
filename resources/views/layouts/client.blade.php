<!DOCTYPE html>
<html lang="id" class="{{ session('client_theme') === 'dark' ? 'dark' : '' }}">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>@yield('title', 'Client Portal') — NexaBot AI</title>
    <meta name="description" content="Portal Client NexaBot AI - Kelola Langganan, Tagihan, dan Profil Anda." />
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    
    @vite(['resources/css/app.css'])
    
    <script src="https://unpkg.com/lucide@latest"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] {
            display: none !important;
        }

        body {
            font-family: 'Plus Jakarta Sans', 'Outfit', sans-serif;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* Glassmorphism Classes */
        .glass-panel {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(226, 232, 240, 0.8);
        }

        .dark .glass-panel {
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(51, 65, 85, 0.5);
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.45);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(226, 232, 240, 0.6);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.03);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .dark .glass-card {
            background: rgba(30, 41, 59, 0.4);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(51, 65, 85, 0.4);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.2);
        }

        .glass-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(16, 185, 129, 0.08);
            border-color: rgba(16, 185, 129, 0.3);
        }

        .dark .glass-card:hover {
            box-shadow: 0 8px 30px rgba(16, 185, 129, 0.15);
            border-color: rgba(16, 185, 129, 0.4);
        }

        /* Custom scrollbars */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(156, 163, 175, 0.3);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(156, 163, 175, 0.5);
        }

        /* Sidebar active states */
        .sidebar-item-active {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(5, 150, 105, 0.05) 100%);
            color: #059669 !important;
            border-left: 4px solid #10b981;
        }

        .dark .sidebar-item-active {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(5, 150, 105, 0.05) 100%);
            color: #34d399 !important;
            border-left: 4px solid #34d399;
        }
    </style>
</head>

<body class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 flex flex-col lg:flex-row lg:overflow-hidden">

    {{-- Mobile Sidebar Backdrop --}}
    <div id="mobile-backdrop" class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm z-40 hidden lg:hidden" onclick="toggleMobileSidebar()"></div>

    {{-- Sidebar Layout --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 w-72 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex flex-col z-50 transform -translate-x-full lg:translate-x-0 lg:static lg:h-screen lg:shrink-0 transition-transform duration-300 ease-in-out">
        
        {{-- Logo --}}
        <div class="h-20 px-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
            <a href="/" class="flex items-center gap-2.5 hover:opacity-90 transition">
                <span class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center shrink-0">
                    <i data-lucide="antigravity" class="w-5 h-5 text-white"></i>
                </span>
                <span class="font-extrabold text-base text-slate-900 dark:text-white">NexaBot <span class="text-emerald-500">Portal</span></span>
            </a>
            <button class="lg:hidden p-1 text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg" onclick="toggleMobileSidebar()">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        {{-- Client Details Card --}}
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 overflow-hidden flex items-center justify-center border border-slate-200 dark:border-slate-700">
                    @if(isset($currentClient) && $currentClient->company_logo)
                        <img src="{{ asset('storage/' . $currentClient->company_logo) }}" class="w-full h-full object-cover" alt="Logo">
                    @else
                        <i data-lucide="building" class="w-5 h-5 text-emerald-500"></i>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">
                        {{ $currentClient->company_name ?? 'Perusahaan Client' }}
                    </h4>
                    <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400 truncate">
                        {{ $currentClient->owner_name ?? 'Owner Name' }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Navigation Menu --}}
        <nav class="flex-1 px-4 py-6 overflow-y-auto space-y-6">
            <div>
                <span class="px-3 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mb-3">Menu Utama</span>
                <div class="space-y-1">
                    
                    {{-- Dashboard Overview --}}
                    @if(Auth::user()->can('client.dashboard'))
                        <a href="{{ route('client.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm text-slate-650 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-white transition duration-200 {{ Request::routeIs('client.dashboard') ? 'sidebar-item-active' : '' }}">
                            <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                            <span>Dashboard Overview</span>
                        </a>
                    @endif

                    {{-- Subscription Status --}}
                    @if(Auth::user()->can('client.subscription'))
                        <a href="{{ route('client.subscription') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm text-slate-650 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-white transition duration-200 {{ Request::routeIs('client.subscription') ? 'sidebar-item-active' : '' }}">
                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                            <span>Status Langganan</span>
                        </a>
                    @endif

                    {{-- Billing & Invoices --}}
                    @if(Auth::user()->can('client.billing'))
                        <a href="{{ route('client.billing') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm text-slate-650 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-white transition duration-200 {{ Request::routeIs('client.billing') || Request::routeIs('client.billing.invoice') ? 'sidebar-item-active' : '' }}">
                            <i data-lucide="receipt" class="w-4 h-4"></i>
                            <span>Riwayat Tagihan</span>
                        </a>
                    @endif

                    {{-- Profile Settings --}}
                    @if(Auth::user()->can('client.profile'))
                        <a href="{{ route('client.profile') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm text-slate-650 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-white transition duration-200 {{ Request::routeIs('client.profile') ? 'sidebar-item-active' : '' }}">
                            <i data-lucide="building-2" class="w-4 h-4"></i>
                            <span>Profil Perusahaan</span>
                        </a>
                    @endif

                    {{-- Notifications --}}
                    <a href="{{ route('client.notifications') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm text-slate-650 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-white transition duration-200 {{ Request::routeIs('client.notifications') ? 'sidebar-item-active' : '' }}">
                        <i data-lucide="bell" class="w-4 h-4"></i>
                        <span>Pusat Notifikasi</span>
                    </a>

                    {{-- Settings --}}
                    @if(Auth::user()->can('client.settings'))
                        <a href="{{ route('client.settings') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm text-slate-650 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-white transition duration-200 {{ Request::routeIs('client.settings') ? 'sidebar-item-active' : '' }}">
                            <i data-lucide="sliders" class="w-4 h-4"></i>
                            <span>Pengaturan Portal</span>
                        </a>
                    @endif

                    {{-- Support Placeholder --}}
                    <a href="{{ route('client.support') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm text-slate-650 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-white transition duration-200 {{ Request::routeIs('client.support') ? 'sidebar-item-active' : '' }}">
                        <i data-lucide="life-buoy" class="w-4 h-4"></i>
                        <span>Pusat Bantuan</span>
                    </a>

                </div>
            </div>
        </nav>

        {{-- Sidebar Footer --}}
        <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-9 h-9 rounded-full bg-slate-200 dark:bg-slate-800 flex items-center justify-center shrink-0">
                    <i data-lucide="user" class="w-4 h-4 text-slate-600 dark:text-slate-400"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-slate-850 dark:text-slate-250 truncate">{{ Auth::user()->name }}</p>
                    <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">{{ Auth::user()->email }}</p>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/20 dark:hover:bg-rose-950/40 text-rose-600 dark:text-rose-450 rounded-xl font-bold text-xs transition duration-200">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                    <span>Log Out</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Panel Layout --}}
    <div class="flex-1 flex flex-col min-w-0 lg:overflow-hidden lg:h-screen h-auto">
        
        {{-- Navbar Header --}}
        <header class="h-20 bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800 px-6 flex items-center justify-between shrink-0 sticky top-0 z-40">
            <div class="flex items-center gap-4">
                <button class="lg:hidden p-2 text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer" onclick="toggleMobileSidebar()">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
                <h2 class="text-base lg:text-lg font-extrabold text-slate-900 dark:text-white tracking-tight">
                    @yield('page_title', 'Client Dashboard')
                </h2>
            </div>

            <div class="flex items-center gap-4">
                <div class="hidden sm:flex flex-col text-right">
                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ Auth::user()->name }}</span>
                    <span class="text-[10px] text-emerald-650 dark:text-emerald-450 font-bold flex items-center justify-end gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Client Access
                    </span>
                </div>
            </div>
        </header>

        {{-- Main Content Scroll Area --}}
        <main class="flex-1 overflow-y-auto bg-slate-50/50 dark:bg-slate-950/20 p-6">
            @if(session('success'))
                <div class="mb-5 p-4 bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/30 text-emerald-700 dark:text-emerald-400 rounded-2xl flex items-center gap-3 text-sm font-semibold">
                    <i data-lucide="check-circle" class="w-5 h-5 text-emerald-500 shrink-0"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 p-4 bg-rose-50 dark:bg-rose-950/20 border border-rose-100 dark:border-rose-900/30 text-rose-700 dark:text-rose-450 rounded-2xl flex items-center gap-3 text-sm font-semibold">
                    <i data-lucide="x-circle" class="w-5 h-5 text-rose-500 shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        // Init Lucide Icons
        lucide.createIcons();

        // Toggle Sidebar on mobile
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
    </script>
    @yield('scripts')
</body>

</html>
