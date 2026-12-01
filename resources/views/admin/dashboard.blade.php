@extends('layouts.admin')

@section('title', 'Admin Dashboard')

@section('content')
@php
    $totalClients  = (int) ($stats['total_clients'] ?? 0);
    $activeClients = (int) ($stats['active_clients'] ?? 0);
    $activeRatio   = $totalClients > 0 ? round($activeClients / $totalClients * 100, 1) : null;

    $cardBase = 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-5 shadow-sm hover:shadow-md transition duration-200 min-w-0 flex flex-col justify-between';
    $label    = 'text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider leading-snug';
    $icon     = 'shrink-0 w-8 h-8 rounded-xl flex items-center justify-center';
    $sectionCard = 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-6 shadow-sm';
    $sectionTitle = '!text-sm !font-extrabold text-slate-800 dark:text-white uppercase tracking-wider';
@endphp

<div class="space-y-6 animate-fadeIn max-w-7xl mx-auto">

    {{-- Header --}}
    <div>
        <h1 class="!text-2xl !font-extrabold tracking-tight text-slate-900 dark:text-white">Pusat Kendali NexaBot</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ikhtisar data platform saat ini.</p>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5 gap-4">

        <div class="{{ $cardBase }}">
            <div class="flex items-center justify-between gap-3">
                <p class="{{ $label }}">Total Client</p>
                <span class="{{ $icon }} bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><i data-lucide="users" class="w-4 h-4"></i></span>
            </div>
            <h3 class="!text-2xl !font-black text-slate-950 dark:text-white mt-3 leading-none tabular-nums">{{ number_format($totalClients) }}</h3>
            <p class="text-[11px] text-slate-400 mt-2 font-semibold">Semua akun terdaftar</p>
        </div>

        <div class="{{ $cardBase }}">
            <div class="flex items-center justify-between gap-3">
                <p class="{{ $label }}">Client Aktif</p>
                <span class="{{ $icon }} bg-sky-500/10 text-sky-600 dark:text-sky-400"><i data-lucide="user-check" class="w-4 h-4"></i></span>
            </div>
            <h3 class="!text-2xl !font-black text-slate-950 dark:text-white mt-3 leading-none tabular-nums">{{ number_format($activeClients) }}</h3>
            <p class="text-[11px] text-slate-400 mt-2 font-semibold">
                @if(!is_null($activeRatio))
                    Rasio keaktifan <span class="text-sky-600 dark:text-sky-400 font-bold">{{ $activeRatio }}%</span>
                @else
                    Belum ada data
                @endif
            </p>
        </div>

        <div class="{{ $cardBase }} col-span-2 md:col-span-1">
            <div class="flex items-center justify-between gap-3">
                <p class="{{ $label }}">Pendapatan 30 Hari</p>
                <span class="{{ $icon }} bg-indigo-500/10 text-indigo-600 dark:text-indigo-400"><i data-lucide="wallet" class="w-4 h-4"></i></span>
            </div>
            <h3 class="!text-xl !font-black text-slate-950 dark:text-white mt-3 leading-none whitespace-nowrap tabular-nums">Rp {{ number_format($stats['revenue_monthly'] ?? 0, 0, ',', '.') }}</h3>
            <p class="text-[11px] text-slate-400 mt-2 font-semibold">
                @if(!is_null($stats['revenue_growth'] ?? null))
                    <span class="{{ $stats['revenue_growth'] >= 0 ? 'text-emerald-500' : 'text-rose-500' }}">{{ $stats['revenue_growth'] >= 0 ? '+' : '' }}{{ $stats['revenue_growth'] }}%</span> vs periode lalu
                @else
                    Dari transaksi disetujui
                @endif
            </p>
        </div>

        <div class="{{ $cardBase }}">
            <div class="flex items-center justify-between gap-3">
                <p class="{{ $label }}">Langganan Aktif</p>
                <span class="{{ $icon }} bg-amber-500/10 text-amber-600 dark:text-amber-400"><i data-lucide="credit-card" class="w-4 h-4"></i></span>
            </div>
            <h3 class="!text-2xl !font-black text-slate-950 dark:text-white mt-3 leading-none tabular-nums">{{ number_format($stats['active_subscriptions'] ?? 0) }}</h3>
            <p class="text-[11px] text-slate-400 mt-2 font-semibold">Belum kedaluwarsa</p>
        </div>

        <div class="{{ $cardBase }}">
            <div class="flex items-center justify-between gap-3">
                <p class="{{ $label }}">Total Request AI</p>
                <span class="{{ $icon }} bg-purple-500/10 text-purple-600 dark:text-purple-400"><i data-lucide="sparkles" class="w-4 h-4"></i></span>
            </div>
            <h3 class="!text-2xl !font-black text-slate-950 dark:text-white mt-3 leading-none tabular-nums">{{ number_format($stats['ai_chats_total'] ?? 0) }}</h3>
            <p class="text-[11px] text-slate-400 mt-2 font-semibold">
                <span class="text-purple-500 font-bold">+{{ number_format($stats['ai_chats_today'] ?? 0) }}</span> hari ini
            </p>
        </div>
    </div>

    {{-- AI + Antrean --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        <div class="{{ $sectionCard }}">
            <div class="flex items-center gap-2 mb-5">
                <i data-lucide="brain" class="w-5 h-5 text-indigo-500"></i>
                <h2 class="{{ $sectionTitle }}">Ringkasan AI</h2>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-xl">
                    <p class="text-[11px] font-bold text-slate-400 uppercase">Request Vision</p>
                    <h4 id="ai-vision-requests" class="!text-xl !font-black text-slate-800 dark:text-white mt-1 tabular-nums">{{ number_format($aiOverview['vision_requests'] ?? 0) }}</h4>
                    <span class="text-[10px] text-slate-400">Analisis gambar</span>
                </div>
                <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-xl">
                    <p class="text-[11px] font-bold text-slate-400 uppercase">Request OCR</p>
                    <h4 id="ai-ocr-requests" class="!text-xl !font-black text-slate-800 dark:text-white mt-1 tabular-nums">{{ number_format($aiOverview['ocr_requests'] ?? 0) }}</h4>
                    <span class="text-[10px] text-slate-400">Ekstraksi teks</span>
                </div>
                <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-xl">
                    <p class="text-[11px] font-bold text-slate-400 uppercase">Rata-rata Respon</p>
                    <h4 id="ai-avg-response" class="!text-xl !font-black text-slate-800 dark:text-white mt-1 tabular-nums">{{ $aiOverview['avg_response_time'] ?? 0 }}s</h4>
                    <span class="text-[10px] text-slate-400">Dari log pemakaian</span>
                </div>
                <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-xl">
                    <p class="text-[11px] font-bold text-slate-400 uppercase">Antrean Aktif</p>
                    <h4 id="ai-queue-count" class="!text-xl !font-black text-slate-800 dark:text-white mt-1 tabular-nums">{{ $aiOverview['queue_count'] ?? 0 }}</h4>
                    <span class="text-[10px] text-slate-400">Pesan dalam antrean</span>
                </div>
            </div>
        </div>

        <div class="{{ $sectionCard }}">
            <div class="flex items-center gap-2 mb-5">
                <i data-lucide="clipboard-list" class="w-5 h-5 text-amber-500"></i>
                <h2 class="{{ $sectionTitle }}">Antrean Operasional</h2>
            </div>
            <div class="space-y-3">
                <a href="{{ route('admin.billing.index') }}" class="flex items-center justify-between p-3.5 border border-slate-100 dark:border-slate-800 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        <span class="text-sm font-semibold text-slate-700 dark:text-slate-300">Verifikasi Pembayaran</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
                </a>
                
                <div class="flex items-center justify-between p-3.5 border border-slate-100 dark:border-slate-800 rounded-xl">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="text-sm font-semibold text-slate-700 dark:text-slate-300">Artikel Knowledge Base</span>
                    </div>
                    <span id="admin-kb-articles" class="px-2.5 py-0.5 bg-emerald-500/10 text-emerald-600 text-xs font-bold rounded-full">{{ $stats['kb_articles'] ?? 0 }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Aksi cepat + Aktivitas --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        <div class="{{ $sectionCard }} xl:col-span-1">
            <div class="flex items-center gap-2 mb-5">
                <i data-lucide="zap" class="w-5 h-5 text-emerald-500"></i>
                <h2 class="{{ $sectionTitle }}">Aksi Cepat</h2>
            </div>
            <div class="space-y-3">
                <a href="{{ route('admin.billing.index') }}" class="flex items-center gap-3 p-3.5 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-100 dark:border-slate-800 rounded-xl transition">
                    <span class="shrink-0 w-9 h-9 rounded-xl bg-indigo-500/10 flex items-center justify-center text-indigo-600"><i data-lucide="receipt" class="w-4 h-4"></i></span>
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-slate-800 dark:text-white">Verifikasi Pembayaran</p>
                        <p class="text-[11px] text-slate-400">Cek bukti transfer yang masuk</p>
                    </div>
                </a>
                <a href="{{ route('admin.clients') }}" class="flex items-center gap-3 p-3.5 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-100 dark:border-slate-800 rounded-xl transition">
                    <span class="shrink-0 w-9 h-9 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600"><i data-lucide="user-plus" class="w-4 h-4"></i></span>
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-slate-800 dark:text-white">Kelola Client</p>
                        <p class="text-[11px] text-slate-400">Daftar dan tambah client</p>
                    </div>
                </a>
                <a href="{{ route('admin.blog.create') }}" class="flex items-center gap-3 p-3.5 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-100 dark:border-slate-800 rounded-xl transition">
                    <span class="shrink-0 w-9 h-9 rounded-xl bg-sky-500/10 flex items-center justify-center text-sky-600"><i data-lucide="file-plus-2" class="w-4 h-4"></i></span>
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-slate-800 dark:text-white">Tambah Blog</p>
                        <p class="text-[11px] text-slate-400">Tulis artikel baru</p>
                    </div>
                </a>
            </div>
        </div>

        <div class="{{ $sectionCard }} xl:col-span-2">
            <div class="flex items-center gap-2 mb-5">
                <i data-lucide="history" class="w-5 h-5 text-emerald-500"></i>
                <h2 class="{{ $sectionTitle }}">Aktivitas Platform Terbaru</h2>
            </div>

            @if(empty($recentActivities) || count($recentActivities) === 0)
                <p class="text-sm text-slate-400 py-6 text-center">Belum ada aktivitas.</p>
            @else
                <ul class="space-y-4">
                    @foreach($recentActivities as $activity)
                        <li class="flex items-start gap-3">
                            <span class="shrink-0 w-9 h-9 rounded-xl flex items-center justify-center border border-slate-100 dark:border-slate-800 {{ $activity['color'] }}">
                                <i data-lucide="{{ $activity['icon'] }}" class="w-4 h-4"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm text-slate-700 dark:text-slate-300 leading-snug break-words">{{ $activity['description'] }}</p>
                                <span class="text-[11px] text-slate-400 font-semibold">{{ $activity['time'] }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const refreshAdminDashboard = async () => {
        if (document.hidden) return;
        try {
            const res = await fetch('{{ route("admin.index", ["ajax" => 1]) }}', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data.aiOverview) {
                const v = document.getElementById('ai-vision-requests');
                const o = document.getElementById('ai-ocr-requests');
                const r = document.getElementById('ai-avg-response');
                const q = document.getElementById('ai-queue-count');
                if (v) v.textContent = Number(data.aiOverview.vision_requests || 0).toLocaleString('en-US');
                if (o) o.textContent = Number(data.aiOverview.ocr_requests || 0).toLocaleString('en-US');
                if (r) r.textContent = (data.aiOverview.avg_response_time ?? 0) + 's';
                if (q) q.textContent = data.aiOverview.queue_count ?? 0;
            }
            if (data.stats) {
                const kb = document.getElementById('admin-kb-articles');
                if (kb) kb.textContent = data.stats.kb_articles ?? 0;
            }
        } catch (e) {}
    };
    setInterval(refreshAdminDashboard, 5000);
});
</script>
@endsection