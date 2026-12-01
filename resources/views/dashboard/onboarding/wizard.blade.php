{{-- NexaBot Onboarding Wizard — White + Green Premium Theme --}}
<style>
    .ob-step { display:none; animation: obFadeUp .4s ease-out forwards; }
    .ob-step.active { display:block; }
    @keyframes obFadeUp { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }
    @keyframes obPulseRing { 0%,100% { box-shadow:0 0 0 0 rgba(16,185,129,.3); } 50% { box-shadow:0 0 0 12px rgba(16,185,129,0); } }
    .ob-radio:checked + .ob-card { border-color:#10b981 !important; background:rgba(16,185,129,.05) !important; }
    .ob-timeline-dot.done  { background:#10b981; color:#fff; }
    .ob-timeline-dot.current { animation: obPulseRing 1.5s infinite; background:#10b981; color:#fff; box-shadow:0 0 0 4px #d1fae5; }
    .ob-timeline-dot.pending { background:#e2e8f0; color:#94a3b8; }
    .ob-field {
        width:100%;
        background:#fff;
        border:1.5px solid #e2e8f0;
        border-radius:12px;
        padding:10px 14px;
        font-size:14px;
        color:#1e293b;
        outline:none;
        transition:border-color .2s, box-shadow .2s;
        font-family:inherit;
    }
    .ob-field::placeholder { color:#94a3b8; }
    .ob-field:focus { border-color:#10b981; box-shadow:0 0 0 3px rgba(16,185,129,.15); }
    .ob-label {
        display:block;
        font-size:12px;
        font-weight:600;
        color:#64748b;
        margin-bottom:6px;
        letter-spacing:.01em;
    }
    .ob-hint {
        display:block;
        font-size:11px;
        color:#94a3b8;
        margin-top:5px;
        line-height:1.5;
    }
    .ob-field-group { display:flex; flex-direction:column; }
</style>

<div id="onboarding-wizard" class="fixed inset-0 z-[9999] bg-white flex flex-col">

    {{-- Header --}}
    <header class="shrink-0 border-b border-slate-100 bg-white/80 backdrop-blur px-6 md:px-10 py-4 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-7 w-auto" alt="NexaBot" />
            <span class="font-extrabold text-sm text-slate-800">Nexa<span class="text-emerald-600">Bot</span> <span class="text-slate-400 font-medium">Setup</span></span>
        </div>
        <form action="{{ route('dashboard.onboarding.complete') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="text-xs text-slate-400 hover:text-slate-600 font-semibold transition cursor-pointer">Lewati →</button>
        </form>
    </header>

    {{-- Main Content --}}
    <div class="flex-1 flex flex-col lg:flex-row overflow-hidden">

        {{-- LEFT: Timeline Sidebar --}}
        <aside class="hidden lg:flex flex-col justify-center w-72 shrink-0 border-r border-slate-100 bg-slate-50/50 px-8 py-10">
            <div class="space-y-1 mb-8">
                <p class="text-[11px] text-slate-400 font-semibold uppercase tracking-widest">Setup Progress</p>
                <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                    <div id="ob-progress-bar" class="h-full bg-gradient-to-r from-emerald-500 to-green-400 transition-all duration-500 rounded-full" style="width:25%"></div>
                </div>
            </div>

            <nav class="space-y-6">
                @foreach([
                    ['1', 'smartphone', 'Hubungkan WhatsApp'],
                    ['2', 'cpu', 'Pilih AI Provider'],
                    ['3', 'building-2', 'Profil Bisnis'],
                    ['4', 'rocket', 'Selesai'],
                ] as $i => $step)
                <div class="flex items-center gap-3 ob-timeline-item" data-step="{{ $step[0] }}">
                    <div class="ob-timeline-dot w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0 transition-all duration-300 {{ $i === 0 ? 'current' : 'pending' }}">
                        <i data-lucide="{{ $step[1] }}" class="w-4 h-4"></i>
                    </div>
                    <span class="text-xs font-semibold {{ $i === 0 ? 'text-emerald-700' : 'text-slate-400' }} transition-colors ob-timeline-label">{{ $step[2] }}</span>
                </div>
                @endforeach
            </nav>
        </aside>

        {{-- Mobile progress --}}
        <div class="lg:hidden px-6 py-3 border-b border-slate-100 bg-slate-50/50 flex items-center gap-3">
            <div class="flex gap-1.5 flex-1">
                @for($i = 1; $i <= 4; $i++)
                <div class="h-1.5 flex-1 rounded-full {{ $i === 1 ? 'bg-emerald-500' : 'bg-slate-200' }} ob-mobile-bar transition-colors" data-step="{{ $i }}"></div>
                @endfor
            </div>
            <span id="ob-mobile-text" class="text-[11px] font-semibold text-slate-400">1 / 4</span>
        </div>

        {{-- RIGHT: Step Content --}}
        <main class="flex-1 flex items-center justify-center p-6 md:p-10 overflow-y-auto">
            <div class="max-w-xl w-full">

                {{-- ═══════════════════════════════════════════════════
                     STEP 1: Welcome + WhatsApp Connection
                ═══════════════════════════════════════════════════ --}}
                <div id="ob-step-1" class="ob-step active">
                    <div class="text-center mb-8">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-50 text-emerald-600 rounded-full text-xs font-semibold mb-4">
                            <i data-lucide="sparkles" class="w-3.5 h-3.5"></i> Langkah 1
                        </div>
                        <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight">Hubungkan WhatsApp Anda</h1>
                        <p class="text-sm text-slate-500 mt-2 max-w-md mx-auto">Scan QR Code atau gunakan Kode Pairing untuk menghubungkan nomor WhatsApp bisnis Anda.</p>
                    </div>

                    <div class="bg-slate-50 border border-slate-100 rounded-2xl p-6 max-w-sm mx-auto text-center space-y-4">

                        {{-- Status Badge --}}
                        <div id="wa-connection-status" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-amber-50 border border-amber-100 text-xs font-bold text-amber-600">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span> Belum Terhubung
                        </div>

                        {{-- QR Box --}}
                        <div id="qr-display-container" class="relative w-48 h-48 bg-white rounded-2xl mx-auto flex items-center justify-center overflow-hidden border border-slate-200 shadow-sm">
                            <div id="qr-loading-spinner" class="flex flex-col items-center gap-2">
                                <div class="w-8 h-8 border-[3px] border-slate-100 border-t-emerald-500 rounded-full animate-spin"></div>
                                <span class="text-[10px] text-slate-400 font-semibold">Menyiapkan Sesi...</span>
                            </div>
                            <img id="qr-code-img" src="" alt="QR" class="w-full h-full object-contain hidden p-2">
                        </div>

                        {{-- Pairing Code Result --}}
                        <div id="pairing-code-display" class="hidden bg-white border border-emerald-100 rounded-xl p-4 space-y-3">
                            <div>
                                <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider mb-2">Kode Pairing Anda</p>
                                <div id="pairing-code-text" class="text-2xl font-extrabold text-emerald-600 tracking-[.2em] py-1"></div>
                                <p class="text-[10px] text-slate-400 mt-2 leading-relaxed">Buka WhatsApp → Perangkat Tertaut → Tautkan Perangkat → Masukkan Kode</p>
                            </div>
                            <div class="flex gap-2 justify-center pt-1">
                                <button type="button" onclick="copyOnboardingPairingCode()" class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg text-[11px] font-bold transition cursor-pointer">
                                    <span id="ob-copy-pairing-text">Salin Kode</span>
                                </button>
                                <button type="button" onclick="switchToPairingMode()" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-bold transition cursor-pointer">
                                    Minta Ulang
                                </button>
                                <button type="button" onclick="switchToQrMode()" class="px-3 py-1.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-lg text-[11px] font-bold transition cursor-pointer">
                                    Gunakan QR
                                </button>
                            </div>
                        </div>

                        {{-- Pairing Phone Input --}}
                        <div id="pairing-input-area" class="hidden text-left space-y-3">
                            <div class="ob-field-group">
                                <label class="ob-label" for="pairing-phone-input">
                                    Nomor WhatsApp <span class="text-slate-400 font-normal">(kode negara, tanpa +)</span>
                                </label>
                                <div class="flex items-center gap-2">
                                    <select id="onboarding-country-code" style="width: 86px; flex: 0 0 86px;" class="ob-field text-xs font-bold text-center">
                                        <option value="62" selected>+62</option>
                                        <option value="60">+60</option>
                                        <option value="65">+65</option>
                                        <option value="1">+1</option>
                                    </select>
                                    <input
                                        type="tel"
                                        id="pairing-phone-input"
                                        placeholder="81234567890"
                                        style="width: 100%; min-width: 0; flex: 1 1 0%;"
                                        class="ob-field tracking-wider"
                                    >
                                </div>
                                <span class="ob-hint">Masukkan nomor tanpa angka 0 atau tanda + (contoh: 81234567890).</span>
                            </div>
                            <div class="flex gap-2">
                                <button type="button" onclick="requestPairingCode()" id="btn-request-pairing-code" class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer shadow-sm">
                                    <i data-lucide="key" class="w-3.5 h-3.5"></i> Minta Kode Pairing
                                </button>
                                <button type="button" onclick="switchToQrMode()" class="px-4 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                                    <i data-lucide="qr-code" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Default Mode Buttons --}}
                        <div id="wa-mode-buttons" class="flex gap-2 justify-center">
                            <button onclick="initWhatsAppConnection('qr')" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer shadow-sm">
                                <i data-lucide="qr-code" class="w-3.5 h-3.5"></i> Muat QR
                            </button>
                            <button onclick="switchToPairingMode()" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                                <i data-lucide="key" class="w-3.5 h-3.5"></i> Kode Pairing
                            </button>
                        </div>

                        <p id="wa-hint-text" class="text-[10px] text-slate-400 leading-relaxed">Buka WhatsApp → Perangkat Tertaut → Tautkan Perangkat</p>
                    </div>
                </div>

                {{-- ═══════════════════════════════════════════════════
                     STEP 2: AI Provider Selection
                ═══════════════════════════════════════════════════ --}}
                <div id="ob-step-2" class="ob-step" x-data="onboardingProviderComponent()">
                    {{-- Hidden inputs for obNavigate() JS form gatherer --}}
                    <input type="hidden" name="ai_provider" :value="selectedProvider">
                    <input type="hidden" name="ai_api_key" :value="apiKey">
                    <input type="hidden" name="custom_url" :value="customUrl">
                    <input type="hidden" name="selected_model" :value="selectedModel">

                    <div class="text-center mb-6">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-50 text-emerald-600 rounded-full text-xs font-semibold mb-3">
                            <i data-lucide="cpu" class="w-3.5 h-3.5"></i> Langkah 2
                        </div>
                        <h1 class="text-2xl font-extrabold text-slate-900">Pilih AI Brain Anda</h1>
                        <p class="text-xs text-slate-500 mt-1.5 max-w-md mx-auto">
                            Hubungkan akun AI Anda (Google AI Studio Gemini atau OpenRouter) untuk memproses chat otomatis.
                        </p>
                    </div>

                    <div class="space-y-4 max-w-lg mx-auto bg-white border border-slate-100 p-6 rounded-2xl shadow-sm">
                        
                        {{-- 1. AI Provider Custom Dropdown --}}
                        <div class="space-y-1.5 relative">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide">Pilih AI Provider</label>
                            
                            <!-- Dropdown Toggle Button -->
                            <button type="button" @click="providerDropdownOpen = !providerDropdownOpen" @click.outside="providerDropdownOpen = false"
                                class="w-full px-4 py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-left text-slate-700 flex items-center justify-between gap-3 transition-all duration-200 shadow-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/10 focus:border-emerald-500"
                                :class="selectedProvider ? 'ring-1 ring-emerald-500/20 border-emerald-500/50' : ''">
                                <div class="flex items-center gap-3 flex-1 min-w-0">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-extrabold flex-shrink-0"
                                        :class="getCurrentProviderBg()">
                                        <span x-text="getCurrentProviderLogo()"></span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm font-semibold text-slate-900" x-text="getCurrentProviderName()"></div>
                                        <div class="text-[10px] text-slate-500 truncate" x-text="getCurrentProviderDesc()"></div>
                                    </div>
                                </div>
                                <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 flex-shrink-0 transition-transform" :class="providerDropdownOpen ? 'rotate-180' : ''"></i>
                            </button>

                            <!-- Dropdown Menu -->
                            <div x-show="providerDropdownOpen" x-cloak x-transition
                                class="absolute top-full left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-xl overflow-hidden z-50">
                                <!-- Search Input -->
                                <div class="p-2.5 border-b border-slate-100 bg-slate-50/50">
                                    <input type="search" x-model="providerSearch" placeholder="Cari provider..."
                                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-xs">
                                </div>

                                <!-- Provider List -->
                                <div class="max-h-56 overflow-y-auto">
                                    <template x-for="provider in filteredProviders()" :key="provider.id">
                                        <button type="button"
                                            @click="selectProvider(provider.id); providerDropdownOpen = false"
                                            class="w-full text-left px-3 py-2.5 border-b border-slate-100 hover:bg-slate-50 transition-colors flex items-start gap-3"
                                            :class="selectedProvider === provider.id ? 'bg-emerald-50/70 border-l-2 border-l-emerald-500' : ''">
                                            <div class="w-7 h-7 rounded-lg flex items-center justify-center text-[10px] font-extrabold flex-shrink-0"
                                                :class="provider.bg">
                                                <span x-text="provider.logo"></span>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-semibold text-slate-800 text-xs" x-text="provider.name"></span>
                                                    <span class="text-[9px] font-bold text-emerald-600" x-show="connections[provider.id]">✓ Terhubung</span>
                                                </div>
                                                <p class="text-slate-400 text-[10px] line-clamp-1 mt-0.5" x-text="provider.desc"></p>
                                            </div>
                                        </button>
                                    </template>

                                    <!-- No Results -->
                                    <div x-show="filteredProviders().length === 0" class="px-3 py-4 text-slate-500 text-xs text-center">
                                        Tidak ada provider yang cocok
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 2. Cloud API Key Input --}}
                        <div class="space-y-1.5" x-show="isCloudProvider()">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide">
                                    API Key <span class="text-red-500">*</span>
                                </label>
                                <span class="text-[10px] text-slate-400 font-medium" x-show="selectedProvider === 'google'">
                                    (Kosongkan untuk menggunakan trial-key NexaBot)
                                </span>
                            </div>
                            <div class="relative">
                                <input
                                    :type="showKey ? 'text' : 'password'"
                                    x-model="apiKey"
                                    placeholder="Masukkan API Key Anda..."
                                    class="ob-field pr-10 text-sm"
                                >
                                <button type="button" @click="showKey = !showKey" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition cursor-pointer">
                                    <i data-lucide="eye" class="w-4 h-4" x-show="!showKey"></i>
                                    <i data-lucide="eye-off" class="w-4 h-4" x-show="showKey"></i>
                                </button>
                            </div>
                        </div>

                        {{-- 3. Local Endpoint URL Input --}}
                        <div class="space-y-1.5" x-show="!isCloudProvider()">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide">
                                Base Endpoint URL <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                x-model="customUrl"
                                placeholder="http://localhost:11434 atau http://192.168.1.100:5000"
                                class="ob-field text-sm"
                            >
                        </div>

                        {{-- 4. Connection Action Button & status --}}
                        <div class="pt-2">
                            <button type="button" @click="validateAndSave()" :disabled="validationStatus === 'validating'"
                                class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 disabled:bg-slate-400 text-white rounded-xl font-bold text-xs transition flex items-center justify-center gap-2 cursor-pointer shadow-sm">
                                <span class="animate-spin inline-block w-3 h-3 border-2 border-white/30 border-t-white rounded-full" x-show="validationStatus === 'validating'"></span>
                                <span x-text="validationStatus === 'validating' ? 'Menghubungkan...' : 'Hubungkan & Validasi Provider'"></span>
                            </button>

                            {{-- Validation feedback alerts --}}
                            <div class="mt-3 text-xs flex items-center gap-2 p-3 rounded-xl border"
                                x-show="validationStatus !== ''"
                                :class="{
                                    'bg-emerald-50 border-emerald-100 text-emerald-700': validationStatus === 'connected',
                                    'bg-amber-50 border-amber-100 text-amber-700': validationStatus === 'validating',
                                    'bg-rose-50 border-rose-100 text-rose-700': ['invalid_key', 'quota_exceeded', 'network_error'].includes(validationStatus)
                                }">
                                <i data-lucide="info" class="w-4 h-4 shrink-0" x-show="validationStatus === 'validating'"></i>
                                <i data-lucide="check-circle" class="w-4 h-4 shrink-0 text-emerald-600" x-show="validationStatus === 'connected'"></i>
                                <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0 text-rose-600" x-show="['invalid_key', 'quota_exceeded', 'network_error'].includes(validationStatus)"></i>
                                <span x-text="validationMessage" class="font-medium"></span>
                            </div>
                        </div>

                        {{-- 5. Active Model Selector Section --}}
                        <div class="border-t border-slate-100 pt-4 mt-2" x-show="filteredModels().length > 0">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-2.5">
                                Pilih Active Model untuk <span x-text="getCurrentProviderName()" class="text-emerald-600 font-extrabold"></span>
                            </label>
                            
                            <div class="grid grid-cols-1 gap-2 max-h-48 overflow-y-auto pr-1">
                                <template x-for="model in filteredModels()" :key="model.id">
                                    <button type="button" @click="selectActiveModel(model.id)"
                                        class="w-full border rounded-xl p-3 flex items-start justify-between gap-3 transition-all duration-200 text-left hover:border-emerald-300"
                                        :class="selectedModel === model.id ? 'bg-emerald-50/40 border-emerald-500 shadow-sm' : 'bg-white border-slate-200'">
                                        <div class="flex items-start gap-2.5 flex-1 min-w-0">
                                            <div class="w-4 h-4 rounded-full flex items-center justify-center border shrink-0 mt-0.5"
                                                :class="selectedModel === model.id ? 'border-emerald-500 bg-emerald-100 text-emerald-600' : 'border-slate-300'">
                                                <div class="w-2 h-2 rounded-full bg-emerald-600" x-show="selectedModel === model.id"></div>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="font-semibold text-slate-800 text-xs" x-text="model.name"></span>
                                                    <template x-if="model.recommended">
                                                        <span class="px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200 text-[8px] font-bold uppercase tracking-wide">Best</span>
                                                    </template>
                                                </div>
                                                <p class="font-mono text-[9px] text-slate-400 mt-0.5 truncate" x-text="model.id"></p>
                                            </div>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- ═══════════════════════════════════════════════════
                     STEP 3: Business Profile
                ═══════════════════════════════════════════════════ --}}
                <div id="ob-step-3" class="ob-step">
                    <div class="text-center mb-8">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-50 text-emerald-600 rounded-full text-xs font-semibold mb-4">
                            <i data-lucide="building-2" class="w-3.5 h-3.5"></i> Langkah 3
                        </div>
                        <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900">Profil Bisnis Anda</h1>
                        <p class="text-sm text-slate-500 mt-2">Data ini digunakan AI untuk menjawab pertanyaan pelanggan dengan tepat.</p>
                    </div>

                    <div class="space-y-4 max-w-md mx-auto">

                        {{-- Row: Nama & Jam --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="ob-field-group">
                                <label class="ob-label" for="business-name-input">Nama Bisnis / Toko <span class="text-red-400">*</span></label>
                                <input
                                    type="text"
                                    id="business-name-input"
                                    name="business_name"
                                    placeholder="Contoh: Toko Baju Fadhil"
                                    class="ob-field"
                                >
                            </div>
                            <div class="ob-field-group">
                                <label class="ob-label" for="business-hours-input">Jam Operasional</label>
                                <input
                                    type="text"
                                    id="business-hours-input"
                                    name="business_hours"
                                    placeholder="Sen–Jum, 09:00–17:00"
                                    class="ob-field"
                                >
                            </div>
                        </div>

                        {{-- Deskripsi --}}
                        <div class="ob-field-group">
                            <label class="ob-label" for="business-desc-input">
                                Deskripsi Bisnis & Layanan Utama <span class="text-red-400">*</span>
                            </label>
                            <textarea
                                id="business-desc-input"
                                name="business_desc"
                                rows="4"
                                placeholder="Jelaskan produk / layanan, harga, cara pemesanan, metode pengiriman, dll. Semakin detail, AI Anda semakin pintar!"
                                class="ob-field resize-none"
                            ></textarea>
                            <span class="ob-hint">Minimum 30 karakter. AI akan mempelajari teks ini untuk membalas chat pelanggan.</span>
                        </div>

                        {{-- Row: Nomor Admin & Website --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="ob-field-group">
                                <label class="ob-label" for="business-admin-phone-input">
                                    Nomor Admin WhatsApp
                                </label>
                                <div class="flex rounded-xl border border-slate-200 bg-white overflow-hidden focus-within:ring-2 focus-within:ring-emerald-500/30 focus-within:border-emerald-400 transition">
                                    <span class="flex items-center px-3 bg-slate-50 border-r border-slate-200 text-slate-500 text-sm font-semibold select-none shrink-0">+62</span>
                                    <input
                                        type="tel"
                                        id="business-admin-phone-input"
                                        name="business_admin_phone"
                                        placeholder="8123456789"
                                        class="flex-1 px-3 py-2.5 text-sm text-slate-800 placeholder-slate-400 bg-transparent outline-none"
                                    >
                                </div>
                                <span class="ob-hint">Nomor yang bisa dihubungi jika AI tidak bisa menjawab.</span>
                            </div>
                            <div class="ob-field-group">
                                <label class="ob-label" for="business-website-input">Website / Link Toko</label>
                                <input
                                    type="url"
                                    id="business-website-input"
                                    name="business_website"
                                    placeholder="https://tokosaya.com"
                                    class="ob-field"
                                >
                                <span class="ob-hint">Opsional — link toko online, Tokopedia, Shopee, dll.</span>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- ═══════════════════════════════════════════════════
                     STEP 4: Completion
                ═══════════════════════════════════════════════════ --}}
                <div id="ob-step-4" class="ob-step">

                    {{-- Header --}}
                    <div class="text-center mb-8">
                        <div class="inline-flex items-center justify-center w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full mb-4" style="animation: obPulseRing 2s infinite">
                            <i data-lucide="check-circle-2" class="w-8 h-8"></i>
                        </div>
                        <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900">🎉 NexaBot Siap Digunakan!</h1>
                        <p class="text-sm text-slate-500 mt-2 max-w-xs mx-auto leading-relaxed">
                            Konfigurasi selesai. Berikut ringkasan pengaturan yang sudah kamu lakukan.
                        </p>
                    </div>

                    {{-- Summary card --}}
                    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm max-w-sm mx-auto overflow-hidden mb-6">

                        {{-- WA row --}}
                        <div class="flex items-center gap-3 px-5 py-3.5">
                            <div class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                <i data-lucide="smartphone" class="w-4 h-4"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-widest mb-0.5">WhatsApp</p>
                                <p class="text-sm font-bold text-slate-900 truncate" id="confirm-wa-status">Memeriksa…</p>
                            </div>
                        </div>

                        <div class="border-t border-slate-50 mx-5"></div>

                        {{-- AI row --}}
                        <div class="flex items-center gap-3 px-5 py-3.5">
                            <div class="w-8 h-8 rounded-full bg-violet-50 text-violet-600 flex items-center justify-center shrink-0">
                                <i data-lucide="cpu" class="w-4 h-4"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-widest mb-0.5">AI Provider</p>
                                <p class="text-sm font-bold text-slate-900 truncate" id="confirm-ai-brain">Belum diatur</p>
                            </div>
                        </div>

                        <div class="border-t border-slate-50 mx-5"></div>

                        {{-- Bisnis row --}}
                        <div class="flex items-center gap-3 px-5 py-3.5">
                            <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <i data-lucide="building-2" class="w-4 h-4"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-widest mb-0.5">Data Bisnis</p>
                                <p class="text-sm font-bold text-slate-900 truncate" id="confirm-data-bisnis">Belum diisi</p>
                            </div>
                        </div>

                    </div>

                    {{-- Tips --}}
                    <p class="text-center text-xs text-slate-400 max-w-xs mx-auto leading-relaxed">
                        Pengaturan yang belum lengkap bisa dilanjutkan kapan saja di
                        <span class="font-semibold text-slate-500">Dashboard → Pengaturan</span>.
                    </p>

                </div>

                {{-- ─── Navigation ─────────────────────────────────── --}}
                <div class="flex items-center justify-between mt-10 pt-6 border-t border-slate-100">
                    <button id="btn-back" onclick="obNavigate(-1)" class="px-5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-semibold text-xs transition flex items-center gap-1.5 invisible cursor-pointer">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
                    </button>
                    <button id="btn-next" onclick="obNavigate(1)" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-sm transition flex items-center gap-1.5 shadow-md shadow-emerald-600/20 cursor-pointer">
                        Lanjut <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>

            </div>
        </main>
    </div>
</div>

<script>
function toggleApiKeyVisibility() {
    const input = document.getElementById('ai-api-key-input');
    const icon  = document.getElementById('api-key-eye-icon');
    if (!input || !icon) return;
    if (input.type === 'password') {
        input.type = 'text';
        icon.setAttribute('data-lucide', 'eye-off');
    } else {
        input.type = 'password';
        icon.setAttribute('data-lucide', 'eye');
    }
    if (typeof lucide !== 'undefined') lucide.createIcons();
}
</script>
