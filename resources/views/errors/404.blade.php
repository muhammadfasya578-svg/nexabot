<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Halaman Tidak Ditemukan (404) — NexaBot AI</title>
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: radial-gradient(circle at 50% 50%, #f8fafc 0%, #f1f5f9 100%);
            color: #0f172a;
        }
        .whatsapp-gradient-text {
            background: linear-gradient(135deg, #128C7E 0%, #16a34a 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .whatsapp-btn-gradient {
            background: linear-gradient(135deg, #128C7E 0%, #16a34a 100%);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .whatsapp-btn-gradient:hover {
            opacity: 0.95;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -10px rgba(22, 163, 74, 0.4);
        }
        .glow-effect {
            position: absolute;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(22, 163, 74, 0.08) 0%, rgba(22, 163, 74, 0) 70%);
            border-radius: 50%;
            z-index: 0;
            pointer-events: none;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col justify-between items-center relative overflow-hidden px-4">
    <!-- Glow Decorative Elements -->
    <div class="glow-effect" style="top: -10%; left: -10%;"></div>
    <div class="glow-effect" style="bottom: -10%; right: -10%;"></div>

    <!-- Header Logo -->
    <header class="py-8 z-10">
        <a href="/" class="flex items-center gap-2.5 hover:opacity-90 transition">
            <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-10 w-auto object-contain" alt="NexaBot AI Logo" />
            <span class="font-extrabold text-lg text-slate-900">NexaBot <span class="text-green-600">AI</span></span>
        </a>
    </header>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col items-center justify-center text-center max-w-md z-10 py-12">
        <!-- Error Illustration / Number -->
        <div class="relative mb-6 select-none">
            <h1 class="text-[130px] font-black leading-none tracking-tighter whatsapp-gradient-text opacity-90 drop-shadow-sm">
                404
            </h1>
            <div class="absolute inset-0 flex items-center justify-center mt-6">
                <div class="h-16 w-16 bg-white border border-slate-100 rounded-2xl shadow-xl flex items-center justify-center rotate-6 animate-bounce">
                    <i data-lucide="compass" class="w-8 h-8 text-green-600 animate-spin" style="animation-duration: 8s;"></i>
                </div>
            </div>
        </div>

        <!-- Heading & Description -->
        <h2 class="text-2xl font-extrabold text-slate-800 tracking-tight mb-3">
            Halaman Tidak Ditemukan
        </h2>
        <p class="text-slate-500 text-sm leading-relaxed mb-8">
            Waduh! Sepertinya halaman yang Anda cari tidak ada atau telah dipindahkan. Mari kembali ke rute yang aman.
        </p>

        <!-- CTAs -->
        <div class="flex flex-col sm:flex-row gap-3.5 w-full">
            <a href="{{ Auth::check() ? route('dashboard') : '/' }}" class="whatsapp-btn-gradient text-white font-bold text-xs py-3.5 px-6 rounded-2xl flex items-center justify-center gap-2 shadow-md">
                <i data-lucide="home" class="w-4 h-4"></i>
                {{ Auth::check() ? 'Kembali ke Dashboard' : 'Kembali ke Beranda' }}
            </a>
            <button onclick="history.back()" class="border border-slate-200 hover:bg-slate-50 text-slate-600 font-bold text-xs py-3.5 px-6 rounded-2xl flex items-center justify-center gap-2 transition duration-200">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Halaman Sebelumnya
            </button>
        </div>
    </main>

    <!-- Footer -->
    <footer class="py-8 text-xs text-slate-400 font-medium z-10">
        &copy; {{ date('Y') }} NexaBot AI. Hak Cipta Dilindungi.
    </footer>

    <script>
        // Initialize Lucide Icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</body>

</html>
