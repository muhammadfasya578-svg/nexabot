@extends('layouts.admin')

@section('title', $page)

@section('content')
<div class="p-6 md:p-10 flex flex-col items-center justify-center min-h-[60vh] text-center animate-fadeIn">
    <div class="w-20 h-20 rounded-3xl bg-emerald-500/10 dark:bg-emerald-500/5 flex items-center justify-center mb-6 border border-emerald-500/10">
        <i data-lucide="construction" class="w-10 h-10 text-emerald-600 dark:text-emerald-450"></i>
    </div>
    <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight mb-2">Modul {{ $page }} Sedang Dipersiapkan</h1>
    <p class="text-slate-500 dark:text-slate-400 max-w-md text-sm leading-relaxed mb-6">
        Dasar sistem dan pondasi rute telah berhasil dikonfigurasi. CRUD dan integrasi database untuk modul ini akan dibangun pada tahap berikutnya.
    </p>
    <a href="{{ route('admin.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-600 dark:hover:bg-emerald-500 text-white rounded-xl text-xs font-bold transition shadow-sm">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span>Kembali ke Dashboard</span>
    </a>
</div>
@endsection
