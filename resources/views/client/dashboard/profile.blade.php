@extends('layouts.client')

@section('title', 'Profil Perusahaan')
@section('page_title', 'Profil Perusahaan')

@section('content')
<div class="space-y-6">

    <div class="glass-panel p-6 rounded-3xl">
        <h3 class="text-base font-bold text-slate-900 dark:text-white mb-6">Informasi Akun & Perusahaan</h3>

        <form action="{{ route('client.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            {{-- Company Logo Section --}}
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6 pb-6 border-b border-slate-100 dark:border-slate-800">
                <div class="relative w-24 h-24 rounded-2xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 overflow-hidden flex items-center justify-center">
                    @if($client->company_logo)
                        <img id="logo-preview" src="{{ asset('storage/' . $client->company_logo) }}" class="w-full h-full object-cover" alt="Logo">
                    @else
                        <div id="logo-preview-placeholder" class="text-slate-400 text-center">
                            <i data-lucide="building" class="w-8 h-8 mx-auto text-emerald-500"></i>
                            <span class="text-[9px] block mt-1">No Logo</span>
                        </div>
                        <img id="logo-preview" class="w-full h-full object-cover hidden" alt="Logo">
                    @endif
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-350">Logo Perusahaan</label>
                    <input type="file" name="company_logo" id="company_logo_input" accept="image/*" class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-500/10 file:text-emerald-600 hover:file:bg-emerald-500/20 transition cursor-pointer">
                    <p class="text-[10px] text-slate-400">Rekomendasi rasio 1:1, format PNG, JPG atau SVG. Maksimal 2MB.</p>
                </div>
            </div>

            {{-- Form Inputs --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                {{-- Company Name --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-705 dark:text-slate-300">Nama Perusahaan</label>
                    <input type="text" name="company_name" value="{{ old('company_name', $client->company_name) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition">
                </div>

                {{-- Owner Name --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-705 dark:text-slate-300">Nama Pemilik / Contact Person</label>
                    <input type="text" name="owner_name" value="{{ old('owner_name', $client->owner_name) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition">
                </div>

                {{-- Email (Read-only) --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-705 dark:text-slate-300">Alamat Email (Akun Utama)</label>
                    <input type="email" value="{{ $client->email }}" disabled class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-slate-900 text-xs text-slate-450 dark:text-slate-500 outline-none cursor-not-allowed">
                    <p class="text-[10px] text-slate-400">Email tidak dapat diubah karena terhubung dengan kredensial login Anda.</p>
                </div>

                {{-- Phone --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-705 dark:text-slate-300">Nomor Telepon / WhatsApp</label>
                    <input type="text" name="phone" value="{{ old('phone', $client->phone) }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition">
                </div>

                {{-- Website --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-705 dark:text-slate-300">Website Perusahaan (Opsional)</label>
                    <input type="url" name="website" value="{{ old('website', $client->website) }}" placeholder="https://example.com" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition">
                </div>

                {{-- Timezone --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-705 dark:text-slate-300">Zona Waktu (Timezone)</label>
                    <select name="timezone" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition">
                        <option value="Asia/Jakarta" {{ $client->timezone === 'Asia/Jakarta' ? 'selected' : '' }}>Asia/Jakarta (WIB)</option>
                        <option value="Asia/Makassar" {{ $client->timezone === 'Asia/Makassar' ? 'selected' : '' }}>Asia/Makassar (WITA)</option>
                        <option value="Asia/Jayapura" {{ $client->timezone === 'Asia/Jayapura' ? 'selected' : '' }}>Asia/Jayapura (WIT)</option>
                        <option value="UTC" {{ $client->timezone === 'UTC' ? 'selected' : '' }}>UTC</option>
                    </select>
                </div>

                {{-- Address --}}
                <div class="md:col-span-2 space-y-2">
                    <label class="block text-xs font-bold text-slate-705 dark:text-slate-300">Alamat Perusahaan</label>
                    <textarea name="address" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-850 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition">{{ old('address', $client->address) }}</textarea>
                </div>

            </div>

            <div class="flex justify-end pt-4 border-t border-slate-100 dark:border-slate-800">
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>

        </form>
    </div>

</div>
@endsection

@section('scripts')
<script>
    document.getElementById('company_logo_input').addEventListener('change', function(event) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('logo-preview');
                const placeholder = document.getElementById('logo-preview-placeholder');
                
                preview.src = e.target.result;
                preview.classList.remove('hidden');
                if (placeholder) {
                    placeholder.classList.add('hidden');
                }
            }
            reader.readAsDataURL(file);
        }
    });
</script>
@endsection
