<div class="space-y-6">
    <div class="grid gap-6 lg:grid-cols-2">
        <div>
            <label class="mb-2 block text-sm font-semibold text-[#0f172a]">Judul Artikel</label>
            <input type="text" name="title" value="{{ old('title', $blog->title ?? '') }}"
                class="w-full rounded-3xl border border-gray-300 bg-white px-5 py-4 text-sm text-[#0f172a] outline-none transition focus:border-[#16a34a] focus:ring-2 focus:ring-[#dcfce7]" />
            @error('title')<p class="mt-2 text-xs text-[#dc2626]">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="mb-2 block text-sm font-semibold text-[#0f172a]">Meta Title</label>
            <input type="text" name="meta_title" value="{{ old('meta_title', $blog->meta_title ?? '') }}"
                class="w-full rounded-3xl border border-gray-300 bg-white px-5 py-4 text-sm text-[#0f172a] outline-none transition focus:border-[#16a34a] focus:ring-2 focus:ring-[#dcfce7]" />
            @error('meta_title')<p class="mt-2 text-xs text-[#dc2626]">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label class="mb-2 block text-sm font-semibold text-[#0f172a]">Excerpt</label>
        <textarea name="excerpt" rows="3"
            class="w-full rounded-3xl border border-gray-300 bg-white px-5 py-4 text-sm text-[#0f172a] outline-none transition focus:border-[#16a34a] focus:ring-2 focus:ring-[#dcfce7]">{{ old('excerpt', $blog->excerpt ?? '') }}</textarea>
        @error('excerpt')<p class="mt-2 text-xs text-[#dc2626]">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="mb-2 block text-sm font-semibold text-[#0f172a]">Konten Artikel</label>
        <textarea name="content" rows="14"
            class="w-full rounded-[36px] border border-gray-300 bg-white px-5 py-4 text-sm text-[#0f172a] outline-none transition focus:border-[#16a34a] focus:ring-2 focus:ring-[#dcfce7]">{{ old('content', $blog->content ?? '') }}</textarea>
        @error('content')<p class="mt-2 text-xs text-[#dc2626]">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div>
            <label class="mb-2 block text-sm font-semibold text-[#0f172a]">Thumbnail Artikel</label>
            <input type="file" name="featured_image"
                class="w-full rounded-3xl border border-gray-300 bg-white px-5 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#16a34a] focus:ring-2 focus:ring-[#dcfce7]" />
            @error('featured_image')<p class="mt-2 text-xs text-[#dc2626]">{{ $message }}</p>@enderror
            @if (! empty($blog->featured_image))
                <p class="mt-3 text-sm text-gray-600">Gambar saat ini: {{ $blog->featured_image }}</p>
            @endif
        </div>
        <div>
            <label class="mb-2 block text-sm font-semibold text-[#0f172a]">Meta Description</label>
            <textarea name="meta_description" rows="3"
                class="w-full rounded-3xl border border-gray-300 bg-white px-5 py-4 text-sm text-[#0f172a] outline-none transition focus:border-[#16a34a] focus:ring-2 focus:ring-[#dcfce7]">{{ old('meta_description', $blog->meta_description ?? '') }}</textarea>
            @error('meta_description')<p class="mt-2 text-xs text-[#dc2626]">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex flex-col gap-4 rounded-[28px] border border-gray-200 bg-[#f8fafc] p-6">
        <div class="flex items-center gap-4">
            <input type="checkbox" id="published" name="published" value="1" {{ old('published', isset($blog) && $blog->published_at ? '1' : '') ? 'checked' : '' }}
                class="h-5 w-5 rounded border-gray-300 text-[#16a34a] focus:ring-[#16a34a]" />
            <label for="published" class="font-semibold text-[#0f172a]">Terbitkan artikel sekarang</label>
        </div>
        <div>
            <label class="mb-2 block text-sm font-semibold text-[#0f172a]">Tanggal Publish (opsional)</label>
            <input type="datetime-local" name="published_at" value="{{ old('published_at', isset($blog) && $blog->published_at ? $blog->published_at->format('Y-m-d\TH:i') : '') }}"
                class="w-full rounded-3xl border border-gray-300 bg-white px-5 py-4 text-sm text-[#0f172a] outline-none transition focus:border-[#16a34a] focus:ring-2 focus:ring-[#dcfce7]" />
            @error('published_at')<p class="mt-2 text-xs text-[#dc2626]">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('admin.blog.index') }}" class="inline-flex justify-center rounded-full border border-gray-300 px-6 py-3 text-sm font-semibold text-[#0f172a] transition hover:bg-gray-50">Kembali</a>
        <button type="submit" class="inline-flex justify-center rounded-full bg-[#16a34a] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#15803d]">Simpan Artikel</button>
    </div>
</div>
