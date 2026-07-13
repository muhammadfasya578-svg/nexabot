@extends('dashboard.layout')

@section('title', 'Upload Data AI')
@section('page_title', ' Data AI — Upload Dokumen')

@php
    $packageSlug = Auth::user()->activeSubscription()?->package?->slug ?? 'default';
@endphp

@section('content')
    <div class="min-h-screen bg-slate-50 relative">

        {{-- Full Page Drag & Drop Overlay --}}
        <div id="dragOverlay" class="fixed inset-0 z-50 bg-green-950/80 backdrop-blur-sm flex flex-col items-center justify-center text-white opacity-0 pointer-events-none transition-all duration-300">
            <div id="dragOverlayBox" class="bg-white/10 p-10 rounded-3xl border border-white/20 text-center scale-90 transition-all duration-300 transform max-w-md mx-4">
                <div class="w-20 h-20 bg-green-500 rounded-2xl flex items-center justify-center mx-auto mb-4 animate-bounce shadow-lg shadow-green-500/20">
                    <i data-lucide="upload-cloud" class="w-10 h-10 text-white"></i>
                </div>
                <h3 class="text-2xl font-black mb-1">Lepaskan File di Sini</h3>
                <p class="text-sm text-green-200/90 leading-relaxed">Letakkan file dokumen Anda di mana saja untuk langsung memulai proses upload otomatis.</p>
                <div class="mt-6 flex flex-wrap gap-2 justify-center">
                    @foreach(['PDF', 'DOCX', 'TXT', 'CSV', 'XLSX', 'XLS', 'JSON', 'MD', 'HTML', 'RTF', 'ODT', 'PPT', 'PPTX', 'XML', 'LOG'] as $ext)
                        <span class="px-2.5 py-1 bg-white/10 text-white text-[10px] font-bold rounded-lg">{{ $ext }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- HEADER --}}
        <div class="bg-white border-b border-slate-100">
            <div class="px-6 py-5 flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-extrabold text-slate-900 flex items-center gap-2">
                        <span>📤</span> Upload Dokumen
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">Unggah file bisnis Anda agar AI dapat membaca dan menjawab pertanyaan pelanggan.</p>
                </div>
                <a href="{{ route('dashboard.knowledge-base') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold text-sm transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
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

        <div class="p-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                {{-- UPLOAD AREA --}}
                <div class="lg:col-span-2 space-y-6">

                    {{-- Drop Zone --}}
                    <div id="dropZone" class="bg-white border-2 border-dashed border-green-300 hover:border-green-500 rounded-2xl p-10 text-center shadow-sm transition-colors group cursor-pointer"
                        onclick="document.getElementById('fileInput').click()">
                        <div
                            class="w-16 h-16 bg-green-50 group-hover:bg-green-100 rounded-2xl flex items-center justify-center mx-auto mb-4 transition-colors shadow-sm">
                            <i data-lucide="upload-cloud" class="w-8 h-8 text-green-600"></i>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-900 mb-1">Pilih File untuk Diupload</h3>
                        <p class="text-sm text-slate-500 mb-4">PDF, DOCX, TXT, CSV, XLSX, XLS, JSON, MD, HTML, RTF, ODT, PPT, PPTX, XML, atau LOG — maksimal 20 MB</p>

                        <input type="file" id="fileInput" accept=".pdf,.docx,.txt,.csv,.xlsx,.xls,.json,.md,.html,.htm,.rtf,.odt,.ppt,.pptx,.xml,.log" class="hidden">
                        <button type="button"
                            onclick="event.stopPropagation(); document.getElementById('fileInput').click()"
                            class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-xl transition shadow-sm shadow-green-600/20 text-sm">
                            <i data-lucide="upload" class="w-4 h-4 inline mr-2"></i> Pilih File
                        </button>

                        <div id="uploadProgress" class="hidden mt-6">
                            <div class="w-full bg-slate-200 rounded-full h-3 overflow-hidden">
                                <div id="progressBar" class="bg-green-600 h-3 rounded-full transition-all duration-300"
                                    style="width: 0%"></div>
                            </div>
                            <p id="progressText" class="text-sm text-slate-600 mt-2 font-semibold">Mengupload...</p>
                        </div>
                    </div>

                    {{-- Data AI List --}}
                    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                            <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                                <i data-lucide="database" class="w-4 h-4 text-green-600"></i>
                                Data AI Tersimpan
                            </h3>
                            <span class="text-xs font-bold text-slate-400">
                                {{ $documents->count() }} / {{ $knowledgeBase->getMaxDocuments() }}
                            </span>
                        </div>

                        @if($documents->count() > 0)
                            <div class="divide-y divide-slate-50">
                                @foreach($documents as $doc)
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 px-5 py-4 hover:bg-slate-50 transition group">
                                        <div class="flex items-center gap-4 min-w-0">
                                            {{-- File icon --}}
                                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0
                                                    @if(str_contains($doc->file_name, '.pdf')) bg-red-50 text-red-600
                                                    @elseif(str_contains($doc->file_name, '.docx') || str_contains($doc->file_name, '.doc')) bg-blue-50 text-blue-600
                                                    @elseif(str_contains($doc->file_name, '.xlsx') || str_contains($doc->file_name, '.csv')) bg-green-50 text-green-600
                                                    @else bg-slate-100 text-slate-500
                                                    @endif">
                                                <i data-lucide="file-text" class="w-5 h-5"></i>
                                            </div>

                                            <div class="min-w-0">
                                                <p class="text-sm font-bold text-slate-800 truncate">{{ $doc->file_name }}</p>
                                                <p class="text-[11px] text-slate-400 mt-0.5">
                                                    {{ $doc->getFileTypeLabel() }} • {{ $doc->getFormattedFileSize() }}
                                                    @if($doc->chunk_count > 0)
                                                        • {{ $doc->chunk_count }} bagian info
                                                    @endif
                                                </p>
                                                @if($doc->status === 'failed' && $doc->error_message)
                                                    <div class="text-xs text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2 mt-2 font-medium">
                                                        ❌ {{ $doc->error_message }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0 pl-14 sm:pl-0">
                                            {{-- Status badge --}}
                                            @if($doc->status === 'completed')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-green-100 text-green-700 text-[10px] font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span> Digunakan AI
                                                </span>
                                            @elseif($doc->status === 'processing')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-100 text-blue-700 text-[10px] font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span> Sedang Diproses
                                                </span>
                                            @elseif($doc->status === 'failed')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-red-100 text-red-700 text-[10px] font-bold">
                                                    ✕ Gagal
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-100 text-amber-700 text-[10px] font-bold">
                                                    ⏳ Menunggu
                                                </span>
                                            @endif

                                            {{-- Actions --}}
                                            <div class="flex items-center gap-2">
                                                <button onclick="reindexDocument({{ $doc->id }})" title="Perbarui Data AI"
                                                    class="md:opacity-0 md:group-hover:opacity-100 transition-all duration-150 w-8 h-8 flex items-center justify-center bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-lg">
                                                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                                                </button>
                                                <button onclick="deleteDocument({{ $doc->id }})" title="Hapus"
                                                    class="md:opacity-0 md:group-hover:opacity-100 transition-all duration-150 w-8 h-8 flex items-center justify-center bg-red-50 hover:bg-red-100 text-red-600 rounded-lg">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Pagination --}}
                            @if($documents->hasPages())
                                <div class="p-5">{{ $documents->links('pagination::tailwind') }}</div>
                            @endif
                        @else
                            {{-- EMPTY STATE --}}
                            <div class="flex flex-col items-center justify-center py-16 text-center">
                                <div
                                    class="w-20 h-20 bg-gradient-to-br from-green-50 to-emerald-100 rounded-3xl flex items-center justify-center mb-5 shadow-sm">
                                    <i data-lucide="brain" class="w-10 h-10 text-green-500"></i>
                                </div>
                                <h3 class="text-lg font-extrabold text-slate-800 mb-2">Belum Ada Data AI</h3>
                                <p class="text-sm text-slate-500 max-w-sm leading-relaxed mb-6">
                                    Tambahkan informasi bisnis Anda agar AI dapat menjawab pelanggan dengan lebih akurat.
                                </p>
                                <button onclick="document.getElementById('fileInput').click()"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white font-bold text-sm rounded-xl transition shadow-sm shadow-green-600/20">
                                    <i data-lucide="upload" class="w-4 h-4"></i> Upload Dokumen Sekarang
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- SIDEBAR --}}
                <div class="space-y-5">

                    {{-- Limit --}}
                    <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                        <h4 class="text-xs font-extrabold text-slate-400 uppercase tracking-wider mb-3">📊 Pemakaian Paket
                        </h4>
                        <div class="space-y-4">
                            <div>
                                <div class="flex justify-between text-xs mb-1.5">
                                    <span class="font-semibold text-slate-600">Jumlah Dokumen</span>
                                    <span class="font-bold text-slate-800">{{ $knowledgeBase->total_documents }} /
                                        {{ $knowledgeBase->getMaxDocuments() }}</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2">
                                    <div class="bg-blue-500 h-2 rounded-full transition-all"
                                        style="width: {{ $knowledgeBase->getMaxDocuments() > 0 ? min(100, ($knowledgeBase->total_documents / $knowledgeBase->getMaxDocuments()) * 100) : 0 }}%">
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-xs mb-1.5">
                                    <span class="font-semibold text-slate-600">Storage</span>
                                    <span
                                        class="font-bold text-slate-800">{{ number_format($knowledgeBase->storage_usage / (1024 * 1024), 1) }}
                                        / {{ number_format($knowledgeBase->getMaxStorage() / (1024 * 1024), 0) }} MB</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2">
                                    <div class="bg-green-500 h-2 rounded-full transition-all"
                                        style="width: {{ min(100, ($knowledgeBase->storage_usage / $knowledgeBase->getMaxStorage()) * 100) }}%">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Panduan --}}
                    <div
                        class="bg-gradient-to-br from-green-50 to-emerald-50 border border-green-200 rounded-2xl p-5 shadow-sm">
                        <h4
                            class="text-xs font-extrabold text-green-800 uppercase tracking-wider mb-4 flex items-center gap-1.5">
                            <i data-lucide="info" class="w-3.5 h-3.5"></i> Panduan Upload
                        </h4>
                        <div class="space-y-3.5">
                            @foreach([
                                    ['num' => '1', 'title' => 'Pilih File', 'desc' => 'Unggah PDF, DOCX, TXT, CSV, XLSX, JSON, atau MD (maks. 20 MB).'],
                                    ['num' => '2', 'title' => 'AI Membaca Otomatis', 'desc' => 'Sistem memecah isi dokumen menjadi bagian-bagian kecil agar AI mudah menemukan informasi.'],
                                    ['num' => '3', 'title' => 'Tunggu Status "Digunakan AI"', 'desc' => 'Saat status berubah menjadi Digunakan AI, chatbot sudah siap menjawab dari dokumen tersebut.'],
                                    ['num' => '4', 'title' => 'Perbarui Jika Ada Perubahan', 'desc' => 'Klik tombol 🔄 untuk memperbarui data tanpa perlu upload ulang.'],
                                ] as $step)
                                <div class="flex items-start gap-3">
                                    <span class="w-6 h-6 rounded-lg bg-green-600 text-white text-[10px] font-extrabold flex items-center justify-center shrink-0">{{ $step['num'] }}</span>
                                    <div>
                                        <p class="text-xs font-bold text-slate-800">{{ $step['title'] }}</p>
                                        <p class="text-[11px] text-slate-600 leading-relaxed">{{ $step['desc'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                                        </div>

                    {{-- Format D
                               idukung --}}
                    <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                        <h4 class="text-xs font-extrabold text-slate-400 uppercase tracking-wider mb-3">📁 Format Didukung</h4>
                        <div class="flex flex-wrap gap-2">
                            @foreach(['PDF', 'DOCX', 'TXT', 'CSV', 'XLSX', 'XLS', 'JSON', 'MD', 'HTML', 'RTF', 'ODT', 'PPT', 'PPTX', 'XML', 'LOG'] as $ext)
                                <span class="px-3 py-1 bg-slate-100 text-slate-700 text-xs font-bold rounded-lg">{{ $ext }}</span>
                            @endforeach
                        </div>
                    </div>

                </div>
                </div>
                  <script>
        const fileInput = document.getElementById('fileInput');
        const dropZone = document.getElementById('dropZone');
        const dragOverlay = document.getElementById('dragOverlay');
        const dragOverlayBox = document.getElementById('dragOverlayBox');
        let dragCounter = 0;

        // Prevent default drag behaviors everywhere
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            window.addEventListener(eventName, preventDefaults, false);
            document.body.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        // Handle drag overlay visibility
        window.addEventListener('dragenter', function(e) {
            dragCounter++;
            if (dragCounter === 1) {
                dragOverlay.classList.remove('opacity-0', 'pointer-events-none');
                dragOverlayBox.classList.remove('scale-90');
                dragOverlayBox.classList.add('scale-100');
            }
        });

        window.addEventListener('dragleave', function(e) {
            dragCounter--;
            if (dragCounter === 0) {
                dragOverlay.classList.add('opacity-0', 'pointer-events-none');
                dragOverlayBox.classList.remove('scale-100');
                dragOverlayBox.classList.add('scale-90');
            }
        });

        window.addEventListener('drop', function(e) {
            dragCounter = 0;
            dragOverlay.classList.add('opacity-0', 'pointer-events-none');
            dragOverlayBox.classList.remove('scale-100');
            dragOverlayBox.classList.add('scale-90');

            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFile(files[0]);
            }
        });

        // Also allow direct drop zone actions
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, unhighlight, false);
        });

        function highlight(e) {
            dropZone.classList.add('border-green-600', 'bg-green-50/30');
            dropZone.classList.remove('border-green-300');
        }

        function unhighlight(e) {
            dropZone.classList.remove('border-green-600', 'bg-green-50/30');
            dropZone.classList.add('border-green-300');
        }

        // Handle dropped files on dropZone directly
        dropZone.addEventListener('drop', function(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files.length > 0) {
                handleFile(files[0]);
            }
        });

        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                handleFile(file);
            }
        });

        function handleFile(file) {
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
                        const pct = (e.loaded / e.total) * 100;
                        progressBar.style.width = pct + '%';
                        progressText.textContent = Math.round(pct) + '% mengupload...';
                    }
                });

                xhr.addEventListener('load', () => {
                    if (xhr.status === 200) {
                        const response = JSON.parse(xhr.responseText);
                        if (response.status === 'success') {
                            progressText.textContent = '✓ Upload berhasil! Menyegarkan daftar...';
                            const docItem = document.querySelector('[data-doc-id]');
                            if (docItem) {
                                docItem.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                            setTimeout(() => location.reload(), 1200);
                        } else {
                            alert('Error: ' + response.error);
                            progressDiv.classList.add('hidden');
                        }
                    } else {
                        alert('Upload gagal. Status: ' + xhr.status);
                        progressDiv.classList.add('hidden');
                    }
                });

                xhr.addEventListener('error', () => {
                    alert('Upload gagal. Coba lagi.');
                    progressDiv.classList.add('hidden');
                });

                xhr.open('POST', '{{ route("dashboard.knowledge-base.documents.upload") }}');
                xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
                xhr.send(formData);
            } catch (error) {
                alert('Error: ' + error.message);
                progressDiv.classList.add('hidden');
            }
        }

        function deleteDocument(id) {
            if (!confirm('Hapus dokumen ini dari Data AI? Informasi yang terkait tidak akan lagi digunakan AI.')) return;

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

        function reindexDocument(id) {
            if (!confirm('Perbarui dokumen ini? AI akan membaca ulang isinya. Proses membutuhkan beberapa saat.')) return;

            fetch(`/dashboard/knowledge-base/documents/${id}/reindex`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    alert('✓ Pembaruan dimulai! Halaman akan disegarkan.');
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(e => alert('Error: ' + e.message));
        }
    </script>
@endsection
