@extends('dashboard.layout')

@section('title', 'Buat Aturan Otomatis Baru')
@section('page_title', 'Otomasi Baru')

@section('content')
@php
    $template = request('template');
    $defaultName = '';
    $defaultDesc = '';
    if ($template === 'pelanggan_baru') {
        $defaultName = 'Sambut Pelanggan Baru';
        $defaultDesc = 'Mengirimkan pesan selamat datang kepada pelanggan baru.';
    } elseif ($template === 'ppdb_sekolah') {
        $defaultName = 'Pendaftaran PPDB Otomatis';
        $defaultDesc = 'Mencatat pendaftaran siswa baru dan memandu prosesnya.';
    } elseif ($template === 'reminder_pembayaran') {
        $defaultName = 'Reminder Transaksi';
        $defaultDesc = 'Mengirim tagihan dan instruksi pembayaran.';
    } elseif ($template === 'aktivasi_paket') {
        $defaultName = 'Aktivasi Layanan Otomatis';
        $defaultDesc = 'Mengonfirmasi pesanan digital pelanggan.';
    } elseif ($template === 'pesanan_masuk') {
        $defaultName = 'Pencatatan Pesanan Masuk';
        $defaultDesc = 'Mencatat detail belanja online pelanggan secara otomatis.';
    } elseif ($template === 'tidak_membalas') {
        $defaultName = 'Follow Up Chat Menggantung';
        $defaultDesc = 'Mengirimkan pesan otomatis jika pelanggan tidak merespons.';
    } elseif ($template === 'kirim_pendaftaran') {
        $defaultName = 'Teruskan Data Pendaftaran';
        $defaultDesc = 'Mengirimkan info data masuk ke sistem internal.';
    } elseif ($template === 'lead_properti') {
        $defaultName = 'Penyaringan Minat Properti';
        $defaultDesc = 'Mengelompokkan dan melayani calon pembeli rumah/kavling.';
    } elseif ($template === 'lead_travel') {
        $defaultName = 'Peminat Paket Travel';
        $defaultDesc = 'Mengirim info tur liburan/wisata secara otomatis.';
    }
@endphp

<div class="space-y-8 animate-fadeIn text-slate-800">
    <div class="max-w-xl mx-auto">
        <!-- Breadcrumbs -->
        <nav class="flex text-[10px] font-bold text-slate-400 mb-6 gap-1.5 uppercase tracking-wider">
            <a href="{{ route('dashboard.automation.index') }}" class="hover:text-slate-800 transition">Otomatisasi</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-800">Aturan Baru</span>
        </nav>

        <div class="bg-white border border-slate-100 rounded-3xl p-8 shadow-sm">
            <h1 class="text-xl font-extrabold text-slate-900 mb-2 tracking-tight">Buat Aturan Otomatis</h1>
            <p class="text-slate-400 text-xs mb-6 font-medium leading-relaxed">Susun aturan otomatis untuk menghemat waktu Anda. Sistem akan memantau pemicu (JIKA TERJADI) dan mengeksekusi tindakan (MAKA LAKUKAN) secara otomatis.</p>

            <form action="{{ route('dashboard.automation.store') }}" method="POST">
                @csrf
                
                @if($template)
                    <input type="hidden" name="template" value="{{ $template }}">
                @endif

                <div class="mb-6">
                    <label for="name" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2.5">Nama Aturan Otomatis</label>
                    <input type="text" name="name" id="name" required placeholder="Contoh: Follow Up Prospek Paket Pro"
                           value="{{ old('name', $defaultName) }}"
                           class="w-full bg-white border border-slate-100 hover:border-slate-200 rounded-2xl px-4 py-3.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 text-xs font-bold transition shadow-sm">
                    @error('name')
                        <p class="text-rose-600 text-[10px] font-bold mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-8">
                    <label for="description" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2.5">Deskripsi / Catatan (Opsional)</label>
                    <textarea name="description" id="description" rows="3" placeholder="Tuliskan tujuan aturan otomatisasi ini..."
                              class="w-full bg-white border border-slate-100 hover:border-slate-200 rounded-2xl px-4 py-3.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 text-xs font-medium leading-relaxed transition shadow-sm">{{ old('description', $defaultDesc) }}</textarea>
                    @error('description')
                        <p class="text-rose-600 text-[10px] font-bold mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-50">
                    <a href="{{ route('dashboard.automation.index') }}" 
                       class="px-5 py-2.5 border border-slate-150 hover:bg-slate-50 text-slate-500 rounded-2xl font-bold text-xs transition duration-200">
                        Batal
                    </a>
                    <button type="submit" 
                            class="px-6 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl font-bold text-xs transition duration-200 shadow-md shadow-emerald-500/10">
                        Buat & Atur Langkah
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
