@extends('layouts.client')

@section('title', 'Pusat Notifikasi')
@section('page_title', 'Pusat Notifikasi')

@section('content')
<div class="space-y-6">

    <div class="glass-panel p-6 rounded-3xl">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Notifikasi & Pengumuman Terbaru</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Dapatkan informasi rilis fitur, pemberitahuan sistem, maintenance, dan status penagihan.</p>
            </div>
        </div>

        {{-- Notifications List --}}
        <div class="space-y-4">
            @forelse($notifications as $notif)
                @php
                    $type = strtolower($notif->type);
                    $badgeCls = match ($type) {
                        'maintenance' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20',
                        'update' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20',
                        'invoice', 'subscription_expired' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20',
                        default => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-450 border border-emerald-500/20',
                    };
                    $icon = match ($type) {
                        'maintenance' => 'alert-triangle',
                        'update' => 'info',
                        'invoice', 'subscription_expired' => 'receipt',
                        default => 'bell',
                    };
                @endphp
                <div class="p-4 rounded-2xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-100 dark:border-slate-800 flex items-start gap-4 transition hover:bg-slate-100/50 dark:hover:bg-slate-800/50 {{ !$notif->read_at ? 'border-l-4 border-l-emerald-500' : '' }}">
                    <span class="p-2.5 rounded-xl shrink-0 {{ $badgeCls }}">
                        <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
                    </span>
                    
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h5 class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                <span>{{ $notif->title }}</span>
                                @if(!$notif->read_at)
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                @endif
                            </h5>
                            <span class="text-[10px] text-slate-400">{{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-[11px] text-slate-650 dark:text-slate-350 mt-1.5 leading-relaxed">{{ $notif->message }}</p>
                    </div>
                </div>
            @empty
                <div class="py-12 text-center text-slate-400 dark:text-slate-500">
                    <i data-lucide="bell-off" class="w-8 h-8 mx-auto text-slate-300 dark:text-slate-700 mb-3"></i>
                    <p class="text-xs font-bold">Tidak ada notifikasi baru untuk Anda.</p>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if($notifications->hasPages())
            <div class="mt-6">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
