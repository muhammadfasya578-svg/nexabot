@extends('dashboard.layout')

@section('title', 'Analytics Dashboard')
@section('page_title', 'Analytics Dashboard')

@section('content')
<div class="space-y-8 animate-fadeIn">
    {{-- Notice/Demo Banner --}}
    <div class="flex flex-col md:flex-row items-center justify-between gap-4 p-6 bg-white border border-slate-100 rounded-3xl shadow-sm">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl">
                <i data-lucide="bar-chart-3" class="w-6 h-6"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Analytics Dashboard</h1>
                <p class="text-xs text-slate-500 font-medium mt-1">
                    @if($useDemoData)
                        <span class="inline-flex items-center gap-1 text-amber-600 bg-amber-50 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase">💡 Mode Simulasi</span>
                        Menampilkan data demo/contoh untuk demonstrasi visual. Hubungkan WhatsApp untuk melihat statistik real-time.
                    @else
                        <span class="inline-flex items-center gap-1 text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase">⚡ Live Data</span>
                        Menampilkan data riil dari aktivitas WhatsApp dan AI Anda.
                    @endif
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            @if($useDemoData)
                <a href="{{ request()->fullUrlWithQuery(['demo' => '0']) }}" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl font-bold text-xs transition duration-200 flex items-center gap-2">
                    <i data-lucide="radio" class="w-3.5 h-3.5"></i>
                    Lihat Data Asli
                </a>
            @else
                <a href="{{ request()->fullUrlWithQuery(['demo' => '1']) }}" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 flex items-center gap-2">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                    Aktifkan Simulasi Demo
                </a>
            @endif
        </div>
    </div>

    {{-- Stats Cards Grid (10 Metrics) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        {{-- Card 1: Chats Today --}}
        <div class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-md rounded-2xl p-5 transition duration-300 flex flex-col justify-between h-36 group">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Chat Hari Ini</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl group-hover:scale-110 transition duration-200">
                    <i data-lucide="message-circle" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 id="metric-chats-today" class="text-xl font-extrabold text-slate-900 leading-none">{{ number_format($metrics['chats_today']) }}</h3>
                <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Interaksi hari ini</p>
            </div>
        </div>

        {{-- Card 2: Chats Week --}}
        <div class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-md rounded-2xl p-5 transition duration-300 flex flex-col justify-between h-36 group">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Chat Minggu Ini</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl group-hover:scale-110 transition duration-200">
                    <i data-lucide="trending-up" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 id="metric-chats-week" class="text-xl font-extrabold text-slate-900 leading-none">{{ number_format($metrics['chats_week']) }}</h3>
                <p class="text-[10px] text-slate-400 mt-1.5 font-medium">7 hari terakhir</p>
            </div>
        </div>

        {{-- Card 3: Chats Month --}}
        <div class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-md rounded-2xl p-5 transition duration-300 flex flex-col justify-between h-36 group">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Chat Bulan Ini</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl group-hover:scale-110 transition duration-200">
                    <i data-lucide="calendar" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 id="metric-chats-month" class="text-xl font-extrabold text-slate-900 leading-none">{{ number_format($metrics['chats_month']) }}</h3>
                <p class="text-[10px] text-slate-400 mt-1.5 font-medium">30 hari terakhir</p>
            </div>
        </div>

        {{-- Card 4: Kontak Aktif --}}
        <div class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-md rounded-2xl p-5 transition duration-300 flex flex-col justify-between h-36 group">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Kontak Aktif</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl group-hover:scale-110 transition duration-200">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 id="metric-contacts-active" class="text-xl font-extrabold text-slate-900 leading-none">{{ number_format($metrics['contacts_active']) }}</h3>
                <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Total database kontak</p>
            </div>
        </div>

        {{-- Card 5: Leads Baru --}}
        <div class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-md rounded-2xl p-5 transition duration-300 flex flex-col justify-between h-36 group">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Leads Baru</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl group-hover:scale-110 transition duration-200">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 id="metric-leads-new" class="text-xl font-extrabold text-slate-900 leading-none">{{ number_format($metrics['leads_new']) }}</h3>
                <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Ditambahkan hari ini</p>
            </div>
        </div>

        {{-- Card 6: Follow Up Terkirim --}}
        <div class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-md rounded-2xl p-5 transition duration-300 flex flex-col justify-between h-36 group">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Follow Up Terkirim</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl group-hover:scale-110 transition duration-200">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 id="metric-follow-ups-sent" class="text-xl font-extrabold text-slate-900 leading-none">{{ number_format($metrics['follow_ups_sent']) }}</h3>
                <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Pesan pengingat otomatis</p>
            </div>
        </div>

        {{-- Card 7: Broadcast Terkirim --}}
        <div class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-md rounded-2xl p-5 transition duration-300 flex flex-col justify-between h-36 group">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Broadcast Terkirim</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl group-hover:scale-110 transition duration-200">
                    <i data-lucide="send" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 id="metric-broadcasts-sent" class="text-xl font-extrabold text-slate-900 leading-none">{{ number_format($metrics['broadcasts_sent']) }}</h3>
                <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Kampanye broadcast</p>
            </div>
        </div>

        {{-- Card 8: Automation Berjalan --}}
        <div class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-md rounded-2xl p-5 transition duration-300 flex flex-col justify-between h-36 group">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Automation Berjalan</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl group-hover:scale-110 transition duration-200">
                    <i data-lucide="git-branch" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 id="metric-automations-running" class="text-xl font-extrabold text-slate-900 leading-none">{{ number_format($metrics['automations_running']) }}</h3>
                <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Alur kerja aktif</p>
            </div>
        </div>

        {{-- Card 9: AI Response --}}
        <div class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-md rounded-2xl p-5 transition duration-300 flex flex-col justify-between h-36 group">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">AI Response</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl group-hover:scale-110 transition duration-200">
                    <i data-lucide="cpu" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 id="metric-ai-responses" class="text-xl font-extrabold text-slate-900 leading-none">{{ number_format($metrics['ai_responses']) }}</h3>
                <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Dibalas otomatis oleh AI</p>
            </div>
        </div>

        {{-- Card 10: WhatsApp Terhubung --}}
        <div class="bg-white border border-slate-100 hover:border-emerald-500/20 hover:shadow-md rounded-2xl p-5 transition duration-300 flex flex-col justify-between h-36 group">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">WhatsApp Terhubung</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl group-hover:scale-110 transition duration-200">
                    <i data-lucide="qr-code" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <h3 id="metric-whatsapp-connected" class="text-xl font-extrabold text-slate-900 leading-none">{{ number_format($metrics['whatsapp_connected']) }}</h3>
                <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Device berstatus online</p>
            </div>
        </div>
    </div>

    {{-- Visual Chart Section --}}
    <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <h2 class="text-lg font-extrabold text-slate-800 flex items-center gap-2">
                    <i data-lucide="line-chart" class="w-5 h-5 text-emerald-600"></i>
                    Aktivitas Chat 7 Hari Terakhir
                </h2>
                <p class="text-xs text-slate-500 font-medium">Tren grafik jumlah percakapan masuk & keluar secara harian.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-lg border border-emerald-100">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                    Update Real-time
                </span>
            </div>
        </div>

        <div class="relative h-80 w-full">
            <canvas id="chatsTrendChart"></canvas>
        </div>
    </div>

    {{-- Bottom Grid: Top Performance & Quick Summary --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Top Performance Card (2/3 Width) --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm lg:col-span-2 space-y-6">
            <div>
                <h2 class="text-lg font-extrabold text-slate-800 flex items-center gap-2">
                    <i data-lucide="award" class="w-5 h-5 text-emerald-600"></i>
                    Performa Unggulan (Top Performance)
                </h2>
                <p class="text-xs text-slate-500 font-medium mt-1">Daftar modul dengan tingkat interaksi dan kesuksesan tertinggi.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                {{-- Column 1: Top Broadcast --}}
                <div class="space-y-4">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-50">
                        <div class="p-1.5 bg-emerald-50 text-emerald-600 rounded-lg">
                            <i data-lucide="send" class="w-4 h-4"></i>
                        </div>
                        <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Top Broadcast</h3>
                    </div>
                    <div id="top-broadcasts-list" class="space-y-3">
                        @foreach($topBroadcasts as $b)
                            <div class="p-3 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-xl transition">
                                <h4 class="text-xs font-bold text-slate-800 truncate">{{ $b['name'] }}</h4>
                                <div class="flex justify-between items-center mt-2 text-[10px] text-slate-500 font-medium">
                                    <span>{{ number_format($b['sent_count']) }} Sent</span>
                                    <span class="text-emerald-600 font-bold">{{ $b['interaction_rate'] }} Rate</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Column 2: Top Automation --}}
                <div class="space-y-4">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-50">
                        <div class="p-1.5 bg-emerald-50 text-emerald-600 rounded-lg">
                            <i data-lucide="git-branch" class="w-4 h-4"></i>
                        </div>
                        <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Top Automation</h3>
                    </div>
                    <div id="top-automations-list" class="space-y-3">
                        @foreach($topAutomations as $a)
                            <div class="p-3 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-xl transition">
                                <h4 class="text-xs font-bold text-slate-800 truncate">{{ $a['name'] }}</h4>
                                <div class="flex justify-between items-center mt-2 text-[10px] text-slate-500 font-medium">
                                    <span>{{ number_format($a['executions']) }} Runs</span>
                                    <span class="text-emerald-600 font-bold">{{ $a['success_rate'] }} Success</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Column 3: Top Follow Up --}}
                <div class="space-y-4">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-50">
                        <div class="p-1.5 bg-emerald-50 text-emerald-600 rounded-lg">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        </div>
                        <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Top Follow Up</h3>
                    </div>
                    <div id="top-follow-ups-list" class="space-y-3">
                        @foreach($topFollowUps as $f)
                            <div class="p-3 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-xl transition">
                                <h4 class="text-xs font-bold text-slate-800 truncate">{{ $f['name'] }}</h4>
                                <div class="flex justify-between items-center mt-2 text-[10px] text-slate-500 font-medium">
                                    <span>{{ number_format($f['target_count']) }} Targets</span>
                                    <span class="text-emerald-600 font-bold">{{ $f['response_rate'] }} Response</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Ringkasan Cepat Card (1/3 Width) --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm space-y-6">
            <div>
                <h2 class="text-lg font-extrabold text-slate-800 flex items-center gap-2">
                    <i data-lucide="activity" class="w-5 h-5 text-emerald-600"></i>
                    Ringkasan Hari Ini
                </h2>
                <p class="text-xs text-slate-500 font-medium mt-1">Aktivitas cepat yang berhasil dicatat hari ini.</p>
            </div>

            <div class="space-y-4">
                {{-- Row 1: Chat Masuk --}}
                <div class="flex items-center justify-between p-3.5 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-2xl transition">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="message-square" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h4 class="text-xs font-extrabold text-slate-850">Chat Masuk</h4>
                            <p class="text-[9px] text-slate-400 font-medium">Percakapan masuk</p>
                        </div>
                    </div>
                    <span id="summary-chats-today" class="text-xs font-black text-slate-800">+{{ number_format($quickSummary['chats_today']) }}</span>
                </div>

                {{-- Row 2: Leads Baru --}}
                <div class="flex items-center justify-between p-3.5 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-2xl transition">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="user-check" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h4 class="text-xs font-extrabold text-slate-850">Leads Baru</h4>
                            <p class="text-[9px] text-slate-400 font-medium">Kontak didaftarkan</p>
                        </div>
                    </div>
                    <span id="summary-leads-new" class="text-xs font-black text-slate-800">+{{ number_format($quickSummary['leads_new']) }}</span>
                </div>

                {{-- Row 3: Follow Up --}}
                <div class="flex items-center justify-between p-3.5 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-2xl transition">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="bell-ring" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h4 class="text-xs font-extrabold text-slate-850">Follow Up</h4>
                            <p class="text-[9px] text-slate-400 font-medium">Pesan terpicu</p>
                        </div>
                    </div>
                    <span id="summary-follow-ups" class="text-xs font-black text-slate-800">+{{ number_format($quickSummary['follow_ups']) }}</span>
                </div>

                {{-- Row 4: Broadcast --}}
                <div class="flex items-center justify-between p-3.5 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-2xl transition">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="send" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h4 class="text-xs font-extrabold text-slate-850">Broadcast</h4>
                            <p class="text-[9px] text-slate-400 font-medium">Pesan dikirim</p>
                        </div>
                    </div>
                    <span id="summary-broadcasts" class="text-xs font-black text-slate-800">+{{ number_format($quickSummary['broadcasts']) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Load Chart.js from CDN --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('chatsTrendChart').getContext('2d');
        
        // Define Gradient for line chart background fill
        const gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(16, 185, 129, 0.2)');
        gradient.addColorStop(1, 'rgba(16, 185, 129, 0)');

        window.chatsTrendChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: {!! json_encode($chartData['labels']) !!},
                datasets: [{
                    label: 'Jumlah Chat',
                    data: {!! json_encode($chartData['values']) !!},
                    borderColor: '#10b981',
                    borderWidth: 3,
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#10b981',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        titleColor: '#f8fafc',
                        bodyColor: '#f8fafc',
                        padding: 12,
                        cornerRadius: 12,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return ` ${context.parsed.y} Chat`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        grid: {
                            color: '#f1f5f9',
                            drawBorder: false
                        },
                        ticks: {
                            color: '#94a3b8',
                            font: {
                                size: 10,
                                weight: '500'
                            },
                            stepSize: 50
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#94a3b8',
                            font: {
                                size: 10,
                                weight: '500'
                            }
                        }
                    }
                }
            }
        });

        // Function to format numbers with commas
        function formatNumber(num) {
            return new Intl.NumberFormat().format(num);
        }

        // Real-time polling function
        function fetchLatestAnalytics() {
            // Forward current query parameters (like ?demo=1)
            const url = '{{ route("dashboard.analytics.data") }}' + window.location.search;
            
            fetch(url)
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    // 1. Update 10 Metrics cards
                    if (data.metrics) {
                        const mapping = {
                            'metric-chats-today': data.metrics.chats_today,
                            'metric-chats-week': data.metrics.chats_week,
                            'metric-chats-month': data.metrics.chats_month,
                            'metric-contacts-active': data.metrics.contacts_active,
                            'metric-leads-new': data.metrics.leads_new,
                            'metric-follow-ups-sent': data.metrics.follow_ups_sent,
                            'metric-broadcasts-sent': data.metrics.broadcasts_sent,
                            'metric-automations-running': data.metrics.automations_running,
                            'metric-ai-responses': data.metrics.ai_responses,
                            'metric-whatsapp-connected': data.metrics.whatsapp_connected
                        };
                        for (const [id, val] of Object.entries(mapping)) {
                            const el = document.getElementById(id);
                            if (el && val !== undefined) {
                                el.textContent = formatNumber(val);
                            }
                        }
                    }

                    // 2. Update Quick Summary
                    if (data.quickSummary) {
                        const mapping = {
                            'summary-chats-today': data.quickSummary.chats_today,
                            'summary-leads-new': data.quickSummary.leads_new,
                            'summary-follow-ups': data.quickSummary.follow_ups,
                            'summary-broadcasts': data.quickSummary.broadcasts
                        };
                        for (const [id, val] of Object.entries(mapping)) {
                            const el = document.getElementById(id);
                            if (el && val !== undefined) {
                                el.textContent = '+' + formatNumber(val);
                            }
                        }
                    }

                    // 3. Update Top Performers lists
                    if (data.topBroadcasts && document.getElementById('top-broadcasts-list')) {
                        let html = '';
                        data.topBroadcasts.forEach(b => {
                            html += `
                                <div class="p-3 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-xl transition">
                                    <h4 class="text-xs font-bold text-slate-800 truncate">${b.name}</h4>
                                    <div class="flex justify-between items-center mt-2 text-[10px] text-slate-500 font-medium">
                                        <span>${formatNumber(b.sent_count)} Sent</span>
                                        <span class="text-emerald-600 font-bold">${b.interaction_rate} Rate</span>
                                    </div>
                                </div>`;
                        });
                        document.getElementById('top-broadcasts-list').innerHTML = html;
                    }

                    if (data.topAutomations && document.getElementById('top-automations-list')) {
                        let html = '';
                        data.topAutomations.forEach(a => {
                            html += `
                                <div class="p-3 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-xl transition">
                                    <h4 class="text-xs font-bold text-slate-800 truncate">${a.name}</h4>
                                    <div class="flex justify-between items-center mt-2 text-[10px] text-slate-500 font-medium">
                                        <span>${formatNumber(a.executions)} Runs</span>
                                        <span class="text-emerald-600 font-bold">${a.success_rate} Success</span>
                                    </div>
                                </div>`;
                        });
                        document.getElementById('top-automations-list').innerHTML = html;
                    }

                    if (data.topFollowUps && document.getElementById('top-follow-ups-list')) {
                        let html = '';
                        data.topFollowUps.forEach(f => {
                            html += `
                                <div class="p-3 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-xl transition">
                                    <h4 class="text-xs font-bold text-slate-800 truncate">${f.name}</h4>
                                    <div class="flex justify-between items-center mt-2 text-[10px] text-slate-500 font-medium">
                                        <span>${formatNumber(f.target_count)} Targets</span>
                                        <span class="text-emerald-600 font-bold">${f.response_rate} Response</span>
                                    </div>
                                </div>`;
                        });
                        document.getElementById('top-follow-ups-list').innerHTML = html;
                    }

                    // 4. Update Line Chart/Diagram dynamically
                    if (data.chartData && window.chatsTrendChart) {
                        window.chatsTrendChart.data.labels = data.chartData.labels;
                        window.chatsTrendChart.data.datasets[0].data = data.chartData.values;
                        window.chatsTrendChart.update();
                    }
                })
                .catch(error => {
                    console.error('Error polling analytics data:', error);
                });
        }

        // Poll every 10 seconds for instant responsiveness
        setInterval(fetchLatestAnalytics, 10000);
    });
</script>
@endsection
