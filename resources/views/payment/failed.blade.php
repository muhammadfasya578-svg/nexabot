<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Pembayaran Gagal — NexaBot AI</title>
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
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
    <div class="absolute top-0 left-0 w-96 h-96 bg-red-100/20 rounded-full blur-3xl -translate-x-1/2 -translate-y-1/2"></div>

    <div class="w-full max-w-lg relative z-10 animate-fadeIn">
        <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_20px_50px_-12px_rgba(15,23,42,0.06)] overflow-hidden">
            {{-- Header --}}
            <div class="p-8 text-center bg-gradient-to-b from-red-50/50 to-white border-b border-slate-50">
                <div class="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-4 shadow-sm">
                    <i data-lucide="x-circle" class="w-10 h-10"></i>
                </div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pembayaran Gagal!</h1>
                <p class="text-xs text-slate-400 mt-1 font-semibold">Transaksi Anda tidak dapat kami konfirmasi.</p>
            </div>

            {{-- Detail body --}}
            <div class="p-8 space-y-6">
                @if($transaction)
                    <div class="bg-slate-50 rounded-2xl p-5 space-y-3">
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-400 font-bold">Nomor Invoice</span>
                            <span class="text-slate-800 font-extrabold">{{ $transaction->invoice_number }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-400 font-bold">Nominal Pembayaran</span>
                            <span class="text-slate-800 font-extrabold">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endif

                {{-- Action Buttons --}}
                <div class="space-y-3">
                    @if($transaction)
                        <a href="{{ route('checkout', $transaction->package->slug) }}" class="w-full flex items-center justify-center gap-2 px-6 py-3.5 bg-red-600 text-white hover:bg-red-700 active:scale-[0.98] rounded-2xl font-extrabold text-sm transition-all shadow-md shadow-red-600/10">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                            Coba Pembayaran Lagi
                        </a>
                    @endif
                    <a href="{{ route('dashboard.subscription') }}" class="w-full flex items-center justify-center gap-2 px-6 py-3.5 border border-slate-200 text-slate-700 hover:bg-slate-50 active:scale-[0.98] rounded-2xl font-bold text-sm transition-all">
                        Pilih Paket Berbeda
                    </a>
                </div>
            </div>

            {{-- Footer inside card --}}
            <div class="px-8 py-4 bg-slate-50/50 border-t border-slate-50 text-center text-[10px] text-slate-400 font-bold">
                <span>© 2026 NexaBot AI. Semua Hak Dilindungi.</span>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide Icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</body>

</html>
