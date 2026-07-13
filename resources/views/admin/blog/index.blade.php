@extends('layouts.admin')

@section('title', 'Kelola Artikel Blog')

@section('content')
<div class="space-y-6 animate-fadeIn">
    
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Kelola Artikel Blog</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Tambah, edit, hapus, dan terbitkan artikel blog untuk landing page NexaBot.</p>
        </div>
        <a href="{{ route('admin.blog.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Artikel</span>
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 dark:bg-emerald-950/20 dark:border-emerald-900/50 p-4 text-xs font-bold text-emerald-700 dark:text-emerald-400 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    {{-- Table Panel --}}
    <div class="overflow-hidden rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 shadow-sm">
        <table class="w-full min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-sm">
            <thead class="bg-slate-50/50 dark:bg-slate-900/50 text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-extrabold">
                <tr>
                    <th class="px-6 py-4">Judul</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Publish</th>
                    <th class="px-6 py-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($posts as $post)
                    <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-850/30 transition">
                        <td class="px-6 py-5">
                            <a href="{{ route('blog.show', $post) }}" target="_blank" class="font-bold text-slate-800 dark:text-slate-200 hover:text-emerald-500 transition">{{ $post->title }}</a>
                            <p class="mt-1 text-xs text-slate-400 dark:text-slate-500 line-clamp-1">{{ $post->excerpt }}</p>
                        </td>
                        <td class="px-6 py-5">
                            @if($post->published_at)
                                <span class="px-2.5 py-1 bg-emerald-500/10 text-emerald-600 dark:text-emerald-450 text-[10px] font-extrabold rounded-full">PUBLISHED</span>
                            @else
                                <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 text-[10px] font-extrabold rounded-full">DRAFT</span>
                            @endif
                        </td>
                        <td class="px-6 py-5 text-xs text-slate-500 dark:text-slate-400">
                            {{ $post->published_at?->format('d M Y H:i') ?? '-' }}
                        </td>
                        <td class="px-6 py-5 text-right space-x-2">
                            <a href="{{ route('admin.blog.edit', $post) }}" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 dark:border-slate-700 px-3.5 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                <span>Edit</span>
                            </a>
                            <form action="{{ route('admin.blog.destroy', $post) }}" method="POST" class="inline-block" onsubmit="return confirm('Yakin ingin menghapus artikel ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/20 dark:hover:bg-rose-950/40 px-3.5 py-1.5 text-xs font-bold text-rose-600 dark:text-rose-450 transition cursor-pointer">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">Belum ada artikel blog. Mulai dengan menambahkan artikel baru.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
