<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Pembayaran AI Tertunda — NexaBot AI</title>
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
    <div class="absolute top-0 left-0 w-96 h-96 bg-amber-200/20 rounded-full blur-3xl -translate-x-1/2 -translate-y-1/2"></div>
    <div class="absolute bottom-0 right-0 w-96 h-96 bg-yellow-200/20 rounded-full blur-3xl translate-x-1/2 translate-y-1/2"></div>

    <div class="w-full max-w-lg relative z-10 animate-fadeIn">
        @if(session('success'))
            <div
                class="mb-4 flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                <i data-lucide="check-circle" class="w-4 h-4 shrink-0"></i>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div
                class="mb-4 flex items-center gap-2 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
                <i data-lucide="x-circle" class="w-4 h-4 shrink-0"></i>
                {{ session('error') }}
            </div>
        @endif

        @if(session('warning'))
            <div
                class="mb-4 flex items-center gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-700">
                <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0"></i>
                {{ session('warning') }}
            </div>
        @endif

        <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_20px_50px_-12px_rgba(15,23,42,0.06)] overflow-hidden">
            {{-- Header section --}}
            <div class="p-8 text-center bg-gradient-to-b from-amber-50/50 to-white border-b border-slate-50">
                <div class="w-16 h-16 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mx-auto mb-4 shadow-sm shadow-amber-100 animate-pulse">
                    <i data-lucide="clock" class="w-10 h-10"></i>
                </div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Menunggu Pembayaran AI</h1>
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
                        <span class="text-slate-400 font-bold">Total Tagihan</span>
                        <span class="text-slate-950 font-extrabold text-sm">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-400 font-bold">Metode Pembayaran</span>
                        <span class="text-slate-800 font-extrabold uppercase">{{ str_replace('_', ' ', $transaction->payment_method) }}</span>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-6 space-y-4">
                    <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <i data-lucide="info" class="w-4 h-4 text-amber-500"></i>
                        Petunjuk Pembayaran:
                    </h3>
                    @if (str_starts_with($transaction->payment_method, 'manual_'))
                        <div class="bg-amber-50/50 rounded-2xl border border-amber-100 p-4 space-y-3">
                            @if ($transaction->payment_method === 'manual_seabank')
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-orange-600">SeaBank</span>
                                    <span class="text-xs font-bold text-slate-800">Transfer Manual</span>
                                </div>
                                <div class="text-xs text-slate-600 font-semibold space-y-1">
                                    <p>No. Rekening: <span class="text-slate-900 font-bold">9013 36566350</span></p>
                                    <p>Atas Nama: <span class="text-slate-900 font-bold">Muhammad Fasya'a Khoirul Jamil</span></p>
                                </div>
                            @elseif ($transaction->payment_method === 'manual_dana')
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-sky-500">DANA</span>
                                    <span class="text-xs font-bold text-slate-800">Transfer Manual</span>
                                </div>
                                <div class="text-xs text-slate-600 font-semibold space-y-1">
                                    <p>Nomor DANA: <span class="text-slate-900 font-bold">089605309300</span></p>
                                    <p>Atas Nama: <span class="text-slate-900 font-bold">Muhammad Fasya'a Khoirul Jamil</span></p>
                                </div>
                            @endif
                            <div class="text-[10px] text-slate-500 leading-relaxed pt-2 border-t border-amber-200/50">
                                <strong>Langkah Konfirmasi:</strong><br>
                                1. Transfer sesuai dengan nominal total <strong>Rp
                                    {{ number_format($transaction->amount, 0, ',', '.') }}</strong>.<br>
                                2. Simpan bukti transfer Anda.<br>
                                3. Unggah bukti transfer menggunakan formulir di bawah ini.<br>
                                4. Tunggu verifikasi oleh Admin, atau hubungi CS WhatsApp untuk aktivasi lebih cepat.
                            </div>
                        </div>

                        {{-- Payment Proof Upload Form --}}
                        <div class="border-t border-slate-100 pt-4">
                            @if ($transaction->proof_of_payment)
                                <div class="p-4 bg-emerald-50 rounded-2xl border border-emerald-100 space-y-2">
                                    <div class="flex items-center gap-2 text-emerald-800 font-bold text-xs">
                                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                                        Bukti Transfer Telah Diunggah
                                    </div>
                                    <p class="text-[10px] text-emerald-700/80 leading-relaxed">
                                        Bukti transfer Anda telah dikirim dan sedang diverifikasi oleh admin. Anda dapat mengunggah ulang jika bukti sebelumnya salah.
                                    </p>
                                    <a href="{{ asset($transaction->proof_of_payment) }}" target="_blank"
                                        class="inline-flex items-center gap-1 text-[11px] text-emerald-600 hover:text-emerald-800 font-bold underline">
                                        <i data-lucide="image" class="w-3.5 h-3.5"></i> Lihat Bukti Terunggah
                                    </a>
                                </div>
                            @endif

                            <form action="{{ route('ai.payment.upload-proof') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-3">
                                @csrf
                                <input type="hidden" name="invoice" value="{{ $transaction->invoice_number }}">
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-bold text-slate-700">
                                        {{ $transaction->proof_of_payment ? 'Ganti Bukti Transfer:' : 'Upload Bukti Transfer:' }}
                                    </label>
                                    <input type="file" name="proof_of_payment" accept="image/*" required 
                                        class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-200 rounded-xl p-2 bg-slate-50 cursor-pointer">
                                </div>
                                <button type="submit" class="w-full flex items-center justify-center gap-2 px-6 py-2.5 bg-purple-600 hover:bg-purple-750 text-white rounded-xl font-bold text-xs transition duration-200">
                                    <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                                    Kirim Bukti Pembayaran
                                </button>
                            </form>
                        </div>
                    @else
                        <p class="text-xs text-slate-500 leading-relaxed font-medium">
                            Silakan selesaikan pembayaran Anda menggunakan aplikasi mobile banking atau e-wallet pilihan
                            Anda sesuai instruksi pembayaran dari link transaksi resmi. Setelah pembayaran lunas, status
                            Anda akan berubah menjadi aktif secara instan.
                        </p>
                    @endif
                </div>

                {{-- Action Button --}}
                <div class="space-y-3 pt-4">
                    @if($transaction->payment_url && !str_starts_with($transaction->payment_method, 'manual_'))
                        <a href="{{ $transaction->payment_url }}" target="_blank" class="w-full flex items-center justify-center gap-2 px-6 py-3.5 bg-purple-600 text-white hover:bg-purple-700 active:scale-[0.98] rounded-2xl font-extrabold text-sm transition-all shadow-md shadow-purple-600/10">
                            <i data-lucide="external-link" class="w-4 h-4"></i>
                            Bayar Sekarang
                        </a>
                    @endif
                    <a href="{{ route('dashboard.ai-subscription.index') }}" class="w-full flex items-center justify-center gap-2 px-6 py-3.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-650 rounded-2xl font-extrabold text-sm transition-all">
                        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                        Kembali ke Dashboard AI
                    </a>
                </div>
            </div>

            {{-- Footer inside card --}}
            <div class="px-8 py-4 bg-slate-50/50 border-t border-slate-50 flex items-center justify-between text-[10px] text-slate-400 font-bold">
                <span>© 2026 NexaBot AI.</span>
                <a href="{{ route('dashboard.ai-subscription.billing') }}" class="hover:text-purple-600 transition">Riwayat Transaksi</a>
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
