<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Pembayaran AI Berhasil — NexaBot AI</title>
    <link class="favicon" rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        html, body {
            max-width: 100%;
            overflow-x: hidden;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center p-6 bg-slate-50 relative overflow-hidden">
    {{-- Background glows --}}
    <div class="absolute top-0 left-0 w-96 h-96 bg-purple-200/20 rounded-full blur-3xl -translate-x-1/2 -translate-y-1/2"></div>
    <div class="absolute bottom-0 right-0 w-96 h-96 bg-indigo-200/20 rounded-full blur-3xl translate-x-1/2 translate-y-1/2"></div>

    <div class="w-full max-w-lg relative z-10 animate-fadeIn">
        <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_20px_50px_-12px_rgba(15,23,42,0.06)] overflow-hidden">
            {{-- Header section --}}
            <div class="p-8 text-center bg-gradient-to-b from-purple-50/50 to-white border-b border-slate-50">
                <div class="w-16 h-16 bg-purple-100 text-purple-600 rounded-full flex items-center justify-center mx-auto mb-4 shadow-sm shadow-purple-100 animate-bounce">
                    <i data-lucide="check-circle" class="w-10 h-10"></i>
                </div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pembayaran AI Berhasil!</h1>
                <p class="text-xs text-slate-400 mt-1 font-semibold">Nomor Invoice: {{ $transaction->invoice_number }}</p>
            </div>

            {{-- Detail body --}}
            <div class="p-8 space-y-6">
                <div class="bg-slate-50 rounded-2xl p-5 space-y-3.5">
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-400 font-bold">Paket AI</span>
                        <span class="text-slate-800 font-extrabold">Paket {{ $transaction->aiPlan->name }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-400 font-bold">Metode Pembayaran</span>
                        <span class="text-slate-800 font-extrabold uppercase">{{ str_replace('_', ' ', $transaction->payment_method) }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-400 font-bold">Nominal Pembayaran</span>
                        <span class="text-slate-950 font-extrabold">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</span>
                    </div>
                    @if($activeSub)
                        <div class="h-px bg-slate-200/50 my-1"></div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-400 font-bold">Masa Aktif Mulai</span>
                            <span class="text-slate-800 font-bold">{{ $activeSub->started_at?->format('d M Y') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-400 font-bold">Masa Aktif Berakhir</span>
                            <span class="text-purple-600 font-extrabold">{{ $activeSub->expired_at?->format('d M Y') }}</span>
                        </div>
                    @endif
                </div>

                {{-- Action Button --}}
                <div class="space-y-3">
                    <a href="{{ route('dashboard.ai-subscription.index') }}" class="w-full flex items-center justify-center gap-2 px-6 py-3.5 bg-purple-600 text-white hover:bg-purple-700 active:scale-[0.98] rounded-2xl font-extrabold text-sm transition-all shadow-md shadow-purple-600/10">
                        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                        Masuk Ke Dashboard AI
                    </a>
                    <p class="text-[11px] text-slate-400 font-semibold">
                        Otomatis dialihkan ke dashboard AI dalam <span id="redirect-seconds" class="font-bold text-purple-600 tabular-nums">5</span> detik...
                    </p>
                </div>
            </div>

            {{-- Footer inside card --}}
            <div class="px-8 py-4 bg-slate-50/50 border-t border-slate-50 flex items-center justify-between text-[10px] text-slate-400 font-bold">
                <span>© 2026 NexaBot AI.</span>
                <a href="{{ route('dashboard.ai-subscription.billing') }}" class="hover:text-purple-600 transition">Riwayat Transaksi AI</a>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide Icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        let sec = 5;
        const secEl = document.getElementById('redirect-seconds');
        const redirectTimer = setInterval(() => {
            sec--;
            if (secEl) secEl.textContent = Math.max(0, sec);
            if (sec <= 0) {
                clearInterval(redirectTimer);
                window.location.href = "{{ route('dashboard.ai-subscription.index') }}";
            }
        }, 1000);
    </script>
</body>

</html>
