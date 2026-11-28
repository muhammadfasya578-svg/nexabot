@extends('dashboard.layout')

@section('title', 'Kelola Pipeline Lead')
@section('page_title', 'Kelola Pipeline Lead')

@section('content')
<div class="w-full flex flex-col space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex items-center justify-between mb-2">
        <div>
            <nav class="flex text-xs font-bold text-slate-400 mb-1" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 md:space-x-2">
                    <li class="inline-flex items-center">
                        <a href="{{ route('dashboard.leads.index') }}" class="hover:text-slate-600 transition">Leads CRM</a>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <i data-lucide="chevron-right" class="w-3 h-3 mx-1"></i>
                            <span class="text-slate-600">Pengaturan Pipeline</span>
                        </div>
                    </li>
                </ol>
            </nav>
            <h1 class="text-xl font-extrabold text-slate-800">Pengaturan Pipeline & AI Assistant</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kustomisasi tahapan lead Anda sesuai dengan proses bisnis dan optimalkan klasifikasi AI otomatis.</p>
        </div>
        <a href="{{ route('dashboard.leads.index') }}" 
           class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold flex items-center justify-center gap-2 border border-slate-200 shadow-sm transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Kanban
        </a>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 text-xs font-bold flex items-center gap-2.5 shadow-sm animate-fade-in">
            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 text-xs font-bold flex items-center gap-2.5 shadow-sm animate-fade-in">
            <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600 shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT COLUMN: PIPELINE BUILDER (2 cols width on lg) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-850 flex items-center gap-2">
                            <i data-lucide="git-commit" class="w-4 h-4 text-green-600"></i>
                            Struktur Tahapan Pipeline
                        </h2>
                        <p class="text-[10px] text-slate-400 font-bold mt-0.5">Tarik dan lepas (drag-and-drop) kartu untuk mengurutkan tahapan.</p>
                    </div>
                    <button onclick="openAddModal()" 
                            class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 transition shadow-sm">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        Tambah Status
                    </button>
                </div>

                <!-- Sortable Status List -->
                <div id="pipeline-list" class="space-y-3">
                    @foreach($statuses as $status)
                        @php
                            $colorHex = $status->color ?: '#3b82f6';
                        @endphp
                        <div class="pipeline-item group bg-slate-50 hover:bg-white hover:shadow-md border border-slate-200 rounded-2xl p-4 flex items-start justify-between gap-4 transition duration-200 cursor-grab active:cursor-grabbing"
                             draggable="true" 
                             data-id="{{ $status->id }}"
                             ondragstart="handleDragStart(event, this)"
                             ondragover="handleDragOver(event, this)"
                             ondragleave="handleDragLeave(event, this)"
                             ondrop="handleDrop(event, this)"
                             ondragend="handleDragEnd(event, this)">
                            
                            <div class="flex items-start gap-3 flex-1">
                                <!-- Drag Handle -->
                                <div class="mt-1 text-slate-400 group-hover:text-slate-650 transition cursor-grab">
                                    <i data-lucide="grip-vertical" class="w-4 h-4"></i>
                                </div>

                                <!-- Status Info -->
                                <div class="space-y-1.5 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="w-3 h-3 rounded-full border border-black/10 inline-block shadow-sm shrink-0" 
                                              style="background-color: {{ $colorHex }};"></span>
                                        <h3 class="text-xs font-black text-slate-800">{{ $status->name }}</h3>
                                        <span class="text-[9px] font-bold text-slate-400 px-1.5 py-0.5 bg-slate-100 rounded-md">Urutan {{ $status->sort_order }}</span>
                                    </div>
                                    
                                    @if($status->description)
                                        <p class="text-[10px] text-slate-500 font-medium leading-relaxed">{{ $status->description }}</p>
                                    @else
                                        <p class="text-[10px] text-slate-400 italic">Tidak ada deskripsi.</p>
                                    @endif

                                    @if($status->conditions)
                                        <div class="bg-white/60 rounded-xl p-2.5 border border-slate-200 mt-1">
                                            <span class="text-[9px] font-extrabold text-slate-400 uppercase tracking-wider block mb-1">Pemicu Kondisi AI:</span>
                                            <div class="flex flex-wrap gap-1">
                                                @foreach(explode("\n", $status->conditions) as $cond)
                                                    @if(trim($cond))
                                                        <span class="px-2 py-0.5 bg-slate-100 text-slate-600 rounded text-[9px] font-bold border border-slate-200/50">
                                                            {{ trim($cond) }}
                                                        </span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="flex items-center gap-1.5 shrink-0" onclick="event.stopPropagation()">
                                <button onclick="openEditModal({{ json_encode($status) }})" 
                                        class="p-1.5 hover:bg-slate-200 text-slate-500 hover:text-slate-700 rounded-lg transition"
                                        title="Edit Status">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </button>
                                <form action="{{ route('dashboard.leads.pipeline.destroy', $status->id) }}" 
                                      method="POST" 
                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus status ini? Semua lead pada status ini akan dialihkan ke status utama.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="p-1.5 hover:bg-rose-50 text-slate-400 hover:text-rose-600 rounded-lg transition"
                                            title="Hapus Status">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: INDUSTRY TEMPLATES & INSTRUCTIONS -->
        <div class="space-y-6">
            <!-- Apply Industry Template Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <h2 class="text-sm font-extrabold text-slate-850 flex items-center gap-2 mb-1">
                    <i data-lucide="layout-grid" class="w-4 h-4 text-emerald-600"></i>
                    Template Industri
                </h2>
                <p class="text-[10px] text-slate-400 font-bold mb-4">Pilih dan terapkan pipeline template yang paling sesuai dengan model bisnis Anda.</p>

                <form action="{{ route('dashboard.leads.pipeline.template') }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 gap-2.5">
                        <label class="relative border border-green-200 hover:border-green-300 rounded-xl p-3 flex items-start gap-2.5 cursor-pointer transition bg-green-50/60 hover:bg-white">
                            <input type="radio" name="template" value="umum" class="mt-1 accent-green-600" checked>
                            <div class="text-left">
                                <span class="text-xs font-bold text-slate-800 block">Umum / Fleksibel</span>
                                <span class="text-[10px] text-slate-500 font-medium leading-relaxed mt-0.5 block">Masuk Baru → Diproses → Butuh Tindak Lanjut → Selesai → Tidak Lanjut</span>
                            </div>
                        </label>

                        <label class="relative border border-slate-200 hover:border-slate-300 rounded-xl p-3 flex items-start gap-2.5 cursor-pointer transition bg-slate-50/50 hover:bg-white">
                            <input type="radio" name="template" value="toko_online" class="mt-1 accent-green-600">
                            <div class="text-left">
                                <span class="text-xs font-bold text-slate-800 block">Toko Online / Retail</span>
                                <span class="text-[10px] text-slate-500 font-medium leading-relaxed mt-0.5 block">Baru → Prospek → Negosiasi → Selesai → Batal</span>
                            </div>
                        </label>

                        <label class="relative border border-slate-200 hover:border-slate-300 rounded-xl p-3 flex items-start gap-2.5 cursor-pointer transition bg-slate-50/50 hover:bg-white">
                            <input type="radio" name="template" value="ppdb_sekolah" class="mt-1 accent-green-600">
                            <div class="text-left">
                                <span class="text-xs font-bold text-slate-800 block">PPDB / Pendidikan</span>
                                <span class="text-[10px] text-slate-500 font-medium leading-relaxed mt-0.5 block">Pendaftar → Konsultasi → Kirim Berkas → Verifikasi → Diterima</span>
                            </div>
                        </label>

                        <label class="relative border border-slate-200 hover:border-slate-300 rounded-xl p-3 flex items-start gap-2.5 cursor-pointer transition bg-slate-50/50 hover:bg-white">
                            <input type="radio" name="template" value="klinik" class="mt-1 accent-green-600">
                            <div class="text-left">
                                <span class="text-xs font-bold text-slate-800 block">Klinik / Kesehatan</span>
                                <span class="text-[10px] text-slate-500 font-medium leading-relaxed mt-0.5 block">Pasien Baru → Konsultasi → Booking → Datang → Selesai</span>
                            </div>
                        </label>

                        <label class="relative border border-slate-200 hover:border-slate-300 rounded-xl p-3 flex items-start gap-2.5 cursor-pointer transition bg-slate-50/50 hover:bg-white">
                            <input type="radio" name="template" value="properti" class="mt-1 accent-green-600">
                            <div class="text-left">
                                <span class="text-xs font-bold text-slate-800 block">Properti / Real Estate</span>
                                <span class="text-[10px] text-slate-500 font-medium leading-relaxed mt-0.5 block">Leads → Survei Lokasi → Booking → KPR → Akad → Batal</span>
                            </div>
                        </label>

                        <label class="relative border border-slate-200 hover:border-slate-300 rounded-xl p-3 flex items-start gap-2.5 cursor-pointer transition bg-slate-50/50 hover:bg-white">
                            <input type="radio" name="template" value="travel" class="mt-1 accent-green-600">
                            <div class="text-left">
                                <span class="text-xs font-bold text-slate-800 block">Tour & Travel</span>
                                <span class="text-[10px] text-slate-500 font-medium leading-relaxed mt-0.5 block">Tanya Paket → Penawaran → DP → Pelunasan → Selesai</span>
                            </div>
                        </label>

                        <label class="relative border border-slate-200 hover:border-slate-300 rounded-xl p-3 flex items-start gap-2.5 cursor-pointer transition bg-slate-50/50 hover:bg-white">
                            <input type="radio" name="template" value="agency" class="mt-1 accent-green-600">
                            <div class="text-left">
                                <span class="text-xs font-bold text-slate-800 block">Agency / Jasa Proyek</span>
                                <span class="text-[10px] text-slate-500 font-medium leading-relaxed mt-0.5 block">Lead → Discovery → Proposal → Kickoff → Selesai</span>
                            </div>
                        </label>
                    </div>

                    <button type="submit" 
                            class="w-full mt-2 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition shadow-sm"
                            onclick="return confirm('Menerapkan template baru akan menghapus tahapan pipeline Anda saat ini dan memindahkan lead yang ada ke tahapan template baru secara otomatis. Lanjutkan?')">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        Terapkan Template Terpilih
                    </button>
                </form>
            </div>

            <!-- AI Lead Assistant Hero Card -->
            <div style="background: linear-gradient(135deg, #10b981 0%, #059669 35%, #047857 70%, #064e3b 100%); border-radius: 1rem; padding: 1.5rem; position: relative; overflow: hidden; box-shadow: 0 20px 40px rgba(16,185,129,0.2);">
                <!-- Decorative blobs -->
                <div style="position:absolute; top:-30px; right:-30px; width:120px; height:120px; background:rgba(255,255,255,0.08); border-radius:50%; pointer-events:none;"></div>
                <div style="position:absolute; bottom:-40px; left:-20px; width:100px; height:100px; background:rgba(255,255,255,0.06); border-radius:50%; pointer-events:none;"></div>

                <!-- Badge -->
                <div style="display:inline-flex; align-items:center; gap:5px; background:rgba(255,255,255,0.18); border:1px solid rgba(255,255,255,0.25); border-radius:999px; padding:3px 10px; margin-bottom:12px; position:relative; z-index:1;">
                    <i data-lucide="sparkles" style="width:10px; height:10px; color:#fff;"></i>
                    <span style="font-size:9px; font-weight:800; color:#fff; letter-spacing:0.08em; text-transform:uppercase;">AI Sales Assistant</span>
                </div>

                <!-- Title -->
                <h2 style="font-size:1.1rem; font-weight:800; color:#fff; margin:0 0 8px 0; position:relative; z-index:1; line-height:1.2;">AI Lead Assistant</h2>

                <!-- Description -->
                <p style="font-size:11px; color:rgba(255,255,255,0.92); font-weight:500; line-height:1.6; margin:0 0 18px 0; position:relative; z-index:1;">
                    Ubah CRM Anda menjadi mesin penjualan pintar. AI akan menganalisis percakapan WhatsApp pelanggan Anda secara otomatis dan memberikan rekomendasi status secara real-time.
                </p>

                <!-- Divider -->
                <div style="height:1px; background:rgba(255,255,255,0.15); margin-bottom:16px; position:relative; z-index:1;"></div>

                <!-- Steps -->
                <div style="display:flex; flex-direction:column; gap:12px; position:relative; z-index:1;">
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span style="min-width:20px; height:20px; background:rgba(255,255,255,0.2); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:9px; font-weight:800; color:#fff; flex-shrink:0;">1</span>
                        <div>
                            <strong style="font-size:10px; color:#fff; display:block; margin-bottom:2px;">Gunakan Kata Kunci Spesifik</strong>
                            <p style="font-size:10px; color:rgba(255,255,255,0.78); font-weight:400; margin:0; line-height:1.5;">Tuliskan kata kunci pemicu per baris di kolom pemicu status (misal: "tanya ongkir", "harga berapa").</p>
                        </div>
                    </div>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span style="min-width:20px; height:20px; background:rgba(255,255,255,0.2); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:9px; font-weight:800; color:#fff; flex-shrink:0;">2</span>
                        <div>
                            <strong style="font-size:10px; color:#fff; display:block; margin-bottom:2px;">Deskripsi yang Informatif</strong>
                            <p style="font-size:10px; color:rgba(255,255,255,0.78); font-weight:400; margin:0; line-height:1.5;">Tulis deskripsi jelas untuk setiap status agar AI memahami konteks bisnis Anda dengan akurat.</p>
                        </div>
                    </div>
                    <div style="display:flex; gap:10px; align-items:flex-start;">
                        <span style="min-width:20px; height:20px; background:rgba(255,255,255,0.2); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:9px; font-weight:800; color:#fff; flex-shrink:0;">3</span>
                        <div>
                            <strong style="font-size:10px; color:#fff; display:block; margin-bottom:2px;">Transisi Cerdas Otomatis</strong>
                            <p style="font-size:10px; color:rgba(255,255,255,0.78); font-weight:400; margin:0; line-height:1.5;">Rekomendasi AI muncul di Kanban Board. Tekan "Setujui" untuk memindahkan lead seketika.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: ADD STATUS -->
<div id="add-modal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-[9990] hidden items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-md max-h-[90vh] shadow-2xl overflow-hidden border border-slate-100 flex flex-col transform translate-y-4 transition-transform duration-300">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50 shrink-0">
            <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                <i data-lucide="plus-circle" class="w-4 h-4 text-green-600"></i>
                Tambah Status Baru
            </h3>
            <button onclick="closeAddModal()" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="{{ route('dashboard.leads.pipeline.store') }}" method="POST" class="p-6 space-y-4 overflow-y-auto">
            @csrf
            <div>
                <label class="text-[10px] font-bold text-slate-500 block mb-1">Nama Status <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="Misal: Negosiasi"
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:border-green-500 focus:outline-none transition">
            </div>

            <div>
                <label class="text-[10px] font-bold text-slate-500 block mb-1">Warna Label <span class="text-rose-500">*</span></label>
                <div class="flex items-center gap-3">
                    <input type="color" name="color" value="#3b82f6" 
                           class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-white p-1">
                    <span class="text-slate-400 text-[10px] font-bold">Pilih warna untuk membedakan status di Kanban board.</span>
                </div>
            </div>

            <div>
                <label class="text-[10px] font-bold text-slate-500 block mb-1">Deskripsi Status</label>
                <textarea name="description" rows="2" placeholder="Gambarkan tahapan status ini..."
                          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:border-green-500 focus:outline-none transition resize-none"></textarea>
            </div>

            <div>
                <label class="text-[10px] font-bold text-slate-500 block mb-1.5 flex items-center justify-between">
                    <span>Contoh Percakapan / Kata Kunci (AI Training)</span>
                    <span class="text-[9px] text-slate-400 font-bold">(Satu per baris)</span>
                </label>
                <textarea name="conditions" rows="4" placeholder="Contoh:&#10;Tanya harga produk&#10;Mau pesan sekarang&#10;Sudah kirim bukti transfer"
                          class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold leading-relaxed focus:bg-white focus:border-green-500 focus:outline-none transition resize-none"></textarea>
                <span class="text-[10px] text-slate-400 font-medium leading-normal mt-1.5 block">Tuliskan contoh percakapan customer yang mencirikan status ini. AI Pipeline Analyzer akan mempelajari pola ini untuk memberikan rekomendasi.</span>
            </div>

            <div class="pt-2 flex items-center gap-3">
                <button type="button" onclick="closeAddModal()" 
                        class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">
                    Batal
                </button>
                <button type="submit" 
                        class="flex-1 py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-xl text-xs font-bold transition shadow-sm">
                    Simpan Status
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: EDIT STATUS -->
<div id="edit-modal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-[9990] hidden items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-md max-h-[90vh] shadow-2xl overflow-hidden border border-slate-100 flex flex-col transform translate-y-4 transition-transform duration-300">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50 shrink-0">
            <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                <i data-lucide="edit" class="w-4 h-4 text-emerald-600"></i>
                Ubah Status
            </h3>
            <button onclick="closeEditModal()" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="edit-form" method="POST" class="p-6 space-y-4 overflow-y-auto">
            @csrf
            @method('PUT')
            <div>
                <label class="text-[10px] font-bold text-slate-500 block mb-1">Nama Status <span class="text-rose-500">*</span></label>
                <input type="text" name="name" id="edit-input-name" required
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:border-green-500 focus:outline-none transition">
            </div>

            <div>
                <label class="text-[10px] font-bold text-slate-500 block mb-1">Warna Label <span class="text-rose-500">*</span></label>
                <div class="flex items-center gap-3">
                    <input type="color" name="color" id="edit-input-color" 
                           class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-white p-1">
                    <span class="text-slate-400 text-[10px] font-bold">Pilih warna untuk membedakan status di Kanban board.</span>
                </div>
            </div>

            <div>
                <label class="text-[10px] font-bold text-slate-500 block mb-1">Deskripsi Status</label>
                <textarea name="description" id="edit-input-description" rows="2"
                          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:border-green-500 focus:outline-none transition resize-none"></textarea>
            </div>

            <div>
                <label class="text-[10px] font-bold text-slate-500 block mb-1.5 flex items-center justify-between">
                    <span>Contoh Percakapan / Kata Kunci (AI Training)</span>
                    <span class="text-[9px] text-slate-400 font-bold">(Satu per baris)</span>
                </label>
                <textarea name="conditions" id="edit-input-conditions" rows="4"
                          class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold leading-relaxed focus:bg-white focus:border-green-500 focus:outline-none transition resize-none"></textarea>
                <span class="text-[9px] text-slate-400 font-medium leading-normal mt-1 block">Tuliskan contoh percakapan customer yang mencirikan status ini. AI Pipeline Analyzer akan mempelajari pola ini untuk memberikan rekomendasi.</span>
            </div>

            <div class="pt-2 flex items-center gap-3">
                <button type="button" onclick="closeEditModal()" 
                        class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">
                    Batal
                </button>
                <button type="submit" 
                        class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-sm">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Drag and Drop State
    let dragSrcEl = null;

    function handleDragStart(e, el) {
        el.style.opacity = '0.4';
        dragSrcEl = el;
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', el.dataset.id);
    }

    function handleDragOver(e, el) {
        if (e.preventDefault) {
            e.preventDefault();
        }
        if (dragSrcEl && dragSrcEl !== el) {
            el.classList.add('border-emerald-500', 'bg-emerald-50/30', 'scale-[1.01]');
        }
        e.dataTransfer.dropEffect = 'move';
        return false;
    }

    function handleDragLeave(e, el) {
        el.classList.remove('border-emerald-500', 'bg-emerald-50/30', 'scale-[1.01]');
    }

    function handleDrop(e, el) {
        e.preventDefault();
        e.stopPropagation();
        el.classList.remove('border-emerald-500', 'bg-emerald-50/30', 'scale-[1.01]');
        
        if (dragSrcEl && dragSrcEl !== el) {
            // Find both element ids
            const srcId = dragSrcEl.dataset.id;
            const targetId = el.dataset.id;

            // Reorder visually in DOM
            const list = document.getElementById('pipeline-list');
            const items = Array.from(list.children);
            
            const srcIndex = items.indexOf(dragSrcEl);
            const targetIndex = items.indexOf(el);

            if (srcIndex < targetIndex) {
                el.parentNode.insertBefore(dragSrcEl, el.nextElementSibling);
            } else {
                el.parentNode.insertBefore(dragSrcEl, el);
            }

            // Save new order via API
            savePipelineOrder();
        }
        return false;
    }

    function handleDragEnd(e, el) {
        el.style.opacity = '1';
        // Remove active state from all items to be safe
        const items = document.querySelectorAll('.pipeline-item');
        items.forEach(item => {
            item.style.opacity = '1';
            item.classList.remove('border-emerald-500', 'bg-emerald-50/30', 'scale-[1.01]');
        });
    }

    function savePipelineOrder() {
        const list = document.getElementById('pipeline-list');
        const items = Array.from(list.children);
        const orders = items.map(item => parseInt(item.dataset.id));

        fetch("{{ route('dashboard.leads.pipeline.reorder') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            },
            body: JSON.stringify({ orders: orders })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Flash visual success or update UI indicators
                console.log("Pipeline reordered successfully.");
                // Reload window helper to sync new sort numbers
                window.location.reload();
            } else {
                alert("Gagal memperbarui urutan pipeline.");
            }
        })
        .catch(err => {
            console.error("Error saving pipeline order:", err);
        });
    }

    // Modal Control Functions
    function openAddModal() {
        const modal = document.getElementById('add-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            modal.querySelector('.bg-white').classList.remove('translate-y-4');
        }, 50);
    }

    function closeAddModal() {
        const modal = document.getElementById('add-modal');
        modal.querySelector('.bg-white').classList.add('translate-y-4');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 150);
    }

    function openEditModal(status) {
        const modal = document.getElementById('edit-modal');
        const form = document.getElementById('edit-form');
        
        // Set Action Route
        form.action = `/dashboard/leads/pipeline/${status.id}`;

        // Populate fields
        document.getElementById('edit-input-name').value = status.name;
        document.getElementById('edit-input-color').value = status.color || '#3b82f6';
        document.getElementById('edit-input-description').value = status.description || '';
        document.getElementById('edit-input-conditions').value = status.conditions || '';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            modal.querySelector('.bg-white').classList.remove('translate-y-4');
        }, 50);
    }

    // Close Edit Modal
    function closeEditModal() {
        const modal = document.getElementById('edit-modal');
        modal.querySelector('.bg-white').classList.add('translate-y-4');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 150);
    }
</script>

<style>
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-4px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in {
        animation: fadeIn 0.25s ease-out forwards;
    }
</style>
@endsection
