<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <title>{{ $post->meta_title ?? $post->title . ' | NexaBot' }}</title>
    <meta name="description" content="{{ $post->meta_description ?? $post->excerpt }}" />
    <link rel="canonical" href="{{ url()->current() }}" />
    <meta property="og:title" content="{{ $post->meta_title ?? $post->title . ' | NexaBot' }}" />
    <meta property="og:description" content="{{ $post->meta_description ?? $post->excerpt }}" />
    <meta property="og:image" content="{{ $post->featured_image_url }}" />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:type" content="article" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $post->meta_title ?? $post->title . ' | NexaBot' }}" />
    <meta name="twitter:description" content="{{ $post->meta_description ?? $post->excerpt }}" />
    <meta name="twitter:image" content="{{ $post->featured_image_url }}" />
    @vite(['resources/css/app.css'])
    <style>
        .blog-article-content > *:first-child { margin-top: 0; }
        .blog-article-content h1 { font-size: 1.75rem; font-weight: 800; color: #0f172a; margin: 1.5rem 0 0.75rem; line-height: 1.25; }
        .blog-article-content h2 { font-size: 1.375rem; font-weight: 800; color: #0f172a; margin: 1.5rem 0 0.65rem; line-height: 1.3; }
        .blog-article-content h3 { font-size: 1.125rem; font-weight: 700; color: #0f172a; margin: 1.25rem 0 0.5rem; line-height: 1.35; }
        .blog-article-content h4 { font-size: 1rem; font-weight: 700; color: #0f172a; margin: 1rem 0 0.4rem; line-height: 1.4; }
        .blog-article-content p { margin: 0.75rem 0; line-height: 1.75; }
        .blog-article-content ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.75rem 0; }
        .blog-article-content ul ul { list-style-type: circle; margin: 0.35rem 0; }
        .blog-article-content ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.75rem 0; }
        .blog-article-content ol ol { list-style-type: lower-alpha; margin: 0.35rem 0; }
        .blog-article-content li { margin: 0.3rem 0; line-height: 1.7; }
        .blog-article-content li > p { margin: 0.25rem 0; }
        .blog-article-content strong,
        .blog-article-content b { font-weight: 700; color: #0f172a; }
        .blog-article-content em,
        .blog-article-content i { font-style: italic; }
        .blog-article-content u { text-decoration: underline; }
        .blog-article-content blockquote { border-left: 3px solid #10b981; padding-left: 1rem; margin: 1rem 0; color: #64748b; font-style: italic; }
        .blog-article-content a { color: #059669; text-decoration: underline; font-weight: 500; }
        .blog-article-content a:hover { color: #047857; }
        .blog-article-content hr { border: 0; border-top: 1px solid #e2e8f0; margin: 1.5rem 0; }
        .blog-article-content img { max-width: 100%; height: auto; border-radius: 0.75rem; margin: 1rem 0; }
        .blog-article-content table { width: 100%; border-collapse: collapse; margin: 1.25rem 0; font-size: 0.9rem; overflow-x: auto; }
        .blog-article-content th,
        .blog-article-content td { border: 1px solid #e2e8f0; padding: 0.65rem 0.9rem; text-align: left; vertical-align: top; }
        .blog-article-content th { background-color: #f8fafc; font-weight: 700; color: #0f172a; }
        .blog-article-content tbody tr:nth-child(even) { background-color: #fafafa; }
        .blog-article-content pre { background-color: #0f172a; color: #f8fafc; padding: 1rem; border-radius: 0.75rem; overflow-x: auto; margin: 1rem 0; font-size: 0.85rem; }
        .blog-article-content code { background-color: #f1f5f9; padding: 0.15rem 0.4rem; border-radius: 0.375rem; font-size: 0.85em; }
        .blog-article-content pre code { background-color: transparent; padding: 0; }
    </style>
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
            'url' => 'https://nexabot.ti-project.site/images/logo/logo_title.png',
        ],
    ],
    'datePublished' => $post->published_at?->toIso8601String(),
    'image' => $post->featured_image_url,
    'mainEntityOfPage' => url()->current(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
</head>

<body class="bg-[#FDFDFC] text-[#1B1B18]">
    @include('components.preloader')
    @include('components.navbar')
    <div class="min-h-screen">

        {{-- Breadcrumb --}}
        <div class="border-b border-gray-100 bg-white">
            <div class="container mx-auto px-4 py-3">
                <nav class="flex items-center gap-2 text-sm text-gray-400" aria-label="Breadcrumb">
                    <a href="/" class="hover:text-green-600 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                    </a>
                    <span>/</span>
                    <a href="/blog" class="hover:text-green-600 transition">Artikel</a>
                    <span>/</span>
                    <span class="text-gray-500 truncate max-w-xs lg:max-w-md">{{ $post->title }}</span>
                </nav>
            </div>
        </div>

        {{-- Main Content --}}

        <main class="container mx-auto max-w-7xl px-4 py-12 lg:py-14 lg:flex lg:gap-10 lg:items-start">
            <article class="prose prose-slate flex-1 space-y-6 text-gray-700 min-w-0">

                {{-- Judul & Meta di atas gambar --}}
                <div class="not-prose space-y-2">
                    <h1 class="text-2xl lg:text-3xl font-bold text-slate-900 leading-snug">{{ $post->title }}</h1>
                    <div class="flex flex-wrap items-center gap-3 text-sm text-gray-500">
                        <span class="flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 7V3m8 4V3M3 11h18M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            {{ $post->published_at?->format('d M Y') }}
                        </span>
                        @if($post->author)
                            <span class="flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                {{ $post->author }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Gambar Featured --}}
                @if ($post->featured_image)
                    <img src="{{ $post->featured_image_url }}" alt="{{ $post->title }}"
                        class="not-prose h-72 w-full rounded-[28px] object-cover shadow-lg" />
                @endif

                {{-- Bagikan ke Sosmed --}}
                <div class="not-prose flex flex-wrap items-center gap-2">
                    <span class="text-sm font-medium text-slate-600">Bagikan:</span>

                    {{-- Facebook --}}
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}"
                        target="_blank" rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-medium text-white bg-[#1877F2] hover:bg-[#166fe5] transition">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987H7.898V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" />
                        </svg>
                        Facebook
                    </a>

                    {{-- Twitter / X --}}
                    <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($post->title) }}"
                        target="_blank" rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-medium text-white bg-[#1DA1F2] hover:bg-[#1a91da] transition">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.748l7.73-8.835L2.25 2.25h6.958l4.27 5.636 4.766-5.636zm-1.161 17.52h1.833L7.084 4.126H5.117L17.083 19.77z" />
                        </svg>
                        Twitter
                    </a>

                    {{-- WhatsApp --}}
                    <a href="https://wa.me/?text={{ urlencode($post->title . ' ' . url()->current()) }}" target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-medium text-white bg-[#25D366] hover:bg-[#1ebe5d] transition">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                        </svg>
                        WhatsApp
                    </a>

                    {{-- LinkedIn --}}
                    <a href="https://www.linkedin.com/shareArticle?mini=true&url={{ urlencode(url()->current()) }}&title={{ urlencode($post->title) }}"
                        target="_blank" rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-medium text-white bg-[#0A66C2] hover:bg-[#0958a8] transition">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z" />
                        </svg>
                        LinkedIn
                    </a>
                </div>

                {{-- Konten Artikel --}}
                <div class="blog-article-content text-base text-slate-700 leading-relaxed">
                    {!! $post->content !!}
                </div>
            </article>

            <aside class="mt-10 w-full lg:mt-0 lg:w-80 space-y-6 lg:self-start lg:sticky lg:top-24">
                <div
                    class="rounded-[28px] border border-gray-200 bg-white p-4 shadow-[0_18px_50px_rgba(15,23,42,0.05)]">
                    <div class="mb-4 flex items-center gap-3 rounded-[24px] px-4 py-3 text-black">

                        <span class="text-lg font-semibold text-slate-900">Rekomendasi Artikel</span>
                    </div>
                    <div class="space-y-4">
                        @foreach ($relatedPosts as $related)
                            <a href="{{ route('blog.show', $related) }}"
                                class="group block overflow-hidden rounded-[24px] border border-gray-200 transition hover:shadow-lg">
                                <div class="relative h-24 overflow-hidden bg-slate-100">
                                    @if ($related->featured_image)
                                        <img src="{{ $related->featured_image_url }}"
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

        <!-- Solutions CTA Section -->
        <section class="py-16 md:py-24 px-4 bg-gradient-to-r from-green-600 to-green-700 text-white">
            <div class="max-w-4xl mx-auto text-center">
                <h2 class="text-3xl md:text-4xl font-bold mb-4">Ingin Mengotomatisasi WhatsApp Bisnis Anda?</h2>
                <p class="text-lg text-green-100 mb-8 leading-relaxed">
                    Gunakan solusi NexaBot AI untuk meningkatkan efisiensi customer service dan penjualan Anda secara otomatis.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="{{ url('/whatsapp-chatbot') }}"
                       class="inline-flex items-center justify-center px-8 py-3 bg-white text-green-600 hover:bg-gray-50 font-bold rounded-lg transition-all hover:shadow-lg transform hover:scale-105">
                        Lihat Solusi NexaBot
                        <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>
                    <a href="https://wa.me/628132024295?text=Saya%20tertarik%20dengan%20solusi%20NexaBot%20AI"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center px-8 py-3 border-2 border-white text-white hover:bg-green-600 font-bold rounded-lg transition-all">
                        Hubungi Kami
                        <svg class="w-5 h-5 ml-2" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.67-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.076 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421-7.403h-.004a9.87 9.87 0 00-5.031 1.378c-3.055 2.2-5.043 5.697-5.043 9.652 0 3.254 1.083 6.413 3.132 9.073l-3.328 3.329c-.036.036-.077.055-.12.054C3.926 23.98 0 20.054 0 15.309 0 8.008 5.738 2 12.726 2c3.456 0 6.67 1.278 9.125 3.566h.004c2.455 2.288 3.972 5.508 3.972 8.743 0 7.305-5.938 13.218-13.304 13.218-1.208 0-2.391-.167-3.523-.48l-3.749 3.749c-.037.037-.079.054-.121.054-.042 0-.084-.017-.121-.054l-3.328-3.328c2.049-2.66 3.132-5.819 3.132-9.073 0-3.955-1.988-7.452-5.043-9.652"/>
                        </svg>
                    </a>
                </div>
            </div>
        </section>
    </div>

    @include('components.landing_page.footer')
</body>

</html>