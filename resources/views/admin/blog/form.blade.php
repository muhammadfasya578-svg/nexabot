@php
    $initialImageUrl = ! empty($blog->featured_image) ? $blog->featured_image_url : '';
@endphp

<div class="space-y-6" x-data="{
    previewUrl: @js($initialImageUrl),
    removeExisting: false,
    handleFileChange(event) {
        const file = event.target.files[0];
        if (!file) return;
        this.removeExisting = false;
        const reader = new FileReader();
        reader.onload = (e) => { this.previewUrl = e.target.result; };
        reader.readAsDataURL(file);
    },
    clearImage() {
        this.previewUrl = '';
        this.removeExisting = true;
        if (this.$refs.imageInput) {
            this.$refs.imageInput.value = '';
        }
    }
}">
    <div class="grid gap-5 lg:grid-cols-2">
        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Judul Artikel</label>
            <input type="text" name="title" value="{{ old('title', $blog->title ?? '') }}" required
                class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-3 text-sm font-semibold text-slate-900 dark:text-slate-100 outline-none transition focus:border-emerald-500" />
            @error('title')<p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Meta Title</label>
            <input type="text" name="meta_title" value="{{ old('meta_title', $blog->meta_title ?? '') }}"
                class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-3 text-sm font-semibold text-slate-900 dark:text-slate-100 outline-none transition focus:border-emerald-500" />
            @error('meta_title')<p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Excerpt</label>
        <textarea name="excerpt" rows="3" required
            class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-3 text-sm font-medium text-slate-900 dark:text-slate-100 outline-none transition focus:border-emerald-500">{{ old('excerpt', $blog->excerpt ?? '') }}</textarea>
        @error('excerpt')<p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
    </div>

    <div x-data="{
        htmlContent: @js(old('content', $blog->content ?? '')),
        currentBlock: 'p',
        activeFormats: {
            bold: false,
            italic: false,
            underline: false,
            strikeThrough: false,
            insertUnorderedList: false,
            insertOrderedList: false,
            justifyLeft: false,
            justifyCenter: false,
            justifyRight: false
        },
        init() {
            this.$refs.visualEditor.innerHTML = this.htmlContent || '';
            document.addEventListener('selectionchange', () => {
                if (document.activeElement === this.$refs.visualEditor) {
                    this.updateToolbarState();
                }
            });
        },
        syncFromVisual() {
            this.htmlContent = this.$refs.visualEditor.innerHTML;
        },
        updateToolbarState() {
            for (const cmd of Object.keys(this.activeFormats)) {
                try {
                    this.activeFormats[cmd] = document.queryCommandState(cmd);
                } catch (e) {
                    this.activeFormats[cmd] = false;
                }
            }
            try {
                const rawBlock = (document.queryCommandValue('formatBlock') || '').toLowerCase().replace(/[<>]/g, '');
                this.currentBlock = ['p', 'h2', 'h3', 'h4', 'blockquote'].includes(rawBlock) ? rawBlock : 'p';
            } catch (e) {
                this.currentBlock = 'p';
            }
        },
        exec(command, value = null) {
            this.$refs.visualEditor.focus();
            document.execCommand(command, false, value);
            this.syncFromVisual();
            this.updateToolbarState();
        },
        formatBlock(tag) {
            if (!tag) return;
            this.exec('formatBlock', '<' + tag + '>');
        },
        insertLink() {
            const url = prompt('Masukkan URL tautan (contoh: https://nexabot.ti-project.site):', 'https://');
            if (url) {
                this.exec('createLink', url);
            }
        },
        btnClass(cmd) {
            return this.activeFormats[cmd]
                ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-500/30 dark:bg-emerald-950/50 dark:text-emerald-400'
                : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800';
        }
    }">
        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Konten Artikel</label>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 overflow-hidden focus-within:border-emerald-500 transition">
            {{-- Toolbar --}}
            <div class="flex flex-wrap items-center gap-1 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-3 py-2">
                {{-- Block Format (Paragraph / Headings) --}}
                <select :value="currentBlock" @change="formatBlock($event.target.value)"
                    class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1 text-xs font-bold text-slate-700 dark:text-slate-200 outline-none cursor-pointer">
                    <option value="p">Paragraf</option>
                    <option value="h2">Judul (H2)</option>
                    <option value="h3">Subjudul (H3)</option>
                    <option value="h4">Subjudul Kecil (H4)</option>
                    <option value="blockquote">Kutipan</option>
                </select>

                <span class="h-5 w-px bg-slate-200 dark:bg-slate-700 mx-1"></span>

                {{-- Inline Formatting --}}
                <button type="button" @mousedown.prevent="exec('bold')" title="Tebal (Bold)"
                    :class="btnClass('bold')" class="p-1.5 rounded-lg transition cursor-pointer">
                    <i data-lucide="bold" class="w-4 h-4"></i>
                </button>
                <button type="button" @mousedown.prevent="exec('italic')" title="Miring (Italic)"
                    :class="btnClass('italic')" class="p-1.5 rounded-lg transition cursor-pointer">
                    <i data-lucide="italic" class="w-4 h-4"></i>
                </button>
                <button type="button" @mousedown.prevent="exec('underline')" title="Garis Bawah (Underline)"
                    :class="btnClass('underline')" class="p-1.5 rounded-lg transition cursor-pointer">
                    <i data-lucide="underline" class="w-4 h-4"></i>
                </button>
                <button type="button" @mousedown.prevent="exec('strikeThrough')" title="Coret (Strikethrough)"
                    :class="btnClass('strikeThrough')" class="p-1.5 rounded-lg transition cursor-pointer">
                    <i data-lucide="strikethrough" class="w-4 h-4"></i>
                </button>

                <span class="h-5 w-px bg-slate-200 dark:bg-slate-700 mx-1"></span>

                {{-- Lists --}}
                <button type="button" @mousedown.prevent="exec('insertUnorderedList')" title="Daftar Bullet (List)"
                    :class="btnClass('insertUnorderedList')" class="p-1.5 rounded-lg transition cursor-pointer">
                    <i data-lucide="list" class="w-4 h-4"></i>
                </button>
                <button type="button" @mousedown.prevent="exec('insertOrderedList')" title="Daftar Bernomor (Numbered List)"
                    :class="btnClass('insertOrderedList')" class="p-1.5 rounded-lg transition cursor-pointer">
                    <i data-lucide="list-ordered" class="w-4 h-4"></i>
                </button>

                <span class="h-5 w-px bg-slate-200 dark:bg-slate-700 mx-1"></span>

                {{-- Alignment --}}
                <button type="button" @mousedown.prevent="exec('justifyLeft')" title="Rata Kiri"
                    :class="btnClass('justifyLeft')" class="p-1.5 rounded-lg transition cursor-pointer">
                    <i data-lucide="align-left" class="w-4 h-4"></i>
                </button>
                <button type="button" @mousedown.prevent="exec('justifyCenter')" title="Rata Tengah"
                    :class="btnClass('justifyCenter')" class="p-1.5 rounded-lg transition cursor-pointer">
                    <i data-lucide="align-center" class="w-4 h-4"></i>
                </button>
                <button type="button" @mousedown.prevent="exec('justifyRight')" title="Rata Kanan"
                    :class="btnClass('justifyRight')" class="p-1.5 rounded-lg transition cursor-pointer">
                    <i data-lucide="align-right" class="w-4 h-4"></i>
                </button>

                <span class="h-5 w-px bg-slate-200 dark:bg-slate-700 mx-1"></span>

                {{-- Link, Clear, Undo/Redo --}}
                <button type="button" @mousedown.prevent="insertLink()" title="Sisipkan Tautan"
                    class="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                    <i data-lucide="link" class="w-4 h-4"></i>
                </button>
                <button type="button" @mousedown.prevent="exec('removeFormat')" title="Hapus Format"
                    class="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                    <i data-lucide="remove-formatting" class="w-4 h-4"></i>
                </button>
                <button type="button" @mousedown.prevent="exec('undo')" title="Undo"
                    class="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                    <i data-lucide="undo-2" class="w-4 h-4"></i>
                </button>
                <button type="button" @mousedown.prevent="exec('redo')" title="Redo"
                    class="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                    <i data-lucide="redo-2" class="w-4 h-4"></i>
                </button>
            </div>

            {{-- Visual WYSIWYG Editor --}}
            <div x-ref="visualEditor" contenteditable="true"
                @input="syncFromVisual(); updateToolbarState()"
                @mouseup="updateToolbarState()"
                @keyup="updateToolbarState()"
                @focus="updateToolbarState()"
                @blur="syncFromVisual()"
                class="blog-rich-editor min-h-[320px] max-h-[560px] overflow-y-auto px-5 py-4 text-sm text-slate-900 dark:text-slate-100 outline-none bg-white dark:bg-slate-950/30">
            </div>

            <textarea name="content" x-model="htmlContent" class="hidden"></textarea>
        </div>
        @error('content')<p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror

        <style>
            .blog-rich-editor h2 { font-size: 1.375rem; font-weight: 800; margin: 1.1rem 0 0.5rem; line-height: 1.3; }
            .blog-rich-editor h3 { font-size: 1.125rem; font-weight: 700; margin: 0.9rem 0 0.4rem; line-height: 1.35; }
            .blog-rich-editor h4 { font-size: 1rem; font-weight: 700; margin: 0.75rem 0 0.35rem; }
            .blog-rich-editor p { margin: 0.5rem 0; line-height: 1.7; }
            .blog-rich-editor ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
            .blog-rich-editor ul ul { list-style-type: circle; margin: 0.25rem 0; }
            .blog-rich-editor ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
            .blog-rich-editor ol ol { list-style-type: lower-alpha; margin: 0.25rem 0; }
            .blog-rich-editor li { margin: 0.25rem 0; line-height: 1.7; }
            .blog-rich-editor blockquote { border-left: 3px solid #10b981; padding-left: 0.9rem; margin: 0.75rem 0; color: #64748b; font-style: italic; }
            .blog-rich-editor a { color: #059669; text-decoration: underline; }
            .blog-rich-editor table { width: 100%; border-collapse: collapse; margin: 1rem 0; font-size: 0.875rem; }
            .blog-rich-editor th,
            .blog-rich-editor td { border: 1px solid #e2e8f0; padding: 0.55rem 0.75rem; text-align: left; vertical-align: top; }
            .blog-rich-editor th { background-color: #f8fafc; font-weight: 700; }
            .blog-rich-editor hr { border: 0; border-top: 1px solid #e2e8f0; margin: 1.25rem 0; }
            .blog-rich-editor img { max-width: 100%; height: auto; border-radius: 0.75rem; margin: 0.75rem 0; }
        </style>
    </div>

    <div class="grid gap-5 lg:grid-cols-2 items-start">
        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Gambar / Thumbnail Artikel</label>
            <input type="hidden" name="remove_featured_image" :value="removeExisting ? '1' : '0'" />

            <div class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950/40 p-4 space-y-3">
                <template x-if="previewUrl">
                    <div class="relative overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                        <img :src="previewUrl" alt="Preview Thumbnail" class="w-full h-44 object-cover" />
                        <button type="button" @click="clearImage()"
                            class="absolute top-2.5 right-2.5 inline-flex items-center gap-1 rounded-lg bg-slate-900/75 hover:bg-rose-600 text-white px-2.5 py-1 text-[11px] font-bold transition cursor-pointer">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            <span>Hapus</span>
                        </button>
                    </div>
                </template>

                <label class="flex flex-col items-center justify-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-4 text-center cursor-pointer hover:border-emerald-500 transition">
                    <i data-lucide="upload-cloud" class="w-5 h-5 text-emerald-600"></i>
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-200" x-text="previewUrl ? 'Ganti Gambar Thumbnail' : 'Pilih atau Upload Gambar'"></span>
                    <span class="text-[11px] text-slate-400">JPG, PNG, WEBP maksimal 4 MB</span>
                    <input type="file" name="featured_image" accept="image/*" x-ref="imageInput" @change="handleFileChange($event)" class="hidden" />
                </label>
            </div>
            @error('featured_image')<p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Meta Description</label>
            <textarea name="meta_description" rows="5"
                class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-3 text-sm font-medium text-slate-900 dark:text-slate-100 outline-none transition focus:border-emerald-500">{{ old('meta_description', $blog->meta_description ?? '') }}</textarea>
            @error('meta_description')<p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/40 p-5">
        <div class="flex items-center gap-3">
            <input type="checkbox" id="published" name="published" value="1" {{ old('published', isset($blog) && $blog->published_at ? '1' : '') ? 'checked' : '' }}
                class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
            <label for="published" class="text-sm font-bold text-slate-800 dark:text-slate-200 cursor-pointer">Terbitkan artikel sekarang</label>
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tanggal Publish (opsional)</label>
            <input type="datetime-local" name="published_at" value="{{ old('published_at', isset($blog) && $blog->published_at ? $blog->published_at->format('Y-m-d\TH:i') : '') }}"
                class="w-full sm:w-72 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-2.5 text-sm font-semibold text-slate-900 dark:text-slate-100 outline-none transition focus:border-emerald-500" />
            @error('published_at')<p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
        <a href="{{ route('admin.blog.index') }}" class="inline-flex justify-center rounded-xl border border-slate-200 dark:border-slate-700 px-5 py-2.5 text-xs font-bold text-slate-700 dark:text-slate-300 transition hover:bg-slate-50 dark:hover:bg-slate-800">Batal</a>
        <button type="submit" class="btn btn-emerald inline-flex justify-center rounded-xl px-6 py-2.5 text-xs font-bold transition shadow-sm cursor-pointer">Simpan Artikel</button>
    </div>
</div>
