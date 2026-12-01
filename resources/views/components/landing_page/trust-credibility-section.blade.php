<section class="my-24 lg:my-32 relative reveal-on-scroll" id="trust-credibility">
    <div class="grid gap-12 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:gap-16">
        <!-- LEFT COLUMN: Content, Stats & Use Cases -->
        <div class="space-y-8 lg:max-w-2xl">
            <!-- Micro copy badge -->
            <div class="flex flex-col gap-3">
                <div
                    class="inline-flex items-center self-start gap-2 rounded-full bg-emerald-50 px-5 py-2 text-xs font-semibold tracking-[0.18em] text-emerald-700 ring-1 ring-emerald-500/15 shadow-sm uppercase transition-all duration-300 hover:bg-emerald-100/50">
                    <span class="inline-block h-2 w-2 rounded-full bg-emerald-500"></span>
                    <span>Automasi Skala Bisnis</span>
                </div>
                <h2 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-[#0f172a] leading-[1.15]">
                    Dipercaya untuk Mengembangkan <br class="hidden sm:inline" />
                    <span class="bg-gradient-to-r from-emerald-600 to-green-500 bg-clip-text text-transparent">Automasi
                        Chatbot WhatsApp AI Modern</span>
                </h2>
                <p class="text-slate-600 text-sm sm:text-base leading-relaxed max-w-xl">
                    NexaBot AI adalah platform Chatbot WhatsApp AI yang membantu bisnis membalas pesan otomatis,
                    melakukan follow up customer, mengirim broadcast WhatsApp, dan mengelola operasional bisnis secara
                    real-time.
                </p>
            </div>

            <!-- Trust Badges -->
            <div class="space-y-3">
                <p class="text-xs font-medium uppercase tracking-[0.2em] text-slate-400">Core Capabilities</p>
                <div class="flex flex-wrap gap-2.5">
                    @php
                        $trustBadges = [
                            ['label' => 'AI Powered', 'icon' => 'cpu'],
                            ['label' => 'WhatsApp Automation', 'icon' => 'message-square'],
                            ['label' => 'Workflow System', 'icon' => 'git-branch'],
                            ['label' => 'Real-time Monitoring', 'icon' => 'activity'],
                            ['label' => 'Secure Platform', 'icon' => 'shield'],
                            ['label' => 'Smart Automation', 'icon' => 'zap']
                        ];
                    @endphp
                    @foreach($trustBadges as $badge)
                        <div
                            class="inline-flex items-center gap-2 rounded-full bg-white/80 backdrop-blur-md px-4.5 py-2 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 shadow-[0_2px_12px_rgba(0,0,0,0.03)] transition-all duration-300 hover:ring-emerald-500/40 hover:bg-emerald-50/60 hover:text-emerald-700 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-emerald-500/10">
                            <i data-lucide="{{ $badge['icon'] }}"
                                class="h-4 w-4 text-slate-400 group-hover:text-emerald-500 transition-colors"></i>
                            <span>{{ $badge['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Modern Stats Counters -->
            <div class="grid grid-cols-2 gap-4 sm:gap-6">
                <!-- Card 1 -->
                <div
                    class="group rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-[0_12px_36px_rgba(15,23,42,0.03)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_48px_rgba(16,185,129,0.06)] hover:border-emerald-500/20 relative overflow-hidden">
                    <div
                        class="absolute -right-6 -top-6 h-12 w-12 rounded-full bg-emerald-500/5 blur-md group-hover:bg-emerald-500/10 transition-all duration-500">
                    </div>
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/5 group-hover:bg-emerald-500 group-hover:text-white transition-all duration-300">
                            <i data-lucide="clock" class="h-5 w-5"></i>
                        </div>
                        <span
                            class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-emerald-700 transition-colors">Automation
                            Active</span>
                    </div>
                    <div class="mt-4">
                        <span
                            class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 font-sans counter-value"
                            data-target="24">0</span><span
                            class="text-2xl sm:text-3xl font-bold tracking-tight text-emerald-600">/7</span>
                        <p class="mt-2 text-xs text-slate-500 leading-relaxed">WhatsApp Auto Reply</p>
                    </div>
                </div>

                <!-- Card 2 -->
                <div
                    class="group rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-[0_12px_36px_rgba(15,23,42,0.03)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_48px_rgba(16,185,129,0.06)] hover:border-emerald-500/20 relative overflow-hidden">
                    <div
                        class="absolute -right-6 -top-6 h-12 w-12 rounded-full bg-emerald-500/5 blur-md group-hover:bg-emerald-500/10 transition-all duration-500">
                    </div>
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/5 group-hover:bg-emerald-500 group-hover:text-white transition-all duration-300">
                            <i data-lucide="zap" class="h-5 w-5"></i>
                        </div>
                        <span
                            class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-emerald-700 transition-colors">Faster
                            Response</span>
                    </div>
                    <div class="mt-4">
                        <span
                            class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 font-sans counter-value"
                            data-target="80">99.8</span><span
                            class="text-2xl sm:text-3xl font-bold tracking-tight text-emerald-600">%</span>
                        <p class="mt-2 text-xs text-slate-500 leading-relaxed">AI Response Accuracy</p>
                    </div>
                </div>

                <!-- Card 3 -->
                <div
                    class="group rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-[0_12px_36px_rgba(15,23,42,0.03)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_48px_rgba(16,185,129,0.06)] hover:border-emerald-500/20 relative overflow-hidden">
                    <div
                        class="absolute -right-6 -top-6 h-12 w-12 rounded-full bg-emerald-500/5 blur-md group-hover:bg-emerald-500/10 transition-all duration-500">
                    </div>
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/5 group-hover:bg-emerald-500 group-hover:text-white transition-all duration-300">
                            <i data-lucide="users" class="h-5 w-5"></i>
                        </div>
                        <span
                            class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-emerald-700 transition-colors">Users Registered</span>
                    </div>
                    <div class="mt-4">
                        <span
                            class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 font-sans counter-value"
                            data-target="{{ $userCount ?? 0 }}">0</span>
                        <p class="mt-2 text-xs text-slate-500 leading-relaxed">Pengguna Terdaftar</p>
                    </div>
                </div>

                <!-- Card 4 -->
                <div
                    class="group rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-[0_12px_36px_rgba(15,23,42,0.03)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_48px_rgba(16,185,129,0.06)] hover:border-emerald-500/20 relative overflow-hidden">
                    <div
                        class="absolute -right-6 -top-6 h-12 w-12 rounded-full bg-emerald-500/5 blur-md group-hover:bg-emerald-500/10 transition-all duration-500">
                    </div>
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/5 group-hover:bg-emerald-500 group-hover:text-white transition-all duration-300">
                            <i data-lucide="activity" class="h-5 w-5"></i>
                        </div>
                        <span
                            class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-emerald-700 transition-colors">Active Accounts</span>
                    </div>
                    <div class="mt-4">
                        <span
                            class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 font-sans counter-value"
                            data-target="{{ $activeSubscriptionCount ?? 0 }}">0</span>
                        <p class="mt-2 text-xs text-slate-500 leading-relaxed">Akun Aktif saat ini</p>
                    </div>
                </div>
            </div>

            <!-- Use Cases: Cocok Untuk -->
            <div class="space-y-3 pt-2">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">Cocok Untuk</span>
                    <div class="h-px flex-1 bg-slate-200/80"></div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @php
                        $useCases = [
                            ['label' => 'UMKM', 'icon' => 'store'],
                            ['label' => 'Online Shop', 'icon' => 'shopping-bag'],
                            ['label' => 'Kampus', 'icon' => 'graduation-cap'],
                            ['label' => 'Sekolah', 'icon' => 'book-open'],
                            ['label' => 'Agency', 'icon' => 'briefcase'],
                            ['label' => 'Customer Service', 'icon' => 'users']
                        ];
                    @endphp
                    @foreach($useCases as $useCase)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3.5 py-1.5 text-xs font-medium text-slate-600 transition-all duration-300 hover:bg-emerald-500 hover:text-white hover:-translate-y-0.5 cursor-default">
                            <i data-lucide="{{ $useCase['icon'] }}" class="h-3.5 w-3.5"></i>
                            <span>{{ $useCase['label'] }}</span>
                        </span>
                    @endforeach
                </div>
            </div>

            <!-- New Mini Testimonial Quote Card -->
            <div
                class="bg-white/60 backdrop-blur-md border border-slate-200/80 shadow-[0_12px_40px_rgba(0,0,0,0.03)] rounded-2xl p-5 mt-8 flex gap-4 items-start relative overflow-hidden transition-all duration-300 hover:shadow-[0_20px_50px_rgba(16,185,129,0.06)] hover:border-emerald-500/10">
                <!-- Top corner tiny green highlight line -->
                <div class="absolute top-0 left-0 w-1.5 h-full bg-gradient-to-b from-emerald-500 to-green-400"></div>

                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-emerald-500/10">
                    <i data-lucide="quote" class="h-5 w-5"></i>
                </div>
                <div class="space-y-2">
                    <p class="text-slate-600 text-xs sm:text-sm italic leading-relaxed">
                        "Sejak menggunakan NexaBot AI, respon customer menjadi lebih cepat dan tidak ada lagi chat yang
                        terlewat. Tim kami bisa fokus pada operasional tanpa khawatir kehilangan calon pelanggan."
                    </p>
                    <div class="flex items-center gap-2">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">WHY BUSINESSES CHOOSE NEXABOT</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Futuristic Dashboard & Workflow Preview -->
        <div class="relative flex flex-col items-center justify-center lg:mt-0">
            <!-- Micro Copy Label -->
            <div
                class="mb-4 inline-flex items-center gap-2 rounded-full bg-slate-900 px-4 py-1.5 text-[10px] sm:text-[10.5px] font-semibold uppercase tracking-[0.12em] text-[#a8f7b2] ring-1 ring-white/10 shadow-md text-center">
                <i data-lucide="monitor" class="h-3.5 w-3.5 shrink-0"></i>
                <span>Modern workflow system for fast-growing businesses</span>
            </div>

            <!-- Main Premium Dark Card -->
            <div
                class="w-full relative overflow-hidden rounded-[2rem] border border-white/[0.08] bg-[#071317] p-6 sm:p-8 shadow-2xl shadow-emerald-950/20 max-w-lg lg:max-w-xl">
                <!-- Ambient glows -->
                <div
                    class="absolute -right-20 -bottom-20 h-48 w-48 rounded-full bg-emerald-500/10 blur-[80px] animate-glow-pulse">
                </div>
                <div class="absolute -left-20 -top-20 h-48 w-48 rounded-full bg-emerald-600/10 blur-[80px] animate-glow-pulse"
                    style="animation-delay: 2s"></div>

                <!-- Top Browser Mockup -->
                <div class="flex items-center justify-between pb-5 border-b border-white/[0.06] mb-6">
                    <div class="flex items-center gap-2">
                        <span class="h-3 w-3 rounded-full bg-[#ff5f56]"></span>
                        <span class="h-3 w-3 rounded-full bg-[#ffbd2e]"></span>
                        <span class="h-3 w-3 rounded-full bg-[#27c93f]"></span>
                        <span class="ml-2 text-xs font-mono text-slate-400 tracking-wider">nexabot-flow-engine.v2</span>
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-[10px] font-medium tracking-wider text-[#a8f7b2] uppercase">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        Live Engine
                    </span>
                </div>

                <!-- NexaBot Workflow Visualizer Container (Symmetrical Tree) -->
                <div class="relative flex flex-col items-center">
                    <!-- Node 1: Trigger -->
                    <div class="w-full max-w-[260px] rounded-2xl border border-white/[0.08] bg-[#0b1b22]/95 p-3.5 shadow-xl flex items-center gap-3 relative z-10">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-400">
                            <i data-lucide="webhook" class="h-4.5 w-4.5"></i>
                        </div>
                        <div class="space-y-0.5 min-w-0">
                            <p class="text-[9px] uppercase tracking-wider text-slate-500 font-bold">Trigger</p>
                            <p class="text-xs font-semibold text-white truncate">Pesan WhatsApp Masuk</p>
                            <span class="inline-flex items-center gap-1.5 text-[9px] font-bold text-emerald-400 font-mono">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                Connected
                            </span>
                        </div>
                    </div>

                    <!-- Connector 1: Trigger -> AI Processor -->
                    <svg class="w-6 h-8 shrink-0" viewBox="0 0 24 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <line x1="12" y1="0" x2="12" y2="32" stroke="rgba(16, 185, 129, 0.2)" stroke-width="2" />
                        <line x1="12" y1="0" x2="12" y2="32" stroke="#10b981" stroke-width="2" class="animate-svg-dash-fast" />
                    </svg>

                    <!-- Node 2: AI Processor -->
                    <div class="w-full max-w-[280px] rounded-2xl border border-emerald-500/35 bg-[#0d262b]/95 p-4 shadow-xl flex items-center gap-3 ring-4 ring-emerald-500/5 relative z-10">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-white shadow-[0_0_15px_rgba(16,185,129,0.4)]">
                            <i data-lucide="bot" class="h-5 w-5 animate-pulse"></i>
                        </div>
                        <div class="space-y-0.5 min-w-0">
                            <p class="text-[9px] uppercase tracking-wider text-emerald-400 font-bold">AI Processor</p>
                            <p class="text-xs font-semibold text-white truncate">NexaBot AI Core</p>
                            <span class="inline-flex items-center gap-1 text-[9px] font-bold text-emerald-400 font-mono animate-pulse">
                                AI Processing
                            </span>
                        </div>
                    </div>

                    <!-- Connector 2: AI Processor -> Action 01 & Action 02 -->
                    <svg class="w-full h-9 hidden sm:block" viewBox="0 0 400 36" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M 200,0 L 200,16 L 100,16 L 100,36" stroke="rgba(16, 185, 129, 0.2)" stroke-width="2" />
                        <path d="M 200,0 L 200,16 L 100,16 L 100,36" stroke="#10b981" stroke-width="2" class="animate-svg-dash" />
                        <path d="M 200,0 L 200,16 L 300,16 L 300,36" stroke="rgba(16, 185, 129, 0.2)" stroke-width="2" />
                        <path d="M 200,0 L 200,16 L 300,16 L 300,36" stroke="#10b981" stroke-width="2" class="animate-svg-dash-slow" />
                    </svg>
                    <div class="h-4 sm:hidden"></div>

                    <!-- Node Row 3: Action Nodes (Split Output) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 w-full relative z-10">
                        <!-- Action A: WhatsApp Response -->
                        <div class="rounded-2xl border border-white/[0.08] bg-[#0b1b22]/95 p-3.5 shadow-xl flex items-center gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#25D366]/10 text-[#25D366]">
                                <i data-lucide="message-square" class="h-4.5 w-4.5"></i>
                            </div>
                            <div class="space-y-0.5 min-w-0">
                                <p class="text-[9px] uppercase tracking-wider text-slate-500 font-bold">Action 01</p>
                                <p class="text-xs font-semibold text-white truncate">Auto Reply Sent</p>
                                <span class="inline-flex items-center text-[8.5px] font-bold text-emerald-400/90 font-mono bg-emerald-500/10 px-1.5 py-0.5 rounded">
                                    Active
                                </span>
                            </div>
                        </div>

                        <!-- Action B: CRM Update -->
                        <div class="rounded-2xl border border-white/[0.08] bg-[#0b1b22]/95 p-3.5 shadow-xl flex items-center gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#107c41]/10 text-[#107c41]">
                                <i data-lucide="database" class="h-4.5 w-4.5"></i>
                            </div>
                            <div class="space-y-0.5 min-w-0">
                                <p class="text-[9px] uppercase tracking-wider text-slate-500 font-bold">Action 02</p>
                                <p class="text-xs font-semibold text-white truncate">CRM Updated</p>
                                <span class="inline-flex items-center text-[8.5px] font-bold text-sky-400 font-mono bg-sky-500/10 px-1.5 py-0.5 rounded">
                                    Saved
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Real-time Live Actions Terminal Widget -->
                <div
                    class="mt-6 rounded-2xl bg-black/45 border border-white/[0.05] p-4 font-mono text-[11px] text-slate-400 space-y-2">
                    <div class="flex justify-between items-center text-emerald-400">
                        <span class="flex items-center gap-1.5 font-bold uppercase tracking-wider">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                            System Active
                        </span>
                        <span class="font-bold">100% SUCCESS RATE</span>
                    </div>
                    <div class="space-y-1.5 border-t border-white/[0.05] pt-2.5 text-[10.5px] sm:text-[11px]">
                        <div class="flex items-center gap-2 text-slate-300">
                            <span class="text-emerald-500 shrink-0">✔</span>
                            <span class="truncate">[07:06:12] Trigger: Incoming message from +62896***</span>
                        </div>
                        <div class="flex items-center gap-2 text-slate-300">
                            <span class="text-emerald-500 shrink-0">✔</span>
                            <span class="truncate">[07:06:13] AI Processing: Classifier intent -&gt; order_inquiry</span>
                        </div>
                        <div class="flex items-center gap-2 text-slate-400">
                            <span class="text-emerald-400 shrink-0">➔</span>
                            <span class="truncate">[07:06:14] Action: Auto reply sent &amp; CRM updated</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- WhatsApp Chat Preview (Placed cleanly below without overlapping logs) -->
            <div
                class="mt-4 w-full max-w-lg lg:max-w-xl rounded-2xl bg-white p-4 shadow-lg border border-slate-200/80">
                <div class="flex items-center justify-between pb-2.5 mb-2.5 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-[#25D366] animate-pulse"></span>
                        <span class="text-xs font-bold text-slate-800">WhatsApp Automation Preview</span>
                    </div>
                    <span class="text-[10px] font-semibold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full">Auto-Reply</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div
                        class="rounded-xl rounded-tl-none bg-slate-100 p-2.5 text-[11px] text-slate-700 leading-relaxed">
                        <span class="block text-[9px] font-bold text-slate-400 uppercase mb-0.5">Customer</span>
                        Berapa harga paket Pro NexaBot AI?
                    </div>
                    <div class="rounded-xl rounded-tr-none bg-emerald-500 p-2.5 text-[11px] text-white leading-relaxed">
                        <span class="block text-[9px] font-bold text-emerald-100 uppercase mb-0.5">NexaBot AI</span>
                        Paket Pro hanya Rp149rb/bulan kak! Lengkap dengan follow up otomatis &amp; custom workflow.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Platform Modules Section -->
    <div class="mt-20 pt-10 border-t border-slate-200/60">
        <div class="flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="space-y-1 text-center md:text-left">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400">All-in-One Business Automation Platform</p>
                <p class="text-xs text-slate-500 leading-relaxed">NexaBot menyediakan seluruh kebutuhan otomatisasi bisnis
                    dalam satu dashboard tanpa memerlukan tool tambahan.</p>
            </div>

            <!-- Monochrome Platform Modules Row -->
            <div class="flex flex-wrap justify-center items-center gap-6 sm:gap-8">
                <!-- AI Chatbot -->
                <div
                    class="group flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-default">
                    <i data-lucide="bot"
                        class="h-5 w-5 text-slate-800 group-hover:text-[#16a34a] transition-colors"></i>
                    <span class="text-xs font-bold text-slate-800 tracking-wider">AI Chatbot</span>
                </div>

                <!-- CRM -->
                <div
                    class="group flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-default">
                    <i data-lucide="kanban"
                        class="h-5 w-5 text-slate-800 group-hover:text-[#16a34a] transition-colors"></i>
                    <span class="text-xs font-bold text-slate-800 tracking-wider">CRM</span>
                </div>

                <!-- Analytics -->
                <div
                    class="group flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-default">
                    <i data-lucide="bar-chart-3"
                        class="h-5 w-5 text-slate-800 group-hover:text-[#16a34a] transition-colors"></i>
                    <span class="text-xs font-bold text-slate-800 tracking-wider">Analytics</span>
                </div>

                <!-- Automation -->
                <div
                    class="group flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-default">
                    <i data-lucide="workflow"
                        class="h-5 w-5 text-slate-800 group-hover:text-[#16a34a] transition-colors"></i>
                    <span class="text-xs font-bold text-slate-800 tracking-wider">Automation</span>
                </div>

                <!-- Live Monitor -->
                <div
                    class="group flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-default">
                    <i data-lucide="activity"
                        class="h-5 w-5 text-slate-800 group-hover:text-[#16a34a] transition-colors"></i>
                    <span class="text-xs font-bold text-slate-800 tracking-wider">Live Monitor</span>
                </div>

                <!-- Team Management -->
                <!-- <div
                    class="group flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-default">
                    <i data-lucide="users"
                        class="h-5 w-5 text-slate-800 group-hover:text-[#16a34a] transition-colors"></i>
                    <span class="text-xs font-bold text-slate-800 tracking-wider">Team Management</span>
                </div> -->
            </div>
        </div>
    </div>
</section>
