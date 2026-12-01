<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>AI Checkout — {{ $aiPlan->name }} — NexaBot AI</title>
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
        }
    </style>
</head>

<body class="min-h-screen bg-slate-50 relative overflow-x-clip pb-12">
    {{-- Background glows --}}
    <div class="absolute top-0 left-0 w-96 h-96 bg-purple-100/30 rounded-full blur-3xl -translate-x-1/2 -translate-y-1/2"></div>
    <div class="absolute top-1/2 right-0 w-[500px] h-[500px] bg-indigo-100/20 rounded-full blur-3xl translate-x-1/3 -translate-y-1/2"></div>

    {{-- Top Navbar Simplicity --}}
    <header class="border-b border-slate-100 bg-white/80 backdrop-blur-md sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-9 w-auto object-contain" alt="NexaBot AI" />
                <span class="font-bold text-slate-800">NexaBot <span class="text-purple-600">AI</span></span>
            </a>
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard.ai-subscription.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-850 transition">Kembali</a>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 mt-8 relative z-10">
        <div class="mb-8">
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Selesaikan Pembayaran AI</h1>
            <p class="text-sm text-slate-500 mt-1 font-medium">Langkah terakhir sebelum membuka asisten cerdas AI WhatsApp.</p>
        </div>

        @if (session('error'))
            <div class="mb-6 p-4 bg-red-50 border border-red-100 rounded-2xl flex items-start gap-3 text-red-600">
                <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                <div class="text-xs font-semibold leading-relaxed">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            {{-- Left: Package Details --}}
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_10px_30px_rgba(15,23,42,0.02)] p-6">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-extrabold tracking-wide uppercase bg-purple-50 text-purple-750 mb-4">
                        AI Subscription Add-on
                    </span>
                    <h2 class="text-2xl font-extrabold text-slate-900">{{ $aiPlan->name }}</h2>
                    <p class="text-xs text-slate-400 mt-1.5 font-medium leading-relaxed">{{ $aiPlan->description }}</p>

                    <div class="my-6 border-t border-b border-slate-50 py-4 space-y-3">
                        <div class="flex justify-between items-center text-xs font-semibold">
                            <span class="text-slate-400">Durasi Paket</span>
                            <span class="text-slate-800">30 Hari</span>
                        </div>
                        <div class="flex justify-between items-center text-xs font-semibold">
                            <span class="text-slate-400">Status</span>
                            <span class="text-purple-600 inline-flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-purple-500 animate-pulse"></span>
                                Aktif Instan
                            </span>
                        </div>
                    </div>

                    <div class="bg-slate-50 rounded-2xl p-4 flex justify-between items-center">
                        <span class="text-xs font-bold text-slate-505">Total Harga</span>
                        <span class="text-xl font-extrabold text-slate-900">
                            Rp {{ number_format($aiPlan->price, 0, ',', '.') }}
                        </span>
                    </div>

                    {{-- Features included --}}
                    <div class="mt-6 space-y-3.5">
                        <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Fitur Termasuk:</h3>
                        <div class="flex items-start gap-3 text-slate-500 text-xs">
                            <div class="w-5 h-5 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                            </div>
                            <span class="font-medium">AI Auto Reply & Chat Cerdas</span>
                        </div>
                        <div class="flex items-start gap-3 text-slate-500 text-xs">
                            <div class="w-5 h-5 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                            </div>
                            <span class="font-medium">Knowledge Base AI terintegrasi</span>
                        </div>
                        @if($aiPlan->vision_limit > 0 || $aiPlan->hasUnlimitedVision())
                            <div class="flex items-start gap-3 text-slate-500 text-xs">
                                <div class="w-5 h-5 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                </div>
                                <span class="font-medium">
                                    {{ $aiPlan->hasUnlimitedVision() ? 'Unlimited Vision AI' : $aiPlan->vision_limit . ' Kredit Vision AI/bln' }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Safe Checkout --}}
                <div class="bg-slate-100/50 rounded-2xl border border-slate-200/40 p-4 flex items-center gap-3">
                    <i data-lucide="shield-check" class="w-6 h-6 text-purple-600 shrink-0"></i>
                    <div>
                        <h4 class="text-xs font-bold text-slate-800">Pembayaran 100% Aman</h4>
                        <p class="text-[10px] text-slate-400 font-medium">Pembayaran dilakukan via transfer manual ke rekening resmi NexaBot AI dan diverifikasi admin.</p>
                    </div>
                </div>
            </div>

            {{-- Right: Payment Methods Selection --}}
            <div class="lg:col-span-7">
                <form action="{{ route('ai.checkout.process', $aiPlan->slug) }}" method="POST" class="bg-white rounded-3xl border border-slate-100 shadow-[0_10px_30px_rgba(15,23,42,0.02)] p-6 md:p-8 space-y-6">
                    @csrf
                    @if($aiPlan->price > 0)
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">Pilih Rekening Transfer Manual</h2>
                            <p class="text-xs text-slate-400 mt-0.5 font-medium">Pilih bank atau e-wallet tujuan transfer, lalu unggah bukti pembayaran Anda.</p>
                        </div>

                        @if($activeSub && $activeSub->aiPlan && $aiPlan->id !== $activeSub->ai_plan_id)
                            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800 flex items-start gap-2.5">
                                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="font-bold">Perhatian Upgrade Paket AI ({{ $activeSub->aiPlan->name }} &rarr; {{ $aiPlan->name }})</p>
                                    <p class="mt-0.5 leading-relaxed">Setelah paket AI berhasil di-upgrade ke <strong>{{ $aiPlan->name }}</strong>, paket tidak dapat dikembalikan (downgrade) ke paket AI sebelumnya.</p>
                                </div>
                            </div>
                        @endif

                        {{-- Grouped Payment Channels --}}
                        @php
                            $groupedChannels = collect($channels)->groupBy('group');
                        @endphp

                        <div class="space-y-6">
                            @foreach($groupedChannels as $group => $methods)
                                <div class="space-y-3">
                                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">{{ $group }}</h3>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        @foreach($methods as $method)
                                            <label class="relative flex items-center p-4 border border-slate-200 rounded-2xl cursor-pointer hover:bg-slate-50 transition-all duration-200 group-label">
                                                <input type="radio" name="payment_method" value="{{ $method['code'] }}" class="peer hidden" required />
                                                
                                                {{-- Custom Active Border overlay --}}
                                                <div class="absolute inset-0 border-2 border-transparent peer-checked:border-purple-500 rounded-2xl pointer-events-none transition-all duration-150"></div>

                                                <div class="flex items-center justify-between w-full">
                                                    <div class="flex items-center gap-3">
                                                        {{-- Radio circle --}}
                                                        <div class="w-4 h-4 rounded-full border-2 border-slate-200 peer-checked:border-purple-500 flex items-center justify-center shrink-0">
                                                            <div class="w-2 h-2 rounded-full bg-purple-550 scale-0 peer-checked:scale-100 transition-all duration-150"></div>
                                                        </div>
                                                        <div>
                                                            <div class="text-xs font-bold text-slate-800">{{ $method['name'] }}</div>
                                                            @if(isset($method['fee']) && $method['fee'] > 0)
                                                                <div class="text-[9px] text-slate-400 mt-0.5 font-semibold">+ Biaya Rp {{ number_format($method['fee'], 0, ',', '.') }}</div>
                                                            @else
                                                                <div class="text-[9px] text-purple-600 mt-0.5 font-bold">Bebas Biaya Admin</div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Submit checkout --}}
                        <div class="pt-4">
                            <button type="submit" class="w-full flex items-center justify-center gap-2 px-6 py-4 rounded-2xl bg-purple-600 text-white font-extrabold text-sm hover:bg-purple-700 active:scale-[0.99] transition-all shadow-md shadow-purple-600/10">
                                <i data-lucide="credit-card" class="w-4 h-4"></i>
                                Bayar Sekarang (Rp {{ number_format($aiPlan->price, 0, ',', '.') }})
                            </button>
                        </div>
                    @else
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">Metode Aktivasi Instan</h2>
                            <p class="text-xs text-slate-400 mt-0.5 font-medium">Paket gratis tidak memerlukan informasi pembayaran.</p>
                        </div>

                        <div class="space-y-6">
                            <div class="space-y-3">
                                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Aktivasi Gratis</h3>
                                <div class="grid grid-cols-1 gap-3">
                                    <label class="relative flex items-center p-4 border border-purple-500 bg-purple-50/10 rounded-2xl cursor-pointer transition-all duration-200">
                                        <input type="radio" name="payment_method" value="free" checked class="hidden" />
                                        
                                        <div class="flex items-center justify-between w-full">
                                            <div class="flex items-center gap-3">
                                                {{-- Radio circle --}}
                                                <div class="w-4 h-4 rounded-full border-2 border-purple-500 flex items-center justify-center shrink-0">
                                                    <div class="w-2 h-2 rounded-full bg-purple-500 scale-100 transition-all duration-150"></div>
                                                </div>
                                                <div>
                                                    <div class="text-xs font-bold text-slate-800">Aktivasi Paket {{ $aiPlan->name }} (Free)</div>
                                                    <div class="text-[9px] text-purple-600 mt-0.5 font-bold">Selalu Gratis, Tanpa Biaya</div>
                                                </div>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4">
                            <button type="submit" class="w-full flex items-center justify-center gap-2 px-6 py-4 rounded-2xl bg-purple-600 text-white font-extrabold text-sm hover:bg-purple-700 active:scale-[0.99] transition-all shadow-md shadow-purple-600/10">
                                <i data-lucide="check-circle" class="w-4 h-4"></i>
                                Aktifkan Sekarang (Gratis)
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </main>

    <script>
        // Simple client side logic to manage custom radio border colors
        document.querySelectorAll('input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // Reset all borders
                document.querySelectorAll('.group-label').forEach(label => {
                    label.classList.remove('border-purple-500', 'bg-purple-50/10');
                    label.classList.add('border-slate-200');
                    
                    const radioCircle = label.querySelector('.w-4.h-4');
                    if (radioCircle) {
                        radioCircle.classList.remove('border-purple-500');
                        radioCircle.classList.add('border-slate-200');
                        const dot = radioCircle.querySelector('div');
                        if (dot) dot.classList.add('scale-0');
                    }
                });

                // Apply active styles to the selected one
                if (this.checked) {
                    const label = this.closest('label');
                    label.classList.remove('border-slate-200');
                    label.classList.add('border-purple-500', 'bg-purple-50/10');
                    
                    const radioCircle = label.querySelector('.w-4.h-4');
                    if (radioCircle) {
                        radioCircle.classList.remove('border-slate-200');
                        radioCircle.classList.add('border-purple-500');
                        const dot = radioCircle.querySelector('div');
                        if (dot) dot.classList.remove('scale-0');
                    }
                }
            });
        });

        // Initialize Lucide Icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</body>

</html>
