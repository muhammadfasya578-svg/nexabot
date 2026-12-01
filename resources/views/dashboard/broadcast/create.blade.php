@extends('dashboard.layout')

@section('content')
<style>
#rich-editor:empty::before,
.rich-editor-area:empty::before {
    content: attr(placeholder);
    color: #64748b;
    pointer-events: none;
    display: block;
}
#rich-editor ul,
.rich-editor-area ul {
    list-style-type: disc !important;
    padding-left: 1.5rem !important;
    margin-top: 0.5rem !important;
    margin-bottom: 0.5rem !important;
}
#rich-editor ol,
.rich-editor-area ol {
    list-style-type: decimal !important;
    padding-left: 1.5rem !important;
    margin-top: 0.5rem !important;
    margin-bottom: 0.5rem !important;
}
#rich-editor li,
.rich-editor-area li {
    display: list-item !important;
}
.broadcast-form button,
.broadcast-form a[href],
.broadcast-form select,
.broadcast-form input[type="checkbox"],
.broadcast-form input[type="radio"] {
    cursor: pointer;
}
.broadcast-form button:disabled {
    cursor: not-allowed;
    opacity: 0.6;
}
.broadcast-form :is(button, a[href], input, select, [contenteditable="true"]):focus-visible {
    outline: 2px solid #047857;
    outline-offset: 2px;
}
</style>

<div class="space-y-6 animate-fadeIn">
        <!-- Header -->
        <div>
            <a href="{{ route('dashboard.broadcast.index') }}"
               class="text-slate-500 hover:text-slate-900 text-xs font-bold mb-2 inline-flex items-center gap-1.5 transition rounded">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Kembali ke Campaign</span>
            </a>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Buat Broadcast Baru</h1>
            <p class="text-slate-500 text-xs sm:text-sm mt-1 font-medium">Atur pesan, target penerima, dan jadwal pengiriman kampanye WhatsApp Anda.</p>
        </div>

        <!-- Server Validation Errors -->
        @if ($errors->any())
            <div class="mb-6 p-4 bg-rose-50 border border-rose-200 rounded-xl" role="alert">
                <h2 class="text-rose-800 font-bold mb-2 text-sm">Kesalahan Validasi</h2>
                <ul class="list-disc list-inside text-rose-700 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-sm font-medium" role="alert">
                {{ session('error') }}
            </div>
        @endif

        <!-- Inline Client Error Banner (replaces browser alert()) -->
        <div id="broadcast-inline-alert" class="hidden mb-6 p-4 bg-rose-50 border border-rose-200 rounded-xl flex items-start justify-between gap-3" role="alert">
            <p id="broadcast-inline-alert-text" class="text-sm font-medium text-rose-800"></p>
            <button type="button" id="broadcast-inline-alert-close" aria-label="Tutup pesan kesalahan"
                    class="min-h-[44px] min-w-[44px] -my-2 -mr-2 inline-flex items-center justify-center text-rose-700 hover:bg-rose-100 rounded-lg">
                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Form (2-Column Desktop Layout) -->
        <form action="{{ route('dashboard.broadcast.store') }}" method="POST" class="broadcast-form">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left Column: Campaign Info & Messages -->
                <div class="lg:col-span-7 space-y-6">
                    <!-- Detail Kampanye -->
                    <section class="bg-white border border-slate-100 rounded-2xl shadow-sm p-5 md:p-6">
                        <h2 class="text-base font-extrabold text-slate-900 mb-4 pb-3 border-b border-slate-100">Detail Kampanye</h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="campaign_name" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Nama Kampanye *
                                </label>
                                <input type="text" id="campaign_name" name="campaign_name" required
                                       value="{{ old('campaign_name') }}"
                                       placeholder="cth. Penjualan Musim Panas 2026"
                                       class="w-full h-11 px-3.5 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-900 placeholder-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 text-sm transition">
                            </div>

                            <div>
                                <label for="device_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Perangkat WhatsApp *
                                </label>
                                <select id="device_id" name="device_id" required
                                        class="w-full h-11 px-3.5 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 text-sm transition">
                                    <option value="">Pilih Perangkat</option>
                                    @foreach($devices as $device)
                                        <option value="{{ $device->id }}" {{ old('device_id') == $device->id ? 'selected' : '' }}>
                                            {{ explode('@', $device->phone_number)[0] }} ({{ $device->status }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </section>

                    <!-- Isi Pesan -->
                    <section class="bg-white border border-slate-100 rounded-2xl shadow-sm p-5 md:p-6">
                        <h2 class="text-base font-extrabold text-slate-900 mb-4 pb-3 border-b border-slate-100">Isi Pesan</h2>

                        <div class="space-y-5">
                            <!-- Media Attachment (Pesan 1) -->
                            <div>
                                <label for="media_url" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    File Media / Lampiran (Gambar, Dokumen, Video, Audio)
                                </label>
                                <div class="flex items-center gap-2">
                                    <input type="text" id="media_url" name="media_url"
                                           placeholder="Tempel URL file atau klik tombol unggah..."
                                           value="{{ old('media_url') }}"
                                           class="flex-1 h-11 px-3.5 py-2.5 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-slate-900 placeholder-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 text-sm transition">
                                    <button type="button" id="btn-upload-media" aria-label="Unggah file media pesan pertama"
                                            class="h-11 px-3.5 inline-flex items-center justify-center gap-1.5 border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-xl text-xs font-bold transition shrink-0">
                                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/>
                                        </svg>
                                        <span class="hidden sm:inline">Unggah</span>
                                    </button>
                                    <input type="file" id="media-file-input" class="hidden"
                                           accept="image/*,video/*,audio/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                                </div>

                                <!-- Uploading Indicator -->
                                <div id="media-uploading-indicator" class="hidden mt-2 flex items-center gap-2 text-xs font-semibold text-emerald-700">
                                    <svg class="animate-spin h-4 w-4 text-emerald-700" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                    </svg>
                                    <span>Mengunggah file...</span>
                                </div>

                                <!-- Thumbnail/File Preview -->
                                <div id="media-preview-container" class="hidden mt-3 relative flex items-center gap-3 border border-slate-200 rounded-lg bg-slate-50 p-2.5 max-w-md">
                                    <div id="preview-image-wrapper" class="hidden relative h-16 w-16 min-w-16 rounded-md overflow-hidden border border-slate-200 bg-white">
                                        <img id="media-preview-img" src="" alt="Preview lampiran media" width="64" height="64" class="h-full w-full object-cover">
                                    </div>
                                    <div id="preview-doc-wrapper" class="hidden h-12 w-12 min-w-12 rounded-md bg-emerald-50 text-emerald-700 flex items-center justify-center border border-emerald-200">
                                        <svg class="h-6 w-6" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p id="preview-file-name" class="text-xs font-bold text-slate-800 truncate"></p>
                                        <a id="preview-file-link" href="#" target="_blank" class="text-xs font-semibold text-emerald-700 hover:underline inline-flex items-center gap-1 mt-0.5">
                                            Lihat File
                                        </a>
                                    </div>
                                    <button type="button" id="btn-remove-media" aria-label="Hapus lampiran media pesan pertama"
                                            class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center text-slate-600 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition">
                                        <svg class="h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Pesan ke-1 -->
                            <div>
                                <label for="rich-editor" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Isi Pesan *
                                </label>

                                <!-- Formatting Toolbar (44px touch targets) -->
                                <div class="flex items-center gap-1 bg-slate-50 border border-slate-200 border-b-0 rounded-t-xl px-2 py-1 flex-wrap" role="toolbar" aria-label="Pemformatan teks pesan 1">
                                    <button type="button" id="editor-btn-bold" onmousedown="event.preventDefault()" onclick="execEditorCommand('bold')" aria-label="Tebal (Bold)" title="Tebal (Bold)"
                                            class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 font-bold text-sm rounded transition">B</button>
                                    <button type="button" id="editor-btn-italic" onmousedown="event.preventDefault()" onclick="execEditorCommand('italic')" aria-label="Miring (Italic)" title="Miring (Italic)"
                                            class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 italic font-serif text-sm rounded transition">I</button>
                                    <button type="button" id="editor-btn-strikethrough" onmousedown="event.preventDefault()" onclick="execEditorCommand('underline')" aria-label="Coret (Strikethrough)" title="Coret (Strikethrough)"
                                            class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 line-through text-sm rounded transition">S</button>
                                    <div class="h-5 w-px bg-slate-300 mx-1" aria-hidden="true"></div>
                                    <button type="button" id="editor-btn-code" onmousedown="event.preventDefault()" onclick="execEditorCommand('code')" aria-label="Monospace (Kode)" title="Monospace (Kode)"
                                            class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 font-mono text-xs font-bold rounded transition">&lt;/&gt;</button>
                                    <button type="button" id="editor-btn-link" onmousedown="event.preventDefault()" onclick="execEditorCommand('link')" aria-label="Sisipkan Tautan" title="Tautan / Link"
                                            class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                    </button>
                                    <div class="h-5 w-px bg-slate-300 mx-1" aria-hidden="true"></div>
                                    <button type="button" id="editor-btn-bullet" onmousedown="event.preventDefault()" onclick="execEditorCommand('insertUnorderedList')" aria-label="Daftar Simbol" title="Daftar Simbol"
                                            class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                                    </button>
                                    <button type="button" id="editor-btn-number" onmousedown="event.preventDefault()" onclick="execEditorCommand('insertOrderedList')" aria-label="Daftar Angka" title="Daftar Angka"
                                            class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6h11M10 12h11M10 18h11M4 6h1v4M4 10h2M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/></svg>
                                    </button>
                                </div>

                                <div class="relative">
                                    <div class="relative w-full h-44 bg-white border border-slate-200 hover:border-slate-300 focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20 rounded-b-xl transition overflow-y-auto">
                                        <div id="rich-editor" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Isi pesan utama"
                                             class="w-full min-h-full px-3.5 py-3 text-sm text-slate-900 font-sans"
                                             style="line-height: 1.6; font-size: 14px;"
                                             placeholder="Ketik pesan Anda di sini. Gunakan @ untuk memanggil variabel personalisasi."></div>
                                    </div>
                                    <textarea id="message_content" name="message_content" class="hidden">{{ old('message_content') }}</textarea>

                                    <div id="autocomplete-list" class="hidden absolute left-4 bottom-full z-50 bg-white border border-slate-200 rounded-xl shadow-lg w-48 overflow-hidden mb-2">
                                        <div class="p-2 border-b border-slate-200 bg-slate-50 text-[11px] font-bold text-slate-700">Pilih Variabel</div>
                                        <button type="button" data-val="@name" class="autocomplete-item w-full min-h-[44px] text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-800 text-xs font-bold text-slate-800 flex items-center gap-2">@name</button>
                                        <button type="button" data-val="@phone" class="autocomplete-item w-full min-h-[44px] text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-800 text-xs font-bold text-slate-800 flex items-center gap-2">@phone</button>
                                        <button type="button" data-val="@tag" class="autocomplete-item w-full min-h-[44px] text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-800 text-xs font-bold text-slate-800 flex items-center gap-2">@tag</button>
                                        <button type="button" data-val="@my-phone" class="autocomplete-item w-full min-h-[44px] text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-800 text-xs font-bold text-slate-800 flex items-center gap-2">@my-phone</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Pesan ke-2 & ke-3 -->
                            @foreach([2, 3] as $seq)
                                <div id="sequential-message-{{ $seq }}" class="pt-4 border-t border-slate-200 {{ old('messages_per_recipient', $broadcastSetting->messages_per_recipient ?? 1) >= $seq ? '' : 'hidden' }}">
                                    <label for="rich-editor-{{ $seq }}" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Isi Pesan ke-{{ $seq }} (Opsional, kosongkan untuk memakai isi pesan awal)
                                    </label>
                                    <div class="mb-2.5">
                                        <div class="flex items-center gap-2">
                                            <input type="url" id="media_url_{{ $seq }}" name="media_url_{{ $seq }}"
                                                   value="{{ old("media_url_{$seq}") }}"
                                                   placeholder="Lampiran Pesan ke-{{ $seq }} (opsional): URL media..."
                                                   class="flex-1 min-h-[44px] px-3.5 py-2 bg-white border border-slate-300 hover:border-slate-400 rounded-lg text-slate-900 placeholder-slate-500 focus:border-emerald-700 text-xs transition">
                                            <button type="button" id="btn-upload-media-{{ $seq }}" aria-label="Unggah media pesan ke-{{ $seq }}"
                                                    class="min-h-[44px] min-w-[44px] px-3 inline-flex items-center justify-center gap-1.5 border border-slate-300 bg-slate-50 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold transition shrink-0">
                                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/>
                                                </svg>
                                                <span class="hidden sm:inline">Unggah</span>
                                            </button>
                                            <input type="file" id="media-file-input-{{ $seq }}" class="hidden" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.mp4,.mp3">
                                        </div>
                                        <div id="media-uploading-indicator-{{ $seq }}" class="hidden mt-2 flex items-center gap-2 text-xs font-semibold text-emerald-700">
                                            <svg class="animate-spin h-4 w-4 text-emerald-700" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                            </svg>
                                            <span>Mengunggah lampiran pesan ke-{{ $seq }}...</span>
                                        </div>
                                        <div id="media-preview-container-{{ $seq }}" class="hidden mt-2 flex items-center justify-between px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                                            <span id="preview-file-name-{{ $seq }}" class="truncate font-semibold text-slate-800"></span>
                                            <button type="button" id="btn-remove-media-{{ $seq }}" class="min-h-[44px] px-2 text-rose-700 hover:text-rose-800 font-bold ml-2">Hapus</button>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 bg-slate-50 border border-slate-300 border-b-0 rounded-t-lg px-2 py-1 flex-wrap" role="toolbar" aria-label="Pemformatan teks pesan {{ $seq }}">
                                        <button type="button" onmousedown="event.preventDefault()" onclick="execEditorCommand('bold', null, {{ $seq }})" aria-label="Tebal Pesan {{ $seq }}" class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 font-bold text-sm rounded transition">B</button>
                                        <button type="button" onmousedown="event.preventDefault()" onclick="execEditorCommand('italic', null, {{ $seq }})" aria-label="Miring Pesan {{ $seq }}" class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 italic font-serif text-sm rounded transition">I</button>
                                        <button type="button" onmousedown="event.preventDefault()" onclick="execEditorCommand('underline', null, {{ $seq }})" aria-label="Coret Pesan {{ $seq }}" class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 line-through text-sm rounded transition">S</button>
                                        <div class="h-5 w-px bg-slate-300 mx-1" aria-hidden="true"></div>
                                        <button type="button" onmousedown="event.preventDefault()" onclick="execEditorCommand('code', null, {{ $seq }})" aria-label="Kode Pesan {{ $seq }}" class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 font-mono text-xs font-bold rounded transition">&lt;/&gt;</button>
                                        <button type="button" onmousedown="event.preventDefault()" onclick="execEditorCommand('link', null, {{ $seq }})" aria-label="Tautan Pesan {{ $seq }}" class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                        </button>
                                        <div class="h-5 w-px bg-slate-300 mx-1" aria-hidden="true"></div>
                                        <button type="button" onmousedown="event.preventDefault()" onclick="execEditorCommand('insertUnorderedList', null, {{ $seq }})" aria-label="Daftar Simbol Pesan {{ $seq }}" class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                                        </button>
                                        <button type="button" onmousedown="event.preventDefault()" onclick="execEditorCommand('insertOrderedList', null, {{ $seq }})" aria-label="Daftar Angka Pesan {{ $seq }}" class="min-h-[44px] min-w-[44px] flex items-center justify-center hover:bg-slate-200 text-slate-700 rounded transition">
                                            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6h11M10 12h11M10 18h11M4 6h1v4M4 10h2M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/></svg>
                                        </button>
                                    </div>
                                    <div class="relative">
                                        <div class="relative w-full h-40 bg-white border border-slate-300 hover:border-slate-400 focus-within:border-emerald-700 focus-within:ring-2 focus-within:ring-emerald-700/20 rounded-b-lg transition overflow-y-auto">
                                            <div id="rich-editor-{{ $seq }}" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Isi pesan ke-{{ $seq }}"
                                                 class="rich-editor-area w-full min-h-full px-3.5 py-3 text-sm text-slate-900 font-sans"
                                                 style="line-height: 1.6; font-size: 14px;"
                                                 placeholder="Ketik pesan ke-{{ $seq }} (opsional). Gunakan @ untuk memanggil variabel personalisasi."></div>
                                        </div>
                                        <textarea id="message_content_{{ $seq }}" name="message_content_{{ $seq }}" class="hidden">{{ old("message_content_{$seq}") }}</textarea>
                                        <div id="autocomplete-list-{{ $seq }}" class="hidden absolute left-4 bottom-full z-50 bg-white border border-slate-200 rounded-xl shadow-lg w-48 overflow-hidden mb-2">
                                            <div class="p-2 border-b border-slate-200 bg-slate-50 text-[11px] font-bold text-slate-700">Pilih Variabel</div>
                                            <button type="button" data-val="@name" class="autocomplete-item w-full min-h-[44px] text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-800 text-xs font-bold text-slate-800 flex items-center gap-2">@name</button>
                                            <button type="button" data-val="@phone" class="autocomplete-item w-full min-h-[44px] text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-800 text-xs font-bold text-slate-800 flex items-center gap-2">@phone</button>
                                            <button type="button" data-val="@tag" class="autocomplete-item w-full min-h-[44px] text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-800 text-xs font-bold text-slate-800 flex items-center gap-2">@tag</button>
                                            <button type="button" data-val="@my-phone" class="autocomplete-item w-full min-h-[44px] text-left px-4 py-2 hover:bg-emerald-50 hover:text-emerald-800 text-xs font-bold text-slate-800 flex items-center gap-2">@my-phone</button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <!-- Floating AI Input Bar (unified palette, keyboard-movable drag button) -->
                            <div id="floating-ai-popover" class="hidden fixed z-50 max-w-md w-auto">
                                <div class="bg-white border border-emerald-300 rounded-xl shadow-lg p-1.5 flex items-center gap-1.5">
                                    <button type="button" id="floating-ai-drag" aria-label="Geser posisi asisten AI (seret atau gunakan tombol panah)" title="Geser posisi"
                                            class="cursor-move select-none min-h-[36px] min-w-[32px] px-1 text-slate-600 hover:text-emerald-800 inline-flex items-center justify-center rounded-lg">
                                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <circle cx="9" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="18" r="1"/>
                                            <circle cx="15" cy="6" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="18" r="1"/>
                                        </svg>
                                    </button>
                                    <button type="button" id="floating-ai-toggle" onmousedown="event.preventDefault()"
                                            class="min-h-[36px] px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-bold inline-flex items-center gap-1.5 shrink-0 transition">
                                        <span>Tulis pakai AI</span>
                                    </button>
                                    <div id="floating-ai-form" class="hidden flex items-center gap-1.5 flex-1 min-w-[200px]">
                                        <label for="floating-ai-input" class="sr-only">Instruksi AI</label>
                                        <input type="text" id="floating-ai-input" placeholder="Instruksi AI..."
                                               class="w-full min-h-[36px] px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 placeholder-slate-500 focus:border-emerald-700">
                                        <button type="button" id="floating-ai-submit"
                                                class="min-h-[36px] px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-bold shrink-0 transition">
                                            Kirim
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700">
                                <span class="font-bold">Tip:</span> Ketik
                                <code class="bg-white border border-slate-300 px-1 py-0.5 rounded font-mono text-emerald-800">@name</code>,
                                <code class="bg-white border border-slate-300 px-1 py-0.5 rounded font-mono text-emerald-800">@phone</code>,
                                <code class="bg-white border border-slate-300 px-1 py-0.5 rounded font-mono text-emerald-800">@tag</code>,
                                atau
                                <code class="bg-white border border-slate-300 px-1 py-0.5 rounded font-mono text-emerald-800">@my-phone</code>
                                untuk mempersonalisasi pesan Anda secara otomatis.
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Right Column: Delivery Settings, Recipients, Schedule & Actions -->
                <div class="lg:col-span-5 space-y-6 lg:sticky lg:top-6 self-start">
                    <!-- Pengaturan Pengiriman -->
                    <section class="bg-white border border-slate-100 rounded-2xl shadow-sm p-5 md:p-6 space-y-4" id="delivery-settings-panel">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <h2 class="text-base font-extrabold text-slate-900">Pengaturan Pengiriman</h2>
                            <span id="duration-estimate" class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg whitespace-nowrap">
                                200 penerima ≈ 27 menit
                            </span>
                        </div>

                        @php
                            $initSendSec = max(5, (int) old('send_delay_seconds', $broadcastSetting->send_delay_seconds ?? 8));
                            $initSendUnit = $initSendSec % 3600 === 0 ? 'hours' : ($initSendSec % 60 === 0 ? 'minutes' : 'seconds');
                            $initSendVal = $initSendUnit === 'hours' ? (int) ($initSendSec / 3600) : ($initSendUnit === 'minutes' ? (int) ($initSendSec / 60) : $initSendSec);

                            $initIntraSec = max(5, (int) old('intra_message_delay_seconds', $broadcastSetting->intra_message_delay_seconds ?? 8));
                            $initIntraUnit = $initIntraSec % 3600 === 0 ? 'hours' : ($initIntraSec % 60 === 0 ? 'minutes' : 'seconds');
                            $initIntraVal = $initIntraUnit === 'hours' ? (int) ($initIntraSec / 3600) : ($initIntraUnit === 'minutes' ? (int) ($initIntraSec / 60) : $initIntraSec);
                        @endphp

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="send_delay_value" class="block text-xs font-bold text-slate-700 mb-1.5 whitespace-nowrap">
                                    Jeda Kirim *
                                </label>
                                <input type="hidden" id="send_delay_seconds" name="send_delay_seconds" value="{{ $initSendSec }}">
                                <div class="flex items-stretch">
                                    <input type="number" id="send_delay_value" min="{{ $initSendUnit === 'seconds' ? 5 : 1 }}" max="86400" required
                                           value="{{ $initSendVal }}"
                                           oninput="syncDelaySeconds('send')"
                                           class="w-full h-10 px-3 py-2 bg-white border border-slate-200 rounded-l-xl text-slate-900 focus:border-emerald-500 text-xs font-semibold tabular-nums min-w-0">
                                    <select id="send_delay_unit" onchange="syncDelaySeconds('send')"
                                            class="h-10 px-2.5 py-2 bg-slate-50 border border-l-0 border-slate-200 rounded-r-xl text-slate-700 focus:border-emerald-500 text-xs font-bold shrink-0">
                                        <option value="seconds" {{ $initSendUnit === 'seconds' ? 'selected' : '' }}>Detik</option>
                                        <option value="minutes" {{ $initSendUnit === 'minutes' ? 'selected' : '' }}>Menit</option>
                                        <option value="hours" {{ $initSendUnit === 'hours' ? 'selected' : '' }}>Jam</option>
                                    </select>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">Minimal 5 detik (default 8 detik).</p>
                            </div>

                            <div>
                                <label for="daily_limit_per_device" class="block text-xs font-bold text-slate-700 mb-1.5 whitespace-nowrap">
                                    Limit Harian / Device *
                                </label>
                                <input type="number" id="daily_limit_per_device" name="daily_limit_per_device" min="1" max="1000" required
                                       value="{{ old('daily_limit_per_device', $broadcastSetting->daily_limit_per_device ?? 200) }}"
                                       class="w-full h-10 px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-900 focus:border-emerald-500 text-xs font-semibold tabular-nums">
                                <p class="text-[11px] text-slate-500 mt-1">Maksimal pesan/device/hari (1–1000).</p>
                            </div>

                            <div>
                                <label for="messages_per_recipient" class="block text-xs font-bold text-slate-700 mb-1.5 whitespace-nowrap">
                                    Pesan per Penerima *
                                </label>
                                <select id="messages_per_recipient" name="messages_per_recipient"
                                        onchange="toggleSequentialMessages(); updateDurationEstimate();"
                                        class="w-full h-10 px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-900 focus:border-emerald-500 text-xs font-semibold">
                                    @php $mpr = old('messages_per_recipient', $broadcastSetting->messages_per_recipient ?? 1); @endphp
                                    <option value="1" {{ $mpr == 1 ? 'selected' : '' }}>1 Pesan</option>
                                    <option value="2" {{ $mpr == 2 ? 'selected' : '' }}>2 Pesan Berurutan</option>
                                    <option value="3" {{ $mpr == 3 ? 'selected' : '' }}>3 Pesan Berurutan</option>
                                </select>
                            </div>

                            <div>
                                <label for="intra_delay_value" class="block text-xs font-bold text-slate-700 mb-1.5 whitespace-nowrap">
                                    Jeda Berurutan *
                                </label>
                                <input type="hidden" id="intra_message_delay_seconds" name="intra_message_delay_seconds" value="{{ $initIntraSec }}">
                                <div class="flex items-stretch">
                                    <input type="number" id="intra_delay_value" min="{{ $initIntraUnit === 'seconds' ? 5 : 1 }}" max="86400" required
                                           value="{{ $initIntraVal }}"
                                           oninput="syncDelaySeconds('intra')"
                                           class="w-full h-10 px-3 py-2 bg-white border border-slate-200 rounded-l-xl text-slate-900 focus:border-emerald-500 text-xs font-semibold tabular-nums min-w-0">
                                    <select id="intra_delay_unit" onchange="syncDelaySeconds('intra')"
                                            class="h-10 px-2.5 py-2 bg-slate-50 border border-l-0 border-slate-200 rounded-r-xl text-slate-700 focus:border-emerald-500 text-xs font-bold shrink-0">
                                        <option value="seconds" {{ $initIntraUnit === 'seconds' ? 'selected' : '' }}>Detik</option>
                                        <option value="minutes" {{ $initIntraUnit === 'minutes' ? 'selected' : '' }}>Menit</option>
                                        <option value="hours" {{ $initIntraUnit === 'hours' ? 'selected' : '' }}>Jam</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <label class="flex items-start gap-2.5 text-xs font-semibold text-slate-600 pt-1">
                            <input type="checkbox" id="jitter_enabled" name="jitter_enabled" value="1"
                                   onchange="updateDurationEstimate();"
                                   {{ old('jitter_enabled', $broadcastSetting->jitter_enabled ?? false) ? 'checked' : '' }}
                                   class="mt-0.5 w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Aktifkan Jitter Acak (+0% sampai +30% per pesan agar pola kirim lebih natural)</span>
                        </label>
                    </section>

                    <!-- Penerima -->
                    <section class="bg-white border border-slate-100 rounded-2xl shadow-sm p-5 md:p-6 space-y-4">
                        <h2 class="text-base font-extrabold text-slate-900 pb-3 border-b border-slate-100">Penerima</h2>

                        <div>
                            <label for="recipient_selection_type" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Pilih Penerima Berdasarkan *
                            </label>
                            <select id="recipient_selection_type" name="recipient_selection_type" required onchange="updateRecipientTypeUI()"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 bg-white border border-slate-300 rounded-lg text-slate-900 focus:border-emerald-700 text-sm">
                                <option value="individual" {{ old('recipient_selection_type') == 'individual' ? 'selected' : '' }}>Kontak Individual</option>
                                <option value="tags" {{ old('recipient_selection_type') == 'tags' ? 'selected' : '' }}>Tag Kontak</option>
                                <option value="all" {{ old('recipient_selection_type') == 'all' ? 'selected' : '' }}>Semua Kontak</option>
                                <option value="filtered" {{ old('recipient_selection_type') == 'filtered' ? 'selected' : '' }}>Difilter Berdasarkan Tipe</option>
                                <option value="imported" {{ old('recipient_selection_type') == 'imported' ? 'selected' : '' }}>Daftar Impor</option>
                            </select>
                        </div>

                        <!-- Kontak Individual -->
                        <div id="individual-contacts" class="hidden">
                            @if($contacts->isNotEmpty())
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs font-bold text-slate-700">Pilih Kontak</span>
                                    <label class="inline-flex items-center min-h-[36px] text-xs font-semibold text-slate-700 hover:text-slate-900">
                                        <input type="checkbox" id="select-all-contacts"
                                               class="w-4 h-4 text-emerald-700 border-slate-300 rounded focus:ring-emerald-700 mr-2">
                                        <span>Pilih Semua</span>
                                    </label>
                                </div>
                                <div class="grid grid-cols-1 gap-2 max-h-56 overflow-y-auto bg-slate-50 border border-slate-200 p-3 rounded-lg">
                                    @foreach($contacts as $contact)
                                        <label class="flex items-center min-h-[36px] text-slate-800 text-sm font-medium">
                                            <input type="checkbox" name="contact_ids[]" value="{{ $contact->id }}"
                                                   class="contact-checkbox w-4 h-4 text-emerald-700 border-slate-300 rounded focus:ring-emerald-700 shrink-0">
                                            <span class="ml-2.5 truncate">{{ $contact->name }} <span class="text-slate-600 font-normal">({{ $contact->display_phone }})</span></span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <div class="p-4 bg-slate-50 border border-slate-200 rounded-lg text-center space-y-2">
                                    <p class="text-xs font-medium text-slate-700">Belum ada kontak tersimpan di workspace ini.</p>
                                    <a href="{{ route('dashboard.contacts') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800 hover:bg-slate-100">
                                        Kelola Kontak
                                    </a>
                                </div>
                            @endif
                        </div>

                        <!-- Pilihan Tag -->
                        <div id="tags-selection" class="hidden">
                            <span class="block text-xs font-bold text-slate-700 mb-2">Pilih Tag</span>
                            @if($tags->isNotEmpty())
                                <div class="flex flex-wrap gap-2">
                                    @foreach($tags as $tag)
                                        <label class="inline-flex items-center min-h-[44px] px-3.5 py-2 bg-slate-50 border border-slate-300 hover:border-emerald-700 rounded-lg transition">
                                            <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}"
                                                   class="w-4 h-4 text-emerald-700 border-slate-300 rounded focus:ring-emerald-700">
                                            <span class="ml-2 text-xs text-slate-800 font-semibold">{{ $tag->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-slate-600">Belum ada tag kontak tersedia.</p>
                            @endif
                        </div>

                        <div id="contact-types-filter" class="hidden">
                            <p class="text-slate-600 text-xs">Memilih semua kontak untuk broadcast terfilter.</p>
                        </div>
                    </section>

                    <!-- Konfigurasi Jadwal -->
                    <section class="bg-white border border-slate-100 rounded-2xl shadow-sm p-5 md:p-6 space-y-4">
                        <h2 class="text-base font-extrabold text-slate-900 pb-3 border-b border-slate-100">Konfigurasi Jadwal</h2>

                        <div class="flex flex-col sm:flex-row gap-4">
                            <label class="flex items-center min-h-[44px] text-slate-800 text-sm font-semibold">
                                <input type="radio" name="schedule_type" value="now" checked onchange="updateScheduleUI()"
                                       class="w-4 h-4 text-emerald-600 border-slate-300 focus:ring-emerald-500">
                                <span class="ml-2">Kirim Sekarang</span>
                            </label>
                            <label class="flex items-center min-h-[44px] text-slate-800 text-sm font-semibold">
                                <input type="radio" name="schedule_type" value="later" onchange="updateScheduleUI()"
                                       class="w-4 h-4 text-emerald-600 border-slate-300 focus:ring-emerald-500">
                                <span class="ml-2">Jadwalkan Nanti</span>
                            </label>
                        </div>

                        <div id="schedule-later" class="hidden space-y-3 pt-3 border-t border-slate-100">
                            <div>
                                <label for="scheduled_at" class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal &amp; Waktu Jadwal</label>
                                <input type="datetime-local" id="scheduled_at" name="scheduled_at" value="{{ old('scheduled_at') }}"
                                       class="w-full h-11 px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-slate-900 focus:border-emerald-500 text-sm">
                            </div>
                            <div>
                                <label for="timezone" class="block text-xs font-bold text-slate-700 mb-1.5">Zona Waktu</label>
                                <select id="timezone" name="timezone"
                                        class="w-full min-h-[44px] px-3.5 py-2 bg-white border border-slate-300 rounded-lg text-slate-900 focus:border-emerald-700 text-sm">
                                    <option value="UTC" {{ old('timezone') == 'UTC' ? 'selected' : '' }}>UTC</option>
                                    <option value="Asia/Jakarta" {{ old('timezone') == 'Asia/Jakarta' ? 'selected' : '' }}>Asia/Jakarta (WIB)</option>
                                    <option value="Asia/Bangkok" {{ old('timezone') == 'Asia/Bangkok' ? 'selected' : '' }}>Asia/Bangkok</option>
                                </select>
                            </div>
                        </div>
                    </section>

                    <!-- Aksi -->
                    <div class="flex flex-col gap-3">
                        <button type="submit" name="send_now" value="1"
                                class="w-full py-3 px-5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition flex items-center justify-center gap-2 shadow-sm shadow-emerald-600/20">
                            <i data-lucide="send" class="w-4 h-4"></i>
                            <span>Buat &amp; Kirim Sekarang</span>
                        </button>
                        <div class="grid grid-cols-2 gap-3">
                            <button type="submit"
                                    class="py-2.5 px-4 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl font-bold text-xs transition flex items-center justify-center">
                                Simpan Draf
                            </button>
                            <a href="{{ route('dashboard.broadcast.index') }}"
                               class="py-2.5 px-4 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-bold text-xs transition flex items-center justify-center">
                                Batal
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
</div>

<script>
function showInlineAlert(msg) {
    const box = document.getElementById('broadcast-inline-alert');
    const txt = document.getElementById('broadcast-inline-alert-text');
    if (box && txt) {
        txt.textContent = msg;
        box.classList.remove('hidden');
        box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function toggleSequentialMessages() {
    const select = document.getElementById('messages_per_recipient');
    const count = parseInt(select ? select.value : '1', 10);
    const m2 = document.getElementById('sequential-message-2');
    const m3 = document.getElementById('sequential-message-3');
    if (m2) m2.classList.toggle('hidden', count < 2);
    if (m3) m3.classList.toggle('hidden', count < 3);
}

function syncDelaySeconds(prefix) {
    const valInput = document.getElementById(prefix === 'send' ? 'send_delay_value' : 'intra_delay_value');
    const unitSelect = document.getElementById(prefix === 'send' ? 'send_delay_unit' : 'intra_delay_unit');
    const hiddenInput = document.getElementById(prefix === 'send' ? 'send_delay_seconds' : 'intra_message_delay_seconds');
    if (!valInput || !unitSelect || !hiddenInput) return;

    const unit = unitSelect.value;
    const multiplier = unit === 'hours' ? 3600 : (unit === 'minutes' ? 60 : 1);
    valInput.min = unit === 'seconds' ? '5' : '1';

    const rawVal = valInput.value === '' ? 0 : Number(valInput.value);
    const totalSeconds = Math.round(rawVal * multiplier);

    if (valInput.value !== '' && totalSeconds < 5) {
        valInput.setCustomValidity('Minimal 5 detik');
    } else if (totalSeconds > 86400) {
        valInput.setCustomValidity('Maksimal 24 jam (86.400 detik)');
    } else {
        valInput.setCustomValidity('');
    }

    hiddenInput.value = Math.max(5, Math.min(86400, totalSeconds || 8));
    updateDurationEstimate();
}

function updateDurationEstimate() {
    const delay = Math.max(5, parseInt(document.getElementById('send_delay_seconds')?.value || '8', 10));
    const intraDelay = Math.max(5, parseInt(document.getElementById('intra_message_delay_seconds')?.value || '8', 10));
    const msgPerRec = Math.max(1, Math.min(3, parseInt(document.getElementById('messages_per_recipient')?.value || '1', 10)));
    const jitterEnabled = !!document.getElementById('jitter_enabled')?.checked;
    const jitterFactor = jitterEnabled ? 1.15 : 1;
    const sampleCount = 200;
    const totalMessages = sampleCount * msgPerRec;
    const interSteps = sampleCount - 1;
    const intraSteps = sampleCount * (msgPerRec - 1);
    const totalSec = ((interSteps * delay) + (intraSteps * intraDelay)) * jitterFactor;
    const minutes = Math.max(1, Math.round(totalSec / 60));
    const el = document.getElementById('duration-estimate');
    if (el) {
        el.textContent = msgPerRec > 1
            ? `${sampleCount} penerima (${totalMessages} pesan) ≈ ${minutes} menit`
            : `${sampleCount} penerima ≈ ${minutes} menit`;
    }
}

function updateRecipientTypeUI() {
    const type = document.getElementById('recipient_selection_type').value;
    document.getElementById('individual-contacts').classList.toggle('hidden', type !== 'individual');
    document.getElementById('tags-selection').classList.toggle('hidden', type !== 'tags');
    document.getElementById('contact-types-filter').classList.toggle('hidden', type !== 'filtered');
}

function updateScheduleUI() {
    const type = document.querySelector('input[name="schedule_type"]:checked').value;
    document.getElementById('schedule-later').classList.toggle('hidden', type !== 'later');
}

function escapeHTML(str) {
    return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

window.convertHtmlToMarkdown = function(html) {
    if (!html || html === '<br>' || html === '<div><br></div>') return '';
    let temp = document.createElement('div');
    temp.innerHTML = html;
    function process(node) {
        if (node.nodeType === Node.TEXT_NODE) return node.textContent;
        let content = '';
        node.childNodes.forEach(child => { content += process(child); });
        if (node.nodeType === Node.ELEMENT_NODE && node.classList.contains('var-badge')) {
            return node.textContent.trim();
        }
        const tag = node.tagName ? node.tagName.toLowerCase() : '';
        switch (tag) {
            case 'b': case 'strong': return content.trim() ? `*${content}*` : '';
            case 'i': case 'em': return content.trim() ? `_${content}_` : '';
            case 'strike': case 's': case 'del': case 'u': return content.trim() ? `~${content}~` : '';
            case 'code': case 'pre': return content.trim() ? `\`\`\`${content}\`\`\`` : '';
            case 'a': return node.getAttribute('href') || content;
            case 'li':
                const parentTag = node.parentNode ? node.parentNode.tagName.toLowerCase() : '';
                if (parentTag === 'ol') {
                    const idx = Array.from(node.parentNode.children).indexOf(node) + 1;
                    return `${idx}. ${content}\n`;
                }
                return `- ${content}\n`;
            case 'ul': case 'ol': return `${content}\n`;
            case 'div': case 'p': return content.trim() ? `\n${content}` : '\n';
            case 'br': return '\n';
            default: return content;
        }
    }
    return process(temp).replace(/\r\n/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
};

window.convertMarkdownToHtml = function(markdown) {
    if (!markdown) return '';
    let html = escapeHTML(markdown);
    html = html
        .replace(/@name\b/g, '<span class="bg-emerald-50 border border-emerald-200 text-emerald-800 font-sans px-1 rounded font-semibold text-sm var-badge" contenteditable="false">@name</span>')
        .replace(/@phone\b/g, '<span class="bg-emerald-50 border border-emerald-200 text-emerald-800 font-sans px-1 rounded font-semibold text-sm var-badge" contenteditable="false">@phone</span>')
        .replace(/@tag\b/g, '<span class="bg-emerald-50 border border-emerald-200 text-emerald-800 font-sans px-1 rounded font-semibold text-sm var-badge" contenteditable="false">@tag</span>')
        .replace(/@my-phone\b/g, '<span class="bg-emerald-50 border border-emerald-200 text-emerald-800 font-sans px-1 rounded font-semibold text-sm var-badge" contenteditable="false">@my-phone</span>')
        .replace(/@my_phone\b/g, '<span class="bg-emerald-50 border border-emerald-200 text-emerald-800 font-sans px-1 rounded font-semibold text-sm var-badge" contenteditable="false">@my_phone</span>');
    html = html.replace(/\*(.*?)\*/g, '<strong>$1</strong>');
    html = html.replace(/_(.*?)_/g, '<em>$1</em>');
    html = html.replace(/~(.*?)~/g, '<strike>$1</strike>');
    html = html.replace(/```([\s\S]*?)```/g, '<code class="bg-slate-100 border border-slate-200 px-1 rounded text-slate-800 font-mono text-xs">$1</code>');
    html = html.replace(/\n/g, '<br>');
    return html;
};

window.execEditorCommand = function(command, value = null, seq = 1) {
    const richEditor = document.getElementById(seq === 1 ? 'rich-editor' : `rich-editor-${seq}`);
    const messageInput = document.getElementById(seq === 1 ? 'message_content' : `message_content_${seq}`);
    if (!richEditor) return;
    richEditor.focus();

    if (command === 'code') {
        const selection = window.getSelection();
        if (!selection.rangeCount) return;
        const range = selection.getRangeAt(0);
        const existingCode = selection.anchorNode.parentElement ? selection.anchorNode.parentElement.closest('code') : null;
        if (existingCode) {
            const textNode = document.createTextNode(existingCode.textContent);
            existingCode.parentNode.replaceChild(textNode, existingCode);
        } else {
            const codeEl = document.createElement('code');
            codeEl.className = "bg-slate-100 border border-slate-200 px-1 rounded text-slate-800 font-mono text-xs";
            if (!range.collapsed) {
                codeEl.appendChild(range.extractContents());
                range.insertNode(codeEl);
            } else {
                codeEl.textContent = "kode";
                range.insertNode(codeEl);
            }
        }
    } else if (command === 'link') {
        const selection = window.getSelection();
        if (!selection.rangeCount) return;
        const existingLink = selection.anchorNode.parentElement ? selection.anchorNode.parentElement.closest('a') : null;
        if (existingLink) {
            document.execCommand('unlink', false, null);
        } else {
            const url = prompt('Masukkan URL Tautan (misal: https://example.com):', 'https://');
            if (url && url !== 'https://') {
                document.execCommand('createLink', false, url);
            }
        }
    } else {
        document.execCommand(command, false, value);
    }

    if (messageInput) {
        messageInput.value = convertHtmlToMarkdown(richEditor.innerHTML);
    }
};

document.addEventListener('DOMContentLoaded', () => {
    toggleSequentialMessages();
    updateDurationEstimate();
    updateRecipientTypeUI();
    updateScheduleUI();

    document.getElementById('broadcast-inline-alert-close')?.addEventListener('click', () => {
        document.getElementById('broadcast-inline-alert')?.classList.add('hidden');
    });

    function positionFloatingAi(editorEl, seq) {
        const pop = document.getElementById('floating-ai-popover');
        if (!pop || !editorEl) return;
        pop.dataset.seq = String(seq);

        const popWidth = pop.offsetWidth || 220;
        const popHeight = pop.offsetHeight || 42;
        const edRect = editorEl.getBoundingClientRect();
        let top = edRect.top + 8;
        let left = edRect.left + 12;

        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && editorEl.contains(sel.anchorNode)) {
            const range = sel.getRangeAt(0).cloneRange();
            range.collapse(true);
            let rect = range.getBoundingClientRect();
            if (rect.width === 0 && rect.height === 0) {
                const rects = range.getClientRects();
                if (rects.length > 0) rect = rects[0];
            }
            if (rect && (rect.top !== 0 || rect.left !== 0)) {
                top = rect.top - popHeight - 8;
                if (top < 12) top = rect.bottom + 8;
                left = rect.left;
            }
        }

        const maxLeft = Math.max(8, window.innerWidth - popWidth - 12);
        const maxTop = Math.max(8, window.innerHeight - popHeight - 12);
        pop.style.left = Math.max(8, Math.min(left, maxLeft)) + 'px';
        pop.style.top = Math.max(8, Math.min(top, maxTop)) + 'px';
        pop.classList.remove('hidden');
    }

    function initRichEditor(editorEl, inputEl, autocompleteEl, seq) {
        if (!editorEl || !inputEl) return;
        if (inputEl.value) {
            editorEl.innerHTML = convertMarkdownToHtml(inputEl.value);
        }
        editorEl.addEventListener('input', () => {
            inputEl.value = convertHtmlToMarkdown(editorEl.innerHTML);
            positionFloatingAi(editorEl, seq);
        });
        editorEl.addEventListener('focus', () => positionFloatingAi(editorEl, seq));
        editorEl.addEventListener('mouseup', () => positionFloatingAi(editorEl, seq));
        editorEl.addEventListener('keyup', () => positionFloatingAi(editorEl, seq));

        if (!autocompleteEl) return;
        editorEl.addEventListener('input', function () {
            const selection = window.getSelection();
            if (!selection.rangeCount) return;
            const range = selection.getRangeAt(0);
            const preCaretRange = range.cloneRange();
            preCaretRange.selectNodeContents(editorEl);
            preCaretRange.setEnd(range.endContainer, range.endOffset);
            const textBeforeCaret = preCaretRange.toString();
            const lastAtIndex = textBeforeCaret.lastIndexOf('@');
            if (lastAtIndex !== -1 && (lastAtIndex === 0 || textBeforeCaret[lastAtIndex - 1] === ' ' || textBeforeCaret[lastAtIndex - 1] === '\n')) {
                const textAfterAt = textBeforeCaret.substring(lastAtIndex + 1);
                if (!textAfterAt.includes(' ')) {
                    autocompleteEl.classList.remove('hidden');
                    return;
                }
            }
            autocompleteEl.classList.add('hidden');
        });

        document.addEventListener('click', function (e) {
            if (!editorEl.contains(e.target) && !autocompleteEl.contains(e.target)) {
                autocompleteEl.classList.add('hidden');
            }
        });

        autocompleteEl.querySelectorAll('.autocomplete-item').forEach(item => {
            item.addEventListener('click', function () {
                const val = this.getAttribute('data-val');
                editorEl.focus();
                const selection = window.getSelection();
                if (!selection.rangeCount) return;
                const range = selection.getRangeAt(0);
                const preCaretRange = range.cloneRange();
                preCaretRange.selectNodeContents(editorEl);
                preCaretRange.setEnd(range.endContainer, range.endOffset);
                const textBeforeCaret = preCaretRange.toString();
                const lastAtIndex = textBeforeCaret.lastIndexOf('@');
                const lengthToDelete = textBeforeCaret.length - lastAtIndex;
                for (let i = 0; i < lengthToDelete; i++) {
                    document.execCommand('delete', false, null);
                }
                const badge = document.createElement('span');
                badge.className = "bg-emerald-50 border border-emerald-200 text-emerald-800 font-sans px-1 rounded text-sm font-semibold mx-0.5 var-badge";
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
                autocompleteEl.classList.add('hidden');
                inputEl.value = convertHtmlToMarkdown(editorEl.innerHTML);
            });
        });

        let activeIndex = -1;
        editorEl.addEventListener('keydown', function (e) {
            if (autocompleteEl.classList.contains('hidden')) return;
            const visibleItems = autocompleteEl.querySelectorAll('.autocomplete-item');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIndex = (activeIndex + 1) % visibleItems.length;
                visibleItems.forEach((it, idx) => it.classList.toggle('bg-emerald-50', idx === activeIndex));
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIndex = (activeIndex - 1 + visibleItems.length) % visibleItems.length;
                visibleItems.forEach((it, idx) => it.classList.toggle('bg-emerald-50', idx === activeIndex));
            } else if (e.key === 'Enter' && activeIndex > -1 && visibleItems[activeIndex]) {
                e.preventDefault();
                visibleItems[activeIndex].click();
            } else if (e.key === 'Escape') {
                autocompleteEl.classList.add('hidden');
            }
        });
    }

    const richEditor = document.getElementById('rich-editor');
    const messageInput = document.getElementById('message_content');
    initRichEditor(richEditor, messageInput, document.getElementById('autocomplete-list'), 1);
    initRichEditor(document.getElementById('rich-editor-2'), document.getElementById('message_content_2'), document.getElementById('autocomplete-list-2'), 2);
    initRichEditor(document.getElementById('rich-editor-3'), document.getElementById('message_content_3'), document.getElementById('autocomplete-list-3'), 3);

    // Media upload (Pesan 1)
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
            document.getElementById('preview-image-wrapper').classList.toggle('hidden', !isImage);
            document.getElementById('preview-doc-wrapper').classList.toggle('hidden', !!isImage);
            if (isImage) previewImg.src = url;
            previewContainer.classList.remove('hidden');
        } else {
            previewContainer.classList.add('hidden');
        }
    }

    if (btnUpload && fileInput) {
        btnUpload.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (!file) return;
            uploadingIndicator.classList.remove('hidden');
            const formData = new FormData();
            formData.append('file', file);
            fetch('{{ route('dashboard.broadcast.upload-media') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        mediaUrlInput.value = data.url;
                        updatePreview();
                    } else {
                        showInlineAlert(data.error || 'Gagal mengunggah file.');
                    }
                })
                .catch(() => showInlineAlert('Terjadi kesalahan saat mengunggah file.'))
                .finally(() => uploadingIndicator.classList.add('hidden'));
        });
    }
    btnRemove?.addEventListener('click', () => { mediaUrlInput.value = ''; updatePreview(); });
    if (mediaUrlInput) {
        mediaUrlInput.addEventListener('input', updatePreview);
        updatePreview();
    }

    // Per-sequence media uploaders (Pesan 2 & 3)
    [2, 3].forEach((seq) => {
        const urlInput = document.getElementById(`media_url_${seq}`);
        const btnUp = document.getElementById(`btn-upload-media-${seq}`);
        const fileIn = document.getElementById(`media-file-input-${seq}`);
        const upInd = document.getElementById(`media-uploading-indicator-${seq}`);
        const prevBox = document.getElementById(`media-preview-container-${seq}`);
        const prevName = document.getElementById(`preview-file-name-${seq}`);
        const btnRem = document.getElementById(`btn-remove-media-${seq}`);

        const refreshSeqPreview = () => {
            if (!urlInput || !prevBox || !prevName) return;
            if (urlInput.value) {
                prevName.textContent = urlInput.value.substring(urlInput.value.lastIndexOf('/') + 1);
                prevBox.classList.remove('hidden');
            } else {
                prevBox.classList.add('hidden');
            }
        };

        if (btnUp && fileIn && urlInput) {
            btnUp.addEventListener('click', () => fileIn.click());
            fileIn.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (!file) return;
                upInd?.classList.remove('hidden');
                const fd = new FormData();
                fd.append('file', file);
                fetch('{{ route('dashboard.broadcast.upload-media') }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: fd
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            urlInput.value = data.url;
                            refreshSeqPreview();
                        } else {
                            showInlineAlert(data.error || 'Gagal mengunggah file.');
                        }
                    })
                    .catch(() => showInlineAlert('Terjadi kesalahan saat mengunggah file.'))
                    .finally(() => upInd?.classList.add('hidden'));
            });
        }
        btnRem?.addEventListener('click', () => { urlInput.value = ''; refreshSeqPreview(); });
        if (urlInput) {
            urlInput.addEventListener('input', refreshSeqPreview);
            refreshSeqPreview();
        }
    });

    // Floating AI Popover Controls (draggable + keyboard arrow movable)
    const floatingPopover = document.getElementById('floating-ai-popover');
    const floatingToggle = document.getElementById('floating-ai-toggle');
    const floatingForm = document.getElementById('floating-ai-form');
    const floatingInput = document.getElementById('floating-ai-input');
    const floatingSubmit = document.getElementById('floating-ai-submit');

    if (floatingToggle && floatingForm && floatingPopover) {
        floatingToggle.addEventListener('click', () => {
            floatingForm.classList.toggle('hidden');
            if (!floatingForm.classList.contains('hidden')) floatingInput?.focus();
        });

        document.addEventListener('click', (e) => {
            if (floatingSubmit?.disabled) return;
            const inEditor = e.target.closest('#rich-editor, #rich-editor-2, #rich-editor-3');
            if (!inEditor && !floatingPopover.contains(e.target)) {
                floatingPopover.classList.add('hidden');
            }
        });

        const dragHandle = document.getElementById('floating-ai-drag');
        let isDragging = false, dragOffsetX = 0, dragOffsetY = 0;
        const clampMove = (left, top) => {
            const maxLeft = Math.max(8, window.innerWidth - floatingPopover.offsetWidth - 8);
            const maxTop = Math.max(8, window.innerHeight - floatingPopover.offsetHeight - 8);
            floatingPopover.style.left = Math.max(8, Math.min(left, maxLeft)) + 'px';
            floatingPopover.style.top = Math.max(8, Math.min(top, maxTop)) + 'px';
        };
        const startDrag = (clientX, clientY) => {
            const rect = floatingPopover.getBoundingClientRect();
            isDragging = true;
            dragOffsetX = clientX - rect.left;
            dragOffsetY = clientY - rect.top;
        };
        if (dragHandle) {
            dragHandle.addEventListener('mousedown', (e) => { e.preventDefault(); startDrag(e.clientX, e.clientY); });
            document.addEventListener('mousemove', (e) => { if (isDragging) clampMove(e.clientX - dragOffsetX, e.clientY - dragOffsetY); });
            document.addEventListener('mouseup', () => { isDragging = false; });
            dragHandle.addEventListener('touchstart', (e) => { if (e.touches[0]) startDrag(e.touches[0].clientX, e.touches[0].clientY); }, { passive: true });
            document.addEventListener('touchmove', (e) => { if (isDragging && e.touches[0]) clampMove(e.touches[0].clientX - dragOffsetX, e.touches[0].clientY - dragOffsetY); }, { passive: true });
            document.addEventListener('touchend', () => { isDragging = false; });
            dragHandle.addEventListener('keydown', (e) => {
                const rect = floatingPopover.getBoundingClientRect();
                const step = 16;
                if (e.key === 'ArrowLeft') { e.preventDefault(); clampMove(rect.left - step, rect.top); }
                else if (e.key === 'ArrowRight') { e.preventDefault(); clampMove(rect.left + step, rect.top); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); clampMove(rect.left, rect.top - step); }
                else if (e.key === 'ArrowDown') { e.preventDefault(); clampMove(rect.left, rect.top + step); }
            });
        }
    }

    async function runAiOptimize(targetSeq, instructionVal, triggerBtn, onDone) {
        const targetInput = document.getElementById(targetSeq === 1 ? 'message_content' : `message_content_${targetSeq}`) || messageInput;
        const targetEditor = document.getElementById(targetSeq === 1 ? 'rich-editor' : `rich-editor-${targetSeq}`) || richEditor;
        if (!targetInput.value.trim() && !(instructionVal || '').trim()) {
            showInlineAlert('Ketik draf pesan atau isi instruksi AI terlebih dahulu.');
            return;
        }
        const originalText = triggerBtn.innerHTML;
        triggerBtn.disabled = true;
        triggerBtn.textContent = 'Memproses...';
        try {
            const response = await fetch('{{ route("dashboard.broadcast.ai-generate") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ message_content: targetInput.value, prompt: (instructionVal || '').trim() })
            });
            if (!response.ok) {
                const err = await response.json();
                throw new Error(err.message || 'Gagal terhubung dengan layanan AI.');
            }
            const data = await response.json();
            if (data.status === 'success') {
                targetInput.value = data.content;
                targetEditor.innerHTML = convertMarkdownToHtml(data.content);
                if (onDone) onDone();
            } else {
                showInlineAlert(data.message || 'Terjadi kesalahan saat memproses AI.');
            }
        } catch (err) {
            showInlineAlert(err.message || 'Terjadi kesalahan jaringan.');
        } finally {
            triggerBtn.disabled = false;
            triggerBtn.innerHTML = originalText;
        }
    }

    floatingSubmit?.addEventListener('click', () => {
        const seq = parseInt(floatingPopover.dataset.seq || '1', 10);
        runAiOptimize(seq, floatingInput?.value || '', floatingSubmit, () => {
            if (floatingInput) floatingInput.value = '';
            floatingForm?.classList.add('hidden');
        });
    });

    // Select All Contacts Handler
    const selectAllCheckbox = document.getElementById('select-all-contacts');
    if (selectAllCheckbox) {
        const checkboxes = document.querySelectorAll('.contact-checkbox');
        selectAllCheckbox.addEventListener('change', function () {
            checkboxes.forEach(cb => { cb.checked = this.checked; });
        });
        checkboxes.forEach(cb => {
            cb.addEventListener('change', function () {
                selectAllCheckbox.checked = checkboxes.length > 0 && document.querySelectorAll('.contact-checkbox:checked').length === checkboxes.length;
            });
        });
    }
});
</script>
@endsection
