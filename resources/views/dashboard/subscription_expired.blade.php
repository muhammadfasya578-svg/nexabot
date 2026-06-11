@extends('dashboard.layout')

@section('title', 'Masa Aktif Berlangganan Habis')
@section('page_title', 'Akses Dibatasi')

@section('content')
<div class="max-w-4xl mx-auto py-12 px-4 animate-fadeIn">
    <div class="bg-white border border-slate-100 rounded-3xl shadow-[0_15px_40px_rgba(15,23,42,0.04)] overflow-hidden p-8 md:p-12 relative">
        <!-- Decorative background glow -->
        <div class="absolute -top-24 -left-24 w-48 h-48 bg-rose-500/5 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -right-24 w-48 h-48 bg-emerald-500/5 rounded-full blur-3xl"></div>

        <div class="max-w-2xl mx-auto text-center relative z-10">
            <!-- Pulsing red icon container -->
            <div class="w-24 h-24 bg-rose-50 text-rose-600 rounded-full flex items-center justify-center mx-auto mb-8 shadow-md border border-rose-100/50 animate-pulse">
                <i data-lucide="shield-alert" class="w-10 h-10"></i>
            </div>

            <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight mb-4">
                Masa Aktif Berlangganan Habis ⚠️
            </h1>
            
            <p class="text-slate-500 text-sm md:text-base leading-relaxed mb-8">
                Masa berlaku paket Anda telah berakhir. Seluruh akses ke fitur premium SaaS NexaBot saat ini dibatasi sampai Anda melakukan perpanjangan atau memilih paket baru.
            </p>

            <!-- Locked features preview grid -->
            <div class="bg-slate-50/70 border border-slate-100 rounded-2xl p-6 text-left mb-8">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">Fitur yang Terkunci:</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex items-center gap-3 bg-white p-3.5 rounded-xl border border-slate-100">
                        <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center text-slate-400">
                            <i data-lucide="message-square" class="w-4.5 h-4.5"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-700">WhatsApp Devices</p>
                            <p class="text-[10px] text-slate-400">Hubungkan nomor & kelola perangkat</p>
                        </div>
                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-300 ml-auto"></i>
                    </div>

                    <div class="flex items-center gap-3 bg-white p-3.5 rounded-xl border border-slate-100">
                        <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center text-slate-400">
                            <i data-lucide="inbox" class="w-4.5 h-4.5"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-700">Inbox & Live Chat</p>
                            <p class="text-[10px] text-slate-400">Balas chat pelanggan real-time</p>
                        </div>
                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-300 ml-auto"></i>
                    </div>

                    <div class="flex items-center gap-3 bg-white p-3.5 rounded-xl border border-slate-100">
                        <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center text-slate-400">
                            <i data-lucide="cpu" class="w-4.5 h-4.5"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-700">AI Auto-Reply & Settings</p>
                            <p class="text-[10px] text-slate-400">Asisten AI pintar 24/7</p>
                        </div>
                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-300 ml-auto"></i>
                    </div>

                    <div class="flex items-center gap-3 bg-white p-3.5 rounded-xl border border-slate-100">
                        <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center text-slate-400">
                            <i data-lucide="send" class="w-4.5 h-4.5"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-700">Broadcast Campaign</p>
                            <p class="text-[10px] text-slate-400">Kirim pesan massal terjadwal</p>
                        </div>
                        <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-300 ml-auto"></i>
                    </div>
                </div>
            </div>

            <!-- Action Button -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="{{ route('dashboard.subscription') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl font-extrabold text-sm shadow-lg shadow-emerald-600/20 transition-all duration-200 hover:-translate-y-0.5">
                    <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    Beli / Aktifkan Paket Sekarang
                </a>
                <a href="{{ route('dashboard.billing') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-2xl font-bold text-sm transition-all duration-200">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                    Lihat Riwayat Billing
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
