@extends('dashboard.layout')

@section('title', 'Scan QR WhatsApp')
@section('page_title', 'Scan QR WhatsApp')

@section('content')
<div class="max-w-4xl mx-auto py-8 px-4 animate-fadeIn">
    
    <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-center bg-white border border-slate-100 rounded-3xl shadow-[0_15px_40px_rgba(15,23,42,0.02)] p-6 md:p-10">
        
        {{-- Left Column: QR Code Display --}}
        <div class="md:col-span-6 flex flex-col items-center justify-center border-b md:border-b-0 md:border-r border-slate-100 pb-8 md:pb-0 md:pr-8">
            <div class="relative bg-slate-50 border border-slate-100 p-4 rounded-3xl shadow-inner flex items-center justify-center w-72 h-72">
                @if(str_starts_with($qrCode, 'http') || str_starts_with($qrCode, 'data:image'))
                    <img src="{{ $qrCode }}" class="w-64 h-64 object-contain rounded-2xl" alt="WhatsApp Connection QR Code">
                @else
                    {{-- Base64 standard fallback or plain base64 image data --}}
                    <img src="data:image/png;base64,{{ $qrCode }}" class="w-64 h-64 object-contain rounded-2xl" alt="WhatsApp Connection QR Code">
                @endif

                {{-- Connected pulse spinner --}}
                <div class="absolute -top-1 -right-1 w-6 h-6 bg-emerald-500 text-white rounded-full flex items-center justify-center shadow animate-bounce">
                    <span class="w-2.5 h-2.5 rounded-full bg-white animate-ping"></span>
                </div>
            </div>
            
            <div class="mt-6 text-center space-y-1">
                <p class="text-xs text-slate-400 font-bold uppercase tracking-wider flex items-center justify-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                    Menunggu pemindaian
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
                <p class="text-[10px] text-slate-400 leading-relaxed font-medium">Halaman ini akan mengalihkan Anda secara otomatis setelah koneksi terverifikasi oleh server Evolution API.</p>
            </div>
        </div>

    </div>

</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const checkStatusUrl = "{{ route('dashboard.devices.connect.status', $device->id) }}";
        
        // Start Polling Connection Status every 5 seconds
        const pollInterval = setInterval(async () => {
            try {
                const response = await fetch(checkStatusUrl);
                const data = await response.json();
                
                if (data.connected && data.redirect) {
                    clearInterval(pollInterval);
                    // Redirect browser to device list with success state
                    window.location.href = data.redirect;
                }
            } catch (error) {
                console.error("AJAX error polling connection state:", error);
            }
        }, 5000);
    });
</script>
@endsection
