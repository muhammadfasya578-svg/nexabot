@extends('layouts.client')

@section('title', 'Client Dashboard')
@section('page_title', 'Dashboard Overview')

@section('content')
<div class="space-y-6">

    {{-- Welcome header & Current Subscription Status --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 glass-panel p-6 rounded-3xl flex flex-col justify-between">
            <div>
                <h3 class="text-xl font-extrabold text-slate-900 dark:text-white">Selamat Datang Kembali, {{ $client->owner_name }}!</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pantau penggunaan platform NexaBot AI Anda secara real-time dari panel ini.</p>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mt-6">
                <div class="p-4 bg-emerald-500/10 dark:bg-emerald-500/5 rounded-2xl border border-emerald-500/20">
                    <span class="text-[10px] uppercase font-bold tracking-wider text-emerald-600 dark:text-emerald-450 block">Paket Aktif</span>
                    <span class="text-lg font-extrabold text-slate-950 dark:text-white block mt-1">
                        {{ $subscription && $subscription->package ? $subscription->package->name : 'No Active Plan' }}
                    </span>
                </div>
                <div class="p-4 bg-amber-500/10 dark:bg-amber-500/5 rounded-2xl border border-amber-500/20">
                    <span class="text-[10px] uppercase font-bold tracking-wider text-amber-600 dark:text-amber-450 block">Masa Berlaku</span>
                    <span class="text-xs font-extrabold text-slate-950 dark:text-white block mt-2">
                        @if($subscription && $subscription->expired_at)
                            {{ $subscription->expired_at->format('d M Y H:i') }}
                        @else
                            N/A
                        @endif
                    </span>
                </div>
            </div>
        </div>

        {{-- Quick Actions --}}
        <div class="glass-panel p-6 rounded-3xl flex flex-col justify-between">
            <div>
                <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Tindakan Cepat</h4>
                <div class="grid grid-cols-2 gap-3">
                    <a href="{{ route('client.subscription') }}" class="p-3 bg-slate-100 dark:bg-slate-800 rounded-2xl hover:bg-emerald-50 dark:hover:bg-emerald-950/20 hover:text-emerald-600 dark:hover:text-emerald-400 border border-slate-200/55 dark:border-slate-700/60 transition text-center flex flex-col items-center justify-center gap-1.5">
                        <i data-lucide="zap" class="w-5 h-5 text-emerald-500"></i>
                        <span class="text-[10px] font-bold">Upgrade Paket</span>
                    </a>
                    <a href="{{ route('client.billing') }}" class="p-3 bg-slate-100 dark:bg-slate-800 rounded-2xl hover:bg-emerald-50 dark:hover:bg-emerald-950/20 hover:text-emerald-600 dark:hover:text-emerald-400 border border-slate-200/55 dark:border-slate-700/60 transition text-center flex flex-col items-center justify-center gap-1.5">
                        <i data-lucide="wallet" class="w-5 h-5 text-emerald-500"></i>
                        <span class="text-[10px] font-bold">Bayar Invoice</span>
                    </a>
                    <a href="https://wa.me/628132024295" target="_blank" class="p-3 bg-slate-100 dark:bg-slate-800 rounded-2xl hover:bg-emerald-50 dark:hover:bg-emerald-950/20 hover:text-emerald-600 dark:hover:text-emerald-400 border border-slate-200/55 dark:border-slate-700/60 transition text-center flex flex-col items-center justify-center gap-1.5">
                        <i data-lucide="help-circle" class="w-5 h-5 text-emerald-500"></i>
                        <span class="text-[10px] font-bold">Hubungi Support</span>
                    </a>
                    <a href="{{ route('client.support') }}" class="p-3 bg-slate-100 dark:bg-slate-800 rounded-2xl hover:bg-emerald-50 dark:hover:bg-emerald-950/20 hover:text-emerald-600 dark:hover:text-emerald-400 border border-slate-200/55 dark:border-slate-700/60 transition text-center flex flex-col items-center justify-center gap-1.5">
                        <i data-lucide="file-text" class="w-5 h-5 text-emerald-500"></i>
                        <span class="text-[10px] font-bold">Dokumentasi</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Usage Widgets Section --}}
    <div>
        <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Statistik Penggunaan Limit</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-5">
            
            {{-- WhatsApp Device --}}
            <div class="glass-card p-5 rounded-2xl flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 bg-emerald-500/10 dark:bg-emerald-500/5 rounded-xl">
                        <i data-lucide="message-square" class="w-4 h-4 text-emerald-500"></i>
                    </span>
                    <span class="text-[11px] font-extrabold text-slate-400">{{ $deviceCount }} / {{ $maxDevices }}</span>
                </div>
                <div class="mt-4">
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 block">WhatsApp Devices</span>
                    <div class="w-full bg-slate-200 dark:bg-slate-750 h-1.5 rounded-full mt-2 overflow-hidden">
                        <div class="bg-emerald-500 h-full rounded-full" style="width: {{ min(100, ($deviceCount / $maxDevices) * 100) }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Users --}}
            <div class="glass-card p-5 rounded-2xl flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 bg-emerald-500/10 dark:bg-emerald-500/5 rounded-xl">
                        <i data-lucide="users" class="w-4 h-4 text-emerald-500"></i>
                    </span>
                    <span class="text-[11px] font-extrabold text-slate-400">{{ $userCount }} / {{ $maxUsers }}</span>
                </div>
                <div class="mt-4">
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 block">Anggota Tim</span>
                    <div class="w-full bg-slate-200 dark:bg-slate-750 h-1.5 rounded-full mt-2 overflow-hidden">
                        <div class="bg-emerald-500 h-full rounded-full" style="width: {{ min(100, ($userCount / $maxUsers) * 100) }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Storage Usage --}}
            <div class="glass-card p-5 rounded-2xl flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 bg-emerald-500/10 dark:bg-emerald-500/5 rounded-xl">
                        <i data-lucide="database" class="w-4 h-4 text-emerald-500"></i>
                    </span>
                    <span class="text-[11px] font-extrabold text-slate-400">{{ $storageUsageMb }} MB / {{ $maxStorage }} MB</span>
                </div>
                <div class="mt-4">
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 block">Penyimpanan Media</span>
                    <div class="w-full bg-slate-200 dark:bg-slate-750 h-1.5 rounded-full mt-2 overflow-hidden">
                        <div class="bg-emerald-500 h-full rounded-full" style="width: {{ min(100, ($storageUsageMb / $maxStorage) * 100) }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Knowledge Base --}}
            <div class="glass-card p-5 rounded-2xl flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 bg-emerald-500/10 dark:bg-emerald-500/5 rounded-xl">
                        <i data-lucide="brain" class="w-4 h-4 text-emerald-500"></i>
                    </span>
                    <span class="text-[11px] font-extrabold text-slate-400">{{ $kbCount }} / {{ $maxKb }}</span>
                </div>
                <div class="mt-4">
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 block">Knowledge Base</span>
                    <div class="w-full bg-slate-200 dark:bg-slate-750 h-1.5 rounded-full mt-2 overflow-hidden">
                        <div class="bg-emerald-500 h-full rounded-full" style="width: {{ min(100, ($kbCount / $maxKb) * 100) }}%"></div>
                    </div>
                </div>
            </div>

            {{-- AI Request Usage --}}
            <div class="glass-card p-5 rounded-2xl flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 bg-emerald-500/10 dark:bg-emerald-500/5 rounded-xl">
                        <i data-lucide="cpu" class="w-4 h-4 text-emerald-500"></i>
                    </span>
                    <span class="text-[11px] font-extrabold text-slate-400">{{ $aiCount }} / {{ $maxAi }}</span>
                </div>
                <div class="mt-4">
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 block">AI Requests</span>
                    <div class="w-full bg-slate-200 dark:bg-slate-750 h-1.5 rounded-full mt-2 overflow-hidden">
                        <div class="bg-emerald-500 h-full rounded-full" style="width: {{ min(100, ($aiCount / $maxAi) * 100) }}%"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- Monthly Usage Detail & Recent Invoices --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- Monthly limit detail --}}
        <div class="glass-panel p-6 rounded-3xl flex flex-col justify-between">
            <div>
                <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-2">Penggunaan Bulanan</h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-6">Jumlah pesan outbound yang dikirimkan oleh chatbot Anda bulan ini.</p>
                
                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between text-xs font-bold mb-1.5">
                            <span class="text-slate-500 dark:text-slate-400">Pesan Terkirim</span>
                            <span class="text-slate-800 dark:text-white">{{ number_format($monthlyUsage) }} / {{ number_format($maxAi) }}</span>
                        </div>
                        <div class="w-full bg-slate-200 dark:bg-slate-800 h-2 rounded-full overflow-hidden">
                            <div class="bg-emerald-500 h-full rounded-full" style="width: {{ min(100, $maxAi > 0 ? ($monthlyUsage / $maxAi) * 100 : 0) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                <span class="text-[10px] text-slate-400 dark:text-slate-500 font-medium">Batas penggunaan akan di-reset otomatis pada awal bulan berikutnya.</span>
            </div>
        </div>

        {{-- Recent Invoices --}}
        <div class="lg:col-span-2 glass-panel p-6 rounded-3xl">
            <div class="flex items-center justify-between mb-4">
                <h4 class="text-sm font-bold text-slate-900 dark:text-white">Tagihan Terakhir</h4>
                <a href="{{ route('client.billing') }}" class="text-xs font-bold text-emerald-600 dark:text-emerald-450 hover:underline">Lihat Semua</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 dark:border-slate-800 text-slate-400">
                            <th class="py-3 font-bold">Nomor Invoice</th>
                            <th class="py-3 font-bold">Tanggal</th>
                            <th class="py-3 font-bold">Total</th>
                            <th class="py-3 font-bold text-center">Status</th>
                            <th class="py-3 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $inv)
                            <tr class="border-b border-slate-50 dark:border-slate-850 hover:bg-slate-50/50 dark:hover:bg-slate-850/30 transition">
                                <td class="py-3 font-extrabold text-slate-950 dark:text-white">#{{ $inv->invoice_number }}</td>
                                <td class="py-3 text-slate-500">{{ $inv->created_at->format('d M Y') }}</td>
                                <td class="py-3 font-bold">Rp {{ number_format($inv->total, 0, ',', '.') }}</td>
                                <td class="py-3 text-center">
                                    @if($inv->status === 'Paid')
                                        <span class="px-2.5 py-1 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 rounded-full font-bold text-[10px]">Lunas</span>
                                    @else
                                        <span class="px-2.5 py-1 bg-amber-500/10 text-amber-600 dark:text-amber-400 rounded-full font-bold text-[10px]">Menunggu</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('client.billing.invoice', $inv) }}" target="_blank" class="p-1 text-slate-400 hover:text-emerald-500 transition">
                                        <i data-lucide="eye" class="w-4 h-4 inline-block"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400 dark:text-slate-500 font-medium">Belum ada data tagihan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>
@endsection
