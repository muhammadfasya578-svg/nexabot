@extends('dashboard.layout')

@section('title', 'Subscription Status')
@section('page_title', 'Langganan Saya')

@section('content')
    @php
        $isSubscriptionActive = $subscription && $subscription->status === 'active' && (!$subscription->expired_at || $subscription->expired_at->isFuture());
    @endphp
    <div class="space-y-8 animate-fadeIn">

        {{-- Subscription Details Section --}}
        <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
            <div class="p-6 md:p-8 border-b border-slate-50 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Status Paket Saat Ini</h3>
                    <p class="text-xs text-slate-400 mt-1 font-medium">Informasi paket langganan platform utama Anda.</p>
                </div>
                <div class="p-2.5 bg-slate-50 rounded-2xl">
                    <i data-lucide="shield-check" class="w-6 h-6 text-slate-400"></i>
                </div>
            </div>

            <div class="p-6 md:p-8">
                <div>
                    {{-- Platform Subscription Detail --}}
                    <div class="space-y-4">
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                            <i data-lucide="layout" class="w-4 h-4 text-indigo-600"></i>
                            Detail Paket Platform
                        </h4>
                        @if ($subscription)
                            <div class="bg-slate-50 rounded-2xl p-5 space-y-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Nama Paket</span>
                                    <span class="text-sm font-extrabold text-slate-800">{{ $subscription->package->name }}</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Harga</span>
                                    <span class="text-sm font-extrabold text-slate-800">
                                        @if($subscription->package->price == 0)
                                            Gratis
                                        @elseif($subscription->package->slug === 'enterprise')
                                            Custom
                                        @else
                                            Rp {{ number_format($subscription->package->price, 0, ',', '.') }}/bln
                                        @endif
                                    </span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Tanggal Berakhir</span>
                                    <span class="text-sm font-bold text-slate-800">{{ $subscription->expired_at ? $subscription->expired_at->format('d M Y') : '-' }}</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-slate-400 font-medium">Status</span>
                                    @if ($isSubscriptionActive)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-green-50 text-green-700 border border-green-150">Active</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-150">Expired</span>
                                    @endif
                                </div>

                                @if($subscription->started_at && $subscription->expired_at)
                                    @php
                                        $daysLeft = (int) ceil(now()->diffInHours($subscription->expired_at, false) / 24);
                                        $totalDays = $subscription->started_at->diffInDays($subscription->expired_at) ?: 30;
                                        $percent = max(0, min(100, round(($daysLeft / $totalDays) * 100)));
                                    @endphp
                                    <div class="pt-3 mt-3 border-t border-slate-200/70"
                                         x-data="{
                                            startedAt: new Date('{{ $subscription->started_at->toIso8601String() }}'),
                                            expiredAt: new Date('{{ $subscription->expired_at->toIso8601String() }}'),
                                            label: '',
                                            init() {
                                                const tick = () => {
                                                    const diff = this.expiredAt - new Date();
                                                    if (diff <= 0) {
                                                        this.label = 'Kedaluwarsa';
                                                        return;
                                                    }
                                                    const d = Math.floor(diff / 86400000);
                                                    const h = Math.floor((diff % 86400000) / 3600000);
                                                    const m = Math.floor((diff % 3600000) / 60000);
                                                    const s = Math.floor((diff % 60000) / 1000);
                                                    this.label = `${d} Hari ${h} Jam ${m} Menit ${s} Detik Tersisa`;
                                                };
                                                tick();
                                                setInterval(tick, 1000);
                                            }
                                         }">
                                        <div class="flex justify-between items-center text-xs font-bold mb-2 gap-2">
                                            <span class="text-slate-500">Masa Berlaku</span>
                                            <span class="tabular-nums {{ $daysLeft <= 0 ? 'text-red-500 font-extrabold' : ($daysLeft <= 3 ? 'text-red-500 animate-pulse font-extrabold' : 'text-emerald-700 font-bold') }}" x-text="label"></span>
                                        </div>
                                        <div class="w-full bg-slate-200/70 h-2.5 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-500 {{ $daysLeft <= 0 ? 'bg-slate-300' : ($daysLeft <= 3 ? 'bg-red-500 animate-pulse' : 'bg-green-500') }}" style="width: {{ $percent }}%"></div>
                                        </div>
                                        <div class="flex justify-between items-center text-[10px] text-slate-400 font-bold mt-2">
                                            <span>Mulai: {{ $subscription->started_at->format('d M Y') }}</span>
                                            <span>Berakhir: {{ $subscription->expired_at->format('d M Y') }}</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="bg-slate-50 rounded-2xl p-5 text-center text-xs text-slate-400 font-medium py-8 border border-dashed border-slate-200">
                                Belum memiliki paket platform aktif. Silakan pilih paket di bawah ini.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Package Grid Section --}}
        <div class="space-y-12">
    {{-- Platform Plans --}}
    <div class="space-y-6">
        <div>
            <h3 class="text-lg font-extrabold text-slate-800 tracking-tight">Pilih Paket Langganan Utama</h3>
            <p class="text-xs text-slate-400 mt-1 font-medium">Pilih paket platform yang sesuai dengan skala bisnis Anda.</p>
        </div>

        @php
            $entitlementService = app(\App\Services\EntitlementService::class);
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 2xl:grid-cols-4 gap-6 items-stretch">
            @foreach($packages as $pkg)
                @php
                    $formatted   = $entitlementService->formatUiFeatures($pkg);
                    $features    = $formatted['included'];
                    $notIncluded = $formatted['excluded'];

                    $isCurrentPkg = $subscription && $subscription->package_id === $pkg->id;
                    $isActiveNow  = $isCurrentPkg && $isSubscriptionActive;

                    $price        = (int) $pkg->price;
                    $needsSales   = $price === 0 && ($pkg->is_enterprise || $pkg->slug !== 'basic');
                    $isFree       = $price === 0 && !$needsSales;

                    $cardStyle = 'border-slate-100 hover:border-slate-200';
                    if ($isActiveNow) {
                        $cardStyle = 'border-emerald-500 ring-4 ring-emerald-500/10';
                    } elseif ($pkg->is_popular) {
                        $cardStyle = 'border-emerald-200 ring-2 ring-emerald-500/10';
                    }
                @endphp

                <div class="bg-white border rounded-3xl p-6 shadow-sm flex flex-col h-full min-w-0 transition duration-300 hover:shadow-lg {{ $cardStyle }}">

                    {{-- Header --}}
                    <div>
                        <div class="flex flex-wrap gap-1.5 mb-3 min-h-[1.5rem]">
                            @if($isActiveNow)
                                <span class="bg-emerald-500 text-white text-[10px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-wider">Aktif</span>
                            @endif
                            @if($pkg->is_popular)
                                <span class="bg-indigo-600 text-white text-[10px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-wider">Popular</span>
                            @endif
                        </div>

                        <h4 class="text-lg font-extrabold text-slate-900">{{ $pkg->name }}</h4>
                        @if($pkg->description)
                            <p class="text-xs text-slate-400 font-medium mt-1 leading-relaxed">{{ $pkg->description }}</p>
                        @endif

                        <div class="mt-4 mb-5">
                            @if(!empty($pkg->original_price) && $pkg->original_price > $price)
                                <div class="text-xs line-through text-slate-400 font-medium whitespace-nowrap">Rp {{ number_format($pkg->original_price, 0, ',', '.') }}/bulan</div>
                            @endif

                            @if($needsSales)
                                <span class="text-2xl font-extrabold text-slate-900">Custom</span>
                            @elseif($isFree)
                                <span class="text-2xl font-extrabold text-slate-900">Gratis</span>
                                <span class="text-xs text-slate-400 font-medium">/ bulan</span>
                            @else
                                <div class="flex items-baseline gap-1.5 flex-wrap">
                                    <span class="text-2xl font-extrabold text-slate-900 whitespace-nowrap">Rp {{ number_format($price, 0, ',', '.') }}</span>
                                    <span class="text-xs text-slate-400 font-medium whitespace-nowrap">/ bulan</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Fitur --}}
                    <div class="flex-1 border-t border-slate-100 pt-4">
                        <ul class="space-y-2.5 text-xs text-slate-500 font-medium">
                            @foreach($features as $feat)
                                <li class="flex items-start gap-2">
                                    <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500 shrink-0 mt-0.5"></i>
                                    <span class="min-w-0 break-words">{{ $feat }}</span>
                                </li>
                            @endforeach

                            @foreach($notIncluded as $feat)
                                <li class="flex items-start gap-2 text-slate-400 line-through opacity-60">
                                    <i data-lucide="x" class="w-3.5 h-3.5 text-slate-300 shrink-0 mt-0.5"></i>
                                    <span class="min-w-0 break-words">{{ $feat }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Tombol --}}
                    @php
                        $isDowngrade = $isSubscriptionActive && $subscription && $subscription->package && $pkg->price < $subscription->package->price;
                    @endphp
                    <div class="pt-6 mt-auto">
                        @if($needsSales)
                            @php $salesUrl = $entitlementService->salesWaUrl('Halo NexaBot saya tertarik paket ' . $pkg->name); @endphp
                            @if($salesUrl)
                                <a href="{{ $salesUrl }}" target="_blank" rel="noopener noreferrer" class="w-full block py-3 px-4 bg-slate-900 hover:bg-slate-800 text-white rounded-2xl text-xs font-extrabold text-center transition duration-200">
                                    Hubungi Sales
                                </a>
                            @else
                                <button type="button" disabled class="w-full py-3 px-4 bg-slate-200 text-slate-500 rounded-2xl text-xs font-extrabold text-center cursor-not-allowed">
                                    Hubungi kami
                                </button>
                            @endif
                        @elseif($isActiveNow)
                            <button type="button" disabled class="w-full py-3 px-4 bg-slate-100 text-slate-400 rounded-2xl text-xs font-extrabold text-center cursor-not-allowed">
                                Paket Aktif Anda
                            </button>
                        @elseif($isDowngrade)
                            <button type="button" disabled class="w-full py-3 px-4 bg-slate-100 border border-slate-200 text-slate-400 rounded-2xl text-xs font-extrabold text-center cursor-not-allowed" title="Paket yang sudah di-upgrade tidak dapat dikembalikan ke paket sebelumnya">
                                Tidak Bisa Downgrade
                            </button>
                        @else
                            <a href="{{ route('checkout', ['package' => $pkg->slug]) }}" class="w-full block py-3 px-4 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl text-xs font-extrabold text-center transition duration-200 active:scale-[0.98] shadow-md shadow-emerald-500/10">
                                Pilih Paket
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

    </div>
@endsection