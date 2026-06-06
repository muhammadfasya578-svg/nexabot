<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun NexaBot Aktif! 🎉</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Tailwind CSS (via CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        outfit: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                        }
                    }
                }
            }
        }
    </script>
    <!-- Confetti Library -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <style>
        /* Custom pulsing animations */
        @keyframes custom-pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.95; }
        }
        .animate-celebrate-pulse {
            animation: custom-pulse 3s infinite ease-in-out;
        }
        /* Reveal animation for badges */
        @keyframes reveal {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .reveal-item {
            animation: reveal 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-emerald-50/50 via-white to-slate-100/80 min-h-screen flex items-center justify-center p-4 overflow-x-hidden font-sans select-none" style="max-width:100vw;">

    <div class="max-w-xl w-full text-center relative z-10 overflow-hidden">
        
        <!-- Glowing Ambient Lights in background -->
        <div class="absolute -top-16 -left-16 w-56 h-56 sm:w-72 sm:h-72 bg-emerald-200/40 rounded-full blur-3xl -z-10 pointer-events-none"></div>
        <div class="absolute -bottom-16 -right-16 w-56 h-56 sm:w-72 sm:h-72 bg-blue-200/30 rounded-full blur-3xl -z-10 pointer-events-none"></div>

        <!-- Celebration Card -->
        <div class="bg-white/90 backdrop-blur-xl border border-slate-100 rounded-[28px] sm:rounded-[32px] p-6 sm:p-8 md:p-12 shadow-[0_32px_64px_-12px_rgba(15,23,42,0.08)] relative overflow-hidden">
            
            <!-- Success Animated Checkmark Circle -->
            <div class="flex justify-center mb-8">
                <div class="w-24 h-24 rounded-full bg-emerald-50 flex items-center justify-center relative animate-celebrate-pulse">
                    <!-- Outer glowing ring -->
                    <div class="absolute inset-0 rounded-full border-4 border-emerald-500/20 animate-ping" style="animation-duration: 2s;"></div>
                    <!-- Inner Circle -->
                    <div class="w-18 h-18 rounded-full bg-emerald-500 flex items-center justify-center shadow-lg shadow-emerald-500/25">
                        <i data-lucide="check" class="w-10 h-10 text-white stroke-[3]"></i>
                    </div>
                </div>
            </div>

            <!-- Congratulatory Title -->
            <h1 class="font-outfit text-2xl sm:text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                Selamat! Akun NexaBot <br class="hidden sm:inline" />
                <span class="bg-gradient-to-r from-emerald-600 to-teal-500 bg-clip-text text-transparent">Telah Aktif Sepenuhnya</span> 🎉
            </h1>

            <!-- Subtext -->
            <p class="text-sm md:text-base text-slate-500 font-medium mt-4 leading-relaxed max-w-md mx-auto">
                Luar biasa! Seluruh langkah aktivasi dasar asisten AI Anda telah selesai dikonfigurasi dengan sempurna. Kini sistem auto-reply Anda siap melayani pelanggan.
            </p>

            <!-- Completed Checklist Stats Dashboard -->
            <div class="bg-slate-50/50 border border-slate-100 rounded-2xl p-5 mt-8 text-left space-y-3">
                <h4 class="text-xs font-extrabold text-slate-400 uppercase tracking-widest mb-1">Status Integrasi Aktif</h4>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="flex items-center gap-2.5 text-xs font-bold text-slate-700 reveal-item" style="animation-delay: 0.1s;">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                        </span>
                        <span>WhatsApp Connected</span>
                    </div>
                    <div class="flex items-center gap-2.5 text-xs font-bold text-slate-700 reveal-item" style="animation-delay: 0.2s;">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                        </span>
                        <span>AI Settings Gateway</span>
                    </div>
                    <div class="flex items-center gap-2.5 text-xs font-bold text-slate-700 reveal-item" style="animation-delay: 0.3s;">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                        </span>
                        <span>Data Bisnis Terlatih</span>
                    </div>
                    <div class="flex items-center gap-2.5 text-xs font-bold text-slate-700 reveal-item" style="animation-delay: 0.4s;">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                        </span>
                        <span>Campaign Follow-Up</span>
                    </div>
                </div>
            </div>

            <!-- Action Button Form -->
            <form action="{{ route('dashboard.onboarding.complete-checklist') }}" method="POST" class="mt-8">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 py-4 px-6 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white rounded-2xl font-bold text-sm shadow-xl shadow-emerald-500/20 hover:shadow-emerald-600/20 transition-all duration-300 hover:scale-[1.02] active:scale-[0.98] cursor-pointer">
                    <span>Lanjutkan ke Dashboard</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>

        </div>
    </div>

    <script>
        // Trigger confettis on load
        window.addEventListener('DOMContentLoaded', () => {
            // Lucide Init
            lucide.createIcons();

            // Fireworks confetti style
            var duration = 5 * 1000;
            var animationEnd = Date.now() + duration;
            var defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 1000 };

            function randomInRange(min, max) {
              return Math.random() * (max - min) + min;
            }

            var interval = setInterval(function() {
              var timeLeft = animationEnd - Date.now();

              if (timeLeft <= 0) {
                return clearInterval(interval);
              }

              var particleCount = 50 * (timeLeft / duration);
              // since particles fall down, animate a bit higher than they would
              confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } }));
              confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } }));
            }, 250);

            // Trigger center burst first
            confetti({
                particleCount: 150,
                spread: 80,
                origin: { y: 0.6 }
            });
        });
    </script>
</body>
</html>
