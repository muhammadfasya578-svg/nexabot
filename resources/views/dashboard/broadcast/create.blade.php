@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="mb-8">
            <a href="{{ route('dashboard.broadcast.index') }}" class="text-slate-500 hover:text-slate-800 text-xs font-bold mb-4 inline-flex items-center gap-1.5 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Campaign
            </a>
            <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight mt-2 mb-2">Buat Broadcast Baru</h1>
            <p class="text-slate-500 text-sm">Atur dan luncurkan campaign broadcast WhatsApp baru</p>
        </div>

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
        <form action="{{ route('dashboard.broadcast.store') }}" method="POST" class="space-y-6">
            @csrf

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
                            placeholder="Contoh: Buletin Bulanan, Kampanye Promo"
                            value="{{ old('campaign_name') }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                    </div>

                    <!-- Pilihan Perangkat -->
                    <div>
                        <label for="device_id" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Perangkat WhatsApp *
                        </label>
                        <select id="device_id" name="device_id" required
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            <option value="">Pilih perangkat...</option>
                            @foreach($devices as $device)
                                <option value="{{ $device->id }}" {{ old('device_id') == $device->id ? 'selected' : '' }}>
                                    {{ $device->phone_number }} - {{ $device->status }}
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
                        <select id="message_type" name="message_type" required onchange="updateMessageTypeUI()"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            <option value="text" {{ old('message_type') == 'text' ? 'selected' : '' }}>Pesan Teks</option>
                            <option value="image" {{ old('message_type') == 'image' ? 'selected' : '' }}>Pesan Gambar</option>
                            <option value="document" {{ old('message_type') == 'document' ? 'selected' : '' }}>Pesan Dokumen</option>
                            <option value="image_caption" {{ old('message_type') == 'image_caption' ? 'selected' : '' }}>Gambar + Keterangan</option>
                            <option value="document_caption" {{ old('message_type') == 'document_caption' ? 'selected' : '' }}>Dokumen + Keterangan</option>
                        </select>
                    </div>

                    <!-- Konten Pesan -->
                    <div>
                        <label for="message_content" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Isi Pesan *
                        </label>
                        <div class="relative">
                            <!-- Input Wrapper with border and styling -->
                            <div class="relative w-full h-48 bg-white border border-slate-200 hover:border-slate-300 focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500/20 rounded-xl shadow-sm transition overflow-hidden">
                                <!-- Backdrop for highlighting -->
                                <div id="backdrop" class="absolute inset-0 px-4 py-3 text-sm text-slate-800 whitespace-pre-wrap break-words pointer-events-none overflow-y-auto overflow-x-hidden font-sans" style="line-height: 1.6; font-size: 14px; margin: 0; box-sizing: border-box; border: 0;"></div>
                                <!-- Raw Textarea on top -->
                                <textarea id="message_content" name="message_content" required
                                    class="absolute inset-0 w-full h-full px-4 py-3 bg-transparent border-0 text-transparent caret-slate-800 focus:outline-none focus:ring-0 text-sm whitespace-pre-wrap break-words resize-none overflow-y-auto overflow-x-hidden font-sans"
                                    style="line-height: 1.6; font-size: 14px; margin: 0; box-sizing: border-box; border: 0; outline: none; -webkit-text-fill-color: transparent;"></textarea>
                            </div>
                            
                            <!-- Autocomplete Dropdown (outside the overflow-hidden box, relative to the outer container) -->
                            <div id="autocomplete-list" class="hidden absolute left-4 bottom-full z-50 bg-white border border-slate-200 rounded-2xl shadow-xl w-48 overflow-hidden mb-2 transition-all duration-150">
                                <div class="p-2.5 border-b border-slate-100 bg-slate-50 text-[9px] font-bold text-slate-400 uppercase tracking-widest">Pilih Variabel</div>
                                <div class="p-1.5 space-y-0.5">
                                    <button type="button" data-val="@name" class="autocomplete-item w-full text-left px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-xl flex items-center gap-2.5 transition">
                                        <span class="text-xs">👤</span> @name
                                    </button>
                                    <button type="button" data-val="@phone" class="autocomplete-item w-full text-left px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-xl flex items-center gap-2.5 transition">
                                        <span class="text-xs">📞</span> @phone
                                    </button>
                                    <button type="button" data-val="@tag" class="autocomplete-item w-full text-left px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-xl flex items-center gap-2.5 transition">
                                        <span class="text-xs">🏷️</span> @tag
                                    </button>
                                    <button type="button" data-val="@my-phone" class="autocomplete-item w-full text-left px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-xl flex items-center gap-2.5 transition">
                                        <span class="text-xs">🤖</span> @my-phone
                                    </button>
                                </div>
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
                        <input type="number" id="message_delay" name="message_delay" min="1" max="60" value="{{ old('message_delay', 3) }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                        <p class="text-xs text-slate-400 mt-2">
                          Jeda waktu antar pengiriman pesan untuk menghindari deteksi spam oleh WhatsApp.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Pemilihan Penerima -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-800 mb-6 flex items-center gap-2">
                    <i data-lucide="users" class="w-5 h-5 text-emerald-600"></i>
                    Penerima
                </h2>

                <div class="space-y-5">
                    <!-- Tipe Penerima -->
                    <div>
                        <label for="recipient_selection_type" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                            Pilih Penerima Berdasarkan *
                        </label>
                        <select id="recipient_selection_type" name="recipient_selection_type" required onchange="updateRecipientTypeUI()"
                            class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            <option value="individual" {{ old('recipient_selection_type') == 'individual' ? 'selected' : '' }}>Kontak Individual</option>
                            <option value="tags" {{ old('recipient_selection_type') == 'tags' ? 'selected' : '' }}>Tag Kontak</option>
                            <option value="all" {{ old('recipient_selection_type') == 'all' ? 'selected' : '' }}>Semua Kontak</option>
                            <option value="filtered" {{ old('recipient_selection_type') == 'filtered' ? 'selected' : '' }}>Difilter Berdasarkan Tipe</option>
                            <option value="imported" {{ old('recipient_selection_type') == 'imported' ? 'selected' : '' }}>Daftar Impor</option>
                        </select>
                    </div>

                    <!-- Kontak Individual -->
                    <div id="individual-contacts" class="hidden">
                        <div class="flex items-center justify-between mb-2.5">
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Pilih Kontak</label>
                            <label class="inline-flex items-center text-xs text-slate-500 cursor-pointer hover:text-slate-800 transition">
                                <input type="checkbox" id="select-all-contacts" class="w-3.5 h-3.5 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500 mr-1.5">
                                <span class="font-semibold text-slate-600">Pilih Semua</span>
                            </label>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-64 overflow-y-auto bg-slate-50 border border-slate-200 p-4 rounded-xl">
                            @foreach($contacts as $contact)
                                <label class="flex items-center text-slate-700 cursor-pointer text-sm font-medium hover:text-slate-900">
                                    <input type="checkbox" name="contact_ids[]" value="{{ $contact->id }}"
                                        class="contact-checkbox w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
                                    <span class="ml-2.5">{{ $contact->name }} <span class="text-slate-400 font-normal">({{ $contact->phone_number }})</span></span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Pilihan Tag -->
                    <div id="tags-selection" class="hidden">
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">Pilih Tag</label>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach($tags as $tag)
                                <label class="inline-flex items-center px-4 py-2 bg-slate-50 border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/20 rounded-full cursor-pointer transition">
                                    <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}"
                                        class="w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
                                    <span class="ml-2 text-sm text-slate-700 font-medium">{{ $tag->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Filter Tipe Kontak -->
                    <div id="contact-types-filter" class="hidden">
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">Penerima</label>
                        <p class="text-slate-500 text-sm">Memilih semua kontak untuk broadcast terfilter</p>
                    </div>
                </div>
            </div>

            <!-- Jadwal -->
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-800 mb-6 flex items-center gap-2">
                    <i data-lucide="clock" class="w-5 h-5 text-emerald-600"></i>
                    Konfigurasi Jadwal
                </h2>

                <div class="space-y-4">
                    <div class="flex flex-col sm:flex-row gap-4">
                        <label class="flex items-center text-slate-700 cursor-pointer text-sm font-semibold">
                            <input type="radio" name="schedule_type" value="now" checked onchange="updateScheduleUI()"
                                class="w-4 h-4 text-emerald-600 border-slate-300 focus:ring-emerald-500">
                            <span class="ml-2">Kirim Sekarang</span>
                        </label>
                        <label class="flex items-center text-slate-700 cursor-pointer text-sm font-semibold">
                            <input type="radio" name="schedule_type" value="later" onchange="updateScheduleUI()"
                                class="w-4 h-4 text-emerald-600 border-slate-300 focus:ring-emerald-500">
                            <span class="ml-2">Jadwalkan Nanti</span>
                        </label>
                    </div>

                    <div id="schedule-later" class="hidden space-y-4 pt-3 border-t border-slate-100">
                        <div>
                            <label for="scheduled_at" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                Tanggal & Waktu Jadwal
                            </label>
                            <input type="datetime-local" id="scheduled_at" name="scheduled_at"
                                value="{{ old('scheduled_at') }}"
                                class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                        </div>

                        <div>
                            <label for="timezone" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                Zona Waktu
                            </label>
                            <select id="timezone" name="timezone"
                                class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                                <option value="UTC" {{ old('timezone') == 'UTC' ? 'selected' : '' }}>UTC</option>
                                <option value="Asia/Jakarta" {{ old('timezone') == 'Asia/Jakarta' ? 'selected' : '' }}>Asia/Jakarta (WIB)</option>
                                <option value="Asia/Bangkok" {{ old('timezone') == 'Asia/Bangkok' ? 'selected' : '' }}>Asia/Bangkok</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aksi -->
            <div class="flex flex-col sm:flex-row gap-4 pt-2">
                <button type="submit" name="send_now" value="1"
                    class="flex-1 px-6 py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 shadow-md shadow-emerald-500/10 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                    Buat & Kirim Sekarang
                </button>
                <button type="submit"
                    class="flex-1 px-6 py-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition duration-200 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                    Simpan Sebagai Draf
                </button>
                <a href="{{ route('dashboard.broadcast.index') }}"
                    class="px-6 py-3.5 border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-bold text-xs transition duration-200 text-center">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function updateMessageTypeUI() {
    // Dipakai jika ada form upload dinamis
}

function updateRecipientTypeUI() {
    const type = document.getElementById('recipient_selection_type').value;
    
    document.getElementById('individual-contacts').classList.add('hidden');
    document.getElementById('tags-selection').classList.add('hidden');
    document.getElementById('contact-types-filter').classList.add('hidden');
    
    if (type === 'individual') {
        document.getElementById('individual-contacts').classList.remove('hidden');
    } else if (type === 'tags') {
        document.getElementById('tags-selection').classList.remove('hidden');
    } else if (type === 'filtered') {
        document.getElementById('contact-types-filter').classList.remove('hidden');
    }
}

function updateScheduleUI() {
    const type = document.querySelector('input[name="schedule_type"]:checked').value;
    document.getElementById('schedule-later').classList.toggle('hidden', type === 'now');
}

// Autocomplete and Highlight Logic
document.addEventListener('DOMContentLoaded', () => {
    updateRecipientTypeUI();
    updateScheduleUI();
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
            .replace(/@name\b/g, '<span class="bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-sm">@name</span>')
            .replace(/@phone\b/g, '<span class="bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-sm">@phone</span>')
            .replace(/@tag\b/g, '<span class="bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-sm">@tag</span>')
            .replace(/@my-phone\b/g, '<span class="bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-sm">@my-phone</span>')
            .replace(/@my_phone\b/g, '<span class="bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-sm">@my_phone</span>');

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

        // Select All Contacts Handler
        const selectAllCheckbox = document.getElementById('select-all-contacts');
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                const checkboxes = document.querySelectorAll('.contact-checkbox');
                checkboxes.forEach(cb => {
                    cb.checked = this.checked;
                });
            });

            // Update Select All state when individual checkboxes are checked/unchecked
            const checkboxes = document.querySelectorAll('.contact-checkbox');
            checkboxes.forEach(cb => {
                cb.addEventListener('change', function() {
                    const total = checkboxes.length;
                    const checked = document.querySelectorAll('.contact-checkbox:checked').length;
                    selectAllCheckbox.checked = (total === checked);
                });
            });
        }
    }
});
</script>
@endsection
