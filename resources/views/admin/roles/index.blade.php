@extends('layouts.admin')

@section('title', 'Role Management')

@section('content')
<div class="space-y-6 animate-fadeIn" x-data="{ 
    showCreateModal: false, 
    showEditModal: false,
    editRole: { id: null, name: '', permissions: [] },
    openEdit(role) {
        this.editRole = {
            id: role.id,
            name: role.name,
            permissions: role.permissions.map(p => p.id)
        };
        this.showEditModal = true;
    }
}">
    
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Role Management</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola peran pengguna platform dan hubungkan hak akses (permissions) ke masing-masing role.</p>
        </div>
        <button @click="showCreateModal = true" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Role</span>
        </button>
    </div>

    {{-- Success/Error Alerts --}}
    @if(session('success'))
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 dark:bg-emerald-950/20 dark:border-emerald-900/50 p-4 text-xs font-bold text-emerald-750 dark:text-emerald-400 shadow-sm">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-2xl border border-rose-100 bg-rose-50 dark:bg-rose-950/20 dark:border-rose-900/50 p-4 text-xs font-bold text-rose-705 dark:text-rose-400 shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    {{-- Table Panel --}}
    <div class="overflow-hidden rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 shadow-sm">
        <table class="w-full min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-sm">
            <thead class="bg-slate-50/50 dark:bg-slate-900/50 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-extrabold">
                <tr>
                    <th class="px-6 py-4 w-1/4">Role</th>
                    <th class="px-6 py-4 w-1/2">Hak Akses (Permissions)</th>
                    <th class="px-6 py-4 text-right w-1/4">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($roles as $role)
                    <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-850/30 transition">
                        <td class="px-6 py-5">
                            <div class="font-extrabold text-slate-800 dark:text-slate-200">{{ $role->name }}</div>
                            <div class="text-[10px] text-slate-400 dark:text-slate-500 font-mono mt-0.5">Guard: {{ $role->guard_name }}</div>
                        </td>
                        <td class="px-6 py-5">
                            <div class="flex flex-wrap gap-1.5 max-h-[80px] overflow-y-auto pr-2">
                                @if($role->name === 'Super Admin')
                                    <span class="px-2.5 py-0.5 bg-emerald-500/10 text-emerald-600 dark:text-emerald-450 text-[10px] font-extrabold rounded-full tracking-wide">SEMUA HAK AKSES (*)</span>
                                @else
                                    @forelse($role->permissions as $perm)
                                        <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-650 dark:text-slate-350 text-[10px] font-bold rounded-lg">{{ $perm->name }}</span>
                                    @empty
                                        <span class="text-xs text-slate-400 dark:text-slate-500 font-medium">Tidak ada hak akses spesifik</span>
                                    @endforelse
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-5 text-right space-x-2">
                            <button @click="openEdit({{ json_encode($role) }})" class="inline-flex items-center gap-1 rounded-xl border border-slate-250 dark:border-slate-700 px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                <span>Edit</span>
                            </button>
                            @if($role->name !== 'Super Admin')
                                <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="inline-block" onsubmit="return confirm('Yakin ingin menghapus role {{ $role->name }}? Pengguna dengan role ini akan kehilangan akses.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/20 dark:hover:bg-rose-950/40 px-3.5 py-1.5 text-xs font-bold text-rose-600 dark:text-rose-455 transition cursor-pointer">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">Tidak ada Role terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div class="mt-6">
        {{ $roles->links() }}
    </div>

    {{-- Create Role Modal --}}
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        {{-- Backdrop --}}
        <div x-show="showCreateModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showCreateModal = false"></div>
        
        {{-- Modal Panel --}}
        <div x-show="showCreateModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="w-full max-w-2xl transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl transition-all z-50">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white uppercase tracking-wider">Tambah Role Baru</h3>
                <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-650 dark:hover:text-slate-200"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            
            <form action="{{ route('admin.roles.store') }}" method="POST">
                @csrf
                <div class="p-6 space-y-4 max-h-[420px] overflow-y-auto">
                    {{-- Role Name --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Nama Role</label>
                        <input type="text" name="name" required placeholder="Contoh: Supervisor" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    </div>

                    {{-- Permissions Checkboxes --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-3">Pilih Hak Akses (Permissions)</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($permissions as $perm)
                                <label class="flex items-start gap-2.5 p-2.5 border border-slate-100 dark:border-slate-800/80 rounded-2xl hover:bg-slate-50 dark:hover:bg-slate-950/30 transition cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="{{ $perm->name }}" class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold text-slate-700 dark:text-slate-300 leading-none">{{ $perm->name }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50/50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-350 transition">Batal</button>
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Role Modal --}}
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        {{-- Backdrop --}}
        <div x-show="showEditModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showEditModal = false"></div>
        
        {{-- Modal Panel --}}
        <div x-show="showEditModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="w-full max-w-2xl transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl transition-all z-50">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white uppercase tracking-wider">Edit Role</h3>
                <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-650 dark:hover:text-slate-200"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            
            <form :action="'{{ url('admin/roles') }}/' + editRole.id" method="POST">
                @csrf
                @method('PUT')
                <div class="p-6 space-y-4 max-h-[420px] overflow-y-auto">
                    {{-- Role Name --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Nama Role</label>
                        <input type="text" name="name" :value="editRole.name" required class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    </div>

                    {{-- Permissions Checkboxes --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-3">Pilih Hak Akses (Permissions)</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($permissions as $perm)
                                <label class="flex items-start gap-2.5 p-2.5 border border-slate-100 dark:border-slate-800/80 rounded-2xl hover:bg-slate-50 dark:hover:bg-slate-950/30 transition cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="{{ $perm->name }}" :checked="editRole.permissions.includes({{ $perm->id }})" class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                                    <div class="min-w-0">
                                        <p class="text-xs font-extrabold text-slate-700 dark:text-slate-300 leading-none">{{ $perm->name }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50/50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-350 transition">Batal</button>
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
