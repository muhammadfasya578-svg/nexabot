@extends('dashboard.layout')

@section('title', 'My Profile')
@section('page_title', 'Profil Saya')

@section('content')
<div class="space-y-8 animate-fadeIn">
    
    {{-- Profile Details --}}
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden max-w-2xl">
        <div class="p-6 md:p-8 border-b border-slate-50">
            <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Detail Profil Akun</h3>
            <p class="text-xs text-slate-400 mt-1 font-medium">Perbarui profil tampilan Anda atau kelola akun Anda.</p>
        </div>

        <form action="{{ route('dashboard.profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="p-6 md:p-8 space-y-6">
                
                {{-- Error Alert --}}
                @if ($errors->any())
                    <div class="p-4 bg-red-50 border border-red-100 text-red-700 rounded-2xl text-xs font-semibold space-y-1">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                {{-- Photo Section --}}
                <div class="flex flex-col sm:flex-row items-center gap-6 pb-6 border-b border-slate-50">
                    <div class="relative group">
                        @php
                            $userInitial = substr($user->name ?? 'U', 0, 1);
                        @endphp
                        <div class="relative h-24 w-24 rounded-full border-4 border-slate-50 shadow-md shrink-0 overflow-hidden">
                            @if ($user->avatar)
                                <img id="avatar-preview" 
                                     src="{{ $user->avatar }}" 
                                     class="h-full w-full object-cover" 
                                     alt="{{ $user->name }}"
                                     onerror="console.log('Image failed to load'); document.getElementById('avatar-fallback').style.display='flex'">
                            @endif
                            <div id="avatar-fallback" 
                                 class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold text-2xl {{ $user->avatar ? 'hidden' : '' }}"
                                 style="{{ $user->avatar ? 'display:none' : '' }}">
                                {{ $userInitial }}
                            </div>
                        </div>
                        <label for="avatar-input" class="absolute inset-0 bg-slate-900/60 text-white rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 transition duration-200 cursor-pointer text-[10px] font-bold">
                            Ubah Foto
                        </label>
                        <input type="file" name="avatar" id="avatar-input" class="hidden" accept="image/*" onchange="previewImage(event)">
                    </div>
                    <div class="text-center sm:text-left">
                        <h4 class="text-base font-extrabold text-slate-800">{{ $user->name }}</h4>
                        <p class="text-xs text-slate-400 mt-1 font-medium">Klik pada gambar untuk mengunggah foto profil kustom.</p>
                        <p class="text-[10px] text-slate-300 mt-0.5 font-bold uppercase tracking-wider">Format: JPG, PNG, WEBP (Maks 2MB)</p>
                    </div>
                </div>

                {{-- Form Fields --}}
                <div class="space-y-4">
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Nama Tampilan</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full bg-white border border-slate-200 focus:border-emerald-500 focus:ring focus:ring-emerald-500/10 text-slate-800 text-sm font-bold px-4 py-3 rounded-2xl transition duration-200 outline-none">
                    </div>

                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Alamat Email (Tidak dapat diubah)</label>
                        <div class="relative">
                            <input type="email" readonly value="{{ $user->email }}" 
                                   class="w-full bg-slate-50 border border-slate-100 text-slate-400 text-sm font-bold pl-4 pr-10 py-3 rounded-2xl cursor-not-allowed">
                            <div class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                                <i data-lucide="lock" class="w-4 h-4"></i>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Status Pengguna</label>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-green-50 text-green-700 border border-green-100 uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                            {{ ucfirst($user->status) }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="p-6 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between">
                <span class="text-xs text-slate-400 font-medium">Dihubungkan melalui Google login.</span>
                <button type="submit" class="px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-emerald-500/10 flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

</div>

<script>
    function previewImage(event) {
        const reader = new FileReader();
        reader.onload = function() {
            const preview = document.getElementById('avatar-preview');
            const fallback = document.getElementById('avatar-fallback');
            
            if (!preview) {
                const img = document.createElement('img');
                img.id = 'avatar-preview';
                img.className = 'h-full w-full object-cover';
                img.src = reader.result;
                document.querySelector('.relative.h-24').appendChild(img);
            } else {
                preview.src = reader.result;
                preview.style.display = 'block';
            }
            
            fallback.style.display = 'none';
        }
        if (event.target.files[0]) {
            reader.readAsDataURL(event.target.files[0]);
        }
    }
</script>
@endsection
