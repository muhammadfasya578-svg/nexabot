<section class="reveal-on-scroll py-20 relative overflow-hidden" id="founding-partner-portal">
    <!-- Ambient Background Glows -->
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] rounded-full glow-spot-green opacity-40 pointer-events-none"></div>

    <div class="relative glass-panel rounded-3xl p-8 md:p-12 lg:p-16 border border-emerald-500/10 shadow-xl overflow-hidden bg-white/60 dark:bg-slate-900/40">
        <!-- Subtle tech grid/stripes on card background -->
        <div class="absolute inset-0 opacity-[0.02] pointer-events-none bg-[radial-gradient(#16a34a_1px,transparent_1px)] [background-size:16px_16px]"></div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center relative z-10">
            <!-- Left Side: Copywriting -->
            <div class="lg:col-span-7 space-y-6">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold text-emerald-600 bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-500/20 uppercase tracking-wider">
                    <i data-lucide="handshake" class="w-3.5 h-3.5"></i>
                    Eksklusif: NexaBot Founding Partner
                </span>

                <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 dark:text-white leading-tight">
                    Membangun Generasi Baru <br class="hidden md:inline"/>
                    <span class="bg-gradient-to-r from-emerald-500 to-emerald-700 bg-clip-text text-transparent">AI Infrastructure</span> di Indonesia
                </h2>

                <p class="text-slate-600 dark:text-slate-300 text-base md:text-lg leading-relaxed">
                    Kami mengundang <strong>20 perusahaan & instansi visioner</strong> untuk bergabung sebagai mitra strategis awal. Dapatkan akses infrastruktur server dedicated kustom, jaminan proteksi harga permanen, dan prioritas request fitur dalam roadmap kami.
                </p>

                <!-- Benefit Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4">
                    <div class="flex items-start gap-3">
                        <div class="p-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 text-emerald-600 border border-emerald-500/10">
                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Proteksi Harga Permanen</h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Garansi harga langganan tetap seumur hidup.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="p-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 text-emerald-600 border border-emerald-500/10">
                            <i data-lucide="cpu" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Dedicated GPU Nodes</h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Kecepatan respon AI ultra-cepat dan tanpa antrean.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="p-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 text-emerald-600 border border-emerald-500/10">
                            <i data-lucide="git-branch" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Co-Development Roadmap</h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Request fitur kustomisasi API langsung ke core developer.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="p-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 text-emerald-600 border border-emerald-500/10">
                            <i data-lucide="users-2" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Prioritas Support 24/7</h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Layanan bantuan khusus langsung dari arsitek solusi kami.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side: CTA Action Visual -->
            <div class="lg:col-span-5 flex flex-col items-center lg:items-end justify-center">
                <div class="w-full max-w-sm p-6 rounded-2xl bg-white/80 dark:bg-slate-900/80 border border-slate-100 dark:border-slate-800 shadow-lg text-center space-y-5">
                    <div class="inline-flex p-3 bg-emerald-50 dark:bg-emerald-950/30 rounded-2xl text-emerald-600 mb-2">
                        <i data-lucide="handshake" class="w-8 h-8 animate-pulse"></i>
                    </div>

                    <div>
                        <span class="text-xs text-slate-400 uppercase tracking-widest font-bold">Kuota Tersisa</span>
                        <div class="text-3xl font-extrabold text-slate-800 dark:text-white mt-1">{{ max(0, 20 - (\Schema::hasTable('founding_partner_requests') ? \App\Models\FoundingPartnerRequest::where('status', 'Approved')->count() : 0)) }} / 20 Slot</div>
                    </div>

                    <a href="{{ route('founding-partner') }}" class="inline-flex items-center justify-center w-full px-6 py-3.5 rounded-xl bg-gradient-to-r from-emerald-500 to-emerald-600 text-white font-bold text-sm tracking-wider hover:from-emerald-600 hover:to-emerald-700 hover:-translate-y-0.5 transition duration-200 shadow-md shadow-emerald-500/20">
                        PELAJARI KEMITRAAN
                        <i data-lucide="arrow-right" class="w-4 h-4 ml-2"></i>
                    </a>
                    
                    <p class="text-[10px] text-slate-400 font-medium">
                        * Terbuka untuk BUMN, Startup, Lembaga Pendidikan, & Enterprise.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
