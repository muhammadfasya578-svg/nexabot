@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="mb-8">
            <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}" class="text-slate-500 hover:text-slate-800 text-xs font-bold mb-4 inline-flex items-center gap-1.5 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Detail
            </a>
            <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight mt-2 mb-2">Ubah Broadcast</h1>
            <p class="text-slate-500 text-sm">Perbarui kampanye broadcast Anda</p>
        </div>

        <!-- Warning -->
        @if($broadcast->status !== 'draft')
            <div class="mb-6 p-4 bg-amber-50 border border-amber-100 rounded-xl">
                <p class="text-amber-800 text-sm">
                    <strong>Catatan:</strong> Hanya broadcast berstatus draf yang dapat diubah. Untuk mengubah broadcast yang telah dikirim, silakan duplikat terlebih dahulu.
                </p>
            </div>
        @endif

        <!-- Errors -->
        @if ($errors->any())
            <div class="mb-6 p-4 bg-rose-50 border border-rose-100 rounded-xl">
                <h3 class="text-rose-700 font-bold mb-2 text-sm">Kesalahan Validasi</h3>
                <ul class="list-disc list-inside text-rose-600 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form -->
        <form action="{{ route('dashboard.broadcast.update', $broadcast->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Detail Kampanye -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-800 mb-6 flex items-center gap-2">
                    <i data-lucide="info" class="w-5 h-5 text-emerald-600"></i>
                    Detail Kampanye
                </h2>

                <div class="space-y-5">
                    <!-- Nama Kampanye -->
                    <div>
                        <label for="campaign_name" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Nama Kampanye *
                        </label>
                        <input type="text" id="campaign_name" name="campaign_name" required 
                            value="{{ old('campaign_name', $broadcast->campaign_name) }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                    </div>

                    <!-- Perangkat WhatsApp -->
                    <div>
                        <label for="device_id" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Perangkat WhatsApp *
                        </label>
                        <select id="device_id" name="device_id" required
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            @foreach(auth()->user()->devices()->where('status', 'connected')->get() as $device)
                                <option value="{{ $device->id }}" {{ old('device_id', $broadcast->device_id) == $device->id ? 'selected' : '' }}>
                                    {{ $device->phone_number }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Isi Pesan -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-800 mb-6 flex items-center gap-2">
                    <i data-lucide="message-square" class="w-5 h-5 text-emerald-600"></i>
                    Isi Pesan
                </h2>

                <div class="space-y-5">
                    <!-- Tipe Pesan -->
                    <div>
                        <label for="message_type" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Tipe Pesan *
                        </label>
                        <select id="message_type" name="message_type" required
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            <option value="text" {{ old('message_type', $broadcast->message_type) == 'text' ? 'selected' : '' }}>Pesan Teks</option>
                            <option value="image" {{ old('message_type', $broadcast->message_type) == 'image' ? 'selected' : '' }}>Pesan Gambar</option>
                            <option value="document" {{ old('message_type', $broadcast->message_type) == 'document' ? 'selected' : '' }}>Pesan Dokumen</option>
                            <option value="image_caption" {{ old('message_type', $broadcast->message_type) == 'image_caption' ? 'selected' : '' }}>Gambar + Keterangan</option>
                            <option value="document_caption" {{ old('message_type', $broadcast->message_type) == 'document_caption' ? 'selected' : '' }}>Dokumen + Keterangan</option>
                        </select>
                    </div>

                    <!-- Konten Pesan -->
                    <div>
                        <label for="message_content" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Isi Pesan *
                        </label>
                        <div class="relative">
                            <!-- Input Wrapper with border and styling -->
                            <div class="relative w-full h-48 bg-white border border-slate-200 hover:border-slate-300 focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500/20 rounded-xl overflow-hidden shadow-sm transition">
                                <!-- Backdrop for highlighting -->
                                <div id="backdrop" class="absolute inset-0 px-4 py-3 text-sm text-slate-800 whitespace-pre-wrap break-words pointer-events-none overflow-y-auto overflow-x-hidden font-sans" style="line-height: 1.6; font-size: 14px; margin: 0; box-sizing: border-box; border: 1px solid transparent;"></div>
                                <!-- Raw Textarea on top -->
                                <textarea id="message_content" name="message_content" required
                                    class="absolute inset-0 w-full h-full px-4 py-3 bg-transparent border-0 text-transparent caret-slate-800 focus:outline-none focus:ring-0 text-sm whitespace-pre-wrap break-words resize-none overflow-y-auto overflow-x-hidden font-sans"
                                    style="line-height: 1.6; font-size: 14px; margin: 0; box-sizing: border-box; border: 1px solid transparent; outline: none; -webkit-text-fill-color: transparent;">{{ old('message_content', $broadcast->message_content) }}</textarea>
                            </div>
                            
                            <!-- Autocomplete Dropdown (outside the overflow-hidden box, relative to the outer container) -->
                            <div id="autocomplete-list" class="hidden absolute left-4 bottom-full z-50 bg-white border border-slate-200 rounded-xl shadow-lg w-48 overflow-hidden mb-2 transition-all duration-150">
                                <div class="p-2 border-b border-slate-100 bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pilih Variabel</div>
                                <button type="button" data-val="@name" class="autocomplete-item w-full text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 flex items-center gap-2">
                                    <span>👤</span> @name
                                </button>
                                <button type="button" data-val="@phone" class="autocomplete-item w-full text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 flex items-center gap-2">
                                    <span>📞</span> @phone
                                </button>
                                <button type="button" data-val="@tag" class="autocomplete-item w-full text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 flex items-center gap-2">
                                    <span>🏷️</span> @tag
                                </button>
                                <button type="button" data-val="@my-phone" class="autocomplete-item w-full text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 flex items-center gap-2">
                                    <span>🤖</span> @my-phone
                                </button>
                            </div>
                        </div>
                        <div class="mt-3 p-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-500">
                            💡 <span class="font-bold text-slate-700">Tip:</span> Ketik <code class="bg-white border border-slate-200 px-1 py-0.5 rounded font-mono text-emerald-600">@name</code>, <code class="bg-white border border-slate-200 px-1 py-0.5 rounded font-mono text-emerald-600">@phone</code>, <code class="bg-white border border-slate-200 px-1 py-0.5 rounded font-mono text-emerald-600">@tag</code>, atau <code class="bg-white border border-slate-200 px-1 py-0.5 rounded font-mono text-emerald-600">@my-phone</code> untuk mempersonalisasi pesan Anda secara otomatis.
                        </div>

                        <!-- AI Message Optimizer -->
                        <div class="mt-4 p-4 border border-purple-100 rounded-xl bg-purple-50/30 flex flex-col md:flex-row gap-3 items-end">
                            <div class="flex-1 w-full">
                                <label for="ai_instruction" class="block text-[10px] font-bold text-purple-900 uppercase tracking-wider mb-1.5 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                    Tulis Pesan dengan AI (Opsional)
                                </label>
                                <input type="text" id="ai_instruction" placeholder="Contoh: Bikin lebih ramah, tambahkan diskon 10%, atau buat lebih formal..." class="w-full px-3.5 py-2.5 bg-white border border-purple-200/60 hover:border-purple-300 rounded-xl text-slate-800 placeholder-slate-400 focus:outline-none focus:border-purple-500 focus:ring-1 focus:ring-purple-500/20 text-xs shadow-sm transition">
                            </div>
                            <button type="button" id="btn-generate-ai" class="px-5 py-2.5 bg-purple-600 hover:bg-purple-700 text-white rounded-xl font-bold text-xs transition duration-200 shadow-md shadow-purple-500/10 flex items-center justify-center gap-2 shrink-0 h-[38px] w-full md:w-auto">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                </svg>
                                Optimalkan via AI
                            </button>
                        </div>
                    </div>

                    <!-- Jeda Pesan -->
                    <div>
                        <label for="message_delay" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Jeda Pengiriman Pesan (detik)
                        </label>
                        <input type="number" id="message_delay" name="message_delay" min="1" max="60" 
                            value="{{ old('message_delay', $broadcast->message_delay) }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                    </div>
                </div>
            </div>

            <!-- Aksi -->
            <div class="flex flex-col sm:flex-row gap-4 pt-2">
                <button type="submit"
                    class="flex-1 px-6 py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 shadow-md shadow-emerald-500/10 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Simpan Perubahan
                </button>
                <a href="{{ route('dashboard.broadcast.show', $broadcast->id) }}"
                    class="px-6 py-3.5 border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-bold text-xs transition duration-200 text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) {
        window.lucide.createIcons();
    }

    const messageInput = document.getElementById('message_content');
    const backdrop = document.getElementById('backdrop');
    const autocompleteList = document.getElementById('autocomplete-list');

    function updateHighlighting() {
        if (!messageInput || !backdrop) return;
        
        let text = messageInput.value;
        
        if (text === '') {
            backdrop.innerHTML = '<span class="text-slate-400">Ketik pesan Anda di sini. Gunakan @ untuk memanggil variabel personalisasi.</span>';
            return;
        }

        // Escape HTML
        text = text
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');

        // Highlight variables with matching font-sans & size to prevent cursor alignment issues
        const highlighted = text
            .replace(/@name\b/g, '<span class="bg-emerald-550 bg-emerald-50 border border-emerald-250 text-emerald-600 font-sans px-1 rounded text-sm font-semibold mx-0.5">@name</span>')
            .replace(/@phone\b/g, '<span class="bg-emerald-550 bg-emerald-50 border border-emerald-250 text-emerald-600 font-sans px-1 rounded text-sm font-semibold mx-0.5">@phone</span>')
            .replace(/@tag\b/g, '<span class="bg-emerald-550 bg-emerald-50 border border-emerald-250 text-emerald-600 font-sans px-1 rounded text-sm font-semibold mx-0.5">@tag</span>')
            .replace(/@my-phone\b/g, '<span class="bg-emerald-550 bg-emerald-50 border border-emerald-250 text-emerald-600 font-sans px-1 rounded text-sm font-semibold mx-0.5">@my-phone</span>')
            .replace(/@my_phone\b/g, '<span class="bg-emerald-550 bg-emerald-50 border border-emerald-250 text-emerald-600 font-sans px-1 rounded text-sm font-semibold mx-0.5">@my_phone</span>');

        backdrop.innerHTML = highlighted + (text.endsWith('\n') ? '<br/>' : '');
    }

    if (messageInput && backdrop) {
        // Initial call
        updateHighlighting();

        // Sync inputs
        messageInput.addEventListener('input', () => {
            updateHighlighting();
        });

        // Sync scroll
        messageInput.addEventListener('scroll', function() {
            backdrop.scrollTop = this.scrollTop;
        });
    }

    if (messageInput && autocompleteList) {
        // Toggle list based on @ symbol input
        messageInput.addEventListener('input', function() {
            const text = this.value;
            const cursorPosition = this.selectionStart;
            
            const beforeCursor = text.substring(0, cursorPosition);
            const lastAtIndex = beforeCursor.lastIndexOf('@');
            
            // Show only if there is a @ typed with no spaces after it
            if (lastAtIndex !== -1 && !beforeCursor.substring(lastAtIndex).includes(' ')) {
                autocompleteList.classList.remove('hidden');
            } else {
                autocompleteList.classList.add('hidden');
            }
        });

        // Close on click outside
        document.addEventListener('click', function(e) {
            if (!messageInput.contains(e.target) && !autocompleteList.contains(e.target)) {
                autocompleteList.classList.add('hidden');
            }
        });

        // Click selection
        const items = autocompleteList.querySelectorAll('.autocomplete-item');
        items.forEach(item => {
            item.addEventListener('click', function() {
                const val = this.getAttribute('data-val');
                const text = messageInput.value;
                const cursorPosition = messageInput.selectionStart;
                
                const beforeCursor = text.substring(0, cursorPosition);
                const lastAtIndex = beforeCursor.lastIndexOf('@');
                
                if (lastAtIndex !== -1) {
                    const afterCursor = text.substring(cursorPosition);
                    messageInput.value = beforeCursor.substring(0, lastAtIndex) + val + ' ' + afterCursor;
                    
                    const newCursorPos = lastAtIndex + val.length + 1;
                    messageInput.focus();
                    messageInput.setSelectionRange(newCursorPos, newCursorPos);
                }
                
                autocompleteList.classList.add('hidden');
                updateHighlighting();
            });
        });

        // Keyboard navigation
        let activeIndex = -1;
        messageInput.addEventListener('keydown', function(e) {
            if (autocompleteList.classList.contains('hidden')) return;

            const visibleItems = autocompleteList.querySelectorAll('.autocomplete-item');
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIndex = (activeIndex + 1) % visibleItems.length;
                highlightItem(visibleItems);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIndex = (activeIndex - 1 + visibleItems.length) % visibleItems.length;
                highlightItem(visibleItems);
            } else if (e.key === 'Enter') {
                if (activeIndex > -1 && visibleItems[activeIndex]) {
                    e.preventDefault();
                    visibleItems[activeIndex].click();
                }
            } else if (e.key === 'Escape') {
                autocompleteList.classList.add('hidden');
            }
        });

        function highlightItem(items) {
            items.forEach((item, idx) => {
                if (idx === activeIndex) {
                    item.classList.add('bg-emerald-50', 'text-emerald-700');
                } else {
                    item.classList.remove('bg-emerald-50', 'text-emerald-700');
                }
            });
        }

        // AI Message Optimizer Fetch
        const btnGenerate = document.getElementById('btn-generate-ai');
        const aiInstruction = document.getElementById('ai_instruction');

        if (btnGenerate && messageInput) {
            btnGenerate.addEventListener('click', function() {
                const messageContent = messageInput.value.trim();
                const instructionText = aiInstruction ? aiInstruction.value.trim() : '';

                if (!messageContent && !instructionText) {
                    alert('Ketik draf pesan atau isi instruksi AI terlebih dahulu untuk menghasilkan pesan.');
                    return;
                }

                const originalText = btnGenerate.innerHTML;
                btnGenerate.disabled = true;
                btnGenerate.innerHTML = `
                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline-block" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Memproses...
                `;

                fetch('{{ route("dashboard.broadcast.ai-generate") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        message_content: messageInput.value,
                        prompt: aiInstruction ? aiInstruction.value : ''
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(err => { 
                            throw new Error(err.message || 'Gagal terhubung dengan layanan AI.');
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.status === 'success') {
                        messageInput.value = data.content;
                        updateHighlighting();
                        if (aiInstruction) aiInstruction.value = '';
                    } else {
                        alert(data.message || 'Terjadi kesalahan.');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert(err.message || 'Terjadi kesalahan jaringan.');
                })
                .finally(() => {
                    btnGenerate.disabled = false;
                    btnGenerate.innerHTML = originalText;
                });
            });
        }
    }
});
</script>
@endsection
