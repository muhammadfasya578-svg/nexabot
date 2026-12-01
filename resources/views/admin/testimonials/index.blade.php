@extends('layouts.admin')

@section('title', 'Testimonials')

@section('content')
<div class="space-y-6 animate-fadeIn" x-data="{
    showRejectModal: false,
    rejectActionUrl: '',
    clientName: '',
    rejectNotes: '',
    confirmReject(testimonial) {
        this.clientName = testimonial.name;
        this.rejectActionUrl = '{{ url('admin/testimonials') }}/' + testimonial.id + '/reject';
        this.showRejectModal = true;
    }
}">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="!text-2xl !font-extrabold tracking-tight text-slate-900 dark:text-white !mb-1">Testimonial Management</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 font-semibold">Kelola dan review testimoni dari client NexaBot sebelum ditampilkan secara publik.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            {{-- Export Buttons --}}
            <div class="flex items-center rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950/40 p-1">
                <a href="{{ route('admin.testimonials.export', ['format' => 'excel', 'status' => request('status')]) }}" class="p-2 text-slate-500 hover:text-emerald-600 dark:hover:text-emerald-400 hover:bg-slate-50 dark:hover:bg-slate-900 rounded-lg transition" title="Export Excel">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                </a>
                <a href="{{ route('admin.testimonials.export', ['format' => 'csv', 'status' => request('status')]) }}" class="p-2 text-slate-500 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-slate-50 dark:hover:bg-slate-900 rounded-lg transition" title="Export CSV">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                </a>
            </div>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-5 shadow-sm flex items-center gap-4">
            <div class="w-11 h-11 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300 shrink-0">
                <i data-lucide="message-square" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Total Testimoni</p>
                <h3 class="!text-xl !font-extrabold text-slate-800 dark:text-slate-200 mt-0.5 !mb-0 tabular-nums">{{ $stats['total'] }}</h3>
            </div>
        </div>
        <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-5 shadow-sm flex items-center gap-4">
            <div class="w-11 h-11 rounded-2xl bg-amber-500/10 flex items-center justify-center text-amber-600 dark:text-amber-400 shrink-0">
                <i data-lucide="clock" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Menunggu Review</p>
                <h3 class="!text-xl !font-extrabold text-slate-800 dark:text-slate-200 mt-0.5 !mb-0 tabular-nums">{{ $stats['waiting'] }}</h3>
            </div>
        </div>
        <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-5 shadow-sm flex items-center gap-4">
            <div class="w-11 h-11 rounded-2xl bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0">
                <i data-lucide="check-circle" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Approved</p>
                <h3 class="!text-xl !font-extrabold text-slate-800 dark:text-slate-200 mt-0.5 !mb-0 tabular-nums">{{ $stats['approved'] }}</h3>
            </div>
        </div>
        <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-5 shadow-sm flex items-center gap-4">
            <div class="w-11 h-11 rounded-2xl bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0">
                <i data-lucide="star" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Rata-rata Rating</p>
                <h3 class="!text-xl !font-extrabold text-slate-800 dark:text-slate-200 mt-0.5 !mb-0 tabular-nums">{{ $stats['avg_rating'] }} / 5</h3>
            </div>
        </div>
    </div>

    {{-- Session Alerts --}}
    @if(session('success'))
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 dark:bg-emerald-950/20 dark:border-emerald-900/50 p-4 text-xs font-bold text-emerald-700 dark:text-emerald-400 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    {{-- Filters --}}
    <div class="rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 p-5 shadow-sm">
        <form action="{{ route('admin.testimonials.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
            {{-- Search --}}
            <div class="relative flex-1 min-w-[220px]">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau perusahaan..." class="w-full pl-10 pr-4 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                <i data-lucide="search" class="absolute left-3.5 top-3 w-4 h-4 text-slate-400"></i>
            </div>

            {{-- Status --}}
            <div class="w-full sm:w-36 shrink-0">
                <select name="status" class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    <option value="">Semua Status</option>
                    <option value="waiting" {{ request('status') === 'waiting' ? 'selected' : '' }}>Waiting</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            {{-- Rating --}}
            <div class="w-full sm:w-36 shrink-0">
                <select name="rating" class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    <option value="">Semua Rating</option>
                    @for($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" {{ request('rating') == $i ? 'selected' : '' }}>{{ $i }} Bintang</option>
                    @endfor
                </select>
            </div>

            {{-- Company --}}
            <div class="w-full sm:w-48 shrink-0">
                <select name="company" class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
                    <option value="">Semua Perusahaan</option>
                    @foreach($companies as $company)
                        <option value="{{ $company }}" {{ request('company') === $company ? 'selected' : '' }}>{{ $company }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Date --}}
            <div class="w-full sm:w-40 shrink-0">
                <input type="date" name="date" value="{{ request('date') }}" class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100">
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="submit" class="btn btn-emerald inline-flex items-center justify-center px-5 py-2.5 rounded-2xl text-xs font-bold transition cursor-pointer whitespace-nowrap">
                    Filter
                </button>
                <a href="{{ route('admin.testimonials.index') }}" class="inline-flex items-center justify-center p-2.5 border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-900 rounded-2xl transition" title="Reset Filters">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- DataTable Panel --}}
    <div class="overflow-hidden rounded-3xl border border-slate-100 dark:border-slate-800/80 bg-white dark:bg-slate-900 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                <thead class="bg-slate-50/50 dark:bg-slate-900/50 text-left text-[10px] uppercase tracking-wider text-slate-500 dark:text-slate-400 font-extrabold">
                    <tr>
                        <th class="pl-5 pr-3 py-3.5 whitespace-nowrap">Foto / Logo</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Nama</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Perusahaan / Jabatan</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Rating</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Status</th>
                        <th class="px-3 py-3.5 whitespace-nowrap">Tanggal</th>
                        <th class="pl-3 pr-5 py-3.5 text-right whitespace-nowrap" style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($testimonials as $t)
                        <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-800/30 transition align-middle">
                            {{-- Photo / Logo --}}
                            <td class="pl-5 pr-3 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    @if($t->photo)
                                        <img src="{{ asset('storage/' . $t->photo) }}" alt="{{ $t->name }}" class="w-8 h-8 rounded-full object-cover border border-slate-100 dark:border-slate-800" title="Foto Client">
                                    @else
                                        <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-xs font-bold text-slate-500" title="Foto Client (Default)">
                                            {{ substr($t->name, 0, 1) }}
                                        </div>
                                    @endif

                                    @if($t->company_logo)
                                        <img src="{{ asset('storage/' . $t->company_logo) }}" alt="Logo" class="w-8 h-8 rounded-lg object-contain border border-slate-100 dark:border-slate-800" title="Logo Perusahaan">
                                    @endif
                                </div>
                            </td>

                            {{-- Name --}}
                            <td class="px-3 py-3.5">
                                <div class="font-bold text-slate-800 dark:text-slate-200">{{ $t->name }}</div>
                                <div class="text-[10px] text-slate-400 dark:text-slate-500 font-semibold mt-0.5">Permissions: Logo ({{ $t->permission_show_logo ? 'Ya' : 'Tidak' }}), Photo ({{ $t->permission_show_photo ? 'Ya' : 'Tidak' }})</div>
                            </td>

                            {{-- Company & Position --}}
                            <td class="px-3 py-3.5">
                                <div class="font-bold text-slate-800 dark:text-slate-200">{{ $t->company }}</div>
                                <div class="text-[10px] text-slate-400 dark:text-slate-500 font-semibold mt-0.5">{{ $t->position ?? '-' }}</div>
                            </td>

                            {{-- Rating --}}
                            <td class="px-3 py-3.5 whitespace-nowrap">
                                <div class="flex items-center text-amber-500 font-bold text-sm gap-0.5">
                                    @for($i = 1; $i <= 5; $i++)
                                        @if($i <= $t->rating)
                                            <i data-lucide="star" class="w-3.5 h-3.5 fill-amber-500 text-amber-500"></i>
                                        @else
                                            <i data-lucide="star" class="w-3.5 h-3.5 text-slate-300 dark:text-slate-700"></i>
                                        @endif
                                    @endfor
                                </div>
                            </td>

                            {{-- Status --}}
                            <td class="px-3 py-3.5 whitespace-nowrap">
                                @php
                                    $statusColors = [
                                        'waiting'  => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                                        'approved' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                                        'rejected' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
                                    ];
                                @endphp
                                <span class="px-2.5 py-1 text-[10px] font-extrabold rounded-full tracking-wider uppercase {{ $statusColors[$t->status] ?? $statusColors['waiting'] }}">
                                    {{ $t->status }}
                                </span>
                            </td>

                            {{-- Date --}}
                            <td class="px-3 py-3.5 text-slate-500 dark:text-slate-400 text-xs font-semibold whitespace-nowrap tabular-nums">
                                {{ $t->created_at->format('Y-m-d') }}
                            </td>

                            {{-- Actions --}}
                            <td class="pl-3 pr-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.testimonials.show', $t) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-800 px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer whitespace-nowrap">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        <span>Detail</span>
                                    </a>

                                    @if($t->status === 'waiting' || $t->status === 'rejected')
                                        <form action="{{ route('admin.testimonials.approve', $t) }}" method="POST" class="inline-block">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/20 dark:hover:bg-emerald-950/40 px-3 py-1.5 text-xs font-bold text-emerald-600 dark:text-emerald-400 transition cursor-pointer whitespace-nowrap">
                                                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                                <span>Approve</span>
                                            </button>
                                        </form>
                                    @endif

                                    @if($t->status === 'waiting' || $t->status === 'approved')
                                        <button type="button" @click="confirmReject({{ json_encode($t) }})" class="inline-flex items-center gap-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/20 dark:hover:bg-rose-950/40 px-3 py-1.5 text-xs font-bold text-rose-600 dark:text-rose-400 transition cursor-pointer whitespace-nowrap">
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            <span>Reject</span>
                                        </button>
                                    @endif

                                    <form action="{{ route('admin.testimonials.destroy', $t) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus testimoni ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center justify-center p-2 rounded-xl bg-slate-50 hover:bg-rose-50 dark:bg-slate-800 text-slate-400 hover:text-rose-600 transition cursor-pointer" title="Hapus">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">Tidak ada testimoni terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    <div class="mt-6">
        {{ $testimonials->links() }}
    </div>

    {{-- Reject Modal --}}
    <div x-show="showRejectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div x-show="showRejectModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showRejectModal = false"></div>
        
        <div x-show="showRejectModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="w-full max-w-md transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl transition-all z-50">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                <h3 class="!text-sm !font-extrabold text-slate-900 dark:text-white uppercase tracking-wider !mb-0">Reject Testimonial</h3>
                <button @click="showRejectModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            
            <form :action="rejectActionUrl" method="POST">
                @csrf
                <div class="p-6 space-y-4">
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Anda akan menolak testimoni dari <strong x-text="clientName"></strong>. Berikan alasan penolakan atau catatan internal di bawah ini.
                    </p>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Catatan Admin / Alasan</label>
                        <textarea name="admin_notes" placeholder="Tulis alasan penolakan (misal: spam, bahasa kurang pantas)..." rows="3" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-2.5 text-xs font-semibold outline-none focus:border-rose-500 text-slate-800 dark:text-slate-100"></textarea>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50/50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <button type="button" @click="showRejectModal = false" class="inline-flex items-center px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 transition cursor-pointer">Batal</button>
                    <button type="submit" class="inline-flex items-center px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">Reject Testimoni</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
