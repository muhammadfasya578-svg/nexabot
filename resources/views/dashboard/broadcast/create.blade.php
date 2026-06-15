@extends('dashboard.layout')

@section('content')
    <style>
        #rich-editor:empty::before {
            content: attr(placeholder);
            color: #94a3b8;
            pointer-events: none;
            display: block;
        }

        #rich-editor ul {
            list-style-type: disc !important;
            padding-left: 1.5rem !important;
            margin-top: 0.5rem !important;
            margin-bottom: 0.5rem !important;
        }

        #rich-editor ol {
            list-style-type: decimal !important;
            padding-left: 1.5rem !important;
            margin-top: 0.5rem !important;
            margin-bottom: 0.5rem !important;
        }

        #rich-editor li {
            display: list-item !important;
        }
    </style>
    <div class="min-h-screen bg-slate-50 p-4 md:p-8">
        <div class="max-w-4xl mx-auto">
            <!-- Header -->
            <div class="mb-8">
                <a href="{{ route('dashboard.broadcast.index') }}"
                    class="text-slate-500 hover:text-slate-800 text-xs font-bold mb-4 inline-flex items-center gap-1.5 transition">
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
                            <label for="campaign_name"
                                class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                Nama Kampanye *
                            </label>
                            <input type="text" id="campaign_name" name="campaign_name" required
                                placeholder="Contoh: Buletin Bulanan, Kampanye Promo" value="{{ old('campaign_name') }}"
                                class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                        </div>

                        <!-- Pilihan Perangkat -->
                        <div>
                            <label for="device_id"
                                class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                Perangkat WhatsApp *
                            </label>
                            <select id="device_id" name="device_id" required
                                class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                                <option value="">Pilih perangkat...</option>
                                @foreach($devices as $device)
                                    <option value="{{ $device->id }}" {{ old('device_id') == $device->id ? 'selected' : '' }}>
                                        {{ explode('@', $device->phone_number)[0] }} - {{ $device->status }}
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
                        <!-- Media Attachment -->
                        <div>
                            <label for="media_url"
                                class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                File Media / Lampiran (Gambar/Dokumen/Video/Audio)
                            </label>
                            <div class="flex items-center gap-3">
                                <div class="relative flex-1">
                                    <input type="text" id="media_url" name="media_url"
                                        placeholder="Tempel tautan file atau unggah secara langsung..."
                                        value="{{ old('media_url') }}"
                                        class="w-full pl-4 pr-12 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                                    <button type="button" id="btn-upload-media"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-emerald-500 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                                            stroke-linejoin="round" class="w-4 h-4">
                                            <path
                                                d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48" />
                                        </svg>
                                    </button>
                                    <input type="file" id="media-file-input" class="hidden"
                                        accept="image/*,video/*,audio/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                                </div>
                            </div>

                            <!-- Uploading Indicator -->
                            <div id="media-uploading-indicator"
                                class="hidden mt-2 flex items-center gap-2 text-xs font-medium text-emerald-600">
                                <svg class="animate-spin h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                    </path>
                                </svg>
                                <span>Mengunggah file...</span>
                            </div>

                            <!-- Thumbnail/File Preview -->
                            <div id="media-preview-container"
                                class="hidden mt-3 relative flex items-center gap-3 border border-slate-200 rounded-xl bg-slate-50 p-2.5 shadow-sm max-w-md">
                                <!-- Image Preview Element -->
                                <div id="preview-image-wrapper"
                                    class="hidden relative h-16 w-16 min-w-16 rounded-lg overflow-hidden border border-slate-200 bg-white">
                                    <img id="media-preview-img" src="" class="h-full w-full object-cover">
                                </div>

                                <!-- Document/Generic File Icon -->
                                <div id="preview-doc-wrapper"
                                    class="hidden h-12 w-12 min-w-12 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>

                                <!-- File Name / Link Info -->
                                <div class="flex-1 min-w-0 pr-6">
                                    <p id="preview-file-name" class="text-xs font-bold text-slate-700 truncate"></p>
                                    <a id="preview-file-link" href="#" target="_blank"
                                        class="text-[10px] font-semibold text-emerald-600 hover:text-emerald-700 hover:underline inline-flex items-center gap-1 mt-0.5">
                                        Lihat File
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                    </a>
                                </div>

                                <!-- Remove Button -->
                                <button type="button" id="btn-remove-media"
                                    class="absolute top-2 right-2 bg-slate-200 hover:bg-rose-500 hover:text-white text-slate-500 rounded-full p-1 transition shadow-sm">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Konten Pesan -->
                        <div>
                            <label for="message_content"
                                class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                Isi Pesan
                            </label>

                            <!-- Formatting Toolbar -->
                            <div
                                class="flex items-center gap-1 bg-slate-50 border border-slate-200 border-b-0 rounded-t-xl px-3 py-1.5 flex-wrap">
                                <button type="button" id="editor-btn-bold" onmousedown="event.preventDefault()"
                                    onclick="execEditorCommand('bold')" title="Tebal (Bold)"
                                    class="h-7 w-7 flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                    <i data-lucide="bold" class="w-3.5 h-3.5"></i>
                                </button>
                                <button type="button" id="editor-btn-italic" onmousedown="event.preventDefault()"
                                    onclick="execEditorCommand('italic')" title="Miring (Italic)"
                                    class="h-7 w-7 flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                    <i data-lucide="italic" class="w-3.5 h-3.5"></i>
                                </button>
                                <button type="button" id="editor-btn-strikethrough" onmousedown="event.preventDefault()"
                                    onclick="execEditorCommand('underline')" title="Coret (Strikethrough)"
                                    class="h-7 w-7 flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                    <i data-lucide="strikethrough" class="w-3.5 h-3.5"></i>
                                </button>
                                <div class="h-4 w-px bg-slate-200 mx-1"></div>
                                <button type="button" id="editor-btn-code" onmousedown="event.preventDefault()"
                                    onclick="execEditorCommand('code')" title="Monospace (Kode)"
                                    class="h-7 w-7 flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                    <i data-lucide="code" class="w-3.5 h-3.5"></i>
                                </button>
                                <button type="button" id="editor-btn-link" onmousedown="event.preventDefault()"
                                    onclick="execEditorCommand('link')" title="Tautan / Link"
                                    class="h-7 w-7 flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                    <i data-lucide="link" class="w-3.5 h-3.5"></i>
                                </button>
                                <div class="h-4 w-px bg-slate-200 mx-1"></div>
                                <button type="button" id="editor-btn-bullet" onmousedown="event.preventDefault()"
                                    onclick="execEditorCommand('insertUnorderedList')" title="Daftar Simbol (Bullet List)"
                                    class="h-7 w-7 flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                    <i data-lucide="list" class="w-3.5 h-3.5"></i>
                                </button>
                                <button type="button" id="editor-btn-number" onmousedown="event.preventDefault()"
                                    onclick="execEditorCommand('insertOrderedList')" title="Daftar Angka (Numbered List)"
                                    class="h-7 w-7 flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                    <i data-lucide="list-ordered" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>

                            <div class="relative">
                                <!-- Rich Editor Container -->
                                <div
                                    class="relative w-full h-48 bg-white border border-slate-200 hover:border-slate-300 focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500/20 rounded-b-xl shadow-sm transition overflow-y-auto">
                                    <div id="rich-editor" contenteditable="true"
                                        class="w-full min-h-full px-4 py-3 text-sm text-slate-800 focus:outline-none font-sans"
                                        style="line-height: 1.6; font-size: 14px; outline: none;"
                                        placeholder="Ketik pesan Anda di sini. Gunakan @ untuk memanggil variabel personalisasi.">
                                    </div>
                                </div>
                                <textarea id="message_content" name="message_content"
                                    class="hidden">{{ old('message_content') }}</textarea>

                                <!-- Autocomplete Dropdown (outside the overflow-hidden box, relative to the outer container) -->
                                <div id="autocomplete-list"
                                    class="hidden absolute left-4 bottom-full z-50 bg-white border border-slate-200 rounded-xl shadow-lg w-48 overflow-hidden mb-2 transition-all duration-150">
                                    <div
                                        class="p-2 border-b border-slate-100 bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                        Pilih Variabel</div>
                                    <button type="button" data-val="@name"
                                        class="autocomplete-item w-full text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 flex items-center gap-2">
                                        <span>👤</span> @name
                                    </button>
                                    <button type="button" data-val="@phone"
                                        class="autocomplete-item w-full text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 flex items-center gap-2">
                                        <span>📞</span> @phone
                                    </button>
                                    <button type="button" data-val="@tag"
                                        class="autocomplete-item w-full text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 flex items-center gap-2">
                                        <span>🏷️</span> @tag
                                    </button>
                                    <button type="button" data-val="@my-phone"
                                        class="autocomplete-item w-full text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 flex items-center gap-2">
                                        <span>🤖</span> @my-phone
                                    </button>
                                </div>
                            </div>
                            <div class="mt-3 p-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-500">
                                💡 <span class="font-bold text-slate-700">Tip:</span> Ketik <code
                                    class="bg-white border border-slate-200 px-1 py-0.5 rounded font-mono text-emerald-600">@name</code>,
                                <code
                                    class="bg-white border border-slate-200 px-1 py-0.5 rounded font-mono text-emerald-600">@phone</code>,
                                <code
                                    class="bg-white border border-slate-200 px-1 py-0.5 rounded font-mono text-emerald-600">@tag</code>,
                                atau <code
                                    class="bg-white border border-slate-200 px-1 py-0.5 rounded font-mono text-emerald-600">@my-phone</code>
                                untuk mempersonalisasi pesan Anda secara otomatis.
                            </div>

                            <!-- AI Message Optimizer -->
                            <div
                                class="mt-4 p-4 border border-purple-100 rounded-xl bg-purple-50/30 flex flex-col md:flex-row gap-3 items-end">
                                <div class="flex-1 w-full">
                                    <label for="ai_instruction"
                                        class="block text-[10px] font-bold text-purple-900 uppercase tracking-wider mb-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                d="M13 10V3L4 14h7v7l9-11h-7z" />
                                        </svg>
                                        Tulis Pesan dengan AI (Opsional)
                                    </label>
                                    <input type="text" id="ai_instruction"
                                        placeholder="Contoh: Bikin lebih ramah, tambahkan diskon 10%, atau buat lebih formal..."
                                        class="w-full px-3.5 py-2.5 bg-white border border-purple-200/60 hover:border-purple-300 rounded-xl text-slate-800 placeholder-slate-400 focus:outline-none focus:border-purple-500 focus:ring-1 focus:ring-purple-500/20 text-xs shadow-sm transition">
                                </div>
                                <button type="button" id="btn-generate-ai"
                                    class="px-5 py-2.5 bg-purple-600 hover:bg-purple-700 text-white rounded-xl font-bold text-xs transition duration-200 shadow-md shadow-purple-500/10 flex items-center justify-center gap-2 shrink-0 h-[38px] w-full md:w-auto">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                    </svg>
                                    Optimalkan via AI
                                </button>
                            </div>
                        </div>

                        <!-- Jeda Pesan -->
                        <div>
                            <label for="message_delay"
                                class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                Jeda Pengiriman Pesan (detik)
                            </label>
                            <input type="number" id="message_delay" name="message_delay" min="1" max="60"
                                value="{{ old('message_delay', 3) }}"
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
                            <label for="recipient_selection_type"
                                class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                Pilih Penerima Berdasarkan *
                            </label>
                            <select id="recipient_selection_type" name="recipient_selection_type" required
                                onchange="updateRecipientTypeUI()"
                                class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                                <option value="individual" {{ old('recipient_selection_type') == 'individual' ? 'selected' : '' }}>Kontak Individual</option>
                                <option value="tags" {{ old('recipient_selection_type') == 'tags' ? 'selected' : '' }}>Tag
                                    Kontak</option>
                                <option value="all" {{ old('recipient_selection_type') == 'all' ? 'selected' : '' }}>Semua
                                    Kontak</option>
                                <option value="filtered" {{ old('recipient_selection_type') == 'filtered' ? 'selected' : '' }}>Difilter Berdasarkan Tipe</option>
                                <option value="imported" {{ old('recipient_selection_type') == 'imported' ? 'selected' : '' }}>Daftar Impor</option>
                            </select>
                        </div>

                        <!-- Kontak Individual -->
                        <div id="individual-contacts" class="hidden">
                            <div class="flex items-center justify-between mb-2.5">
                                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Pilih
                                    Kontak</label>
                                <label
                                    class="inline-flex items-center text-xs text-slate-500 cursor-pointer hover:text-slate-800 transition">
                                    <input type="checkbox" id="select-all-contacts"
                                        class="w-3.5 h-3.5 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500 mr-1.5">
                                    <span class="font-semibold text-slate-600">Pilih Semua</span>
                                </label>
                            </div>
                            <div
                                class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-64 overflow-y-auto bg-slate-50 border border-slate-200 p-4 rounded-xl">
                                @foreach($contacts as $contact)
                                    <label
                                        class="flex items-center text-slate-700 cursor-pointer text-sm font-medium hover:text-slate-900">
                                        <input type="checkbox" name="contact_ids[]" value="{{ $contact->id }}"
                                            class="contact-checkbox w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
                                        <span class="ml-2.5">{{ $contact->name }} <span
                                                class="text-slate-400 font-normal">({{ explode('@', $contact->phone_number)[0] }})</span></span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Pilihan Tag -->
                        <div id="tags-selection" class="hidden">
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">Pilih
                                Tag</label>
                            <div class="flex flex-wrap gap-2.5">
                                @foreach($tags as $tag)
                                    <label
                                        class="inline-flex items-center px-4 py-2 bg-slate-50 border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/20 rounded-full cursor-pointer transition">
                                        <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}"
                                            class="w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
                                        <span class="ml-2 text-sm text-slate-700 font-medium">{{ $tag->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Filter Tipe Kontak -->
                        <div id="contact-types-filter" class="hidden">
                            <label
                                class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">Penerima</label>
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
                                <label for="scheduled_at"
                                    class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                    Tanggal & Waktu Jadwal
                                </label>
                                <input type="datetime-local" id="scheduled_at" name="scheduled_at"
                                    value="{{ old('scheduled_at') }}"
                                    class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                            </div>

                            <div>
                                <label for="timezone"
                                    class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                    Zona Waktu
                                </label>
                                <select id="timezone" name="timezone"
                                    class="w-full px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                                    <option value="UTC" {{ old('timezone') == 'UTC' ? 'selected' : '' }}>UTC</option>
                                    <option value="Asia/Jakarta" {{ old('timezone') == 'Asia/Jakarta' ? 'selected' : '' }}>
                                        Asia/Jakarta (WIB)</option>
                                    <option value="Asia/Bangkok" {{ old('timezone') == 'Asia/Bangkok' ? 'selected' : '' }}>
                                        Asia/Bangkok</option>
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        Buat & Kirim Sekarang
                    </button>
                    <button type="submit"
                        class="flex-1 px-6 py-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition duration-200 flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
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

        // Helper to escape HTML characters
        function escapeHTML(str) {
            return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        // Convert HTML inside rich-editor to WhatsApp Markdown
        window.convertHtmlToMarkdown = function (html) {
            if (!html || html === '<br>' || html === '<div><br></div>') return '';

            let temp = document.createElement('div');
            temp.innerHTML = html;

            function process(node) {
                if (node.nodeType === Node.TEXT_NODE) {
                    return node.textContent;
                }

                let content = '';
                node.childNodes.forEach(child => {
                    content += process(child);
                });

                // Treat variable spans as plain text (e.g. @name)
                if (node.nodeType === Node.ELEMENT_NODE && node.classList.contains('var-badge')) {
                    return node.textContent.trim();
                }

                const tag = node.tagName ? node.tagName.toLowerCase() : '';
                switch (tag) {
                    case 'b':
                    case 'strong':
                        return content.trim() ? `*${content}*` : '';
                    case 'i':
                    case 'em':
                        return content.trim() ? `_${content}_` : '';
                    case 'strike':
                    case 's':
                    case 'del':
                    case 'u':
                        return content.trim() ? `~${content}~` : '';
                    case 'code':
                    case 'pre':
                        return content.trim() ? `\`\`\`${content}\`\`\`` : '';
                    case 'a':
                        return node.getAttribute('href') || content;
                    case 'li':
                        const parentTag = node.parentNode ? node.parentNode.tagName.toLowerCase() : '';
                        if (parentTag === 'ol') {
                            const idx = Array.from(node.parentNode.children).indexOf(node) + 1;
                            return `${idx}. ${content}\n`;
                        }
                        return `- ${content}\n`;
                    case 'ul':
                    case 'ol':
                        return `${content}\n`;
                    case 'div':
                    case 'p':
                        return content.trim() ? `\n${content}` : '\n';
                    case 'br':
                        return '\n';
                    default:
                        return content;
                }
            }

            let result = process(temp);
            return result
                .replace(/\r\n/g, '\n')
                .replace(/\n{3,}/g, '\n\n')
                .trim();
        };

        // Convert WhatsApp Markdown to HTML for rich-editor
        window.convertMarkdownToHtml = function (markdown) {
            if (!markdown) return '';

            let html = escapeHTML(markdown);

            html = html
                .replace(/@name\b/g, '<span class="bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] rounded font-normal text-sm var-badge" contenteditable="false">@name</span>')
                .replace(/@phone\b/g, '<span class="bg-emerald-550 bg-emerald-50 border border-emerald-250 text-emerald-600 font-sans px-1 rounded text-sm font-semibold var-badge" contenteditable="false">@phone</span>')
                .replace(/@tag\b/g, '<span class="bg-emerald-550 bg-emerald-50 border border-emerald-250 text-emerald-600 font-sans px-1 rounded text-sm font-semibold var-badge" contenteditable="false">@tag</span>')
                .replace(/@my-phone\b/g, '<span class="bg-emerald-550 bg-emerald-50 border border-emerald-250 text-emerald-600 font-sans px-1 rounded text-sm font-semibold var-badge" contenteditable="false">@my-phone</span>')
                .replace(/@my_phone\b/g, '<span class="bg-emerald-550 bg-emerald-50 border border-emerald-250 text-emerald-600 font-sans px-1 rounded text-sm font-semibold var-badge" contenteditable="false">@my_phone</span>');

            html = html.replace(/\*(.*?)\*/g, '<strong>$1</strong>');
            html = html.replace(/_(.*?)_/g, '<em>$1</em>');
            html = html.replace(/~(.*?)~/g, '<strike>$1</strike>');
            html = html.replace(/```([\s\S]*?)```/g, '<code class="bg-slate-100 border border-slate-200 px-[2px] rounded text-slate-700 font-mono text-xs">$1</code>');
            html = html.replace(/\n/g, '<br>');

            return html;
        };

        // Update toolbar highlights
        window.updateToolbarHighlights = function () {
            const selection = window.getSelection();
            if (!selection.rangeCount) return;

            const richEditor = document.getElementById('rich-editor');
            if (!richEditor || !richEditor.contains(selection.anchorNode)) {
                return;
            }

            const buttons = {
                bold: { el: document.getElementById('editor-btn-bold'), active: document.queryCommandState('bold') },
                italic: { el: document.getElementById('editor-btn-italic'), active: document.queryCommandState('italic') },
                strikethrough: { el: document.getElementById('editor-btn-strikethrough'), active: document.queryCommandState('strikeThrough') },
                code: { el: document.getElementById('editor-btn-code'), active: !!(selection.anchorNode.parentElement && selection.anchorNode.parentElement.closest('code')) },
                link: { el: document.getElementById('editor-btn-link'), active: !!(selection.anchorNode.parentElement && selection.anchorNode.parentElement.closest('a')) },
                bullet: { el: document.getElementById('editor-btn-bullet'), active: document.queryCommandState('insertUnorderedList') },
                number: { el: document.getElementById('editor-btn-number'), active: document.queryCommandState('insertOrderedList') }
            };

            Object.entries(buttons).forEach(([key, btnInfo]) => {
                const btn = btnInfo.el;
                if (!btn) return;

                if (btnInfo.active) {
                    btn.classList.add('bg-emerald-100', 'text-emerald-700');
                    btn.classList.remove('hover:bg-slate-200', 'text-slate-700');
                } else {
                    btn.classList.remove('bg-emerald-100', 'text-emerald-700');
                    btn.classList.add('hover:bg-slate-200', 'text-slate-700');
                }
            });
        };

        // Style exec editor command
        window.execEditorCommand = function (command, value = null) {
            const richEditor = document.getElementById('rich-editor');
            const messageInput = document.getElementById('message_content');
            if (!richEditor) return;
            richEditor.focus();

            if (command === 'code') {
                const selection = window.getSelection();
                if (!selection.rangeCount) return;
                const range = selection.getRangeAt(0);

                let container = range.commonAncestorContainer;
                if (container.nodeType === Node.TEXT_NODE) {
                    container = container.parentNode;
                }
                const codeNode = container.closest('code');

                if (codeNode) {
                    // Unwrap the code tag
                    const parent = codeNode.parentNode;
                    const childNodes = Array.from(codeNode.childNodes);
                    const fragment = document.createDocumentFragment();
                    childNodes.forEach(child => fragment.appendChild(child));

                    parent.replaceChild(fragment, codeNode);

                    if (childNodes.length > 0) {
                        const newRange = document.createRange();
                        newRange.setStartBefore(childNodes[0]);
                        newRange.setEndAfter(childNodes[childNodes.length - 1]);
                        selection.removeAllRanges();
                        selection.addRange(newRange);
                    }
                } else {
                    const codeElement = document.createElement('code');
                    codeElement.className = "bg-slate-100 border border-slate-200 px-[2px] rounded text-slate-700 font-mono text-xs";

                    if (range.collapsed) {
                        codeElement.innerHTML = '&#8203;';
                        range.insertNode(codeElement);
                        const newRange = document.createRange();
                        newRange.setStart(codeElement.firstChild, 1);
                        newRange.collapse(true);
                        selection.removeAllRanges();
                        selection.addRange(newRange);
                    } else {
                        codeElement.appendChild(range.extractContents());
                        range.insertNode(codeElement);
                    }
                }
            } else if (command === 'link') {
                const selection = window.getSelection();
                if (!selection.rangeCount) return;
                const range = selection.getRangeAt(0);

                let container = range.commonAncestorContainer;
                if (container.nodeType === Node.TEXT_NODE) {
                    container = container.parentNode;
                }
                const linkNode = container.closest('a');

                if (linkNode) {
                    document.execCommand('unlink', false, null);
                } else {
                    const url = prompt('Masukkan URL tautan:', 'https://');
                    if (url) {
                        document.execCommand('createLink', false, url);
                    }
                }
            } else if (command === 'underline') {
                document.execCommand('strikeThrough', false, null);
            } else {
                document.execCommand(command, false, value);
            }

            if (messageInput) {
                messageInput.value = convertHtmlToMarkdown(richEditor.innerHTML);
            }

            if (window.updateToolbarHighlights) {
                window.updateToolbarHighlights();
            }
        };

        document.addEventListener('DOMContentLoaded', () => {
            updateRecipientTypeUI();
            updateScheduleUI();

            document.addEventListener('selectionchange', () => {
                if (window.updateToolbarHighlights) {
                    window.updateToolbarHighlights();
                }
            });

            if (window.lucide) {
                window.lucide.createIcons();
            }

            const richEditor = document.getElementById('rich-editor');
            const messageInput = document.getElementById('message_content');
            const autocompleteList = document.getElementById('autocomplete-list');

            if (richEditor && messageInput) {
                // Initial setup
                if (messageInput.value) {
                    richEditor.innerHTML = convertMarkdownToHtml(messageInput.value);
                }

                richEditor.addEventListener('input', () => {
                    messageInput.value = convertHtmlToMarkdown(richEditor.innerHTML);
                });
            }

            if (richEditor && autocompleteList) {
                // Show autocomplete list on typing '@'
                richEditor.addEventListener('input', function () {
                    const selection = window.getSelection();
                    if (!selection.rangeCount) return;
                    const range = selection.getRangeAt(0);

                    const preCaretRange = range.cloneRange();
                    preCaretRange.selectNodeContents(richEditor);
                    preCaretRange.setEnd(range.endContainer, range.endOffset);
                    const textBeforeCaret = preCaretRange.toString();

                    const lastAtIndex = textBeforeCaret.lastIndexOf('@');
                    if (lastAtIndex !== -1 && (lastAtIndex === 0 || textBeforeCaret[lastAtIndex - 1] === ' ' || textBeforeCaret[lastAtIndex - 1] === '\n')) {
                        const textAfterAt = textBeforeCaret.substring(lastAtIndex + 1);
                        if (!textAfterAt.includes(' ')) {
                            autocompleteList.classList.remove('hidden');
                            return;
                        }
                    }
                    autocompleteList.classList.add('hidden');
                });

                // Close on click outside
                document.addEventListener('click', function (e) {
                    if (!richEditor.contains(e.target) && !autocompleteList.contains(e.target)) {
                        autocompleteList.classList.add('hidden');
                    }
                });

                // Click Selection
                const items = autocompleteList.querySelectorAll('.autocomplete-item');
                items.forEach(item => {
                    item.addEventListener('click', function () {
                        const val = this.getAttribute('data-val');
                        richEditor.focus();

                        const selection = window.getSelection();
                        if (!selection.rangeCount) return;
                        const range = selection.getRangeAt(0);

                        const preCaretRange = range.cloneRange();
                        preCaretRange.selectNodeContents(richEditor);
                        preCaretRange.setEnd(range.endContainer, range.endOffset);
                        const textBeforeCaret = preCaretRange.toString();
                        const lastAtIndex = textBeforeCaret.lastIndexOf('@');
                        const lengthToDelete = textBeforeCaret.length - lastAtIndex;

                        for (let i = 0; i < lengthToDelete; i++) {
                            document.execCommand('delete', false, null);
                        }

                        const badge = document.createElement('span');
                        badge.className = "bg-emerald-550 bg-emerald-50 border border-emerald-250 text-emerald-600 font-sans px-1 rounded text-sm font-semibold mx-0.5 var-badge";
                        badge.setAttribute('contenteditable', 'false');
                        badge.innerText = val;

                        range.insertNode(badge);

                        const space = document.createTextNode(' ');
                        badge.parentNode.insertBefore(space, badge.nextSibling);

                        const newRange = document.createRange();
                        newRange.setStartAfter(space);
                        newRange.collapse(true);
                        selection.removeAllRanges();
                        selection.addRange(newRange);

                        autocompleteList.classList.add('hidden');
                        messageInput.value = convertHtmlToMarkdown(richEditor.innerHTML);
                    });
                });

                // Keyboard Navigation
                let activeIndex = -1;
                richEditor.addEventListener('keydown', function (e) {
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
            }

            // Media upload logic
            const btnUpload = document.getElementById('btn-upload-media');
            const fileInput = document.getElementById('media-file-input');
            const mediaUrlInput = document.getElementById('media_url');
            const previewContainer = document.getElementById('media-preview-container');
            const previewImg = document.getElementById('media-preview-img');
            const btnRemove = document.getElementById('btn-remove-media');
            const uploadingIndicator = document.getElementById('media-uploading-indicator');

            function updatePreview() {
                const url = mediaUrlInput.value;
                if (url) {
                    const fileName = url.substring(url.lastIndexOf('/') + 1);
                    document.getElementById('preview-file-name').textContent = fileName;
                    document.getElementById('preview-file-link').href = url;

                    const isImage = url.match(/\.(jpeg|jpg|gif|png|webp|bmp)$/i) ||
                        (url.includes('automation_uploads') && !url.match(/\.(pdf|doc|docx|xls|xlsx|ppt|pptx|zip|txt|mp3|wav|mp4|avi)$/i));

                    if (isImage) {
                        previewImg.src = url;
                        document.getElementById('preview-image-wrapper').classList.remove('hidden');
                        document.getElementById('preview-doc-wrapper').classList.add('hidden');
                    } else {
                        document.getElementById('preview-image-wrapper').classList.add('hidden');
                        document.getElementById('preview-doc-wrapper').classList.remove('hidden');
                    }

                    previewContainer.classList.remove('hidden');
                } else {
                    previewContainer.classList.add('hidden');
                }
            }

            if (btnUpload && fileInput) {
                btnUpload.addEventListener('click', () => fileInput.click());

                fileInput.addEventListener('change', function (e) {
                    const file = e.target.files[0];
                    if (!file) return;

                    uploadingIndicator.classList.remove('hidden');
                    const formData = new FormData();
                    formData.append('file', file);

                    fetch('{{ route('dashboard.broadcast.upload-media') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: formData
                    })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                mediaUrlInput.value = data.url;
                                updatePreview();
                            } else {
                                alert(data.error || 'Gagal mengupload file.');
                            }
                        })
                        .catch(err => {
                            console.error(err);
                            alert('Terjadi kesalahan saat mengupload file.');
                        })
                        .finally(() => {
                            uploadingIndicator.classList.add('hidden');
                        });
                });
            }

            if (btnRemove) {
                btnRemove.addEventListener('click', () => {
                    mediaUrlInput.value = '';
                    updatePreview();
                });
            }

            if (mediaUrlInput) {
                mediaUrlInput.addEventListener('input', updatePreview);
                updatePreview();
            }

            // AI Message Optimizer Fetch
            const btnGenerate = document.getElementById('btn-generate-ai');
            const aiInstruction = document.getElementById('ai_instruction');

            if (btnGenerate && messageInput && richEditor) {
                btnGenerate.addEventListener('click', function () {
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
                                richEditor.innerHTML = convertMarkdownToHtml(data.content);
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
                selectAllCheckbox.addEventListener('change', function () {
                    const checkboxes = document.querySelectorAll('.contact-checkbox');
                    checkboxes.forEach(cb => {
                        cb.checked = this.checked;
                    });
                });

                // Update Select All state when individual checkboxes are checked/unchecked
                const checkboxes = document.querySelectorAll('.contact-checkbox');
                checkboxes.forEach(cb => {
                    cb.addEventListener('change', function () {
                        const total = checkboxes.length;
                        const checked = document.querySelectorAll('.contact-checkbox:checked').length;
                        selectAllCheckbox.checked = (total === checked);
                    });
                });
            }
        });
    </script>
@endsection