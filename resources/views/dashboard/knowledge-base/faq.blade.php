@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50">
    <!-- Header -->
    <div class="bg-white border-b border-slate-200 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-4xl font-bold text-slate-900 mb-1">FAQ Management</h1>
                <p class="text-slate-600">Create and manage frequently asked questions</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('dashboard.knowledge-base') }}" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-900 rounded-lg font-medium transition">
                    ← Back
                </a>
                <button onclick="openCreateModal()" class="px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition">
                    + New FAQ
                </button>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm">
            @if(is_object($faqs) && method_exists($faqs, 'count') && $faqs->count() > 0)
                <div class="divide-y">
                    @foreach($faqs as $faq)
                        <div class="p-6 hover:bg-slate-50 transition faq-item" data-id="{{ $faq->id }}">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h3 class="font-semibold text-slate-900 mb-2">{{ $faq->question }}</h3>
                                    <p class="text-slate-600 text-sm mb-3">{{ Str::limit($faq->answer, 150) }}</p>
                                    <div class="flex gap-3">
                                        <span class="inline-block px-2 py-1 bg-slate-100 text-slate-700 text-xs rounded font-medium">{{ $faq->category }}</span>
                                        <span class="inline-block px-2 py-1 {{ $faq->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-700' }} text-xs rounded font-medium">
                                            {{ ucfirst($faq->status) }}
                                        </span>
                                    </div>
                                </div>
                                <div class="flex gap-2 ml-4">
                                    <button onclick="editFaq({{ $faq->id }})" class="text-blue-600 hover:text-blue-700 font-medium">Edit</button>
                                    <button onclick="deleteFaq({{ $faq->id }})" class="text-red-600 hover:text-red-700 font-medium">Delete</button>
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
                    <p class="text-slate-500 mb-4">No FAQ entries yet</p>
                    <button onclick="openCreateModal()" class="px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition">
                        Create First FAQ
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Create/Edit Modal -->
<div id="faqModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl max-w-2xl w-full max-h-screen overflow-y-auto">
        <div class="flex items-center justify-between p-6 border-b">
            <h2 id="modalTitle" class="text-2xl font-bold text-slate-900">Create FAQ</h2>
            <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600">✕</button>
        </div>

        <form id="faqForm" class="p-6 space-y-4">
            @csrf
            <input type="hidden" id="faqId" name="faq_id" value="">

            <div>
                <label class="block text-sm font-semibold text-slate-900 mb-2">Question</label>
                <input type="text" id="question" name="question" maxlength="500" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:border-green-500" required>
                <p class="text-xs text-slate-500 mt-1"><span id="qCharCount">0</span>/500</p>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-900 mb-2">Answer</label>
                <textarea id="answer" name="answer" maxlength="2000" rows="6" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:border-green-500" required></textarea>
                <p class="text-xs text-slate-500 mt-1"><span id="aCharCount">0</span>/2000</p>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-900 mb-2">Category</label>
                <input type="text" id="category" name="category" list="categories" maxlength="50" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:border-green-500" required>
                <datalist id="categories"></datalist>
            </div>

            <div id="statusDiv" class="hidden">
                <label class="block text-sm font-semibold text-slate-900 mb-2">Status</label>
                <select id="status" name="status" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:border-green-500">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <div class="flex gap-3 pt-4">
                <button type="submit" class="flex-1 px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition">
                    Save FAQ
                </button>
                <button type="button" onclick="closeModal()" class="px-4 py-2 bg-slate-200 text-slate-900 font-medium rounded-lg hover:bg-slate-300 transition">
                    Cancel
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
    document.getElementById('modalTitle').textContent = 'Create FAQ';
    document.getElementById('faqForm').reset();
    document.getElementById('faqId').value = '';
    document.getElementById('statusDiv').classList.add('hidden');
    document.getElementById('faqModal').classList.remove('hidden');
    loadCategories();
}

function closeModal() {
    document.getElementById('faqModal').classList.add('hidden');
}

function editFaq(id) {
    const item = document.querySelector(`[data-id="${id}"]`);
    document.getElementById('modalTitle').textContent = 'Edit FAQ';
    document.getElementById('faqId').value = id;
    document.getElementById('statusDiv').classList.remove('hidden');
    document.getElementById('faqModal').classList.remove('hidden');
    // Populate form (in production, fetch from API)
}

function deleteFaq(id) {
    if (!confirm('Delete this FAQ?')) return;
    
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
