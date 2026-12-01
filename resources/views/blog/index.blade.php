<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <title>Blog WhatsApp Chatbot AI Indonesia | NexaBot</title>
    <meta name="description"
        content="Artikel seputar WhatsApp Chatbot AI, WhatsApp Automation, AI Customer Service, PPDB Online, dan solusi otomatisasi bisnis dari NexaBot." />
    <meta property="og:title" content="Blog WhatsApp Chatbot AI Indonesia | NexaBot" />
    <meta property="og:description"
        content="Artikel seputar WhatsApp Chatbot AI, WhatsApp Automation, AI Customer Service, PPDB Online, dan solusi otomatisasi bisnis dari NexaBot." />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:type" content="website" />
    <meta property="og:image" content="https://nexabot.ti-project.site/images/blog/blog-landing.jpg" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="Blog WhatsApp Chatbot AI Indonesia | NexaBot" />
    <meta name="twitter:description"
        content="Artikel seputar WhatsApp Chatbot AI, WhatsApp Automation, AI Customer Service, PPDB Online, dan solusi otomatisasi bisnis dari NexaBot." />
    <meta name="twitter:image" content="https://nexabot.ti-project.site/images/blog/blog-landing.jpg" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>

<body class="bg-[#FDFDFC] text-[#1B1B18]">
    @include('components.preloader')

    @include('components.navbar')

    {{-- HERO — centered, seperti Takumi --}}
    <div class="bg-gradient-to-b from-green-50 to-white border-b border-green-100 py-16 px-4 text-center">
        <div class="container mx-auto max-w-2xl">
            <div class="inline-flex flex-col items-center gap-2 mb-6">
                <div class="inline-flex items-center gap-3">
                    <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-white border border-green-200 shadow-sm">
                        <img src="{{ asset('landing_page/image/logo/logo.png') }}" alt="NexaBot AI"
                            class="h-7 w-auto object-contain" />
                    </div>
                    <span class="text-lg font-bold text-slate-900">NexaBot AI</span>
                </div>
                <span
                    style="display:inline-block; border-radius:999px; background:#f0fdf4; padding:3px 12px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.1em; color:#16a34a; border: 1px solid #bbf7d0;">
                    WhatsApp Automation
                </span>
            </div>
            <h1 class="text-4xl lg:text-5xl font-bold text-slate-900 mb-4 leading-tight">
                Blog <span class="text-green-600">NexaBot AI</span>
            </h1>
            <p class="text-base text-gray-500 leading-relaxed">
                Wawasan mendalam tentang WhatsApp Chatbot AI, otomasi bisnis, PPDB Online, dan strategi penjualan
                digital.
            </p>
        </div>
    </div>

    {{-- MAIN --}}
    <main class="container mx-auto px-4 py-12 max-w-5xl">

        @if ($posts->isNotEmpty())
            @php
                $latestPost = $posts->first();
                $otherPosts = $posts->slice(1);
            @endphp

            {{-- FEATURED — horizontal card seperti Takumi --}}
            <div class="flex items-center gap-2 mb-6">
                <span class="text-green-500 text-xl">🔥</span>
                <h2 class="text-xl font-bold text-slate-900">Artikel Terbaru</h2>
            </div>

            <div
                class="group rounded-2xl border border-gray-200 bg-white overflow-hidden grid grid-cols-1 md:grid-cols-2 shadow-sm hover:shadow-md transition mb-14">
                {{-- Image kiri --}}
                <div class="relative h-56 md:h-auto overflow-hidden bg-gradient-to-br from-green-50 to-green-100">
                    @if ($latestPost->featured_image)
                        <img src="{{ $latestPost->featured_image_url }}" alt="{{ $latestPost->title }}"
                            class="w-full h-full object-cover transition duration-300 group-hover:scale-105" />
                    @else
                        <div class="flex h-full min-h-[220px] items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14 text-green-400 opacity-60"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                            </svg>
                        </div>
                    @endif
                </div>
                {{-- Teks kanan --}}
                <div class="flex flex-col justify-between p-8">
                    <div>
                        <div class="flex items-center gap-2 mb-4">
                            <span class="inline-flex items-center gap-1 text-xs text-emerald-700 font-medium">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                                    <line x1="16" y1="2" x2="16" y2="6" />
                                    <line x1="8" y1="2" x2="8" y2="6" />
                                    <line x1="3" y1="10" x2="21" y2="10" />
                                </svg>
                                {{ $latestPost->published_at?->format('d F Y') ?? 'Segera' }}
                            </span>
                        </div>
                        <a href="{{ route('blog.show', $latestPost) }}"
                            class="block text-2xl font-bold text-slate-900 leading-snug mb-4 hover:text-green-600 transition">
                            {{ $latestPost->title }}
                        </a>
                        <p class="text-sm text-gray-500 leading-relaxed mb-6 line-clamp-3">{{ $latestPost->excerpt }}</p>
                    </div>
                    <div class="flex items-center justify-between flex-wrap gap-3">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center gap-1.5 text-xs text-gray-500">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-green-500" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                    <circle cx="12" cy="7" r="4" />
                                </svg>
                                NexaBot Team
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-xs text-gray-500">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-green-500" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10" />
                                    <polyline points="12 6 12 12 16 14" />
                                </svg>
                                5 menit baca
                            </span>
                        </div>
                        <a href="{{ route('blog.show', $latestPost) }}"
                            class="inline-flex items-center gap-2 rounded-full bg-green-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-700">
                            Baca Artikel →
                        </a>
                    </div>
                </div>
            </div>

            {{-- SEMUA ARTIKEL — grid 3 kolom seperti Takumi --}}
            @if ($otherPosts->isNotEmpty())
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-slate-900 mb-1">Semua Artikel</h2>
                    <p class="text-sm text-gray-400">Koleksi artikel terbaru dan terpopuler</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6" id="articles-grid">
                    @foreach ($otherPosts as $post)
                        <article
                            class="group flex flex-col rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-sm hover:shadow-md transition hover:-translate-y-0.5">
                            {{-- Thumbnail --}}
                            <div class="relative h-48 overflow-hidden bg-gradient-to-br from-green-50 to-green-100 shrink-0">
                                @if ($post->featured_image)
                                    <img src="{{ $post->featured_image_url }}" alt="{{ $post->title }}"
                                        class="w-full h-full object-cover transition duration-300 group-hover:scale-105" />
                                @else
                                    <div class="flex h-full items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-green-400 opacity-60"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                                        </svg>
                                    </div>
                                @endif
                            </div>
                            {{-- Body --}}
                            <div class="flex flex-col flex-1 p-5">
                                <div class="flex items-center gap-2 flex-wrap mb-3">
                                    <span
                                        class="bg-green-50 text-green-700 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase tracking-widest">WhatsApp
                                        AI</span>
                                    <span
                                        class="text-xs text-gray-400">{{ $post->published_at?->format('d M Y') ?? 'Segera' }}</span>
                                </div>
                                <a href="{{ route('blog.show', $post) }}"
                                    class="block text-base font-bold text-slate-900 leading-snug mb-2 hover:text-green-600 transition line-clamp-2 card-title">
                                    {{ $post->title }}
                                </a>
                                <p class="text-sm text-gray-500 leading-relaxed mb-4 line-clamp-2 card-excerpt">{{ $post->excerpt }}
                                </p>
                                <div class="flex items-center justify-between mt-auto pt-4 border-t border-gray-100">
                                    <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                                        <img src="{{ asset('landing_page/image/logo/logo.png') }}"
                                            class="h-6 w-auto object-contain" alt="NexaBot AI Logo" />
                                        NexaBot AI
                                    </span>
                                    <a href="{{ route('blog.show', $post) }}"
                                        class="text-sm font-semibold text-emerald-700 hover:text-emerald-800 transition inline-flex items-center gap-1 group">
                                        Baca
                                        <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

        @else
            <div class="rounded-2xl border border-gray-200 bg-white p-12 text-center text-sm text-gray-400">
                Belum ada artikel yang tersedia.
            </div>
        @endif

    </main>

    {{-- Client-side search (hidden input, tetap fungsional jika dibutuhkan) --}}
    <script>
        const searchInput = document.getElementById('search-input');
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                const q = this.value.toLowerCase();
                document.querySelectorAll('#articles-grid article').forEach(card => {
                    const title = card.querySelector('.card-title')?.textContent.toLowerCase() ?? '';
                    const excerpt = card.querySelector('.card-excerpt')?.textContent.toLowerCase() ?? '';
                    card.style.display = (title.includes(q) || excerpt.includes(q)) ? '' : 'none';
                });
            });
        }
    </script>

    @include('components.landing_page.footer')
</body>

</html>