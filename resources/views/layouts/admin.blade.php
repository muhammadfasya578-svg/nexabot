<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>@yield('title', 'Admin Overview') — NexaBot Super Admin</title>
    <meta name="description"
        content="Super Admin Dashboard NexaBot - Pusat Pengelolaan Platform SaaS WhatsApp AI Automation." />
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <script src="https://cdn.jsdelivr.net/npm/lucide@0.321.0/dist/umd/lucide.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <script>
        // Enforce light mode (white and green theme)
        document.documentElement.classList.remove('dark');
        localStorage.setItem('theme', 'light');
    </script>

    <style>
        [x-cloak] {
            display: none !important;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        a {
            text-decoration: none !important;
        }

        /* ─── Bootstrap Conflict Neutralizers ─────────────────────────────── */

        /* Prevent Bootstrap Reboot from adding unwanted paragraph/heading margins */
        p { margin-bottom: 0; }
        h1, h2, h3, h4, h5, h6 { margin-top: 0; margin-bottom: 0; }

        /* Neutralize Bootstrap Reboot `button { border-radius: 0; }` overriding Tailwind @layer utilities */
        button.rounded { border-radius: 0.25rem; }
        button.rounded-md { border-radius: 0.375rem; }
        button.rounded-lg { border-radius: 0.5rem; }
        button.rounded-xl { border-radius: 0.75rem; }
        button.rounded-2xl { border-radius: 1rem; }
        button.rounded-3xl { border-radius: 1.5rem; }
        button.rounded-full { border-radius: 9999px; }

        /* Bootstrap container override – let the main layout handle padding */
        .container-fluid {
            padding-left: 0 !important;
            padding-right: 0 !important;
        }

        /* Fix Bootstrap row negative-margin overflow */
        .row {
            --bs-gutter-x: 1.5rem;
            margin-left: calc(-0.5 * var(--bs-gutter-x));
            margin-right: calc(-0.5 * var(--bs-gutter-x));
        }

        /* Alert emerald (custom Bootstrap alert variant) */
        .alert-emerald {
            background-color: rgba(22, 163, 74, 0.08) !important;
            border-color: rgba(22, 163, 74, 0.25) !important;
            color: #15803d !important;
        }

        /* Badge styles */
        .badge {
            font-weight: 700 !important;
            letter-spacing: 0.03em !important;
        }

        /* text-muted override */
        .text-muted {
            color: #94a3b8 !important;
        }

        /* Input group styling */
        .input-group-text {
            background-color: #f8fafc !important;
            border-color: #e2e8f0 !important;
            color: #64748b !important;
            font-size: 0.75rem !important;
            font-weight: 600 !important;
        }

        .input-group > .form-control:focus {
            z-index: 3;
        }

        /* Dropdown menus */
        .dropdown-menu {
            border: 1px solid rgba(22, 163, 74, 0.1) !important;
            border-radius: 1rem !important;
            box-shadow: 0 8px 30px -4px rgba(15, 23, 42, 0.1), 0 4px 12px -2px rgba(15, 23, 42, 0.06) !important;
            font-size: 0.75rem !important;
        }

        .dropdown-item {
            font-weight: 600 !important;
            color: #475569 !important;
            border-radius: 0.5rem !important;
        }

        .dropdown-item:hover {
            background-color: #f8fafc !important;
            color: #0f172a !important;
        }

        /* Bootstrap pagination (used by $clients->links()) */
        .pagination {
            gap: 4px !important;
        }

        .page-link {
            border-radius: 0.5rem !important;
            border-color: #e2e8f0 !important;
            color: #475569 !important;
            font-size: 0.75rem !important;
            font-weight: 600 !important;
            padding: 0.375rem 0.75rem !important;
        }

        .page-link:hover {
            background-color: #f1f5f9 !important;
            border-color: #16a34a !important;
            color: #16a34a !important;
        }

        .page-item.active .page-link {
            background-color: #16a34a !important;
            border-color: #16a34a !important;
            color: #ffffff !important;
        }


        /* Glow spots like landing page */
        .glow-spot-green {
            filter: blur(120px);
            background: radial-gradient(circle, rgba(22, 163, 74, 0.12) 0%, rgba(22, 163, 74, 0.02) 100%);
        }

        /* Glassmorphism Classes (adapted from landing page) */
        .glass-panel {
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(22, 163, 74, 0.12);
        }

        .dark .glass-panel {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(52, 211, 153, 0.12);
        }

        /* Cards customization */
        .card {
            border: 1px solid rgba(22, 163, 74, 0.08) !important;
            border-radius: 1.25rem !important;
            box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.02), 0 2px 8px -1px rgba(15, 23, 42, 0.02) !important;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px -4px rgba(15, 23, 42, 0.04), 0 4px 12px -2px rgba(15, 23, 42, 0.03) !important;
        }

        .dark .card {
            background-color: #0f172a !important;
            border-color: rgba(52, 211, 153, 0.08) !important;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.15), 0 2px 8px -1px rgba(0, 0, 0, 0.1) !important;
        }

        /* Inputs and Form Controls styling */
        .form-control,
        .form-select {
            border-radius: 0.75rem !important;
            border-color: #e2e8f0 !important;
            background-color: #f8fafc !important;
            font-size: 0.75rem !important;
            font-weight: 500 !important;
            padding: 0.625rem 1rem !important;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }

        .dark .form-control,
        .dark .form-select {
            border-color: #334155 !important;
            background-color: #0f172a !important;
            color: #f8fafc !important;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #16a34a !important;
            background-color: #ffffff !important;
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.1) !important;
            outline: none !important;
        }

        .dark .form-control:focus,
        .dark .form-select:focus {
            border-color: #34d399 !important;
            background-color: #0b0f19 !important;
            box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.15) !important;
        }

        /* Custom buttons styling like landing page */
        .btn-emerald {
            background-color: #16a34a !important;
            border-color: #16a34a !important;
            color: #ffffff !important;
            border-radius: 0.75rem !important;
            transition: all 0.2s ease-in-out !important;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.2) !important;
        }

        .btn-emerald:hover {
            background-color: #15803d !important;
            border-color: #15803d !important;
            transform: translateY(-1px) !important;
            box-shadow: 0 6px 20px rgba(22, 163, 74, 0.3) !important;
        }

        .btn-outline-slate {
            border-color: #e2e8f0 !important;
            color: #475569 !important;
            border-radius: 0.75rem !important;
            transition: all 0.2s ease-in-out !important;
        }

        .dark .btn-outline-slate {
            border-color: #334155 !important;
            color: #94a3b8 !important;
        }

        .btn-outline-slate:hover {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
        }

        .dark .btn-outline-slate:hover {
            background-color: #1e293b !important;
            color: #ffffff !important;
        }

        /* Button & Input resets for Tailwind-styled components (Preflight is disabled) */
        @layer base {
            button:not(.btn) {
                background: transparent;
                border: none;
                padding: 0;
                margin: 0;
                font: inherit;
                color: inherit;
                appearance: none;
                -webkit-appearance: none;
                outline: none;
                box-shadow: none;
                cursor: pointer;
            }
        }

        .spotlight-search-input {
            background-color: transparent !important;
            border: none !important;
            box-shadow: none !important;
            outline: none !important;
            padding: 4px 0 !important;
            width: 100% !important;
            font-size: 0.875rem !important;
            color: #1e293b !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-weight: 500 !important;
            caret-color: #16a34a !important;
        }

        .spotlight-search-input::placeholder {
            color: #94a3b8 !important;
            font-weight: 400 !important;
        }

        /* Scrollbar customization */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(22, 163, 74, 0.15);
            border-radius: 999px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(22, 163, 74, 0.3);
        }

        /* Emerald/Dark Active Menu style */
        .sidebar-active {
            background-color: rgba(22, 163, 74, 0.06);
            color: #16a34a;
            border-left: 4px solid #16a34a;
        }

        .dark .sidebar-active {
            background-color: rgba(52, 211, 153, 0.1);
            color: #34d399;
            border-left: 4px solid #34d399;
        }

        .sidebar-inactive {
            color: #64748b;
            border-left: 4px solid transparent;
        }

        .dark .sidebar-inactive {
            color: #94a3b8;
        }

        .sidebar-inactive:hover {
            background-color: #f8fafc;
            color: #16a34a;
        }

        .dark .sidebar-inactive:hover {
            background-color: #0f172a;
            color: #34d399;
        }

        /* Quick animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fadeIn {
            animation: fadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
    </style>
</head>

<body
    class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 transition-colors duration-200"
    x-data="{ 
          sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === 'true',
          mobileSidebarOpen: false,
          searchOpen: false,
          theme: 'light',
          toggleTheme() {
              // Enforce light theme (white and green)
              this.theme = 'light';
              document.documentElement.classList.remove('dark');
              localStorage.setItem('theme', 'light');
          },
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('sidebarCollapsed', this.sidebarCollapsed);
          }
      }" @keydown.window.prevent.cmd.k="searchOpen = true" @keydown.window.prevent.ctrl.k="searchOpen = true">

    {{-- Spotlight Search Modal --}}
    <div x-show="searchOpen" x-cloak
        x-data="{ spotlightQuery: '' }"
        x-effect="if (searchOpen) { $nextTick(() => $refs.spotlightInput?.focus()); } else { spotlightQuery = ''; }"
        class="fixed inset-0 z-[100] flex items-start justify-center pt-20 px-4 md:pt-32"
        role="dialog" aria-modal="true">
        {{-- Backdrop --}}
        <div x-show="searchOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-0 bg-slate-900/60 backdrop-blur-sm" @click="searchOpen = false"></div>

        {{-- Dialog --}}
        <div x-show="searchOpen" x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative z-10 w-full max-w-xl transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl transition-all"
            @keydown.escape.window="searchOpen = false">
            <div class="flex items-center gap-3 px-4 py-3 border-b border-slate-100 dark:border-slate-800">
                <i data-lucide="search" class="w-5 h-5 text-slate-400 shrink-0"></i>
                <input type="text" x-ref="spotlightInput" x-model="spotlightQuery"
                    placeholder="Cari menu, billing, client, testimoni, atau blog..."
                    class="spotlight-search-input w-full bg-transparent border-0 outline-none text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 py-1">
                <kbd
                    class="hidden sm:inline-block px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] text-slate-400 font-mono">ESC</kbd>
            </div>

            <div class="p-4 max-h-[340px] overflow-y-auto"
                x-data="{
                    matches(text) {
                        const q = spotlightQuery.trim().toLowerCase();
                        return !q || text.toLowerCase().includes(q);
                    }
                }">
                <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-2.5"
                    x-text="spotlightQuery.trim() ? 'Hasil Pencarian' : 'Saran Pencarian'"></p>
                <div class="space-y-1.5">
                    <a href="{{ route('admin.index') }}" x-show="matches('Overview Dashboard Ringkasan performa statistik platform')"
                        class="flex items-center gap-3 px-3 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-2xl transition text-left group">
                        <span class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300 shrink-0">
                            <i data-lucide="layout-grid" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-slate-800 dark:text-white truncate">Overview Dashboard</p>
                            <p class="text-[10px] text-slate-400 dark:text-slate-500">Ringkasan performa &amp; statistik platform</p>
                        </div>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 opacity-0 group-hover:opacity-100 group-hover:translate-x-0.5 transition shrink-0"></i>
                    </a>

                    <a href="{{ route('admin.billing.index') }}" x-show="matches('Konfirmasi Transfer Manual Billing Kelola verifikasi pembayaran client')"
                        class="flex items-center gap-3 px-3 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-2xl transition text-left group">
                        <span class="w-8 h-8 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0">
                            <i data-lucide="credit-card" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-slate-800 dark:text-white truncate">Konfirmasi Transfer Manual</p>
                            <p class="text-[10px] text-slate-400 dark:text-slate-500">Kelola dan verifikasi pembayaran client</p>
                        </div>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 opacity-0 group-hover:opacity-100 group-hover:translate-x-0.5 transition shrink-0"></i>
                    </a>

                    <a href="{{ route('admin.clients') }}" x-show="matches('Daftar Client Aktif Pantau kelola limits client')"
                        class="flex items-center gap-3 px-3 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-2xl transition text-left group">
                        <span class="w-8 h-8 rounded-xl bg-sky-500/10 flex items-center justify-center text-sky-600 dark:text-sky-400 shrink-0">
                            <i data-lucide="users" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-slate-800 dark:text-white truncate">Daftar Client Aktif</p>
                            <p class="text-[10px] text-slate-400 dark:text-slate-500">Pantau dan kelola limits client</p>
                        </div>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 opacity-0 group-hover:opacity-100 group-hover:translate-x-0.5 transition shrink-0"></i>
                    </a>

                    <a href="{{ route('admin.testimonials.index') }}" x-show="matches('Testimonial Management Kelola review testimoni client')"
                        class="flex items-center gap-3 px-3 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-2xl transition text-left group">
                        <span class="w-8 h-8 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600 dark:text-amber-400 shrink-0">
                            <i data-lucide="star" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-slate-800 dark:text-white truncate">Testimonial Management</p>
                            <p class="text-[10px] text-slate-400 dark:text-slate-500">Kelola dan review testimoni client</p>
                        </div>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 opacity-0 group-hover:opacity-100 group-hover:translate-x-0.5 transition shrink-0"></i>
                    </a>

                    <a href="{{ route('admin.blog.index') }}" x-show="matches('Tulis Artikel Blog Baru Kelola CMS landing page')"
                        class="flex items-center gap-3 px-3 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-2xl transition text-left group">
                        <span class="w-8 h-8 rounded-xl bg-indigo-500/10 flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                            <i data-lucide="newspaper" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-slate-800 dark:text-white truncate">Tulis Artikel Blog Baru</p>
                            <p class="text-[10px] text-slate-400 dark:text-slate-500">Kelola CMS landing page &amp; artikel</p>
                        </div>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 opacity-0 group-hover:opacity-100 group-hover:translate-x-0.5 transition shrink-0"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile Sidebar Backdrop --}}
    <div x-show="mobileSidebarOpen" x-cloak class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 lg:hidden"
        @click="mobileSidebarOpen = false"></div>

    <div class="min-h-screen flex lg:h-screen lg:overflow-hidden">
        {{-- Sidebar Panel --}}
        <aside :class="[sidebarCollapsed ? 'w-20' : 'w-72', mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
            class="fixed inset-y-0 left-0 bg-white dark:bg-slate-900 border-r border-slate-100 dark:border-slate-800/50 flex flex-col z-50 transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:shrink-0 transition-all duration-300 ease-in-out"
            x-show="true">

            {{-- Sidebar Logo Header --}}
            <div
                class="h-20 px-6 border-b border-slate-50 dark:border-slate-800/50 flex items-center justify-between gap-3">
                <a href="{{ route('admin.index') }}"
                    class="flex items-center gap-2.5 hover:opacity-90 transition min-w-0" x-show="!sidebarCollapsed">
                    <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-9 w-auto object-contain"
                        alt="NexaBot AI Logo" />
                    <span class="font-extrabold text-sm text-slate-900 dark:text-white truncate">NexaBot <span
                            class="text-emerald-500">SuperAdmin</span></span>
                </a>
                <a href="{{ route('admin.index') }}" class="mx-auto" x-show="sidebarCollapsed">
                    <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-9 w-9 object-contain"
                        alt="NexaBot AI Logo" />
                </a>

                {{-- Collapse Toggle (Desktop only) --}}
                <button @click="toggleSidebar()"
                    class="hidden lg:flex p-1.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-lg cursor-pointer transition">
                    <i data-lucide="chevron-right" class="w-4 h-4" x-show="sidebarCollapsed"></i>
                    <i data-lucide="chevron-left" class="w-4 h-4" x-show="!sidebarCollapsed"></i>
                </button>
            </div> {{-- Menu Navigation --}}
            @php $adminUser = auth('admin')->user(); @endphp
            <nav class="flex-1 px-4 py-6 overflow-y-auto space-y-6">
                @if($adminUser?->can('dashboard.view') || $adminUser?->can('client.view') || $adminUser?->can('billing.view'))
                    <div>
                        <span x-show="!sidebarCollapsed"
                            class="px-3 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mb-3">Utama</span>
                        <div class="space-y-1">
                            @if($adminUser?->can('dashboard.view'))
                                <a href="{{ route('admin.index') }}"
                                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('admin.index') ? 'sidebar-active' : 'sidebar-inactive' }}">
                                    <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
                                    <span x-show="!sidebarCollapsed">Overview</span>
                                </a>
                            @endif

                            @if($adminUser?->can('client.view'))
                                <a href="{{ route('admin.clients') }}"
                                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('admin.clients*') ? 'sidebar-active' : 'sidebar-inactive' }}">
                                    <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
                                    <span x-show="!sidebarCollapsed">Client Management</span>
                                </a>
                            @endif

                            @if($adminUser?->can('billing.view'))
                                <a href="{{ route('admin.billing.index') }}"
                                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('admin.billing*') ? 'sidebar-active' : 'sidebar-inactive' }}">
                                    <i data-lucide="receipt" class="w-4 h-4 shrink-0"></i>
                                    <span x-show="!sidebarCollapsed">Billing Management</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                @if($adminUser?->can('cms.view') || $adminUser?->can('blog.view'))
                    <div>
                        <span x-show="!sidebarCollapsed"
                            class="px-3 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mb-3">Konten
                            CMS</span>
                        <div class="space-y-1">
                            @if($adminUser?->can('cms.view'))
                                <a href="{{ route('admin.testimonials.index') }}"
                                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('admin.testimonials*') ? 'sidebar-active' : 'sidebar-inactive' }}">
                                    <i data-lucide="star" class="w-4 h-4 shrink-0"></i>
                                    <span x-show="!sidebarCollapsed">Testimonials</span>
                                </a>
                            @endif

                            @if($adminUser?->can('blog.view'))
                                <a href="{{ route('admin.blog.index') }}"
                                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('admin.blog.*') ? 'sidebar-active' : 'sidebar-inactive' }}">
                                    <i data-lucide="newspaper" class="w-4 h-4 shrink-0"></i>
                                    <span x-show="!sidebarCollapsed">Blog Articles</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

            </nav>

            {{-- Sidebar Footer --}}
            <div class="p-4 border-t border-slate-50 dark:border-slate-800/50 bg-slate-50/50 dark:bg-slate-900/50">
                <div class="flex items-center gap-3 min-w-0" x-show="!sidebarCollapsed">
                    <div class="relative shrink-0">
                        <span
                            class="w-9 h-9 rounded-full bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-450 border border-emerald-500/10">
                            <i data-lucide="shield" class="w-5 h-5"></i>
                        </span>
                        <span
                            class="absolute -bottom-0.5 -right-0.5 w-3 h-3 bg-emerald-500 border-2 border-white dark:border-slate-900 rounded-full"></span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate">
                            {{ $adminUser->name }}</p>
                        <p
                            class="text-[9px] font-extrabold text-emerald-600 dark:text-emerald-450 uppercase tracking-widest truncate">
                            {{ $adminUser->getRoleNames()->first() ?? 'User' }}</p>
                    </div>
                </div>

                <form action="{{ route('admin.logout') }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit"
                        style="background-color: #fff1f2; color: #e11d48; border: 1px solid #ffe4e6;"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2.5 hover:!bg-rose-100 dark:!bg-rose-950/30 dark:hover:!bg-rose-950/50 dark:!text-rose-400 rounded-xl font-bold text-xs transition duration-200 cursor-pointer">
                        <i data-lucide="log-out" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!sidebarCollapsed">Log Out</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Panel Workspace --}}
        <div class="flex-1 flex flex-col min-w-0 lg:overflow-hidden lg:h-screen">

            {{-- Top Navbar --}}
            <header
                class="h-20 bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800/50 px-6 flex items-center justify-between shrink-0 sticky top-0 z-45">
                <div class="flex items-center gap-4">
                    {{-- Toggle Mobile Sidebar --}}
                    <button @click="mobileSidebarOpen = true"
                        class="lg:hidden p-2 text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl transition cursor-pointer">
                        <i data-lucide="menu" class="w-6 h-6"></i>
                    </button>

                    {{-- Breadcrumbs / Title --}}
                    <div
                        class="hidden sm:flex items-center gap-2 text-xs font-medium text-slate-400 dark:text-slate-500">
                        <span>NexaBot</span>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                        <span
                            class="text-slate-800 dark:text-slate-300 font-bold">@yield('title', 'Admin Dashboard')</span>
                    </div>
                    <div class="sm:hidden font-extrabold text-sm text-slate-800 dark:text-slate-200">
                        @yield('title', 'Admin Dashboard')
                    </div>
                </div>

                {{-- Right Actions --}}
                <div class="flex items-center gap-3">

                    {{-- Global Spotlight Search Button --}}
                    <button type="button" @click="searchOpen = true"
                        style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 0.75rem;"
                        class="flex items-center gap-2 px-3 py-1.5 hover:!bg-slate-100 text-xs !text-slate-500 cursor-pointer transition">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span class="hidden md:inline font-medium text-slate-500">Spotlight...</span>
                        <kbd style="background-color: #ffffff; color: #64748b; border: 1px solid #e2e8f0; border-radius: 0.375rem; font-size: 10px; padding: 2px 6px;"
                            class="hidden md:inline-block font-mono font-semibold">Ctrl K</kbd>
                    </button>

                    {{-- Quick Action Dropdown --}}
                    

                    {{-- Notifications --}}
                    @php
                        $adminNotifications = collect();

                        foreach (\App\Models\Transaction::with('user')->where('status', 'waiting_verification')->latest()->take(5)->get() as $tx) {
                            $adminNotifications->push([
                                'actor' => $tx->user?->name ?? 'Client',
                                'text' => 'menunggu verifikasi pembayaran (' . $tx->invoice_number . ').',
                                'time' => $tx->created_at,
                                'url' => route('admin.billing.index', ['status' => 'waiting_verification']),
                            ]);
                        }

                        foreach (\App\Models\AiTransaction::with('user')->where('status', 'waiting_verification')->latest()->take(5)->get() as $aiTx) {
                            $adminNotifications->push([
                                'actor' => $aiTx->user?->name ?? 'Client',
                                'text' => 'menunggu verifikasi AI Add-on (' . $aiTx->invoice_number . ').',
                                'time' => $aiTx->created_at,
                                'url' => route('admin.billing.index', ['status' => 'waiting_verification']),
                            ]);
                        }

                        foreach (\App\Models\Testimonial::where('status', 'waiting')->latest()->take(5)->get() as $testi) {
                            $adminNotifications->push([
                                'actor' => $testi->name,
                                'text' => 'mengirim testimoni baru menunggu review.',
                                'time' => $testi->created_at,
                                'url' => route('admin.testimonials.index', ['status' => 'waiting']),
                            ]);
                        }

                        foreach (\App\Models\User::whereDoesntHave('roles', fn ($q) => $q->whereIn('name', \App\Models\User::ADMIN_ROLES))->where('created_at', '>=', now()->subDays(3))->latest()->take(5)->get() as $newUser) {
                            $adminNotifications->push([
                                'actor' => $newUser->name,
                                'text' => 'mendaftar sebagai pengguna baru.',
                                'time' => $newUser->created_at,
                                'url' => route('admin.clients'),
                            ]);
                        }

                        $adminNotifications = $adminNotifications->sortByDesc('time')->take(8)->values();
                    @endphp
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open"
                            class="relative h-9 w-9 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 rounded-xl flex items-center justify-center transition cursor-pointer">
                            <i data-lucide="bell" class="w-4 h-4"></i>
                            @if($adminNotifications->isNotEmpty())
                                <span
                                    class="absolute top-2 right-2 w-2 h-2 bg-emerald-500 rounded-full border border-white dark:border-slate-800"></span>
                            @endif
                        </button>
                        <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                            class="absolute right-0 mt-2 w-80 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl shadow-xl z-50 overflow-hidden">
                            <div
                                class="px-4 py-3 bg-slate-50/50 dark:bg-slate-900/50 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                                <p class="text-xs font-bold text-slate-800 dark:text-white !mb-0">Notifikasi Platform</p>
                                @if($adminNotifications->isNotEmpty())
                                    <span
                                        class="px-2 py-0.5 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[9px] font-extrabold rounded-full uppercase tracking-wider tabular-nums">{{ $adminNotifications->count() }}
                                        Baru</span>
                                @else
                                    <span
                                        class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[9px] font-extrabold rounded-full uppercase tracking-wider">Terbaru</span>
                                @endif
                            </div>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800 max-h-72 overflow-y-auto">
                                @forelse($adminNotifications as $notif)
                                    <a href="{{ $notif['url'] }}" class="block p-3.5 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition">
                                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-normal !mb-0"><span
                                                class="font-bold text-slate-900 dark:text-white">{{ $notif['actor'] }}</span>
                                            {{ $notif['text'] }}</p>
                                        <span class="text-[10px] text-slate-400 mt-1 block">{{ $notif['time']?->diffForHumans() ?? '-' }}</span>
                                    </a>
                                @empty
                                    <div class="p-6 text-center text-xs text-slate-400 dark:text-slate-500">
                                        Belum ada notifikasi baru.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Dark Mode Toggle (Hidden for white and green theme consistency) --}}
                    {{--
                    <button @click="toggleTheme()"
                        class="h-9 w-9 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-750 text-slate-650 dark:text-slate-300 rounded-xl flex items-center justify-center transition cursor-pointer">
                        <i :data-lucide="theme === 'dark' ? 'sun' : 'moon'" class="w-4 h-4"></i>
                    </button>
                    --}}

                    {{-- Profile Menu --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open" class="flex items-center gap-2 cursor-pointer focus:outline-none">
                            <span
                                class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300 font-bold text-sm border border-slate-200 dark:border-slate-750">A</span>
                        </button>
                        <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                            class="absolute right-0 mt-2 w-48 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl shadow-xl z-50 py-1.5 overflow-hidden">
                            <div class="px-4 py-2.5 border-b border-slate-50 dark:border-slate-800">
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate">{{ $adminUser?->name ?? 'Admin' }}</p>
                                <p class="text-[10px] text-slate-400 truncate">{{ $adminUser?->email }}</p>
                            </div>
                            <form action="{{ route('admin.logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="w-full flex items-center gap-2.5 px-4 py-2.5 hover:bg-rose-50 dark:hover:bg-rose-950/20 text-xs font-semibold text-rose-600 transition text-left cursor-pointer">
                                    <i data-lucide="log-out" class="w-4 h-4 text-rose-500"></i>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>

                </div>
            </header>

            {{-- Main Scrollable Workspace Content --}}
            <main class="flex-1 overflow-y-auto bg-slate-50 dark:bg-slate-950 p-6 md:p-8 relative overflow-x-hidden">
                {{-- Glow Spots like landing page --}}
                <div
                    class="absolute top-0 right-0 w-96 h-96 glow-spot-green rounded-full pointer-events-none opacity-50 dark:opacity-30 z-0">
                </div>
                <div
                    class="absolute bottom-0 left-0 w-80 h-80 glow-spot-green rounded-full pointer-events-none opacity-25 dark:opacity-15 z-0">
                </div>

                <div id="auto-refresh-content" class="relative z-10">
                    @yield('content')
                </div>
            </main>

            {{-- Reusable Admin Footer --}}
            <footer
                class="h-14 bg-white dark:bg-slate-900 border-t border-slate-100 dark:border-slate-850 px-6 flex items-center justify-between shrink-0 text-xs text-slate-400 dark:text-slate-500">
                <div class="flex items-center gap-2">
                    <span class="font-extrabold text-slate-800 dark:text-slate-300">NexaBot</span>
                    <span>v2.0.0</span>
                    <span class="w-1 h-1 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                    <span class="font-mono">Build 2026.07.04</span>
                </div>
                <div>
                    &copy; 2026 NexaBot AI. Hak Cipta Dilindungi.
                </div>
            </footer>
        </div>
    </div>

    @yield('modals')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    {{-- Initialize Lucide Icons --}}
    <script>
        lucide.createIcons();

        @if(request()->routeIs([
            'admin.index',
            'admin.clients',
            'admin.billing.index',
            'admin.testimonials.index',
            'admin.blog.index',
        ]))
        (function () {
            let isRefreshing = false;
            setInterval(async () => {
                if (isRefreshing || document.visibilityState !== 'visible') return;
                const active = document.activeElement;
                if (active && (['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName) || active.isContentEditable)) return;
                if (document.querySelector('[role="dialog"]:not([style*="display: none"]):not(.hidden), .modal.show')) return;

                const currentEl = document.getElementById('auto-refresh-content');
                if (!currentEl) return;

                isRefreshing = true;
                try {
                    const res = await fetch(window.location.href, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                        credentials: 'same-origin'
                    });
                    if (!res.ok) return;
                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextEl = doc.getElementById('auto-refresh-content');
                    if (nextEl && nextEl.innerHTML !== currentEl.innerHTML) {
                        const main = currentEl.closest('main');
                        const scrollTop = main ? main.scrollTop : window.scrollY;
                        currentEl.innerHTML = nextEl.innerHTML;
                        if (main) main.scrollTop = scrollTop;
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    }
                } catch (e) {
                } finally {
                    isRefreshing = false;
                }
            }, 10000);
        })();
        @endif
    </script>
    @yield('scripts')
</body>

</html>