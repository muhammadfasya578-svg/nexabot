@extends('layouts.admin')

@section('title', 'Kelola Artikel Blog')

@section('content')
<div class="space-y-6 animate-fadeIn">
    
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="!text-2xl !font-extrabold tracking-tight text-slate-900 dark:text-white !mb-1">Kelola Artikel Blog</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Tambah, edit, hapus, dan terbitkan artikel blog untuk landing page NexaBot.</p>
        </div>
        <a href="{{ route('admin.blog.create') }}" style="background-color:#16a34a;color:#ffffff;" class="!inline-flex items-center gap-2 px-5 py-2.5 hover:opacity-90 rounded-xl text-xs font-bold transition shadow-sm cursor-pointer whitespace-nowrap shrink-0">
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
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                <thead class="bg-slate-50/50 dark:bg-slate-900/50 text-left text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400 font-extrabold">
                    <tr>
                        <th class="pl-6 pr-3 py-3.5 whitespace-nowrap">Judul</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Status</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Publish</th>
                        <th class="pl-3 pr-6 py-3.5 !text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($posts as $post)
                        @php
                            $hasThumbnail = $post->featured_image && (
                                str_starts_with($post->featured_image, 'http://') ||
                                str_starts_with($post->featured_image, 'https://') ||
                                file_exists(public_path($post->featured_image)) ||
                                file_exists(public_path('img/blog/' . basename($post->featured_image)))
                            );
                        @endphp
                        <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-800/30 transition align-middle">
                            <td class="pl-6 pr-3 py-4">
                                <div class="flex items-center gap-3.5">
                                    @if($hasThumbnail)
                                        <img src="{{ $post->featured_image_url }}" alt="{{ $post->title }}"
                                            class="w-14 h-10 rounded-xl object-cover border border-slate-200/70 dark:border-slate-700 shrink-0 bg-slate-100 dark:bg-slate-800" />
                                    @else
                                        <div class="w-14 h-10 rounded-xl border border-dashed border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 flex items-center justify-center text-slate-400 shrink-0">
                                            <i data-lucide="image" class="w-4 h-4"></i>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('blog.show', $post) }}" target="_blank" class="font-bold text-slate-800 dark:text-slate-200 hover:text-emerald-600 transition line-clamp-1">{{ $post->title }}</a>
                                        <p class="mt-0.5 text-xs text-slate-400 dark:text-slate-500 line-clamp-1">{{ $post->excerpt }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-4 whitespace-nowrap">
                                @if($post->published_at)
                                    <span class="px-2.5 py-1 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[10px] font-extrabold rounded-full">PUBLISHED</span>
                                @else
                                    <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 text-[10px] font-extrabold rounded-full">DRAFT</span>
                                @endif
                            </td>
                            <td class="px-3 py-4 text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap tabular-nums">
                                {{ $post->published_at?->format('d M Y H:i') ?? '-' }}
                            </td>
                            <td class="pl-3 pr-6 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.blog.edit', $post) }}" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        <span>Edit</span>
                                    </a>
                                    <form action="{{ route('admin.blog.destroy', $post) }}" method="POST" class="inline-block" onsubmit="return confirm('Yakin ingin menghapus artikel ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/20 dark:hover:bg-rose-950/40 px-3 py-1.5 text-xs font-bold text-rose-600 dark:text-rose-400 transition cursor-pointer">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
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
</div>
@endsection
