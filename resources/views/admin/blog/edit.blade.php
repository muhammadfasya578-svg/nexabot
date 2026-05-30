<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit Artikel Blog | NexaBot Admin</title>
    @vite(['resources/css/app.css'])
</head>

<body class="bg-[#F8FAFC] text-[#0F172A]">
    <div class="min-h-screen">
        <header class="border-b border-gray-200 bg-white shadow-sm">
            <div class="container mx-auto px-4 py-6">
                <h1 class="text-3xl font-semibold">Edit Artikel Blog</h1>
                <p class="mt-2 text-sm text-gray-600">Perbarui judul, konten, atau metadata artikel NexaBot.</p>
            </div>
        </header>

        <main class="container mx-auto px-4 py-10">
            <form action="{{ route('admin.blog.update', $blog) }}" method="POST" enctype="multipart/form-data"
                class="space-y-8 rounded-[32px] border border-gray-200 bg-white p-8 shadow-[0_18px_50px_rgba(15,23,42,0.05)]">
                @csrf
                @method('PUT')
                @include('admin.blog.form')
            </form>
        </main>
    </div>
</body>

</html>
