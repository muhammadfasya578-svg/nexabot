<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/logo_title.png') }}" />
    <title>{{ $post->meta_title ?? $post->title . ' | NexaBot' }}</title>
    <meta name="description" content="{{ $post->meta_description ?? $post->excerpt }}" />
    <link rel="canonical" href="{{ url()->current() }}" />
    <meta property="og:title" content="{{ $post->meta_title ?? $post->title . ' | NexaBot' }}" />
    <meta property="og:description" content="{{ $post->meta_description ?? $post->excerpt }}" />
    <meta property="og:image" content="{{ asset('img/blog/' . $post->featured_image) }}" />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:type" content="article" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $post->meta_title ?? $post->title . ' | NexaBot' }}" />
    <meta name="twitter:description" content="{{ $post->meta_description ?? $post->excerpt }}" />
    <meta name="twitter:image" content="{{ asset('img/blog/' . $post->featured_image) }}" />
    @vite(['resources/css/app.css'])
    <script type="application/ld+json">
        {!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $post->title,
    'author' => [
        '@type' => 'Person',
        'name' => 'NexaBot',
    ],
    'publisher' => [
        '@type' => 'Organization',
        'name' => 'NexaBot',
        'logo' => [
            '@type' => 'ImageObject',
            'url' => 'https://nexabot.click/images/logo/logo_title.png',
        ],
    ],
    'datePublished' => $post->published_at?->toIso8601String(),
    'image' => asset('img/blog/' . $post->featured_image),
    'mainEntityOfPage' => url()->current(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
</head>

<body class="bg-[#FDFDFC] text-[#1B1B18]">
    @include('components.preloader')
    <div class="min-h-screen">
        <header class="border-b border-gray-200 bg-white shadow-sm">
            <div class="container mx-auto px-4 py-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs uppercase tracking-[0.28em] text-[#16a34a]">NexaBot Blog</p>
                    <h1 class="mt-2 text-3xl lg:text-4xl font-semibold text-[#0f172a]">{{ $post->title }}</h1>
                    <p class="mt-3 text-sm text-gray-500">Dipublikasikan pada
                        {{ $post->published_at?->format('d M Y') }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 text-sm">
                    <a href="/"
                        class="inline-flex rounded-full border border-gray-200 px-4 py-2 transition hover:border-[#16a34a] hover:text-[#16a34a]">Homepage</a>
                    <a href="/blog"
                        class="inline-flex rounded-full border border-gray-200 px-4 py-2 transition hover:border-[#16a34a] hover:text-[#16a34a]">Daftar
                        Artikel</a>
                </div>
            </div>
        </header>

        <main class="container mx-auto px-4 py-10 lg:flex lg:gap-10 lg:items-start">
            <article class="prose prose-slate max-w-3xl flex-1 space-y-8 text-gray-700">
                <img src="{{ asset('img/blog/' . $post->featured_image) }}" alt="{{ $post->title }}"
                    class="h-72 w-full rounded-[28px] object-cover shadow-lg" />
                <div class="space-y-6">
                    {!! $post->content !!}
                </div>
            </article>

            <aside class="mt-10 w-full lg:mt-0 lg:w-80 space-y-6 lg:self-start">
                <div class="flex items-center justify-between gap-2 px-2">
                    </div>
                    <div
                    class="rounded-[28px] border border-gray-200 bg-white p-4 shadow-[0_18px_50px_rgba(15,23,42,0.05)]">
                    <div
                        class="mb-4 flex items-center gap-3 rounded-[24px] px-4 py-3 text-black">
                       
                        <span class="text-lg font-semibold text-slate-900">Rekomendasi Artikel</span>
                    </div>
                    <div class="space-y-4">
                        @foreach ($relatedPosts as $related)
                            <a href="{{ route('blog.show', $related) }}"
                                class="group block overflow-hidden rounded-[24px] border border-gray-200 transition hover:shadow-lg">
                                <div class="relative h-24 overflow-hidden bg-slate-100">
                                    @if ($related->featured_image)
                                        <img src="{{ asset('img/blog/' . $related->featured_image) }}"
                                            alt="{{ $related->title }}"
                                            class="h-full w-full object-cover transition duration-300 group-hover:scale-105" />
                                    @else
                                        <div class="flex h-full items-center justify-center text-slate-500">No Image</div>
                                    @endif
                                </div>
                                <div class="px-4 py-3">
                                    <p class="text-sm font-semibold text-slate-900">{{ $related->title }}</p>
                                    <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                                        <span>{{ $related->published_at?->format('d M Y') }}</span>
                                        <span class="font-semibold text-emerald-600">Baca →</span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                    <div class="mt-5 text-center">
                        <a href="/blog"
                            class="mx-auto inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-green-600 transition-all duration-300 hover:bg-emerald-100 hover:text-green-700 group">
                            Lihat Semua Artikel
                            <svg class="h-4 w-4 shrink-0 transition-transform duration-300 group-hover:translate-x-1"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                </div>

                <div
                    class="rounded-[28px] border border-gray-200 bg-white p-6 shadow-[0_18px_50px_rgba(15,23,42,0.05)]">
                    <p class="text-xs uppercase tracking-[0.28em] text-[#16a34a]">Tag Populer</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach (['WhatsApp', 'Chatbot', 'AI', 'Automation', 'PPDB', 'Digital Marketing'] as $tag)
                            <span
                                class="rounded-full border border-gray-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-600">{{ $tag }}</span>
                        @endforeach
                    </div>
                </div>
            </aside>
        </main>
    </div>
</body>

</html>