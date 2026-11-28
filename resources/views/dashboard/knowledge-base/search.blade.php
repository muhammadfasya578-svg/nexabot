@extends('dashboard.layout')

@php
    $packageSlug = Auth::user()->activeSubscription()?->package?->slug ?? 'default';
@endphp

@section('title', 'Uji Coba AI – Knowledge Base')

@section('content')
<div class="min-h-screen bg-slate-50">
    <!-- Header -->
    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm">
        <div class="px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center text-white shadow-sm shadow-blue-500/30 text-lg shrink-0">🧪</div>
                <div>
                    <h1 class="text-lg font-extrabold text-slate-900 leading-tight">Uji Coba AI</h1>
                    <p class="text-[11px] text-slate-400 font-medium">Validasi akurasi Knowledge Base terhadap pertanyaan pelanggan</p>
                </div>
            </div>
            <a href="{{ route('dashboard.knowledge-base') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold text-sm transition">
                ← Kembali
            </a>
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
               class="py-3 text-xs font-bold border-b-2 transition flex items-center gap-1.5 whitespace-nowrap {{ Request::routeIs('dashboard.knowledge-base.search') ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-900' }}">
                Pencarian &amp; Uji Coba AI
                @if(($packageSlug ?? '') === 'basic')
                    <i data-lucide="lock" class="w-3 h-3 text-slate-400"></i>
                @endif
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="p-6 max-w-6xl mx-auto">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Left: Test Panel -->
            <div class="lg:col-span-2 space-y-6">

                <!-- === Test AI Response === -->
                <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center gap-2 mb-4">
                        <div class="w-8 h-8 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center text-base">🤖</div>
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900">Tes Respons AI</h3>
                            <p class="text-[11px] text-slate-400">Lihat bagaimana AI menjawab menggunakan Knowledge Base Anda</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <textarea id="message" name="message" rows="3"
                            placeholder="Contoh: Berapa harga paket Business? Apa produk unggulan Anda?"
                            maxlength="2000"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500/20 text-sm text-slate-800 placeholder-slate-400 resize-none transition"></textarea>
                        <div class="flex items-center justify-between">
                            <p class="text-[10px] text-slate-400"><span id="msgCharCount">0</span>/2000</p>
                            <button id="testBtn" onclick="submitTest()"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl transition shadow-sm shadow-blue-600/20">
                                <span id="testBtnIcon">🧪</span>
                                <span id="testBtnLabel">Tes Respons AI</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- === AI Response Result (hidden until reply) === -->
                <div id="aiResultBox" class="hidden">
                    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                        <!-- Response Header -->
                        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="text-base">✅</span>
                                <span class="text-sm font-extrabold text-slate-900">Respons AI</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="flex items-center gap-1.5 text-[11px] text-slate-500 font-semibold">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400 inline-block"></span>
                                    <span id="sourcesCountBadge">0 sumber</span>
                                </div>
                                <div id="relevanceBadge" class="hidden px-2.5 py-0.5 bg-green-50 border border-green-200 text-green-700 text-[10px] font-extrabold rounded-full">
                                    Relevansi: <span id="relevancePct">0%</span>
                                </div>
                            </div>
                        </div>
                        <!-- Response Body -->
                        <div class="px-6 py-5">
                            <p id="aiResponseText" class="text-sm text-slate-900 leading-relaxed whitespace-pre-line"></p>
                        </div>
                        <!-- Sources Used -->
                        <div id="sourcesSection" class="hidden px-6 pb-5">
                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider mb-2">Sumber Data Digunakan</p>
                            <div id="sourcesList" class="space-y-2"></div>
                        </div>
                    </div>
                </div>

                <!-- === Cari dari Dokumen (raw search) === -->
                <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center gap-2 mb-4">
                        <div class="w-8 h-8 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center text-base">🔍</div>
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900">Cari dari Knowledge Base</h3>
                            <p class="text-[11px] text-slate-400">Temukan potongan informasi relevan secara langsung tanpa AI</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <textarea id="query" name="query" rows="2"
                            placeholder="Cari informasi dalam Knowledge Base..."
                            maxlength="500"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm text-slate-800 placeholder-slate-400 resize-none transition"></textarea>
                        <div class="flex items-center justify-between">
                            <p class="text-[10px] text-slate-400"><span id="queryCharCount">0</span>/500</p>
                            <button onclick="submitSearch()"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-xl transition shadow-sm shadow-emerald-600/20">
                                🔍 Cari Data
                            </button>
                        </div>
                    </div>

                    <!-- Search Results -->
                    <div id="searchResults" class="hidden mt-5 space-y-3">
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Hasil Pencarian <span id="searchTotal" class="text-slate-600 normal-case font-bold"></span></p>
                        <div id="searchResultsList" class="space-y-3"></div>
                    </div>
                </div>

            </div>

            <!-- Right: Sidebar -->
            <div class="lg:col-span-1 space-y-4">

                <!-- Quick Examples -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
                    <h4 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-3">💡 Contoh Pertanyaan</h4>
                    <div class="space-y-1.5">
                        <button onclick="setQuery('Berapa harga produk Anda?')"
                                class="w-full text-left p-2.5 text-xs text-slate-700 hover:bg-slate-50 rounded-lg border border-transparent hover:border-slate-200 transition flex items-center gap-2">
                            <span class="text-base shrink-0">💰</span> Harga produk
                        </button>
                        <button onclick="setQuery('Apa saja layanan yang tersedia?')"
                                class="w-full text-left p-2.5 text-xs text-slate-700 hover:bg-slate-50 rounded-lg border border-transparent hover:border-slate-200 transition flex items-center gap-2">
                            <span class="text-base shrink-0">📦</span> Layanan tersedia
                        </button>
                        <button onclick="setQuery('Bagaimana cara menghubungi customer service?')"
                                class="w-full text-left p-2.5 text-xs text-slate-700 hover:bg-slate-50 rounded-lg border border-transparent hover:border-slate-200 transition flex items-center gap-2">
                            <span class="text-base shrink-0">📞</span> Kontak CS
                        </button>
                        <button onclick="setQuery('Jam operasional bisnis')"
                                class="w-full text-left p-2.5 text-xs text-slate-700 hover:bg-slate-50 rounded-lg border border-transparent hover:border-slate-200 transition flex items-center gap-2">
                            <span class="text-base shrink-0">🕒</span> Jam operasional
                        </button>
                        <button onclick="setQuery('Apa kebijakan refund atau pengembalian?')"
                                class="w-full text-left p-2.5 text-xs text-slate-700 hover:bg-slate-50 rounded-lg border border-transparent hover:border-slate-200 transition flex items-center gap-2">
                            <span class="text-base shrink-0">📋</span> Kebijakan refund
                        </button>
                        <button onclick="setQuery('Dimana alamat toko atau kantor Anda?')"
                                class="w-full text-left p-2.5 text-xs text-slate-700 hover:bg-slate-50 rounded-lg border border-transparent hover:border-slate-200 transition flex items-center gap-2">
                            <span class="text-base shrink-0">📍</span> Alamat
                        </button>
                    </div>
                </div>

                <!-- Knowledge Stats -->
                <div class="bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-100 rounded-2xl p-5 shadow-sm">
                    <h4 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-3">📊 Statistik Knowledge Base</h4>
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-slate-600">📄 Total Dokumen</span>
                            <span class="text-xs font-extrabold text-slate-900">{{ $knowledgeBase->total_documents }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-slate-600">📑 Total Chunks</span>
                            <span class="text-xs font-extrabold text-slate-900">{{ $knowledgeBase->total_chunks }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-slate-600">❓ FAQ Entries</span>
                            <span class="text-xs font-extrabold text-slate-900">{{ $knowledgeBase->sources()->where('category', 'like', 'FAQ')->orWhere('type', 'faq')->count() }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-slate-600">✏️ Manual Entries</span>
                            <span class="text-xs font-extrabold text-slate-900">{{ $knowledgeBase->sources()->where('type', 'manual')->count() }}</span>
                        </div>
                    </div>
                </div>

                <!-- How It Works -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
                    <h4 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-3">ℹ️ Cara Kerja</h4>
                    <ol class="space-y-2.5 text-[11px] text-slate-600">
                        <li class="flex gap-2">
                            <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-700 font-extrabold text-[10px] flex items-center justify-center shrink-0">1</span>
                            <span>AI mencari informasi relevan dari Knowledge Base Anda</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-700 font-extrabold text-[10px] flex items-center justify-center shrink-0">2</span>
                            <span>Informasi yang ditemukan dijadikan konteks untuk memformulasikan jawaban</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-700 font-extrabold text-[10px] flex items-center justify-center shrink-0">3</span>
                            <span>AI menjawab berdasarkan data bisnis Anda, bukan pengetahuan umum saja</span>
                        </li>
                    </ol>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// Character counts
document.getElementById('query').addEventListener('input', (e) => {
    document.getElementById('queryCharCount').textContent = e.target.value.length;
});
document.getElementById('message').addEventListener('input', (e) => {
    document.getElementById('msgCharCount').textContent = e.target.value.length;
});

// ─── Test AI Response ────────────────────────────────────────
async function submitTest() {
    const message = document.getElementById('message').value.trim();
    if (!message) { alert('Masukkan pertanyaan terlebih dahulu.'); return; }

    const btn = document.getElementById('testBtn');
    const icon = document.getElementById('testBtnIcon');
    const label = document.getElementById('testBtnLabel');
    btn.disabled = true;
    icon.textContent = '';
    label.textContent = 'Memproses...';

    // Add spinner via inline style
    icon.innerHTML = '<span class="inline-block w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>';

    try {
        const resp = await fetch('{{ route("dashboard.knowledge-base.search.test") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ message })
        });

        const data = await resp.json();

        if (data.status === 'success') {
            displayAIResult(data);
        } else {
            alert('Error: ' + (data.error ?? 'Unknown error'));
        }
    } catch (err) {
        alert('Gagal menghubungi server: ' + err.message);
    } finally {
        btn.disabled = false;
        icon.textContent = '🧪';
        label.textContent = 'Tes Respons AI';
    }
}

function displayAIResult(data) {
    document.getElementById('aiResponseText').textContent = data.response ?? '';

    const sourcesCount = (data.sources ?? []).length;
    document.getElementById('sourcesCountBadge').textContent = sourcesCount + ' sumber';

    // Relevance badge
    const relevanceBadge = document.getElementById('relevanceBadge');
    const relevancePct   = document.getElementById('relevancePct');
    const sourcesUsed    = data.sources_used ?? 0;
    if (sourcesUsed > 0) {
        const pct = Math.min(100, Math.round((sourcesUsed / Math.max(1, sourcesCount)) * 100));
        relevancePct.textContent = pct + '%';
        relevanceBadge.classList.remove('hidden');
    } else {
        relevanceBadge.classList.add('hidden');
    }

    // Sources list
    const sourcesList = document.getElementById('sourcesList');
    const sourcesSection = document.getElementById('sourcesSection');

    if ((data.sources ?? []).length > 0) {
        sourcesList.innerHTML = data.sources.map((src, i) => `
            <div class="flex items-start gap-2.5 p-3 bg-slate-50 rounded-xl border border-slate-100">
                <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-700 text-[10px] font-extrabold flex items-center justify-center shrink-0 mt-0.5">${i + 1}</span>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-700 truncate">📌 ${src}</p>
                </div>
            </div>
        `).join('');
        sourcesSection.classList.remove('hidden');
    } else {
        sourcesSection.classList.add('hidden');
    }

    document.getElementById('aiResultBox').classList.remove('hidden');
    document.getElementById('aiResultBox').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

// ─── Raw Knowledge Search ────────────────────────────────────
async function submitSearch() {
    const query = document.getElementById('query').value.trim();
    if (!query) { alert('Masukkan kata kunci pencarian.'); return; }

    try {
        const resp = await fetch('{{ route("dashboard.knowledge-base.search.query") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ query })
        });

        const data = await resp.json();

        if (data.status === 'success') {
            displaySearchResults(data.results ?? [], data.total ?? 0);
        } else {
            alert('Error: ' + (data.error ?? 'Unknown error'));
        }
    } catch (err) {
        alert('Gagal menghubungi server: ' + err.message);
    }
}

function displaySearchResults(results, total) {
    const box       = document.getElementById('searchResults');
    const list      = document.getElementById('searchResultsList');
    const totalSpan = document.getElementById('searchTotal');

    totalSpan.textContent = `(${total} hasil)`;

    if (results.length === 0) {
        list.innerHTML = `<div class="p-4 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800 font-semibold">⚠️ Tidak ada informasi yang cocok ditemukan di Knowledge Base.</div>`;
    } else {
        list.innerHTML = results.map((r, i) => {
            const relevancePct = r.relevance != null ? Math.round(r.relevance * 100) : null;
            const badgeColor = relevancePct >= 70 ? 'text-green-700 bg-green-50 border-green-200'
                             : relevancePct >= 40 ? 'text-amber-700 bg-amber-50 border-amber-200'
                             : 'text-slate-600 bg-slate-50 border-slate-200';

            return `
            <div class="p-4 bg-white border border-slate-200 rounded-xl shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">
                        Hasil #${i + 1} — ${r.source_type === 'chunk' ? '📄 Dokumen' : '✏️ Catatan Manual'}
                    </p>
                    ${relevancePct != null ? `<span class="px-2 py-0.5 text-[10px] font-extrabold border rounded-full ${badgeColor}">Relevansi ${relevancePct}%</span>` : ''}
                </div>
                <p class="text-xs text-slate-800 leading-relaxed mb-2">${(r.content ?? '').substring(0, 300)}${(r.content ?? '').length > 300 ? '...' : ''}</p>
                <p class="text-[10px] text-slate-400 font-semibold">📌 Sumber: ${r.source ?? 'Tidak diketahui'}</p>
            </div>`;
        }).join('');
    }

    box.classList.remove('hidden');
}

// Set query from quick example buttons to the AI test field
function setQuery(q) {
    document.getElementById('message').value = q;
    document.getElementById('msgCharCount').textContent = q.length;
    document.getElementById('message').focus();
}
</script>
@endsection
