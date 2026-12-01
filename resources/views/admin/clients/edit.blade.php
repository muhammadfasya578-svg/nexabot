@extends('layouts.admin')

@section('title', 'Edit Client: ' . $client->company_name)

@section('content')
<div class="max-w-4xl mx-auto space-y-6 animate-fadeIn" x-data="{
    logoPreview: '{{ $client->company_logo ? asset('storage/' . $client->company_logo) : null }}',
    validateLogo(event) {
        const file = event.target.files[0];
        if (file) {
            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran file logo tidak boleh melebihi 2MB!');
                event.target.value = '';
                this.logoPreview = null;
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                this.logoPreview = e.target.result;
            };
            reader.readAsDataURL(file);
        }
    }
}">

    {{-- Breadcrumb / Header --}}
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.clients') }}" class="inline-flex items-center justify-center p-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-900 transition">
            <i data-lucide="chevron-left" class="w-4 h-4"></i>
        </a>
        <div>
            <h1 class="!text-2xl !font-extrabold tracking-tight text-slate-900 dark:text-white !mb-0.5">Edit Client: {{ $client->company_name }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Ubah konfigurasi profil, paket langganan, dan data regional client.</p>
        </div>
    </div>

    {{-- Error Alerts --}}
    @if ($errors->any())
        <div class="rounded-2xl border border-rose-100 bg-rose-50 dark:bg-rose-950/20 dark:border-rose-900/50 p-4 text-xs font-bold text-rose-700 dark:text-rose-400 shadow-sm">
            <ul class="list-disc pl-4 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form --}}
    <form action="{{ route('admin.clients.update', $client) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            
            {{-- Logo Upload Panel --}}
            <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm flex flex-col items-center justify-center text-center space-y-4">
                <label class="block text-xs font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Logo Perusahaan</label>
                
                <div class="relative w-32 h-32 rounded-3xl bg-slate-50 dark:bg-slate-950/50 border-2 border-dashed border-slate-200 dark:border-slate-800 flex items-center justify-center overflow-hidden">
                    <template x-if="logoPreview">
                        <img :src="logoPreview" class="w-full h-full object-contain p-2">
                    </template>
                    <template x-if="!logoPreview">
                        <div class="text-slate-400 dark:text-slate-500 flex flex-col items-center gap-1.5">
                            <i data-lucide="image" class="w-8 h-8"></i>
                            <span class="text-[10px] font-bold">Upload Logo</span>
                        </div>
                    </template>
                </div>

                <div class="w-full">
                    <input type="file" name="company_logo" id="logo-input" class="hidden" accept="image/*" @change="validateLogo">
                    <button type="button" onclick="document.getElementById('logo-input').click()" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-750 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-bold transition cursor-pointer">
                        <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                        <span>Pilih File</span>
                    </button>
                    <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-2">Format JPEG, PNG, WEBP, atau SVG max 2MB.</p>
                </div>
            </div>

            {{-- Form Fields Panel --}}
            <div class="md:col-span-2 min-w-0 rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-6">
                <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider border-b border-slate-100 dark:border-slate-800/50 pb-3 !mb-0">Informasi Utama</h3>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Company Name --}}
                    <div class="min-w-0">
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Nama Perusahaan</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $client->company_name) }}" required class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    </div>

                    {{-- Owner Name --}}
                    <div class="min-w-0">
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Nama Pemilik (Owner)</label>
                        <input type="text" name="owner_name" value="{{ old('owner_name', $client->owner_name) }}" required class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    </div>

                    {{-- Email --}}
                    <div class="min-w-0">
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Alamat Email</label>
                        <input type="email" name="email" value="{{ old('email', $client->email) }}" required class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    </div>

                    {{-- Phone --}}
                    <div class="min-w-0">
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Nomor HP / WhatsApp</label>
                        <input type="text" name="phone" value="{{ old('phone', $client->phone) }}" required class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    </div>

                    {{-- Website --}}
                    <div class="min-w-0">
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Website Perusahaan (Opsional)</label>
                        <input type="url" name="website" value="{{ old('website', $client->website) }}" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    </div>

                    {{-- Industry --}}
                    <div class="min-w-0">
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Jenis Industri (Opsional)</label>
                        <input type="text" name="industry" value="{{ old('industry', $client->industry) }}" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    </div>
                </div>
            </div>
        </div>

        {{-- Address & Settings Panel --}}
        <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-6">
            <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider border-b border-slate-100 dark:border-slate-800/50 pb-3 !mb-0">Alamat &amp; Pengaturan Regional</h3>
            
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                {{-- Address --}}
                <div class="sm:col-span-3 min-w-0">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Alamat Lengkap</label>
                    <textarea name="address" rows="2" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">{{ old('address', $client->address) }}</textarea>
                </div>

                {{-- City --}}
                <div class="min-w-0">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Kota / Kabupaten</label>
                    <input type="text" name="city" value="{{ old('city', $client->city) }}" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                </div>

                {{-- Province --}}
                <div class="min-w-0">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Provinsi</label>
                    <input type="text" name="province" value="{{ old('province', $client->province) }}" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                </div>

                {{-- Country --}}
                <div class="min-w-0">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Negara</label>
                    <input type="text" name="country" value="{{ old('country', $client->country) }}" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                </div>

                {{-- Postal Code --}}
                <div class="min-w-0">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Kode Pos</label>
                    <input type="text" name="postal_code" value="{{ old('postal_code', $client->postal_code) }}" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                </div>

                {{-- Timezone --}}
                <div class="min-w-0">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Timezone</label>
                    <select name="timezone" class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                        <option value="Asia/Jakarta" {{ old('timezone', $client->timezone) === 'Asia/Jakarta' ? 'selected' : '' }}>Asia/Jakarta (WIB)</option>
                        <option value="Asia/Makassar" {{ old('timezone', $client->timezone) === 'Asia/Makassar' ? 'selected' : '' }}>Asia/Makassar (WITA)</option>
                        <option value="Asia/Jayapura" {{ old('timezone', $client->timezone) === 'Asia/Jayapura' ? 'selected' : '' }}>Asia/Jayapura (WIT)</option>
                        <option value="UTC" {{ old('timezone', $client->timezone) === 'UTC' ? 'selected' : '' }}>UTC</option>
                    </select>
                </div>

                {{-- Language --}}
                <div class="min-w-0">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Bahasa Utama</label>
                    <select name="language" class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                        <option value="id" {{ old('language', $client->language) === 'id' ? 'selected' : '' }}>Bahasa Indonesia</option>
                        <option value="en" {{ old('language', $client->language) === 'en' ? 'selected' : '' }}>English</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Plan & Status Panel --}}
        <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-6">
            <h3 class="!text-xs !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider border-b border-slate-100 dark:border-slate-800/50 pb-3 !mb-0">Paket Langganan &amp; Status Akun</h3>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Choose Package --}}
                <div class="min-w-0">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Pilih Paket</label>
                    <select name="subscription_id" class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                        <option value="">Tidak ada (Akan ditautkan manual nanti)</option>
                        @if($client->subscription)
                            <option value="{{ $client->subscription_id }}" selected>{{ $client->subscription->package->name ?? 'Current Subscription' }} (Aktif)</option>
                        @endif
                        @foreach($packages as $pkg)
                            @if(!$client->subscription || $client->subscription->package_id != $pkg->id)
                                <option value="{{ $pkg->id }}">{{ $pkg->name }} - Rp {{ number_format($pkg->price, 0, ',', '.') }} / {{ $pkg->duration_days }} hari</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                {{-- Status --}}
                <div class="min-w-0">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Status Akun</label>
                    <select name="status" required class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                        <option value="trial" {{ old('status', $client->status) === 'trial' ? 'selected' : '' }}>Trial</option>
                        <option value="active" {{ old('status', $client->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $client->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="suspended" {{ old('status', $client->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="expired" {{ old('status', $client->status) === 'expired' ? 'selected' : '' }}>Expired</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('admin.clients') }}" class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-500 hover:text-slate-700 hover:bg-slate-50 dark:hover:bg-slate-900 transition">Batal</a>
            <button type="submit" class="btn btn-emerald inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
                <i data-lucide="check" class="w-4 h-4"></i>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>

</div>
@endsection
