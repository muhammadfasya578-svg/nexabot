@extends('dashboard.layout')

@section('title', 'Audit Log & Team Monitoring')
@section('page_title', 'Audit Log & Team Monitoring')

@section('content')
<div class="space-y-6 min-w-0" x-data="{ 
    activeTab: 'logs', 
    selectedDetail: null,
    selectedMemberForLogs: '' 
}">
    {{-- Header Banner --}}
    <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-emerald-950 text-white rounded-3xl p-6 shadow-xl flex flex-col md:flex-row justify-between items-start md:items-center gap-4 relative overflow-hidden">
        <div class="absolute right-0 top-0 w-64 h-64 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10">
            <h2 class="text-2xl font-black tracking-tight flex items-center gap-2">
                <i data-lucide="shield-check" class="w-7 h-7 text-emerald-400"></i>
                Monitoring & Audit Log Workspace
            </h2>
            <p class="text-xs text-slate-355 font-medium mt-1">
                Lacak aktivitas operasional tim, pantau performa agen, dan audit perubahan konfigurasi workspace secara terpusat.
            </p>
        </div>
        <div class="relative z-10 bg-white/10 backdrop-blur-md px-4 py-2 rounded-2xl border border-white/15 text-xs font-bold shrink-0">
            Status Paket: <span class="capitalize font-black text-emerald-400">Business Enterprise</span>
        </div>
    </div>

    {{-- Tabs Navigation --}}
    <style>
        .tabs-nav::-webkit-scrollbar {
            display: none;
        }
        .tabs-nav {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
    <div class="flex items-center gap-2 border-b border-slate-100 pb-px overflow-x-auto flex-nowrap tabs-nav">
        <button @click="activeTab = 'logs'" 
            :class="activeTab === 'logs' ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-slate-400 hover:text-slate-600'" 
            class="px-5 py-3 text-xs font-extrabold border-b-2 transition duration-200 cursor-pointer flex items-center gap-2 shrink-0">
            <i data-lucide="history" class="w-4 h-4"></i>
            Audit Log Detail
        </button>
        <button @click="activeTab = 'activity'" 
            :class="activeTab === 'activity' ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-slate-400 hover:text-slate-600'" 
            class="px-5 py-3 text-xs font-extrabold border-b-2 transition duration-200 cursor-pointer flex items-center gap-2 shrink-0">
            <i data-lucide="activity" class="w-4 h-4"></i>
            Aktivitas Workspace
        </button>
        <button @click="activeTab = 'performance'" 
            :class="activeTab === 'performance' ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-slate-400 hover:text-slate-600'" 
            class="px-5 py-3 text-xs font-extrabold border-b-2 transition duration-200 cursor-pointer flex items-center gap-2 shrink-0">
            <i data-lucide="award" class="w-4 h-4"></i>
            Performa Anggota Tim
        </button>
    </div>

    {{-- TAB 1: AUDIT LOGS --}}
    <div x-show="activeTab === 'logs'" class="space-y-6" x-transition>
        {{-- Filter Card --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm">
            <form method="GET" action="{{ route('dashboard.audit-logs.index') }}" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
                    {{-- Search --}}
                    <div class="relative">
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Cari Aktivitas</label>
                        <div class="relative">
                            <input type="text" name="search" value="{{ request('search') }}" 
                                placeholder="Cari kata kunci..." 
                                class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 rounded-xl py-2.5 pl-9 pr-3 transition duration-200">
                            <i data-lucide="search" class="absolute left-3 top-3 w-4 h-4 text-slate-400"></i>
                        </div>
                    </div>

                    {{-- User Filter --}}
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Pengguna</label>
                        <select name="user_id" class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 rounded-xl py-2.5 px-3 transition duration-200">
                            <option value="">Semua Anggota</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                                    {{ $u->name }} ({{ $u->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Category Filter --}}
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Kategori</label>
                        <select name="category" class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 rounded-xl py-2.5 px-3 transition duration-200">
                            <option value="">Semua Kategori</option>
                            <option value="auth" {{ request('category') == 'auth' ? 'selected' : '' }}>Autentikasi</option>
                            <option value="inbox" {{ request('category') == 'inbox' ? 'selected' : '' }}>Inbox Chat</option>
                            <option value="crm" {{ request('category') == 'crm' ? 'selected' : '' }}>Leads CRM</option>
                            <option value="broadcast" {{ request('category') == 'broadcast' ? 'selected' : '' }}>Broadcast</option>
                            <option value="follow_up" {{ request('category') == 'follow_up' ? 'selected' : '' }}>AI Follow Up</option>
                            <option value="ai" {{ request('category') == 'ai' ? 'selected' : '' }}>Konfigurasi AI</option>
                            <option value="team" {{ request('category') == 'team' ? 'selected' : '' }}>Manajemen Tim</option>
                            <option value="billing" {{ request('category') == 'billing' ? 'selected' : '' }}>Billing & Pembayaran</option>
                        </select>
                    </div>

                    {{-- Start Date --}}
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Mulai Tanggal</label>
                        <input type="date" name="start_date" value="{{ request('start_date') }}" 
                            class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 rounded-xl py-2.5 px-3 transition duration-200">
                    </div>

                    {{-- End Date --}}
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Hingga Tanggal</label>
                        <input type="date" name="end_date" value="{{ request('end_date') }}" 
                            class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 rounded-xl py-2.5 px-3 transition duration-200">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-50 pt-4">
                    @if(request()->anyFilled(['search', 'user_id', 'category', 'start_date', 'end_date']))
                        <a href="{{ route('dashboard.audit-logs.index') }}" 
                            class="flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-extrabold rounded-xl transition duration-200">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            Reset Filter
                        </a>
                    @endif
                    <button type="submit" 
                        class="flex items-center gap-1.5 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold rounded-xl shadow-lg shadow-emerald-600/10 hover:shadow-emerald-600/20 transition duration-200">
                        <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                        Terapkan Filter
                    </button>
                </div>
            </form>
        </div>

        {{-- Log Table Card --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <i data-lucide="list" class="w-5 h-5 text-emerald-500"></i>
                    Aktivitas Terbaru
                </h3>
                <span class="text-xs text-slate-400 font-semibold bg-slate-50 px-3 py-1 rounded-xl">Total: {{ $logs->total() }} Log</span>
            </div>

            @if($logs->isEmpty())
                <div class="py-20 text-center">
                    <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400 border border-slate-100">
                        <i data-lucide="file-text" class="w-8 h-8 text-slate-400"></i>
                    </div>
                    <p class="text-sm font-bold text-slate-500">Tidak ada log aktivitas ditemukan</p>
                    <p class="text-xs text-slate-400 mt-1.5 max-w-sm mx-auto leading-relaxed">Coba ubah kriteria pencarian atau filter untuk menemukan aktivitas yang Anda cari.</p>
                </div>
            @else
                <div class="overflow-x-auto -mx-6 px-6">
                    <table class="w-full text-left border-collapse min-w-[900px]">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/50">
                                <th class="py-3 px-6 text-xs font-bold text-slate-400 uppercase tracking-wider">Waktu</th>
                                <th class="py-3 px-6 text-xs font-bold text-slate-400 uppercase tracking-wider">Pengguna</th>
                                <th class="py-3 px-6 text-xs font-bold text-slate-400 uppercase tracking-wider">Aktivitas</th>
                                <th class="py-3 px-6 text-xs font-bold text-slate-400 uppercase tracking-wider">Kategori</th>
                                <th class="py-3 px-6 text-xs font-bold text-slate-400 uppercase tracking-wider">IP & Device</th>
                                <th class="py-3 px-6 text-xs font-bold text-slate-400 uppercase tracking-wider text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($logs as $log)
                                <tr class="hover:bg-slate-50/30 transition duration-150">
                                    {{-- Waktu --}}
                                    <td class="py-4 px-6 whitespace-nowrap text-xs font-bold text-slate-500">
                                        <div class="flex flex-col">
                                            <span>{{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                                            <span class="text-[10px] text-slate-400 font-medium mt-0.5">{{ $log->created_at->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</span>
                                        </div>
                                    </td>

                                    {{-- User --}}
                                    <td class="py-4 px-6 whitespace-nowrap">
                                        <div class="flex items-center gap-2.5">
                                            <img src="{{ $log->user->avatar ?? 'https://www.gravatar.com/avatar/' . md5(strtolower(trim($log->user ? $log->user->email : 'system'))) . '?d=mp' }}"
                                                class="h-7 w-7 rounded-full border border-slate-200 object-cover shrink-0" alt="">
                                            <div class="flex flex-col">
                                                <span class="text-xs font-extrabold text-slate-700">{{ $log->user ? $log->user->name : 'Sistem Otomatis' }}</span>
                                                <span class="text-[10px] text-slate-400 font-bold">{{ $log->user ? $log->user->email : 'system@nexabot.id' }}</span>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Aktivitas --}}
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-2">
                                            @if(Str::contains(strtolower($log->activity), ['hapus', 'delete']))
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                            @elseif(Str::contains(strtolower($log->activity), ['ubah', 'update', 'edit', 'template']))
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                            @elseif(Str::contains(strtolower($log->activity), ['buat', 'tambah', 'kirim', 'create', 'aktif']))
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                            @else
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                            @endif
                                            <span class="text-xs font-bold text-slate-700 leading-snug">
                                                {{ $log->activity }}
                                            </span>
                                        </div>
                                    </td>

                                    {{-- Kategori --}}
                                    <td class="py-4 px-6 whitespace-nowrap">
                                        @php
                                            $catColor = match ($log->category) {
                                                'auth' => 'bg-blue-50 text-blue-700 border-blue-100',
                                                'inbox' => 'bg-indigo-50 text-indigo-700 border-indigo-100',
                                                'crm' => 'bg-violet-50 text-violet-700 border-violet-100',
                                                'broadcast' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                                                'follow_up' => 'bg-teal-50 text-teal-700 border-teal-100',
                                                'ai' => 'bg-amber-50 text-amber-700 border-amber-100',
                                                'team' => 'bg-rose-50 text-rose-700 border-rose-100',
                                                'billing' => 'bg-orange-50 text-orange-700 border-orange-100',
                                                default => 'bg-slate-50 text-slate-700 border-slate-100',
                                            };
                                            $catLabel = match ($log->category) {
                                                'auth' => 'Autentikasi',
                                                'inbox' => 'Inbox',
                                                'crm' => 'Leads CRM',
                                                'broadcast' => 'Broadcast',
                                                'follow_up' => 'AI Follow Up',
                                                'ai' => 'AI Settings',
                                                'team' => 'Anggota Tim',
                                                'billing' => 'Billing',
                                                default => $log->category,
                                            };
                                        @endphp
                                        <span class="inline-flex px-2.5 py-1 rounded-xl text-[10px] font-extrabold border {{ $catColor }}">
                                            {{ $catLabel }}
                                        </span>
                                    </td>

                                    {{-- IP & Device --}}
                                    <td class="py-4 px-6 whitespace-nowrap">
                                        <div class="flex flex-col text-[10px] text-slate-400 font-bold gap-0.5">
                                            <span class="flex items-center gap-1"><i data-lucide="globe" class="w-3 h-3 text-slate-400"></i> {{ $log->ip_address ?? 'N/A' }}</span>
                                            <span class="flex items-center gap-1 max-w-[150px] truncate" title="{{ $log->device ?? 'N/A' }}">
                                                <i data-lucide="monitor" class="w-3 h-3 text-slate-400"></i> {{ $log->device ? Str::limit($log->device, 20) : 'N/A' }}
                                            </span>
                                        </div>
                                    </td>

                                    {{-- Action Detail --}}
                                    <td class="py-4 px-6 whitespace-nowrap text-right">
                                        @if($log->detail)
                                            <button @click="selectedDetail = @js($log->detail)" 
                                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-[10px] font-extrabold text-slate-600 rounded-xl transition cursor-pointer">
                                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                                Detail Data
                                            </button>
                                        @else
                                            <span class="text-[10px] text-slate-350 font-bold italic">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Custom Pagination --}}
                @if($logs->hasPages())
                    <div class="mt-6 flex flex-col sm:flex-row justify-between items-center gap-4 pt-4 border-t border-slate-100">
                        <span class="text-xs text-slate-400 font-bold">
                            Menampilkan <span class="text-slate-700 font-extrabold">{{ $logs->firstItem() ?? 0 }}</span> - <span class="text-slate-700 font-extrabold">{{ $logs->lastItem() ?? 0 }}</span> dari <span class="text-slate-700 font-extrabold">{{ $logs->total() }}</span> data
                        </span>
                        
                        <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center gap-1.5">
                            {{-- Previous Page Link --}}
                            @if($logs->onFirstPage())
                                <span class="flex items-center justify-center w-8 h-8 rounded-xl border border-slate-100 text-slate-300 cursor-not-allowed">
                                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                                </span>
                            @else
                                <a href="{{ $logs->previousPageUrl() }}" 
                                   class="flex items-center justify-center w-8 h-8 rounded-xl border border-slate-100 bg-white text-slate-600 hover:bg-slate-50 hover:text-emerald-600 transition-all duration-200">
                                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                                </a>
                            @endif

                            {{-- Pagination Elements --}}
                            @foreach ($logs->getUrlRange(1, $logs->lastPage()) as $page => $url)
                                @if ($page == $logs->currentPage())
                                    <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-emerald-600 text-white text-xs font-extrabold shadow-md shadow-emerald-600/10">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $url }}" 
                                       class="flex items-center justify-center w-8 h-8 rounded-xl border border-slate-100 bg-white text-slate-600 text-xs font-bold hover:border-emerald-100 hover:bg-emerald-50/30 hover:text-emerald-600 transition-all duration-200">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach

                            {{-- Next Page Link --}}
                            @if($logs->hasMorePages())
                                <a href="{{ $logs->nextPageUrl() }}" 
                                   class="flex items-center justify-center w-8 h-8 rounded-xl border border-slate-100 bg-white text-slate-600 hover:bg-slate-50 hover:text-emerald-600 transition-all duration-200">
                                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                </a>
                            @else
                                <span class="flex items-center justify-center w-8 h-8 rounded-xl border border-slate-100 text-slate-300 cursor-not-allowed">
                                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                </span>
                            @endif
                        </nav>
                    </div>
                @else
                    <div class="mt-6 flex justify-between items-center pt-4 border-t border-slate-100">
                        <span class="text-xs text-slate-400 font-bold">
                            Menampilkan <span class="text-slate-700 font-extrabold">{{ $logs->firstItem() ?? 0 }}</span> - <span class="text-slate-700 font-extrabold">{{ $logs->lastItem() ?? 0 }}</span> dari <span class="text-slate-700 font-extrabold">{{ $logs->total() }}</span> data
                        </span>
                    </div>
                @endif
            @endif
        </div>
    </div>

    {{-- TAB 2: WORKSPACE ACTIVITY GRAPH & CHARTS --}}
    <div x-show="activeTab === 'activity'" class="space-y-6" x-transition>
        {{-- Activity Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-100 rounded-3xl p-5 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Total Log Terdaftar</span>
                    <h3 class="text-xl font-black text-slate-800 leading-none mt-1.5">{{ number_format($logs->total()) }}</h3>
                    <p class="text-[9px] text-slate-400 font-medium mt-1">Seluruh log terfilter</p>
                </div>
                <div class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl">
                    <i data-lucide="shield" class="w-5 h-5"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-100 rounded-3xl p-5 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Log Hari Ini</span>
                    <h3 class="text-xl font-black text-slate-800 leading-none mt-1.5">
                        {{ end($activityTrend) }}
                    </h3>
                    <p class="text-[9px] text-slate-400 font-medium mt-1">Aksi tercatat hari ini</p>
                </div>
                <div class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl">
                    <i data-lucide="zap" class="w-5 h-5"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-100 rounded-3xl p-5 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Kategori Dominan</span>
                    <h3 class="text-base font-black text-slate-800 leading-none mt-1.5 capitalize">
                        @php
                            arsort($categoryData);
                            $topCategory = key($categoryData) ?: 'N/A';
                            $topCategoryLabel = match ($topCategory) {
                                'auth' => 'Autentikasi',
                                'inbox' => 'Inbox Chat',
                                'crm' => 'Leads CRM',
                                'broadcast' => 'Broadcast',
                                'follow_up' => 'AI Follow Up',
                                'ai' => 'AI Settings',
                                'team' => 'Anggota Tim',
                                'billing' => 'Billing',
                                default => $topCategory,
                            };
                        @endphp
                        {{ $topCategoryLabel }}
                    </h3>
                    <p class="text-[9px] text-slate-400 font-medium mt-1">Aktivitas paling sering dilakukan</p>
                </div>
                <div class="p-3 bg-amber-50 text-amber-600 rounded-2xl">
                    <i data-lucide="trending-up" class="w-5 h-5"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-100 rounded-3xl p-5 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Staf Paling Aktif</span>
                    <h3 class="text-base font-black text-slate-800 leading-none mt-1.5 truncate max-w-[150px]">
                        @if($leaderboard->isNotEmpty() && $leaderboard->first()->user)
                            {{ $leaderboard->first()->user->name }}
                        @else
                            Owner
                        @endif
                    </h3>
                    <p class="text-[9px] text-slate-400 font-medium mt-1">Kontributor log terbanyak</p>
                </div>
                <div class="p-3 bg-rose-50 text-rose-600 rounded-2xl">
                    <i data-lucide="award" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        {{-- Visual Charts Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Line Chart: Tren Volume Aktivitas (2/3 Width) --}}
            <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm lg:col-span-2 space-y-6">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-850 flex items-center gap-2">
                        <i data-lucide="line-chart" class="w-4 h-4 text-emerald-600"></i>
                        Tren Volume Aktivitas (7 Hari Terakhir)
                    </h3>
                    <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Grafik volume audit log secara harian di workspace.</p>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="activityTrendChart"></canvas>
                </div>
            </div>

            {{-- Doughnut Chart: Sebaran Kategori (1/3 Width) --}}
            <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm space-y-6 flex flex-col justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-850 flex items-center gap-2">
                        <i data-lucide="pie-chart" class="w-4 h-4 text-emerald-600"></i>
                        Sebaran Kategori Aktivitas
                    </h3>
                    <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Persentase aktivitas per modul di workspace.</p>
                </div>
                <div class="relative h-48 w-full my-auto">
                    <canvas id="categoryDistributionChart"></canvas>
                </div>
                <div class="grid grid-cols-2 gap-2 text-[9px] font-bold text-slate-500 pt-2 border-t border-slate-50">
                    <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-blue-500"></span> Autentikasi</div>
                    <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-indigo-500"></span> Inbox Chat</div>
                    <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-violet-500"></span> Leads CRM</div>
                    <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Broadcast</div>
                    <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-teal-500"></span> AI Follow Up</div>
                    <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500"></span> AI Settings</div>
                    <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span> Anggota Tim</div>
                    <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-orange-500"></span> Billing</div>
                </div>
            </div>
        </div>

        {{-- Latest Summarized Log Feed --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2 mb-4">
                <i data-lucide="activity" class="w-5 h-5 text-emerald-500"></i>
                Ringkasan Aktivitas Terkini
            </h3>
            <div class="space-y-4">
                @foreach($logs->take(5) as $log)
                    <div class="flex items-start gap-3 p-3.5 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-2xl transition">
                        <img src="{{ $log->user->avatar ?? 'https://www.gravatar.com/avatar/' . md5(strtolower(trim($log->user ? $log->user->email : 'system'))) . '?d=mp' }}"
                            class="h-8 w-8 rounded-full border border-slate-200 object-cover shrink-0" alt="">
                        <div class="flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-slate-800">{{ $log->user ? $log->user->name : 'Sistem' }}</span>
                                <span class="text-[9px] text-slate-400 font-bold">{{ $log->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1 font-medium">{{ $log->activity }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- TAB 3: TEAM PERFORMANCE --}}
    <div x-show="activeTab === 'performance'" class="space-y-6" x-transition>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Leaderboard (1/3 Width) --}}
            <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm space-y-6 min-w-0">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-850 flex items-center gap-2">
                        <i data-lucide="award" class="w-4 h-4 text-amber-500"></i>
                        Leaderboard Kontribusi Anggota Tim
                    </h3>
                    <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Rangking anggota berdasarkan intensitas aktivitas di workspace.</p>
                </div>

                <div class="space-y-4">
                    @php $rank = 1; @endphp
                    @forelse($leaderboard as $lb)
                        <div class="flex items-center justify-between p-3 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-2xl transition gap-3 min-w-0">
                            <div class="flex items-center gap-3 min-w-0">
                                {{-- Rank circle --}}
                                <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-black shrink-0 
                                    {{ $rank === 1 ? 'bg-amber-50 text-amber-600 border border-amber-200' : ($rank === 2 ? 'bg-slate-100 text-slate-600 border border-slate-200' : 'bg-slate-50 text-slate-400') }}">
                                    {{ $rank++ }}
                                </div>
                                <img src="{{ $lb->user->avatar ?? 'https://www.gravatar.com/avatar/' . md5(strtolower(trim($lb->user->email))) . '?d=mp' }}"
                                    class="h-8 w-8 rounded-full border border-slate-200 object-cover shrink-0" alt="">
                                <div class="min-w-0">
                                    <h4 class="text-xs font-extrabold text-slate-800 truncate">{{ $lb->user->name }}</h4>
                                    <p class="text-[9px] text-slate-400 font-medium truncate" title="{{ $lb->user->email }}">{{ $lb->user->email }}</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 bg-emerald-50 border border-emerald-100 text-emerald-600 text-[10px] font-black rounded-lg shrink-0">
                                {{ $lb->total }} Aksi
                            </span>
                        </div>
                    @empty
                        <div class="py-12 text-center text-slate-400">
                            <i data-lucide="frown" class="w-8 h-8 mx-auto mb-2 text-slate-350"></i>
                            <p class="text-xs font-bold">Belum ada anggota tim terdaftar</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Breakdown Matrix (2/3 Width) --}}
            <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm lg:col-span-2 space-y-6 min-w-0">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-850 flex items-center gap-2">
                        <i data-lucide="grid" class="w-4 h-4 text-emerald-600"></i>
                        Sebaran Distribusi Tugas & Performa
                    </h3>
                    <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Analisis kontribusi masing-masing staf untuk setiap modul (Inbox, CRM, AI, dll).</p>
                </div>

                <div class="overflow-x-auto -mx-6 px-6">
                    <table class="w-full text-left border-collapse min-w-[700px]">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/50">
                                <th class="py-3 px-6 text-xs font-bold text-slate-400 uppercase tracking-wider">Nama Anggota</th>
                                <th class="py-3 px-3 text-xs font-bold text-slate-400 uppercase tracking-wider text-center">Auth</th>
                                <th class="py-3 px-3 text-xs font-bold text-slate-400 uppercase tracking-wider text-center">Inbox</th>
                                <th class="py-3 px-3 text-xs font-bold text-slate-400 uppercase tracking-wider text-center">CRM</th>
                                <th class="py-3 px-3 text-xs font-bold text-slate-400 uppercase tracking-wider text-center">Bcast</th>
                                <th class="py-3 px-3 text-xs font-bold text-slate-400 uppercase tracking-wider text-center">F/Up</th>
                                <th class="py-3 px-3 text-xs font-bold text-slate-400 uppercase tracking-wider text-center">AI</th>
                                <th class="py-3 px-3 text-xs font-bold text-slate-400 uppercase tracking-wider text-center">Team</th>
                                <th class="py-3 px-3 text-xs font-bold text-slate-400 uppercase tracking-wider text-center">Billing</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($userBreakdown as $uId => $uData)
                                <tr class="hover:bg-slate-50/30 transition duration-150">
                                    <td class="py-3 px-6 whitespace-nowrap">
                                        <div class="flex items-center gap-2.5">
                                            <img src="{{ $uData['avatar'] ?? 'https://www.gravatar.com/avatar/' . md5(strtolower(trim($uData['email']))) . '?d=mp' }}"
                                                class="h-7 w-7 rounded-full border border-slate-200 object-cover shrink-0" alt="">
                                            <div class="flex flex-col">
                                                <span class="text-xs font-extrabold text-slate-700">{{ $uData['name'] }}</span>
                                                <span class="text-[9px] text-slate-400 font-bold">Total: {{ $uData['total'] }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    @foreach(['auth', 'inbox', 'crm', 'broadcast', 'follow_up', 'ai', 'team', 'billing'] as $cat)
                                        <td class="py-3 px-3 text-center whitespace-nowrap">
                                            @if(($uData['breakdown'][$cat] ?? 0) > 0)
                                                <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 border border-emerald-100 text-emerald-600 min-w-[24px]">
                                                    {{ $uData['breakdown'][$cat] }}
                                                </span>
                                            @else
                                                <span class="text-slate-300 font-black text-xs">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Dropdown Filter for Specific User Logs --}}
        <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <i data-lucide="eye" class="w-5 h-5 text-emerald-500"></i>
                        Detail Riwayat Aktivitas Anggota Tertentu
                    </h3>
                    <p class="text-[10px] text-slate-450 font-semibold mt-0.5">Filter log untuk memantau detail historis per staf secara spesifik.</p>
                </div>
                <div class="w-full sm:w-64 shrink-0">
                    <select x-model="selectedMemberForLogs" class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 rounded-xl py-2.5 px-3 transition duration-200">
                        <option value="">-- Pilih Anggota Tim --</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Inline Filtered Logs View --}}
            <div class="border border-slate-100 rounded-2xl overflow-hidden">
                <div class="bg-slate-50/50 p-4 text-xs font-bold text-slate-400 border-b border-slate-100 flex items-center gap-2">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                    Daftar Log Terkait
                </div>
                <div class="p-4 max-h-[350px] overflow-y-auto space-y-3">
                    <template x-if="!selectedMemberForLogs">
                        <div class="py-12 text-center text-slate-400">
                            <i data-lucide="info" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                            <p class="text-xs font-semibold">Silakan pilih salah satu anggota tim di atas untuk melihat detail log aktivitasnya.</p>
                        </div>
                    </template>
                    <template x-if="selectedMemberForLogs">
                        <div class="space-y-3">
                            @php
                                // Pre-fetch logs for JS search helper
                                $userLogsMap = [];
                                foreach ($users as $u) {
                                    $userLogsMap[$u->id] = \App\Models\AuditLog::where('workspace_id', $workspace->id)
                                        ->where('user_id', $u->id)
                                        ->orderBy('created_at', 'desc')
                                        ->take(30)
                                        ->get()
                                        ->map(function($l) {
                                            return [
                                                'time' => $l->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB',
                                                'activity' => $l->activity,
                                                'category' => $l->category,
                                                'ip' => $l->ip_address ?? 'N/A'
                                            ];
                                        });
                                }
                            @endphp
                            <div x-data="{ logsMap: @js($userLogsMap) }">
                                <template x-if="!logsMap[selectedMemberForLogs] || logsMap[selectedMemberForLogs].length === 0">
                                    <div class="py-12 text-center text-slate-400">
                                        <i data-lucide="file-x" class="w-8 h-8 mx-auto mb-2 text-slate-350"></i>
                                        <p class="text-xs font-bold">Anggota tim belum memiliki aktivitas yang tercatat</p>
                                    </div>
                                </template>
                                <template x-if="logsMap[selectedMemberForLogs] && logsMap[selectedMemberForLogs].length > 0">
                                    <div class="space-y-2">
                                        <template x-for="item in logsMap[selectedMemberForLogs]">
                                            <div class="p-3 bg-slate-50/50 hover:bg-slate-50 border border-slate-100 rounded-xl transition flex justify-between items-center gap-4">
                                                <div>
                                                    <p class="text-xs font-bold text-slate-700" x-text="item.activity"></p>
                                                    <div class="flex items-center gap-3 mt-1.5 text-[9px] text-slate-400 font-bold">
                                                        <span x-text="item.time"></span>
                                                        <span class="flex items-center gap-0.5"><i data-lucide="globe" class="w-2.5 h-2.5"></i> <span x-text="item.ip"></span></span>
                                                    </div>
                                                </div>
                                                <span class="px-2 py-0.5 rounded-lg text-[9px] font-extrabold bg-emerald-50 border border-emerald-100 text-emerald-600 capitalize" x-text="item.category"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- Detail Modal --}}
    <div x-show="selectedDetail" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-lg overflow-hidden flex flex-col"
            @click.outside="selectedDetail = null"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 scale-95 translate-y-4"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-4">
            
            {{-- Modal Header --}}
            <div class="p-5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="database" class="w-5 h-5 text-emerald-600"></i>
                    <h3 class="text-sm font-black text-slate-800">Detail Parameter Metadata</h3>
                </div>
                <button @click="selectedDetail = null" class="p-1 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-6 flex-1 overflow-y-auto max-h-[400px]">
                <pre class="text-xs font-mono bg-slate-900 text-slate-100 p-4 rounded-2xl overflow-x-auto whitespace-pre-wrap leading-relaxed shadow-inner" x-text="selectedDetail"></pre>
            </div>

            {{-- Modal Footer --}}
            <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex justify-end">
                <button @click="selectedDetail = null" class="px-5 py-2.5 bg-slate-800 hover:bg-slate-950 text-white rounded-xl text-xs font-bold transition cursor-pointer">
                    Tutup Detail
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Load Chart.js --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- 1. Line Chart: Trend Volume Aktivitas ---
        const ctxTrend = document.getElementById('activityTrendChart').getContext('2d');
        const trendGradient = ctxTrend.createLinearGradient(0, 0, 0, 250);
        trendGradient.addColorStop(0, 'rgba(5, 150, 105, 0.25)');
        trendGradient.addColorStop(1, 'rgba(5, 150, 105, 0)');

        new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: {!! json_encode($activityTrendLabels) !!},
                datasets: [{
                    label: 'Volume Aktivitas',
                    data: {!! json_encode($activityTrend) !!},
                    borderColor: '#059669',
                    borderWidth: 3,
                    backgroundColor: trendGradient,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#059669',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 12,
                        cornerRadius: 12,
                        displayColors: false,
                        callbacks: {
                            label: function(context) { return ` ${context.parsed.y} Aksi`; }
                        }
                    }
                },
                scales: {
                    y: {
                        grid: { color: '#f1f5f9', drawBorder: false },
                        ticks: {
                            color: '#94a3b8',
                            font: { size: 9, weight: '600' },
                            stepSize: 5
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: '#94a3b8',
                            font: { size: 9, weight: '600' }
                        }
                    }
                }
            }
        });

        // --- 2. Doughnut Chart: Sebaran Kategori ---
        const ctxCategory = document.getElementById('categoryDistributionChart').getContext('2d');
        new Chart(ctxCategory, {
            type: 'doughnut',
            data: {
                labels: ['Autentikasi', 'Inbox', 'Leads CRM', 'Broadcast', 'AI Follow Up', 'AI Settings', 'Anggota Tim', 'Billing'],
                datasets: [{
                    data: [
                        {{ $categoryData['auth'] }},
                        {{ $categoryData['inbox'] }},
                        {{ $categoryData['crm'] }},
                        {{ $categoryData['broadcast'] }},
                        {{ $categoryData['follow_up'] }},
                        {{ $categoryData['ai'] }},
                        {{ $categoryData['team'] }},
                        {{ $categoryData['billing'] }}
                    ],
                    backgroundColor: [
                        '#3b82f6', // auth
                        '#6366f1', // inbox
                        '#8b5cf6', // crm
                        '#10b981', // broadcast
                        '#14b8a6', // follow_up
                        '#f59e0b', // ai
                        '#f43f5e', // team
                        '#f97316'  // billing
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 10,
                        cornerRadius: 12,
                        callbacks: {
                            label: function(context) { return ` ${context.label}: ${context.parsed} Aksi`; }
                        }
                    }
                },
                cutout: '65%'
            }
        });
    });
</script>
@endsection
