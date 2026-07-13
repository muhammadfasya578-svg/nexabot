@extends('layouts.admin')

@section('title', 'Admin Dashboard')

@section('content')
<div class="space-y-8 animate-fadeIn">
    
    {{-- Welcome header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">Pusat Kendali NexaBot</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Selamat datang kembali, Administrator. Berikut adalah ikhtisar metrik dan performa seluruh sistem hari ini.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-xs font-bold border border-emerald-500/10">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                Semua Sistem Normal
            </span>
        </div>
    </div>

    {{-- Widgets Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-5">
        {{-- Widget 1: Total Client --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-3xl p-5 shadow-sm hover:shadow-md transition duration-200">
            <div class="flex justify-between items-start">
                <p class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Total Client</p>
                <span class="p-1.5 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 rounded-xl">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </span>
            </div>
            <h3 class="text-2xl font-black text-slate-950 dark:text-white mt-3">{{ number_format($stats['total_clients']) }}</h3>
            <p class="text-[10px] text-slate-400 mt-1.5 font-semibold flex items-center gap-1">
                <span class="text-emerald-500 flex items-center"><i data-lucide="trending-up" class="w-3 h-3 mr-0.5"></i>+8.2%</span> dari bulan lalu
            </p>
        </div>

        {{-- Widget 2: Client Aktif --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-3xl p-5 shadow-sm hover:shadow-md transition duration-200">
            <div class="flex justify-between items-start">
                <p class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Client Aktif</p>
                <span class="p-1.5 bg-sky-500/10 text-sky-600 dark:text-sky-400 rounded-xl">
                    <i data-lucide="user-check" class="w-4 h-4"></i>
                </span>
            </div>
            <h3 class="text-2xl font-black text-slate-950 dark:text-white mt-3">{{ number_format($stats['active_clients']) }}</h3>
            <p class="text-[10px] text-slate-400 mt-1.5 font-semibold">
                Rasio keaktifan <span class="text-sky-600 dark:text-sky-400 font-bold">78.8%</span>
            </p>
        </div>

        {{-- Widget 3: Revenue --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-3xl p-5 shadow-sm hover:shadow-md transition duration-200">
            <div class="flex justify-between items-start">
                <p class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Bulanan (MRR)</p>
                <span class="p-1.5 bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 rounded-xl">
                    <i data-lucide="wallet" class="w-4 h-4"></i>
                </span>
            </div>
            <h3 class="text-xl font-black text-slate-950 dark:text-white mt-3.5">Rp {{ number_format($stats['revenue_monthly']/1000000, 1) }}M</h3>
            <p class="text-[10px] text-slate-400 mt-2 font-semibold flex items-center gap-1">
                <span class="text-emerald-500 flex items-center"><i data-lucide="trending-up" class="w-3 h-3 mr-0.5"></i>+{{ $stats['revenue_growth'] }}%</span> bulan ini
            </p>
        </div>

        {{-- Widget 4: Subscription --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-3xl p-5 shadow-sm hover:shadow-md transition duration-200">
            <div class="flex justify-between items-start">
                <p class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Aktif Langganan</p>
                <span class="p-1.5 bg-amber-500/10 text-amber-600 dark:text-amber-450 rounded-xl">
                    <i data-lucide="credit-card" class="w-4 h-4"></i>
                </span>
            </div>
            <h3 class="text-2xl font-black text-slate-950 dark:text-white mt-3">{{ $stats['active_subscriptions'] }}</h3>
            <p class="text-[10px] text-slate-400 mt-1.5 font-semibold">
                Basic: <span class="font-bold">512</span> | Pro+: <span class="font-bold">330</span>
            </p>
        </div>

        {{-- Widget 5: AI Usage --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-3xl p-5 shadow-sm hover:shadow-md transition duration-200">
            <div class="flex justify-between items-start">
                <p class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Total Request AI</p>
                <span class="p-1.5 bg-purple-500/10 text-purple-600 dark:text-purple-400 rounded-xl">
                    <i data-lucide="sparkles" class="w-4 h-4"></i>
                </span>
            </div>
            <h3 class="text-2xl font-black text-slate-950 dark:text-white mt-3">{{ number_format($stats['ai_chats_total']) }}</h3>
            <p class="text-[10px] text-slate-400 mt-1.5 font-semibold flex items-center gap-1">
                <span class="text-purple-500 font-bold">+{{ number_format($stats['ai_chats_today']) }}</span> hari ini
            </p>
        </div>
    </div>

    {{-- System Status & AI Overview --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- Server Status Cluster --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-3xl p-6 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center gap-2">
                        <i data-lucide="server" class="w-5 h-5 text-emerald-500"></i>
                        <h2 class="text-sm font-extrabold text-slate-800 dark:text-white uppercase tracking-wider">Performa Server</h2>
                    </div>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                </div>
                
                <div class="space-y-4">
                    {{-- CPU --}}
                    <div>
                        <div class="flex justify-between text-xs font-bold mb-1.5">
                            <span class="text-slate-500 dark:text-slate-400">Penggunaan CPU</span>
                            <span class="text-slate-800 dark:text-slate-200">{{ $stats['server_cpu'] }}%</span>
                        </div>
                        <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-1.5">
                            <div class="bg-emerald-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ $stats['server_cpu'] }}%"></div>
                        </div>
                    </div>

                    {{-- RAM --}}
                    <div>
                        <div class="flex justify-between text-xs font-bold mb-1.5">
                            <span class="text-slate-500 dark:text-slate-400">Penggunaan Memory RAM</span>
                            <span class="text-slate-800 dark:text-slate-200">{{ $stats['server_ram'] }}%</span>
                        </div>
                        <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-1.5">
                            <div class="bg-emerald-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ $stats['server_ram'] }}%"></div>
                        </div>
                    </div>

                    {{-- GPU --}}
                    <div>
                        <div class="flex justify-between text-xs font-bold mb-1.5">
                            <span class="text-slate-500 dark:text-slate-400">Utilisasi GPU Cluster</span>
                            <span class="text-slate-800 dark:text-slate-200">{{ $stats['gpu_utilization'] }}%</span>
                        </div>
                        <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-1.5">
                            <div class="bg-emerald-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ $stats['gpu_utilization'] }}%"></div>
                        </div>
                    </div>

                    {{-- Storage --}}
                    <div>
                        <div class="flex justify-between text-xs font-bold mb-1.5">
                            <span class="text-slate-500 dark:text-slate-400">Penyimpanan SSD</span>
                            <span class="text-slate-800 dark:text-slate-200">{{ $stats['server_storage'] }}%</span>
                        </div>
                        <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-1.5">
                            <div class="bg-amber-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ $stats['server_storage'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-6 pt-4 border-t border-slate-50 dark:border-slate-800 flex items-center justify-between text-[10px] font-bold text-slate-400 dark:text-slate-500">
                <span class="flex items-center gap-1"><i data-lucide="activity" class="w-3.5 h-3.5 text-emerald-500"></i> Up-time: 99.98%</span>
                <span>Bandwidth: {{ $stats['server_bandwidth'] }} GB / hr</span>
            </div>
        </div>

        {{-- AI Overview Stats --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-3xl p-6 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2 mb-6">
                    <i data-lucide="brain" class="w-5 h-5 text-indigo-500"></i>
                    <h2 class="text-sm font-extrabold text-slate-800 dark:text-white uppercase tracking-wider">AI Engine Overview</h2>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="p-3.5 bg-slate-50 dark:bg-slate-850 rounded-2xl">
                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase">Rasio Vision</p>
                        <h4 class="text-lg font-black text-slate-800 dark:text-white mt-1">{{ number_format($aiOverview['vision_requests']) }}</h4>
                        <span class="text-[9px] text-slate-400">Analisis Gambar</span>
                    </div>

                    <div class="p-3.5 bg-slate-50 dark:bg-slate-850 rounded-2xl">
                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase">Rasio OCR</p>
                        <h4 class="text-lg font-black text-slate-800 dark:text-white mt-1">{{ number_format($aiOverview['ocr_requests']) }}</h4>
                        <span class="text-[9px] text-slate-400">Ekstraksi Teks</span>
                    </div>

                    <div class="p-3.5 bg-slate-50 dark:bg-slate-850 rounded-2xl">
                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase">Rata-rata Respon</p>
                        <h4 class="text-lg font-black text-slate-800 dark:text-white mt-1">{{ $aiOverview['avg_response_time'] }}s</h4>
                        <span class="text-[9px] text-emerald-500 font-semibold flex items-center"><i data-lucide="trending-down" class="w-2.5 h-2.5 mr-0.5"></i>-12% Fast</span>
                    </div>

                    <div class="p-3.5 bg-slate-50 dark:bg-slate-850 rounded-2xl">
                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase">Antrean Aktif</p>
                        <h4 class="text-lg font-black text-slate-800 dark:text-white mt-1">{{ $aiOverview['queue_count'] }}</h4>
                        <span class="text-[9px] text-slate-400">Messages in Queue</span>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-50 dark:border-slate-800 text-[10px] font-bold text-slate-400 dark:text-slate-500 flex items-center justify-between">
                <span>Model Utama: Gemini & Qwen</span>
                <span class="text-emerald-500">Koneksi Stabil</span>
            </div>
        </div>

        {{-- Operations & Pending Tasks --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-3xl p-6 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2 mb-6">
                    <i data-lucide="clipboard-list" class="w-5 h-5 text-amber-500"></i>
                    <h2 class="text-sm font-extrabold text-slate-800 dark:text-white uppercase tracking-wider">Antrean Operasional</h2>
                </div>
                
                <div class="space-y-3.5">
                    <a href="{{ route('admin.founding-partners.index') }}" class="flex items-center justify-between p-3 border border-slate-100 dark:border-slate-800 rounded-2xl hover:bg-slate-50 dark:hover:bg-slate-850 transition">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-350">Founding Partner Waiting</span>
                        </div>
                        <span class="px-2 py-0.5 bg-amber-500/10 text-amber-600 dark:text-amber-450 text-[10px] font-bold rounded-full">{{ $stats['partners_waiting'] }}</span>
                    </a>

                    <a href="{{ route('admin.support') }}" class="flex items-center justify-between p-3 border border-slate-100 dark:border-slate-800 rounded-2xl hover:bg-slate-50 dark:hover:bg-slate-850 transition">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-350">Support Ticket Terbuka</span>
                        </div>
                        <span class="px-2 py-0.5 bg-rose-500/10 text-rose-600 dark:text-rose-400 text-[10px] font-bold rounded-full">{{ $stats['open_tickets'] }}</span>
                    </a>

                    <a href="#" class="flex items-center justify-between p-3 border border-slate-100 dark:border-slate-800 rounded-2xl hover:bg-slate-50 dark:hover:bg-slate-850 transition">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-350">Knowledge Base Articles</span>
                        </div>
                        <span class="px-2 py-0.5 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[10px] font-bold rounded-full">{{ $stats['kb_articles'] }}</span>
                    </a>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-50 dark:border-slate-800 text-[10px] text-slate-400 dark:text-slate-500 text-center font-bold">
                Ketuk card untuk langsung melayani antrean
            </div>
        </div>

    </div>

    {{-- Quick Actions & Recent Activities --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- Quick Actions --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-3xl p-6 shadow-sm lg:col-span-1">
            <div class="flex items-center gap-2 mb-6">
                <i data-lucide="zap" class="w-5 h-5 text-emerald-500"></i>
                <h2 class="text-sm font-extrabold text-slate-800 dark:text-white uppercase tracking-wider">Aksi Cepat Admin</h2>
            </div>
            
            <div class="space-y-3.5">
                <a href="{{ route('admin.clients') }}" class="flex items-center gap-3 p-3.5 bg-slate-50 hover:bg-slate-100 dark:bg-slate-850 dark:hover:bg-slate-800 border border-slate-100 dark:border-slate-800 rounded-2xl transition group text-left">
                    <span class="w-9 h-9 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0 group-hover:scale-105 transition-transform">
                        <i data-lucide="user-plus" class="w-4.5 h-4.5"></i>
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-extrabold text-slate-800 dark:text-white">Tambah Client</p>
                        <p class="text-[10px] text-slate-400">Daftarkan akun pengguna baru manual</p>
                    </div>
                </a>

                <a href="{{ route('admin.billing.index') }}" class="flex items-center gap-3 p-3.5 bg-slate-50 hover:bg-slate-100 dark:bg-slate-850 dark:hover:bg-slate-800 border border-slate-100 dark:border-slate-800 rounded-2xl transition group text-left">
                    <span class="w-9 h-9 rounded-xl bg-indigo-500/10 flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0 group-hover:scale-105 transition-transform">
                        <i data-lucide="package-plus" class="w-4.5 h-4.5"></i>
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-extrabold text-slate-800 dark:text-white">Tambah Paket</p>
                        <p class="text-[10px] text-slate-400">Buat paket subscription baru</p>
                    </div>
                </a>

                <a href="{{ route('admin.blog.create') }}" class="flex items-center gap-3 p-3.5 bg-slate-50 hover:bg-slate-100 dark:bg-slate-850 dark:hover:bg-slate-800 border border-slate-100 dark:border-slate-800 rounded-2xl transition group text-left">
                    <span class="w-9 h-9 rounded-xl bg-sky-500/10 flex items-center justify-center text-sky-600 dark:text-sky-400 shrink-0 group-hover:scale-105 transition-transform">
                        <i data-lucide="file-plus-2" class="w-4.5 h-4.5"></i>
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-extrabold text-slate-800 dark:text-white">Tambah Blog</p>
                        <p class="text-[10px] text-slate-400">Tulis artikel edukasi & marketing baru</p>
                    </div>
                </a>

                <a href="{{ route('admin.ai-infra') }}" class="flex items-center gap-3 p-3.5 bg-slate-50 hover:bg-slate-100 dark:bg-slate-850 dark:hover:bg-slate-800 border border-slate-100 dark:border-slate-800 rounded-2xl transition group text-left">
                    <span class="w-9 h-9 rounded-xl bg-purple-500/10 flex items-center justify-center text-purple-600 dark:text-purple-400 shrink-0 group-hover:scale-105 transition-transform">
                        <i data-lucide="plus-circle" class="w-4.5 h-4.5"></i>
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-extrabold text-slate-800 dark:text-white">Tambah AI Provider</p>
                        <p class="text-[10px] text-slate-400">Hubungkan endpoint LLM baru</p>
                    </div>
                </a>

                <a href="{{ route('admin.announcements') }}" class="flex items-center gap-3 p-3.5 bg-slate-50 hover:bg-slate-100 dark:bg-slate-850 dark:hover:bg-slate-800 border border-slate-100 dark:border-slate-800 rounded-2xl transition group text-left">
                    <span class="w-9 h-9 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600 dark:text-amber-450 shrink-0 group-hover:scale-105 transition-transform">
                        <i data-lucide="megaphone" class="w-4.5 h-4.5"></i>
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-extrabold text-slate-800 dark:text-white">Tambah Announcement</p>
                        <p class="text-[10px] text-slate-400">Siarkan pengumuman ke seluruh client</p>
                    </div>
                </a>
            </div>
        </div>

        {{-- Recent Activities --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-3xl p-6 shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center gap-2">
                    <i data-lucide="history" class="w-5 h-5 text-emerald-500"></i>
                    <h2 class="text-sm font-extrabold text-slate-800 dark:text-white uppercase tracking-wider">Aktivitas Platform Terbaru</h2>
                </div>
                <a href="{{ route('admin.activities') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 dark:hover:text-emerald-300 transition">Lihat Semua</a>
            </div>
            
            <div class="relative pl-6 space-y-6 before:absolute before:left-3 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-100 dark:before:bg-slate-800">
                @foreach($recentActivities as $activity)
                    <div class="relative flex items-start gap-4">
                        {{-- Timeline Bullet --}}
                        <span class="absolute -left-[22px] w-4 h-4 rounded-full bg-white dark:bg-slate-900 border-4 border-slate-200 dark:border-slate-850 flex items-center justify-center z-10"></span>
                        
                        {{-- Activity Icon Badge --}}
                        <span class="w-9 h-9 rounded-2xl flex items-center justify-center shrink-0 border border-slate-100/50 dark:border-slate-850 {{ $activity['color'] }}">
                            <i data-lucide="{{ $activity['icon'] }}" class="w-4 h-4"></i>
                        </span>

                        {{-- Activity Content --}}
                        <div class="flex-1 min-w-0">
                            <p class="text-xs text-slate-700 dark:text-slate-350 leading-relaxed font-medium">
                                {{ $activity['description'] }}
                            </p>
                            <span class="text-[10px] text-slate-400 mt-1 block font-semibold">{{ $activity['time'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    </div>

</div>
@endsection
