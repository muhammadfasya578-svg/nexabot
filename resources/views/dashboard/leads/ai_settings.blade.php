@extends('dashboard.layout')

@section('title', 'AI Lead Assistant Settings')
@section('page_title', 'AI Lead Assistant Configuration')

@section('content')
<div class="max-w-4xl mx-auto space-y-6 animate-fadeIn pb-12">
    <!-- Header Card with Gradient -->
    <div class="bg-gradient-to-r from-indigo-700 via-purple-700 to-pink-700 rounded-3xl p-6 md:p-8 text-white shadow-xl relative overflow-hidden">
        <div class="absolute right-0 top-0 -mt-16 -mr-16 w-64 h-64 bg-white/5 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute left-0 bottom-0 -mb-16 -ml-16 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
        
        <div class="relative z-10 space-y-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold uppercase bg-white/10 text-pink-200 border border-white/10 tracking-wider">
                <i data-lucide="sparkles" class="w-3.5 h-3.5 text-pink-300"></i>
                AI Sales Assistant
            </span>
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">AI Lead Assistant</h1>
            <p class="text-sm text-indigo-100 max-w-xl font-medium">
                Ubah CRM Anda menjadi mesin penjualan pintar. AI akan menganalisis percakapan WhatsApp pelanggan Anda secara otomatis dan memberikan rekomendasi status secara real-time.
            </p>
        </div>
    </div>

    <!-- Alert Success / Error -->
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-800 rounded-2xl p-4 flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-emerald-500 text-white flex items-center justify-center shrink-0">
                <i data-lucide="check" class="w-5 h-5"></i>
            </div>
            <span class="text-sm font-bold">{{ session('success') }}</span>
        </div>
    @endif

    <form action="{{ route('dashboard.leads.ai-settings.update') }}" method="POST" class="space-y-6">
        @csrf
        
        <!-- Main Settings Card -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">Status AI Assistant</h2>
                    <p class="text-xs text-slate-400 font-semibold">Aktifkan atau matikan asisten pintar ini untuk CRM Anda.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="enabled" value="1" class="sr-only peer" {{ $settings->enabled ? 'checked' : '' }}>
                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                </label>
            </div>

            <!-- Features Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Autopilot Configs -->
                <div class="space-y-4">
                    <h3 class="text-xs font-extrabold text-slate-400 uppercase tracking-wider">Metode Deteksi & Analisis</h3>
                    
                    <div class="flex items-start gap-3 p-3 hover:bg-slate-50/55 rounded-2xl transition duration-200">
                        <input type="checkbox" id="auto_analyze_chat" name="auto_analyze_chat" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->auto_analyze_chat ? 'checked' : '' }}>
                        <label for="auto_analyze_chat" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Analisis Percakapan Otomatis</span>
                            <span class="block text-[10px] text-slate-400 font-semibold mt-0.5">Analisis isi pesan WhatsApp secara berkala untuk mendeteksi intensitas pembelian.</span>
                        </label>
                    </div>

                    <div class="flex items-start gap-3 p-3 hover:bg-slate-50/55 rounded-2xl transition duration-200">
                        <input type="checkbox" id="rec_lead_status" name="rec_lead_status" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->rec_lead_status ? 'checked' : '' }}>
                        <label for="rec_lead_status" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Rekomendasi Status Lead</span>
                            <span class="block text-[10px] text-slate-400 font-semibold mt-0.5">Munculkan kartu rekomendasi status di board CRM agar Anda dapat menyetujui perubahan status.</span>
                        </label>
                    </div>

                    <div class="flex items-start gap-3 p-3 hover:bg-slate-50/55 rounded-2xl transition duration-200">
                        <input type="checkbox" id="show_ai_confidence" name="show_ai_confidence" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->show_ai_confidence ? 'checked' : '' }}>
                        <label for="show_ai_confidence" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Tampilkan Confidence AI</span>
                            <span class="block text-[10px] text-slate-400 font-semibold mt-0.5">Perlihatkan tingkat keyakinan (persentase) AI terhadap status yang direkomendasikan.</span>
                        </label>
                    </div>

                    <div class="flex items-start gap-3 p-3 hover:bg-slate-50/55 rounded-2xl transition duration-200">
                        <input type="checkbox" id="auto_create_lead" name="auto_create_lead" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->auto_create_lead ? 'checked' : '' }}>
                        <label for="auto_create_lead" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Buat Lead Otomatis saat Chat Baru Masuk</span>
                            <span class="block text-[10px] text-slate-400 font-semibold mt-0.5">Masukkan pengirim pesan baru secara otomatis sebagai 'Lead Baru' di pipeline CRM Anda.</span>
                        </label>
                    </div>
                </div>

                <!-- Detection Targets -->
                <div class="space-y-4">
                    <h3 class="text-xs font-extrabold text-slate-400 uppercase tracking-wider">Status yang Dideteksi AI</h3>
                    
                    <div class="flex items-start gap-3 p-3 hover:bg-slate-50/55 rounded-2xl transition duration-200">
                        <input type="checkbox" id="detect_closing" name="detect_closing" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->detect_closing ? 'checked' : '' }}>
                        <label for="detect_closing" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Deteksi Peluang Closing</span>
                            <span class="block text-[10px] text-slate-400 font-semibold mt-0.5">Rekomendasikan status 'Closing' jika customer menyatakan sudah transfer/bayar/checkout.</span>
                        </label>
                    </div>

                    <div class="flex items-start gap-3 p-3 hover:bg-slate-50/55 rounded-2xl transition duration-200">
                        <input type="checkbox" id="detect_negotiation" name="detect_negotiation" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->detect_negotiation ? 'checked' : '' }}>
                        <label for="detect_negotiation" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Deteksi Negosiasi</span>
                            <span class="block text-[10px] text-slate-400 font-semibold mt-0.5">Rekomendasikan status 'Negosiasi' ketika customer menanyakan diskon, nego harga, atau cicilan.</span>
                        </label>
                    </div>

                    <div class="flex items-start gap-3 p-3 hover:bg-slate-50/55 rounded-2xl transition duration-200">
                        <input type="checkbox" id="detect_cancelled" name="detect_cancelled" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->detect_cancelled ? 'checked' : '' }}>
                        <label for="detect_cancelled" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Deteksi Lead Tidak Jadi</span>
                            <span class="block text-[10px] text-slate-400 font-semibold mt-0.5">Rekomendasikan status 'Tidak Jadi' jika customer menolak, membatalkan, atau tidak tertarik.</span>
                        </label>
                    </div>

                    <div class="flex items-start gap-3 p-3 hover:bg-slate-50/55 rounded-2xl transition duration-200">
                        <input type="checkbox" id="detect_prospect" name="detect_prospect" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->detect_prospect ? 'checked' : '' }}>
                        <label for="detect_prospect" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Deteksi Prospek Potensial</span>
                            <span class="block text-[10px] text-slate-400 font-semibold mt-0.5">Rekomendasikan status 'Prospek' ketika customer aktif bertanya detail harga, paket, atau cara kerja.</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Custom Keywords Rules Card -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm space-y-6">
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">Custom Rules (Kata Kunci AI)</h2>
                <p class="text-xs text-slate-400 font-semibold">Tambahkan kata kunci kustom Anda sendiri (pisahkan dengan koma) untuk meningkatkan akurasi deteksi AI.</p>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-2">Definisi Closing (Keywords)</label>
                    <textarea name="closing_keywords" placeholder="Contoh: transfer, bayar, checkout, deal, lunas" rows="3" class="w-full px-4 py-3 border border-slate-200 rounded-2xl text-xs font-semibold text-slate-800 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 outline-none leading-relaxed">{{ $settings->closing_keywords }}</textarea>
                    <span class="block text-[10px] text-slate-450 font-semibold mt-1.5">Kata kunci bawaan: transfer, bayar, checkout, booking, deal, lanjut, setuju.</span>
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-2">Definisi Tidak Jadi / Lost (Keywords)</label>
                    <textarea name="cancelled_keywords" placeholder="Contoh: batal, cancel, tidak jadi, mahal, cari yang lain" rows="3" class="w-full px-4 py-3 border border-slate-200 rounded-2xl text-xs font-semibold text-slate-800 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 outline-none leading-relaxed">{{ $settings->cancelled_keywords }}</textarea>
                    <span class="block text-[10px] text-slate-455 font-semibold mt-1.5">Kata kunci bawaan: batal, tidak jadi, menolak, tidak tertarik, belum dulu, pilih yang lain.</span>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('dashboard.leads.index') }}" class="px-6 py-3 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-2xl font-extrabold text-xs transition duration-200">
                Kembali ke Board CRM
            </a>
            <button type="submit" class="px-6 py-3 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-indigo-650/15">
                Simpan Konfigurasi
            </button>
        </div>
    </form>
</div>
@endsection
