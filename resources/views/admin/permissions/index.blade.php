@extends('layouts.admin')

@section('title', 'Permission Management')

@section('content')
<div class="space-y-6 animate-fadeIn" x-data="{ showCreateModal: false }">
    
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Permission Management</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Daftar seluruh hak akses (permissions) sistem yang digunakan untuk mengamankan menu, rute, dan aksi di NexaBot.</p>
        </div>
        <button @click="showCreateModal = true" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Permission</span>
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
                    <th class="px-6 py-4">ID</th>
                    <th class="px-6 py-4">Nama Hak Akses (Permission Key)</th>
                    <th class="px-6 py-4">Guard</th>
                    <th class="px-6 py-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($permissions as $perm)
                    <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-850/30 transition">
                        <td class="px-6 py-5 font-mono text-xs text-slate-450 dark:text-slate-500">#{{ $perm->id }}</td>
                        <td class="px-6 py-5">
                            <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-850 text-slate-800 dark:text-slate-200 text-xs font-bold rounded-lg font-mono">{{ $perm->name }}</span>
                        </td>
                        <td class="px-6 py-5 text-slate-500 dark:text-slate-450 text-xs font-semibold">{{ $perm->guard_name }}</td>
                        <td class="px-6 py-5 text-right">
                            <form action="{{ route('admin.permissions.destroy', $perm) }}" method="POST" class="inline-block" onsubmit="return confirm('Yakin ingin menghapus permission ini? Menghapus permission sistem dapat menyebabkan galat pada hak akses rute.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/20 dark:hover:bg-rose-950/40 px-3.5 py-1.5 text-xs font-bold text-rose-600 dark:text-rose-455 transition cursor-pointer">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">Tidak ada Permission terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div class="mt-6">
        {{ $permissions->links() }}
    </div>

    {{-- Create Permission Modal --}}
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        {{-- Backdrop --}}
        <div x-show="showCreateModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showCreateModal = false"></div>
        
        {{-- Modal Panel --}}
        <div x-show="showCreateModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="w-full max-w-md transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl transition-all z-50">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white uppercase tracking-wider">Tambah Permission</h3>
                <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-650 dark:hover:text-slate-200"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            
            <form action="{{ route('admin.permissions.store') }}" method="POST">
                @csrf
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Nama Permission</label>
                        <input type="text" name="name" required placeholder="Contoh: billing.refund" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100 font-mono">
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50/50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-350 transition">Batal</button>
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition">Simpan</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
