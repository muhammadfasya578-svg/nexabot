@extends('layouts.admin')

@section('title', 'Testimonial Details')

@section('content')
<div class="space-y-6 animate-fadeIn">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.testimonials.index') }}" class="text-slate-400 hover:text-slate-650 transition">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                </a>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Detail Testimoni</h1>
            </div>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 font-semibold">Review isi dan metadata testimonial dari client.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            @if($testimonial->status === 'waiting' || $testimonial->status === 'rejected')
                <form action="{{ route('admin.testimonials.approve', $testimonial) }}" method="POST" class="inline-block">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Approve</span>
                    </button>
                </form>
            @endif

            @if($testimonial->status === 'waiting' || $testimonial->status === 'approved')
                <button type="button" onclick="document.getElementById('rejectFormContainer').scrollIntoView({behavior: 'smooth'})" class="inline-flex items-center gap-2 px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                    <span>Reject / Tambah Catatan</span>
                </button>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Card Detail --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100 dark:border-slate-800/60">
                    <div class="flex items-center gap-4">
                        @if($testimonial->photo)
                            <img src="{{ asset('storage/' . $testimonial->photo) }}" alt="{{ $testimonial->name }}" class="w-16 h-16 rounded-full object-cover border border-slate-100 dark:border-slate-800">
                        @else
                            <div class="w-16 h-16 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-lg font-bold text-slate-500">
                                {{ substr($testimonial->name, 0, 1) }}
                            </div>
                        @endif
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-800 dark:text-slate-200">{{ $testimonial->name }}</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-semibold">{{ $testimonial->position ?? 'No Position' }} di <span class="text-emerald-600 font-bold">{{ $testimonial->company }}</span></p>
                        </div>
                    </div>

                    <div class="flex items-center text-amber-500 font-bold text-lg gap-0.5">
                        @for($i = 1; $i <= 5; $i++)
                            @if($i <= $testimonial->rating)
                                <i data-lucide="star" class="w-5 h-5 fill-amber-500 text-amber-500"></i>
                            @else
                                <i data-lucide="star" class="w-5 h-5 text-slate-300 dark:text-slate-700"></i>
                            @endif
                        @endfor
                        <span class="ml-2 text-slate-700 dark:text-slate-300 text-sm">({{ $testimonial->rating }}/5)</span>
                    </div>
                </div>

                {{-- Testimonial Content --}}
                <div class="space-y-2">
                    <h4 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Isi Testimoni</h4>
                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950/50 border border-slate-100 dark:border-slate-800 text-sm text-slate-700 dark:text-slate-300 leading-relaxed font-semibold italic">
                        "{{ $testimonial->testimonial }}"
                    </div>
                </div>

                {{-- Permissions and Info --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-slate-100 dark:border-slate-800/60">
                    <div class="space-y-4">
                        <h4 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Izin Publikasi (Permissions)</h4>
                        <div class="space-y-2">
                            <div class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-300">
                                @if($testimonial->permission_show_photo)
                                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-500 shrink-0"></i>
                                    <span>Mengizinkan Menampilkan Foto</span>
                                @else
                                    <i data-lucide="x-circle" class="w-4 h-4 text-rose-500 shrink-0"></i>
                                    <span class="text-slate-400 dark:text-slate-500">Tidak Mengizinkan Menampilkan Foto</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-300">
                                @if($testimonial->permission_show_logo)
                                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-500 shrink-0"></i>
                                    <span>Mengizinkan Menampilkan Logo Perusahaan</span>
                                @else
                                    <i data-lucide="x-circle" class="w-4 h-4 text-rose-500 shrink-0"></i>
                                    <span class="text-slate-400 dark:text-slate-500">Tidak Mengizinkan Menampilkan Logo Perusahaan</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <h4 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Info Tambahan</h4>
                        <div class="space-y-1 text-xs text-slate-600 dark:text-slate-400 font-semibold">
                            <div class="flex justify-between items-center">
                                <span>Status:</span>
                                @php
                                    $statusTextColor = match($testimonial->status) {
                                        'approved' => 'text-emerald-600',
                                        'rejected' => 'text-rose-600',
                                        default => 'text-amber-600',
                                    };
                                @endphp
                                <span class="font-extrabold uppercase {{ $statusTextColor }}">{{ $testimonial->status }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Tanggal Masuk:</span>
                                <span class="font-bold">{{ $testimonial->created_at->format('Y-m-d H:i:s') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Terakhir Update:</span>
                                <span class="font-bold">{{ $testimonial->updated_at->format('Y-m-d H:i:s') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Admin Notes Action --}}
            <div id="rejectFormContainer" class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white uppercase tracking-wider">Kelola Status & Catatan Admin</h3>
                
                <form action="{{ route('admin.testimonials.reject', $testimonial) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Catatan Admin / Alasan Reject</label>
                        <textarea name="admin_notes" placeholder="Tulis catatan atau alasan mengapa testimoni ini direject atau catatan internal lainnya..." rows="4" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-2.5 text-xs font-semibold outline-none focus:border-rose-500 text-slate-800 dark:text-slate-100">{{ $testimonial->admin_notes }}</textarea>
                    </div>

                    <div class="flex flex-wrap gap-2.5 justify-end">
                        <button type="submit" name="action" value="save_notes" formAction="{{ route('admin.testimonials.notes.store', $testimonial) }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
                            Simpan Catatan Saja
                        </button>
                        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
                            Reject & Simpan Catatan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Logo & Photos Box --}}
        <div class="space-y-6">
            <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-6 shadow-sm space-y-6">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white uppercase tracking-wider">Asset Media</h3>

                <div class="space-y-4">
                    {{-- Photo Asset --}}
                    <div>
                        <span class="block text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2">Foto Client</span>
                        @if($testimonial->photo)
                            <div class="rounded-2xl border border-slate-100 dark:border-slate-800 p-2 bg-slate-50 dark:bg-slate-950/50">
                                <img src="{{ asset('storage/' . $testimonial->photo) }}" alt="Photo Asset" class="w-full h-auto max-h-48 rounded-xl object-cover">
                            </div>
                        @else
                            <div class="p-6 text-center text-xs text-slate-400 border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl font-bold">
                                Tidak ada foto diupload
                            </div>
                        @endif
                    </div>

                    {{-- Logo Asset --}}
                    <div>
                        <span class="block text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2">Logo Perusahaan</span>
                        @if($testimonial->company_logo)
                            <div class="rounded-2xl border border-slate-100 dark:border-slate-800 p-4 bg-slate-50 dark:bg-slate-950/50 flex justify-center">
                                <img src="{{ asset('storage/' . $testimonial->company_logo) }}" alt="Logo Asset" class="max-h-24 object-contain">
                            </div>
                        @else
                            <div class="p-6 text-center text-xs text-slate-400 border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl font-bold">
                                Tidak ada logo diupload
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
