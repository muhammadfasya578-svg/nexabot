@extends('dashboard.layout')

@section('title', 'Data AI')

@section('content')
<div class="min-h-screen bg-slate-50" x-data="dataAI()" x-init="init()">

    {{-- ══════════════════════════════════
         HEADER
    ══════════════════════════════════ --}}
    <div class="bg-white border-b border-slate-100 sticky top-0 z-30">
        <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-gradient-to-br from-emerald-500 to-green-600 rounded-xl flex items-center justify-center text-white shadow-sm shadow-emerald-500/30 text-lg shrink-0">🧠</div>
                <div>
                    <h1 class="text-lg font-extrabold text-slate-900 leading-tight">Data AI</h1>
                    <p class="text-[11px] text-slate-400 font-medium">{{ $totalEntries }} informasi tersimpan</p>
                </div>
            </div>
            <button @click="openAdd()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-xl transition shadow-sm shadow-emerald-600/20 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                Tambah Informasi
            </button>
        </div>

        <!-- Tabs -->
        <div class="px-6 flex gap-6 border-t border-slate-50 overflow-x-auto">
            <a href="{{ route('dashboard.knowledge-base') }}" 
               class="py-3 text-xs font-bold border-b-2 transition whitespace-nowrap {{ Request::routeIs('dashboard.knowledge-base') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-slate-500 hover:text-slate-900' }}">
                Catatan (Manual Q&A)
            </a>
            
            <a href="{{ route('dashboard.knowledge-base.documents') }}" 
               class="py-3 text-xs font-bold border-b-2 transition flex items-center gap-1.5 whitespace-nowrap {{ Request::routeIs('dashboard.knowledge-base.documents') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-slate-500 hover:text-slate-900' }}">
                Upload Dokumen
                @if(($packageSlug ?? '') === 'basic')
                    <i data-lucide="lock" class="w-3 h-3 text-slate-400"></i>
                @endif
            </a>

            <a href="{{ route('dashboard.knowledge-base.search') }}" 
               class="py-3 text-xs font-bold border-b-2 transition flex items-center gap-1.5 whitespace-nowrap {{ Request::routeIs('dashboard.knowledge-base.search') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-slate-500 hover:text-slate-900' }}">
                Pencarian & Uji Coba AI
                @if(($packageSlug ?? '') === 'basic')
                    <i data-lucide="lock" class="w-3 h-3 text-slate-400"></i>
                @endif
            </a>
        </div>
    </div>

    <div class="px-6 py-6 max-w-5xl mx-auto space-y-5">

        @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-xs font-bold flex items-center gap-2">
            <span>⚠️</span>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        {{-- Usage limits progress bar card --}}
        <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <div class="flex justify-between text-xs font-bold text-slate-700 mb-1.5">
                        <span class="flex items-center gap-1">
                            🧠 Data AI Terpakai
                        </span>
                        <span>{{ $totalEntries }} / {{ $limitData >= 999999 ? 'Tak Terbatas' : $limitData }} Entri</span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2">
                        <div class="bg-emerald-500 h-2 rounded-full transition-all duration-300"
                             style="width: {{ $limitData > 0 ? min(100, ($totalEntries / $limitData) * 100) : 0 }}%">
                        </div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between text-xs font-bold text-slate-700 mb-1.5">
                        <span class="flex items-center gap-1">
                            💾 Penyimpanan Data AI
                        </span>
                        <span>{{ $storageUsedText }} / {{ $limitStorageText }}</span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2">
                        <div class="bg-blue-500 h-2 rounded-full transition-all duration-300"
                             style="width: {{ $limitStorageBytes > 0 ? min(100, ($storageUsedBytes / $limitStorageBytes) * 100) : 0 }}%">
                        </div>
                    </div>
                </div>
            </div>
            
            @if($totalEntries >= $limitData && $packageSlug === 'basic')
                <div class="mt-4 p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800 font-semibold">
                    ⚠️ Anda telah mencapai batas maksimal {{ $limitData }} Data AI. 
                    <a href="{{ route('dashboard.subscription') }}" class="text-emerald-700 underline font-bold ml-1">Upgrade ke Paket Pro</a> untuk menambahkan lebih banyak informasi dan upload dokumen.
                </div>
            @endif
        </div>

        {{-- ══════════════════════════════════
             ONBOARDING CARD (shown if empty)
        ══════════════════════════════════ --}}
        @if($totalEntries === 0)
        <div class="bg-gradient-to-br from-emerald-50 to-green-50 border border-emerald-200 rounded-2xl p-8 text-center shadow-sm">
            <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center mx-auto mb-4 text-3xl shadow-sm border border-emerald-100">🧠</div>
            <h2 class="text-xl font-extrabold text-slate-900 mb-2">Ajarkan AI tentang bisnis Anda</h2>
            <p class="text-sm text-slate-500 max-w-md mx-auto mb-6 leading-relaxed">
                Tambahkan informasi bisnis Anda agar AI bisa menjawab pelanggan dengan lebih akurat.
                Tidak perlu upload file — cukup ketik informasi seperti membuat catatan.
            </p>
            <div class="flex flex-wrap justify-center gap-2 mb-6">
                @foreach(['Jam Operasional','Daftar Harga','Syarat PPDB','FAQ','Profil Perusahaan','Layanan Klinik','Paket Wisata'] as $ex)
                <span class="px-3 py-1.5 bg-white border border-emerald-200 text-emerald-700 text-xs font-bold rounded-full shadow-sm">{{ $ex }}</span>
                @endforeach
            </div>
            <button @click="openAdd()"
                    class="inline-flex items-center gap-2 px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-xl transition shadow-sm shadow-emerald-600/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                Tambah Informasi Pertama
            </button>
        </div>
        @endif

        {{-- ══════════════════════════════════
             SEARCH + FILTER BAR
        ══════════════════════════════════ --}}
        @if($totalEntries > 0)
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <form method="GET" action="{{ route('dashboard.knowledge-base') }}">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari informasi..."
                           class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition shadow-sm"
                           @keydown.enter="$el.closest('form').submit()">
                    @if($filter && $filter !== 'all')
                    <input type="hidden" name="filter" value="{{ $filter }}">
                    @endif
                </form>
            </div>

            {{-- Category Filter --}}
            @if($categories->count() > 0)
            <div class="flex gap-2 flex-wrap">
                <a href="{{ route('dashboard.knowledge-base', ['search' => $search]) }}"
                   class="px-3 py-2 text-xs font-bold rounded-xl transition border {{ $filter === 'all' || !$filter ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:border-emerald-400' }}">
                    Semua
                </a>
                @foreach($categories as $cat)
                <a href="{{ route('dashboard.knowledge-base', ['search' => $search, 'filter' => $cat]) }}"
                   class="px-3 py-2 text-xs font-bold rounded-xl transition border {{ $filter === $cat ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:border-emerald-400' }}">
                    {{ $cat }}
                </a>
                @endforeach
            </div>
            @endif
        </div>
        @endif

        {{-- ══════════════════════════════════
             ENTRIES GRID
        ══════════════════════════════════ --}}
        @if($entries->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" id="entriesGrid">
            @foreach($entries as $entry)
            <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm hover:shadow-md hover:border-emerald-200 transition-all duration-200 group flex flex-col gap-3"
                 id="entry-{{ $entry->id }}">

                {{-- Category Badge --}}
                @if($entry->category)
                <div>
                    <span class="px-2.5 py-1 bg-emerald-50 border border-emerald-100 text-emerald-700 text-[10px] font-bold rounded-full">
                        {{ $entry->category }}
                    </span>
                </div>
                @endif

                {{-- Title --}}
                <h3 class="text-sm font-extrabold text-slate-900 leading-snug group-hover:text-emerald-700 transition-colors line-clamp-2">
                    {{ $entry->title }}
                </h3>

                {{-- Content Preview --}}
                <p class="text-xs text-slate-500 leading-relaxed line-clamp-3 flex-1">
                    {{ \Str::limit($entry->answer, 150) }}
                </p>

                {{-- Footer --}}
                <div class="flex items-center justify-between pt-2 border-t border-slate-50">
                    <span class="text-[10px] text-slate-400 font-medium">
                        {{ $entry->updated_at->diffForHumans() }}
                    </span>
                    <div class="flex items-center gap-1 md:opacity-0 md:group-hover:opacity-100 transition-opacity">
                        <button @click="editEntry({{ $entry->id }})"
                                class="w-7 h-7 flex items-center justify-center bg-slate-100 hover:bg-emerald-100 text-slate-500 hover:text-emerald-700 rounded-lg transition text-xs">
                            ✏️
                        </button>
                        <button @click="deleteEntry({{ $entry->id }}, '{{ addslashes($entry->title) }}')"
                                class="w-7 h-7 flex items-center justify-center bg-slate-100 hover:bg-red-100 text-slate-500 hover:text-red-700 rounded-lg transition text-xs">
                            🗑️
                        </button>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Pagination --}}
        @if($entries->hasPages())
        <div class="mt-4">{{ $entries->links('pagination::tailwind') }}</div>
        @endif

        @elseif($search || ($filter && $filter !== 'all'))
        <div class="text-center py-16 bg-white rounded-2xl border border-slate-100 shadow-sm">
            <div class="text-4xl mb-3">🔍</div>
            <p class="text-slate-600 font-semibold text-sm">Tidak ditemukan untuk "<strong>{{ $search ?: $filter }}</strong>"</p>
            <a href="{{ route('dashboard.knowledge-base') }}" class="inline-block mt-3 text-xs text-emerald-600 font-bold hover:underline">
                Tampilkan semua →
            </a>
        </div>
        @endif

        {{-- ══════════════════════════════════
             TIPS CARD (shown when entries exist)
        ══════════════════════════════════ --}}
        @if($totalEntries > 0)
        <div class="bg-blue-50 border border-blue-100 rounded-2xl p-5 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="text-2xl shrink-0">💡</div>
                <div>
                    <p class="text-sm font-extrabold text-slate-800 mb-1">Cara AI menggunakan Data AI Anda</p>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Setiap kali pelanggan mengirim pesan WhatsApp, AI akan mencari informasi yang relevan dari Data AI ini
                        dan menggunakannya untuk menyusun jawaban yang akurat.
                        Pastikan toggle <strong>"Gunakan Data AI"</strong> sudah diaktifkan di
                        <a href="{{ route('dashboard.ai-settings') }}" class="text-blue-600 font-bold hover:underline">AI Settings → Tab Data AI</a>.
                    </p>
                </div>
            </div>
        </div>
        @endif

    </div>

    {{-- ══════════════════════════════════
         MODAL: TAMBAH / EDIT INFORMASI
    ══════════════════════════════════ --}}
    <div x-show="showModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         @keydown.escape.window="closeModal()">

        {{-- Backdrop --}}
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="closeModal()"></div>

        {{-- Modal Box --}}
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-xl border border-slate-100 flex flex-col overflow-hidden"
             @click.stop>

            {{-- Modal Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-emerald-100 rounded-xl flex items-center justify-center text-emerald-700 text-base" x-text="editingId ? '✏️' : '➕'"></div>
                    <h3 class="font-extrabold text-slate-900 text-base" x-text="editingId ? 'Edit Informasi' : 'Tambah Informasi'"></h3>
                </div>
                <button @click="closeModal()" class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-6 space-y-4 overflow-y-auto">

                {{-- Error Alert --}}
                <div x-show="formError" x-cloak
                     class="p-3 bg-red-50 border border-red-200 rounded-xl text-xs text-red-700 font-semibold flex items-center gap-2">
                    <span>❌</span>
                    <span x-text="formError"></span>
                </div>

                {{-- Title --}}
                <div>
                    <label class="block text-xs font-extrabold text-slate-500 uppercase tracking-wider mb-2">
                        Judul Informasi <span class="text-red-500">*</span>
                    </label>
                    <input type="text" x-model="form.title" placeholder="Contoh: Jam Operasional"
                           maxlength="255"
                           class="w-full px-4 py-3 bg-slate-50 border border-slate-200 hover:border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition">
                    <div class="flex justify-between mt-1">
                        <p class="text-[10px] text-slate-400">Nama ringkas untuk informasi ini</p>
                        <span class="text-[10px] text-slate-400" x-text="form.title.length + '/255'"></span>
                    </div>
                </div>

                {{-- Content --}}
                <div>
                    <label class="block text-xs font-extrabold text-slate-500 uppercase tracking-wider mb-2">
                        Isi Informasi <span class="text-red-500">*</span>
                    </label>
                    <textarea x-model="form.content" rows="7"
                              placeholder="Tuliskan informasi bisnis Anda di sini...&#10;&#10;Contoh:&#10;Toko buka setiap hari dari jam 08.00 sampai 21.00 WIB.&#10;Hari Minggu dan hari libur nasional kami tetap buka."
                              maxlength="10000"
                              class="w-full px-4 py-3 bg-slate-50 border border-slate-200 hover:border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition font-sans leading-relaxed resize-none"></textarea>
                    <div class="flex justify-between mt-1">
                        <p class="text-[10px] text-slate-400">Semakin detail, semakin akurat AI menjawab</p>
                        <span class="text-[10px] text-slate-400" x-text="form.content.length + '/10000'"></span>
                    </div>
                </div>

                {{-- Category --}}
                <div>
                    <label class="block text-xs font-extrabold text-slate-500 uppercase tracking-wider mb-2">
                        Kategori <span class="text-slate-300 font-normal">(opsional)</span>
                    </label>
                    <div class="flex gap-2">
                        <input type="text" x-model="form.category" placeholder="Contoh: Harga, Layanan, Jadwal, FAQ..."
                               maxlength="100" list="categoryList"
                               class="flex-1 px-4 py-2.5 bg-slate-50 border border-slate-200 hover:border-slate-300 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 rounded-xl text-sm text-slate-800 placeholder-slate-400 outline-none transition">
                        <datalist id="categoryList">
                            <template x-for="cat in existingCategories" :key="cat">
                                <option :value="cat"></option>
                            </template>
                        </datalist>
                    </div>
                    {{-- Category Quick Pick --}}
                    <div class="flex flex-wrap gap-1.5 mt-2" x-show="existingCategories.length > 0">
                        <template x-for="cat in existingCategories" :key="cat">
                            <button type="button" @click="form.category = cat"
                                    class="px-2.5 py-1 text-[10px] font-bold rounded-full border transition"
                                    :class="form.category === cat ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-100 text-slate-600 border-slate-200 hover:border-emerald-400'">
                                <span x-text="cat"></span>
                            </button>
                        </template>
                    </div>
                    {{-- Quick suggestions if no categories yet --}}
                    <div class="flex flex-wrap gap-1.5 mt-2" x-show="existingCategories.length === 0">
                        @foreach(['Harga','Layanan','Jadwal','FAQ','Kontak','Produk','Syarat & Ketentuan'] as $sug)
                        <button type="button" @click="form.category = '{{ $sug }}'"
                                class="px-2.5 py-1 text-[10px] font-bold rounded-full border bg-slate-100 text-slate-600 border-slate-200 hover:border-emerald-400 transition">
                            {{ $sug }}
                        </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="px-6 py-4 border-t border-slate-100 shrink-0 flex items-center justify-between gap-3 bg-slate-50/50">
                <button @click="closeModal()" class="px-4 py-2 text-slate-600 font-semibold text-sm hover:text-slate-800 transition">
                    Batal
                </button>
                <button @click="saveEntry()" :disabled="saving"
                        class="inline-flex items-center gap-2 px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:bg-emerald-300 text-white font-bold text-sm rounded-xl transition shadow-sm shadow-emerald-600/20">
                    <span x-show="saving" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span x-text="saving ? 'Menyimpan...' : (editingId ? 'Simpan Perubahan' : 'Simpan Informasi')"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- SUCCESS TOAST --}}
    <div x-show="toast.show" x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed bottom-6 right-6 z-50 flex items-center gap-3 px-5 py-3.5 rounded-xl shadow-lg border text-sm font-semibold"
         :class="toast.type === 'success' ? 'bg-emerald-600 text-white border-emerald-700' : 'bg-red-600 text-white border-red-700'">
        <span x-text="toast.type === 'success' ? '✓' : '✕'"></span>
        <span x-text="toast.message"></span>
    </div>

</div>

<script>
function dataAI() {
    return {
        // Modal state
        showModal: false,
        editingId: null,
        saving: false,
        formError: '',

        // Form fields
        form: {
            title: '',
            content: '',
            category: '',
        },

        // Categories
        existingCategories: @json($categories),

        // Toast
        toast: { show: false, message: '', type: 'success', timer: null },

        init() {
            // Preload categories if not loaded
        },

        openAdd() {
            this.editingId = null;
            this.form = { title: '', content: '', category: '' };
            this.formError = '';
            this.showModal = true;
            this.$nextTick(() => {
                const input = this.$el.querySelector('input[x-model="form.title"]');
                if (input) input.focus();
            });
        },

        async editEntry(id) {
            this.formError = '';
            try {
                const res = await fetch(`/dashboard/knowledge-base/data-ai/${id}`, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const data = await res.json();
                if (res.ok) {
                    this.editingId = id;
                    this.form = {
                        title: data.title,
                        content: data.content,
                        category: data.category || '',
                    };
                    this.showModal = true;
                } else {
                    this.showToast('Gagal memuat data.', 'error');
                }
            } catch (e) {
                this.showToast('Terjadi kesalahan.', 'error');
            }
        },

        async saveEntry() {
            this.formError = '';
            if (!this.form.title.trim()) {
                this.formError = 'Judul wajib diisi.';
                return;
            }
            if (!this.form.content.trim()) {
                this.formError = 'Isi informasi wajib diisi.';
                return;
            }

            this.saving = true;

            try {
                const isEdit = !!this.editingId;
                const url = isEdit
                    ? `/dashboard/knowledge-base/data-ai/${this.editingId}`
                    : `/dashboard/knowledge-base/data-ai`;

                const res = await fetch(url, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify(this.form),
                });

                const data = await res.json();

                if (res.ok && data.status === 'success') {
                    this.closeModal();
                    this.showToast(data.message, 'success');
                    // Reload page to show updated list
                    setTimeout(() => location.reload(), 700);
                } else {
                    this.formError = data.error || data.message || 'Terjadi kesalahan.';
                }
            } catch (e) {
                this.formError = 'Terjadi kesalahan koneksi.';
            } finally {
                this.saving = false;
            }
        },

        async deleteEntry(id, title) {
            if (!confirm(`Hapus "${title}"? Informasi ini tidak akan lagi digunakan AI.`)) return;

            try {
                const res = await fetch(`/dashboard/knowledge-base/data-ai/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    }
                });

                const data = await res.json();
                if (res.ok) {
                    // Remove card from DOM instantly
                    const card = document.getElementById(`entry-${id}`);
                    if (card) {
                        card.style.transition = 'opacity 0.3s, transform 0.3s';
                        card.style.opacity = '0';
                        card.style.transform = 'scale(0.95)';
                        setTimeout(() => { card.remove(); }, 300);
                    }
                    this.showToast(data.message || 'Informasi dihapus.', 'success');
                } else {
                    this.showToast(data.error || 'Gagal menghapus.', 'error');
                }
            } catch (e) {
                this.showToast('Terjadi kesalahan.', 'error');
            }
        },

        closeModal() {
            this.showModal = false;
            this.editingId = null;
            this.formError = '';
        },

        showToast(message, type = 'success') {
            if (this.toast.timer) clearTimeout(this.toast.timer);
            this.toast = { show: true, message, type };
            this.toast.timer = setTimeout(() => { this.toast.show = false; }, 3500);
        },
    };
}
</script>
@endsection
