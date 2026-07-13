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
            <a href="{{ route('dashboard.live-monitor.export', ['format' => 'csv']) }}" id="btn-export-csv" class="px-4 py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 rounded-xl transition duration-200 flex items-center gap-2 font-bold text-xs" title="Export CSV">
                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                <span>Export CSV</span>
            </a>
            <a href="{{ route('dashboard.live-monitor.export', ['format' => 'xlsx']) }}" id="btn-export-xlsx" class="px-4 py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 rounded-xl transition duration-200 flex items-center gap-2 font-bold text-xs" title="Export Excel">
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                <span>Export Excel</span>
            </a>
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
    </div>    {{-- Summary Dashboard Cards --}}
    <div id="dashboard-kpis" class="grid grid-cols-2 xl:grid-cols-7 gap-3">
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/80 p-4">
            <div class="text-[10px] font-black uppercase tracking-wider text-emerald-700">Lead Masuk</div>
            <div id="kpi-new" class="mt-2 text-2xl font-black text-slate-900">0</div>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm">
            <div class="text-[10px] font-black uppercase tracking-wider text-slate-500">Ditangani</div>
            <div id="kpi-handled" class="mt-2 text-2xl font-black text-slate-900">0</div>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm">
            <div class="text-[10px] font-black uppercase tracking-wider text-slate-500">Belum Ditangani</div>
            <div id="kpi-pending" class="mt-2 text-2xl font-black text-slate-900">0</div>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm">
            <div class="text-[10px] font-black uppercase tracking-wider text-slate-500">Closing</div>
            <div id="kpi-closing" class="mt-2 text-2xl font-black text-slate-900">0</div>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm">
            <div class="text-[10px] font-black uppercase tracking-wider text-slate-500">Pending</div>
            <div id="kpi-pending-status" class="mt-2 text-2xl font-black text-slate-900">0</div>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm">
            <div class="text-[10px] font-black uppercase tracking-wider text-slate-500">Spam</div>
            <div id="kpi-spam" class="mt-2 text-2xl font-black text-slate-900">0</div>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm">
            <div class="text-[10px] font-black uppercase tracking-wider text-slate-500">Agent Online</div>
            <div id="kpi-agents" class="mt-2 text-2xl font-black text-slate-900">0</div>
        </div>
    </div>

    {{-- Filter Panel --}}
    <div class="p-5 bg-white border border-slate-100 rounded-3xl shadow-sm">
        <form id="filter-form" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-8 gap-4">
            <div class="space-y-1.5">
                <label for="search" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Cari Customer</label>
                <div class="relative">
                    <input type="text" id="search" name="search" placeholder="Nama, nomor, agent..." 
                           class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    <div class="absolute left-3.5 top-3.5 text-slate-400">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="device_id" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">WhatsApp Device</label>
                <select id="device_id" name="device_id" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    <option value="">Semua Device</option>
                    @foreach($devices as $dev)
                        <option value="{{ $dev->id }}">{{ $dev->profile_name ?: $dev->session_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="status" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Status Percakapan</label>
                <select id="status" name="status" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    <option value="">Semua Status</option>
                    <option value="Sedang Chat">Sedang Chat</option>
                    <option value="Menunggu Balasan">Menunggu Balasan</option>
                    <option value="AI Menangani">AI Menangani</option>
                    <option value="Follow Up Aktif">Follow Up Aktif</option>
                    <option value="Selesai">Selesai</option>
                </select>
            </div>

            <input type="hidden" id="lead_status_id" name="lead_status_id" value="">
            <div class="space-y-1.5">
                <label for="lead_status" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Status Lead</label>
                <select id="lead_status" name="lead_status" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    <option value="">Semua Status Lead</option>
                    <option value="Belum Ditangani">Belum Ditangani</option>
                    <option value="Sedang Ditangani">Sedang Ditangani</option>
                    <option value="Follow Up">Follow Up</option>
                    <option value="Closing">Closing</option>
                    <option value="Pending">Pending</option>
                    <option value="Spam">Spam</option>
                    <option value="Batal">Batal</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="label" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Label</label>
                <select id="label" name="label" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    <option value="">Semua Label</option>
                    <option value="Hot Lead">Hot Lead</option>
                    <option value="Cold Lead">Cold Lead</option>
                    <option value="VIP">VIP</option>
                    <option value="Repeat">Repeat</option>
                    <option value="Prospek">Prospek</option>
                    <option value="Closing">Closing</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="agent" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Agent</label>
                <input type="text" id="agent" name="agent" placeholder="Nama agent..." class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
            </div>

            <div class="space-y-1.5">
                <label for="handled" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Status Penanganan</label>
                <select id="handled" name="handled" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
                    <option value="">Semua</option>
                    <option value="unhandled">Belum Ditangani</option>
                    <option value="handled">Sudah Ditangani</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="date" class="text-[10px] font-extrabold text-slate-450 uppercase tracking-wider">Tanggal Aktivitas</label>
                <input type="date" id="date" name="date" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition">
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
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider">Lead Status</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider">Label</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider">Terakhir Aktif</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider">Agent</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider">WhatsApp Device</th>
                        <th class="px-6 py-4 text-[10px] font-black text-slate-450 uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="conversations-table-body" class="divide-y divide-slate-50 font-medium text-xs text-slate-700">
                    {{-- Row elements loaded via AJAX --}}
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center text-slate-400 font-bold">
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

<div id="transfer-modal" onclick="if (event.target === this) closeTransferModal()" class="fixed inset-0 z-[999] hidden items-center justify-center bg-slate-950/50 px-4 py-8">
    <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl border border-slate-100">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-lg font-extrabold text-slate-900">Transfer Lead</h3>
                <p class="text-sm text-slate-500 mt-1">Pilih agent yang akan menerima lead ini.</p>
            </div>
            <button type="button" onclick="closeTransferModal()" class="text-slate-400 hover:text-slate-700">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="mt-6 space-y-4">
            <div class="space-y-1">
                <label for="transfer-agent" class="text-[11px] uppercase tracking-[.25em] text-slate-400 font-black">Pilih Agent</label>
                <select id="transfer-agent" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-bold text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                    <option value="">Pilih Agent tujuan</option>
                    @foreach($agents as $agent)
                        <option value="{{ $agent->id }}">{{ $agent->name }} @if($agent->email) ({{ $agent->email }}) @endif</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1">
                <label class="text-[11px] uppercase tracking-[.25em] text-slate-400 font-black">Lead</label>
                <div id="transfer-contact-name" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-extrabold text-slate-900"></div>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3">
            <button type="button" onclick="closeTransferModal()" class="rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-black text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="button" id="transfer-confirm-button" onclick="submitTransfer()" class="rounded-2xl bg-emerald-600 px-4 py-2 text-sm font-black text-white hover:bg-emerald-700">Transfer</button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tableBody = document.getElementById('conversations-table-body');
        const currentUserId = Number({{ session('original_user_id') ?? Auth::id() }});
        const emptyState = document.getElementById('empty-state');
        const filterForm = document.getElementById('filter-form');
        const liveIndicatorText = document.getElementById('live-indicator-text');
        const btnManualRefresh = document.getElementById('btn-manual-refresh');
        const refreshIcon = document.getElementById('refresh-icon');
        
        // Cache KPI elements for faster updates
        const kpiElements = {
            new: document.getElementById('kpi-new'),
            handled: document.getElementById('kpi-handled'),
            pending: document.getElementById('kpi-pending'),
            closing: document.getElementById('kpi-closing'),
            pendingStatus: document.getElementById('kpi-pending-status'),
            spam: document.getElementById('kpi-spam'),
            agents: document.getElementById('kpi-agents')
        };
        
        const toastStack = document.createElement('div');
        toastStack.className = 'fixed top-4 right-4 z-[9999] space-y-2';
        document.body.appendChild(toastStack);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        let refreshCountdown = 3;
        let countdownInterval = null;
        let isFetching = false;

        function showToast(message, type = 'success') {
            const item = document.createElement('div');
            const tone = type === 'error' ? 'bg-rose-500' : 'bg-emerald-600';
            item.className = `${tone} text-white px-4 py-3 rounded-2xl shadow-lg text-xs font-bold min-w-[220px]`;
            item.innerText = message;
            toastStack.appendChild(item);
            setTimeout(() => item.remove(), 2400);
        }

        function updateKpis(conversations) {
            const counts = conversations.reduce((acc, c) => {
                acc.total += 1;
                const isPendingTransfer = c.transfer_status === 'pending';
                if (!isPendingTransfer && (c.agent_id || c.agent_name)) acc.handled += 1;
                if (!isPendingTransfer && !c.agent_id && !c.agent_name) acc.unhandled += 1;
                if (c.lead_status === 'Closing') acc.closing += 1;
                if (c.lead_status === 'Pending' || isPendingTransfer) acc.pending += 1;
                if (c.lead_status === 'Spam') acc.spam += 1;
                return acc;
            }, { total: 0, handled: 0, unhandled: 0, closing: 0, pending: 0, spam: 0 });

            // Use cached elements for faster updates
            kpiElements.new.textContent = counts.total;
            kpiElements.handled.textContent = counts.handled;
            kpiElements.pending.textContent = counts.unhandled;
            kpiElements.closing.textContent = counts.closing;
            kpiElements.pendingStatus.textContent = counts.pending;
            kpiElements.spam.textContent = counts.spam;
            kpiElements.agents.textContent = Math.max(1, counts.handled > 0 ? 1 : 0);
        }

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
            'Menunggu Validasi': {
                bg: 'bg-amber-50 border-amber-100 text-amber-700',
                dot: 'bg-amber-500'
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

            // Abort after 15 s so the loader never stays stuck forever
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 15000);

            fetch(fetchUrl, {
                signal: controller.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                if (!Array.isArray(data)) throw new Error('Invalid response format');
                renderTable(data);
                resetCountdown();
            })
            .catch(err => {
                console.error('Error fetching live conversations:', err);
                // Always clear the initial loader so user is never stuck
                tableBody.innerHTML = '';
                emptyState.classList.remove('hidden');
                tableBody.parentElement.classList.add('hidden');
                if (liveIndicatorText) liveIndicatorText.innerText = 'Gagal memuat data';
            })
            .finally(() => {
                clearTimeout(timeoutId);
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
            renderSummary(conversations);
            updateKpis(conversations);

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

            // Use DocumentFragment for batch DOM insertion
            const fragment = document.createDocumentFragment();
            
            filteredConversations.forEach(c => {
                // Get style config based on status
                const isPendingTransfer = c.transfer_status === 'pending';
                const isPendingTransferToMe = isPendingTransfer && Number(c.transfer_requested_to) === currentUserId;
                const displayStatus = isPendingTransfer ? 'Menunggu Validasi' : c.status;
                const cfg = statusConfig[displayStatus] || statusConfig['Selesai'];

                // Build Initials for avatar
                const initials = c.customer_name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();

                const assignedAgentName = c.agent_name || (c.agent_id ? `Agent #${c.agent_id}` : null);
                let agentBadge = '';
                if (assignedAgentName) {
                    agentBadge = `<span class="inline-flex items-center gap-1 px-2 py-1 bg-emerald-50 text-emerald-700 font-bold border border-emerald-100 rounded-lg text-[10px]">
                                    <i data-lucide="user-check" class="w-3 h-3"></i> ${assignedAgentName}
                                  </span>`;
                } else {
                    agentBadge = `<span class="inline-flex items-center gap-1 px-2 py-1 bg-amber-50 text-amber-700 font-bold border border-amber-100 rounded-lg text-[10px]">
                                    <i data-lucide="clock" class="w-3 h-3"></i> Belum Ditangani
                                  </span>`;
                }

                const assignmentBadge = assignedAgentName
                    ? `<span class="inline-flex items-center gap-1 mt-1 px-2 py-1 bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-lg text-[10px] font-bold">
                            <i data-lucide="user-check" class="w-3 h-3"></i>
                            Ditangani oleh ${assignedAgentName}
                       </span>`
                    : `<span class="inline-flex items-center gap-1 mt-1 px-2 py-1 bg-amber-50 text-amber-700 border border-amber-100 rounded-lg text-[10px] font-bold">
                            <i data-lucide="clock" class="w-3 h-3"></i>
                            Belum ditangani
                       </span>`;

                const chatUrl = (c.id >= 101 && c.id <= 105) ? '/dashboard/inbox' : `/dashboard/inbox/${c.id}`;
                const leadLabelBadge = c.lead_label ? `<span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-700">${c.lead_label}</span>` : '<span class="text-slate-400">-</span>';
                const leadStatusBadge = c.lead_status ? `<span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-700">${c.lead_status}</span>` : '<span class="text-slate-400">-</span>';

                const hasAgent = Boolean(c.agent_id || c.agent_name);
                const isOwnedByCurrentUser = hasAgent && Number(c.agent_id) === currentUserId;
                const showApproveReject = isPendingTransferToMe;
                const showClaimRelease = !isPendingTransferToMe;
                const claimBtnClass = hasAgent
                    ? (isOwnedByCurrentUser ? 'bg-amber-50 hover:bg-amber-100 border-amber-100 text-amber-700' : 'bg-slate-100 border-slate-200 text-slate-500 cursor-not-allowed opacity-70')
                    : 'bg-emerald-50 hover:bg-emerald-100 border-emerald-100 text-emerald-700';
                const releaseBtnClass = isOwnedByCurrentUser ? 'bg-amber-50 hover:bg-amber-100 border-amber-100 text-amber-700' : 'bg-slate-100 border-slate-200 text-slate-500 cursor-not-allowed opacity-70';
                const transferBtnClass = isOwnedByCurrentUser ? 'bg-slate-50 hover:bg-slate-100 border-slate-200 text-slate-700' : 'bg-slate-100 border-slate-200 text-slate-500 cursor-not-allowed opacity-70';
                const transferPendingBadge = isPendingTransfer
                    ? `<span class="inline-flex items-center gap-1 mt-1 px-2 py-1 bg-amber-50 text-amber-700 border border-amber-100 rounded-lg text-[10px] font-bold">
                            <i data-lucide="clock" class="w-3 h-3"></i>
                            ${isPendingTransferToMe 
                                ? `Menunggu validasi Anda (dari ${c.transfer_requested_by_name || 'agen pengirim'})` 
                                : `Menunggu validasi ${c.transfer_requested_to_name || 'agen tujuan'} (dari ${c.transfer_requested_by_name || 'agen pengirim'})`}
                       </span>`
                    : '';
                const actionButtons = c.contact_id ? `
                            ${showApproveReject ? `
                                <button type="button" onclick="handleLeadAction('${c.contact_id}', 'approve-transfer')" class="px-2.5 py-2 border rounded-lg text-[10px] font-extrabold transition duration-150 bg-emerald-50 hover:bg-emerald-100 border-emerald-100 text-emerald-700">Approve</button>
                                <button type="button" onclick="handleLeadAction('${c.contact_id}', 'reject-transfer')" class="px-2.5 py-2 border rounded-lg text-[10px] font-extrabold transition duration-150 bg-rose-50 hover:bg-rose-100 border-rose-100 text-rose-700">Reject</button>
                            ` : ''}
                            ${showClaimRelease ? `<button type="button" onclick="${hasAgent && !isOwnedByCurrentUser ? 'return false;' : `handleLeadAction('${c.contact_id}', '${hasAgent ? 'release' : 'claim'}')`}" class="px-2.5 py-2 border rounded-lg text-[10px] font-extrabold transition duration-150 ${hasAgent ? (isOwnedByCurrentUser ? releaseBtnClass : claimBtnClass) : claimBtnClass}" ${hasAgent && !isOwnedByCurrentUser ? 'disabled' : ''}>${hasAgent ? (isOwnedByCurrentUser ? 'Lepas' : 'Ambil') : 'Ambil'}</button>` : ''}
                            ${isOwnedByCurrentUser && !isPendingTransfer ? `<button type="button" onclick="handleLeadAction('${c.contact_id}', 'transfer')" class="px-2.5 py-2 border rounded-lg text-[10px] font-extrabold transition duration-150 ${transferBtnClass}">Transfer</button>` : ''}
                        ` : `<span class="text-[10px] text-slate-500">Aksi tidak tersedia</span>`;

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
                                ${assignmentBadge}
                                ${transferPendingBadge}
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4.5 text-slate-500 font-bold">${c.phone_number}</td>
                    <td class="px-6 py-4.5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 border rounded-full text-[10px] font-black uppercase tracking-wider ${cfg.bg}">
                            <span class="w-1.5 h-1.5 rounded-full ${cfg.dot}"></span>
                            ${displayStatus}
                        </span>
                    </td>
                    <td class="px-6 py-4.5">${leadStatusBadge}</td>
                    <td class="px-6 py-4.5">${leadLabelBadge}</td>
                    <td class="px-6 py-4.5 text-slate-500 font-bold">${c.last_active_human}</td>
                    <td class="px-6 py-4.5">${agentBadge}</td>
                    <td class="px-6 py-4.5">
                        <div class="flex flex-col gap-0.5 text-slate-600 font-bold">
                            <div class="flex items-center gap-1.5 text-slate-800">
                                <i data-lucide="smartphone" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                <span>${c.device_name}</span>
                            </div>
                            ${c.device_phone ? `
                                <span class="text-[10px] font-medium text-slate-400 pl-5">${c.device_phone}</span>
                            ` : ''}
                        </div>
                    </td>
                    <td class="px-6 py-4.5 text-right">
                        <div class="flex flex-wrap justify-end gap-2">
                            ${actionButtons}
                            <a href="${chatUrl}" class="px-2.5 py-2 bg-emerald-50 hover:bg-emerald-100 border border-emerald-100 text-emerald-700 rounded-lg text-[10px] font-extrabold transition duration-150">Chat</a>
                        </div>
                    </td>
                `;
                fragment.appendChild(tr);
            });

            // Batch DOM update
            tableBody.innerHTML = '';
            tableBody.appendChild(fragment);

            // Defer icon creation to prevent UI blocking
            requestAnimationFrame(() => {
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });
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
            refreshCountdown = 3;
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

        let currentTransferContactId = null;

        window.handleLeadAction = function(contactId, action) {
            const targetId = Number(contactId);
            if (!targetId) {
                showToast('ID lead tidak valid', 'error');
                return;
            }

            if (action === 'transfer') {
                openTransferModal(targetId);
                return;
            }

            if (action === 'claim' || action === 'release') {
                return window.sendLeadAction(targetId, action, {});
            }

            if (action === 'approve-transfer') {
                return window.sendLeadAction(targetId, 'approve-transfer', {});
            }

            if (action === 'reject-transfer') {
                return window.sendLeadAction(targetId, 'reject-transfer', {});
            }

            showToast('Aksi tidak dikenali', 'error');
        };

        function openTransferModal(contactId) {
            currentTransferContactId = contactId;
            const transferModal = document.getElementById('transfer-modal');
            const transferName = document.getElementById('transfer-contact-name');
            const contactRow = document.querySelector(`button[onclick="handleLeadAction('${contactId}', 'transfer')"]`);
            transferName.textContent = 'Lead ID: ' + contactId;
            transferModal.classList.remove('hidden');
            transferModal.classList.add('flex');
        }

        function closeTransferModal() {
            currentTransferContactId = null;
            const transferModal = document.getElementById('transfer-modal');
            transferModal.classList.add('hidden');
            transferModal.classList.remove('flex');
            const select = document.getElementById('transfer-agent');
            if (select) select.value = '';
        }

        function submitTransfer() {
            const select = document.getElementById('transfer-agent');
            if (!select || !select.value) {
                showToast('Silakan pilih agent tujuan terlebih dahulu.', 'error');
                return;
            }
            window.sendLeadAction(currentTransferContactId, 'transfer', { target_agent_id: select.value });
            closeTransferModal();
        }

        window.openTransferModal = openTransferModal;
        window.closeTransferModal = closeTransferModal;
        window.submitTransfer = submitTransfer;

        window.sendLeadAction = async function(contactId, action, extra = {}) {
            const basePath = "{{ url('/dashboard/live-monitor') }}";
            const endpointMap = {
                claim: `${basePath}/${contactId}/claim`,
                release: `${basePath}/${contactId}/release`,
                transfer: `${basePath}/${contactId}/transfer`,
                'approve-transfer': `${basePath}/${contactId}/transfer/approve`,
                'reject-transfer': `${basePath}/${contactId}/transfer/reject`
            };
            const endpoint = endpointMap[action];
            if (!endpoint) {
                showToast('Aksi lead tidak valid', 'error');
                return;
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            console.debug('Lead action request', { action, contactId, endpoint, extra, token });

            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify(extra)
                });

                const payload = await response.json();
                if (!response.ok || !payload.success) {
                    showToast(payload.message || `Gagal menjalankan aksi ${action}`, 'error');
                    return;
                }

                showToast(payload.message || 'Aksi lead berhasil');
                fetchConversations();
            } catch (error) {
                console.error('sendLeadAction error', error);
                showToast('Gagal menghubungi server', 'error');
            }
        };

        // Dynamic export href update
        const handleExportClick = function(e, format) {
            e.preventDefault();
            const queryParams = new URLSearchParams(new FormData(filterForm)).toString();
            // Pass demo param if present
            const urlParams = new URLSearchParams(window.location.search);
            const demo = urlParams.get('demo');
            const params = new URLSearchParams(queryParams);
            params.set('format', format);
            if (demo !== null) params.append('demo', demo);
            
            window.location.href = "{{ route('dashboard.live-monitor.export') }}" + '?' + params.toString();
        };

        const btnExportCsv = document.getElementById('btn-export-csv');
        if (btnExportCsv) {
            btnExportCsv.addEventListener('click', (e) => handleExportClick(e, 'csv'));
        }

        const btnExportXlsx = document.getElementById('btn-export-xlsx');
        if (btnExportXlsx) {
            btnExportXlsx.addEventListener('click', (e) => handleExportClick(e, 'xlsx'));
        }

        // Initial Run
        fetchConversations();
    });
</script>
@endsection
