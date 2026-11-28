@extends('dashboard.layout')

@section('title', 'Leads CRM')
@section('page_title', 'Lead Management (CRM)')

@section('content')
    <div class="w-full flex flex-col" x-data="{ openDetail: false, activeLeadId: null }">

        <!-- Brand Header & General Value Stats -->
        <div
            class="bg-gradient-to-r from-green-600 to-emerald-600 rounded-2xl p-6 text-white mb-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold">Lead Management Pipeline</h1>
                <p class="text-xs text-green-100 mt-1">Pantau prospek dari interaksi WhatsApp, kelola potensi penjualan, dan
                    atur agenda tindak lanjut.</p>
            </div>
            <div
                class="flex items-center gap-6 bg-white/10 backdrop-blur-md px-5 py-3 rounded-xl border border-white/10 shrink-0">
                <div class="text-left">
                    <span class="text-[10px] font-bold text-emerald-100 uppercase block tracking-wider">Total Potensi
                        Penjualan</span>
                    <span class="text-lg font-black tabular-nums">Rp{{ number_format($totalPipelineValue ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="w-px h-8 bg-white/20"></div>
                <div class="text-left">
                    <span class="text-[10px] font-bold text-emerald-100 uppercase block tracking-wider">Limit CRM</span>
                    <span class="text-lg font-black tabular-nums">{{ $totalLeads }} / {{ $maxLeads >= 999999 ? '🛡️ Unlimited' : $maxLeads }} Leads</span>
                </div>
            </div>
        </div>

        <!-- Upcoming Reminders Bar (Next 24 Hours) -->
        @if($upcomingReminders->count() > 0)
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 mb-6 shadow-sm">
                <div class="flex items-center gap-2 mb-3">
                    <i data-lucide="bell" class="w-4 h-4 text-amber-600 shrink-0"></i>
                    <h4 class="text-xs font-extrabold text-amber-800">Jadwal Pengingat Terdekat (24 Jam)</h4>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($upcomingReminders as $reminder)
                        <div class="bg-white border border-amber-100 rounded-xl p-3 flex items-start justify-between gap-2 shadow-2xs hover:shadow-xs hover:border-amber-300 transition duration-200 cursor-pointer"
                            onclick="openLeadDrawer('{{ $reminder->contact_id }}')">
                            <div class="min-w-0 flex-1">
                                <span
                                    class="text-[11px] font-bold text-slate-800 block truncate">{{ $reminder->contact->name ?: $reminder->contact->phone_number }}</span>
                                <span class="text-[9px] font-bold text-slate-400 block mt-0.5">
                                    {{ $reminder->reminder_at->diffForHumans() }} ({{ $reminder->reminder_at->format('d M H:i') }})
                                </span>
                                @if($reminder->note)
                                    <p class="text-[10px] text-amber-700 mt-1 line-clamp-1 italic">"{{ $reminder->note }}"</p>
                                @endif
                            </div>
                            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-400 mt-0.5"></i>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Top Statistics Summary -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
            @foreach($stages as $key => $stage)
                <div class="bg-white rounded-2xl border border-slate-100 p-4 shadow-sm hover:shadow-md transition duration-200">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">{{ $stage['label'] }}</span>
                        <span class="w-2.5 h-2.5 rounded-full {{ $stage['dot_color'] }}"></span>
                    </div>
                    <div class="flex flex-col">
                        <div class="flex items-baseline gap-2">
                            <span class="text-2xl font-extrabold text-slate-800">{{ $stats[$key] ?? 0 }}</span>
                            <span class="text-[10px] font-bold text-slate-400">Leads</span>
                        </div>
                        <span
                            class="text-[9px] font-bold text-emerald-600 mt-0.5">Rp{{ number_format($valueStats[$key] ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Filters & Search Bar -->
        <div
            class="bg-white rounded-2xl border border-slate-100 p-4 mb-6 shadow-sm flex flex-col 2xl:flex-row 2xl:items-center justify-between gap-3">
            <form method="GET" action="{{ route('dashboard.leads.index') }}"
                class="flex flex-wrap sm:flex-nowrap items-stretch sm:items-center gap-2.5 w-full">
                <!-- Search -->
                <div class="relative flex-1 min-w-[200px]">
                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, WhatsApp, atau tag..."
                        class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:border-green-500 focus:bg-white transition">
                </div>

                <!-- Tag Filter -->
                <div class="relative min-w-[130px] shrink-0">
                    <select name="tag" onchange="this.form.submit()"
                        class="w-full pl-3 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:border-green-500 focus:bg-white transition appearance-none">
                        <option value="">Semua Tag</option>
                        @foreach($tags as $tag)
                            <option value="{{ $tag->id }}" {{ $tagId == $tag->id ? 'selected' : '' }}>{{ $tag->name }}</option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down"
                        class="absolute right-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-400 pointer-events-none"></i>
                </div>

                <!-- Status Filter -->
                <div class="relative min-w-[140px] shrink-0">
                    <select name="status" onchange="this.form.submit()"
                        class="w-full pl-3 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:border-green-500 focus:bg-white transition appearance-none">
                        <option value="">Semua Status</option>
                        @foreach($stages as $key => $stage)
                            <option value="{{ $key }}" {{ $statusFilter == $key ? 'selected' : '' }}>{{ $stage['label'] }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down"
                        class="absolute right-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-400 pointer-events-none"></i>
                </div>

                <!-- Device Filter -->
                <div class="relative min-w-[140px] shrink-0">
                    <select name="device_id" onchange="this.form.submit()"
                        class="w-full pl-3 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:border-green-500 focus:bg-white transition appearance-none">
                        <option value="">Semua Device</option>
                        @foreach($devices as $dev)
                            <option value="{{ $dev->id }}" {{ $deviceId == $dev->id ? 'selected' : '' }}>
                                {{ $dev->profile_name ?: $dev->session_name }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down"
                        class="absolute right-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-400 pointer-events-none"></i>
                </div>

                @if($search || $tagId || $statusFilter || $deviceId)
                    <a href="{{ route('dashboard.leads.index') }}"
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold text-center transition whitespace-nowrap shrink-0">
                        Reset
                    </a>
                @endif
            </form>

            <div class="flex items-center gap-2 flex-wrap justify-end shrink-0">
                <a href="{{ route('dashboard.leads.pipeline') }}"
                    class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-2 transition border border-slate-200 whitespace-nowrap">
                    <i data-lucide="settings" class="w-4 h-4 shrink-0"></i>
                    <span>Kelola Pipeline</span>
                </a>

                <!-- Export Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" @click.outside="open = false"
                        class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-2 transition border border-slate-200 whitespace-nowrap">
                        <i data-lucide="download" class="w-4 h-4 shrink-0"></i>
                        <span>Export</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                    </button>
                    <div x-show="open" x-transition
                        class="absolute right-0 mt-1.5 w-36 bg-white border border-slate-200 rounded-xl shadow-lg z-50 py-1"
                        style="display: none;">
                        <a href="{{ route('dashboard.leads.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
                            class="flex items-center gap-2 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                            <i data-lucide="file-text" class="w-3.5 h-3.5 text-slate-400"></i>
                            Export CSV
                        </a>
                        <a href="{{ route('dashboard.leads.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
                            class="flex items-center gap-2 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-green-600"></i>
                            Export XLSX
                        </a>
                    </div>
                </div>

                <a href="{{ route('dashboard.contacts.create') }}"
                    class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-xl text-xs font-bold inline-flex items-center justify-center gap-2 transition whitespace-nowrap">
                    <i data-lucide="plus" class="w-4 h-4 shrink-0"></i>
                    <span>Tambah Lead Baru</span>
                </a>
            </div>
        </div>

        <!-- Kanban Board -->
        <div class="flex-1 overflow-x-auto pb-6 -mx-6 md:-mx-8 px-6 md:px-8">
            <div class="flex gap-5 min-h-[500px] pb-4" style="width: max-content; min-width: 100%;">
                @foreach($stages as $key => $stage)
                    <div class="w-80 bg-slate-100/50 rounded-2xl border border-slate-200/60 p-4 flex flex-col shrink-0"
                        ondragover="allowDrop(event)" ondrop="drop(event, '{{ $key }}')">

                        <!-- Stage Header -->
                        <div
                            class="flex items-center justify-between mb-4 pb-2 border-b border-slate-200 {{ $stage['header_color'] }} border-b-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full {{ $stage['dot_color'] }}"></span>
                                <h3 class="text-xs font-extrabold text-slate-800">{{ $stage['label'] }}</h3>
                            </div>
                            <span
                                class="px-2 py-0.5 bg-slate-200 text-slate-600 rounded-full text-[10px] font-extrabold">{{ $stage['leads']->count() }}</span>
                        </div>

                        <!-- Cards Container -->
                        <div id="column-{{ $key }}"
                            class="flex-1 flex flex-col gap-3 overflow-y-auto max-h-[600px] min-h-[300px]">
                            @forelse($stage['leads'] as $lead)
                                <div class="bg-white border border-slate-200 rounded-xl p-4 pb-12 shadow-xs hover:shadow-md hover:border-slate-300 transition duration-200 cursor-pointer select-none relative group"
                                    draggable="true" ondragstart="drag(event, '{{ $lead->id }}')" id="lead-{{ $lead->id }}"
                                    onclick="openLeadDrawer('{{ $lead->id }}')">

                                    <div class="flex items-start justify-between gap-2 mb-2">
                                        <h4 class="text-xs font-bold text-slate-800 group-hover:text-green-600 transition truncate">
                                            {{ $lead->name ?: 'No Name' }}</h4>
                                        <span
                                            class="px-2 py-0.5 bg-slate-100 text-slate-500 rounded text-[9px] font-bold shrink-0">{{ $stage['label'] }}</span>
                                    </div>

                                    <div class="flex items-center justify-between gap-2 mb-3">
                                        <p class="text-[10px] font-medium text-slate-400 flex items-center gap-1 truncate">
                                            <i data-lucide="phone" class="w-3 h-3 text-slate-300"></i>
                                            {{ $lead->display_phone }}
                                        </p>
                                        @if($lead->lead_value > 0)
                                            <span
                                                class="text-[10px] font-extrabold text-emerald-600 shrink-0">Rp{{ number_format($lead->lead_value, 0, ',', '.') }}</span>
                                        @endif
                                    </div>

                                    @if($lead->device)
                                        <div class="flex items-center gap-1.5 text-[9px] font-bold text-slate-500 bg-slate-50 border border-slate-100 rounded-lg px-2 py-0.5 w-fit mb-3">
                                            <i data-lucide="smartphone" class="w-3 h-3 text-slate-400 shrink-0"></i>
                                            <span class="truncate max-w-[120px]">{{ $lead->device->profile_name ?: $lead->device->session_name }}</span>
                                            @if($lead->device->phone_number)
                                                <span class="text-slate-300">|</span>
                                                <span class="text-[8px] font-medium text-slate-400 shrink-0">{{ $lead->device->phone_number }}</span>
                                            @endif
                                        </div>
                                    @endif

                                    <!-- Tags inside card -->
                                    @if($lead->tags->count() > 0)
                                        <div class="flex flex-wrap gap-1 mb-3">
                                            @foreach($lead->tags->take(2) as $tag)
                                                <span class="px-1.5 py-0.5 rounded text-[8px] font-extrabold text-white"
                                                    style="background-color: {{ $tag->color }}">{{ $tag->name }}</span>
                                            @endforeach
                                            @if($lead->tags->count() > 2)
                                                <span
                                                    class="px-1.5 py-0.5 bg-slate-100 text-slate-500 rounded text-[8px] font-bold">+{{ $lead->tags->count() - 2 }}</span>
                                            @endif
                                        </div>
                                    @endif

                                    <!-- AI Recommendation Status -->
                                    @if($lead->ai_recommendation_status === 'pending' && $lead->ai_recommended_status)
                                        @php
                                            // Find stage matching recommendation name
                                            $recommendedStage = null;
                                            foreach($stages as $stg) {
                                                if (strtolower($stg['label']) === strtolower($lead->ai_recommended_status)) {
                                                    $recommendedStage = $stg;
                                                    break;
                                                }
                                            }
                                            $recColor = $recommendedStage ? $recommendedStage['color'] : 'bg-slate-50 text-slate-800 border-slate-100';
                                        @endphp
                                        <div class="mt-3 p-2.5 rounded-xl border {{ $recColor }} text-[10px] space-y-2 relative z-30" onclick="event.stopPropagation()">
                                            <div class="flex items-center justify-between font-extrabold uppercase tracking-wider text-[8px]">
                                                <span class="flex items-center gap-1">
                                                    <i data-lucide="sparkles" class="w-3 h-3 animate-pulse"></i>
                                                    Rekomendasi AI
                                                </span>
                                                @if($lead->ai_confidence)
                                                    <span>Confidence: {{ $lead->ai_confidence }}%</span>
                                                @endif
                                            </div>
                                            <p class="font-bold leading-normal">
                                                Status kemungkinan <strong class="underline">{{ $recommendedStage ? $recommendedStage['label'] : $lead->ai_recommended_status }}</strong>.
                                                @if($lead->ai_recommended_status_sequence)
                                                    <span class="mt-1 inline-flex items-center gap-1 rounded-lg bg-white/80 px-2 py-1 text-[9px] font-extrabold text-slate-700 ring-1 ring-white/70">
                                                        <i data-lucide="history" class="w-3 h-3"></i>
                                                        Jika disetujui: {{ $recommendedStage ? $recommendedStage['label'] : $lead->ai_recommended_status }} ke-{{ $lead->ai_recommended_status_sequence }} kali
                                                    </span>
                                                    @if($lead->ai_recommended_status_previous_count > 0)
                                                        <span class="block mt-1 text-[9px] font-semibold text-slate-55/70">
                                                            Pernah masuk status ini {{ $lead->ai_recommended_status_previous_count }}x sebelumnya.
                                                        </span>
                                                    @endif
                                                @endif
                                                @if($lead->ai_recommendation_reason)
                                                    <span class="block mt-1 font-medium text-slate-55/60 italic">"{{ $lead->ai_recommendation_reason }}"</span>
                                                @endif
                                            </p>
                                            <div class="flex items-center gap-1.5 pt-1">
                                                <button onclick="approveRecommendation('{{ $lead->id }}')" 
                                                        class="flex-1 py-1 px-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-extrabold text-[9px] transition-colors shadow-sm">
                                                    Setujui
                                                </button>
                                                <button onclick="dismissRecommendation('{{ $lead->id }}')" 
                                                        class="flex-1 py-1 px-2 bg-white hover:bg-slate-50 text-slate-700 rounded-lg font-extrabold text-[9px] transition-colors border border-slate-200">
                                                    Abaikan
                                                </button>
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Bottom Info -->
                                    <div
                                        class="flex items-center justify-between border-t border-slate-50 pt-2.5 mt-1 text-[9px] text-slate-400 font-bold">
                                        <span class="flex items-center gap-1">
                                            <i data-lucide="message-square" class="w-3 h-3 text-slate-300"></i>
                                            {{ $lead->total_messages }} Chat
                                        </span>
                                        <span class="flex items-center gap-1">
                                            <i data-lucide="clock" class="w-3 h-3 text-slate-300"></i>
                                            {{ $lead->last_interaction ? $lead->last_interaction->diffForHumans() : 'Tidak aktif' }}
                                        </span>
                                    </div>

                                    <!-- Quick Actions Panel (always visible on mobile, hover-only on desktop) -->
                                    <div class="absolute inset-x-0 bottom-0 bg-slate-50 border-t border-slate-100 rounded-b-xl px-3 py-2 flex items-center justify-between opacity-100 transition-opacity duration-200 z-20"
                                        onclick="event.stopPropagation()">
                                        <div class="flex items-center gap-2">
                                            <!-- WhatsApp Chat Link in Inbox -->
                                            <a href="{{ route('dashboard.inbox') }}?search={{ str_replace(['+', ' '], '', $lead->phone_number) }}"
                                                class="p-1 text-green-600 hover:bg-green-50 rounded-lg transition"
                                                title="Chat WhatsApp">
                                                <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                                            </a>
                                            <!-- Detail Drawer Trigger -->
                                            <button onclick="openLeadDrawer('{{ $lead->id }}')"
                                                class="p-1 text-slate-500 hover:bg-slate-200 rounded-lg transition"
                                                title="Lihat Detail">
                                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            </button>
                                            <!-- Note Drawer focus -->
                                            <button onclick="openLeadDrawerAndFocusNote('{{ $lead->id }}')"
                                                class="p-1 text-blue-600 hover:bg-blue-50 rounded-lg transition"
                                                title="Tambah Catatan">
                                                <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>
                                        <div class="relative">
                                            <select onchange="updateLeadStatusDirect('{{ $lead->id }}', this.value)"
                                                class="bg-white border border-slate-200 rounded px-1.5 py-0.5 text-[9px] font-bold text-slate-600 focus:outline-none focus:border-green-500 cursor-pointer">
                                                <option value="" disabled selected>Pindah Status</option>
                                                @foreach($stages as $sKey => $sVal)
                                                    @if($sKey !== $key)
                                                        <option value="{{ $sKey }}">{{ $sVal['label'] }}</option>
                                                    @endif
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                </div>
                            @empty
                                <div
                                    class="flex flex-col items-center justify-center py-8 border-2 border-dashed border-slate-200 rounded-xl text-center text-slate-400 opacity-60">
                                    <i data-lucide="folder" class="w-5 h-5 mb-1 text-slate-300"></i>
                                    <span class="text-[10px] font-semibold">Tarik lead ke sini</span>
                                </div>
                            @endforelse
                        </div>

                    </div>
                @endforeach
            </div>
        </div>

        <!-- Sliding Side Drawer for Details -->
        <div id="drawer-backdrop"
            class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-[9990] hidden transition-opacity duration-300"
            onclick="closeLeadDrawer()"></div>

        <div id="lead-drawer"
            class="fixed top-0 right-0 h-full w-full max-w-5xl bg-white shadow-2xl z-[9991] transform translate-x-full transition-transform duration-300 ease-in-out flex flex-col">
            <!-- Drawer Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50 shrink-0">
                <div class="flex items-center gap-3">
                    <div id="drawer-avatar"
                        class="w-10 h-10 rounded-full bg-green-100 text-green-700 flex items-center justify-center font-extrabold text-sm border border-green-200">
                        -
                    </div>
                    <div>
                        <h3 id="drawer-title-name" class="text-sm font-extrabold text-slate-800">Lead Detail</h3>
                        <p id="drawer-title-phone"
                            class="text-[10px] font-bold text-slate-400 flex items-center gap-1 mt-0.5">
                            <i data-lucide="phone" class="w-3 h-3"></i> -
                        </p>
                    </div>
                </div>
                <button onclick="closeLeadDrawer()"
                    class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Tab Selector -->
            <div class="flex border-b border-slate-100 px-6 bg-slate-50 shrink-0 overflow-x-auto">
                <button id="drawer-tab-insights" onclick="switchDrawerTab('insights')"
                    class="px-4 py-3 text-xs font-bold border-b-2 border-green-600 text-green-600 transition whitespace-nowrap">
                    Insight Lead
                </button>
                <button id="drawer-tab-info" onclick="switchDrawerTab('info')"
                    class="px-4 py-3 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-700 transition whitespace-nowrap">
                    Detail Lead
                </button>
                <button id="drawer-tab-activity" onclick="switchDrawerTab('activity')"
                    class="px-4 py-3 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-700 transition whitespace-nowrap">
                    Timeline Aktivitas
                </button>
                <button id="drawer-tab-chat" onclick="switchDrawerTab('chat')"
                    class="px-4 py-3 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-700 transition whitespace-nowrap">
                    Riwayat Percakapan
                </button>
            </div>

            <!-- Drawer Content Body -->
            <div class="flex-1 overflow-y-auto">
                <!-- TAB 0: LEAD INSIGHTS -->
                <div id="drawer-content-insights" class="p-6 space-y-6">
                    <div id="insights-summary-grid" class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-7 gap-3"></div>

                    <div class="grid gap-4 xl:grid-cols-[1fr_0.9fr]">
                        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                            <div class="flex items-center justify-between mb-4">
                                <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Ringkasan Pelanggan</h4>
                                <i data-lucide="user-round" class="w-4 h-4 text-green-600"></i>
                            </div>
                            <div id="insights-overview" class="grid gap-3 sm:grid-cols-2 text-xs"></div>
                        </div>

                        <div class="bg-gradient-to-br from-green-600 to-emerald-600 rounded-2xl p-5 text-white shadow-sm">
                            <div class="flex items-center justify-between mb-4">
                            <h4 class="text-xs font-extrabold uppercase tracking-wider text-green-50">Skor Lead</h4>
                                <i data-lucide="gauge" class="w-4 h-4 text-green-100"></i>
                            </div>
                            <div class="flex items-end justify-between gap-4">
                                <div>
                                    <p id="insights-score-value" class="text-5xl font-black">0</p>
                                    <p id="insights-score-category" class="mt-1 text-sm font-bold text-green-50">-</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-green-100">Progress Pipeline</p>
                                    <p id="insights-pipeline-progress" class="text-3xl font-black">0%</p>
                                    <p id="insights-engagement-level" class="mt-1 text-xs font-bold text-green-50">-</p>
                                </div>
                            </div>
                            <div class="mt-5 h-2 overflow-hidden rounded-full bg-white/20">
                                <div id="insights-score-bar" class="h-full rounded-full bg-white transition-all duration-500" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-4 xl:grid-cols-5">
                        <div class="xl:col-span-3 bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                            <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-4">Statistik Lead</h4>
                            <div id="insights-statistics" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3"></div>
                        </div>
                        <div class="xl:col-span-2 bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                            <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-4">Insight AI Lead</h4>
                            <p id="insights-ai-summary" class="text-xs leading-6 text-slate-600"></p>
                            <div id="insights-ai-recommendations" class="mt-4 space-y-2"></div>
                        </div>
                    </div>

                    <div class="grid gap-4 xl:grid-cols-2">
                        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Riwayat Status</h4>
                                <span class="text-[10px] font-bold text-slate-400">Scroll untuk melihat semua</span>
                            </div>
                            <div id="insights-status-history" class="relative max-h-[340px] overflow-y-auto pl-4 pr-2"></div>
                        </div>
                        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                            <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-4">Analitik Status</h4>
                            <div id="insights-status-analytics" class="space-y-3"></div>
                        </div>
                    </div>

                    <div class="grid gap-4 xl:grid-cols-2">
                        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                            <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-4">Insight Follow Up</h4>
                            <div id="insights-followup" class="grid gap-3 sm:grid-cols-2"></div>
                        </div>
                        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                            <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-4">Insight Broadcast</h4>
                            <div id="insights-broadcast" class="grid gap-3 sm:grid-cols-2"></div>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                        <div class="mb-4 flex items-center justify-between gap-3">
                            <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Timeline Aktivitas Lead</h4>
                            <span class="text-[10px] font-bold text-slate-400">Scroll untuk melihat semua</span>
                        </div>
                        <div id="insights-lead-timeline" class="relative max-h-[420px] overflow-y-auto pl-6 pr-2"></div>
                    </div>
                </div>

                <!-- TAB 1: INFO -->
                <div id="drawer-content-info" class="p-6 space-y-6 hidden">
                    <!-- Status & Lead Value Card -->
                    <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div>
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Status
                                Lead</span>
                            <select id="drawer-status-select" onchange="updateLeadField('lead_status_id', this.value)"
                                class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl text-xs font-bold focus:outline-none focus:border-green-500 transition">
                                @foreach($stages as $key => $stage)
                                    <option value="{{ $key }}">{{ $stage['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Potensi
                                Nilai Transaksi</span>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-xs font-extrabold text-slate-405">Rp</span>
                                <input type="number" id="drawer-input-value" onchange="updateLeadValue(this.value)"
                                    class="w-full pl-8 pr-2.5 py-1.5 bg-white border border-slate-200 rounded-xl text-xs font-extrabold focus:outline-none focus:border-green-500 transition"
                                    placeholder="0">
                            </div>
                        </div>
                        <div>
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Jumlah
                                Chat</span>
                            <p id="drawer-info-chats" class="text-xs font-bold text-slate-700 py-1.5">-</p>
                        </div>
                        <div>
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Terakhir
                                Aktif</span>
                            <p id="drawer-info-active" class="text-xs font-bold text-slate-700 py-1.5">-</p>
                        </div>
                    </div>

                    <!-- Update Name Form -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2">Informasi Umum</h4>
                        <div>
                            <label class="text-[10px] font-bold text-slate-500 block mb-1">Nama Customer</label>
                            <input type="text" id="drawer-input-name" onchange="updateLeadField('name', this.value)"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:border-green-500 focus:outline-none transition">
                        </div>
                    </div>

                    <!-- Tag Management Section -->
                    <div>
                        <h4
                            class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-2 flex items-center justify-between">
                            <span>Tag Lead</span>
                            <select id="drawer-tag-add-select" onchange="addLeadTag(this.value); this.value='';"
                                class="pl-2.5 pr-8 py-1 bg-green-50 border border-green-100 hover:bg-green-100 text-green-700 rounded-lg text-[10px] font-extrabold focus:outline-none appearance-none cursor-pointer">
                                <option value="">+ Tambah Tag</option>
                            </select>
                        </h4>
                        <div id="drawer-tags-container" class="flex flex-wrap gap-1.5 py-1"></div>
                    </div>

                    <!-- Reminder / Pengingat Section -->
                    <div class="border-t border-slate-100 pt-6">
                        <h4
                            class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-3 flex items-center justify-between">
                            <span>Agenda Pengingat (Reminder)</span>
                            <span id="reminder-badge-count"
                                class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded-full text-[9px] font-extrabold">0
                                Aktif</span>
                        </h4>

                        <div class="bg-amber-50/50 border border-amber-100 rounded-2xl p-4 mb-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                                <div>
                                    <label class="text-[10px] font-bold text-slate-500 block mb-1">Waktu (Tanggal &
                                        Jam)</label>
                                    <input type="datetime-local" id="drawer-reminder-time"
                                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold focus:border-amber-400 focus:outline-none transition">
                                </div>
                                <div>
                                    <label class="text-[10px] font-bold text-slate-500 block mb-1">Catatan Pengingat</label>
                                    <input type="text" id="drawer-reminder-note" placeholder="Misal: telepon ulang"
                                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold focus:border-amber-400 focus:outline-none transition">
                                </div>
                            </div>
                            <button onclick="submitLeadReminder()"
                                class="w-full py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition">
                                <i data-lucide="bell" class="w-4 h-4"></i>
                                Jadwalkan Pengingat
                            </button>
                        </div>

                        <!-- Reminders List -->
                        <div id="drawer-reminders-list" class="space-y-2 max-h-40 overflow-y-auto pr-1"></div>
                    </div>

                    <!-- Admin Notes Section -->
                    <div class="border-t border-slate-100 pt-6">
                        <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-3">Catatan Admin</h4>

                        <div
                            class="mb-4 bg-slate-50 border border-slate-200 rounded-2xl p-3 focus-within:border-green-500 focus-within:bg-white transition duration-200">
                            <textarea id="drawer-new-note" placeholder="Tulis catatan admin baru di sini..." rows="3"
                                class="w-full bg-transparent resize-none border-0 p-0 text-xs font-semibold text-slate-700 focus:ring-0 focus:outline-none placeholder-slate-400"></textarea>

                            <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-200/60">
                                <select id="drawer-note-type"
                                    class="px-2 py-1 bg-white border border-slate-200 rounded-lg text-[10px] font-extrabold focus:outline-none text-slate-600">
                                    <option value="general">Catatan Umum</option>
                                    <option value="sales">Negosiasi & Sales</option>
                                    <option value="support">Bantuan / Support</option>
                                    <option value="internal">Catatan Internal</option>
                                </select>
                                <button onclick="submitLeadNote()"
                                    class="px-3.5 py-1.5 bg-green-600 hover:bg-green-700 text-white rounded-lg text-[10px] font-extrabold transition">
                                    Simpan Catatan
                                </button>
                            </div>
                        </div>

                        <div id="drawer-notes-list" class="space-y-3 max-h-80 overflow-y-auto pr-1"></div>
                    </div>
                </div>

                <!-- TAB 2: ACTIVITY TIMELINE -->
                <div id="drawer-content-activity" class="p-6 hidden space-y-4">
                    <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-4">Timeline Aktivitas</h4>

                    <!-- Timeline container -->
                    <div class="relative pl-6 pr-2" id="drawer-activities-timeline">
                        <!-- Loaded dynamically via JS -->
                    </div>
                </div>

                <!-- TAB 3: CHAT HISTORY -->
                <div id="drawer-content-chat" class="p-6 hidden h-full flex flex-col">
                    <div
                        class="bg-slate-50 border border-slate-200 rounded-2xl p-3 flex-1 flex flex-col h-[500px] relative overflow-hidden">
                        <div class="absolute inset-0 opacity-[0.03] pointer-events-none"
                            style="background-image: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png'); background-repeat: repeat;">
                        </div>
                        <div id="drawer-chat-container" class="flex-1 overflow-y-auto space-y-3 p-2 relative z-10"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let activeLeadData = null;

        // Native Drag and Drop Logic
        function allowDrop(ev) {
            ev.preventDefault();
        }

        function drag(ev, contactId) {
            ev.dataTransfer.setData("text/plain", contactId);
            const card = document.getElementById('lead-' + contactId);
            if (card) {
                setTimeout(() => { card.style.opacity = '0.4'; }, 0);
            }
        }

        document.addEventListener("dragend", function (event) {
            const contactId = event.target.id.replace('lead-', '');
            const card = document.getElementById('lead-' + contactId);
            if (card) {
                card.style.opacity = '1';
            }
        });

        function drop(ev, targetStatus) {
            ev.preventDefault();
            const contactId = ev.dataTransfer.getData("text/plain");

            fetch("{{ route('dashboard.leads.update-status') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({
                    contact_id: contactId,
                    status: targetStatus
                })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert("Gagal memindahkan lead: " + data.message);
                    }
                })
                .catch(err => {
                    console.error("Error updating lead status:", err);
                    alert("Terjadi kesalahan jaringan.");
                });
        }

        // Quick Action: Update Status directly from card dropdown
        function updateLeadStatusDirect(contactId, newStatus) {
            fetch("{{ route('dashboard.leads.update-status') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({
                    contact_id: contactId,
                    status: newStatus
                })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert("Gagal memindahkan status: " + data.message);
                    }
                })
                .catch(err => console.error("Error updating status:", err));
        }

        // Drawer tabs
        function switchDrawerTab(tab) {
            const btnInsights = document.getElementById('drawer-tab-insights');
            const btnInfo = document.getElementById('drawer-tab-info');
            const btnActivity = document.getElementById('drawer-tab-activity');
            const btnChat = document.getElementById('drawer-tab-chat');

            const contentInsights = document.getElementById('drawer-content-insights');
            const contentInfo = document.getElementById('drawer-content-info');
            const contentActivity = document.getElementById('drawer-content-activity');
            const contentChat = document.getElementById('drawer-content-chat');

            btnInsights.className = "px-4 py-3 text-xs font-bold border-b-2 " + (tab === 'insights' ? 'border-green-600 text-green-600' : 'border-transparent text-slate-500 hover:text-slate-700') + " transition whitespace-nowrap";
            btnInfo.className = "px-4 py-3 text-xs font-bold border-b-2 " + (tab === 'info' ? 'border-green-600 text-green-600' : 'border-transparent text-slate-500 hover:text-slate-700') + " transition whitespace-nowrap";
            btnActivity.className = "px-4 py-3 text-xs font-bold border-b-2 " + (tab === 'activity' ? 'border-green-600 text-green-600' : 'border-transparent text-slate-500 hover:text-slate-700') + " transition whitespace-nowrap";
            btnChat.className = "px-4 py-3 text-xs font-bold border-b-2 " + (tab === 'chat' ? 'border-green-600 text-green-600' : 'border-transparent text-slate-500 hover:text-slate-700') + " transition whitespace-nowrap";

            if (tab === 'insights') {
                contentInsights.classList.remove('hidden');
                contentInfo.classList.add('hidden');
                contentActivity.classList.add('hidden');
                contentChat.classList.add('hidden');
            } else if (tab === 'info') {
                contentInsights.classList.add('hidden');
                contentInfo.classList.remove('hidden');
                contentActivity.classList.add('hidden');
                contentChat.classList.add('hidden');
            } else if (tab === 'activity') {
                contentInsights.classList.add('hidden');
                contentInfo.classList.add('hidden');
                contentActivity.classList.remove('hidden');
                contentChat.classList.add('hidden');
                loadLeadActivities();
            } else {
                contentInsights.classList.add('hidden');
                contentInfo.classList.add('hidden');
                contentActivity.classList.add('hidden');
                contentChat.classList.remove('hidden');
                setTimeout(() => {
                    const container = document.getElementById('drawer-chat-container');
                    container.scrollTop = container.scrollHeight;
                }, 50);
            }
        }

        // Open Lead Detail Drawer
        function openLeadDrawer(contactId) {
            document.getElementById('drawer-backdrop').classList.remove('hidden');
            document.getElementById('lead-drawer').classList.remove('translate-x-full');
            switchDrawerTab('insights');

            fetch(`/dashboard/leads/${contactId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        activeLeadData = data;
                        populateLeadDrawer(data);
                    }
                })
                .catch(err => console.error("Error fetching lead detail:", err));
        }

        // Open Drawer and focus on notes input
        function openLeadDrawerAndFocusNote(contactId) {
            openLeadDrawer(contactId);
            setTimeout(() => {
                const textarea = document.getElementById('drawer-new-note');
                if (textarea) {
                    textarea.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    textarea.focus();
                }
            }, 500);
        }

        function closeLeadDrawer() {
            document.getElementById('drawer-backdrop').classList.add('hidden');
            document.getElementById('lead-drawer').classList.add('translate-x-full');
            activeLeadData = null;
        }

        // Populate drawer elements
        function populateLeadDrawer(data) {
            const c = data.contact;

            // Avatar initials
            const initials = c.name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
            document.getElementById('drawer-avatar').innerText = initials || '-';

            // Header title
            document.getElementById('drawer-title-name').innerText = c.name;
            document.getElementById('drawer-title-phone').innerHTML = `<i data-lucide="phone" class="w-3.5 h-3.5"></i> ${c.display_phone || c.clean_phone || c.phone_number}`;

            // Form & metadata
            document.getElementById('drawer-status-select').value = c.lead_status_id || '';
            document.getElementById('drawer-input-value').value = c.lead_value || 0;
            document.getElementById('drawer-info-chats').innerText = c.total_messages + ' Pesan';
            document.getElementById('drawer-info-active').innerText = c.last_active;
            document.getElementById('drawer-input-name').value = c.name;

            populateLeadInsights(data.insights);

            // Tags List
            const tagsContainer = document.getElementById('drawer-tags-container');
            tagsContainer.innerHTML = '';
            data.tags.forEach(t => {
                const span = document.createElement('span');
                span.className = "px-2 py-0.5 rounded-lg text-[10px] font-extrabold text-white flex items-center gap-1.5 transition";
                span.style.backgroundColor = t.color;
                span.innerHTML = `
                    ${t.name}
                    <button onclick="removeLeadTag(${t.id})" class="hover:text-slate-200 font-bold focus:outline-none">×</button>
                `;
                tagsContainer.appendChild(span);
            });

            // Tag Add Dropdown Options
            const tagAddSelect = document.getElementById('drawer-tag-add-select');
            tagAddSelect.innerHTML = '<option value="">+ Tambah Tag</option>';
            data.all_tags.forEach(t => {
                const isAttached = data.tags.some(attached => attached.id === t.id);
                if (!isAttached) {
                    const opt = document.createElement('option');
                    opt.value = t.id;
                    opt.innerText = t.name;
                    tagAddSelect.appendChild(opt);
                }
            });

            // Reminders List
            populateRemindersList(data.reminders);

            // Notes List
            const notesList = document.getElementById('drawer-notes-list');
            notesList.innerHTML = '';
            if (data.notes.length === 0) {
                notesList.innerHTML = `<div class="py-4 text-center text-slate-400 text-[10px] font-semibold">Belum ada catatan admin.</div>`;
            } else {
                data.notes.forEach(note => {
                    const typeLabels = { 'general': 'Umum', 'sales': 'Sales', 'support': 'Support', 'internal': 'Internal' };
                    const noteDiv = document.createElement('div');
                    noteDiv.className = "p-3 bg-slate-50 border border-slate-100 rounded-xl flex flex-col gap-1.5";
                    noteDiv.innerHTML = `
                        <div class="flex items-center justify-between">
                            <span class="text-[8px] font-extrabold px-1.5 py-0.5 rounded bg-slate-200 text-slate-650 uppercase">${typeLabels[note.note_type] || 'Umum'}</span>
                            <span class="text-[9px] text-slate-400 font-bold">${note.created_at}</span>
                        </div>
                        <p class="text-xs font-semibold text-slate-700 whitespace-pre-wrap">${note.content}</p>
                        <div class="flex justify-end text-[9px] font-bold text-slate-400">Oleh: ${note.user_name}</div>
                    `;
                    notesList.appendChild(noteDiv);
                });
            }

            // Chat History Bubble list
            const chatContainer = document.getElementById('drawer-chat-container');
            chatContainer.innerHTML = '';
            if (data.messages.length === 0) {
                chatContainer.innerHTML = `
                    <div class="flex flex-col items-center justify-center py-20 text-slate-400 opacity-60">
                        <i data-lucide="message-square-off" class="w-8 h-8 mb-2"></i>
                        <p class="text-[10px] font-bold">Tidak ada riwayat chat</p>
                    </div>
                `;
            } else {
                data.messages.forEach(msg => {
                    const msgWrapper = document.createElement('div');
                    msgWrapper.className = `flex ${msg.direction === 'outbound' ? 'justify-end' : 'justify-start'}`;

                    const bubble = document.createElement('div');
                    if (msg.direction === 'outbound') {
                        bubble.className = "max-w-[80%] bg-[#d9fdd3] text-[#111b21] rounded-2xl rounded-tr-none px-3 py-2 text-xs font-semibold shadow-2xs border border-[#cfeecb]/75";
                    } else {
                        bubble.className = "max-w-[80%] bg-white text-[#111b21] rounded-2xl rounded-tl-none px-3 py-2 text-xs font-semibold shadow-2xs border border-slate-100";
                    }

                    const aiIndicator = msg.ai_reply
                        ? '<span class="inline-flex items-center gap-0.5 px-1 bg-green-150 text-[8px] font-extrabold text-green-700 rounded mr-1">AI</span>'
                        : '';

                    bubble.innerHTML = `
                        <p class="whitespace-pre-wrap leading-relaxed">${msg.message_text}</p>
                        <div class="flex items-center justify-end gap-1 mt-1 text-[8px] text-slate-400 font-bold">
                            ${aiIndicator}
                            <span>${msg.created_at}</span>
                        </div>
                    `;
                    msgWrapper.appendChild(bubble);
                    chatContainer.appendChild(msgWrapper);
                });
            }

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function populateLeadInsights(insights) {
            if (!insights) return;

            const summaryGrid = document.getElementById('insights-summary-grid');
            const summaryItems = [
                ['Total Percakapan', insights.summary.total_chat, 'message-square'],
                ['Total Follow Up', insights.summary.total_follow_up, 'send'],
                ['Total Broadcast', insights.summary.total_broadcast, 'megaphone'],
                ['Perubahan Status', insights.summary.status_changes, 'git-commit'],
                ['Skor Lead', insights.summary.lead_score, 'gauge'],
                ['Progress Pipeline', insights.summary.pipeline_progress + '%', 'percent'],
                ['Tingkat Engagement', insights.summary.engagement_level, 'activity'],
            ];
            summaryGrid.innerHTML = summaryItems.map(([label, value, icon]) => `
                <div class="bg-white border border-slate-100 rounded-2xl p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[9px] font-extrabold text-slate-400 uppercase tracking-wider">${label}</span>
                        <i data-lucide="${icon}" class="w-4 h-4 text-green-600"></i>
                    </div>
                    <p class="mt-2 text-xl font-black text-slate-800">${value}</p>
                </div>
            `).join('');

            document.getElementById('insights-score-value').innerText = insights.score.value;
            document.getElementById('insights-score-category').innerText = insights.score.category;
            document.getElementById('insights-pipeline-progress').innerText = insights.ai.pipeline_progress + '%';
            document.getElementById('insights-engagement-level').innerText = 'Tingkat Engagement: ' + insights.ai.engagement_level;
            document.getElementById('insights-score-bar').style.width = insights.score.value + '%';

            const overviewRows = [
                ['Nama Lead', insights.overview.name],
                ['Nomor WhatsApp', insights.overview.phone_number],
                ['Tanggal Pertama Masuk', insights.overview.first_seen],
                ['Status Saat Ini', insights.overview.current_status],
                ['Aktivitas Terakhir', insights.overview.last_activity],
                ['Penanggung Jawab', insights.overview.assigned_user || 'Belum ditugaskan'],
            ];
            document.getElementById('insights-overview').innerHTML = overviewRows.map(([label, value]) => `
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                    <p class="text-[9px] font-extrabold uppercase tracking-wider text-slate-400">${label}</p>
                    <p class="mt-1 text-xs font-bold text-slate-800 break-words">${escapeHtml(value || '-')}</p>
                </div>
            `).join('');

            const stats = insights.statistics;
            const statRows = [
                ['Total Percakapan', stats.total_chat],
                ['Total Follow Up', stats.total_follow_up],
                ['Total Broadcast', stats.total_broadcast],
                ['Total Perubahan Status', stats.total_status_changes],
                ['Interaksi AI', stats.ai_interactions],
            ];
            document.getElementById('insights-statistics').innerHTML = statRows.map(([label, item]) => `
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-4">
                    <p class="text-2xl font-black text-slate-800">${item.value}</p>
                    <p class="mt-1 text-xs font-extrabold text-slate-700">${label}</p>
                    <p class="mt-2 text-[10px] leading-5 text-slate-500">${item.description}</p>
                </div>
            `).join('');

            document.getElementById('insights-ai-summary').innerText = insights.ai.summary || '-';
            const aiRecommendationHeader = `
                <div class="mb-4 grid gap-3 sm:grid-cols-3">
                    ${insightMiniCard('Status Saat Ini', insights.ai.current_status || '-')}
                    ${insightMiniCard('Status Rekomendasi', insights.ai.recommended_next_status || '-')}
                    ${insightMiniCard('Tingkat Keyakinan', (insights.ai.recommendation_confidence || 0) + '%')}
                </div>
                <div class="mb-4 rounded-xl bg-slate-50 border border-slate-100 p-3">
                    <p class="text-[9px] font-extrabold uppercase tracking-wider text-slate-400">Alasan Rekomendasi</p>
                    <p class="mt-1 text-xs leading-5 text-slate-600">${escapeHtml(insights.ai.recommendation_reason || '-')}</p>
                </div>
            `;
            document.getElementById('insights-ai-recommendations').innerHTML = aiRecommendationHeader + (insights.ai.recommendations || []).map((item) => `
                <div class="flex items-start gap-2 rounded-xl bg-green-50 border border-green-100 p-3">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-green-600 shrink-0 mt-0.5"></i>
                    <span class="text-xs font-semibold text-green-800">${escapeHtml(item)}</span>
                </div>
            `).join('');

            document.getElementById('insights-status-history').innerHTML = (insights.status_history || []).map((item) => `
                <div class="relative pl-6 border-l-2 border-slate-100 pb-4 last:pb-0">
                    <span class="absolute -left-[9px] top-1 w-4 h-4 rounded-full bg-green-600 border-4 border-white shadow"></span>
                    <p class="text-[10px] font-bold text-slate-400">${escapeHtml(item.date)} ${escapeHtml(item.time)}</p>
                    <p class="text-sm font-extrabold text-slate-800">${escapeHtml(item.status)}</p>
                    <p class="mt-1 text-xs text-slate-500">${escapeHtml(item.description || '')}</p>
                </div>
            `).join('');

            const maxStatusCount = Math.max(1, ...(insights.status_analytics || []).map(item => item.count));
            document.getElementById('insights-status-analytics').innerHTML = (insights.status_analytics || []).map((item) => {
                const width = Math.max(6, Math.round((item.count / maxStatusCount) * 100));
                return `
                    <div>
                        <div class="flex items-center justify-between text-xs font-bold text-slate-700">
                            <span>${escapeHtml(item.status)}</span>
                            <span>${item.count}x</span>
                        </div>
                        <div class="mt-2 h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-green-600" style="width:${width}%"></div>
                        </div>
                    </div>
                `;
            }).join('');

            document.getElementById('insights-followup').innerHTML = [
                ['Follow Up Dikirim', insights.follow_up.sent],
                ['Dibalas', insights.follow_up.replied],
                ['Response Rate', insights.follow_up.response_rate + '%'],
                ['Follow Up Terakhir', insights.follow_up.last_follow_up],
                ['Follow Up Berikutnya', insights.follow_up.next_follow_up],
            ].map(([label, value]) => insightMiniCard(label, value)).join('');

            document.getElementById('insights-broadcast').innerHTML = [
                ['Broadcast Dikirim', insights.broadcast.sent],
                ['Broadcast Dibaca', insights.broadcast.read],
                ['Broadcast Dibalas', insights.broadcast.replied],
                ['Engagement Rate', insights.broadcast.engagement_rate + '%'],
            ].map(([label, value]) => insightMiniCard(label, value)).join('');

            document.getElementById('insights-lead-timeline').innerHTML = (insights.timeline || []).map((item) => `
                <div class="relative pl-8 border-l-2 border-slate-100 pb-5 last:pb-0">
                    <span class="absolute -left-[15px] top-0 w-7 h-7 rounded-full bg-white border border-green-100 text-green-600 flex items-center justify-center shadow-sm">
                        <i data-lucide="${item.icon || 'circle'}" class="w-3.5 h-3.5"></i>
                    </span>
                    <p class="text-[10px] font-bold text-slate-400">${escapeHtml(item.time)}</p>
                    <p class="text-xs font-extrabold text-slate-800">${escapeHtml(item.type)}</p>
                    <p class="mt-1 text-xs leading-5 text-slate-500">${escapeHtml(item.description || '')}</p>
                </div>
            `).join('');

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function insightMiniCard(label, value) {
            return `
                <div class="min-w-0 rounded-xl bg-slate-50 border border-slate-100 p-3">
                    <p class="max-w-full break-words text-[9px] font-extrabold uppercase leading-4 tracking-wide text-slate-400">${escapeHtml(label)}</p>
                    <p class="mt-1 max-w-full break-words text-sm font-black leading-5 text-slate-800">${escapeHtml(value || '-')}</p>
                </div>
            `;
        }

        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // Render Reminders List helper
        function populateRemindersList(reminders) {
            const reminderList = document.getElementById('drawer-reminders-list');
            const badgeCount = document.getElementById('reminder-badge-count');
            reminderList.innerHTML = '';

            const activeCount = reminders.filter(r => !r.is_notified).length;
            badgeCount.innerText = activeCount + ' Aktif';

            if (reminders.length === 0) {
                reminderList.innerHTML = `<div class="py-2 text-center text-slate-400 text-[10px] font-semibold">Tidak ada pengingat.</div>`;
            } else {
                reminders.forEach(r => {
                    const item = document.createElement('div');
                    item.className = `p-3 rounded-xl border flex items-start justify-between gap-2 transition ${r.is_notified ? 'bg-slate-50 border-slate-100 opacity-60' : (r.is_overdue ? 'bg-red-50 border-red-100' : 'bg-white border-slate-100')}`;

                    const noteText = r.note ? `<p class="text-[10px] text-slate-600 mt-1 font-medium">${r.note}</p>` : '';
                    const notifiedLabel = r.is_notified
                        ? '<span class="px-1.5 py-0.5 bg-slate-200 text-slate-600 rounded text-[8px] font-extrabold">Notifikasi Terkirim</span>'
                        : (r.is_overdue ? '<span class="px-1.5 py-0.5 bg-red-100 text-red-800 rounded text-[8px] font-extrabold">Overdue / Belum Selesai</span>' : '<span class="px-1.5 py-0.5 bg-amber-100 text-amber-800 rounded text-[8px] font-extrabold">Aktif</span>');

                    item.innerHTML = `
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-xs font-bold text-slate-800">${r.reminder_at}</span>
                                ${notifiedLabel}
                            </div>
                            ${noteText}
                        </div>
                        <button onclick="deleteLeadReminder(${r.id})" class="p-1 text-red-500 hover:bg-red-50 rounded-lg transition shrink-0 mt-0.5" title="Hapus">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    `;
                    reminderList.appendChild(item);
                });
            }
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        // Load activities for activity timeline tab
        function loadLeadActivities() {
            if (!activeLeadData) return;
            const contactId = activeLeadData.contact.id;
            const timeline = document.getElementById('drawer-activities-timeline');
            timeline.innerHTML = `<div class="py-6 text-center text-slate-400 text-[10px] font-semibold">Memuat aktivitas...</div>`;

            fetch(`/dashboard/leads/${contactId}/activities`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        timeline.innerHTML = '';
                        if (data.activities.length === 0) {
                            timeline.innerHTML = `
                                <div class="py-12 text-center text-slate-400">
                                    <p class="text-xs font-bold">Belum ada aktivitas tercatat</p>
                                </div>
                            `;
                        } else {                             data.activities.forEach(a => {
                                const node = document.createElement('div');
                                node.className = "relative pl-8 border-l-2 border-slate-200 pb-6 last:pb-0";
                                node.innerHTML = `
                                    <span class="absolute -left-[14px] top-0.5 w-6 h-6 rounded-full border flex items-center justify-center shadow-3xs ${a.color_classes}">
                                        <i data-lucide="${a.icon}" class="w-3 h-3"></i>
                                    </span>
                                    <div>
                                        <p class="text-xs font-semibold text-slate-700">${a.description}</p>
                                        <span class="text-[9px] text-slate-400 font-bold block mt-0.5">${a.created_at} (${a.created_at_human})</span>
                                    </div>
                                `;
                                timeline.appendChild(node);
                            });;
                            if (typeof lucide !== 'undefined') {
                                lucide.createIcons();
                            }
                        }
                    }
                })
                .catch(err => console.error("Error loading activities:", err));
        }

        // AJAX field updates
        function updateLeadField(field, value) {
            if (!activeLeadData) return;
            const contactId = activeLeadData.contact.id;

            const body = {};
            body[field] = value;

            fetch(`/dashboard/leads/${contactId}/update-field`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify(body)
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        if (field === 'lead_status' || field === 'lead_status_id') {
                            window.location.reload();
                        } else {
                            if (field === 'name') {
                                document.getElementById('drawer-title-name').innerText = value;
                                const cardTitle = document.querySelector(`#lead-${contactId} h4`);
                                if (cardTitle) cardTitle.innerText = value;
                            }
                        }
                    }
                })
                .catch(err => console.error("Error updating lead field:", err));
        }

        // AJAX: Update Lead Value
        function updateLeadValue(val) {
            if (!activeLeadData) return;
            const contactId = activeLeadData.contact.id;

            fetch(`/dashboard/leads/${contactId}/update-value`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({ lead_value: val })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const cardValue = document.querySelector(`#lead-${contactId} span.text-emerald-600`);
                        if (cardValue) {
                            cardValue.innerText = val > 0 ? 'Rp' + parseInt(val).toLocaleString('id-ID') : '';
                        }
                        // We reload to update the total potential sales summary
                        setTimeout(() => window.location.reload(), 300);
                    }
                })
                .catch(err => console.error("Error updating lead value:", err));
        }

        // AJAX: Add Note
        function submitLeadNote() {
            if (!activeLeadData) return;
            const contactId = activeLeadData.contact.id;
            const content = document.getElementById('drawer-new-note').value.trim();
            const noteType = document.getElementById('drawer-note-type').value;

            if (!content) return;

            fetch(`/dashboard/leads/${contactId}/notes`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({ content: content, note_type: noteType })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('drawer-new-note').value = '';
                        openLeadDrawer(contactId);
                    }
                })
                .catch(err => console.error("Error saving note:", err));
        }

        // AJAX: Add Tag
        function addLeadTag(tagId) {
            if (!activeLeadData || !tagId) return;
            const contactId = activeLeadData.contact.id;

            fetch(`/dashboard/leads/${contactId}/tags`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({ tag_id: tagId })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        openLeadDrawer(contactId);
                        setTimeout(() => window.location.reload(), 100);
                    }
                })
                .catch(err => console.error("Error adding tag:", err));
        }

        // AJAX: Remove Tag
        function removeLeadTag(tagId) {
            if (!activeLeadData || !tagId) return;
            const contactId = activeLeadData.contact.id;

            fetch(`/dashboard/leads/${contactId}/tags`, {
                method: "DELETE",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({ tag_id: tagId })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        openLeadDrawer(contactId);
                        setTimeout(() => window.location.reload(), 100);
                    }
                })
                .catch(err => console.error("Error removing tag:", err));
        }

        // AJAX: Add Reminder
        function submitLeadReminder() {
            if (!activeLeadData) return;
            const contactId = activeLeadData.contact.id;
            const timeVal = document.getElementById('drawer-reminder-time').value;
            const noteVal = document.getElementById('drawer-reminder-note').value.trim();

            if (!timeVal) {
                alert("Harap pilih tanggal & jam reminder!");
                return;
            }

            fetch(`/dashboard/leads/${contactId}/reminders`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({ reminder_at: timeVal, note: noteVal })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('drawer-reminder-time').value = '';
                        document.getElementById('drawer-reminder-note').value = '';

                        // Reload lead details/reminders list
                        openLeadDrawer(contactId);
                    } else {
                        alert("Gagal membuat reminder: " + data.message);
                    }
                })
                .catch(err => {
                    console.error("Error creating reminder:", err);
                    alert("Harap masukkan waktu yang valid di masa depan!");
                });
        }

        // AJAX: Delete Reminder
        function deleteLeadReminder(reminderId) {
            if (!confirm("Hapus pengingat ini?")) return;
            if (!activeLeadData) return;
            const contactId = activeLeadData.contact.id;

            fetch(`/dashboard/leads/reminders/${reminderId}`, {
                method: "DELETE",
                headers: {
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                }
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        openLeadDrawer(contactId);
                    }
                })
                .catch(err => console.error("Error deleting reminder:", err));
        }

        // AJAX: Approve AI Recommendation
        function approveRecommendation(contactId) {
            if (!confirm("Setujui perubahan status yang direkomendasikan AI?")) return;
            fetch(`/dashboard/leads/${contactId}/ai-recommendation/approve`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(err => console.error("Error approving recommendation:", err));
        }

        // AJAX: Dismiss AI Recommendation
        function dismissRecommendation(contactId) {
            fetch(`/dashboard/leads/${contactId}/ai-recommendation/dismiss`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(err => console.error("Error dismissing recommendation:", err));
        }

        // Auto-poll for lead updates (WhatsApp replies, status changes, etc.)
        const leadsPollParams = new URLSearchParams();
        const pollData = {
            search: @json($search),
            tag: @json($tagId),
            status: @json($statusFilter),
            device_id: @json($deviceId),
        };
        for (const [key, value] of Object.entries(pollData)) {
            if (value !== null && value !== undefined && value !== '') {
                leadsPollParams.append(key, value);
            }
        }

        @php
            $initialLeadsState = $allLeads->map(function ($lead) {
                return [
                    'id' => $lead->id,
                    'last_interaction' => $lead->last_interaction?->toIso8601String(),
                    'total_messages' => $lead->total_messages,
                    'lead_status_id' => $lead->lead_status_id,
                ];
            });
        @endphp

        const initialLeadsState = @json($initialLeadsState);

        function checkForLeadUpdates() {
            fetch(`/dashboard/leads/poll?${leadsPollParams.toString()}`)
                .then(res => res.json())
                .then(data => {
                    const currentTotalLeads = data.total_leads;
                    const currentTotalPipelineValue = data.total_pipeline_value;
                    const currentLeads = data.leads;

                    const prevTotalLeads = @json($totalLeads);
                    const prevTotalPipelineValue = @json($totalPipelineValue);

                    if (currentTotalLeads !== prevTotalLeads || currentTotalPipelineValue !== prevTotalPipelineValue) {
                        window.location.reload();
                        return;
                    }

                    const initialMap = new Map(initialLeadsState.map(l => [l.id, l]));
                    const currentMap = new Map(currentLeads.map(l => [l.id, l]));

                    if (initialMap.size !== currentMap.size) {
                        window.location.reload();
                        return;
                    }

                    for (const [id, current] of currentMap) {
                        const initial = initialMap.get(id);
                        if (!initial) {
                            window.location.reload();
                            return;
                        }
                        if (current.last_interaction !== initial.last_interaction ||
                            current.total_messages !== initial.total_messages ||
                            current.lead_status_id !== initial.lead_status_id) {
                            window.location.reload();
                            return;
                        }
                    }
                })
                .catch(err => console.error("Error polling leads:", err));
        }

        setInterval(checkForLeadUpdates, 3000);
    </script>
@endsection
