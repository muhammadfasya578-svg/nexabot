@extends('dashboard.layout')

@php
    $packageSlug = Auth::user()->activeSubscription()?->package?->slug ?? 'default';
@endphp

@section('content')
<div class="min-h-screen bg-slate-50">
    <!-- Header -->
    <div class="bg-white border-b border-slate-100">
        <div class="px-6 py-5 flex items-center justify-between">
            <div>
                <h1 class="text-lg font-extrabold text-slate-900 flex items-center gap-2">
                    <span>🔍</span> Tes Data AI
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">Uji coba bagaimana AI menjawab menggunakan data bisnis yang telah Anda simpan</p>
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
               class="py-3 text-xs font-bold border-b-2 transition flex items-center gap-1.5 whitespace-nowrap {{ Request::routeIs('dashboard.knowledge-base.search') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-slate-500 hover:text-slate-900' }}">
                Pencarian & Uji Coba AI
                @if(($packageSlug ?? '') === 'basic')
                    <i data-lucide="lock" class="w-3 h-3 text-slate-400"></i>
                @endif
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Search Panel -->
            <div class="lg:col-span-2">
                <!-- Search Form -->
                <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm mb-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">🔍 Cari dari Dokumen Bisnis</h3>

                    <form id="searchForm" class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Pertanyaan Anda</label>
                            <textarea id="query" name="query" rows="3" placeholder="Tanyakan sesuatu tentang bisnis Anda..." maxlength="500" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:border-green-500"></textarea>
                            <p class="text-xs text-slate-500 mt-1"><span id="queryCharCount">0</span>/500</p>
                        </div>

                        <button type="submit" class="w-full px-4 py-3 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition">
                            🔍 Cari Data Bisnis
                        </button>
                    </form>
                </div>

                <!-- Test Response -->
                <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm mb-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">🧪 Tes Respons AI</h3>

                    <form id="testForm" class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-900 mb-2">Pesan Tes</label>
                            <textarea id="message" name="message" rows="3" placeholder="Tes bagaimana AI menjawab menggunakan data bisnis Anda..." maxlength="2000" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:border-green-500"></textarea>
                            <p class="text-xs text-slate-500 mt-1"><span id="msgCharCount">0</span>/2000</p>
                        </div>

                        <button type="submit" class="w-full px-4 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">
                            🧪 Tes Respons
                        </button>
                    </form>
                </div>

                <!-- Results -->
                <div id="resultsContainer" class="hidden">
                    <div class="bg-green-50 border border-green-200 rounded-xl p-6 shadow-sm">
                        <h3 class="text-lg font-bold text-slate-900 mb-4">✅ Hasil Pencarian</h3>

                        <div id="responseContent" class="bg-white border border-slate-200 rounded-lg p-4 mb-4">
                            <p id="responseText" class="text-slate-900 leading-relaxed"></p>
                        </div>

                        <div class="grid grid-cols-3 gap-4 text-center mb-4">
                            <div class="p-3 bg-slate-50 rounded-lg">
                                <p class="text-slate-600 text-sm">Sumber Ditemukan</p>
                                <p id="sourcesCount" class="text-2xl font-bold text-slate-900">0</p>
                            </div>
                            <div class="p-3 bg-slate-50 rounded-lg">
                                <p class="text-slate-600 text-sm">Relevansi</p>
                                <p id="relevanceScore" class="text-2xl font-bold text-green-600">0%</p>
                            </div>
                            <div class="p-3 bg-slate-50 rounded-lg">
                                <p class="text-slate-600 text-sm">Potongan Dipakai</p>
                                <p id="chunksUsed" class="text-2xl font-bold text-slate-900">0</p>
                            </div>
                        </div>

                        <!-- Sources -->
                        <div>
                            <h4 class="font-semibold text-slate-900 mb-2">Sumber Data Digunakan</h4>
                            <div id="sourcesList" class="space-y-2"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <!-- Quick Examples -->
                <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm mb-6">
                    <h4 class="font-bold text-slate-900 mb-3">💡 Contoh Pertanyaan</h4>
                    <div class="space-y-2">
                        <button onclick="setQuery('Berapa harga produk Anda?')" class="w-full text-left p-2 text-sm text-slate-700 hover:bg-slate-100 rounded transition">
                            💰 Harga produk
                        </button>
                        <button onclick="setQuery('Apa saja layanan yang tersedia?')" class="w-full text-left p-2 text-sm text-slate-700 hover:bg-slate-100 rounded transition">
                            📦 Layanan tersedia
                        </button>
                        <button onclick="setQuery('Bagaimana cara menghubungi customer service?')" class="w-full text-left p-2 text-sm text-slate-700 hover:bg-slate-100 rounded transition">
                            📞 Kontak CS
                        </button>
                        <button onclick="setQuery('Jam operasional bisnis')" class="w-full text-left p-2 text-sm text-slate-700 hover:bg-slate-100 rounded transition">
                            🕒 Jam operasional
                        </button>
                    </div>
                </div>

                <!-- Knowledge Stats -->
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-5 shadow-sm">
                    <h4 class="font-bold text-slate-900 mb-3">📊 Statistik Data</h4>
                    <div class="space-y-2 text-sm text-slate-700">
                        <p>📄 Total Documents: <strong>{{ $knowledgeBase->total_documents }}</strong></p>
                        <p>📑 Total Chunks: <strong>{{ $knowledgeBase->total_chunks }}</strong></p>
                        <p>❓ FAQ Entries: <strong>{{ $knowledgeBase->sources()->where('type', 'faq')->count() }}</strong></p>
                        <p>✏️ Manual Entries: <strong>{{ $knowledgeBase->sources()->where('type', 'manual')->count() }}</strong></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('query').addEventListener('input', (e) => {
    document.getElementById('queryCharCount').textContent = e.target.value.length;
});

document.getElementById('message').addEventListener('input', (e) => {
    document.getElementById('msgCharCount').textContent = e.target.value.length;
});

document.getElementById('searchForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const query = document.getElementById('query').value;

    if (!query.trim()) {
        alert('Please enter a question');
        return;
    }

    try {
        const response = await fetch('{{ route("dashboard.knowledge-base.search.query") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ query })
        });

        const data = await response.json();

        if (data.status === 'success') {
            displayResults(data.results, data.total);
        } else {
            alert('Error: ' + data.error);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
});

document.getElementById('testForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const message = document.getElementById('message').value;

    if (!message.trim()) {
        alert('Please enter a message');
        return;
    }

    try {
        const response = await fetch('{{ route("dashboard.knowledge-base.search.test") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ message })
        });

        const data = await response.json();

        if (data.status === 'success') {
            document.getElementById('responseText').textContent = data.response;
            document.getElementById('sourcesCount').textContent = data.sources.length;
            document.getElementById('chunksUsed').textContent = data.sources_used || 0;
            
            const sourcesList = document.getElementById('sourcesList');
            sourcesList.innerHTML = data.sources
                .map(src => `<div class="p-2 bg-slate-50 rounded text-sm text-slate-700">📌 ${src}</div>`)
                .join('');

            document.getElementById('resultsContainer').classList.remove('hidden');
        } else {
            alert('Error: ' + data.error);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
});

function displayResults(results, total) {
    const sourcesList = document.getElementById('sourcesList');
    sourcesList.innerHTML = results
        .map((r, i) => `
            <div class="p-3 bg-slate-50 rounded-lg">
                <p class="text-xs text-slate-500 mb-1">Result ${i + 1}</p>
                <p class="text-sm text-slate-900">${r.content.substring(0, 200)}...</p>
                <p class="text-xs text-slate-500 mt-1">From: ${r.source}</p>
            </div>
        `)
        .join('');

    document.getElementById('sourcesCount').textContent = total;
    document.getElementById('resultsContainer').classList.remove('hidden');
}

function setQuery(query) {
    document.getElementById('query').value = query;
    document.getElementById('queryCharCount').textContent = query.length;
    document.getElementById('searchForm').dispatchEvent(new Event('submit'));
}
</script>
@endsection
