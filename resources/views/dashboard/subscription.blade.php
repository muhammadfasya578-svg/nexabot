@extends('dashboard.layout')

@section('title', 'Subscription Status')
@section('page_title', 'Langganan Saya')

@section('content')
    @php
        $isSubscriptionActive = $subscription && $subscription->status === 'active' && (!$subscription->expired_at || $subscription->expired_at->isFuture());
    @endphp
    <div class="space-y-8 animate-fadeIn">

        {{-- Subscription Detail Card --}}
        <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
            <div class="p-6 md:p-8 border-b border-slate-50 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Status Paket Saat Ini</h3>
                    <p class="text-xs text-slate-400 mt-1 font-medium">Informasi paket langganan NexaBot Anda.</p>
                </div>
                <div class="p-2.5 bg-slate-50 rounded-2xl">
                    <i data-lucide="shield-check" class="w-6 h-6 text-slate-400"></i>
                </div>
            </div>

            <div class="p-6 md:p-8">
                @if ($subscription)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Nama
                                Paket</label>
                            <p class="text-lg font-extrabold text-slate-800">{{ $subscription->package->name }}</p>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Harga
                                Paket</label>
                            <p class="text-lg font-extrabold text-slate-800">Rp
                                {{ number_format($subscription->package->price, 0, ',', '.') }}<span
                                    class="text-xs font-medium text-slate-400">/bln</span></p>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Tanggal
                                Mulai</label>
                            <p class="text-sm font-bold text-slate-800">
                                {{ $subscription->started_at ? $subscription->started_at->format('d M Y') : '-' }}</p>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Tanggal
                                Berakhir</label>
                            <p class="text-sm font-bold text-slate-800">
                                {{ $subscription->expired_at ? $subscription->expired_at->format('d M Y') : '-' }}</p>
                        </div>
                    </div>
                    <div class="mt-6 pt-6 border-t border-slate-50 flex items-center justify-between">
                        <div>
                            @if ($isSubscriptionActive)
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-green-50 text-green-700 border border-green-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                    Active
                                </span>
                            @elseif ($subscription->status === 'cancelled')
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-slate-50 text-slate-600 border border-slate-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                    Cancelled
                                </span>
                            @elseif ($subscription->status === 'pending')
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Pending
                                </span>
                            @else
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                    Expired
                                </span>
                            @endif
                        </div>
                        <span class="text-xs text-slate-400 font-medium">Auto-renew tidak aktif (Staging Mode)</span>
                    </div>
                @else
                    <div class="text-center py-10">
                        <div
                            class="w-14 h-14 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-4 border border-amber-100">
                            <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                        </div>
                        <h4 class="text-base font-extrabold text-slate-800">Belum memiliki paket aktif</h4>
                        <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto font-medium">Silakan pilih paket berlangganan di
                            bawah ini untuk mengaktifkan akses penuh ke dashboard.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Package Selection --}}
        <div class="space-y-6">
            <div>
                <h3 class="text-lg font-extrabold text-slate-800 tracking-tight">Pilih Paket Berlangganan</h3>
                <p class="text-xs text-slate-400 mt-1 font-medium">Dapatkan akses instan ke automasi WhatsApp dan AI Agent
                    dengan memilih paket pilihan Anda.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">
                @foreach($packages as $pkg)
                    <div
                        class="bg-white border rounded-3xl p-6 shadow-sm flex flex-col justify-between h-full min-h-[380px] transition duration-300 {{ $pkg->status === 'coming_soon' ? 'border-amber-200 bg-amber-50/30 hover:shadow-md' : ($isSubscriptionActive && $subscription->package_id === $pkg->id ? 'border-emerald-500 ring-4 ring-emerald-500/10 hover:shadow-lg' : 'border-slate-100 hover:shadow-lg') }}">
                        <div class="flex-1 flex flex-col">
                            {{-- Badge: Coming Soon or Active --}}
                            @if($pkg->status === 'coming_soon')
                                <div class="mb-3">
                                    <span class="bg-amber-500 text-white text-[9px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-wider">🚀 Coming Soon</span>
                                </div>
                            @elseif($isSubscriptionActive && $subscription->package_id === $pkg->id)
                                <div class="mb-3">
                                    <span class="bg-emerald-500 text-white text-[9px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-wider">Aktif</span>
                                </div>
                            @endif

                            <h4 class="text-lg font-extrabold {{ $pkg->status === 'coming_soon' ? 'text-amber-800' : 'text-slate-900' }}">{{ $pkg->name }}</h4>
                            <p class="text-xs text-slate-400 font-medium mt-1 leading-relaxed flex-1">
                                {{ $pkg->description }}</p>

                            <div class="mt-4 mb-2">
                                @if($pkg->status === 'coming_soon')
                                    <span class="text-lg font-extrabold text-amber-700">Segera Hadir</span>
                                @elseif($pkg->price === 0)
                                    <span class="text-2xl font-extrabold text-slate-900">Gratis</span>
                                    <span class="text-xs text-slate-400 font-medium">/ bulan</span>
                                @else
                                    <span class="text-2xl font-extrabold text-slate-900">Rp
                                        {{ number_format($pkg->price, 0, ',', '.') }}</span>
                                    <span class="text-xs text-slate-400 font-medium">/ bulan</span>
                                @endif
                            </div>
                        </div>

                        <div class="space-y-4 pt-4 border-t border-slate-50">
                            <ul class="space-y-2 text-xs text-slate-500 font-medium">
                                <li class="flex items-center gap-2">
                                    <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500 shrink-0"></i>
                                    <span>Integrasi Evolution API</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500 shrink-0"></i>
                                    <span>Chatbot AI Auto Reply</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500 shrink-0"></i>
                                    <span>Kirim Pesan Massal</span>
                                </li>
                            </ul>

                            @if($pkg->status === 'coming_soon')
                                <button type="button" disabled
                                    class="w-full py-3.5 px-4 bg-amber-50 border border-amber-200 text-amber-600 rounded-2xl text-xs font-extrabold text-center cursor-not-allowed">
                                    🚀 Coming Soon
                                </button>
                            @elseif($isSubscriptionActive && $subscription->package_id === $pkg->id)
                                <button type="button" disabled
                                    class="w-full py-3.5 px-4 bg-slate-100 text-slate-400 rounded-2xl text-xs font-extrabold text-center cursor-not-allowed">
                                    Paket Aktif Anda
                                </button>
                            @else
                                <a href="{{ route('checkout', ['package' => $pkg->slug]) }}"
                                    class="w-full block py-3.5 px-4 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl text-xs font-extrabold text-center transition duration-200 active:scale-[0.98] shadow-md shadow-emerald-500/10">
                                    Pilih Paket
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    </div>
@endsection