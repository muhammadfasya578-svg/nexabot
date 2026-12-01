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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Alpine.js CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] {
            display: none !important;
        }

        a {
            text-decoration: none !important;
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

<body class="min-h-screen bg-slate-50 flex flex-col lg:flex-row lg:overflow-hidden">

    @if(Auth::check() && Auth::user()->onboarding_completed)
        {{-- Mobile Sidebar Backdrop --}}
        <div id="mobile-backdrop" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 hidden lg:hidden"
            onclick="toggleMobileSidebar()"></div>

        {{-- Sidebar Layout --}}
        <aside id="sidebar"
            class="fixed inset-y-0 left-0 w-72 bg-white border-r border-slate-100 flex flex-col z-50 transform -translate-x-full lg:translate-x-0 lg:static lg:h-screen lg:shrink-0 transition-transform duration-300 ease-in-out">

            {{-- Logo --}}
            <div class="h-20 px-6 border-b border-slate-50 flex items-center gap-3">
                <a href="/" class="flex items-center gap-2.5 hover:opacity-90 transition">
                    <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-9 w-auto object-contain"
                        alt="NexaBot AI Logo" />
                    <span class="font-extrabold text-base text-slate-900">NexaBot <span
                            class="text-green-600">AI</span></span>
                </a>
            </div>

            {{-- Workspace Switcher --}}
            @php
                $activeWsId = session('active_workspace_id');
                $activeWsOwnId = session('active_workspace_owner_id') ?? auth()->id();
                $activeWsOrigId = session('original_user_id') ?? auth()->id();

                // Owned workspace
                $ownedWs = \App\Models\Workspace::where('owner_id', $activeWsOrigId)->first();

                // Team workspaces this user is invited to (via email)
                $currentUser = \App\Models\User::find($activeWsOrigId);
                $teamWsList = $currentUser
                    ? \App\Models\WorkspaceMember::with('workspace.owner')
                        ->where('email', $currentUser->email)
                        ->whereIn('status', ['active', 'pending'])
                        ->get()
                    : collect();

                $totalWs = 1 + $teamWsList->count(); // owned + team workspaces

                // Label of current active workspace
                $activeWs = \App\Models\Workspace::find($activeWsId);
                $activeWsName = $activeWs?->name ?? 'Workspace';

                // Is current session a team workspace?
                $isInTeamWs = ($activeWsOwnId !== $activeWsOrigId);
            @endphp

            <div class="px-4 py-2 border-b border-slate-100" x-data="{ wsOpen: false }" @click.outside="wsOpen = false">
                <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Workspace Aktif</p>
                <button @click="wsOpen = !wsOpen"
                    class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-100 transition cursor-pointer group">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-6 h-6 rounded-lg bg-green-550/10 flex items-center justify-center shrink-0">
                            <i data-lucide="building-2" class="w-3.5 h-3.5 text-green-600"></i>
                        </span>
                        <span class="text-xs font-bold text-slate-800 truncate">{{ $activeWsName }}</span>
                    </div>
                    <i data-lucide="chevrons-up-down"
                        class="w-3.5 h-3.5 text-slate-400 shrink-0 group-hover:text-slate-600 transition"></i>
                </button>

                {{-- Dropdown --}}
                <div x-show="wsOpen" x-cloak x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-1"
                    class="mt-1.5 bg-white border border-slate-100 rounded-2xl shadow-xl shadow-slate-200/50 overflow-hidden z-50">

                    <div class="px-3 py-2 border-b border-slate-50">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pilih Workspace</p>
                    </div>

                    <div class="py-1 max-h-56 overflow-y-auto">
                        {{-- Owned Workspace --}}
                        @if($ownedWs)
                            <form action="{{ route('workspace.switch') }}" method="POST">
                                @csrf
                                <input type="hidden" name="workspace_id" value="{{ $ownedWs->id }}">
                                <button type="submit"
                                    class="w-full flex items-center gap-2.5 px-3 py-2.5 hover:bg-slate-50 transition text-left {{ ($activeWsId == $ownedWs->id && !$isInTeamWs) ? 'bg-green-50' : '' }}">
                                    <span class="w-6 h-6 rounded-lg bg-green-550/10 flex items-center justify-center shrink-0">
                                        <i data-lucide="home" class="w-3 h-3 text-green-600"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-800 truncate">{{ $ownedWs->name }}</p>
                                        <p class="text-[10px] text-slate-400 font-medium">Akun Utama</p>
                                    </div>
                                    @if($activeWsId == $ownedWs->id && !$isInTeamWs)
                                        <i data-lucide="check" class="w-3.5 h-3.5 text-green-600 ml-auto shrink-0"></i>
                                    @endif
                                </button>
                            </form>
                        @endif

                        {{-- Team Workspaces --}}
                        @foreach($teamWsList as $tw)
                            <form action="{{ route('workspace.switch') }}" method="POST">
                                @csrf
                                <input type="hidden" name="workspace_id" value="{{ $tw->workspace_id }}">
                                <button type="submit"
                                    class="w-full flex items-center gap-2.5 px-3 py-2.5 hover:bg-slate-50 transition text-left {{ ($activeWsId == $tw->workspace_id && $isInTeamWs) ? 'bg-blue-50' : '' }}">
                                    <span class="w-6 h-6 rounded-lg bg-blue-50 flex items-center justify-center shrink-0">
                                        <i data-lucide="users" class="w-3 h-3 text-blue-500"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-800 truncate">
                                            {{ $tw->workspace->name ?? 'Team Workspace' }}</p>
                                        <p class="text-[10px] text-slate-400 font-medium">Tim ({{ $tw->role ?? 'Anggota' }}) ·
                                            {{ $tw->workspace->owner->name ?? '' }}</p>
                                    </div>
                                    @if($activeWsId == $tw->workspace_id && $isInTeamWs)
                                        <i data-lucide="check" class="w-3.5 h-3.5 text-blue-500 ml-auto shrink-0"></i>
                                    @endif
                                </button>
                            </form>
                        @endforeach

                        @if(!$ownedWs && $teamWsList->isEmpty())
                            <div class="px-3 py-3 text-center">
                                <p class="text-[11px] text-slate-400">Tidak ada workspace tersedia</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Nav Links --}}
            <nav class="flex-1 px-4 py-6 overflow-y-auto space-y-7">
                @php
                    $sidebarUser = auth()->user();
                    $entitlements = app(\App\Services\EntitlementService::class);
                    $sidebarSub = $sidebarUser->activeSubscription();
                    $sidebarExpired = $sidebarUser->isExpiredPaidUser();
                    $sidebarPkg = $entitlements->plan($sidebarUser)?->slug ?? null;
                    $hasSidebarPlan = (bool) $sidebarPkg;

                    // Helper: when expired all SaaS links are non-clickable
                    $saasCls = $sidebarExpired
                        ? 'flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm text-slate-300 cursor-not-allowed opacity-60 mt-1 select-none'
                        : null;

                    // Check if logged in as team member
                    $layoutMember = null;
                    $isTeamMember = false;
                    $originalUserId = session('original_user_id') ?? auth()->id();
                    $ownerId = session('active_workspace_owner_id') ?? auth()->id();

                    if ($originalUserId !== $ownerId) {
                        $isTeamMember = true;
                        $originalUser = \App\Models\User::find($originalUserId);
                        if ($originalUser) {
                            $layoutMember = \App\Models\WorkspaceMember::where('workspace_id', session('active_workspace_id'))
                                ->where('email', $originalUser->email)
                                ->first();
                        }
                    }

                    // Helper to check permission in sidebar
                    $hasLayoutPerm = function ($permission) use ($isTeamMember, $layoutMember) {
                        if (!$isTeamMember) {
                            return true;
                        }
                        return $layoutMember && $layoutMember->hasPermission($permission);
                    };
                @endphp

                {{-- Main Menus --}}
                <div>
                    <span class="px-3 text-[10px] font-bold text-slate-500 uppercase tracking-widest block mb-3">Menu
                        Utama</span>
                    <div class="space-y-1">
                        {{-- Dashboard Overview --}}
                        <a href="{{ route('dashboard') }}" data-tour="dashboard"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard') ? 'sidebar-active' : 'sidebar-inactive' }}">
                            <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
                            <span>Dashboard</span>
                        </a>

                        {{-- Analytics Dashboard --}}
                        @if($hasLayoutPerm('analytics_dashboard'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="bar-chart-3"
                                            class="w-4 h-4 shrink-0"></i><span>Analytics</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-350 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.analytics') }}" data-tour="analytics"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.analytics') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="bar-chart-3" class="w-4 h-4 shrink-0"></i>
                                        <span>Analytics</span>
                                    </div>
                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'analytics'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- Live Monitor --}}
                        @if($hasLayoutPerm('live_monitoring'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="activity"
                                            class="w-4 h-4 shrink-0"></i><span>Live Monitor</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-350 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.live-monitor') }}" data-tour="live-monitor"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.live-monitor') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="activity" class="w-4 h-4 shrink-0"></i>
                                        <span>Live Monitor</span>
                                    </div>
                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'analytics'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- Subscription --}}
                        @if($hasLayoutPerm('subscription'))
                            <a href="{{ route('dashboard.subscription') }}" data-tour="subscription"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.subscription') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                <i data-lucide="credit-card" class="w-4 h-4 shrink-0"></i>
                                <span>Subscription</span>
                            </a>
                        @endif

                        {{-- Billing & Invoice --}}
                        @if($hasLayoutPerm('billing'))
                            <a href="{{ route('dashboard.billing') }}" data-tour="billing"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.billing') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                <i data-lucide="receipt" class="w-4 h-4 shrink-0"></i>
                                <span>Billing & Invoice</span>
                            </a>
                        @endif

                        {{-- AI Subscription --}}
                        @if($hasLayoutPerm('subscription'))
                            <a href="{{ route('dashboard.ai-subscription.index') }}" data-tour="ai-subscription"
                                class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.ai-subscription.*') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                <div class="flex items-center gap-3">
                                    <i data-lucide="sparkles" class="w-4 h-4 shrink-0 text-purple-500 animate-pulse"></i>
                                    <span>AI Subscription</span>
                                </div>
                                <span class="px-1.5 py-0.5 text-[8px] font-extrabold bg-purple-50 text-purple-600 border border-purple-100 rounded uppercase tracking-wider scale-95 shrink-0">AI</span>
                            </a>
                        @endif

                        {{-- Profile --}}
                        <a href="{{ route('dashboard.profile') }}" data-tour="profile"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.profile') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                            <i data-lucide="user" class="w-4 h-4 shrink-0"></i>
                            <span>Profile</span>
                        </a>
                    </div>
                </div>

                {{-- Staging Features --}}
                <div>
                    <span class="px-3 text-[10px] font-bold text-slate-500 uppercase tracking-widest block mb-3">Fitur SaaS
                    </span>

                    <div class="space-y-1">
                        {{-- WhatsApp Devices --}}
                        @if($hasLayoutPerm('whatsapp_devices'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="message-square"
                                            class="w-4 h-4 shrink-0"></i><span>WhatsApp Devices</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-300 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.devices.index') }}" data-tour="whatsapp-devices"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.devices.*') ? 'sidebar-active' : 'sidebar-inactive' }}">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="message-square" class="w-4 h-4 shrink-0"></i>
                                        <span>WhatsApp Devices</span>
                                    </div>
                                    @if(!$hasSidebarPlan)
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- Inbox --}}
                        @if($hasLayoutPerm('inbox'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="inbox"
                                            class="w-4 h-4 shrink-0"></i><span>Inbox</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-300 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.inbox') }}" data-tour="inbox"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.inbox*') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="inbox" class="w-4 h-4 shrink-0"></i>
                                        <span>Inbox</span>
                                    </div>
                                    @if(!$hasSidebarPlan)
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- Contacts --}}
                        @if($hasLayoutPerm('contacts'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="users"
                                            class="w-4 h-4 shrink-0"></i><span>Contacts</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-300 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.contacts') }}" data-tour="contacts"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.contacts*') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
                                        <span>Contacts</span>
                                    </div>
                                    @if(!$hasSidebarPlan)
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- Leads CRM --}}
                        @if($hasLayoutPerm('leads_crm'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="users-2"
                                            class="w-4 h-4 shrink-0"></i><span>Leads CRM</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-300 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.leads.index') }}" data-tour="leads"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.leads.*') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="users-2" class="w-4 h-4 shrink-0"></i>
                                        <span>Leads CRM</span>
                                    </div>
                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'leads_crm'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- AI Lead Assistant --}}
                        @if($hasLayoutPerm('ai_lead_assistant'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="sparkles"
                                            class="w-4 h-4 shrink-0"></i><span>AI Lead Assistant</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-300 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.leads.ai-settings') }}" data-tour="ai-lead-assistant"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.leads.ai-settings') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="sparkles" class="w-4 h-4 shrink-0"></i>
                                        <span>AI Lead Assistant</span>
                                    </div>

                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'ai_lead_assistant'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- AI Settings --}}
                        @if($hasLayoutPerm('ai_settings'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="cpu" class="w-4 h-4 shrink-0"></i><span>AI
                                            Settings</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-300 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.ai-settings') }}" data-tour="ai-settings"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.ai-settings') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="cpu" class="w-4 h-4 shrink-0"></i>
                                        <span>AI Settings</span>
                                    </div>
                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'ai_settings'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- Knowledge Base --}}
                        @if($hasLayoutPerm('knowledge_base'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="brain"
                                            class="w-4 h-4 shrink-0"></i><span>Knowledge Base</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-300 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.knowledge-base') }}" data-tour="data-ai"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.knowledge-base') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="brain" class="w-4 h-4 shrink-0"></i>
                                        <span>Knowledge Base</span>
                                    </div>
                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'knowledge_base'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- AI Follow Up --}}
                        @if($hasLayoutPerm('ai_follow_up'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="refresh-cw"
                                            class="w-4 h-4 shrink-0"></i><span>AI Follow Up</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-300 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.follow-up.index') }}" data-tour="ai-follow-up"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.follow-up.*') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="refresh-cw" class="w-4 h-4 shrink-0"></i>
                                        <span>AI Follow Up</span>
                                    </div>
                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'ai_follow_up'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- Broadcast --}}
                        @if($hasLayoutPerm('broadcast'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="send"
                                            class="w-4 h-4 shrink-0"></i><span>Broadcast</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-300 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.broadcast.index') }}" data-tour="broadcast"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.broadcast*') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="send" class="w-4 h-4 shrink-0"></i>
                                        <span>Broadcast</span>
                                    </div>
                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'broadcast'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- Automation --}}
                        @if($hasLayoutPerm('automation'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="git-branch"
                                            class="w-4 h-4 shrink-0"></i><span>Automation</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-300 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.automation.index') }}" data-tour="automation"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.automation.index') || (Request::routeIs('dashboard.automation.*') && !Request::routeIs('dashboard.automation.sheets.*')) ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="git-branch" class="w-4 h-4 shrink-0"></i>
                                        <span>Automation</span>
                                    </div>
                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'automation'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif

                        {{-- Data Tersimpan --}}
                        @if($hasLayoutPerm('automation'))
                            @if($sidebarExpired)
                                <span class="{{ $saasCls }}">
                                    <span class="flex items-center gap-3"><i data-lucide="database"
                                            class="w-4 h-4 shrink-0"></i><span>Data Tersimpan</span></span>
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-rose-300 shrink-0"></i>
                                </span>
                            @else
                                <a href="{{ route('dashboard.automation.sheets.index') }}" data-tour="data-saved"
                                    class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.automation.sheets.*') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                    <div class="flex items-center gap-3">
                                        <i data-lucide="database" class="w-4 h-4 shrink-0"></i>
                                        <span>Data Tersimpan</span>
                                    </div>
                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'automation'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </a>
                            @endif
                        @endif
                    </div>

                    {{-- Expired CTA Banner --}}
                    @if($sidebarExpired)
                        <div class="mt-4 mx-1 p-3.5 bg-rose-50 border border-rose-100 rounded-2xl text-center">
                            <i data-lucide="shield-alert" class="w-5 h-5 text-rose-500 mx-auto mb-1.5"></i>
                            <p class="text-[10px] font-bold text-rose-700 leading-snug mb-2.5">Langganan Anda sudah
                                habis.<br>Aktifkan untuk lanjutkan.</p>
                            <a href="{{ route('dashboard.subscription') }}"
                                class="inline-flex items-center justify-center gap-1.5 w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-[11px] font-extrabold transition">
                                <i data-lucide="shopping-cart" class="w-3.5 h-3.5"></i>
                                <span>Beli Paket Sekarang</span>
                            </a>
                        </div>
                    @else
                        {{-- Upgrade CTA Banner for Free/Starter Tier --}}
                        @if(in_array($sidebarPkg, ['basic', 'starter']))
                            <div class="mt-4 mx-1 p-3.5 bg-gradient-to-br from-indigo-50 to-purple-50 border border-indigo-100/60 rounded-2xl text-center relative overflow-hidden group">
                                <div class="absolute -right-6 -top-6 w-12 h-12 rounded-full bg-indigo-500/5 blur-md"></div>
                                <i data-lucide="sparkles" class="w-5 h-5 text-indigo-650 mx-auto mb-1.5 animate-pulse"></i>
                                <p class="text-[10px] font-extrabold text-indigo-950 leading-snug mb-1.5">Tingkatkan Performa Bisnis</p>
                                <p class="text-[9px] text-slate-500 leading-normal mb-3">Buka fitur Auto Reply AI, Kirim Broadcast Massal & Unlimited Devices.</p>
                                <a href="{{ route('dashboard.subscription') }}"
                                    class="inline-flex items-center justify-center gap-1.5 w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-[10px] font-extrabold transition shadow-md shadow-indigo-600/10">
                                    <i data-lucide="zap" class="w-3.5 h-3.5"></i>
                                    <span>Upgrade ke Pro / Bisnis</span>
                                </a>
                            </div>
                        @endif
                    @endif
                </div>

                {{-- Team Settings --}}
                @if($hasLayoutPerm('team_management') && $hasSidebarPlan)
                    <div>
                        <span class="px-3 text-[10px] font-bold text-slate-500 uppercase tracking-widest block mb-3">Manajemen
                            Tim</span>
                        <div class="space-y-1">
                            {{-- Team Management --}}
                            <a href="{{ route('dashboard.team.index') }}"
                                class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.team.*') ? 'sidebar-active' : 'sidebar-inactive' }}">
                                <div class="flex items-center gap-3">
                                    <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
                                    <span>Anggota Tim</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'team_management'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </div>
                            </a>

                            {{-- Audit Logs --}}
                            <a href="{{ route('dashboard.audit-logs.index') }}"
                                class="flex items-center justify-between px-3 py-2.5 rounded-xl font-bold text-sm transition duration-200 {{ Request::routeIs('dashboard.audit-logs.*') ? 'sidebar-active' : 'sidebar-inactive' }} mt-1">
                                <div class="flex items-center gap-3">
                                    <i data-lucide="history" class="w-4 h-4 shrink-0"></i>
                                    <span>Audit Log Aktivitas</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span
                                    @if(!$entitlements->canAccessMenu($sidebarUser, 'audit_logs'))
                                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                    @endif
                                </div>
                            </a>
                        </div>
                    </div>
                @endif


                {{-- Bantuan & Tutorial --}}
                <div>
                    <span class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-3">Bantuan &
                        Tutorial</span>
                    <div class="space-y-1">
                        {{-- Panduan Memulai --}}
                        <a href="#" onclick="showHelpModal('panduan')"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm sidebar-inactive transition duration-200">
                            <i data-lucide="book-open" class="w-4 h-4 shrink-0"></i>
                            <span>Panduan Memulai</span>
                        </a>

                        {{-- FAQ --}}
                        <a href="#" onclick="showHelpModal('faq')"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm sidebar-inactive transition duration-200">
                            <i data-lucide="help-circle" class="w-4 h-4 shrink-0"></i>
                            <span>FAQ Bantuan</span>
                        </a>

                        {{-- Hubungi Support --}}
                        <a href="https://wa.me/628132024295" target="_blank"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm sidebar-inactive transition duration-200">
                            <i data-lucide="phone" class="w-4 h-4 shrink-0"></i>
                            <span>Hubungi Support</span>
                        </a>

                        @if(!Auth::user()->checklist_completed)
                            {{-- Mulai Ulang Tutorial --}}
                            <form id="reset-onboarding-form" action="{{ route('dashboard.onboarding.reset') }}" method="POST"
                                class="hidden">
                                @csrf
                            </form>
                            <a href="#"
                                onclick="event.preventDefault(); document.getElementById('reset-onboarding-form').submit();"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-bold text-sm text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition duration-200">
                                <i data-lucide="refresh-cw" class="w-4 h-4 shrink-0 text-rose-500"></i>
                                <span>Ulangi Tutorial</span>
                            </a>
                        @endif
                    </div>
                </div>
            </nav>

            {{-- Sidebar Footer (User info & Logout) --}}
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                @php
                    // Determine display info: if team member, show original user info
                    $footerOrigId = session('original_user_id') ?? auth()->id();
                    $footerOwnerId = session('active_workspace_owner_id') ?? auth()->id();
                    $footerIsTeam = ($footerOrigId !== $footerOwnerId);
                    $footerOrigUser = \App\Models\User::find($footerOrigId);

                    // If team member, get their member record for role display
                    $footerMember = null;
                    if ($footerIsTeam && $footerOrigUser) {
                        $footerMember = \App\Models\WorkspaceMember::where('workspace_id', session('active_workspace_id'))
                            ->where('email', $footerOrigUser->email)
                            ->first();
                    }

                    // Determine role label
                    if (!$footerIsTeam) {
                        $roleLabel = 'Owner';
                        $roleBg = 'bg-green-100 text-green-700 border-green-200';
                        $roleIcon = 'crown';
                    } else {
                        $roleLabel = 'Tim';
                        if ($footerMember && !empty($footerMember->role) && strtolower($footerMember->role) !== 'tim') {
                            $roleLabel = 'Tim · ' . $footerMember->role;
                        }
                        $roleBg = 'bg-blue-100 text-blue-700 border-blue-200';
                        $roleIcon = 'user-check';
                    }

                    $displayUser = $footerOrigUser ?? auth()->user();
                    $displayAvatar = $displayUser->avatar ?? 'https://www.gravatar.com/avatar/' . md5(strtolower(trim($displayUser->email))) . '?d=mp';
                @endphp

                <div class="flex items-center gap-3 mb-3">
                    <div class="relative shrink-0">
                        <img src="{{ $displayAvatar }}" class="h-10 w-10 rounded-full border border-slate-200 object-cover"
                            alt="{{ $displayUser->name }}">
                        <span
                            class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 bg-green-500 border-2 border-white rounded-full"></span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ $displayUser->name }}</p>
                            <span
                                class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-md text-[9px] font-extrabold border {{ $roleBg }} shrink-0 uppercase tracking-wider">
                                <i data-lucide="{{ $roleIcon }}" class="w-2.5 h-2.5"></i>
                                {{ $roleLabel }}
                            </span>
                        </div>
                        <p class="text-[10px] text-slate-400 truncate">{{ $displayUser->email }}</p>
                        @if($footerIsTeam && $footerMember)
                            @php
                                $permCount = count($footerMember->permissions ?? []);
                            @endphp
                            <p class="text-[9px] text-blue-500 font-semibold mt-0.5">{{ $permCount }} hak akses aktif</p>
                        @endif
                    </div>
                </div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-xl font-bold text-xs transition duration-200">
                        <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>
    @endif

    {{-- Main Panel Layout --}}
    <div
        class="flex-1 flex flex-col min-w-0 {{ (Auth::check() && Auth::user()->onboarding_completed) ? 'lg:overflow-hidden lg:h-screen h-auto' : 'min-h-screen' }}">

        {{-- Header Navbar --}}
        @if(Auth::check() && Auth::user()->onboarding_completed)
            <header
                class="h-20 bg-white border-b border-slate-100 px-6 flex items-center justify-between shrink-0 lg:static sticky top-0 z-40">
                {{-- Left Part --}}
                <div class="flex items-center gap-4">
                    <button class="lg:hidden p-2 text-slate-500 hover:bg-slate-50 rounded-xl transition cursor-pointer"
                        onclick="toggleMobileSidebar()">
                        <i data-lucide="menu" class="w-6 h-6"></i>
                    </button>
                    <h2 class="text-lg font-extrabold text-slate-800 tracking-tight">
                        @yield('page_title', 'Dashboard Overview')</h2>
                </div>

                {{-- Right Part --}}
                <div class="flex items-center gap-4">
                    <div class="hidden sm:flex flex-col text-right">
                        <span class="text-xs font-bold text-slate-800">{{ Auth::user()->name }}</span>
                        <span class="text-[9px] text-emerald-700 font-extrabold flex items-center justify-end gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Active Session
                        </span>
                    </div>

                    {{-- Notifications Dropdown --}}
                    @php
                        $user = Auth::user();
                        $activeSub = $user ? $user->subscription()->with('package')->first() : null;
                        $isExpiringSoon = false;
                        $expiringDaysLeft = 0;
                        if ($activeSub && $activeSub->expired_at) {
                            $expiringDaysLeft = (int) ceil(now()->diffInHours($activeSub->expired_at, false) / 24);
                            if ($expiringDaysLeft >= 0 && $expiringDaysLeft <= 3) {
                                $isExpiringSoon = true;
                            }
                        }

                        $unreadCount = $user ? $user->notifications()->whereNull('read_at')->count() : 0;
                        if ($isExpiringSoon) {
                            $unreadCount++;
                        }
                        $latestNotifications = $user ? $user->notifications()->latest()->take(5)->get() : collect();
                    @endphp
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open" id="notif-bell-btn"
                            class="relative p-2 text-slate-500 hover:bg-slate-50 rounded-xl transition cursor-pointer">
                            <i data-lucide="bell" class="w-5 h-5"></i>
                            @if($unreadCount > 0)
                                <span id="notif-badge-dot"
                                    class="absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-rose-500 rounded-full border-2 border-white"></span>
                            @endif
                        </button>
                        <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                            class="fixed right-4 top-16 sm:absolute sm:right-0 sm:top-auto sm:mt-2 bg-white border border-slate-100 rounded-2xl shadow-2xl shadow-slate-200/60 z-[999] overflow-hidden"
                            style="width: min(20rem, calc(100vw - 2rem));">
                            {{-- Header --}}
                            <div
                                class="flex items-center justify-between px-4 py-3 border-b border-slate-100 bg-slate-50/70">
                                <div class="flex items-center gap-2" id="notif-header-container">
                                    <i data-lucide="bell" class="w-3.5 h-3.5 text-slate-500"></i>
                                    <span class="text-xs font-extrabold text-slate-700 tracking-wide">Notifikasi</span>
                                    @if($unreadCount > 0)
                                        <span id="notif-badge-count"
                                            class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-rose-500 text-white text-[9px] font-bold">{{ $unreadCount }}</span>
                                    @endif
                                </div>
                                <div id="notif-mark-all-container" class="{{ $unreadCount > 0 ? '' : 'hidden' }}">
                                    <form action="{{ route('dashboard.notifications.read-all') }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                            class="text-[10px] font-bold text-emerald-600 hover:text-emerald-700 transition">Tandai
                                            Semua</button>
                                    </form>
                                </div>
                            </div>
                            {{-- Body --}}
                            <div id="notif-list-container" class="max-h-64 overflow-y-auto divide-y divide-slate-50">
                                @if($isExpiringSoon)
                                    <div
                                        class="px-4 py-4 flex gap-3 hover:bg-rose-50/50 transition bg-rose-50/20 border-l-4 border-rose-500">
                                        <div class="shrink-0 mt-0.5">
                                            <div
                                                class="flex items-center justify-center w-6 h-6 rounded-lg bg-rose-100 text-rose-600">
                                                <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                                            </div>
                                        </div>
                                        <div class="grow min-w-0 text-left">
                                            <p class="text-xs font-extrabold text-rose-950 flex items-center justify-between">
                                                Pemberitahuan Langganan
                                                <span
                                                    class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-rose-100 text-rose-700 animate-pulse">
                                                    {{ $expiringDaysLeft }} Hari Lagi
                                                </span>
                                            </p>
                                            <p class="text-[10px] text-rose-700 mt-1 leading-relaxed break-words font-medium">
                                                Masa aktif paket <strong>{{ $activeSub->package->name }}</strong> Anda tersisa
                                                {{ $expiringDaysLeft }} hari (berakhir
                                                {{ $activeSub->expired_at->format('d M Y') }}). Segera perpanjang agar layanan
                                                chatbot AI Anda tidak terhenti.
                                            </p>
                                            <a href="{{ route('checkout', ['package' => $activeSub->package->slug]) }}"
                                                class="inline-flex items-center gap-1.5 mt-2.5 px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-[10px] font-bold transition duration-200 shadow-sm shadow-rose-600/10">
                                                <i data-lucide="credit-card" class="w-3 h-3"></i>
                                                Perpanjang Sekarang
                                            </a>
                                        </div>
                                    </div>
                                @endif
                                @forelse($latestNotifications as $notif)
                                    <a href="{{ route('dashboard.notifications.go', $notif->id) }}"
                                        class="px-4 py-3 flex gap-3 hover:bg-slate-50/70 transition {{ !$notif->read_at ? 'bg-emerald-50/40' : '' }} block border-b border-slate-50 last:border-0">
                                        <div
                                            class="w-2 h-2 rounded-full mt-2 shrink-0 {{ !$notif->read_at ? 'bg-emerald-500' : 'bg-slate-200' }}">
                                        </div>
                                        <div class="grow min-w-0 text-left">
                                            <p class="text-[11px] font-bold text-slate-800 leading-snug">{{ $notif->title }}</p>
                                            <p class="text-[10px] text-slate-500 mt-0.5 leading-relaxed break-words">
                                                {{ $notif->message }}
                                            </p>
                                            <span
                                                class="text-[9px] text-slate-400 font-medium block mt-1">{{ $notif->created_at->diffForHumans() }}</span>
                                        </div>
                                    </a>
                                @empty
                                    @if(!$isExpiringSoon)
                                        <div class="flex flex-col items-center justify-center py-8 px-4 gap-2 text-center">
                                            <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center">
                                                <i data-lucide="bell-off" class="w-5 h-5 text-slate-400"></i>
                                            </div>
                                            <p class="text-xs font-semibold text-slate-500">Tidak ada notifikasi</p>
                                            <p class="text-[10px] text-slate-400">Semua notifikasi akan muncul di sini</p>
                                        </div>
                                    @endif
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="relative group">
                        <img src="{{ Auth::user()->avatar ?? 'https://www.gravatar.com/avatar/' . md5(strtolower(trim(Auth::user()->email))) . '?d=mp' }}"
                            class="h-10 w-10 rounded-full border border-slate-200 object-cover cursor-pointer"
                            alt="{{ Auth::user()->name }}">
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

            <div id="auto-refresh-content">
                @yield('content')
            </div>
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

        // Notification Polling System
        function pollNotifications() {
            fetch("{{ route('dashboard.notifications.poll') }}")
                .then(res => res.json())
                .then(data => {
                    // 1. Update Red Dot Badge on Bell button
                    const bellBtn = document.getElementById('notif-bell-btn');
                    if (bellBtn) {
                        let badge = document.getElementById('notif-badge-dot');
                        if (data.unread_count > 0) {
                            if (!badge) {
                                badge = document.createElement('span');
                                badge.id = 'notif-badge-dot';
                                badge.className = 'absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-rose-500 rounded-full border-2 border-white';
                                bellBtn.appendChild(badge);
                            }
                        } else if (badge) {
                            badge.remove();
                        }
                    }

                    // 2. Update Numeric Badge in Header
                    const headerContainer = document.getElementById('notif-header-container');
                    if (headerContainer) {
                        let badgeCount = document.getElementById('notif-badge-count');
                        if (data.unread_count > 0) {
                            if (!badgeCount) {
                                badgeCount = document.createElement('span');
                                badgeCount.id = 'notif-badge-count';
                                badgeCount.className = 'inline-flex items-center justify-center w-4 h-4 rounded-full bg-rose-500 text-white text-[9px] font-bold';
                                headerContainer.appendChild(badgeCount);
                            }
                            badgeCount.textContent = data.unread_count;
                        } else if (badgeCount) {
                            badgeCount.remove();
                        }
                    }

                    // 3. Update Mark All button visibility
                    const markAllContainer = document.getElementById('notif-mark-all-container');
                    if (markAllContainer) {
                        if (data.unread_count > 0) {
                            markAllContainer.classList.remove('hidden');
                        } else {
                            markAllContainer.classList.add('hidden');
                        }
                    }

                    // 4. Rebuild Notification List
                    const listContainer = document.getElementById('notif-list-container');
                    if (listContainer) {
                        let html = '';

                        // Add subscription expiry banner if active
                        if (data.is_expiring_soon) {
                            html += `
                                <div class="px-4 py-4 flex gap-3 hover:bg-rose-50/50 transition bg-rose-50/20 border-l-4 border-rose-500">
                                    <div class="shrink-0 mt-0.5">
                                        <div class="flex items-center justify-center w-6 h-6 rounded-lg bg-rose-100 text-rose-600">
                                            <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                                        </div>
                                    </div>
                                    <div class="grow min-w-0 text-left">
                                        <p class="text-xs font-extrabold text-rose-950 flex items-center justify-between">
                                            Pemberitahuan Langganan
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-rose-100 text-rose-700 animate-pulse">
                                                ${data.expiring_days_left} Hari Lagi
                                            </span>
                                        </p>
                                        <p class="text-[10px] text-rose-700 mt-1 leading-relaxed break-words font-medium">
                                            Masa aktif paket <strong>${data.package_name}</strong> Anda tersisa
                                            ${data.expiring_days_left} hari (berakhir ${data.expired_date}). Segera perpanjang agar layanan
                                            chatbot AI Anda tidak terhenti.
                                        </p>
                                        <a href="${data.checkout_url}" class="inline-flex items-center gap-1.5 mt-2.5 px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-[10px] font-bold transition duration-200 shadow-sm shadow-rose-600/10">
                                            <i data-lucide="credit-card" class="w-3 h-3"></i>
                                            Perpanjang Sekarang
                                        </a>
                                    </div>
                                </div>
                            `;
                        }

                        // Add each notification
                        if (data.notifications && data.notifications.length > 0) {
                            data.notifications.forEach(notif => {
                                const bgClass = !notif.is_read ? 'bg-emerald-50/40' : '';
                                const dotClass = !notif.is_read ? 'bg-emerald-500' : 'bg-slate-200';
                                html += `
                                    <a href="${notif.url}" class="px-4 py-3 flex gap-3 hover:bg-slate-50/70 transition ${bgClass} block border-b border-slate-50 last:border-0">
                                        <div class="w-2 h-2 rounded-full mt-2 shrink-0 ${dotClass}"></div>
                                        <div class="grow min-w-0 text-left">
                                            <p class="text-[11px] font-bold text-slate-800 leading-snug">${notif.title}</p>
                                            <p class="text-[10px] text-slate-500 mt-0.5 leading-relaxed break-words">
                                                ${notif.message}
                                            </p>
                                            <span class="text-[9px] text-slate-400 font-medium block mt-1">${notif.time_ago}</span>
                                        </div>
                                    </a>
                                `;
                            });
                        } else if (!data.is_expiring_soon) {
                            html = `
                                <div class="flex flex-col items-center justify-center py-8 px-4 gap-2 text-center">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center">
                                        <i data-lucide="bell-off" class="w-5 h-5 text-slate-400"></i>
                                    </div>
                                    <p class="text-xs font-semibold text-slate-500">Tidak ada notifikasi</p>
                                    <p class="text-[10px] text-slate-400">Semua notifikasi akan muncul di sini</p>
                                </div>
                            `;
                        }

                        listContainer.innerHTML = html;
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    }
                })
                .catch(err => console.warn("Failed to poll notifications:", err));
        }

        // Poll every 10 seconds
        setInterval(pollNotifications, 10000);

        @if(request()->routeIs([
            'dashboard',
            'dashboard.devices.index',
            'dashboard.contacts.index',
            'dashboard.broadcast.index',
            'dashboard.automation.index',
            'dashboard.follow-up.index',
            'dashboard.knowledge-base.index',
            'dashboard.ai-subscription.index',
            'dashboard.ai-subscription.analytics',
        ]))
        (function () {
            let isRefreshing = false;
            setInterval(async () => {
                if (isRefreshing || document.visibilityState !== 'visible') return;
                if (document.getElementById('splash-screen') || document.querySelector('.ob-step')) return;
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
</body>

</html>