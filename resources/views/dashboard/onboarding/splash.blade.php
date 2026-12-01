{{-- SPLASH SCREEN — auto-dismisses after 2.5s --}}
<div id="splash-screen" class="fixed inset-0 z-[99999] flex flex-col items-center justify-center bg-white transition-opacity duration-700">
    {{-- Subtle background pattern --}}
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -right-40 w-[500px] h-[500px] rounded-full bg-emerald-50 opacity-60"></div>
        <div class="absolute -bottom-40 -left-40 w-[400px] h-[400px] rounded-full bg-green-50 opacity-50"></div>
    </div>

    <div class="relative z-10 flex flex-col items-center gap-6 splash-content" style="opacity:0; transform:scale(0.9)">
        {{-- Logo --}}
        <div class="flex items-center gap-3">
            <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-12 w-auto" alt="NexaBot" />
            <span class="text-2xl font-extrabold text-slate-800 tracking-tight">Nexa<span class="text-emerald-600">Bot</span></span>
        </div>

        {{-- Loading bar --}}
        <div class="w-48 h-1 bg-slate-100 rounded-full overflow-hidden">
            <div id="splash-bar" class="h-full bg-gradient-to-r from-emerald-500 to-green-400 rounded-full" style="width:0%; transition: width 2.2s cubic-bezier(0.4,0,0.2,1)"></div>
        </div>

        <p class="text-sm text-slate-400 font-medium">Mempersiapkan Asisten AI Anda...</p>
    </div>
</div>

<style>
    @keyframes splashReveal { to { opacity:1; transform:scale(1); } }
    .splash-content { animation: splashReveal 0.6s 0.15s ease-out forwards; }
</style>

<script>
    (function () {
        const runSplash = () => {
            const bar = document.getElementById('splash-bar');
            if (bar) requestAnimationFrame(() => bar.style.width = '100%');
            setTimeout(() => {
                const s = document.getElementById('splash-screen');
                if (s) {
                    s.style.opacity = '0';
                    setTimeout(() => s.remove(), 700);
                }
            }, 2500);
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', runSplash);
        } else {
            runSplash();
        }
    })();
</script>
