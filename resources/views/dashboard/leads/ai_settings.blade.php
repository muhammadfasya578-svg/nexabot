@extends('dashboard.layout')

@section('title', 'AI Pipeline Analyzer Settings')
@section('page_title', 'AI Pipeline Analyzer Configuration')

@section('content')
<div class="max-w-4xl mx-auto space-y-6 animate-fadeIn pb-12">
    <!-- Header Card with Dynamic Vibrant Gradient -->
    <div class="bg-gradient-to-r from-emerald-600 via-green-600 to-teal-600 rounded-3xl p-6 md:p-8 text-white shadow-xl relative overflow-hidden transition-all duration-300 hover:shadow-emerald-500/20">
        <div class="absolute right-0 top-0 -mt-16 -mr-16 w-64 h-64 bg-white/5 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute left-0 bottom-0 -mb-16 -ml-16 w-64 h-64 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
        
        <div class="relative z-10 space-y-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold uppercase bg-white/10 text-emerald-100 border border-white/10 tracking-wider">
                <i data-lucide="sparkles" class="w-3.5 h-3.5 text-emerald-300"></i>
                AI Pipeline Analyzer
            </span>
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">Konfigurasi AI Pipeline Analyzer</h1>
            <p class="text-sm text-emerald-50 max-w-2xl font-medium leading-relaxed">
                Asisten AI nexabot tidak lagi terpaku pada status Closing/Negosiasi statis. Sistem baru ini akan menganalisis percakapan secara cerdas mengikuti status dan contoh percakapan (AI Training) pada alur pipeline bisnis Anda.
            </p>
        </div>
    </div>

    <!-- Alert Success / Error -->
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-800 rounded-2xl p-4 flex items-center gap-3 shadow-sm animate-slideDown">
            <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                <i data-lucide="check" class="w-5 h-5"></i>
            </div>
            <span class="text-sm font-bold">{{ session('success') }}</span>
        </div>
    @endif

    <form action="{{ route('dashboard.leads.ai-settings.update') }}" method="POST" class="space-y-6">
        @csrf
        
        <!-- Main Settings Card -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 md:p-8 shadow-sm space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-150">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">Status AI Analisis Lead</h2>
                    <p class="text-xs text-slate-400 font-semibold mt-0.5">Aktifkan atau matikan analisis pipeline otomatis untuk CRM Anda.</p>
                </div>
                <!-- Ensure a value is always sent -->
                <input type="hidden" name="enabled" value="0">
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="enabled" value="1" class="sr-only peer" {{ $settings->enabled ? 'checked' : '' }}>
                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                </label>
            </div>

            <!-- Confidence minimum setting -->
            <div class="space-y-3 pt-2">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-800">Confidence Minimum</h3>
                        <p class="text-[11px] text-slate-400 font-medium">AI hanya akan merekomendasikan transisi status jika tingkat keyakinan analisis berada di atas nilai ini.</p>
                    </div>
                    <span id="confidence-value" class="px-3 py-1 bg-emerald-50 text-emerald-700 rounded-xl text-xs font-extrabold border border-emerald-100">
                        {{ $settings->min_confidence ?? 75 }}%
                    </span>
                </div>
                <input type="hidden" name="min_confidence" id="confidence-hidden" value="{{ $settings->min_confidence ?? 75 }}">
                <div class="relative pt-2">
                    <input type="range" name="min_confidence_range" min="0" max="100" value="{{ $settings->min_confidence ?? 75 }}" 
                        class="w-full h-2 bg-slate-100 rounded-lg appearance-none cursor-pointer accent-emerald-600 focus:outline-none"
                        id="confidence-slider"
                        oninput="document.getElementById('confidence-value').innerText = this.value + '%'; document.getElementById('confidence-hidden').value = this.value;">
                    <div class="flex justify-between text-[10px] text-slate-400 font-semibold px-1 mt-1">
                        <span>Cepat (0%)</span>
                        <span>Seimbang (75%)</span>
                        <span>Sangat Akurat (100%)</span>
                    </div>
                </div>
            </div>

            <!-- Dimensions Grid -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <h3 class="text-xs font-extrabold text-slate-400 uppercase tracking-wider">Dimensi & Sumber Daya Analisis AI</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Chat History -->
                    <div class="flex items-start gap-3 p-4 bg-slate-50/50 hover:bg-slate-50 rounded-2xl transition duration-200 border border-slate-100/50">
                        <input type="checkbox" id="analyze_chat_history" name="analyze_chat_history" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->analyze_chat_history ? 'checked' : '' }}>
                        <label for="analyze_chat_history" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Analisis Histori Chat</span>
                            <span class="block text-[10px] text-slate-450 font-semibold mt-0.5">Membaca hingga 10 riwayat pesan sebelumnya untuk memahami konteks percakapan secara menyeluruh.</span>
                        </label>
                    </div>

                    <!-- Latest Message -->
                    <div class="flex items-start gap-3 p-4 bg-slate-50/50 hover:bg-slate-50 rounded-2xl transition duration-200 border border-slate-100/50">
                        <input type="checkbox" id="analyze_latest_message" name="analyze_latest_message" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->analyze_latest_message ? 'checked' : '' }}>
                        <label for="analyze_latest_message" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Analisis Pesan Terbaru</span>
                            <span class="block text-[10px] text-slate-450 font-semibold mt-0.5">Memfokuskan deteksi pada isi pesan masuk terakhir dari calon pelanggan.</span>
                        </label>
                    </div>

                    <!-- Customer Intent -->
                    <div class="flex items-start gap-3 p-4 bg-slate-50/50 hover:bg-slate-50 rounded-2xl transition duration-200 border border-slate-100/50">
                        <input type="checkbox" id="analyze_customer_intent" name="analyze_customer_intent" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->analyze_customer_intent ? 'checked' : '' }}>
                        <label for="analyze_customer_intent" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Analisis Intent Customer</span>
                            <span class="block text-[10px] text-slate-450 font-semibold mt-0.5">Menganalisis niat dan maksud percakapan secara semantik, bukan hanya pencocokan kata mentah.</span>
                        </label>
                    </div>

                    <!-- Pipeline Status -->
                    <div class="flex items-start gap-3 p-4 bg-slate-50/50 hover:bg-slate-50 rounded-2xl transition duration-200 border border-slate-100/50">
                        <input type="checkbox" id="analyze_pipeline_status" name="analyze_pipeline_status" value="1" class="mt-1 rounded text-emerald-600 focus:ring-emerald-500" {{ $settings->analyze_pipeline_status ? 'checked' : '' }}>
                        <label for="analyze_pipeline_status" class="cursor-pointer">
                            <span class="block text-xs font-bold text-slate-800">Analisis Status Pipeline</span>
                            <span class="block text-[10px] text-slate-450 font-semibold mt-0.5">Menilai posisi status saat ini untuk memastikan transisi langkah berikutnya berjalan logis.</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Concept & Training Alert Card -->
        <div class="bg-emerald-50/40 border border-emerald-100/50 rounded-3xl p-6 md:p-8 space-y-4">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                    <i data-lucide="graduation-cap" class="w-5.5 h-5.5"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-850">Latih AI untuk Kebutuhan Bisnis Anda (AI Training)</h3>
                    <p class="text-xs text-slate-500 leading-relaxed mt-1 font-medium">
                        AI menganalisis data secara dinamis berdasarkan <strong>Nama Status</strong>, <strong>Deskripsi Status</strong>, dan <strong>Contoh Percakapan (AI Training)</strong> yang Anda masukkan di board CRM.
                    </p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-pink-500"></span>
                        <span class="text-xs font-extrabold text-slate-800">Contoh PPDB Sekolah</span>
                    </div>
                    <ul class="text-[10px] text-slate-450 space-y-1 font-semibold list-disc list-inside">
                        <li>Status: <strong>Kirim Berkas</strong></li>
                        <li>Deskripsi: Calon siswa mengirim file kelengkapan</li>
                        <li>Contoh Percakapan: "Saya sudah upload KK", "Berkas akta lahir sudah saya lampirkan"</li>
                    </ul>
                </div>
                
                <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="text-xs font-extrabold text-slate-800">Contoh Klinik</span>
                    </div>
                    <ul class="text-[10px] text-slate-450 space-y-1 font-semibold list-disc list-inside">
                        <li>Status: <strong>Booking Jadwal</strong></li>
                        <li>Deskripsi: Pasien menyetujui waktu konsultasi</li>
                        <li>Contoh Percakapan: "Tolong jadwalkan besok sore", "Saya booking jam 3"</li>
                    </ul>
                </div>
            </div>

            <div class="pt-2 flex justify-start">
                <a href="{{ route('dashboard.leads.index') }}" class="inline-flex items-center gap-1.5 text-xs font-extrabold text-emerald-600 hover:text-emerald-800 transition">
                    Kelola Status & AI Training di Pipeline Board
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('dashboard.leads.index') }}" class="px-6 py-3 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-2xl font-extrabold text-xs transition duration-200">
                Kembali ke Board CRM
            </a>
            <button type="submit" class="px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-emerald-600/10">
                Simpan Konfigurasi
            </button>
        </div>
    </form>
</div>
@endsection
