@extends('layouts.admin')

@section('title', 'Detail Client: ' . $client->company_name)

@section('content')
<div class="space-y-6 animate-fadeIn" x-data="{ activeTab: 'overview', showSuspendModal: false }">

    {{-- Breadcrumb / Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.clients') }}" class="inline-flex items-center justify-center p-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-900 transition">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </a>
            <div>
                <h1 class="!text-2xl !font-extrabold tracking-tight text-slate-900 dark:text-white !mb-0.5">{{ $client->company_name }}</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Owner: {{ $client->owner_name }} &bull; Terdaftar sejak {{ $client->created_at->format('Y-m-d') }}</p>
            </div>
        </div>
        
        <div class="flex items-center gap-2 shrink-0">
            @can('client.edit')
                <a href="{{ route('admin.clients.edit', $client) }}" class="inline-flex items-center gap-1.5 px-4 py-2 border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl text-xs font-bold transition cursor-pointer">
                    <i data-lucide="edit" class="w-3.5 h-3.5"></i>
                    <span>Edit Client</span>
                </a>
            @endcan

            @if($client->status === 'suspended')
                @can('client.activate')
                    <form action="{{ route('admin.clients.activate', $client) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-emerald px-4 py-2 rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
                            Aktifkan Akun
                        </button>
                    </form>
                @endcan
            @else
                @can('client.suspend')
                    <button type="button" @click="showSuspendModal = true" style="background-color:#e11d48;color:#ffffff;" class="px-4 py-2 hover:opacity-90 rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
                        Suspend
                    </button>
                @endcan
            @endif
        </div>
    </div>

    {{-- Session Alerts --}}
    @if(session('success'))
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 dark:bg-emerald-950/20 dark:border-emerald-900/50 p-4 text-xs font-bold text-emerald-700 dark:text-emerald-400 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    @if(!empty($hasDuplicateEmailUsers))
        <div class="rounded-2xl border border-amber-200 bg-amber-50 dark:bg-amber-950/20 dark:border-amber-900/50 p-4 text-xs font-bold text-amber-800 dark:text-amber-300 shadow-sm">
            Peringatan: Ditemukan {{ $duplicateEmailUsersCount }} akun User dengan email {{ $client->email }}. Pencocokan menggunakan user pertama; harap verifikasi data user terkait.
        </div>
    @endif

    {{-- Quick Profile Card --}}
    <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm">
        <div class="flex flex-col md:flex-row items-center gap-6">
            <div class="w-20 h-20 rounded-3xl bg-slate-50 dark:bg-slate-950/50 border border-slate-100 dark:border-slate-800 flex items-center justify-center overflow-hidden">
                @if($client->company_logo)
                    <img src="{{ asset('storage/' . $client->company_logo) }}" alt="Logo" class="w-full h-full object-contain p-2">
                @else
                    <span class="text-slate-400 dark:text-slate-505 text-2xl font-extrabold uppercase">{{ substr($client->company_name, 0, 2) }}</span>
                @endif
            </div>

            <div class="flex-1 text-center md:text-left space-y-2">
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-2">
                    <span class="text-lg font-extrabold text-slate-800 dark:text-slate-200">{{ $client->company_name }}</span>
                    @php
                        $statusColors = [
                            'active' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-450',
                            'inactive' => 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400',
                            'trial' => 'bg-blue-500/10 text-blue-600 dark:text-blue-450',
                            'suspended' => 'bg-rose-500/10 text-rose-600 dark:text-rose-450',
                            'expired' => 'bg-amber-500/10 text-amber-600 dark:text-amber-450',
                        ];
                    @endphp
                    <span class="px-2 py-0.5 text-[9px] font-extrabold rounded-full uppercase {{ $statusColors[$client->status] ?? $statusColors['trial'] }}">
                        {{ $client->status }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400 font-semibold">
                    <div class="flex items-center gap-1"><i data-lucide="mail" class="w-3.5 h-3.5 text-slate-400"></i> {{ $client->email }}</div>
                    <div class="flex items-center gap-1"><i data-lucide="phone" class="w-3.5 h-3.5 text-slate-400"></i> {{ $client->phone }}</div>
                    @if($client->website)
                        <div class="flex items-center gap-1"><i data-lucide="globe" class="w-3.5 h-3.5 text-slate-400"></i> <a href="{{ $client->website }}" target="_blank" class="hover:underline">{{ $client->website }}</a></div>
                    @endif
                </div>
            </div>
            
            <div class="flex items-center gap-6 border-t md:border-t-0 md:border-l border-slate-100 dark:border-slate-800 pt-4 md:pt-0 pl-0 md:pl-6 w-full md:w-auto justify-around">
                <div class="text-center">
                    <div class="text-[10px] text-slate-400 dark:text-slate-500 font-extrabold uppercase">WhatsApp Device</div>
                    <div class="text-xl font-extrabold text-slate-850 dark:text-white mt-1">{{ $devices->count() }}</div>
                </div>
                <div class="text-center">
                    <div class="text-[10px] text-slate-400 dark:text-slate-500 font-extrabold uppercase">Knowledge Base</div>
                    <div class="text-xl font-extrabold text-slate-850 dark:text-white mt-1">{{ $knowledgeBases->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    @php
        $tabs = [
            'overview' => ['label' => 'Overview', 'icon' => 'layout-dashboard'],
            'subscription' => ['label' => 'Subscription', 'icon' => 'package'],
            'billing' => ['label' => 'Billing', 'icon' => 'receipt'],
            'whatsapp' => ['label' => 'WhatsApp Device', 'icon' => 'smartphone'],
            'knowledge' => ['label' => 'Knowledge Base', 'icon' => 'book-open'],
            'ai' => ['label' => 'AI Setting', 'icon' => 'bot'],
            'user' => ['label' => 'User', 'icon' => 'users'],
            'activity' => ['label' => 'Activity', 'icon' => 'activity'],
        ];
    @endphp
    <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-2 shadow-sm flex flex-wrap items-center gap-2">
        @foreach($tabs as $key => $tab)
            <button type="button" @click="activeTab = '{{ $key }}'"
                    :class="activeTab === '{{ $key }}' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900'"
                    :style="activeTab === '{{ $key }}' ? 'background-color: #059669; color: #ffffff;' : ''"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold tracking-wide transition cursor-pointer whitespace-nowrap border-0">
                <i data-lucide="{{ $tab['icon'] }}" class="w-3.5 h-3.5"></i>
                <span>{{ $tab['label'] }}</span>
            </button>
        @endforeach
    </div>

    {{-- Tab Content panels --}}
    <div>

        {{-- Overview Tab --}}
        <div x-show="activeTab === 'overview'" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Detail Profil --}}
                <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-4">
                    <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider border-b border-slate-100 dark:border-slate-800/50 pb-3 !mb-0">Profil Perusahaan</h3>
                    
                    <div class="space-y-3 text-xs">
                        <div class="grid grid-cols-3">
                            <span class="text-slate-400 dark:text-slate-500 font-bold">Nama</span>
                            <span class="col-span-2 text-slate-700 dark:text-slate-200 font-semibold">{{ $client->company_name }}</span>
                        </div>
                        <div class="grid grid-cols-3">
                            <span class="text-slate-400 dark:text-slate-500 font-bold">Industri</span>
                            <span class="col-span-2 text-slate-700 dark:text-slate-200 font-semibold">{{ $client->industry ?? '-' }}</span>
                        </div>
                        <div class="grid grid-cols-3">
                            <span class="text-slate-400 dark:text-slate-500 font-bold">Website</span>
                            <span class="col-span-2 text-slate-700 dark:text-slate-200 font-semibold">{{ $client->website ?? '-' }}</span>
                        </div>
                        <div class="grid grid-cols-3">
                            <span class="text-slate-400 dark:text-slate-500 font-bold">Timezone</span>
                            <span class="col-span-2 text-slate-700 dark:text-slate-200 font-semibold">{{ $client->timezone ?? 'Asia/Jakarta' }}</span>
                        </div>
                        <div class="grid grid-cols-3">
                            <span class="text-slate-400 dark:text-slate-500 font-bold">Bahasa</span>
                            <span class="col-span-2 text-slate-700 dark:text-slate-200 font-semibold uppercase">{{ $client->language ?? 'id' }}</span>
                        </div>
                    </div>
                </div>

                {{-- Regional / Alamat --}}
                <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-4">
                    <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider border-b border-slate-100 dark:border-slate-800/50 pb-3 !mb-0">Alamat &amp; Kontak</h3>
                    
                    <div class="space-y-3 text-xs">
                        <div class="grid grid-cols-3">
                            <span class="text-slate-400 dark:text-slate-500 font-bold">Kota</span>
                            <span class="col-span-2 text-slate-700 dark:text-slate-200 font-semibold">{{ $client->city ?? '-' }}</span>
                        </div>
                        <div class="grid grid-cols-3">
                            <span class="text-slate-400 dark:text-slate-500 font-bold">Provinsi</span>
                            <span class="col-span-2 text-slate-700 dark:text-slate-200 font-semibold">{{ $client->province ?? '-' }}</span>
                        </div>
                        <div class="grid grid-cols-3">
                            <span class="text-slate-400 dark:text-slate-500 font-bold">Negara</span>
                            <span class="col-span-2 text-slate-700 dark:text-slate-200 font-semibold">{{ $client->country ?? '-' }}</span>
                        </div>
                        <div class="grid grid-cols-3">
                            <span class="text-slate-400 dark:text-slate-500 font-bold">Kode Pos</span>
                            <span class="col-span-2 text-slate-700 dark:text-slate-200 font-semibold">{{ $client->postal_code ?? '-' }}</span>
                        </div>
                        <div class="grid grid-cols-3">
                            <span class="text-slate-400 dark:text-slate-500 font-bold">Alamat Lengkap</span>
                            <span class="col-span-2 text-slate-700 dark:text-slate-200 font-semibold leading-relaxed">{{ $client->address ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Subscription Tab --}}
        <div x-show="activeTab === 'subscription'">
            <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-6">
                <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider border-b border-slate-100 dark:border-slate-800/50 pb-3 !mb-0">Informasi Langganan Aktif</h3>
                
                @if($subscription)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                        <div class="space-y-3">
                            <div class="grid grid-cols-3">
                                <span class="text-slate-400 dark:text-slate-500 font-bold">Nama Paket</span>
                                <span class="col-span-2 text-slate-800 dark:text-white font-extrabold uppercase">{{ $subscription->package->name }}</span>
                            </div>
                            <div class="grid grid-cols-3">
                                <span class="text-slate-400 dark:text-slate-500 font-bold">Dimulai Sejak</span>
                                <span class="col-span-2 text-slate-750 dark:text-slate-300 font-semibold">{{ $subscription->started_at->format('Y-m-d H:i:s') }}</span>
                            </div>
                            <div class="grid grid-cols-3">
                                <span class="text-slate-400 dark:text-slate-500 font-bold">Berakhir Pada</span>
                                <span class="col-span-2 text-slate-750 dark:text-slate-300 font-semibold">{{ $subscription->expired_at ? $subscription->expired_at->format('Y-m-d H:i:s') : 'Selamanya' }}</span>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <div class="grid grid-cols-3">
                                <span class="text-slate-400 dark:text-slate-500 font-bold">Status</span>
                                <span class="col-span-2"><span class="px-2 py-0.5 bg-emerald-500/10 text-emerald-600 dark:text-emerald-450 text-[10px] font-extrabold rounded-lg uppercase">{{ $subscription->status }}</span></span>
                            </div>
                            <div class="grid grid-cols-3">
                                <span class="text-slate-400 dark:text-slate-500 font-bold">Sisa Hari</span>
                                <span class="col-span-2 text-slate-800 dark:text-white font-extrabold">
                                    @if($subscription->expired_at)
                                        {{ max(0, now()->diffInDays($subscription->expired_at, false)) }} Hari
                                    @else
                                        Unlimited
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="text-center py-12 text-slate-400 dark:text-slate-500 text-xs font-semibold">Client belum memiliki paket langganan aktif.</div>
                @endif
            </div>
        </div>

        {{-- Billing Tab --}}
        <div x-show="activeTab === 'billing'">
            <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider !mb-0">Histori Pembayaran &amp; Billing</h3>
                </div>
                
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/50 dark:bg-slate-900/50 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-extrabold">
                        <tr>
                            <th class="px-6 py-3">ID Transaksi</th>
                            <th class="px-6 py-3">Tipe</th>
                            <th class="px-6 py-3">Jumlah</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3">Metode</th>
                            <th class="px-6 py-3">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($transactions as $trx)
                            <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-850/30 transition">
                                <td class="px-6 py-3.5 font-bold text-slate-800 dark:text-slate-200">#{{ $trx->id }}</td>
                                <td class="px-6 py-3.5 text-slate-600 dark:text-slate-400">{{ $trx->type ?? 'Subscription Upgrade' }}</td>
                                <td class="px-6 py-3.5 font-extrabold text-slate-900 dark:text-white">Rp {{ number_format($trx->amount, 0, ',', '.') }}</td>
                                <td class="px-6 py-3.5">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $trx->status === 'completed' ? 'bg-emerald-500/10 text-emerald-600' : 'bg-amber-500/10 text-amber-600' }}">
                                        {{ $trx->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 uppercase text-slate-500">{{ $trx->payment_method ?? 'Manual Transfer' }}</td>
                                <td class="px-6 py-3.5 text-slate-500">{{ $trx->created_at->format('Y-m-d H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500 font-semibold">Belum ada transaksi pembayaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- WhatsApp Device Tab --}}
        <div x-show="activeTab === 'whatsapp'">
            <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider !mb-0">Perangkat WhatsApp Terkoneksi</h3>
                </div>
                
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/50 dark:bg-slate-900/50 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-extrabold">
                        <tr>
                            <th class="px-6 py-3">Nama Perangkat</th>
                            <th class="px-6 py-3">Nomor WhatsApp</th>
                            <th class="px-6 py-3">Status Koneksi</th>
                            <th class="px-6 py-3">Webhook</th>
                            <th class="px-6 py-3">Terakhir Aktif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($devices as $dev)
                            <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-850/30 transition">
                                <td class="px-6 py-3.5 font-bold text-slate-800 dark:text-slate-200">{{ $dev->name }}</td>
                                <td class="px-6 py-3.5 text-slate-650 dark:text-slate-300">{{ $dev->phone_number ?? '-' }}</td>
                                <td class="px-6 py-3.5">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $dev->status === 'connected' ? 'bg-emerald-500/10 text-emerald-600' : 'bg-rose-500/10 text-rose-600' }}">
                                        {{ $dev->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-slate-400 truncate max-w-xs">{{ $dev->webhook_url ?? 'Disabled' }}</td>
                                <td class="px-6 py-3.5 text-slate-500">{{ $dev->updated_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500 font-semibold">Belum ada perangkat WhatsApp terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Knowledge Base Tab --}}
        <div x-show="activeTab === 'knowledge'">
            <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider !mb-0">Sumber Pengetahuan / Knowledge Base</h3>
                </div>
                
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/50 dark:bg-slate-900/50 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-extrabold">
                        <tr>
                            <th class="px-6 py-3">Nama Basis Data</th>
                            <th class="px-6 py-3">Deskripsi</th>
                            <th class="px-6 py-3">Total Dokumen</th>
                            <th class="px-6 py-3">Storage Terpakai</th>
                            <th class="px-6 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($knowledgeBases as $kb)
                            <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-850/30 transition">
                                <td class="px-6 py-3.5 font-bold text-slate-800 dark:text-slate-200">{{ $kb->name }}</td>
                                <td class="px-6 py-3.5 text-slate-650 dark:text-slate-300 truncate max-w-xs">{{ $kb->description ?? '-' }}</td>
                                <td class="px-6 py-3.5 font-extrabold">{{ $kb->total_documents ?? 0 }}</td>
                                <td class="px-6 py-3.5 text-slate-500">{{ number_format(($kb->storage_usage ?? 0)/1024/1024, 2) }} MB</td>
                                <td class="px-6 py-3.5">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $kb->status === 'trained' ? 'bg-emerald-500/10 text-emerald-600' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $kb->status ?? 'Active' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-400 dark:text-slate-555 font-semibold">Belum ada knowledge base dibuat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- AI Setting Tab --}}
        <div x-show="activeTab === 'ai'">
            <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-6">
                <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider border-b border-slate-100 dark:border-slate-800/50 pb-3 !mb-0">Konfigurasi Engine WhatsApp AI</h3>
                
                @if($aiSetting)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                        <div class="space-y-3">
                            <div class="grid grid-cols-3">
                                <span class="text-slate-400 dark:text-slate-500 font-bold">Nama Bot</span>
                                <span class="col-span-2 text-slate-800 dark:text-white font-extrabold">{{ $aiSetting->bot_name ?? 'NexaBot AI' }}</span>
                            </div>
                            <div class="grid grid-cols-3">
                                <span class="text-slate-400 dark:text-slate-500 font-bold">Bahasa Bot</span>
                                <span class="col-span-2 text-slate-750 dark:text-slate-300 font-semibold uppercase">{{ $aiSetting->language ?? 'id' }}</span>
                            </div>
                            <div class="grid grid-cols-3">
                                <span class="text-slate-400 dark:text-slate-500 font-bold">Temperatur</span>
                                <span class="col-span-2 text-slate-750 dark:text-slate-300 font-semibold">{{ $aiSetting->temperature ?? 0.7 }} ({{ $aiSetting->getTemperatureLabel() }})</span>
                            </div>
                            <div class="grid grid-cols-3">
                                <span class="text-slate-400 dark:text-slate-500 font-bold">Status AI</span>
                                <span class="col-span-2">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $aiSetting->is_enabled ? 'bg-emerald-500/10 text-emerald-600' : 'bg-rose-500/10 text-rose-600' }}">
                                        {{ $aiSetting->is_enabled ? 'Enabled' : 'Disabled' }}
                                    </span>
                                </span>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <div class="grid grid-cols-3">
                                <span class="text-slate-400 dark:text-slate-500 font-bold">System Prompt</span>
                                <span class="col-span-2 text-slate-700 dark:text-slate-200 font-semibold leading-relaxed truncate max-w-sm">{{ $aiSetting->system_prompt ?? 'Default NexaBot Assistant.' }}</span>
                            </div>
                            <div class="grid grid-cols-3">
                                <span class="text-slate-400 dark:text-slate-500 font-bold">Delay Balasan</span>
                                <span class="col-span-2 text-slate-750 dark:text-slate-300 font-semibold">{{ $aiSetting->auto_reply_delay ?? 0 }} Detik</span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="text-center py-12 text-slate-400 dark:text-slate-500 text-xs font-semibold">Client belum menginisialisasi parameter engine AI.</div>
                @endif
            </div>
        </div>

        {{-- User Tab --}}
        <div x-show="activeTab === 'user'">
            <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider !mb-0">Daftar Akun Pengguna Terkait</h3>
                </div>
                
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/50 dark:bg-slate-900/50 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-extrabold">
                        <tr>
                            <th class="px-6 py-3">Nama</th>
                            <th class="px-6 py-3">Email</th>
                            <th class="px-6 py-3">Status Email</th>
                            <th class="px-6 py-3">Daftar Pada</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($users as $usr)
                            <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-850/30 transition">
                                <td class="px-6 py-3.5 font-bold text-slate-800 dark:text-slate-200">{{ $usr->name }}</td>
                                <td class="px-6 py-3.5 text-slate-650 dark:text-slate-300">{{ $usr->email }}</td>
                                <td class="px-6 py-3.5">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $usr->email_verified_at ? 'bg-emerald-500/10 text-emerald-600' : 'bg-amber-500/10 text-amber-600' }}">
                                        {{ $usr->email_verified_at ? 'Verified' : 'Pending' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-slate-500">{{ $usr->created_at->format('Y-m-d H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500 font-semibold">Tidak ada akun terdaftar dengan email client ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Activity Tab --}}
        <div x-show="activeTab === 'activity'">
            <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-6">
                <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider border-b border-slate-100 dark:border-slate-800/50 pb-3 !mb-0">Log Aktivitas Client &amp; Sistem</h3>
                
                <div class="relative pl-6 border-l border-slate-100 dark:border-slate-800/80 space-y-6 text-xs">
                    @forelse($activities as $act)
                        <div class="relative">
                            <span class="absolute -left-[30px] top-0 w-4 h-4 rounded-full bg-slate-100 dark:bg-slate-800 border-2 border-slate-250 dark:border-slate-800 flex items-center justify-center">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            </span>
                            <div class="font-extrabold text-slate-800 dark:text-slate-250">{{ $act->action }}</div>
                            <div class="text-[10px] text-slate-400 dark:text-slate-500 mt-0.5">
                                Oleh: {{ $act->user->name ?? 'System' }} &bull; {{ $act->created_at->format('Y-m-d H:i:s') }}
                            </div>
                            @if($act->changes)
                                <div class="mt-2 p-3 bg-slate-50 dark:bg-slate-950/40 rounded-2xl border border-slate-100 dark:border-slate-800 font-mono text-[9px] text-slate-600 dark:text-slate-400 overflow-x-auto">
                                    {{ json_encode($act->changes, JSON_PRETTY_PRINT) }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-6 text-slate-400 dark:text-slate-500 font-semibold">Belum ada riwayat aktivitas tercatat.</div>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

    {{-- Suspend Modal --}}
    <div x-show="showSuspendModal" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div x-show="showSuspendModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 z-0 bg-slate-900/60 backdrop-blur-sm" @click="showSuspendModal = false"></div>
        
        <div x-show="showSuspendModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="relative z-10 w-full max-w-md transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl transition-all">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                <h3 class="!text-sm !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider !mb-0">Tangguhkan (Suspend) Client</h3>
                <button type="button" @click="showSuspendModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            
            <form action="{{ route('admin.clients.suspend', $client) }}" method="POST">
                @csrf
                <div class="p-6 space-y-4">
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Anda akan menangguhkan seluruh akses untuk client <strong>{{ $client->company_name }}</strong>. Harap berikan alasan penangguhan untuk dicatat pada log aktivitas.
                    </p>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Alasan Penangguhan</label>
                        <textarea name="reason" required placeholder="Contoh: Keterlambatan pembayaran..." rows="3" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-2.5 text-xs font-semibold outline-none focus:border-rose-500 text-slate-800 dark:text-slate-100"></textarea>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50/50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <button type="button" @click="showSuspendModal = false" class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 transition cursor-pointer">Batal</button>
                    <button type="submit" style="background-color:#e11d48;color:#ffffff;" class="px-5 py-2.5 hover:opacity-90 rounded-xl text-xs font-bold transition cursor-pointer">Tangguhkan Akun</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
