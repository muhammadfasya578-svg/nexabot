@extends('dashboard.layout')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')

@section('content')
<div class="space-y-6 animate-fadeIn">
    
    {{-- Toast/Flash Messages --}}
    @if (session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-100 text-emerald-800 rounded-2xl text-xs font-semibold flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 bg-red-50 border border-red-100 text-red-800 rounded-2xl text-xs font-semibold flex items-center gap-2">
            <i data-lucide="alert-circle" class="w-4 h-4 text-red-600 shrink-0"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 bg-red-50 border border-red-100 text-red-800 rounded-2xl text-xs font-semibold space-y-1">
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
        {{-- Left Column: Profile Details Card --}}
        <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
        <div class="p-6 md:p-8 border-b border-slate-50">
            <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Detail Profil Akun</h3>
            <p class="text-xs text-slate-500 mt-1 font-medium">Perbarui informasi profil Anda atau kelola kontak terdaftar.</p>
        </div>

        <form action="{{ route('dashboard.profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="p-6 md:p-8 space-y-6">
                
                {{-- Photo Section --}}
                <div class="flex flex-col sm:flex-row items-center gap-6 pb-6 border-b border-slate-50">
                    <div class="relative group">
                        @php
                            $userInitial = substr($user->name ?? 'U', 0, 1);
                            $avatarUrl = $user->avatar ? (filter_var($user->avatar, FILTER_VALIDATE_URL) ? $user->avatar : asset('storage/avatars/' . $user->avatar)) : null;
                        @endphp
                        <div class="relative h-24 w-24 rounded-full border-4 border-slate-50 shadow-md shrink-0 overflow-hidden">
                            @if ($avatarUrl)
                                <img id="avatar-preview" 
                                     src="{{ $avatarUrl }}" 
                                     class="h-full w-full object-cover" 
                                     alt="{{ $user->name }}"
                                     onerror="console.log('Image failed to load'); this.style.display='none'; document.getElementById('avatar-fallback').style.display='flex'">
                            @endif
                            <div id="avatar-fallback" 
                                 class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold text-2xl {{ $avatarUrl ? 'hidden' : '' }}"
                                 style="{{ $avatarUrl ? 'display:none' : '' }}">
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
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Nomor HP / WhatsApp</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="Contoh: 081234567890"
                               class="w-full bg-white border border-slate-200 focus:border-emerald-500 focus:ring focus:ring-emerald-500/10 text-slate-800 text-sm font-bold px-4 py-3 rounded-2xl transition duration-200 outline-none">
                    </div>

                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Alamat Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full bg-white border border-slate-200 focus:border-emerald-500 focus:ring focus:ring-emerald-500/10 text-slate-800 text-sm font-bold px-4 py-3 rounded-2xl transition duration-200 outline-none">
                        <p class="text-[10px] text-amber-600 font-medium mt-1">💡 Catatan: Mengubah email akan mewajibkan verifikasi ulang alamat email baru sebelum dapat mengakses dashboard.</p>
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

            <div class="p-6 bg-slate-50/50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-4">
                <span class="text-xs text-slate-400 font-medium">Lengkapi profil Anda untuk integrasi penuh.</span>
                <button type="submit" class="px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-emerald-500/10 inline-flex items-center gap-2 whitespace-nowrap shrink-0">
                    <i data-lucide="save" class="w-4 h-4 shrink-0"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>

        {{-- Right Column: Security, Sessions, Socials --}}
        <div class="space-y-6">
    {{-- Change Password Card --}}
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
        <div class="p-6 md:p-8 border-b border-slate-50">
            <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Keamanan & Ubah Password</h3>
            <p class="text-xs text-slate-400 mt-1 font-medium">Perbarui sandi akun Anda secara berkala untuk menjaga keamanan data.</p>
        </div>

        <form action="{{ route('dashboard.profile.update') }}" method="POST">
            @csrf
            <input type="hidden" name="name" value="{{ $user->name }}">
            <input type="hidden" name="email" value="{{ $user->email }}">
            <input type="hidden" name="phone" value="{{ $user->phone }}">

            <div class="p-6 md:p-8 space-y-4">
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Password Saat Ini</label>
                    <input type="password" name="current_password" required
                           class="w-full bg-white border border-slate-200 focus:border-emerald-500 focus:ring focus:ring-emerald-500/10 text-slate-800 text-sm font-bold px-4 py-3 rounded-2xl transition duration-200 outline-none">
                </div>

                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Password Baru</label>
                    <input type="password" name="password" required
                           class="w-full bg-white border border-slate-200 focus:border-emerald-500 focus:ring focus:ring-emerald-500/10 text-slate-800 text-sm font-bold px-4 py-3 rounded-2xl transition duration-200 outline-none">
                    <div class="text-[10px] text-slate-400 font-semibold mt-1">
                        Sandi harus minimal 8 karakter, mengandung huruf besar, huruf kecil, angka, dan simbol.
                    </div>
                </div>

                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" required
                           class="w-full bg-white border border-slate-200 focus:border-emerald-500 focus:ring focus:ring-emerald-500/10 text-slate-800 text-sm font-bold px-4 py-3 rounded-2xl transition duration-200 outline-none">
                </div>
            </div>

            <div class="p-6 bg-slate-50/50 border-t border-slate-100 flex items-center justify-end">
                <button type="submit" class="px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-emerald-500/10 inline-flex items-center gap-2 whitespace-nowrap shrink-0">
                    <i data-lucide="key-round" class="w-4 h-4 shrink-0"></i>
                    <span>Ubah Password</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Active Sessions / Session Management Card --}}
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
        <div class="p-6 md:p-8 border-b border-slate-50">
            <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Sesi & Perangkat Aktif</h3>
            <p class="text-xs text-slate-400 mt-1 font-medium">Daftar browser dan perangkat yang sedang mengakses akun Anda saat ini.</p>
        </div>

        <div class="p-6 md:p-8 space-y-4">
            @foreach ($sessions as $session)
                <div class="flex items-center justify-between p-4 rounded-2xl border {{ $session->is_current ? 'border-emerald-100 bg-emerald-50/10' : 'border-slate-100 bg-slate-50/30' }}">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center {{ $session->is_current ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                            @if ($session->platform === 'Windows' || $session->platform === 'macOS' || $session->platform === 'Linux')
                                <i data-lucide="monitor" class="w-5 h-5"></i>
                            @else
                                <i data-lucide="smartphone" class="w-5 h-5"></i>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-800 flex flex-wrap items-center gap-1.5">
                                <span>{{ $session->browser }} di {{ $session->platform }}</span>
                                @if ($session->is_current)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9px] font-bold bg-emerald-100 text-emerald-700 uppercase tracking-wider whitespace-nowrap">Perangkat Ini</span>
                                @endif
                            </div>
                            <div class="text-[10px] text-slate-400 font-semibold mt-0.5">
                                IP: {{ $session->ip_address }} &bull; Aktif: {{ $session->last_active->diffForHumans() }}
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            @if (count($sessions) > 1)
                <form action="{{ route('dashboard.profile.logout-others') }}" method="POST" class="pt-4 border-t border-slate-50">
                    @csrf
                    <button type="submit" class="px-5 py-2.5 bg-red-500 hover:bg-red-600 text-white rounded-2xl font-extrabold text-xs transition duration-200 shadow-md shadow-red-500/10 inline-flex items-center gap-2 whitespace-nowrap">
                        <i data-lucide="log-out" class="w-4 h-4 shrink-0"></i>
                        <span>Logout dari Perangkat Lain</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Connect With NexaBot Section --}}
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
        <div class="p-6 md:p-8 border-b border-slate-50">
            <h3 class="text-base font-extrabold text-slate-900 tracking-tight">Hubungkan dengan NexaBot</h3>
            <p class="text-xs text-slate-400 mt-1 font-medium">Tetap terhubung untuk mendapatkan pembaruan tentang AI Chatbot, WhatsApp Automation, dan lainnya.</p>
        </div>

        <div class="p-6 md:p-8">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <!-- LinkedIn -->
                <a href="https://www.linkedin.com/in/nexabot-ai" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center justify-center p-4 rounded-2xl border border-slate-100 hover:border-emerald-500/40 hover:bg-emerald-50/10 transition-all duration-300">
                    <div class="w-10 h-10 rounded-xl bg-slate-50 group-hover:bg-emerald-50 flex items-center justify-center text-slate-500 group-hover:text-emerald-600 transition-all duration-300">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M22.23 0H1.77C.8 0 0 .77 0 1.72v20.56C0 23.23.8 24 1.77 24h20.46c.98 0 1.77-.77 1.77-1.72V1.72C24 .77 23.2 0 22.23 0zM7.12 20.45H3.56V9h3.56v11.45zM5.34 7.43c-1.14 0-2.06-.92-2.06-2.06 0-1.14.92-2.06 2.06-2.06 1.14 0 2.06.92 2.06 2.06 0 1.14-.92 2.06-2.06 2.06zm15.11 13.02h-3.56v-5.6c0-1.34-.03-3.05-1.86-3.05-1.86 0-2.14 1.45-2.14 2.95v5.7H9.33V9h3.42v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.45v6.29z"/>
                        </svg>
                    </div>
                    <span class="text-xs font-bold text-slate-600 mt-2.5 group-hover:text-emerald-600 transition-colors duration-300">LinkedIn</span>
                </a>

                <!-- TikTok -->
                <a href="https://www.tiktok.com/@nexabotclick" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center justify-center p-4 rounded-2xl border border-slate-100 hover:border-emerald-500/40 hover:bg-emerald-50/10 transition-all duration-300">
                    <div class="w-10 h-10 rounded-xl bg-slate-50 group-hover:bg-emerald-50 flex items-center justify-center text-slate-500 group-hover:text-emerald-600 transition-all duration-300">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.01 1.62 4.14.98 1.1 2.3 1.8 3.75 1.99v3.85c-1.77-.02-3.47-.6-4.88-1.63-.12-.09-.23-.19-.35-.29v6.52c-.04 2.37-.87 4.67-2.39 6.43-1.61 1.86-3.96 2.95-6.43 3.03-2.6.08-5.18-.94-6.9-2.88C-.07 18.25-.38 15.22.84 12.72c1.07-2.19 3.23-3.72 5.66-4.02 1.08-.14 2.17-.03 3.21.32V13c-.85-.43-1.8-.6-2.74-.47-1.42.2-2.67 1.15-3.26 2.45-.66 1.44-.45 3.2.51 4.43.91 1.18 2.4 1.83 3.89 1.7 1.52-.1 2.87-1.07 3.39-2.51.19-.52.27-1.07.28-1.62V.02h.005z"/>
                        </svg>
                    </div>
                    <span class="text-xs font-bold text-slate-600 mt-2.5 group-hover:text-emerald-600 transition-colors duration-300">TikTok</span>
                </a>

                <!-- Instagram -->
                <a href="https://www.instagram.com/nexabot.click/" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center justify-center p-4 rounded-2xl border border-slate-100 hover:border-emerald-500/40 hover:bg-emerald-50/10 transition-all duration-300">
                    <div class="w-10 h-10 rounded-xl bg-slate-50 group-hover:bg-emerald-50 flex items-center justify-center text-slate-500 group-hover:text-emerald-600 transition-all duration-300">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                            <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                        </svg>
                    </div>
                    <span class="text-xs font-bold text-slate-600 mt-2.5 group-hover:text-emerald-600 transition-colors duration-300">Instagram</span>
                </a>

                <!-- Threads -->
                <a href="https://www.threads.com/@nexabot.click" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center justify-center p-4 rounded-2xl border border-slate-100 hover:border-emerald-500/40 hover:bg-emerald-50/10 transition-all duration-300">
                    <div class="w-10 h-10 rounded-xl bg-slate-50 group-hover:bg-emerald-50 flex items-center justify-center text-slate-500 group-hover:text-emerald-600 transition-all duration-300">
                        <svg class="w-5 h-5" viewBox="0 0 192 192" fill="currentColor">
                            <path d="M141.537 88.9883C140.71 88.5919 139.87 88.2104 139.019 87.8451C137.537 60.5382 122.616 44.905 97.5619 44.745C97.4484 44.7443 97.3355 44.7443 97.222 44.7443C82.2364 44.7443 69.7731 51.1409 62.102 62.7807L75.881 72.2328C81.6116 63.5383 90.6052 61.6848 97.2286 61.6848C97.3051 61.6848 97.3819 61.6848 97.4576 61.6855C105.707 61.7381 111.932 64.1366 115.961 68.814C118.893 72.2193 120.854 76.925 121.825 82.8638C114.511 81.6207 106.601 81.2385 98.145 81.7233C74.3247 83.0954 59.0111 96.9879 60.0396 116.292C60.5615 126.084 65.4397 134.508 73.775 140.011C80.8224 144.663 89.899 146.938 99.3323 146.423C111.79 145.74 121.563 140.987 128.381 132.296C133.559 125.696 136.834 117.143 138.28 106.366C144.217 109.949 148.617 114.664 151.047 120.332C155.179 129.967 155.42 145.8 142.501 158.708C131.182 170.016 117.576 174.908 97.0135 175.059C74.2042 174.89 56.9538 167.575 45.7381 153.317C35.2355 139.966 29.8077 120.682 29.6052 96C29.8077 71.3178 35.2355 52.0336 45.7381 38.6827C56.9538 24.4249 74.2039 17.11 97.0132 16.9405C119.988 17.1113 137.539 24.4614 149.184 38.788C154.894 45.8136 159.199 54.6488 162.037 64.9503L178.184 60.6422C174.744 47.9622 169.331 37.0357 161.965 27.974C147.036 9.60668 125.202 0.195148 97.0695 0H96.9569C68.8816 0.19447 47.2921 9.6418 32.7883 28.0793C19.8819 44.4864 13.2244 67.3157 13.0007 95.9325L13 96L13.0007 96.0675C13.2244 124.684 19.8819 147.514 32.7883 163.921C47.2921 182.358 68.8816 191.806 96.9569 192H97.0695C122.03 191.827 139.624 185.292 154.118 170.811C173.081 151.866 172.51 128.119 166.26 113.541C161.776 103.087 153.227 94.5962 141.537 88.9883ZM98.4405 129.507C88.0005 130.095 77.1544 125.409 76.6196 115.372C76.2232 107.93 81.9158 99.626 99.0812 98.6368C101.047 98.5234 102.976 98.468 104.871 98.468C111.106 98.468 116.939 99.0737 122.242 100.233C120.264 124.935 108.662 128.946 98.4405 129.507Z"/>
                        </svg>
                    </div>
                    <span class="text-xs font-bold text-slate-600 mt-2.5 group-hover:text-emerald-600 transition-colors duration-300">Threads</span>
                </a>

                <!-- Facebook -->
                <a href="https://www.facebook.com/profile.php?id=61590719675139" target="_blank" rel="noopener noreferrer" class="group flex flex-col items-center justify-center p-4 rounded-2xl border border-slate-100 hover:border-emerald-500/40 hover:bg-emerald-50/10 transition-all duration-300">
                    <div class="w-10 h-10 rounded-xl bg-slate-50 group-hover:bg-emerald-50 flex items-center justify-center text-slate-500 group-hover:text-emerald-600 transition-all duration-300">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                        </svg>
                    </div>
                    <span class="text-xs font-bold text-slate-600 mt-2.5 group-hover:text-emerald-600 transition-colors duration-300">Facebook</span>
                </a>
            </div>
        </div>
    </div>
        </div>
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
