@extends('dashboard.layout')

@section('title', 'Data Tersimpan')
@section('page_title', 'Data Tersimpan')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-6xl mx-auto">
        <!-- Breadcrumbs -->
        <nav class="flex text-[10px] font-bold text-slate-400 mb-6 gap-1.5 uppercase tracking-wider">
            <a href="{{ route('dashboard') }}" class="hover:text-slate-800 transition">Dashboard</a>
            <span class="text-slate-300">/</span>
            <a href="{{ route('dashboard.automation.index') }}" class="hover:text-slate-800 transition">Otomasi</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-800">Data Tersimpan</span>
        </nav>

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8 gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mb-2">Penyimpanan Data</h1>
                <p class="text-slate-500 text-sm">
                    Pusat penyimpanan informasi kontak, pendaftaran, pesanan, dan prospek yang terkumpul secara otomatis dari chatbot WhatsApp Anda.
                </p>
            </div>
            <div class="mt-4 md:mt-0">
                <a href="{{ route('dashboard.automation.index') }}" class="inline-flex items-center px-4.5 py-2.5 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 hover:text-slate-950 transition font-bold text-xs shadow-sm gap-2">
                    <i data-lucide="arrow-left" class="w-4 h-4 text-green-600"></i>
                    Kembali ke Alur Otomasi
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-green-50 border border-green-100 text-green-800 rounded-xl text-sm font-semibold flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4 text-green-600"></i>
                {{ session('success') }}
            </div>
        @endif

        @if($sheets->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($sheets as $sheet)
                    @php
                        $rowCount = count($sheet->data ?? []);
                    @endphp
                    <div class="group relative bg-white border border-slate-100 rounded-2xl p-6 shadow-sm hover:shadow-md hover:border-green-200 transition-all duration-350 flex flex-col justify-between">
                        <!-- Top Row Info -->
                        <div>
                            <div class="flex justify-between items-start mb-4">
                                <div class="w-12 h-12 bg-green-50 border border-green-100/50 rounded-2xl flex items-center justify-center text-green-600 group-hover:bg-green-600 group-hover:text-white transition-all duration-350 shadow-inner">
                                    <i data-lucide="database" class="w-5.5 h-5.5"></i>
                                </div>
                                <span class="px-3 py-1 bg-slate-50 text-slate-600 border border-slate-100 rounded-full text-[11px] font-bold">
                                    {{ $rowCount }} Data
                                </span>
                            </div>
                            
                            <!-- Sheet Name / Stored Data title -->
                            <h3 class="text-lg font-bold text-slate-800 mb-1.5 group-hover:text-green-700 transition">
                                {{ $sheet->name }}
                            </h3>
                            <p class="text-xs text-slate-400 font-medium">
                                Terakhir diperbarui {{ $sheet->updated_at->diffForHumans() }}
                            </p>
                        </div>

                        <!-- Card Action buttons -->
                        <div class="mt-6 pt-5 border-t border-slate-50 flex items-center justify-between gap-3">
                            <a href="{{ route('dashboard.automation.sheets.show', $sheet->id) }}" 
                               class="flex-1 inline-flex items-center justify-center gap-2 px-3 py-2.5 bg-green-50 hover:bg-green-100 text-green-700 rounded-xl font-bold text-xs transition">
                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                <span>Buka Data</span>
                            </a>
                            <form action="{{ route('dashboard.automation.sheets.destroy', $sheet->id) }}" method="POST" 
                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus data \'{{ $sheet->name }}\'? Semua data di dalamnya akan hilang permanen.')"
                                  class="shrink-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl transition" title="Hapus seluruh data">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Pagination -->
            @if($sheets->hasPages())
                <div class="mt-8">
                    {{ $sheets->links() }}
                </div>
            @endif
        @else
            <!-- Beautiful Blank State -->
            <div class="bg-white border border-slate-100 rounded-3xl p-12 text-center shadow-sm max-w-xl mx-auto mt-6">
                <div class="w-20 h-20 bg-slate-50 border border-slate-100 rounded-3xl flex items-center justify-center mx-auto mb-6 text-slate-400">
                    <i data-lucide="database" class="w-10 h-10"></i>
                </div>
                <h3 class="text-xl font-extrabold text-slate-800 mb-2">Belum Ada Data Tersimpan</h3>
                <p class="text-slate-500 text-sm leading-relaxed max-w-md mx-auto mb-8">
                    Data pelanggan, pesanan, atau leads pendaftaran akan otomatis terkumpul di sini saat alur otomasi yang berisi aksi <strong class="text-slate-700">Simpan ke Data</strong> mulai dijalankan.
                </p>
                <a href="{{ route('dashboard.automation.index') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-xl font-bold text-sm shadow-md shadow-green-500/10 transition">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Buat Alur Otomasi Baru</span>
                </a>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
@endsection
