@extends('layouts.client')

@section('title', 'Pengaturan Portal')
@section('page_title', 'Pengaturan Portal')

@section('content')
<div class="space-y-6">

    <div class="glass-panel p-6 rounded-3xl">
        <h3 class="text-base font-bold text-slate-900 dark:text-white mb-6">Konfigurasi & Preferensi Tampilan</h3>

        <form action="{{ route('client.settings.update') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                {{-- Language Selection --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-705 dark:text-slate-300">Bahasa Panel (Language)</label>
                    <select name="language" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition">
                        <option value="id" {{ old('language', $client->language) === 'id' ? 'selected' : '' }}>Bahasa Indonesia</option>
                        <option value="en" {{ old('language', $client->language) === 'en' ? 'selected' : '' }}>English (US)</option>
                    </select>
                    <p class="text-[10px] text-slate-400">Pilih bahasa default untuk visualisasi data dan laporan.</p>
                </div>

                {{-- Timezone Selection --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-705 dark:text-slate-300">Zona Waktu Default</label>
                    <select name="timezone" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition">
                        <option value="Asia/Jakarta" {{ old('timezone', $client->timezone) === 'Asia/Jakarta' ? 'selected' : '' }}>Asia/Jakarta (WIB)</option>
                        <option value="Asia/Makassar" {{ old('timezone', $client->timezone) === 'Asia/Makassar' ? 'selected' : '' }}>Asia/Makassar (WITA)</option>
                        <option value="Asia/Jayapura" {{ old('timezone', $client->timezone) === 'Asia/Jayapura' ? 'selected' : '' }}>Asia/Jayapura (WIT)</option>
                        <option value="UTC" {{ old('timezone', $client->timezone) === 'UTC' ? 'selected' : '' }}>UTC / Greenwich</option>
                    </select>
                    <p class="text-[10px] text-slate-400">Menentukan waktu pencatatan log aktivitas dan pengiriman pesan.</p>
                </div>

                {{-- Dark Mode Toggle --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-705 dark:text-slate-300">Tema Tampilan Portal</label>
                    <select name="dark_mode" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition">
                        <option value="light" {{ session('client_theme') !== 'dark' ? 'selected' : '' }}>Mode Terang (Light Mode)</option>
                        <option value="dark" {{ session('client_theme') === 'dark' ? 'selected' : '' }}>Mode Gelap (Dark Mode)</option>
                    </select>
                    <p class="text-[10px] text-slate-400">Ubah penampilan antarmuka portal client NexaBot ke mode pilihan Anda.</p>
                </div>

            </div>

            <div class="flex justify-end pt-4 border-t border-slate-100 dark:border-slate-800">
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Terapkan Pengaturan</span>
                </button>
            </div>

        </form>
    </div>

</div>
@endsection
