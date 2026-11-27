@extends('layouts.client')

@section('title', 'Status Langganan')
@section('page_title', 'Status Langganan')

@section('content')
<div class="space-y-6">

    {{-- Current Plan Info Card --}}
    <div class="glass-panel p-6 rounded-3xl">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <span class="px-2.5 py-1 bg-emerald-500/10 text-emerald-600 dark:text-emerald-450 rounded-full font-extrabold text-[10px] uppercase tracking-wider">
                    {{ $subscription && $subscription->status === 'active' ? 'Aktif' : 'Tidak Aktif' }}
                </span>
                <h3 class="text-2xl font-extrabold text-slate-905 dark:text-white mt-2">
                    {{ $subscription && $subscription->package ? $subscription->package->name : 'NexaBot Basic (Free)' }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    @if($subscription && $subscription->expired_at)
                        Masa aktif berakhir pada {{ $subscription->expired_at->format('d F Y \p\u\k\u\l H:i') }} (selanjutnya masuk ke masa tenggang).
                    @else
                        Langganan gratis tidak terbatas waktu namun dengan fitur terbatas.
                    @endif
                </p>
            </div>
            
            <div class="flex items-center gap-3">
                <a href="https://wa.me/628132024295?text=Halo%20NexaBot,%20saya%2520ingin%2520bertanya%2520tentang%2520upgrade%2520paket" target="_blank" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-2">
                    <i data-lucide="zap" class="w-4 h-4"></i>
                    <span>Upgrade Paket</span>
                </a>
            </div>
        </div>

        {{-- Divider --}}
        <div class="my-6 border-t border-slate-100 dark:border-slate-800"></div>

        {{-- Sub Limits and Details Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="p-4 bg-slate-100/50 dark:bg-slate-800/40 rounded-2xl border border-slate-200/40 dark:border-slate-700/50">
                <span class="text-[10px] text-slate-500 uppercase font-extrabold tracking-wider block">Harga Paket</span>
                <span class="text-base font-extrabold text-slate-900 dark:text-white block mt-1">
                    @if($subscription && $subscription->package)
                        Rp {{ number_format($subscription->package->price, 0, ',', '.') }} <span class="text-xs font-medium text-slate-400">/ bulan</span>
                    @else
                        Rp 0 <span class="text-xs font-medium text-slate-400">/ selamanya</span>
                    @endif
                </span>
            </div>
            
            <div class="p-4 bg-slate-100/50 dark:bg-slate-800/40 rounded-2xl border border-slate-200/40 dark:border-slate-700/50">
                <span class="text-[10px] text-slate-500 uppercase font-extrabold tracking-wider block">Tanggal Mulai</span>
                <span class="text-base font-extrabold text-slate-900 dark:text-white block mt-1">
                    {{ $subscription && $subscription->started_at ? $subscription->started_at->format('d M Y') : '-' }}
                </span>
            </div>

            <div class="p-4 bg-slate-100/50 dark:bg-slate-800/40 rounded-2xl border border-slate-200/40 dark:border-slate-700/50" x-data="{ autoRenew: {{ $subscription && $subscription->auto_renew ? 'true' : 'false' }} }">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[10px] text-slate-500 uppercase font-extrabold tracking-wider block">Perpanjang Otomatis</span>
                        <span class="text-xs font-bold text-slate-900 dark:text-white block mt-1" x-text="autoRenew ? 'Aktif' : 'Nonaktif'"></span>
                    </div>
                    
                    @if($subscription)
                        <button @click="toggleAutoRenew" class="w-10 h-6 rounded-full transition-colors relative cursor-pointer" :class="autoRenew ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-700'">
                            <span class="absolute top-1 left-1 w-4 h-4 bg-white rounded-full transition-transform" :class="autoRenew ? 'translate-x-4' : 'translate-x-0'"></span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Package Features --}}
    <div class="glass-panel p-6 rounded-3xl">
        <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Fitur & Batas Paket Anda</h4>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="flex items-center justify-between p-3.5 bg-slate-50/50 dark:bg-slate-800/30 rounded-xl">
                <span class="flex items-center gap-2.5 font-semibold">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500"></i>
                    <span>Integrasi WhatsApp Chatbot</span>
                </span>
                <span class="font-extrabold text-slate-900 dark:text-white">Ya</span>
            </div>
            
            <div class="flex items-center justify-between p-3.5 bg-slate-50/50 dark:bg-slate-800/30 rounded-xl">
                <span class="flex items-center gap-2.5 font-semibold">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500"></i>
                    <span>Kemampuan Auto Reply AI</span>
                </span>
                <span class="font-extrabold text-slate-900 dark:text-white">
                    @if($subscription && $subscription->package && str_contains(strtolower($subscription->package->slug), 'ai'))
                        Tersedia (Full AI)
                    @else
                        Terbatas (Basic)
                    @endif
                </span>
            </div>

            <div class="flex items-center justify-between p-3.5 bg-slate-50/50 dark:bg-slate-800/30 rounded-xl">
                <span class="flex items-center gap-2.5 font-semibold">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500"></i>
                    <span>Batas WhatsApp Devices</span>
                </span>
                <span class="font-extrabold text-slate-900 dark:text-white">
                    @if($subscription && $subscription->plan)
                        {{ $subscription->plan->max_whatsapp_device }} {{ $subscription->plan->max_whatsapp_device > 1 ? 'Devices' : 'Device' }}
                    @elseif($subscription && $subscription->package)
                        @php
                            $waLimit = app(\App\Services\EntitlementService::class)->limit($subscription->user, 'whatsapp_devices_max', 1);
                        @endphp
                        {{ $waLimit >= 999999 ? 'Unlimited Devices' : $waLimit . ' ' . ($waLimit > 1 ? 'Devices' : 'Device') }}
                    @else
                        1 Device
                    @endif
                </span>
            </div>

            <div class="flex items-center justify-between p-3.5 bg-slate-50/50 dark:bg-slate-800/30 rounded-xl">
                <span class="flex items-center gap-2.5 font-semibold">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500"></i>
                    <span>Kecepatan Respon AI</span>
                </span>
                <span class="font-extrabold text-slate-900 dark:text-white">Standard</span>
            </div>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    function toggleAutoRenew() {
        fetch('{{ route("client.subscription.toggle-auto-renew") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update UI state
                location.reload();
            } else {
                alert(data.message || 'Gagal mengubah status perpanjangan otomatis.');
            }
        })
        .catch(err => {
            console.error(err);
            alert('Terjadi kesalahan jaringan.');
        });
    }
</script>
@endsection
