@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50">
    <!-- Header -->
    <div class="bg-white border-b border-slate-200 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-4xl font-bold text-slate-900 mb-1">Documents</h1>
                <p class="text-slate-600">Upload and manage knowledge documents</p>
            </div>
            <a href="{{ route('dashboard.knowledge-base') }}" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-900 rounded-lg font-medium transition">
                ← Back
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Upload Area -->
            <div class="lg:col-span-2">
                <!-- Upload Box -->
                <div class="bg-white border-2 border-dashed border-slate-300 rounded-xl p-8 text-center shadow-sm mb-6">
                    <div class="mb-4">
                        <div class="inline-block p-4 bg-green-100 rounded-full mb-4">
                            <span class="text-3xl">📁</span>
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-slate-900 mb-2">Upload Document</h3>
                    <p class="text-slate-600 mb-4">PDF, DOCX, or TXT files up to 20 MB</p>
                    
                    <input type="file" id="fileInput" accept=".pdf,.docx,.txt" class="hidden">
                    <button onclick="document.getElementById('fileInput').click()" class="px-6 py-3 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition">
                        Choose File
                    </button>

                    <div id="uploadProgress" class="hidden mt-4">
                        <div class="w-full bg-slate-200 rounded-full h-3">
                            <div id="progressBar" class="bg-green-600 h-3 rounded-full transition" style="width: 0%"></div>
                        </div>
                        <p id="progressText" class="text-sm text-slate-600 mt-2">Uploading...</p>
                    </div>
                </div>

                <!-- Documents List -->
                <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Documents List</h3>

                    @if($documents->count() > 0)
                        <div class="space-y-2">
                            @foreach($documents as $doc)
                                <div class="flex items-center justify-between p-4 bg-slate-50 rounded-lg hover:bg-slate-100 transition group">
                                    <div class="flex-1">
                                        <p class="font-medium text-slate-900">{{ $doc->file_name }}</p>
                                        <p class="text-xs text-slate-500">{{ $doc->getFileTypeLabel() }} • {{ $doc->getFormattedFileSize() }} • {{ $doc->chunk_count }} chunks</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="px-3 py-1 rounded text-xs font-semibold
                                            @if($doc->status === 'completed') bg-green-100 text-green-700
                                            @elseif($doc->status === 'processing') bg-blue-100 text-blue-700
                                            @elseif($doc->status === 'failed') bg-red-100 text-red-700
                                            @else bg-amber-100 text-amber-700
                                            @endif
                                        ">
                                            {{ ucfirst($doc->status) }}
                                        </span>
                                        <button onclick="deleteDocument({{ $doc->id }})" class="opacity-0 group-hover:opacity-100 transition text-red-600 hover:text-red-700">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Pagination -->
                        @if($documents->hasPages())
                            <div class="mt-6">
                                {{ $documents->links('pagination::tailwind') }}
                            </div>
                        @endif
                    @else
                        <p class="text-center text-slate-500 py-8">No documents uploaded yet</p>
                    @endif
                </div>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <!-- Limits -->
                <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm mb-6">
                    <h4 class="font-bold text-slate-900 mb-3">Limits</h4>
                    <div class="space-y-3">
                        <div>
                            <p class="text-sm text-slate-600 mb-1">Documents: {{ $knowledgeBase->total_documents }}/{{ $knowledgeBase->getMaxDocuments() }}</p>
                            <div class="w-full bg-slate-200 rounded-full h-2">
                                <div class="bg-blue-600 h-2 rounded-full" style="width: {{ ($knowledgeBase->total_documents / $knowledgeBase->getMaxDocuments()) * 100 }}%"></div>
                            </div>
                        </div>
                        <div>
                            <p class="text-sm text-slate-600 mb-1">Storage: {{ number_format($knowledgeBase->storage_usage / (1024 * 1024), 1) }}/{{ number_format($knowledgeBase->getMaxStorage() / (1024 * 1024), 0) }} MB</p>
                            <div class="w-full bg-slate-200 rounded-full h-2">
                                <div class="bg-green-600 h-2 rounded-full" style="width: {{ ($knowledgeBase->storage_usage / $knowledgeBase->getMaxStorage()) * 100 }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- File Info -->
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 shadow-sm">
                    <h4 class="font-bold text-slate-900 mb-3">ℹ️ File Requirements</h4>
                    <ul class="text-sm text-slate-700 space-y-2">
                        <li>• Max size: 20 MB</li>
                        <li>• Formats: PDF, DOCX, TXT</li>
                        <li>• Processing takes seconds</li>
                        <li>• Chunks indexed automatically</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('fileInput').addEventListener('change', async function(e) {
    const file = e.target.files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('file', file);

    const progressDiv = document.getElementById('uploadProgress');
    const progressBar = document.getElementById('progressBar');
    const progressText = document.getElementById('progressText');

    progressDiv.classList.remove('hidden');

    try {
        const xhr = new XMLHttpRequest();

        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percentComplete = (e.loaded / e.total) * 100;
                progressBar.style.width = percentComplete + '%';
                progressText.textContent = Math.round(percentComplete) + '% uploaded...';
            }
        });

        xhr.addEventListener('load', () => {
            if (xhr.status === 200) {
                const response = JSON.parse(xhr.responseText);
                if (response.status === 'success') {
                    progressText.textContent = 'Upload successful! Reloading...';
                    setTimeout(() => location.reload(), 1500);
                } else {
                    alert('Error: ' + response.error);
                    progressDiv.classList.add('hidden');
                }
            }
        });

        xhr.addEventListener('error', () => {
            alert('Upload failed');
            progressDiv.classList.add('hidden');
        });

        xhr.open('POST', '{{ route("dashboard.knowledge-base.documents.upload") }}');
        xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
        xhr.send(formData);
    } catch (error) {
        alert('Error: ' + error.message);
        progressDiv.classList.add('hidden');
    }
});

function deleteDocument(id) {
    if (!confirm('Delete this document?')) return;

    fetch(`/dashboard/knowledge-base/documents/${id}`, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    })
    .catch(e => alert('Error: ' + e.message));
}
</script>
@endsection
