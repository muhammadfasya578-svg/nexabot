@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50">
    <!-- Header -->
    <div class="bg-white border-b border-slate-200 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-4xl font-bold text-slate-900 mb-1">Manajemen FAQ</h1>
                <p class="text-slate-600">Tulis dan kelola daftar pertanyaan yang sering diajukan pelanggan Anda</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('dashboard.knowledge-base') }}" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-900 rounded-lg font-medium transition flex items-center gap-1">
                    ← Kembali
                </a>
                <button onclick="openCreateModal()" class="px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition flex items-center gap-1">
                    + FAQ Baru
                </button>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
        <!-- FAQ Info Guide -->
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-6 flex items-start gap-3">
            <span class="text-xl mt-0.5">💡</span>
            <div>
                <h4 class="font-bold text-sm text-slate-900">Mengapa menggunakan FAQ?</h4>
                <p class="text-xs text-slate-700 leading-relaxed mt-0.5">Menulis FAQ dengan format Tanya-Jawab yang jelas membantu AI memberikan jawaban yang sangat akurat ketika customer menanyakan hal tersebut di WhatsApp.</p>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl shadow-sm">
            @if(is_object($faqs) && method_exists($faqs, 'count') && $faqs->count() > 0)
                <div class="divide-y">
                    @foreach($faqs as $faq)
                        <div class="p-6 hover:bg-slate-50 transition faq-item" 
                             data-id="{{ $faq->id }}"
                             data-question="{{ $faq->question }}"
                             data-answer="{{ $faq->answer }}"
                             data-category="{{ $faq->category }}"
                             data-status="{{ $faq->status }}">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h3 class="font-bold text-slate-900 mb-2">{{ $faq->question }}</h3>
                                    <p class="text-slate-600 text-sm mb-3 leading-relaxed">{{ $faq->answer }}</p>
                                    <div class="flex gap-3">
                                        <span class="inline-block px-2.5 py-1 bg-slate-100 text-slate-700 text-xs rounded-full font-semibold">📁 {{ $faq->category }}</span>
                                        <span class="inline-block px-2.5 py-1 {{ $faq->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-700' }} text-xs rounded-full font-semibold">
                                            {{ $faq->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                </div>
                                <div class="flex gap-3 ml-4 shrink-0">
                                    <button onclick="editFaq({{ $faq->id }})" class="text-blue-600 hover:text-blue-700 font-bold text-sm">Ubah</button>
                                    <button onclick="deleteFaq({{ $faq->id }})" class="text-red-600 hover:text-red-700 font-bold text-sm">Hapus</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if(is_object($faqs) && method_exists($faqs, 'hasPages') && $faqs->hasPages())
                    <div class="p-6 border-t">
                        {{ $faqs->links('pagination::tailwind') }}
                    </div>
                @endif
            @else
                <div class="p-12 text-center">
                    <p class="text-slate-500 mb-4">Belum ada data FAQ yang dibuat.</p>
                    <button onclick="openCreateModal()" class="px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition">
                        Buat FAQ Pertama Anda
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Create/Edit Modal -->
<div id="faqModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl max-w-2xl w-full max-h-screen overflow-y-auto shadow-2xl">
        <div class="flex items-center justify-between p-6 border-b">
            <h2 id="modalTitle" class="text-2xl font-bold text-slate-900">Buat FAQ</h2>
            <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600">✕</button>
        </div>

        <form id="faqForm" class="p-6 space-y-4">
            @csrf
            <input type="hidden" id="faqId" name="faq_id" value="">

            <div>
                <label class="block text-sm font-semibold text-slate-900 mb-2">Pertanyaan</label>
                <input type="text" id="question" name="question" maxlength="500" placeholder="Contoh: Bagaimana cara memesan produk?" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:border-green-500" required>
                <p class="text-xs text-slate-500 mt-1"><span id="qCharCount">0</span>/500 karakter</p>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-900 mb-2">Jawaban</label>
                <textarea id="answer" name="answer" maxlength="2000" rows="6" placeholder="Tulis jawaban lengkap dan jelas di sini..." class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:border-green-500" required></textarea>
                <p class="text-xs text-slate-500 mt-1"><span id="aCharCount">0</span>/2000 karakter</p>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-900 mb-2">Kategori</label>
                <input type="text" id="category" name="category" list="categories" placeholder="Contoh: Layanan, Pembayaran, Pengiriman" maxlength="50" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:border-green-500" required>
                <datalist id="categories"></datalist>
            </div>

            <div id="statusDiv" class="hidden">
                <label class="block text-sm font-semibold text-slate-900 mb-2">Status</label>
                <select id="status" name="status" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:border-green-500">
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>

            <div class="flex gap-3 pt-4">
                <button type="submit" class="flex-1 px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition">
                    Simpan FAQ
                </button>
                <button type="button" onclick="closeModal()" class="px-4 py-2 bg-slate-200 text-slate-900 font-medium rounded-lg hover:bg-slate-300 transition">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('question').addEventListener('input', (e) => {
    document.getElementById('qCharCount').textContent = e.target.value.length;
});

document.getElementById('answer').addEventListener('input', (e) => {
    document.getElementById('aCharCount').textContent = e.target.value.length;
});

document.getElementById('faqForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const faqId = document.getElementById('faqId').value;
    const method = faqId ? 'PUT' : 'POST';
    const url = faqId ? `/dashboard/knowledge-base/faq/${faqId}` : '/dashboard/knowledge-base/faq';

    try {
        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                question: document.getElementById('question').value,
                answer: document.getElementById('answer').value,
                category: document.getElementById('category').value,
                status: document.getElementById('status').value || 'active'
            })
        });

        const data = await response.json();
        if (data.status === 'success') {
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
});

function openCreateModal() {
    document.getElementById('modalTitle').textContent = 'Buat FAQ Baru';
    document.getElementById('faqForm').reset();
    document.getElementById('faqId').value = '';
    document.getElementById('statusDiv').classList.add('hidden');
    document.getElementById('faqModal').classList.remove('hidden');
    document.getElementById('qCharCount').textContent = 0;
    document.getElementById('aCharCount').textContent = 0;
    loadCategories();
}

function closeModal() {
    document.getElementById('faqModal').classList.add('hidden');
}

function editFaq(id) {
    const item = document.querySelector(`[data-id="${id}"]`);
    if (!item) return;

    document.getElementById('modalTitle').textContent = 'Ubah FAQ';
    document.getElementById('faqId').value = id;
    
    const question = item.dataset.question || '';
    const answer = item.dataset.answer || '';
    const category = item.dataset.category || '';
    const status = item.dataset.status || 'active';

    document.getElementById('question').value = question;
    document.getElementById('answer').value = answer;
    document.getElementById('category').value = category;
    document.getElementById('status').value = status;

    document.getElementById('qCharCount').textContent = question.length;
    document.getElementById('aCharCount').textContent = answer.length;

    document.getElementById('statusDiv').classList.remove('hidden');
    document.getElementById('faqModal').classList.remove('hidden');
    loadCategories();
}

function deleteFaq(id) {
    if (!confirm('Apakah Anda yakin ingin menghapus FAQ ini?')) return;
    
    fetch(`/dashboard/knowledge-base/faq/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') location.reload();
        else alert('Error: ' + data.error);
    });
}

function loadCategories() {
    fetch('/dashboard/knowledge-base/faq/categories')
        .then(r => r.json())
        .then(categories => {
            const datalist = document.getElementById('categories');
            datalist.innerHTML = categories.map(cat => `<option value="${cat}">`).join('');
        });
}
</script>
@endsection
