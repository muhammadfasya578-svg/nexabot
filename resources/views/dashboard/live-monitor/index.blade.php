@extends('dashboard.layout')

@section('title', 'Live Conversation Monitor')
@section('page_title', 'Live Conversation Monitor')

@section('content')
<div class="space-y-6 animate-fadeIn">
    {{-- Header Card --}}
    <div class="flex flex-col md:flex-row items-center justify-between gap-4 p-6 bg-white border border-slate-100 rounded-3xl shadow-sm">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl relative">
                <i data-lucide="activity" class="w-6 h-6"></i>
                <span class="absolute top-1 right-1 flex h-3.5 w-3.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-emerald-500"></span>
                </span>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Live Conversation Monitor</span>
                    <span id="header-total-badge" class="px-2 py-0.5 text-xs font-bold bg-emerald-50 text-emerald-600 rounded-full border border-emerald-100">0</span>
                </h1>
                <p class="text-xs text-slate-550 font-medium mt-1 flex items-center gap-2">
                    <span class="flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="font-bold text-emerald-600" id="live-indicator-text">Live: Auto-refreshing in 5s</span>
                    </span>
                    • Pantau percakapan WhatsApp masuk dan keluar secara langsung.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button id="btn-manual-refresh" class="px-4 py-2.5 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl transition duration-200 flex items-center gap-2 font-bold text-xs" title="Refresh Sekarang">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5 transition" id="refresh-icon"></i>
                <span>Refresh</span>
            </button>
            @if($useDemoData)
                <a href="{{ request()->fullUrlWithQuery(['demo' => '0']) }}" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl font-bold text-xs transition duration-200 flex items-center gap-2">
                    <i data-lucide="radio" class="w-3.5 h-3.5"></i>
                    Lihat Data Asli
                </a>
            @else
                <a href="{{ request()->fullUrlWithQuery(['demo' => '1']) }}" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 flex items-center gap-2">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                    Simulasi Demo
                </a>
            @endif
        </div>
    </div>    {{-- Filter Panel --}}
    <div class="p-5 bg-white border border-slate-100 rounded-3xl shadow-sm">
        <form id="filter-form" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            {{-- Search Input --}}
            <div class="space-y-1.5">
                <label for="search" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Cari Customer</label>
                <div class="relative">
                    <input type="text" id="search" name="search" placeholder="Nama atau nomor WhatsApp..." 
                           class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    <div class="absolute left-3.5 top-3.5 text-slate-400">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                </div>
            </div>
 
            {{-- Status Filter --}}
            <div class="space-y-1.5">
                <label for="status" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Filter Status</label>
                <select id="status" name="status" 
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    <option value="">Semua Status</option>
                    <option value="Sedang Chat">Sedang Chat</option>
                    <option value="Menunggu Balasan">Menunggu Balasan</option>
                    <option value="AI Menangani">AI Menangani</option>
                    <option value="Follow Up Aktif">Follow Up Aktif</option>
                    <option value="Selesai">Selesai</option>
                </select>
            </div>

            {{-- Pipeline Filter --}}
            <div class="space-y-1.5">
                <label for="lead_status_id" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Filter Pipeline</label>
                <select id="lead_status_id" 
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    <option value="">Semua Pipeline</option>
                    @foreach($pipelines as $pipeline)
                        <option value="{{ $pipeline->id }}">{{ $pipeline->name }}</option>
                    @endforeach
                </select>
            </div>
 
            {{-- WhatsApp Device Filter --}}
            <div class="space-y-1.5">
                <label for="device_id" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Filter Nomor WA</label>
                <select id="device_id" name="device_id" 
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    <option value="">Semua Nomor</option>
                    @foreach($devices as $device)
                        <option value="{{ $device->id }}">{{ $device->phone_number ?? $device->session_name }}</option>
                    @endforeach
                </select>
            </div>
 
            {{-- Date Filter --}}
            <div class="space-y-1.5">
                <label for="date" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Tanggal Aktivitas</label>
                <input type="date" id="date" name="date" 
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
            </div>
        </form>
    </div>

    {{-- Pipeline Summary Bar (updated dynamically by JS) --}}
    <div id="pipeline-summary" class="hidden">
        <div class="px-1 flex flex-wrap items-center gap-3">
            {{-- Total chip --}}
            <div class="flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-100 rounded-2xl shadow-sm">
                <div class="w-7 h-7 rounded-xl bg-slate-100 flex items-center justify-center">
                    <i data-lucide="bar-chart-2" class="w-3.5 h-3.5 text-slate-600"></i>
                </div>
                <div class="flex flex-col leading-tight">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Chat</span>
                    <span id="summary-total" class="text-base font-extrabold text-slate-900 leading-tight">0</span>
                </div>
            </div>

            <div class="h-8 w-px bg-slate-100"></div>

            {{-- Pipeline chips container --}}
            <div id="pipeline-chips" class="flex flex-wrap gap-2"></div>
        </div>
    </div>

    {{-- Conversations List Container --}}
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 border-b border-slate-100">
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider">Nomor WhatsApp</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider">Terakhir Aktif</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider">Agent</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider">WhatsApp Device</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="conversations-table-body" class="divide-y divide-slate-50 font-medium text-xs text-slate-700">
                    {{-- Row elements loaded via AJAX --}}
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-slate-400 font-bold">
                            <div class="flex flex-col items-center justify-center gap-3">
                                <div class="w-8 h-8 border-4 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
                                <span>Menghubungkan monitor...</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Empty State (Hidden by default) --}}
        <div id="empty-state" class="hidden p-16 text-center space-y-4">
            <div class="w-16 h-16 bg-slate-50 text-slate-400 rounded-2xl flex items-center justify-center mx-auto">
                <i data-lucide="message-square-off" class="w-8 h-8"></i>
            </div>
            <div class="max-w-xs mx-auto">
                <h3 class="text-sm font-extrabold text-slate-800">Tidak ada percakapan aktif</h3>
                <p class="text-xs text-slate-400 mt-1 font-semibold leading-relaxed">Coba ubah kriteria pencarian atau filter status untuk memuat log percakapan.</p>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tableBody = document.getElementById('conversations-table-body');
        const emptyState = document.getElementById('empty-state');
        const filterForm = document.getElementById('filter-form');
        const liveIndicatorText = document.getElementById('live-indicator-text');
        const btnManualRefresh = document.getElementById('btn-manual-refresh');
        const refreshIcon = document.getElementById('refresh-icon');

        let refreshCountdown = 5;
        let countdownInterval = null;
        let isFetching = false;

        // Status styling map
        const statusConfig = {
            'Sedang Chat': {
                bg: 'bg-emerald-50 border-emerald-100 text-emerald-700',
                dot: 'bg-emerald-500 animate-pulse'
            },
            'Menunggu Balasan': {
                bg: 'bg-amber-50 border-amber-100 text-amber-700',
                dot: 'bg-amber-500'
            },
            'AI Menangani': {
                bg: 'bg-indigo-50 border-indigo-100 text-indigo-700',
                dot: 'bg-indigo-500'
            },
            'Follow Up Aktif': {
                bg: 'bg-blue-50 border-blue-100 text-blue-700',
                dot: 'bg-blue-500 animate-ping'
            },
            'Selesai': {
                bg: 'bg-slate-50 border-slate-100 text-slate-650',
                dot: 'bg-slate-400'
            }
        };

        // Fetch Data Function
        function fetchConversations() {
            if (isFetching) return;
            isFetching = true;
            
            // Spin refresh button
            refreshIcon.classList.add('animate-spin');

            const queryParams = new URLSearchParams(new FormData(filterForm)).toString();
            // Preserve demo param if present in URL
            const urlParams = new URLSearchParams(window.location.search);
            const demo = urlParams.get('demo');
            
            let fetchUrl = "{{ route('dashboard.live-monitor') }}";
            if (queryParams || demo !== null) {
                const params = new URLSearchParams(queryParams);
                if (demo !== null) params.append('demo', demo);
                fetchUrl += '?' + params.toString();
            }

            fetch(fetchUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                renderTable(data);
                resetCountdown();
            })
            .catch(err => {
                console.error('Error fetching live conversations:', err);
            })
            .finally(() => {
                isFetching = false;
                refreshIcon.classList.remove('animate-spin');
            });
        }

        // Render Table Rows
        function renderSummary(conversations) {
            const summaryEl = document.getElementById('pipeline-summary');
            const totalEl   = document.getElementById('summary-total');
            const chipsEl   = document.getElementById('pipeline-chips');

            if (!summaryEl || !totalEl || !chipsEl) return;

            // Get selected pipeline ID
            const selectEl = document.getElementById('lead_status_id');
            const selectedPipelineId = selectEl ? selectEl.value : '';

            totalEl.textContent = conversations.length;

            // Group by pipeline
            const groups = {};
            conversations.forEach(c => {
                const id = c.lead_status_id || 'unassigned';
                const name  = c.pipeline_name  || 'Tanpa Pipeline';
                const color = c.pipeline_color || '#94a3b8';
                if (!groups[id]) groups[id] = { name, count: 0, color };
                groups[id].count++;
            });

            // Build chips
            chipsEl.innerHTML = Object.entries(groups)
                .sort((a, b) => b[1].count - a[1].count)
                .map(([id, g]) => {
                    const isActive = selectedPipelineId && String(selectedPipelineId) === String(id);
                    const opacityStyle = selectedPipelineId ? (isActive ? 'opacity: 1; transform: scale(1);' : 'opacity: 0.45; transform: scale(0.97);') : '';
                    const shadowStyle = isActive ? `box-shadow: 0 0 0 2px ${g.color}50; border-color: ${g.color};` : '';
                    return `
                    <button type="button"
                        onclick="filterByPipeline(this, '${id}')"
                        class="pipeline-chip inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-[11px] font-bold transition duration-150 hover:shadow-sm"
                        style="${opacityStyle} ${shadowStyle} background-color: ${g.color}15; border-color: ${isActive ? g.color : g.color + '40'}; color: ${g.color}">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: ${g.color}"></span>
                        ${g.name}
                        <span class="ml-0.5 px-1.5 py-0.5 rounded-full font-extrabold text-[10px]"
                              style="background-color: ${g.color}25; color: ${g.color}">${g.count}</span>
                    </button>`;
                }).join('');

            summaryEl.classList.remove('hidden');
        }

        window.filterByPipeline = function(btn, pipelineId) {
            const selectEl = document.getElementById('lead_status_id');
            if (selectEl) {
                if (selectEl.value === String(pipelineId)) {
                    // Click active chip again to deselect
                    selectEl.value = '';
                } else {
                    selectEl.value = pipelineId;
                }
                // Trigger client-side re-render
                fetchConversations();
            }
        };

        function renderTable(conversations) {
            tableBody.innerHTML = '';
            renderSummary(conversations);

            // Filter conversations based on selected pipeline in JS
            const selectEl = document.getElementById('lead_status_id');
            const selectedPipelineId = selectEl ? selectEl.value : '';

            let filteredConversations = conversations;
            if (selectedPipelineId) {
                filteredConversations = conversations.filter(c => {
                    if (selectedPipelineId === 'unassigned') {
                        return !c.lead_status_id;
                    }
                    return String(c.lead_status_id) === String(selectedPipelineId);
                });
            }

            // Update displayed counts
            const summaryTotal = document.getElementById('summary-total');
            if (summaryTotal) {
                summaryTotal.textContent = filteredConversations.length;
            }

            const headerTotalBadge = document.getElementById('header-total-badge');
            if (headerTotalBadge) {
                headerTotalBadge.textContent = filteredConversations.length;
            }

            if (filteredConversations.length === 0) {
                emptyState.classList.remove('hidden');
                tableBody.parentElement.classList.add('hidden');
                return;
            }

            emptyState.classList.add('hidden');
            tableBody.parentElement.classList.remove('hidden');

            filteredConversations.forEach(c => {
                // Get style config based on status
                const cfg = statusConfig[c.status] || statusConfig['Selesai'];

                // Build Initials for avatar
                const initials = c.customer_name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();

                // Format Agent icon/badge
                let agentBadge = '';
                if (c.agent === 'AI Assistant') {
                    agentBadge = `<span class="inline-flex items-center gap-1 px-2 py-1 bg-purple-50 text-purple-750 font-bold border border-purple-100 rounded-lg text-[10px]">
                                    <i data-lucide="cpu" class="w-3 h-3"></i> AI Assistant
                                  </span>`;
                } else if (c.agent === 'Human Agent') {
                    agentBadge = `<span class="inline-flex items-center gap-1 px-2 py-1 bg-slate-100 text-slate-700 font-bold border border-slate-200 rounded-lg text-[10px]">
                                    <i data-lucide="user" class="w-3 h-3"></i> Human Agent
                                  </span>`;
                } else {
                    agentBadge = `<span class="text-slate-400">-</span>`;
                }

                const chatUrl = (c.id >= 101 && c.id <= 105) ? '/dashboard/inbox' : `/dashboard/inbox/${c.id}`;

                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-50/50 transition duration-150';
                tr.innerHTML = `
                    <td class="px-6 py-4.5">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-emerald-400 to-emerald-500 text-white font-bold flex items-center justify-center tracking-tight shadow-sm shrink-0">
                                ${initials}
                            </div>
                            <div class="flex flex-col">
                                <span class="font-extrabold text-slate-800">${c.customer_name}</span>
                                ${c.pipeline_name ? `
                                    <span class="inline-flex items-center gap-1 mt-0.5 text-[9px] font-bold text-slate-500">
                                        <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: ${c.pipeline_color}"></span>
                                        ${c.pipeline_name}
                                    </span>
                                ` : ''}
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4.5 text-slate-500 font-bold">${c.phone_number}</td>
                    <td class="px-6 py-4.5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 border rounded-full text-[10px] font-black uppercase tracking-wider ${cfg.bg}">
                            <span class="w-1.5 h-1.5 rounded-full ${cfg.dot}"></span>
                            ${c.status}
                        </span>
                    </td>
                    <td class="px-6 py-4.5 text-slate-500 font-bold">${c.last_active_human}</td>
                    <td class="px-6 py-4.5">${agentBadge}</td>
                    <td class="px-6 py-4.5">
                        <div class="flex items-center gap-1.5 text-slate-600 font-bold">
                            <i data-lucide="server" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                            <span>${c.device_name}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4.5 text-right">
                        <a href="${chatUrl}" class="px-3 py-2 bg-emerald-50 hover:bg-emerald-100 border border-emerald-100 text-emerald-700 rounded-lg text-[10px] font-extrabold transition duration-150">
                            Buka Chat
                        </a>
                    </td>
                `;
                tableBody.appendChild(tr);
            });

            // Re-create icons via Lucide
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        // Live Polling Countdown Timer
        function startCountdown() {
            clearInterval(countdownInterval);
            countdownInterval = setInterval(() => {
                refreshCountdown--;
                if (refreshCountdown <= 0) {
                    liveIndicatorText.innerText = `Live: Syncing...`;
                    fetchConversations();
                } else {
                    liveIndicatorText.innerText = `Live: Auto-refreshing in ${refreshCountdown}s`;
                }
            }, 1000);
        }

        function resetCountdown() {
            refreshCountdown = 5;
            liveIndicatorText.innerText = `Live: Auto-refreshing in ${refreshCountdown}s`;
            startCountdown();
        }

        // Event Listeners
        filterForm.addEventListener('change', fetchConversations);
        filterForm.addEventListener('input', function(e) {
            // Debounce text search
            if (e.target.id === 'search') {
                clearTimeout(this.searchTimeout);
                this.searchTimeout = setTimeout(fetchConversations, 300);
            }
        });

        btnManualRefresh.addEventListener('click', fetchConversations);

        // Initial Run
        fetchConversations();
    });
</script>
@endsection
