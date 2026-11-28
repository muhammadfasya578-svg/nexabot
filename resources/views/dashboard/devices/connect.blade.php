@extends('dashboard.layout')

@section('title', 'Hubungkan WhatsApp')
@section('page_title', 'Hubungkan WhatsApp')

@section('content')
<div class="max-w-2xl mx-auto py-8 px-4 animate-fadeIn">

    {{-- Main Card --}}
    <div class="bg-white border border-slate-100 rounded-3xl shadow-[0_15px_40px_rgba(15,23,42,0.03)] overflow-hidden">

        {{-- Tab Switcher --}}
        <div class="flex border-b border-slate-100">
            <button id="tabQr" onclick="switchTab('qr')" class="flex-1 py-4 text-sm font-bold text-center transition-all duration-300 border-b-2 border-emerald-500 text-emerald-600 bg-emerald-50/50">
                <i data-lucide="qr-code" class="w-4 h-4 inline-block mr-1.5 -mt-0.5"></i>
                Scan QR Code
            </button>
            <button id="tabPhone" onclick="switchTab('phone')" class="flex-1 py-4 text-sm font-bold text-center transition-all duration-300 border-b-2 border-transparent text-slate-400 hover:text-slate-600">
                <i data-lucide="smartphone" class="w-4 h-4 inline-block mr-1.5 -mt-0.5"></i>
                Tautkan via Nomor Telepon
            </button>
        </div>

        {{-- ============================================= --}}
        {{-- TAB 1: QR Code Scan --}}
        {{-- ============================================= --}}
        <div id="panelQr" class="p-8 md:p-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">

                {{-- QR Display --}}
                <div class="flex flex-col items-center justify-center">
                    <div class="relative bg-slate-50 border border-slate-100 p-4 rounded-3xl shadow-inner flex items-center justify-center w-72 h-72">
                        <div id="qrPlaceholder" class="w-64 h-64 flex items-center justify-center text-center text-sm text-slate-400">
                            <div>
                                <div class="w-10 h-10 mx-auto mb-3 border-4 border-emerald-200 border-t-emerald-500 rounded-full animate-spin"></div>
                                <p class="text-xs text-slate-400">Memuat QR Code...</p>
                            </div>
                        </div>

                        <div id="qrCodeContainer" class="w-64 h-64 rounded-2xl bg-white border border-slate-200 flex items-center justify-center" style="display: none;">
                            <img id="qrImage" src="" class="max-w-full max-h-full rounded-xl" alt="WhatsApp QR Code">
                        </div>

                        {{-- Pulse --}}
                        <div class="absolute -top-1 -right-1 w-6 h-6 bg-emerald-500 text-white rounded-full flex items-center justify-center shadow animate-bounce">
                            <span class="w-2.5 h-2.5 rounded-full bg-white animate-ping"></span>
                        </div>
                    </div>

                    <div class="mt-5 text-center space-y-1">
                        <p class="text-xs text-slate-400 font-bold uppercase tracking-wider flex items-center justify-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            Menunggu koneksi WhatsApp
                        </p>
                        <p class="text-[10px] text-slate-300">QR Code diperbarui otomatis</p>
                    </div>
                </div>

                {{-- Instructions --}}
                <div class="space-y-5">
                    <div>
                        <span class="text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-100 px-2.5 py-1 rounded-full font-bold uppercase tracking-wider">Langkah Koneksi</span>
                        <h2 class="text-xl font-extrabold text-slate-900 mt-3 tracking-tight">Scan QR Code</h2>
                        <p class="text-xs text-slate-400 mt-1 font-medium leading-relaxed">Pindai kode QR dengan WhatsApp di ponsel Anda.</p>
                    </div>

                    <ol class="space-y-3.5 text-xs text-slate-600 font-semibold">
                        <li class="flex gap-3">
                            <span class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 font-extrabold flex items-center justify-center shrink-0 border border-emerald-100">1</span>
                            <span class="leading-relaxed mt-0.5">Buka <strong class="text-slate-800">WhatsApp</strong> di ponsel Anda.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 font-extrabold flex items-center justify-center shrink-0 border border-emerald-100">2</span>
                            <span class="leading-relaxed mt-0.5">Ketuk <strong class="text-slate-800">Menu ⋮</strong> atau buka <strong class="text-slate-800">Pengaturan</strong>.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 font-extrabold flex items-center justify-center shrink-0 border border-emerald-100">3</span>
                            <span class="leading-relaxed mt-0.5">Pilih <strong class="text-slate-800">Perangkat Tertaut</strong>.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 font-extrabold flex items-center justify-center shrink-0 border border-emerald-100">4</span>
                            <span class="leading-relaxed mt-0.5">Ketuk <strong class="text-slate-800">Tautkan Perangkat</strong> dan arahkan kamera ke QR Code.</span>
                        </li>
                    </ol>

                    {{-- Verifikasi nomor --}}
                    <div class="pt-4 border-t border-slate-100">
                        <label class="block text-[10px] text-slate-500 font-semibold mb-1">Nomor WhatsApp (opsional, untuk verifikasi)</label>
                        <input id="expectedPhone" type="text" placeholder="Contoh: 6281234567890" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400 outline-none transition" />
                        <p class="text-[10px] text-slate-400 mt-1">Nomor ini digunakan untuk memvalidasi perangkat yang tersambung.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================= --}}
        {{-- TAB 2: Link via Phone Number (Pairing Code) --}}
        {{-- ============================================= --}}
        <div id="panelPhone" class="p-8 md:p-10" style="display: none;">

            {{-- Step 1: Phone Input --}}
            <div id="phoneStep1" class="max-w-md mx-auto text-center space-y-6">
                <div>
                    <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center">
                        <i data-lucide="smartphone" class="w-8 h-8 text-emerald-500"></i>
                    </div>
                    <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Masukkan Nomor Telepon</h2>
                    <p class="text-sm text-slate-400 mt-1">Pilih negara lalu masukkan nomor WhatsApp Anda.</p>
                </div>

                {{-- Country Selector --}}
                <div class="relative">
                    <select
                        id="pairingCountryCode"
                        onchange="updateDialPrefix()"
                        class="w-full appearance-none border border-slate-200 rounded-xl px-4 py-3 pr-10 bg-white text-sm font-semibold text-slate-700 outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400 transition cursor-pointer"
                    >
                        <option value="62" selected>🇮🇩 Indonesia (+62)</option>
                        <option value="60">🇲🇾 Malaysia (+60)</option>
                        <option value="65">🇸🇬 Singapura (+65)</option>
                        <option value="61">🇦🇺 Australia (+61)</option>
                        <option value="1">🇺🇸 Amerika Serikat / Kanada (+1)</option>
                        <option value="44">🇬🇧 Inggris (+44)</option>
                        <option value="81">🇯🇵 Jepang (+81)</option>
                        <option value="82">🇰🇷 Korea Selatan (+82)</option>
                        <option value="91">🇮🇳 India (+91)</option>
                        <option value="966">🇸🇦 Arab Saudi (+966)</option>
                        <option value="971">🇦🇪 Uni Emirat Arab (+971)</option>
                    </select>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 pointer-events-none absolute right-4 top-1/2 -translate-y-1/2"></i>
                </div>

                {{-- Phone Input --}}
                <div class="relative">
                    <div class="flex items-stretch border border-slate-200 rounded-xl overflow-hidden focus-within:ring-2 focus-within:ring-emerald-200 focus-within:border-emerald-400 transition">
                        <div class="px-4 py-3 bg-slate-50 border-r border-slate-200 flex items-center">
                            <span id="pairingDialPrefix" class="text-sm font-bold text-slate-500">+62</span>
                        </div>
                        <input 
                            id="pairingPhoneInput" 
                            type="tel" 
                            placeholder="812 3456 7890" 
                            class="flex-1 px-4 py-3 text-sm text-slate-700 outline-none bg-white"
                            maxlength="20"
                        />
                    </div>
                    <p class="text-[10px] text-slate-400 mt-2 text-left">Masukkan nomor WhatsApp Anda (cth: 81234567890 atau 081234567890).</p>
                </div>

                {{-- Submit Button --}}
                <button 
                    type="button"
                    id="btnRequestPairing" 
                    onclick="requestPairingCode()" 
                    class="w-full max-w-xs mx-auto flex items-center justify-center gap-2 px-6 py-3 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-sm rounded-full shadow-lg shadow-emerald-500/20 transition-all duration-300 hover:shadow-emerald-500/30 hover:scale-[1.02] active:scale-[0.98]"
                >
                    <span id="btnPairingText">Berikutnya</span>
                    <div id="btnPairingSpinner" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin" style="display: none;"></div>
                </button>

                {{-- Error Message --}}
                <div id="pairingError" class="text-sm text-red-500 font-medium" style="display: none;"></div>

                {{-- Switch to QR --}}
                <button type="button" onclick="switchTab('qr')" class="text-sm text-emerald-600 hover:text-emerald-700 font-semibold inline-flex items-center gap-1 transition">
                    <i data-lucide="qr-code" class="w-4 h-4"></i>
                    Login dengan kode QR
                    <i data-lucide="chevron-right" class="w-3 h-3"></i>
                </button>
            </div>

            {{-- Step 2: Pairing Code Display --}}
            <div id="phoneStep2" class="max-w-lg mx-auto text-center space-y-6" style="display: none;">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Masukkan Kode di Telepon</h2>
                    <p class="text-sm text-slate-400 mt-1">
                        Menautkan akun WhatsApp <strong id="linkedPhoneDisplay" class="text-emerald-600"></strong> 
                        <button type="button" onclick="goBackToPhoneInput()" class="text-emerald-500 hover:text-emerald-600 font-bold underline ml-1">(edit)</button>
                    </p>
                </div>

                {{-- Pairing Code Boxes --}}
                <div class="py-4 space-y-3">
                    <div id="pairingCodeBoxes" class="flex items-center justify-center gap-2 flex-wrap">
                        {{-- JS will insert individual letter boxes here --}}
                    </div>
                    <div class="flex items-center justify-center gap-3">
                        <button type="button" id="btnCopyPairingCode" onclick="copyPairingCode()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 transition">
                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            <span id="copyPairingText">Salin Kode</span>
                        </button>
                        <button type="button" onclick="goBackToPhoneInput()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-xs font-bold text-emerald-700 transition">
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                            Minta Kode Baru
                        </button>
                    </div>
                </div>

                <div id="pairingStep2Error" class="text-sm text-red-500 font-medium" style="display: none;"></div>

                {{-- Instructions --}}
                <div class="max-w-sm mx-auto text-left space-y-4">
                    <div class="flex gap-3 items-start">
                        <span class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">1</span>
                        <span class="text-sm text-slate-600">Buka WhatsApp <span class="inline-block w-5 h-5 align-middle"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#25D366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg></span> di telepon</span>
                    </div>
                    <div class="flex gap-3 items-start">
                        <span class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <span class="text-sm text-slate-600">Di Android ketuk <strong>Menu ⋮</strong> · Di iPhone ketuk <strong>Pengaturan ⚙</strong></span>
                    </div>
                    <div class="flex gap-3 items-start">
                        <span class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">3</span>
                        <span class="text-sm text-slate-600">Ketuk <strong>Perangkat tertaut</strong>, lalu <strong>Tautkan perangkat</strong></span>
                    </div>
                    <div class="flex gap-3 items-start">
                        <span class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">4</span>
                        <span class="text-sm text-slate-600">Ketuk <strong>Tautkan dengan nomor telepon saja</strong>, lalu masukkan kode ini di telepon Anda</span>
                    </div>
                </div>

                {{-- Switch to QR --}}
                <button type="button" onclick="switchTab('qr')" class="text-sm text-emerald-600 hover:text-emerald-700 font-semibold inline-flex items-center gap-1 transition mt-4">
                    <i data-lucide="qr-code" class="w-4 h-4"></i>
                    Login dengan kode QR
                    <i data-lucide="chevron-right" class="w-3 h-3"></i>
                </button>

                {{-- Expiry Timer --}}
                <div class="text-xs text-slate-400">
                    Kode berlaku <span id="pairingTimer" class="font-bold text-amber-500">120</span> detik
                </div>
            </div>
        </div>

    </div>

</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const checkStatusUrl = "{{ route('dashboard.devices.connect.status', $device->id) }}";
        const qrStatusUrl = "{{ route('dashboard.devices.connect.qr', $device->id) }}";
        const pairingUrl = "{{ route('dashboard.devices.connect.pairing-code', $device->id) }}";
        const csrfToken = "{{ csrf_token() }}";

        let qrPoll = null;
        let pairingTimerInterval = null;
        let currentTab = 'qr';
        let activePairingPhone = '';
        let currentPairingCode = '';
        let isCheckingStatus = false;

        function stopQrPolling() {
            if (qrPoll) {
                clearInterval(qrPoll);
                qrPoll = null;
            }
        }

        function clearPairingCountdown() {
            if (pairingTimerInterval) {
                clearInterval(pairingTimerInterval);
                pairingTimerInterval = null;
            }
        }

        window.updateDialPrefix = function() {
            const select = document.getElementById('pairingCountryCode');
            const prefix = document.getElementById('pairingDialPrefix');
            if (select && prefix) {
                prefix.textContent = '+' + select.value;
            }
        };

        function normalizePhoneNumber(rawInput, dialCode) {
            let digits = String(rawInput || '').replace(/\D/g, '');
            if (!digits) return '';

            if (digits.startsWith('00')) {
                digits = digits.slice(2);
            }

            if (digits.startsWith('0')) {
                digits = dialCode + digits.replace(/^0+/, '');
            } else if (digits.startsWith(dialCode) && digits.length >= dialCode.length + 7) {
                if (digits.startsWith(dialCode + '0')) {
                    digits = dialCode + digits.slice(dialCode.length).replace(/^0+/, '');
                }
            } else {
                digits = dialCode + digits;
            }

            return digits;
        }

        // ===== Tab Switching =====
        window.switchTab = function(tab) {
            const tabQr = document.getElementById('tabQr');
            const tabPhone = document.getElementById('tabPhone');
            const panelQr = document.getElementById('panelQr');
            const panelPhone = document.getElementById('panelPhone');
            currentTab = tab;

            if (tab === 'qr') {
                tabQr.className = 'flex-1 py-4 text-sm font-bold text-center transition-all duration-300 border-b-2 border-emerald-500 text-emerald-600 bg-emerald-50/50';
                tabPhone.className = 'flex-1 py-4 text-sm font-bold text-center transition-all duration-300 border-b-2 border-transparent text-slate-400 hover:text-slate-600';
                panelQr.style.display = '';
                panelPhone.style.display = 'none';
                clearPairingCountdown();
                activePairingPhone = '';
                startQrPolling();
            } else {
                tabPhone.className = 'flex-1 py-4 text-sm font-bold text-center transition-all duration-300 border-b-2 border-emerald-500 text-emerald-600 bg-emerald-50/50';
                tabQr.className = 'flex-1 py-4 text-sm font-bold text-center transition-all duration-300 border-b-2 border-transparent text-slate-400 hover:text-slate-600';
                panelPhone.style.display = '';
                panelQr.style.display = 'none';
                stopQrPolling();
            }

            // Reinitialize lucide icons for newly visible elements
            if (window.lucide) lucide.createIcons();
        };

        // ===== QR Code Polling =====
        function showQrImage(src) {
            const img = document.getElementById('qrImage');
            const qrContainer = document.getElementById('qrCodeContainer');
            const placeholder = document.getElementById('qrPlaceholder');

            if (!src) {
                qrContainer.style.display = 'none';
                placeholder.style.display = 'flex';
                return;
            }

            img.src = src;
            img.style.display = 'block';
            qrContainer.style.display = 'flex';
            placeholder.style.display = 'none';
        }

        async function refreshQr() {
            if (currentTab !== 'qr') return;
            try {
                const resp = await fetch(qrStatusUrl, { headers: { 'Accept': 'application/json' } });
                if (!resp.ok) return;
                const jd = await resp.json();

                if (jd.qrType === 'connected') {
                    pollConnectionStatus();
                    return;
                }

                if (jd.qrType === 'image' && jd.qrValue) {
                    let src = jd.qrValue;
                    if (!src.startsWith('http') && !src.startsWith('data:')) {
                        src = 'data:image/png;base64,' + src;
                    }
                    showQrImage(src);
                } else {
                    showQrImage(null);
                }
            } catch (e) {
                console.error('QR poll error', e);
            }
        }

        function startQrPolling() {
            stopQrPolling();
            refreshQr();
            qrPoll = setInterval(refreshQr, 2000);
        }

        // Start QR polling initially
        startQrPolling();

        // Allow Enter key on phone input
        const pairingPhoneInputEl = document.getElementById('pairingPhoneInput');
        if (pairingPhoneInputEl) {
            pairingPhoneInputEl.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    window.requestPairingCode();
                }
            });
        }

        // ===== Pairing Code Request =====
        window.requestPairingCode = async function() {
            const input = document.getElementById('pairingPhoneInput');
            const countrySelect = document.getElementById('pairingCountryCode');
            const dialCode = countrySelect ? countrySelect.value : '62';
            const fullPhone = normalizePhoneNumber(input.value, dialCode);
            const errorDiv = document.getElementById('pairingError');
            const step2ErrorDiv = document.getElementById('pairingStep2Error');
            const btnText = document.getElementById('btnPairingText');
            const btnSpinner = document.getElementById('btnPairingSpinner');
            const btn = document.getElementById('btnRequestPairing');

            errorDiv.style.display = 'none';
            if (step2ErrorDiv) step2ErrorDiv.style.display = 'none';

            if (!fullPhone || fullPhone.length < 8 || fullPhone.length > 15) {
                errorDiv.textContent = 'Masukkan nomor telepon yang valid (contoh: 81234567890).';
                errorDiv.style.display = 'block';
                return;
            }

            // Show spinner
            btnText.textContent = 'Menghubungkan...';
            btnSpinner.style.display = 'block';
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');

            try {
                const resp = await fetch(pairingUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ phone: fullPhone })
                });

                let data = {};
                const contentType = resp.headers.get('content-type') || '';
                if (contentType.includes('application/json')) {
                    data = await resp.json();
                }

                if (data.connected && data.redirect) {
                    stopQrPolling();
                    clearPairingCountdown();
                    window.location.href = data.redirect;
                    return;
                }

                if (resp.ok && data.success && data.code) {
                    const resolvedPhone = data.phone || fullPhone;
                    activePairingPhone = resolvedPhone;
                    showPairingCodeStep(data.code, resolvedPhone, dialCode);
                } else {
                    if (resp.status === 419) {
                        errorDiv.textContent = 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.';
                    } else {
                        errorDiv.textContent = data.error || 'Gagal mendapatkan kode pairing. Coba lagi.';
                    }
                    errorDiv.style.display = 'block';
                }
            } catch (e) {
                errorDiv.textContent = 'Koneksi ke server gagal. Coba lagi.';
                errorDiv.style.display = 'block';
            }

            // Reset button
            btnText.textContent = 'Berikutnya';
            btnSpinner.style.display = 'none';
            btn.disabled = false;
            btn.classList.remove('opacity-70', 'cursor-not-allowed');
        };

        function formatPhoneForDisplay(phone, dialCode) {
            if (dialCode && phone.startsWith(dialCode)) {
                const rest = phone.slice(dialCode.length);
                return `+${dialCode} ${rest.replace(/(\d{3})(\d{4})(\d+)/, '$1-$2-$3')}`;
            }
            return '+' + phone;
        }

        function showPairingCodeStep(code, phone, dialCode = '62') {
            document.getElementById('phoneStep1').style.display = 'none';
            document.getElementById('phoneStep2').style.display = '';
            currentPairingCode = String(code).trim();

            // Display phone
            document.getElementById('linkedPhoneDisplay').textContent = formatPhoneForDisplay(phone, dialCode);

            // Build pairing code boxes
            const boxContainer = document.getElementById('pairingCodeBoxes');
            boxContainer.innerHTML = '';

            const chars = currentPairingCode.replace(/[-\s]/g, '').toUpperCase().split('');
            chars.forEach((char, i) => {
                if (i === 4) {
                    // Add dash separator
                    const dash = document.createElement('span');
                    dash.className = 'text-2xl font-bold text-slate-300 mx-1';
                    dash.textContent = '-';
                    boxContainer.appendChild(dash);
                }

                const box = document.createElement('div');
                box.className = 'w-12 h-14 rounded-xl border-2 border-slate-200 bg-white flex items-center justify-center text-xl font-bold text-slate-800 shadow-sm transition-all duration-300';
                box.textContent = char;
                box.style.opacity = '0';
                box.style.transform = 'translateY(10px)';
                boxContainer.appendChild(box);

                // Animate in with stagger
                setTimeout(() => {
                    box.style.opacity = '1';
                    box.style.transform = 'translateY(0)';
                }, 100 + (i * 60));
            });

            // Start countdown timer
            startPairingTimer();

            if (window.lucide) lucide.createIcons();
        }

        window.copyPairingCode = async function() {
            if (!currentPairingCode) return;
            const label = document.getElementById('copyPairingText');
            try {
                await navigator.clipboard.writeText(currentPairingCode);
                if (label) {
                    label.textContent = 'Tersalin!';
                    setTimeout(() => { label.textContent = 'Salin Kode'; }, 2000);
                }
            } catch (e) {
                console.error('Clipboard copy failed:', e);
            }
        };

        window.goBackToPhoneInput = function() {
            document.getElementById('phoneStep1').style.display = '';
            document.getElementById('phoneStep2').style.display = 'none';
            const step2ErrorDiv = document.getElementById('pairingStep2Error');
            if (step2ErrorDiv) step2ErrorDiv.style.display = 'none';
            activePairingPhone = '';
            currentPairingCode = '';
            clearPairingCountdown();
        };

        function startPairingTimer() {
            clearPairingCountdown();
            let seconds = 120;
            const timerEl = document.getElementById('pairingTimer');
            timerEl.textContent = seconds;

            pairingTimerInterval = setInterval(() => {
                seconds--;
                timerEl.textContent = seconds;
                if (seconds <= 0) {
                    clearPairingCountdown();
                    timerEl.textContent = '0';
                    goBackToPhoneInput();
                    const errorDiv = document.getElementById('pairingError');
                    errorDiv.textContent = 'Kode pairing telah kedaluwarsa. Silakan minta kode baru.';
                    errorDiv.style.display = 'block';
                }
            }, 1000);
        }

        // ===== Connection Status Polling (works for both QR and Pairing Code) =====
        async function pollConnectionStatus() {
            if (isCheckingStatus) return;
            isCheckingStatus = true;

            try {
                let phone = '';
                if (currentTab === 'phone') {
                    phone = activePairingPhone;
                } else {
                    const phoneInput = document.getElementById('expectedPhone');
                    phone = phoneInput ? phoneInput.value.trim() : '';
                }

                const url = phone ? `${checkStatusUrl}?phone=${encodeURIComponent(phone)}` : checkStatusUrl;
                const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!response.ok) return;
                const data = await response.json();

                if (data.connected && data.redirect) {
                    stopQrPolling();
                    clearPairingCountdown();
                    window.location.href = data.redirect;
                } else if (data.mismatch && data.error) {
                    const step2ErrorDiv = document.getElementById('pairingStep2Error');
                    const errorDiv = document.getElementById('pairingError');
                    if (currentTab === 'phone' && step2ErrorDiv && document.getElementById('phoneStep2').style.display !== 'none') {
                        step2ErrorDiv.textContent = data.error;
                        step2ErrorDiv.style.display = 'block';
                    } else if (errorDiv) {
                        errorDiv.textContent = data.error;
                        errorDiv.style.display = 'block';
                    }
                } else if (currentTab === 'phone' && activePairingPhone && data.state === 'disconnected' && document.getElementById('phoneStep2').style.display !== 'none') {
                    goBackToPhoneInput();
                    const errorDiv = document.getElementById('pairingError');
                    if (errorDiv) {
                        errorDiv.textContent = 'Sesi pairing terputus atau kedaluwarsa. Silakan minta kode baru.';
                        errorDiv.style.display = 'block';
                    }
                }
            } catch (error) {
                console.error("Status poll error:", error);
            } finally {
                isCheckingStatus = false;
            }
        }

        setInterval(pollConnectionStatus, 3000);
    });
</script>
@endsection
