<section id="nexa-group" class="relative overflow-hidden bg-[#030712] py-24 text-white rounded-[3rem] my-16 mx-4 sm:mx-6 lg:mx-8">
    <!-- Grid Pattern Overlay -->
    <div class="absolute inset-0 bg-[linear-gradient(to_right,#1f2937_1px,transparent_1px),linear-gradient(to_bottom,#1f2937_1px,transparent_1px)] bg-[size:4rem_4rem] [mask-image:radial-gradient(ellipse_60%_50%_at_50%_50%,#000_70%,transparent_100%)] opacity-25"></div>

    <!-- Glowing Background Blurs -->
    <div class="absolute -top-40 left-1/4 h-[500px] w-[500px] rounded-full bg-emerald-500/10 blur-[120px] animate-pulse-slow"></div>
    <div class="absolute -bottom-40 right-1/4 h-[500px] w-[500px] rounded-full bg-blue-500/10 blur-[120px] animate-pulse-slow-delay"></div>

    <!-- Floating Particles -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="particle particle-1"></div>
        <div class="particle particle-2"></div>
        <div class="particle particle-3"></div>
        <div class="particle particle-4"></div>
        <div class="particle particle-5"></div>
    </div>

    <div class="relative mx-auto max-w-7xl px-6 lg:px-8 z-10">
        <!-- Section Header -->
        <div class="mx-auto max-w-3xl text-center reveal-on-scroll">
            <h2 class="text-xs font-bold uppercase tracking-[0.25em] text-emerald-400">Nexa Group</h2>
            <p class="mt-4 text-3xl font-extrabold tracking-tight sm:text-5xl bg-gradient-to-r from-white via-slate-100 to-slate-300 bg-clip-text text-transparent">
                Bangun bisnis Anda dengan ekosistem produk AI dari Nexa.
            </p>
            <p class="mt-6 text-sm sm:text-base leading-8 text-slate-400 max-w-2xl mx-auto">
                Kami menghadirkan berbagai solusi teknologi untuk membantu bisnis, developer, dan perusahaan melakukan transformasi digital melalui Artificial Intelligence, Automation, dan Modern Development Tools.
            </p>
        </div>

        <!-- Products Grid -->
        <div class="mx-auto mt-16 grid max-w-5xl grid-cols-1 gap-8 md:grid-cols-2 lg:max-w-none">
            
            <!-- CARD 1: NexaBot AI -->
            <div class="group relative rounded-3xl p-[1px] bg-gradient-to-b from-white/10 to-transparent hover:from-emerald-500/40 hover:to-transparent transition-all duration-700 shadow-[0_20px_50px_rgba(0,0,0,0.3)] hover:shadow-[0_30px_60px_rgba(16,185,129,0.15)] hover:-translate-y-2 reveal-on-scroll">
                <!-- Inner Card -->
                <div class="relative rounded-[22px] bg-[#0b0f19]/70 backdrop-blur-xl p-8 h-full flex flex-col justify-between border border-white/5">
                    <div>
                        <!-- Logo Slot -->
                        <div class="flex items-center justify-center h-28 mb-8 bg-white/5 rounded-2xl p-3 border border-white/10 overflow-hidden group-hover:border-emerald-500/30 transition-colors duration-500 shadow-inner">
                            <img src="{{ asset('landing_page/image/logo/nexabot-group.png') }}" alt="NexaBot AI Logo" class="h-20 sm:h-22 w-auto object-contain group-hover:scale-105 transition-transform duration-500">
                        </div>

                        <!-- Header Info -->
                        <div class="flex items-center justify-between">
                            <h3 class="text-2xl font-bold text-white group-hover:text-emerald-400 transition-colors duration-300">NexaBot AI</h3>
                            <span class="inline-flex items-center rounded-full bg-emerald-500/10 px-3 py-1 text-xs font-medium text-emerald-400 ring-1 ring-inset ring-emerald-500/20">Active</span>
                        </div>
                        <p class="mt-2 text-xs font-semibold text-emerald-400">WhatsApp Automation & CRM Ecosystem</p>
                        <p class="mt-3 text-sm leading-relaxed text-slate-400">
                            Platform WhatsApp Automation & AI Customer Service.
                        </p>

                        <!-- Highlights -->
                        <div class="mt-6 border-t border-white/5 pt-6">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-4">Fitur Highlight</p>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                @php
                                    $nexabot_features = [
                                        'WhatsApp Chatbot AI',
                                        'AI Customer Service',
                                        'Broadcast WhatsApp',
                                        'CRM Leads',
                                        'AI Follow Up',
                                        'Automation Workflow',
                                        'Knowledge Base (RAG)',
                                        'Multi AI Provider',
                                        'Live Chat'
                                    ];
                                @endphp
                                @foreach($nexabot_features as $feature)
                                    <li class="flex items-center gap-2 text-xs sm:text-sm text-slate-300">
                                        <i data-lucide="check-circle" class="h-4 w-4 text-emerald-400 shrink-0"></i>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <!-- Action Button -->
                    <div class="mt-8 pt-6 border-t border-white/5">
                        <a href="https://nexabot.ti-project.site" target="_blank" class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-500 to-green-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-950/20 hover:from-emerald-400 hover:to-green-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-500 transition-all duration-300 transform group-hover:scale-[1.02]">
                            <span>Learn More</span>
                            <i data-lucide="external-link" class="h-4 w-4"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- CARD 2: Nexa CLI -->
            <div class="group relative rounded-3xl p-[1px] bg-gradient-to-b from-white/10 to-transparent hover:from-blue-500/40 hover:to-transparent transition-all duration-700 shadow-[0_20px_50px_rgba(0,0,0,0.3)] hover:shadow-[0_30px_60px_rgba(59,130,246,0.15)] hover:-translate-y-2 reveal-on-scroll">
                <!-- Inner Card -->
                <div class="relative rounded-[22px] bg-[#0b0f19]/70 backdrop-blur-xl p-8 h-full flex flex-col justify-between border border-white/5">
                    <div>
                        <!-- Logo Slot -->
                        <div class="flex items-center justify-center h-28 mb-8 bg-white/5 rounded-2xl p-3 border border-white/10 overflow-hidden group-hover:border-blue-500/30 transition-colors duration-500 shadow-inner">
                            <img src="{{ asset('landing_page/image/logo/nexa-cli.png') }}" alt="Nexa CLI Logo" class="h-20 sm:h-22 w-auto object-contain group-hover:scale-105 transition-transform duration-500">
                        </div>

                        <!-- Header Info -->
                        <div class="flex items-center justify-between">
                            <h3 class="text-2xl font-bold text-white group-hover:text-blue-400 transition-colors duration-300">Nexa CLI</h3>
                            <span class="inline-flex items-center rounded-full bg-blue-500/10 px-3 py-1 text-xs font-medium text-blue-400 ring-1 ring-inset ring-blue-500/20">Active</span>
                        </div>
                        <p class="mt-2 text-xs font-semibold text-blue-400">AI Powered Development Assistant</p>
                        <p class="mt-3 text-sm leading-relaxed text-slate-400">
                            Modern AI Command Line Interface yang membantu developer membangun aplikasi lebih cepat menggunakan berbagai AI Provider dalam satu CLI.
                        </p>

                        <!-- Highlights -->
                        <div class="mt-6 border-t border-white/5 pt-6">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-4">Highlight</p>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                @php
                                    $nexacli_features = [
                                        'Multi AI Provider',
                                        'OpenAI',
                                        'Gemini',
                                        'Claude',
                                        'DeepSeek',
                                        'Groq',
                                        'Ollama',
                                        'Project Generator',
                                        'AI Coding Assistant',
                                        'Terminal AI',
                                        'Cross Platform'
                                    ];
                                @endphp
                                @foreach($nexacli_features as $feature)
                                    <li class="flex items-center gap-2 text-xs sm:text-sm text-slate-300">
                                        <i data-lucide="sparkles" class="h-4 w-4 text-blue-400 shrink-0"></i>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <!-- Action Button -->
                    <div class="mt-8 pt-6 border-t border-white/5">
                        <a href="https://cli.nexabot.click/" target="_blank" class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-500 to-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-950/20 hover:from-blue-400 hover:to-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-500 transition-all duration-300 transform group-hover:scale-[1.02]">
                            <span>Documentation</span>
                            <i data-lucide="external-link" class="h-4 w-4"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>

        <!-- Section Footer Info -->
        <div class="mt-20 text-center reveal-on-scroll">
            <div class="inline-flex flex-col items-center">
                <p class="text-lg sm:text-2xl font-bold tracking-wider bg-gradient-to-r from-emerald-400 to-blue-400 bg-clip-text text-transparent px-4">
                    One Ecosystem. Unlimited Innovation.
                </p>
                <p class="mt-2 text-2xs sm:text-xs uppercase tracking-[0.25em] text-slate-500 font-bold">
                    Powered by Nexa Technology.
                </p>
            </div>
        </div>
    </div>
</section>

<style>
    @keyframes pulseSlow {
        0%, 100% { opacity: 0.08; transform: scale(1); }
        50% { opacity: 0.16; transform: scale(1.1); }
    }
    @keyframes pulseSlowDelay {
        0%, 100% { opacity: 0.12; transform: scale(1.1); }
        50% { opacity: 0.06; transform: scale(1); }
    }
    .animate-pulse-slow {
        animation: pulseSlow 10s ease-in-out infinite;
    }
    .animate-pulse-slow-delay {
        animation: pulseSlowDelay 12s ease-in-out infinite;
    }

    /* Floating particles css */
    .particle {
        position: absolute;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255,255,255,0.4) 0%, rgba(255,255,255,0) 70%);
        pointer-events: none;
    }
    .particle-1 { width: 4px; height: 4px; top: 20%; left: 15%; animation: floatParticle 8s infinite ease-in-out; }
    .particle-2 { width: 6px; height: 6px; top: 60%; left: 80%; animation: floatParticle 12s infinite ease-in-out 1s; }
    .particle-3 { width: 3px; height: 3px; top: 80%; left: 30%; animation: floatParticle 10s infinite ease-in-out 2s; }
    .particle-4 { width: 5px; height: 5px; top: 40%; left: 50%; animation: floatParticle 9s infinite ease-in-out 3s; }
    .particle-5 { width: 4px; height: 4px; top: 15%; left: 70%; animation: floatParticle 11s infinite ease-in-out 4s; }

    @keyframes floatParticle {
        0%, 100% { transform: translateY(0) translateX(0); opacity: 0.2; }
        50% { transform: translateY(-20px) translateX(10px); opacity: 0.6; }
    }
</style>
