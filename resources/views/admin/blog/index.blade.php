<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Blog NexaBot</title>
    @vite(['resources/css/app.css'])
</head>

<body class="bg-[#F8FAFC] text-[#0F172A]">
    <div class="min-h-screen">
        <header class="border-b border-gray-200 bg-white shadow-sm">
            <div class="container mx-auto px-4 py-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs uppercase tracking-[0.28em] text-[#16a34a]">Admin Blog</p>
                    <h1 class="mt-2 text-3xl font-semibold">Kelola Artikel Blog</h1>
                    <p class="mt-2 text-sm text-gray-600">Tambah, edit, hapus, dan terbitkan artikel blog untuk NexaBot.</p>
                </div>
                <a href="{{ route('admin.blog.create') }}"
                    class="inline-flex items-center justify-center rounded-full bg-[#16a34a] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#15803d]">Tambah Artikel</a>
            </div>
        </header>

        <main class="container mx-auto px-4 py-10">
            @if(session('success'))
                <div class="rounded-3xl border border-[#d1fae5] bg-[#ecfdf5] p-4 text-sm text-[#166534] shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            <div class="mt-6 overflow-hidden rounded-[32px] border border-gray-200 bg-white shadow-[0_18px_50px_rgba(15,23,42,0.05)]">
                <table class="w-full min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-[#f8fafc] text-left text-xs uppercase tracking-[0.18em] text-gray-500">
                        <tr>
                            <th class="px-6 py-4">Judul</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Publish</th>
                            <th class="px-6 py-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($posts as $post)
                            <tr class="hover:bg-[#f8fdf4] transition">
                                <td class="px-6 py-5">
                                    <a href="{{ route('blog.show', $post) }}" class="font-semibold text-[#0f172a] hover:text-[#16a34a]">{{ $post->title }}</a>
                                    <p class="mt-1 text-xs text-gray-500">{{ $post->excerpt }}</p>
                                </td>
                                <td class="px-6 py-5">
                                    <span class="rounded-full bg-[#ecfccb] px-3 py-1 text-xs font-semibold text-[#365314]">{{ $post->published_at ? 'Published' : 'Draft' }}</span>
                                </td>
                                <td class="px-6 py-5 text-sm text-gray-600">{{ $post->published_at?->format('d M Y H:i') ?? '-' }}</td>
                                <td class="px-6 py-5 space-x-2">
                                    <a href="{{ route('admin.blog.edit', $post) }}"
                                        class="inline-flex rounded-full border border-[#16a34a] px-4 py-2 text-xs font-semibold text-[#16a34a] transition hover:bg-[#ecfdf5]">Edit</a>
                                    <form action="{{ route('admin.blog.destroy', $post) }}" method="POST" class="inline-block"
                                        onsubmit="return confirm('Yakin ingin menghapus artikel ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex rounded-full bg-[#fef3f2] px-4 py-2 text-xs font-semibold text-[#b91c1c] transition hover:bg-[#fee2e2]">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-sm text-gray-500">Belum ada artikel blog. Mulai dengan menambahkan artikel baru.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>

</html>
