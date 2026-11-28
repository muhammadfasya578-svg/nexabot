@extends('dashboard.layout')

@section('title', 'Otomatisasi Bisnis')
@section('page_title', 'Otomatisasi')

@section('content')
    <div class="space-y-8 animate-fadeIn text-slate-800" x-data="{ 
        selectedTemplate: null,
        showAllTemplates: false,
        templates: [
            {
                id: 'pelanggan_baru',
                title: 'Pelanggan Baru',
                description: 'Sambut pelanggan baru yang menghubungi Anda pertama kali.',
                icon: 'user-plus',
                preview: [
                    { title: 'JIKA TERJADI', desc: 'Ada pelanggan baru menghubungi pertama kali' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim pesan sambutan selamat datang' },
                    { title: 'MAKA LAKUKAN', desc: 'Tambahkan label pelanggan: Prospek Baru' }
                ]
            },
            {
                id: 'ppdb_sekolah',
                title: 'PPDB Sekolah',
                description: 'Kelola pendaftaran siswa baru secara otomatis via WhatsApp.',
                icon: 'graduation-cap',
                preview: [
                    { title: 'JIKA TERJADI', desc: 'Pelanggan mengirim pesan WhatsApp' },
                    { title: 'DAN MEMENUHI SYARAT', desc: 'Pesan mengandung kata: daftar, ppdb, sekolah' },
                    { title: 'MAKA LAKUKAN', desc: 'Simpan ke Data Tersimpan: Pendaftaran Siswa' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim formulir pendaftaran & tata cara' }
                ]
            },
            {
                id: 'reminder_pembayaran',
                title: 'Reminder Pembayaran',
                description: 'Kirim tagihan atau pengingat transaksi ke pelanggan.',
                icon: 'credit-card',
                preview: [
                    { title: 'JIKA TERJADI', desc: 'Pelanggan mengirim pesan WhatsApp' },
                    { title: 'DAN MEMENUHI SYARAT', desc: 'Pesan mengandung kata: bayar, tagihan, transfer' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim info rekening & jumlah pembayaran' }
                ]
            },
            {
                id: 'aktivasi_paket',
                title: 'Aktivasi Paket Otomatis',
                description: 'Konfirmasi dan aktifkan pesanan digital pelanggan.',
                icon: 'package',
                preview: [
                    { title: 'JIKA TERJADI', desc: 'Pelanggan mengirim pesan WhatsApp' },
                    { title: 'DAN MEMENUHI SYARAT', desc: 'Pesan mengandung kata: aktifkan, lisensi, paket' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim pesan proses aktivasi' },
                    { title: 'MAKA LAKUKAN', desc: 'Simpan ke Data Tersimpan: Log Aktivasi' }
                ]
            },
            {
                id: 'pesanan_masuk',
                title: 'Pesanan Masuk',
                description: 'Mengumpulkan pesanan dari WhatsApp otomatis, generate nomor order, simpan data, kirim pesan terima kasih & notifikasi admin.',
                icon: 'shopping-cart',
                preview: [
                    { title: 'JIKA TERJADI', desc: 'Pelanggan mengirim: pesan sekarang, order, beli, halo, hi, permisi' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim formulir data pesanan' },
                    { title: 'MAKA LAKUKAN', desc: 'Tunggu balasan formulir dari pelanggan' },
                    { title: 'MAKA LAKUKAN', desc: 'Simpan data pesanan (dengan no. order & status)' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim konfirmasi terima kasih & nomor order' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim notifikasi ke admin' }
                ]
            },
            {
                id: 'tidak_membalas',
                title: 'Pelanggan Tidak Membalas',
                description: 'Kirim pesan tindak lanjut jika pelanggan menggantung chat.',
                icon: 'message-square-off',
                preview: [
                    { title: 'JIKA TERJADI', desc: 'Ada pelanggan baru menghubungi pertama kali' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim pesan sambutan' },
                    { title: 'MAKA LAKUKAN', desc: 'Tunggu selama 24 jam (86400 detik)' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim pesan: Apakah masih ada yang bisa dibantu?' }
                ]
            },
            {
                id: 'kirim_pendaftaran',
                title: 'Kirim Data Pendaftaran',
                description: 'Teruskan formulir pendaftaran ke admin internal.',
                icon: 'send',
                preview: [
                    { title: 'JIKA TERJADI', desc: 'Pelanggan mengirim pesan WhatsApp' },
                    { title: 'DAN MEMENUHI SYARAT', desc: 'Pesan mengandung kata: daftar' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim Data ke Aplikasi Lain (Webhook)' }
                ]
            },
            {
                id: 'lead_properti',
                title: 'Lead Properti',
                description: 'Saring peminat hunian properti/kavling perumahan.',
                icon: 'home',
                preview: [
                    { title: 'JIKA TERJADI', desc: 'Pelanggan mengirim pesan WhatsApp' },
                    { title: 'DAN MEMENUHI SYARAT', desc: 'Pesan mengandung kata: rumah, tipe, kavling' },
                    { title: 'MAKA LAKUKAN', desc: 'Tambahkan label pelanggan: Prospek Properti' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim brosur PDF & jadwal survei lokasi' }
                ]
            },
            {
                id: 'lead_travel',
                title: 'Lead Travel',
                description: 'Kelola peminat tur wisata, travel, atau umroh.',
                icon: 'plane',
                preview: [
                    { title: 'JIKA TERJADI', desc: 'Pelanggan mengirim pesan WhatsApp' },
                    { title: 'DAN MEMENUHI SYARAT', desc: 'Pesan mengandung kata: travel, tour, tiket' },
                    { title: 'MAKA LAKUKAN', desc: 'Kirim info brosur paket liburan' },
                    { title: 'MAKA LAKUKAN', desc: 'Tambahkan label pelanggan: Peminat Travel' }
                ]
            }
        ]
    }">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Otomatisasi Bisnis</h1>
                <p class="text-slate-400 text-xs mt-1 font-medium">Buat aturan otomatis untuk membantu bisnis Anda bekerja
                    tanpa harus dilakukan secara manual.</p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('dashboard.automation.sheets.index') }}"
                    class="inline-flex items-center px-4 py-2.5 bg-white border border-slate-100 text-slate-650 rounded-2xl hover:bg-slate-50 transition font-bold text-xs shadow-sm gap-2">
                    <i data-lucide="database" class="w-4 h-4 text-emerald-500"></i>
                    Data Tersimpan ({{ $mockSheetsCount }})
                </a>
                <a href="{{ route('dashboard.automation.create') }}"
                    class="inline-flex items-center px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl transition shadow-md shadow-emerald-500/10 font-bold text-xs gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Buat Otomatisasi
                </a>
            </div>
        </div>

        <!-- Business Explanation Box -->
        <div
            class="bg-gradient-to-r from-emerald-500 to-teal-600 rounded-3xl p-6 text-white shadow-sm relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-white/10 rounded-full blur-2xl"></div>
            <div class="absolute -left-10 -top-10 w-40 h-40 bg-emerald-400/20 rounded-full blur-2xl"></div>
            <div class="relative z-10 space-y-3">
                <div class="flex items-center gap-2">
                    <i data-lucide="help-circle" class="w-5 h-5"></i>
                    <h3 class="text-xs font-bold tracking-wider uppercase">Apa itu Otomatisasi?</h3>
                </div>
                <p class="text-white/95 text-xs font-medium max-w-2xl leading-relaxed">
                    Otomatisasi membantu sistem bekerja sendiri tanpa perlu Anda melakukan tugas yang sama berulang kali.
                    Dengan membuat aturan sederhana, Anda bisa membiarkan NexaBot menangani pelanggan secara instan.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 text-white/90 text-xs">
                    <div class="flex items-start gap-2">
                        <span class="text-emerald-200">✓</span>
                        <span><strong>Follow Up Otomatis:</strong> Mengirim pengingat atau kelanjutan pesan secara
                            otomatis.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="text-emerald-200">✓</span>
                        <span><strong>Simpan Data Otomatis:</strong> Mencatat info pendaftaran/pesanan langsung ke Data
                            Tersimpan.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="text-emerald-200">✓</span>
                        <span><strong>Kirim Pesan Setelah Bayar:</strong> Kirim konfirmasi instan setelah pembayaran
                            diterima.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="text-emerald-200">✓</span>
                        <span><strong>Kategori Pelanggan Otomatis:</strong> Mengelompokkan pelanggan dengan Label secara
                            otomatis.</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Template Cepat Section -->
        <div class="space-y-4">
            <div>
                <h2 class="text-sm font-extrabold text-slate-800">Aturan Siap Pakai (Template Cepat)</h2>
                <p class="text-slate-400 text-[10px] mt-0.5 font-medium">Pilih template di bawah untuk mempercepat pembuatan
                    otomatisasi bisnis Anda.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                <template x-for="tmpl in (showAllTemplates ? templates : templates.slice(0, 4))" :key="tmpl.id">
                    <div @click="selectedTemplate = tmpl"
                        class="bg-white border border-slate-100 hover:border-emerald-200 p-5 rounded-3xl cursor-pointer shadow-sm hover:shadow-md transition duration-200 flex flex-col justify-between space-y-4 group">
                        <div class="space-y-2">
                            <div
                                class="w-10 h-10 bg-slate-50 text-slate-400 group-hover:bg-emerald-50 group-hover:text-emerald-500 rounded-2xl flex items-center justify-center transition shrink-0">
                                <!-- Dynamically loaded custom SVG based on icon name -->
                                <i :data-lucide="tmpl.icon" class="w-5 h-5"></i>
                            </div>
                            <h4 class="text-xs font-bold text-slate-800 group-hover:text-emerald-600 transition"
                                x-text="tmpl.title"></h4>
                            <p class="text-[10px] text-slate-400 font-medium leading-relaxed" x-text="tmpl.description"></p>
                        </div>
                        <span class="text-[9px] font-bold text-emerald-600 flex items-center gap-1">
                            <span>Lihat Alur Aturan</span> &rarr;
                        </span>
                    </div>
                </template>

                {{-- View All Trigger Card --}}
                <template x-if="!showAllTemplates && templates.length > 4">
                    <div @click="showAllTemplates = true; $nextTick(() => { lucide.createIcons(); })"
                        class="bg-slate-50/50 border border-dashed border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/10 p-5 rounded-3xl cursor-pointer flex flex-col items-center justify-center text-center space-y-3 group transition duration-200 min-h-[170px]">
                        <div
                            class="w-10 h-10 bg-white border border-slate-100 text-slate-400 group-hover:bg-emerald-50 group-hover:text-emerald-500 rounded-2xl flex items-center justify-center transition shrink-0 shadow-sm">
                            <i data-lucide="grid" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-slate-700 group-hover:text-emerald-600 transition">Lihat Semua
                            </h4>
                            <p class="text-[10px] text-slate-400 mt-0.5 leading-relaxed font-medium"
                                x-text="'Lihat ' + Math.max(0, templates.length - 4) + ' template lainnya'"></p>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Collapse Button --}}
            <div x-show="showAllTemplates" class="flex justify-end mt-2" style="display: none;">
                <button @click="showAllTemplates = false"
                    class="text-xs font-bold text-slate-400 hover:text-slate-600 flex items-center gap-1 transition">
                    <i data-lucide="chevron-up" class="w-3.5 h-3.5"></i> Sembunyikan Template
                </button>
            </div>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-4">
            <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between h-full gap-3">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider leading-snug pt-0.5">Total Aturan</p>
                    <div class="w-9 h-9 bg-slate-50 text-slate-400 rounded-xl flex items-center justify-center shrink-0">
                        <i data-lucide="settings" class="w-4 h-4"></i>
                    </div>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 tabular-nums">{{ $totalWorkflows }}</p>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between h-full gap-3">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider leading-snug pt-0.5">Aturan Aktif</p>
                    <div class="w-9 h-9 bg-emerald-50 text-emerald-500 rounded-xl flex items-center justify-center shrink-0">
                        <i data-lucide="play" class="w-4 h-4"></i>
                    </div>
                </div>
                <p class="text-2xl font-extrabold text-emerald-500 tabular-nums">{{ $activeWorkflows }}</p>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between h-full gap-3">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider leading-snug pt-0.5">Aturan Nonaktif</p>
                    <div class="w-9 h-9 bg-slate-50 text-slate-400 rounded-xl flex items-center justify-center shrink-0">
                        <i data-lucide="square" class="w-4 h-4"></i>
                    </div>
                </div>
                <p class="text-2xl font-extrabold text-slate-400 tabular-nums">{{ $inactiveWorkflows }}</p>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between h-full gap-3">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider leading-snug pt-0.5">Eksekusi Hari Ini</p>
                    <div class="w-9 h-9 bg-blue-50 text-blue-500 rounded-xl flex items-center justify-center shrink-0">
                        <i data-lucide="activity" class="w-4 h-4"></i>
                    </div>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 tabular-nums">{{ $executedToday }}</p>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between h-full gap-3">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider leading-snug pt-0.5">Eksekusi Bulan Ini</p>
                    <div class="w-9 h-9 bg-purple-50 text-purple-500 rounded-xl flex items-center justify-center shrink-0">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                    </div>
                </div>
                <p class="text-2xl font-extrabold text-slate-800 tabular-nums">{{ $executedThisMonth }}</p>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm flex flex-col justify-between h-full gap-3">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider leading-snug pt-0.5">Error Aturan</p>
                    <div class="w-9 h-9 bg-rose-50 text-rose-500 rounded-xl flex items-center justify-center shrink-0">
                        <i data-lucide="alert-circle" class="w-4 h-4"></i>
                    </div>
                </div>
                <p class="text-2xl font-extrabold text-rose-500 tabular-nums">{{ $failedExecutions }}</p>
            </div>
        </div>

        <!-- Workflows Table -->
        <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-50 flex justify-between items-center bg-slate-50/20">
                <h2 class="text-sm font-extrabold text-slate-800">Daftar Aturan Otomatis</h2>
            </div>

            @if($workflows->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead
                            class="bg-slate-50/50 text-slate-400 font-bold border-b border-slate-50 text-left uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-4">Nama Aturan</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Total Eksekusi</th>
                                <th class="px-6 py-4">Dibuat Pada</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($workflows as $workflow)
                                <tr class="hover:bg-slate-50/30 transition duration-150">
                                    <td class="px-6 py-4">
                                        <div class="font-extrabold text-slate-800 text-sm">{{ $workflow->name }}</div>
                                        <div class="text-slate-400 text-xs mt-0.5">
                                            {{ Str::limit($workflow->description ?: 'Tidak ada deskripsi', 60) }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold border 
                                                    {{ $workflow->status === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-slate-50 text-slate-500 border-slate-200' }}">
                                            <span
                                                class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $workflow->status === 'active' ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ $workflow->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-slate-700">
                                        {{ $workflow->executions_count }} kali
                                    </td>
                                    <td class="px-6 py-4 text-slate-400 font-medium">
                                        {{ $workflow->created_at->format('d M Y H:i') }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-3">
                                            <!-- Toggle Status -->
                                            <form action="{{ route('dashboard.automation.toggle', $workflow->id) }}" method="POST"
                                                class="inline">
                                                @csrf
                                                <button type="submit"
                                                    class="text-[10px] px-2.5 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-650 rounded-xl font-bold transition">
                                                    {{ $workflow->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>

                                            <!-- Builder -->
                                            <a href="{{ route('dashboard.automation.builder', $workflow->id) }}"
                                                class="text-emerald-600 hover:text-emerald-700 font-bold flex items-center gap-1">
                                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                                <span>Atur Aturan</span>
                                            </a>

                                            <!-- Logs -->
                                            <a href="{{ route('dashboard.automation.logs', $workflow->id) }}"
                                                class="text-blue-650 hover:text-blue-700 font-bold flex items-center gap-1">
                                                <i data-lucide="history" class="w-3.5 h-3.5"></i>
                                                <span>Logs</span>
                                            </a>

                                            <!-- Duplicate -->
                                            <form action="{{ route('dashboard.automation.duplicate', $workflow->id) }}"
                                                method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="text-slate-400 hover:text-slate-650 transition"
                                                    title="Duplikasi">
                                                    <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>

                                            <!-- Delete -->
                                            <form action="{{ route('dashboard.automation.destroy', $workflow->id) }}" method="POST"
                                                class="inline"
                                                onsubmit="return confirm('Hapus aturan otomatis ini secara permanen?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-slate-400 hover:text-rose-600 transition"
                                                    title="Hapus">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @if($workflows->hasPages())
                    <div class="px-6 py-4 border-t border-slate-50">
                        {{ $workflows->links() }}
                    </div>
                @endif
            @else
                <!-- Empty State -->
                <div class="px-6 py-16 text-center">
                    <div
                        class="w-14 h-14 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-slate-100">
                        <i data-lucide="sparkles" class="w-7 h-7 text-emerald-500 animate-pulse"></i>
                    </div>
                    <h3 class="text-base font-extrabold text-slate-800 mb-1">Belum Ada Otomatisasi</h3>
                    <p class="text-slate-400 text-xs mb-6 max-w-sm mx-auto font-medium">Buat aturan otomatis pertama Anda untuk
                        membantu bisnis berjalan lebih efisien.</p>
                    <div class="flex items-center justify-center gap-3">
                        <a href="{{ route('dashboard.automation.create') }}"
                            class="inline-flex items-center px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl transition font-bold text-xs shadow-md shadow-emerald-500/10 gap-1.5">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>Buat Otomatisasi</span>
                        </a>
                        <button type="button"
                            @click="document.querySelector('.grid-cols-5').scrollIntoView({ behavior: 'smooth' })"
                            class="inline-flex items-center px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-2xl transition font-bold text-xs gap-1.5">
                            <i data-lucide="layout-template" class="w-4 h-4"></i>
                            <span>Gunakan Template</span>
                        </button>
                    </div>
                </div>
            @endif
        </div>

        <!-- Recent Runs Activity -->
        <div class="bg-white border border-slate-100 rounded-3xl shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-50 bg-slate-50/20">
                <h2 class="text-sm font-extrabold text-slate-800">Aktivitas Eksekusi Berjalan (Live)</h2>
            </div>

            @if($recentActivity->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead
                            class="bg-slate-50/50 text-slate-400 font-bold border-b border-slate-50 text-left uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-4">ID Eksekusi</th>
                                <th class="px-6 py-4">Alur Otomatis</th>
                                <th class="px-6 py-4">Status Eksekusi</th>
                                <th class="px-6 py-4">Durasi</th>
                                <th class="px-6 py-4">Waktu Jalan</th>
                                <th class="px-6 py-4 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($recentActivity as $run)
                                <tr class="hover:bg-slate-50/30 transition duration-150">
                                    <td class="px-6 py-4 font-mono text-slate-400">
                                        #{{ str_pad($run->id, 6, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td class="px-6 py-4 font-extrabold text-slate-800">
                                        {{ $run->automation->name }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center text-[10px] font-bold 
                                                    @if($run->status === 'completed') text-emerald-600
                                                    @elseif($run->status === 'running') text-amber-600
                                                    @else text-rose-600
                                                    @endif">
                                            <span class="w-1.5 h-1.5 rounded-full mr-1.5 
                                                        @if($run->status === 'completed') bg-emerald-500
                                                        @elseif($run->status === 'running') bg-amber-500
                                                        @else bg-rose-500
                                                        @endif"></span>
                                            {{ $run->status === 'completed' ? 'Sukses' : ($run->status === 'running' ? 'Berjalan' : 'Gagal') }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 font-bold">
                                        {{ $run->execution_time }} ms
                                    </td>
                                    <td class="px-6 py-4 text-slate-400 font-medium">
                                        {{ $run->created_at->diffForHumans() }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('dashboard.automation.execution-details', $run->id) }}"
                                            class="text-emerald-600 hover:text-emerald-700 font-bold inline-flex items-center gap-1">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            <span>Detail</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-12 text-center text-slate-400 font-medium">
                    Belum ada eksekusi alur otomatis. Pemicu otomatisasi akan memantau eksekusi di sini secara real-time.
                </div>
            @endif
        </div>

        <!-- Template Preview Modal -->
        <div x-show="selectedTemplate"
            class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
            style="display: none;" x-transition>
            <div class="bg-white border border-slate-100 rounded-3xl w-full max-w-md p-6 shadow-xl relative animate-fadeIn"
                @click.away="selectedTemplate = null">
                <button @click="selectedTemplate = null"
                    class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>

                <div class="space-y-6">
                    <div>
                        <span
                            class="text-[9px] font-extrabold text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full uppercase tracking-wider">Pratinjau
                            Alur</span>
                        <h3 class="text-sm font-extrabold text-slate-800 mt-2"
                            x-text="selectedTemplate ? selectedTemplate.title : ''"></h3>
                        <p class="text-[10px] text-slate-400 font-medium mt-1 leading-relaxed"
                            x-text="selectedTemplate ? selectedTemplate.description : ''"></p>
                    </div>

                    <div class="bg-slate-50 rounded-2xl p-5 space-y-4">
                        <template x-if="selectedTemplate">
                            <template x-for="(step, index) in selectedTemplate.preview" :key="index">
                                <div class="flex flex-col items-center">
                                    <div class="w-full text-center">
                                        <span class="block text-[8px] font-bold text-slate-400 uppercase tracking-widest"
                                            x-text="step.title"></span>
                                        <span class="block text-xs font-bold text-slate-700 mt-0.5"
                                            x-text="step.desc"></span>
                                    </div>
                                    <template x-if="index < selectedTemplate.preview.length - 1">
                                        <div class="my-2.5 text-slate-300 font-bold">&darr;</div>
                                    </template>
                                </div>
                            </template>
                        </template>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="button" @click="selectedTemplate = null"
                            class="flex-1 py-2.5 border border-slate-200 hover:bg-slate-50 text-slate-500 rounded-2xl text-xs font-bold transition">
                            Batal
                        </button>
                        <a :href="'{{ route('dashboard.automation.create') }}?template=' + (selectedTemplate ? selectedTemplate.id : '')"
                            class="flex-1 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl text-xs font-bold transition text-center shadow-md shadow-emerald-500/10">
                            Gunakan Template
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            // Alpine logic already handled inline or by main script, we just trigger Lucide
        });
    </script>
@endsection