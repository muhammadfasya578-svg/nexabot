{{-- NexaBot Onboarding JS --}}
<script>
    let obStep = 1;
    const obTotal = 4;
    let whatsappPollInterval = null;
    let isWhatsappConnected = false;
    let whatsappDeviceId = null;
    let waConnectionMode = 'qr';

    function obUpdateUI() {
        // Timeline dots
        document.querySelectorAll('.ob-timeline-item').forEach(el => {
            const s = parseInt(el.dataset.step);
            const dot = el.querySelector('.ob-timeline-dot');
            const label = el.querySelector('.ob-timeline-label');
            dot.classList.remove('done', 'current', 'pending');
            if (s < obStep) { dot.classList.add('done'); label.className = 'text-xs font-semibold text-emerald-600 transition-colors ob-timeline-label'; }
            else if (s === obStep) { dot.classList.add('current'); label.className = 'text-xs font-semibold text-emerald-700 transition-colors ob-timeline-label'; }
            else { dot.classList.add('pending'); label.className = 'text-xs font-semibold text-slate-400 transition-colors ob-timeline-label'; }
        });

        // Mobile bars
        document.querySelectorAll('.ob-mobile-bar').forEach(el => {
            const s = parseInt(el.dataset.step);
            el.className = `h-1.5 flex-1 rounded-full ${s <= obStep ? 'bg-emerald-500' : 'bg-slate-200'} ob-mobile-bar transition-colors`;
        });
        const mt = document.getElementById('ob-mobile-text');
        if (mt) mt.textContent = `${obStep} / ${obTotal}`;

        // Progress bar
        const pb = document.getElementById('ob-progress-bar');
        if (pb) pb.style.width = `${(obStep / obTotal) * 100}%`;

        // Back button
        const back = document.getElementById('btn-back');
        if (obStep === 1) back.classList.add('invisible');
        else back.classList.remove('invisible');

        // Next button label
        const next = document.getElementById('btn-next');
        if (obStep === obTotal) {
            next.innerHTML = `Masuk Dashboard <i data-lucide="log-in" class="w-4 h-4"></i>`;
        } else if (obStep === 1) {
            next.innerHTML = `${isWhatsappConnected ? 'Lanjut' : 'Lewati & Lanjut'} <i data-lucide="arrow-right" class="w-4 h-4"></i>`;
        } else {
            next.innerHTML = `Lanjut <i data-lucide="arrow-right" class="w-4 h-4"></i>`;
        }
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    function obNavigate(dir) {
        // Validate & save on forward
        if (dir === 1) {
            if (obStep === 2) {
                const provider = document.querySelector('input[name="ai_provider"]')?.value || 'google';
                const key = document.querySelector('input[name="ai_api_key"]')?.value || '';
                const customUrl = document.querySelector('input[name="custom_url"]')?.value || '';
                const model = document.querySelector('input[name="selected_model"]')?.value || '';

                // Cloud providers require an API key — skip save if key is empty
                const cloudProviders = ['google','openrouter','openai','anthropic','groq','grok','deepseek'];
                const isCloud = cloudProviders.includes(provider);
                const isLocal = ['ollama','openai_compatible'].includes(provider);

                if ((isCloud && key) || (isLocal && customUrl) || (!isCloud && !isLocal)) {
                    // User actually filled in something — save it
                    obSave({ 
                        step: 5, 
                        ai_provider: provider, 
                        ai_api_key: key,
                        custom_url: customUrl,
                        selected_model: model
                    });
                }
                // else: key is blank → skip saving, just navigate forward
            } else if (obStep === 3) {
                const name = document.querySelector('input[name="business_name"]')?.value;
                const hours = document.querySelector('input[name="business_hours"]')?.value;
                const desc = document.querySelector('textarea[name="business_desc"]')?.value;
                const adminPhone = document.querySelector('input[name="business_admin_phone"]')?.value;
                const website = document.querySelector('input[name="business_website"]')?.value;
                if (!name || !desc) { alert('Nama Bisnis dan Deskripsi tidak boleh kosong.'); return; }
                obSave({ step: 6, business_name: name, business_hours: hours, business_description: desc, business_admin_phone: adminPhone, business_website: website });
            } else if (obStep === obTotal) {
                obComplete();
                return;
            }
        }

        // Stop WA polling if leaving step 1
        if (obStep === 1 && dir !== 0) clearInterval(whatsappPollInterval);

        // Transition
        const cur = document.getElementById(`ob-step-${obStep}`);
        cur.classList.remove('active');
        obStep += dir;
        const nxt = document.getElementById(`ob-step-${obStep}`);
        nxt.classList.add('active');

        // Triggers on enter
        if (obStep === 1) {
            initWhatsAppConnection('qr');
            whatsappPollInterval = setInterval(checkWhatsAppStatus, 4000);
        } else if (obStep === 4) {
            document.getElementById('confirm-wa-status').textContent = isWhatsappConnected ? 'Terhubung ✓' : 'Belum (bisa nanti)';

            // AI Provider summary — only show provider name if user actually entered a key
            const cloudProviders = ['google','openrouter','openai','anthropic','groq','grok','deepseek'];
            const pm = { 
                google: 'Google Gemini', 
                openrouter: 'OpenRouter', 
                openai: 'OpenAI', 
                anthropic: 'Anthropic Claude', 
                groq: 'GroqCloud', 
                grok: 'Grok xAI', 
                deepseek: 'DeepSeek', 
                ollama: 'Ollama', 
                openai_compatible: 'Custom OpenAI' 
            };
            const pv = document.querySelector('input[name="ai_provider"]')?.value || 'google';
            const apiKey = document.querySelector('input[name="ai_api_key"]')?.value || '';
            const customUrl = document.querySelector('input[name="custom_url"]')?.value || '';
            const modelName = document.querySelector('input[name="selected_model"]')?.value || '';
            const isCloud = cloudProviders.includes(pv);
            const isLocal = ['ollama','openai_compatible'].includes(pv);
            const aiConnected = (isCloud && apiKey) || (isLocal && customUrl);
            const confirmAiEl = document.getElementById('confirm-ai-brain');
            if (aiConnected) {
                confirmAiEl.textContent = (pm[pv] || pv) + (modelName ? ` (${modelName})` : '');
                confirmAiEl.className = 'text-sm font-bold text-emerald-600';
            } else {
                confirmAiEl.textContent = 'Belum diatur (atur di dashboard)';
                confirmAiEl.className = 'text-sm font-bold text-slate-400';
            }

            // Data Bisnis summary
            const bizName = document.querySelector('input[name="business_name"]')?.value || '';
            const bizDesc = document.querySelector('textarea[name="business_desc"]')?.value || '';
            const confirmBizEl = document.getElementById('confirm-data-bisnis');
            if (bizName && bizDesc) {
                confirmBizEl.textContent = bizName + ' — Tersimpan ✓';
                confirmBizEl.className = 'text-sm font-bold text-emerald-600';
            } else {
                confirmBizEl.textContent = 'Belum diisi (atur di dashboard)';
                confirmBizEl.className = 'text-sm font-bold text-slate-400';
            }
        }

        obUpdateUI();
    }

    function obSave(payload) {
        fetch("{{ route('dashboard.onboarding.save-step') }}", {
            method: "POST",
            headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": "{{ csrf_token() }}" },
            body: JSON.stringify(payload)
        }).then(r => r.json()).then(d => console.log('Step saved', d)).catch(e => console.error(e));
    }

    function obComplete() {
        const btn = document.getElementById('btn-next');
        if (btn) { btn.disabled = true; btn.innerHTML = 'Memproses...'; }
        fetch("{{ route('dashboard.onboarding.complete') }}", {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': "{{ csrf_token() }}" }
        })
        .then(r => r.json())
        .then(d => { if (d.status === 'success') window.location.href = d.redirect || "{{ route('dashboard') }}"; })
        .catch(() => { window.location.href = "{{ route('dashboard') }}"; });
    }

    // ── Mode switching helpers ──────────────────────────────────────────────
    function normalizeOnboardingPhone(raw) {
        let digits = String(raw || '').trim().replace(/\D/g, '');
        if (!digits) return '';
        if (digits.startsWith('00')) digits = digits.slice(2);
        if (digits.startsWith('0')) {
            digits = '62' + digits.replace(/^0+/, '');
        } else if (digits.startsWith('620')) {
            digits = '62' + digits.slice(2).replace(/^0+/, '');
        }
        return digits;
    }

    function switchToPairingMode() {
        waConnectionMode = 'pairing';
        // Hide QR container & mode buttons, show phone input
        const qrBox = document.getElementById('qr-display-container');
        const modeButtons = document.getElementById('wa-mode-buttons');
        const pairingArea = document.getElementById('pairing-input-area');
        const pairingDiv = document.getElementById('pairing-code-display');
        const hintText = document.getElementById('wa-hint-text');
        if (qrBox) qrBox.classList.add('hidden');
        if (modeButtons) modeButtons.classList.add('hidden');
        if (pairingDiv) pairingDiv.classList.add('hidden');
        if (pairingArea) pairingArea.classList.remove('hidden');
        if (hintText) hintText.classList.add('hidden');
        // Stop QR polling while in pairing mode
        clearInterval(whatsappPollInterval);
        whatsappPollInterval = null;
    }

    function switchToQrMode() {
        waConnectionMode = 'qr';
        // Show QR container & mode buttons, hide phone input
        const qrBox = document.getElementById('qr-display-container');
        const modeButtons = document.getElementById('wa-mode-buttons');
        const pairingArea = document.getElementById('pairing-input-area');
        const pairingDiv = document.getElementById('pairing-code-display');
        const hintText = document.getElementById('wa-hint-text');
        if (qrBox) qrBox.classList.remove('hidden');
        if (modeButtons) modeButtons.classList.remove('hidden');
        if (pairingArea) pairingArea.classList.add('hidden');
        if (pairingDiv) pairingDiv.classList.add('hidden');
        if (hintText) hintText.classList.remove('hidden');
        // Re-init QR
        clearInterval(whatsappPollInterval);
        initWhatsAppConnection('qr');
        whatsappPollInterval = setInterval(checkWhatsAppStatus, 4000);
    }

    function requestPairingCode() {
        const phoneInput = document.getElementById('pairing-phone-input');
        const phone = normalizeOnboardingPhone(phoneInput ? phoneInput.value : '');

        if (!phone || phone.length < 8 || phone.length > 15) {
            phoneInput.classList.add('border-red-400');
            phoneInput.placeholder = 'Masukkan nomor yang valid!';
            setTimeout(() => {
                phoneInput.classList.remove('border-red-400');
                phoneInput.placeholder = '628123456789';
            }, 2000);
            return;
        }

        const btn = document.getElementById('btn-request-pairing-code');
        if (btn) { btn.disabled = true; btn.innerHTML = '<span class="animate-spin inline-block w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full"></span> Meminta...'; }

        document.getElementById('wa-connection-status').innerHTML =
            '<span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span> <span class="text-amber-600">Meminta kode pairing...</span>';

        fetch("{{ route('dashboard.onboarding.request-pairing') }}", {
            method: "POST",
            headers: { "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": "{{ csrf_token() }}" },
            body: JSON.stringify({ phone })
        })
        .then(r => r.json())
        .then(data => {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i data-lucide="key" class="w-3.5 h-3.5"></i> Minta Kode Pairing'; if (typeof lucide !== 'undefined') lucide.createIcons(); }

            if (data.connected) {
                isWhatsappConnected = true;
                if (data.id) whatsappDeviceId = data.id;
                document.getElementById('wa-connection-status').innerHTML =
                    '<span class="w-2 h-2 rounded-full bg-emerald-500"></span> <span class="text-emerald-600 font-bold">WhatsApp Terhubung!</span>';
                clearInterval(whatsappPollInterval);
                obUpdateUI();
                setTimeout(() => { if (obStep === 1) obNavigate(1); }, 1500);
                return;
            }

            if (data.error || !(data.code || data.qrValue)) {
                document.getElementById('wa-connection-status').innerHTML =
                    '<span class="w-2 h-2 rounded-full bg-red-500"></span> <span class="text-red-500">' + (data.error || 'Kode pairing gagal dibuat. Coba lagi.') + '</span>';
                return;
            }

            // Show the pairing code
            const pairingArea = document.getElementById('pairing-input-area');
            const pairingDiv = document.getElementById('pairing-code-display');
            const pairingTxt = document.getElementById('pairing-code-text');
            if (pairingArea) pairingArea.classList.add('hidden');
            if (pairingTxt) pairingTxt.textContent = data.code || data.qrValue;
            if (pairingDiv) pairingDiv.classList.remove('hidden');
            if (data.id) whatsappDeviceId = data.id;

            document.getElementById('wa-connection-status').innerHTML =
                '<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> <span class="text-emerald-600 font-bold">Kode diterima! Masukkan di WhatsApp.</span>';

            // Start polling for connection after pairing code shown (without stacking intervals)
            clearInterval(whatsappPollInterval);
            whatsappPollInterval = setInterval(checkWhatsAppStatus, 4000);
        })
        .catch(e => {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i data-lucide="key" class="w-3.5 h-3.5"></i> Coba Lagi'; if (typeof lucide !== 'undefined') lucide.createIcons(); }
            console.error('Pairing code error:', e);
            document.getElementById('wa-connection-status').innerHTML =
                '<span class="w-2 h-2 rounded-full bg-red-500"></span> <span class="text-red-500">Gagal meminta kode. Coba lagi.</span>';
        });
    }

    // ── WhatsApp QR init ────────────────────────────────────────────────────
    function initWhatsAppConnection(mode = 'qr') {
        if (waConnectionMode !== 'qr') return;
        const spinner = document.getElementById('qr-loading-spinner');
        const qrImg = document.getElementById('qr-code-img');
        const pairingDiv = document.getElementById('pairing-code-display');
        if (spinner) spinner.classList.remove('hidden');
        if (qrImg) qrImg.classList.add('hidden');
        if (pairingDiv) pairingDiv.classList.add('hidden');

        fetch("{{ route('dashboard.onboarding.init-whatsapp') }}", {
            method: "POST",
            headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": "{{ csrf_token() }}" },
            body: JSON.stringify({ mode: 'qr' })
        })
        .then(r => r.json())
        .then(data => {
            if (data.id) whatsappDeviceId = data.id;
            if (waConnectionMode !== 'qr') return;
            const qrValue = data.qrValue || null;
            const qrType = data.qrType || 'pending';

            if (qrType === 'connected') {
                isWhatsappConnected = true;
                if (spinner) spinner.classList.add('hidden');
                document.getElementById('wa-connection-status').innerHTML =
                    '<span class="w-2 h-2 rounded-full bg-emerald-500"></span> <span class="text-emerald-600 font-bold">WhatsApp Terhubung!</span>';
                obUpdateUI();
                return;
            }
            if (qrType === 'pending' || !qrValue) {
                if (spinner) spinner.classList.remove('hidden');
                document.getElementById('wa-connection-status').innerHTML =
                    '<span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span> <span class="text-amber-600">Menyiapkan QR...</span>';
                setTimeout(() => { if (obStep === 1 && waConnectionMode === 'qr') initWhatsAppConnection('qr'); }, 3000);
                return;
            }
            if (spinner) spinner.classList.add('hidden');
            if (qrImg) { qrImg.src = qrValue; qrImg.classList.remove('hidden'); }
        })
        .catch(e => { if (spinner) spinner.classList.add('hidden'); console.error(e); });
    }

    function checkWhatsAppStatus() {
        if (!whatsappDeviceId) { initWhatsAppConnection('qr'); return; }
        fetch(`{{ url('dashboard/onboarding/whatsapp-status') }}/${whatsappDeviceId}`)
        .then(r => r.json())
        .then(data => {
            if (data.connected || data.status === 'connected') {
                isWhatsappConnected = true;
                document.getElementById('wa-connection-status').innerHTML =
                    '<span class="w-2 h-2 rounded-full bg-emerald-500"></span> <span class="text-emerald-600 font-bold">WhatsApp Terhubung!</span>';
                clearInterval(whatsappPollInterval);
                obUpdateUI();
                setTimeout(() => { if (obStep === 1) obNavigate(1); }, 1500);
            } else if (data.status === 'connecting') {
                document.getElementById('wa-connection-status').innerHTML =
                    '<span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span> <span class="text-amber-600">Memindai...</span>';
            }
            if (typeof lucide !== 'undefined') lucide.createIcons();
        })
        .catch(e => console.error(e));
    }

    // Init
    document.addEventListener('DOMContentLoaded', () => {
        // Wait for splash to finish
        setTimeout(() => {
            obUpdateUI();
            initWhatsAppConnection('qr');
            whatsappPollInterval = setInterval(checkWhatsAppStatus, 4000);
        }, 2700);
    });

    // Alpine.js onboarding provider component
    function onboardingProviderComponent() {
        return {
            selectedProvider: 'google',
            providerSearch: '',
            providerDropdownOpen: false,
            apiKey: '',
            customUrl: '',
            showKey: false,
            validationStatus: '', // validating, connected, invalid_key, quota_exceeded, network_error
            validationMessage: '',
            models: [],
            selectedModel: '',
            showAllModels: false,
            connections: @json($connections ?? []),
            modelCatalog: @json($modelCatalog ?? []),

            providers: [
                { id: 'google', name: 'Google AI Studio (Gemini)', logo: 'G', bg: 'bg-blue-50 border border-blue-100 text-blue-650', desc: 'Google Gemini via a managed cloud endpoint; no URL needed.' },
                { id: 'openrouter', name: 'OpenRouter', logo: 'OR', bg: 'bg-indigo-50 border border-indigo-100 text-indigo-650', desc: 'Connect with OpenRouter using only your API key.' },
                { id: 'openai', name: 'OpenAI', logo: 'AI', bg: 'bg-emerald-50 border border-emerald-100 text-emerald-650', desc: 'Official OpenAI models with a preconfigured endpoint.' },
                { id: 'anthropic', name: 'Anthropic Claude', logo: 'A', bg: 'bg-amber-50 border border-amber-100 text-amber-650', desc: 'Claude access with automatic cloud endpoint assignment.' },
                { id: 'groq', name: 'GroqCloud', logo: 'GQ', bg: 'bg-orange-50 border border-orange-100 text-orange-650', desc: 'GroqCloud models using high-performance LPU inference.' },
                { id: 'grok', name: 'Grok (xAI)', logo: 'GX', bg: 'bg-purple-50 border border-purple-100 text-purple-650', desc: 'Grok from xAI with a managed API endpoint.' },
                { id: 'deepseek', name: 'DeepSeek', logo: 'DS', bg: 'bg-cyan-50 border border-cyan-100 text-cyan-650', desc: 'Fast DeepSeek access without manual endpoint configuration.' },
                { id: 'ollama', name: 'Ollama', logo: 'OL', bg: 'bg-yellow-50 border border-yellow-100 text-yellow-650', desc: 'Local Ollama endpoint; requires Base Endpoint URL.' },
                { id: 'openai_compatible', name: 'Custom OpenAI Compatible', logo: 'CU', bg: 'bg-slate-50 border border-slate-200 text-slate-650', desc: 'Custom OpenAI-compatible endpoints such as LM Studio, LocalAI, or vLLM.' }
            ],

            init() {
                // Find active provider and set it as selected
                const activeConn = Object.values(this.connections)[0];
                if (activeConn) {
                    this.selectedProvider = activeConn.provider;
                    this.apiKey = '••••••••••••••••';
                    this.customUrl = activeConn.custom_url || '';
                    this.selectedModel = activeConn.selected_model || '';
                    this.loadModelsForProvider(this.selectedProvider);
                } else {
                    this.selectProvider('google');
                }
            },

            getCurrentProviderName() {
                const provider = this.providers.find(p => p.id === this.selectedProvider);
                return provider ? provider.name : 'Choose AI Provider';
            },

            getCurrentProviderLogo() {
                const provider = this.providers.find(p => p.id === this.selectedProvider);
                return provider ? provider.logo : '↓';
            },

            getCurrentProviderDesc() {
                const provider = this.providers.find(p => p.id === this.selectedProvider);
                return provider ? provider.desc : 'Search and select';
            },

            getCurrentProviderBg() {
                const provider = this.providers.find(p => p.id === this.selectedProvider);
                return provider ? provider.bg : 'bg-slate-100 text-slate-600 border border-slate-200';
            },

            filteredProviders() {
                const query = this.providerSearch.trim().toLowerCase();
                return this.providers.filter(provider => {
                    if (!query) return true;
                    return provider.name.toLowerCase().includes(query) || (provider.desc && provider.desc.toLowerCase().includes(query));
                });
            },

            selectProvider(providerId) {
                this.selectedProvider = providerId;
                this.validationStatus = '';
                this.validationMessage = '';
                this.showKey = false;
                this.providerSearch = '';
                this.showAllModels = false;
                this.models = [];
                this.selectedModel = '';

                if (this.connections[providerId]) {
                    this.apiKey = '••••••••••••••••';
                    this.customUrl = this.connections[providerId].custom_url || '';
                    this.selectedModel = this.connections[providerId].selected_model || '';
                    this.loadModelsForProvider(providerId);
                } else {
                    this.apiKey = '';
                    this.customUrl = providerId === 'ollama' ? 'http://localhost:11434' : '';
                    // If Google, we pre-select standard model since it has trial keys fallback
                    if (providerId === 'google') {
                        this.selectedModel = 'gemini-1.5-flash';
                    }
                }
            },

            async loadModelsForProvider(providerId) {
                try {
                    const response = await fetch('/dashboard/ai-settings/fetch-models', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ provider: providerId })
                    });
                    const data = await response.json();
                    if (data.status === 'success') {
                        this.models = data.models || [];
                    }
                } catch (e) {
                    console.error('loadModels error:', e);
                }
            },

            async validateAndSave() {
                // If already connected & key is still masked — just refresh models, no need to re-validate
                const isAlreadySaved = this.connections[this.selectedProvider] &&
                    (this.apiKey === '\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022' || this.apiKey === '');

                if (isAlreadySaved) {
                    this.validationStatus = 'validating';
                    this.validationMessage = 'Mengambil daftar model...';
                    await this.loadModelsForProvider(this.selectedProvider);
                    this.validationStatus = 'connected';
                    this.validationMessage = 'Provider sudah terhubung! Pilih model di bawah.';
                    if (this.models.length > 0 && !this.selectedModel) {
                        this.selectedModel = this.connections[this.selectedProvider].selected_model || this.models[0].id;
                    }
                    return;
                }

                this.validationStatus = 'validating';
                this.validationMessage = 'Menghubungkan & mengambil list model...';
                this.models = [];

                try {
                    const res = await fetch('/dashboard/ai-settings/connection', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({
                            provider: this.selectedProvider,
                            api_key: this.apiKey,
                            custom_url: this.customUrl
                        })
                    });

                    let data;
                    const contentType = res.headers.get('content-type') || '';
                    if (contentType.includes('application/json')) {
                        data = await res.json();
                    } else {
                        // Server returned HTML (e.g., debug error page) — treat as server error
                        this.validationStatus = 'network_error';
                        this.validationMessage = `Server error (HTTP ${res.status}). Periksa log Laravel.`;
                        return;
                    }

                    if (data.status === 'success') {
                        this.validationStatus = 'connected';
                        this.validationMessage = 'Berhasil Terhubung! Pilih model di bawah.';
                        this.models = data.models || [];
                        this.connections[this.selectedProvider] = data.connection;
                        
                        if (data.connection && data.connection.selected_model) {
                            this.selectedModel = data.connection.selected_model;
                        } else if (this.models.length > 0) {
                            await this.selectActiveModel(this.models[0].id);
                        }
                        
                        if (typeof lucide !== 'undefined') {
                            setTimeout(() => lucide.createIcons(), 50);
                        }
                    } else {
                        this.validationStatus = 'invalid_key';
                        this.validationMessage = data.message || 'Gagal terhubung. Periksa API Key Anda.';
                    }
                } catch (e) {
                    console.error('validateAndSave error:', e);
                    this.validationStatus = 'network_error';
                    this.validationMessage = 'Tidak dapat menghubungi server. Periksa koneksi internet.';
                }
            },

            async selectActiveModel(modelId) {
                this.selectedModel = modelId;
                try {
                    const res = await fetch('/dashboard/ai-settings/select-model', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({
                            provider: this.selectedProvider,
                            model: modelId
                        })
                    });
                    const data = await res.json();
                    if (data.status === 'success') {
                        this.connections[this.selectedProvider] = data.connection;
                    }
                } catch (e) {
                    console.error('selectModel error:', e);
                }
            },

            filteredModels() {
                if (this.models.length > 0) {
                    return this.models;
                }
                return this.modelCatalog[this.selectedProvider] || [];
            },

            isCloudProvider() {
                return ['google', 'openrouter', 'openai', 'anthropic', 'groq', 'grok', 'deepseek'].includes(this.selectedProvider);
            }
        };
    }
</script>
