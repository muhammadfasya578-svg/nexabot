@extends('layouts.admin')

@section('title', 'Edit Artikel Blog')

@section('content')
<div class="space-y-6 animate-fadeIn">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="!text-2xl !font-extrabold tracking-tight text-slate-900 dark:text-white !mb-1">Edit Artikel Blog</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Perbarui judul, thumbnail, konten, atau metadata artikel NexaBot.</p>
        </div>
        <a href="{{ route('admin.blog.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition whitespace-nowrap shrink-0">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali</span>
        </a>
    </div>

    <form action="{{ route('admin.blog.update', $blog) }}" method="POST" enctype="multipart/form-data"
        class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 sm:p-8 shadow-sm">
        @csrf
        @method('PUT')
        @include('admin.blog.form')
    </form>
</div>
@endsection
