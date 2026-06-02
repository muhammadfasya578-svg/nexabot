@extends('dashboard.layout')

@section('title', 'Scan QR WhatsApp')
@section('page_title', 'Scan QR WhatsApp')

@section('content')
<div class="max-w-4xl mx-auto py-8 px-4 animate-fadeIn">
    
    <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-center bg-white border border-slate-100 rounded-3xl shadow-[0_15px_40px_rgba(15,23,42,0.02)] p-6 md:p-10">
        
        {{-- Left Column: QR Code Display --}}
        <div class="md:col-span-6 flex flex-col items-center justify-center border-b md:border-b-0 md:border-r border-slate-100 pb-8 md:pb-0 md:pr-8">
            <div class="relative bg-slate-50 border border-slate-100 p-4 rounded-3xl shadow-inner flex items-center justify-center w-72 h-72">
                <div id="qrPlaceholder" class="w-64 h-64 flex items-center justify-center text-center text-sm text-slate-400" style="display: none;">
                    Data kode tidak tersedia. Silakan muat ulang halaman.
                </div>

                <div id="qrCodeContainer" class="w-64 h-64 rounded-2xl bg-white border border-slate-200 flex items-center justify-center" style="display: none;">
                    <img id="qrImage" src="" class="max-w-full max-h-full" alt="WhatsApp Connection QR Code">
                </div>

                <div id="pairingCodeContainer" class="w-64 h-64 rounded-2xl bg-white border border-slate-200 p-4 flex flex-col items-center justify-center text-center" style="display: none;">
                    <div class="text-xs text-slate-500 uppercase tracking-[0.25em] mb-3">Masukkan Kode di WhatsApp</div>
                    <div id="pairingCodeValue" class="grid grid-cols-4 gap-2 text-lg font-semibold text-slate-900"></div>
                    <div class="mt-3 text-[10px] text-slate-400">Buka WhatsApp di ponsel, pilih Tautkan Perangkat dengan nomor telepon, lalu masukkan kode berikut.</div>
                </div>


                {{-- Connected pulse spinner --}}
                <div class="absolute -top-1 -right-1 w-6 h-6 bg-emerald-500 text-white rounded-full flex items-center justify-center shadow animate-bounce">
                    <span class="w-2.5 h-2.5 rounded-full bg-white animate-ping"></span>
                </div>
            </div>
            
            <div class="mt-6 text-center space-y-1">
                <p class="text-xs text-slate-400 font-bold uppercase tracking-wider flex items-center justify-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                    Menunggu koneksi WhatsApp
                </p>
                <p class="text-[10px] text-slate-300 font-bold">QR Code diperbarui otomatis</p>
            </div>
        </div>

        {{-- Right Column: Setup Instructions --}}
        <div class="md:col-span-6 space-y-6 md:pl-4">
            <div>
                <span class="text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-100 px-2.5 py-1 rounded-full font-bold uppercase tracking-wider">Langkah Koneksi</span>
                <h2 class="text-xl font-extrabold text-slate-900 mt-3 tracking-tight">Hubungkan WhatsApp Anda</h2>
                <p class="text-xs text-slate-400 mt-1 font-medium leading-relaxed">Ikuti petunjuk di bawah ini menggunakan aplikasi WhatsApp di ponsel Anda.</p>
            </div>

            <ol class="space-y-4 text-xs text-slate-600 font-semibold">
                <li class="flex gap-3">
                    <span class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 font-extrabold flex items-center justify-center shrink-0 border border-emerald-100">1</span>
                    <span class="leading-relaxed mt-0.5">Buka aplikasi <strong class="text-slate-800 font-bold">WhatsApp</strong> di ponsel Anda.</span>
                </li>
                <li class="flex gap-3">
                    <span class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 font-extrabold flex items-center justify-center shrink-0 border border-emerald-100">2</span>
                    <span class="leading-relaxed mt-0.5">Ketuk ikon <strong class="text-slate-800 font-bold">Menu (tiga titik)</strong> di pojok kanan atas atau buka <strong class="text-slate-800 font-bold">Pengaturan</strong>.</span>
                </li>
                <li class="flex gap-3">
                    <span class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 font-extrabold flex items-center justify-center shrink-0 border border-emerald-100">3</span>
                    <span class="leading-relaxed mt-0.5">Pilih opsi <strong class="text-slate-800 font-bold">Perangkat Tertaut</strong> (Linked Devices).</span>
                </li>
                <li class="flex gap-3">
                    <span class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 font-extrabold flex items-center justify-center shrink-0 border border-emerald-100">4</span>
                    <span class="leading-relaxed mt-0.5">Ketuk tombol <strong class="text-slate-800 font-bold">Tautkan Perangkat</strong> dan arahkan kamera ponsel Anda untuk memindai QR Code di layar.</span>
                </li>
            </ol>

            <div class="pt-4 border-t border-slate-50 flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-slate-50 flex items-center justify-center text-slate-400 shrink-0">
                    <i data-lucide="info" class="w-5 h-5"></i>
                </div>
                <p class="text-[10px] text-slate-400 leading-relaxed font-medium">Masukkan nomor WhatsApp Anda supaya sistem bisa menyelesaikan tautan perangkat dengan benar.</p>
            </div>

            <div class="mt-3">
                <label class="block text-[10px] text-slate-500 font-semibold mb-1">Nomor WhatsApp yang akan ditautkan</label>
                <input id="expectedPhone" type="text" placeholder="Contoh: 6281234567890" class="w-full px-3 py-2 border rounded-lg text-sm" />
                <p class="text-[10px] text-slate-400 mt-1">Tulis nomor yang sama dengan akun WhatsApp yang Anda gunakan saat memindai QR.</p>
            </div>
        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const checkStatusUrl = "{{ route('dashboard.devices.connect.status', $device->id) }}";
        const qrStatusUrl = "{{ route('dashboard.devices.connect.qr', $device->id) }}";

        function showQrImage(src) {
            const img = document.getElementById('qrImage');
            const qrContainer = document.getElementById('qrCodeContainer');
            const codeContainer = document.getElementById('pairingCodeContainer');
            const placeholder = document.getElementById('qrPlaceholder');

            if (!src) {
                img.style.display = 'none';
                qrContainer.style.display = 'none';
                codeContainer.style.display = 'none';
                placeholder.style.display = 'flex';
                return;
            }

            img.src = src;
            img.style.display = 'block';
            qrContainer.style.display = 'flex';
            codeContainer.style.display = 'none';
            placeholder.style.display = 'none';
        }

        function showPairingCode(code) {
            const qrContainer = document.getElementById('qrCodeContainer');
            const codeContainer = document.getElementById('pairingCodeContainer');
            const placeholder = document.getElementById('qrPlaceholder');
            const codeValue = document.getElementById('pairingCodeValue');

            codeValue.innerHTML = '';
            const tokens = code.trim().split(/[-\s]/g).filter(Boolean);
            tokens.forEach(token => {
                const group = document.createElement('div');
                group.className = 'px-3 py-2 border border-slate-200 rounded-xl bg-slate-50';
                group.textContent = token;
                codeValue.appendChild(group);
            });

            qrContainer.style.display = 'none';
            codeContainer.style.display = 'flex';
            placeholder.style.display = 'none';
        }

        async function refreshQr() {
            try {
                const resp = await fetch(qrStatusUrl);
                const jd = await resp.json();

                if (jd.qrType === 'image' && jd.qrValue) {
                    let src = jd.qrValue;
                    if (!src.startsWith('http') && !src.startsWith('data:')) {
                        src = 'data:image/png;base64,' + src;
                    }
                    showQrImage(src);
                } else if (jd.qrType === 'code' && jd.qrValue) {
                    showPairingCode(jd.qrValue);
                } else {
                    showQrImage(null);
                }

                if (jd.state === 'connected') {
                    clearInterval(qrPoll);
                }
            } catch (e) {
                console.error('QR poll error', e);
            }
        }

        const qrPoll = setInterval(refreshQr, 2000);
        refreshQr();

        const pollInterval = setInterval(async () => {
            try {
                const phoneInput = document.getElementById('expectedPhone');
                const phone = phoneInput ? phoneInput.value.trim() : '';
                const url = phone ? `${checkStatusUrl}?phone=${encodeURIComponent(phone)}` : checkStatusUrl;

                const response = await fetch(url);
                const data = await response.json();

                if (data.connected && data.redirect) {
                    clearInterval(pollInterval);
                    clearInterval(qrPoll);
                    window.location.href = data.redirect;
                }
            } catch (error) {
                console.error("AJAX error polling connection state:", error);
            }
        }, 5000);
    });
</script>
@endsection
