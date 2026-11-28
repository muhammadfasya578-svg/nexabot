@extends('dashboard.layout')

@section('title', 'Manajemen Tim')
@section('page_title', 'Manajemen Anggota Tim')

@section('content')
<div class="space-y-6 min-w-0">
    {{-- Package Status Header --}}
    <div class="relative overflow-hidden bg-gradient-to-r from-green-600 via-emerald-600 to-teal-700 text-white rounded-3xl p-6 shadow-lg shadow-green-950/10">
        <!-- Abstract Background Decorative Circles -->
        <div class="absolute -right-10 -bottom-10 w-40 h-40 rounded-full bg-white/10 blur-xl pointer-events-none"></div>
        <div class="absolute right-1/4 -top-12 w-32 h-32 rounded-full bg-white/5 blur-lg pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
            <div>
                <span class="inline-flex items-center gap-1 bg-white/20 text-white text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-full tracking-wider mb-3">
                    Workspace Owner
                </span>
                <div class="flex items-center gap-2">
                    <h2 class="text-2xl font-extrabold tracking-tight">Workspace: {{ $workspace->name }}</h2>
                    @if(Auth::id() === $workspace->owner_id)
                        <button onclick="openEditWorkspaceModal()" class="p-1.5 text-green-200 hover:text-white hover:bg-white/10 rounded-xl transition" title="Ubah Nama & Slug Workspace">
                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                        </button>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 mt-2 text-xs text-green-100 font-medium">
                    <span class="bg-black/15 px-2.5 py-1 rounded-lg">Slug: {{ $workspace->slug }}</span>
                    <span class="opacity-90">•</span>
                    <span>Kelola hak akses kolaborator, CS, sales, dan admin untuk workspace ini.</span>
                </div>
            </div>
            <div class="flex flex-col items-end gap-1.5 shrink-0 bg-white/10 backdrop-blur-md px-5 py-3 rounded-2xl border border-white/15">
                <span class="text-[10px] text-green-200 uppercase font-bold tracking-wider">Status Paket</span>
                <span class="text-sm font-extrabold capitalize">{{ $packageSlug }} Tier</span>
                <span class="text-[11px] font-semibold text-green-100">{{ $currentUsersCount }} / {{ $maxUsers }} Member Terdaftar</span>
            </div>
        </div>
    </div>

    {{-- Downgrade / Over-Limit Warning --}}
    @if(!empty($isOverLimit))
        <div class="p-4 bg-amber-50 border border-amber-200 rounded-2xl flex items-start gap-3 text-amber-900 text-sm">
            <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-bold">Melebihi limit paket ({{ $currentUsersCount }} dari {{ $maxUsers }})</p>
                <p class="text-xs text-amber-800 mt-0.5">Anggota yang sudah aktif tetap dapat mengakses workspace, namun Anda tidak dapat mengundang anggota baru sebelum jumlah anggota sesuai kuota paket.</p>
            </div>
        </div>
    @endif

    {{-- Panduan Kolaborasi Tim (User Friendly Guide Card) --}}
    <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/50">
        <h3 class="text-sm font-bold text-slate-800 mb-4 flex items-center gap-2">
            <i data-lucide="help-circle" class="w-5 h-5 text-green-600"></i>
            Panduan Alur Kolaborasi Tim
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 relative">
            <!-- Connecting Dotted Lines on Desktop -->
            <div class="hidden md:block absolute top-4 left-[28%] right-[28%] border-t border-dashed border-slate-200 pointer-events-none"></div>
            
            <!-- Step 1 -->
            <div class="relative flex gap-4 items-start">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl bg-green-50 text-green-600 text-xs font-bold ring-4 ring-green-50/50 z-10">
                    1
                </div>
                <div>
                    <h4 class="text-xs font-bold text-slate-800">Undang Via Email</h4>
                    <p class="text-[11px] leading-relaxed text-slate-500 mt-1">
                        Masukkan nama lengkap dan email Gmail/Google milik anggota tim Anda di form undangan. Tentukan perizinannya.
                    </p>
                </div>
            </div>

            <!-- Step 2 -->
            <div class="relative flex gap-4 items-start">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl bg-green-50 text-green-600 text-xs font-bold ring-4 ring-green-50/50 z-10">
                    2
                </div>
                <div>
                    <h4 class="text-xs font-bold text-slate-800">Konfirmasi Undangan</h4>
                    <p class="text-[11px] leading-relaxed text-slate-500 mt-1">
                        Anggota tim akan menerima email undangan berisi tautan akses. Mereka cukup mengklik tautan tersebut untuk bergabung.
                    </p>
                </div>
            </div>

            <!-- Step 3 -->
            <div class="relative flex gap-4 items-start">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl bg-green-50 text-green-600 text-xs font-bold ring-4 ring-green-50/50 z-10">
                    3
                </div>
                <div>
                    <h4 class="text-xs font-bold text-slate-800">Mulai Kolaborasi</h4>
                    <p class="text-[11px] leading-relaxed text-slate-500 mt-1">
                        Anggota tim langsung masuk ke dashboard tanpa onboarding wizard, dan hanya dapat mengakses modul yang diizinkan.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Invite Member Section --}}
        <div class="lg:col-span-1 bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/50 flex flex-col justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <i data-lucide="user-plus" class="w-5 h-5 text-green-600"></i>
                    Undang Anggota Tim
                </h3>
                
                <form action="{{ route('dashboard.team.invite') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Lengkap</label>
                        <input type="text" name="name" required placeholder="Contoh: CS Sarah"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-green-500 focus:bg-white rounded-2xl text-sm font-medium transition duration-200 outline-none" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">
                            Alamat Email
                            <span class="text-[10px] text-slate-400 font-normal lowercase block">Wajib menggunakan akun Google / Gmail</span>
                        </label>
                        <input type="email" name="email" required placeholder="sarah.cs@gmail.com"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-green-500 focus:bg-white rounded-2xl text-sm font-medium transition duration-200 outline-none" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">
                            Peran / Jabatan (Sebagai Apa)
                            <span class="text-[10px] text-slate-400 font-normal block">Contoh: Admin CS, Sales, Manager, Supervisor</span>
                        </label>
                        <input type="text" name="role" required placeholder="Contoh: Admin CS"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-green-500 focus:bg-white rounded-2xl text-sm font-medium transition duration-200 outline-none" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Hak Akses / Izin</label>
                        @if(!$canCustomPermissions)
                            <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-medium text-slate-500 leading-relaxed space-y-2">
                                <p class="flex items-start gap-1.5">
                                    <i data-lucide="info" class="w-4 h-4 text-green-600 shrink-0 mt-0.5"></i>
                                    <span>Pada paket Anda saat ini, anggota tim mendapatkan akses standar ke semua fitur kecuali pengaturan tim.</span>
                                </p>
                                <a href="{{ route('dashboard.subscription') }}" class="inline-flex items-center gap-1 text-xs font-bold text-green-600 hover:text-green-700 transition">
                                    Upgrade paket untuk atur izin kustom <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        @else
                            @php
                                $permissionDescriptions = [
                                    'dashboard' => 'Melihat ringkasan statistik & performa umum.',
                                    'inbox' => 'Melihat & membalas pesan chat pelanggan di inbox.',
                                    'contacts' => 'Melihat, menambah, dan mengedit data kontak.',
                                    'whatsapp_devices' => 'Menghubungkan/memutuskan scan QR nomor WhatsApp.',
                                    'leads_crm' => 'Mengelola status penjualan (prospek/closing).',
                                    'ai_lead_assistant' => 'Mengaktifkan & melatih asisten AI klasifikasi lead.',
                                ];
                            @endphp
                            <div class="space-y-2.5 max-h-[220px] overflow-y-auto pr-1 border border-slate-100 p-2 rounded-2xl bg-slate-50/50">
                                @foreach($availablePermissions as $slug => $label)
                                    @if($slug !== 'team_management')
                                        <label class="flex items-start gap-2.5 p-2 hover:bg-white rounded-xl cursor-pointer transition border border-transparent hover:border-slate-200/60">
                                            <input type="checkbox" name="permissions[]" value="{{ $slug }}" checked
                                                class="mt-0.5 w-4 h-4 text-green-600 border-slate-300 focus:ring-green-500 rounded" />
                                            <div>
                                                <span class="block text-xs font-bold text-slate-700">{{ $label }}</span>
                                                <span class="block text-[10px] text-slate-400 mt-0.5 leading-relaxed">{{ $permissionDescriptions[$slug] ?? '' }}</span>
                                            </div>
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <button type="submit"
                        class="w-full py-3.5 bg-green-600 hover:bg-green-700 text-white rounded-2xl text-sm font-bold shadow-sm shadow-green-600/10 transition active:scale-[0.98]">
                        Kirim Undangan
                    </button>
                </form>
            </div>
        </div>

        {{-- Team Members List Section --}}
        <div class="lg:col-span-2 bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/50">
            <h3 class="text-base font-bold text-slate-800 mb-4 flex items-center gap-2">
                <i data-lucide="users" class="w-5 h-5 text-green-600"></i>
                Anggota Tim Aktif & Pending
            </h3>

            @if($members->isEmpty())
                <div class="py-16 text-center">
                    <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400 border border-slate-100">
                        <i data-lucide="users-2" class="w-8 h-8 text-slate-400"></i>
                    </div>
                    <p class="text-sm font-bold text-slate-700">Belum ada anggota tim</p>
                    <p class="text-xs text-slate-400 mt-1 max-w-xs mx-auto leading-relaxed">Kolaborator Anda akan muncul di sini setelah Anda mengirimkan undangan melalui formulir di sebelah kiri.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100">
                                <th class="pb-3 pr-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider whitespace-nowrap">Nama &amp; Email</th>
                                <th class="pb-3 px-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider whitespace-nowrap">Status</th>
                                <th class="pb-3 px-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider whitespace-nowrap">Izin Modul</th>
                                <th class="pb-3 pl-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($members as $m)
                                <tr>
                                    <td class="py-3.5 pr-3 align-middle">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="text-sm font-bold text-slate-800 whitespace-nowrap">{{ $m->name }}</span>
                                            <span class="inline-flex items-center px-2 py-0.5 bg-blue-50 text-blue-700 border border-blue-100 rounded-md text-[9px] font-extrabold uppercase tracking-wider whitespace-nowrap">
                                                {{ $m->role ?? 'Tim' }}
                                            </span>
                                        </div>
                                        <span class="block text-xs text-slate-400 font-medium mt-0.5 truncate max-w-[200px]">{{ $m->email }}</span>
                                    </td>
                                    <td class="py-3.5 px-3 align-middle whitespace-nowrap">
                                        @if($m->status === 'active')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-full text-[10px] font-bold whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-100 rounded-full text-[10px] font-bold whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                Pending
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 align-middle">
                                        @if(!$canCustomPermissions)
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-600 bg-slate-50 border border-slate-100 px-2.5 py-1 rounded-lg whitespace-nowrap">
                                                <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                                                Semua Akses
                                            </span>
                                        @else
                                            <div class="flex flex-wrap gap-1 max-w-[240px]">
                                                @if(empty($m->permissions))
                                                    <span class="px-2 py-0.5 bg-slate-100 text-slate-500 rounded-lg text-[9px] font-semibold">No Access</span>
                                                @else
                                                    @foreach($m->permissions as $pSlug)
                                                        <span class="px-2 py-1 bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-lg text-[9px] font-bold capitalize whitespace-nowrap">
                                                            {{ str_replace('_', ' ', $pSlug) }}
                                                        </span>
                                                    @endforeach
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 pl-3 align-middle text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1 bg-slate-50 border border-slate-200/60 p-1.5 rounded-2xl">
                                            @if($m->status === 'pending')
                                                <form action="{{ route('dashboard.team.resend', $m->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" title="Kirim Ulang Undangan"
                                                        class="p-2 text-slate-500 hover:text-green-600 hover:bg-white rounded-xl transition shadow-sm border border-transparent hover:border-slate-100">
                                                        <i data-lucide="mail-check" class="w-4 h-4"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            {{-- Edit Trigger --}}
                                            @if($canCustomPermissions)
                                                <button onclick="openEditModal({{ json_encode($m) }})" title="Atur Hak Akses"
                                                    class="p-2 text-slate-500 hover:text-green-600 hover:bg-white rounded-xl transition shadow-sm border border-transparent hover:border-slate-100">
                                                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                                                </button>
                                            @endif

                                            <form action="{{ route('dashboard.team.destroy', $m->id) }}" method="POST" class="inline"
                                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus anggota tim ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus Anggota"
                                                    class="p-2 text-slate-500 hover:text-red-600 hover:bg-white rounded-xl transition shadow-sm border border-transparent hover:border-slate-100">
                                                    <i data-lucide="user-minus" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Edit Member Modal (Custom Permissions Entitlement) --}}
@if($canCustomPermissions)
<div id="edit-member-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm hidden">
    <div class="bg-white rounded-3xl w-full max-w-md overflow-hidden border border-slate-100 shadow-2xl animate-scaleIn">
        <div class="px-6 py-5 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">Edit Hak Akses Anggota</h3>
            <button onclick="closeEditModal()" class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <form id="edit-member-form" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Lengkap</label>
                <input type="text" name="name" id="edit-name" required
                    class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-green-500 focus:bg-white rounded-2xl text-sm font-medium transition duration-200 outline-none" />
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Peran / Jabatan (Sebagai Apa)</label>
                <input type="text" name="role" id="edit-role" required
                    class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-green-500 focus:bg-white rounded-2xl text-sm font-medium transition duration-200 outline-none" />
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Izin Akses Modul</label>
                <div class="space-y-2.5 max-h-[220px] overflow-y-auto pr-1 border border-slate-100 p-2 rounded-2xl bg-slate-50/50">
                    @foreach($availablePermissions as $slug => $label)
                        @if($slug !== 'team_management')
                            <label class="flex items-start gap-2.5 p-2 hover:bg-white rounded-xl cursor-pointer transition border border-transparent hover:border-slate-200/60">
                                <input type="checkbox" name="permissions[]" value="{{ $slug }}" id="edit-perm-{{ $slug }}"
                                    class="mt-0.5 w-4 h-4 text-green-600 border-slate-300 focus:ring-green-500 rounded" />
                                <div>
                                    <span class="block text-xs font-bold text-slate-700">{{ $label }}</span>
                                    <span class="block text-[10px] text-slate-400 mt-0.5 leading-relaxed">{{ $permissionDescriptions[$slug] ?? '' }}</span>
                                </div>
                            </label>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                <button type="button" onclick="closeEditModal()"
                    class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                    Batal
                </button>
                <button type="submit"
                    class="px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white font-bold text-xs rounded-xl transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    function openEditModal(member) {
        const modal = document.getElementById('edit-member-modal');
        if (!modal) return;

        // Set action form route
        const form = document.getElementById('edit-member-form');
        form.action = `/dashboard/settings/team/${member.id}`;

        // Set values
        document.getElementById('edit-name').value = member.name;
        document.getElementById('edit-role').value = member.role || 'Tim';

        // Reset and check permissions
        const checkboxes = form.querySelectorAll('input[type="checkbox"]');
        checkboxes.forEach(cb => cb.checked = false);

        if (member.permissions && Array.isArray(member.permissions)) {
            member.permissions.forEach(p => {
                const cb = document.getElementById(`edit-perm-${p}`);
                if (cb) cb.checked = true;
            });
        }

        modal.classList.remove('hidden');
    }

    function closeEditModal() {
        const modal = document.getElementById('edit-member-modal');
        if (modal) modal.classList.add('hidden');
    }

    function openEditWorkspaceModal() {
        const modal = document.getElementById('edit-workspace-modal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeEditWorkspaceModal() {
        const modal = document.getElementById('edit-workspace-modal');
        if (modal) modal.classList.add('hidden');
    }
</script>

{{-- Edit Workspace Name & Slug Modal (Owner Only) --}}
@if(Auth::id() === $workspace->owner_id)
<div id="edit-workspace-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm hidden">
    <div class="bg-white rounded-3xl w-full max-w-md overflow-hidden border border-slate-100 shadow-2xl animate-scaleIn">
        <div class="px-6 py-5 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">Edit Pengaturan Workspace</h3>
            <button onclick="closeEditWorkspaceModal()" class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <form action="{{ route('dashboard.workspace.update') }}" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Workspace</label>
                <input type="text" name="name" value="{{ $workspace->name }}" required
                    class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-green-500 focus:bg-white rounded-2xl text-sm font-medium transition duration-200 outline-none" />
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">
                    Slug Workspace
                    <span class="text-[10px] text-slate-400 font-normal lowercase block">Digunakan oleh anggota tim untuk masuk ke workspace</span>
                </label>
                <input type="text" name="slug" value="{{ $workspace->slug }}" required
                    class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-green-500 focus:bg-white rounded-2xl text-sm font-medium transition duration-200 outline-none" />
                <p class="text-[10px] text-amber-600 font-medium mt-1.5 leading-relaxed">
                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5 inline mr-1 -mt-0.5"></i>
                    PENTING: Mengubah slug akan mengubah url login tim Anda. Beritahu tim Anda jika slug diubah.
                </p>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                <button type="button" onclick="closeEditWorkspaceModal()"
                    class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                    Batal
                </button>
                <button type="submit"
                    class="px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white font-bold text-xs rounded-xl transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
