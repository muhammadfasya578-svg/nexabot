<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/logo_title.png') }}" />
    <title>Blog WhatsApp Chatbot AI Indonesia | NexaBot</title>
    <meta name="description"
        content="Artikel seputar WhatsApp Chatbot AI, WhatsApp Automation, AI Customer Service, PPDB Online, dan solusi otomatisasi bisnis dari NexaBot." />
    <meta property="og:title" content="Blog WhatsApp Chatbot AI Indonesia | NexaBot" />
    <meta property="og:description"
        content="Artikel seputar WhatsApp Chatbot AI, WhatsApp Automation, AI Customer Service, PPDB Online, dan solusi otomatisasi bisnis dari NexaBot." />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:type" content="website" />
    <meta property="og:image" content="https://nexabot.click/images/blog/blog-landing.jpg" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="Blog WhatsApp Chatbot AI Indonesia | NexaBot" />
    <meta name="twitter:description"
        content="Artikel seputar WhatsApp Chatbot AI, WhatsApp Automation, AI Customer Service, PPDB Online, dan solusi otomatisasi bisnis dari NexaBot." />
    <meta name="twitter:image" content="https://nexabot.click/images/blog/blog-landing.jpg" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f9fafb;
            color: #111827;
        }

        /* Scoped icon color for blog pages to match site theme */
        .blog-icons svg {
            color: #16a34a;
        }

        .blog-icons svg[fill="currentColor"] {
            fill: currentColor;
        }

        .blog-icons svg[stroke="currentColor"] {
            stroke: currentColor;
        }

        /* TOP BAR */
        .top-bar {
            background: #16a34a;
            padding: 8px 24px;
            display: flex;
            gap: 16px;
            font-size: 12px;
            color: #fff;
            align-items: center;
        }

        .top-bar a {
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            transition: color 0.15s;
        }

        .top-bar a:hover {
            color: #fff;
        }

        .top-bar .tb-right {
            margin-left: auto;
            display: flex;
            gap: 20px;
        }

        /* NAVBAR */
        .navbar {
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .navbar-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 18px;
            color: #16a34a;
            text-decoration: none;
        }

        .navbar-logo-icon {
            width: 36px;
            height: 36px;
            background: #16a34a;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 16px;
        }

        .nav-links {
            display: flex;
            gap: 4px;
        }

        .nav-links a {
            font-size: 13px;
            color: #6b7280;
            text-decoration: none;
            padding: 6px 14px;
            border-radius: 6px;
            transition: background 0.15s, color 0.15s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            background: #f0fdf4;
            color: #16a34a;
        }

        .nav-search-btn {
            background: #16a34a;
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 18px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
        }

        .nav-search-btn:hover {
            background: #15803d;
        }

        /* HERO */
        .hero-section {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            padding: 44px 24px 36px;
            border-bottom: 1px solid #bbf7d0;
        }

        .hero-inner {
            max-width: 1100px;
            margin: 0 auto;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fff;
            border: 1px solid #86efac;
            color: #15803d;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 14px;
            border-radius: 20px;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .hero-title {
            font-size: 30px;
            font-weight: 700;
            color: #14532d;
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .hero-title span {
            color: #16a34a;
        }

        .hero-desc {
            font-size: 14px;
            color: #166534;
            max-width: 540px;
            line-height: 1.75;
            margin-bottom: 22px;
        }

        .hero-tags {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .hero-tag {
            background: #fff;
            border: 1px solid #86efac;
            color: #166534;
            font-size: 12px;
            font-weight: 600;
            padding: 5px 16px;
            border-radius: 20px;
        }

        /* MAIN */
        .main-content {
            max-width: 1100px;
            margin: 0 auto;
            padding: 36px 24px;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
        }

        .section-header svg {
            color: #16a34a;
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
        }

        /* FEATURED ARTICLE */
        .featured-card {
            background: #ffffff;
            border-radius: 22px;
            border: 1px solid rgba(22, 163, 74, 0.12);
            overflow: hidden;
            display: grid;
            grid-template-columns: minmax(300px, 1.2fr) minmax(320px, 0.8fr);
            margin-bottom: 40px;
            box-shadow: 0 16px 50px rgba(22, 163, 74, 0.08);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .featured-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 24px 70px rgba(22, 163, 74, 0.14);
        }

        .featured-img {
            background: linear-gradient(135deg, #ecfdf5 0%, #ddf7dd 100%);
            min-height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px;
            position: relative;
            overflow: hidden;
        }

        .featured-img::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(circle at 20% 35%, rgba(22, 163, 74, 0.14) 0%, transparent 45%),
                radial-gradient(circle at 85% 15%, rgba(134, 239, 172, 0.12) 0%, transparent 40%);
        }

        .featured-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            position: absolute;
            inset: 0;
        }

        .featured-img-placeholder {
            text-align: center;
            color: #0f172a;
            z-index: 1;
            position: relative;
        }

        .featured-img-placeholder svg {
            width: 72px;
            height: 72px;
            opacity: 0.95;
            margin-bottom: 16px;
        }

        .featured-img-placeholder p {
            font-size: 14px;
            color: #166534;
            line-height: 1.7;
            font-weight: 600;
        }

        .featured-body {
            padding: 42px 36px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 24px;
            min-height: 100%;
        }

        .featured-cta {
            margin-top: auto;
            align-self: flex-start;
            white-space: nowrap;
        }

        .art-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .art-tag-new {
            background: #effaf5;
            color: #166534;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 9999px;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .art-date,
        .art-read-time {
            font-size: 12px;
            color: #475569;
        }

        .art-dot {
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: #d1fae5;
            flex-shrink: 0;
        }

        .featured-title {
            font-size: 28px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.3;
            margin-bottom: 18px;
            text-decoration: none;
            display: block;
            transition: color 0.15s ease;
        }

        .featured-title:hover {
            color: #16a34a;
        }

        .featured-excerpt {
            font-size: 15px;
            color: #475569;
            line-height: 1.85;
            margin-bottom: 28px;
        }

        .feat-author {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 28px;
        }

        .author-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #d1fae5;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #166534;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .author-name {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }

        .author-meta {
            font-size: 12px;
            color: #6b7280;
        }

        .btn-read {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #16a34a;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            padding: 13px 24px;
            border-radius: 9999px;
            text-decoration: none;
            transition: background 0.2s ease, transform 0.2s ease;
            width: fit-content;
        }

        .btn-read:hover {
            background: #15803d;
            transform: translateY(-1px);
        }

        .btn-read svg {
            width: 16px;
            height: 16px;
        }

        /* ALL ARTICLES */
        .all-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 26px;
            gap: 16px;
            flex-wrap: wrap;
        }

        .all-subtitle {
            font-size: 13px;
            color: #475569;
        }

        .search-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #ffffff;
            border: 1px solid rgba(22, 163, 74, 0.16);
            border-radius: 14px;
            padding: 0 16px;
            height: 42px;
            min-width: 240px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .search-bar:focus-within {
            border-color: #16a34a;
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.08);
        }

        .search-bar input {
            border: none;
            background: transparent;
            font-size: 13px;
            color: #0f172a;
            outline: none;
            width: 180px;
            font-family: inherit;
        }

        .search-bar svg {
            color: #16a34a;
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }

        /* ARTICLE GRID */
        .articles-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 26px;
        }

        .art-card {
            background: #ffffff;
            border-radius: 22px;
            border: 1px solid rgba(22, 163, 74, 0.12);
            overflow: hidden;
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }

        .art-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 45px rgba(22, 163, 74, 0.1);
        }

        .card-img {
            height: 200px;
            overflow: hidden;
            position: relative;
            background: linear-gradient(135deg, #ecfdf5 0%, #dcfce7 100%);
        }

        .card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .art-card:hover .card-img img {
            transform: scale(1.07);
        }

        .card-img-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card-img-placeholder svg {
            width: 56px;
            height: 56px;
            color: rgba(22, 163, 74, 0.85);
        }

        .card-body {
            padding: 22px;
        }

        .card-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }

        .card-tag {
            background: #ecfdf5;
            color: #166534;
            font-size: 10px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 9999px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .card-date {
            font-size: 11px;
            color: #64748b;
        }

        .card-title {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.5;
            margin-bottom: 10px;
            text-decoration: none;
            display: block;
            transition: color 0.15s ease;
        }

        .card-title:hover {
            color: #16a34a;
        }

        .card-excerpt {
            font-size: 13px;
            color: #475569;
            line-height: 1.75;
            margin-bottom: 20px;
        }

        .card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 18px;
            border-top: 1px solid #ecfdf5;
        }

        .card-author {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sm-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #d1fae5;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #166534;
            font-size: 11px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .card-author-name {
            font-size: 12px;
            color: #475569;
        }

        .read-link {
            font-size: 12px;
            font-weight: 700;
            color: #115e20;
            background: #ecfdf5;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 14px;
            border-radius: 9999px;
            border: 1px solid rgba(22, 163, 74, 0.14);
            transition: background 0.2s ease, color 0.2s ease, transform 0.2s ease;
        }

        .read-link:hover {
            color: #0f5132;
            background: #d1fae5;
            transform: translateY(-1px);
        }

        .read-link svg {
            width: 14px;
            height: 14px;
            color: currentColor;
        }

        /* EMPTY STATE */
        .empty-state {
            background: #fff;
            border-radius: 16px;
            border: 1px solid #e5e7eb;
            padding: 48px;
            text-align: center;
            color: #6b7280;
            font-size: 14px;
        }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .featured-card {
                grid-template-columns: 1fr;
            }

            .featured-img {
                min-height: 220px;
            }

            .articles-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .nav-links {
                display: none;
            }
        }

        @media (max-width: 600px) {
            .articles-grid {
                grid-template-columns: 1fr;
            }

            .hero-title {
                font-size: 22px;
            }

            .top-bar .tb-right {
                display: none;
            }
        }
    </style>
</head>

<body>
    @include('components.preloader')

    {{-- NAVBAR --}}
    <nav class="navbar">
        <a href="/"
            class="flex items-center gap-2 md:gap-3 text-sm md:text-base font-semibold tracking-tight text-[#0f172a]">
            <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-7 md:h-9 w-auto object-contain"
                alt="NexaBot AI Logo" />
            <span>NexaBot AI</span>
        </a>
        <div class="nav-links">
            <a href="/">Beranda</a>
            <a href="/pricing/basic">Pricing Basic</a>
            <a href="/pricing/pro">Pricing Pro</a>
            <a href="/pricing/business">Pricing Business</a>
            <a href="/blog" class="active">Artikel</a>
            <a href="/pricing/smart-admission">Smart Admission</a>
        </div>
        <button class="nav-search-btn" onclick="document.getElementById('search-input').focus()">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <circle cx="11" cy="11" r="8" />
                <path d="m21 21-4.3-4.3" />
            </svg>
            Cari Artikel
        </button>
    </nav>

    {{-- HERO --}}
    <div class="hero-section">
        <div class="hero-inner">
            <div class="hero-badge">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor"
                    aria-hidden="true">
                    <path
                        d="M12 2L9.19 8.63 2 9.24l5.46 4.73L5.82 21 12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2z" />
                </svg>
                Artikel & Insight
            </div>
            <h1 class="hero-title">Blog <span>NexaBot AI</span></h1>
            <p class="hero-desc">Kumpulan artikel premium untuk bisnis WhatsApp Chatbot AI, WhatsApp Automation, PPDB
                Online Otomatis, dan strategi penjualan digital.</p>
            <div class="hero-tags">
                <span class="hero-tag">WhatsApp Chatbot AI</span>
                <span class="hero-tag">WhatsApp Automation</span>
                <span class="hero-tag">PPDB Online Otomatis</span>
                <span class="hero-tag">Strategi Penjualan Digital</span>
            </div>
        </div>
    </div>

    {{-- MAIN CONTENT --}}
    <main class="main-content blog-icons">

        @if ($posts->isNotEmpty())
            @php
                $latestPost = $posts->first();
                $otherPosts = $posts->slice(1);
            @endphp

            {{-- FEATURED ARTICLE --}}
            <div class="section-header">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"
                    aria-hidden="true">
                    <path
                        d="M12 2L9.19 8.63 2 9.24l5.46 4.73L5.82 21 12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2z" />
                </svg>
                <span class="section-title">Artikel Terbaru</span>
            </div>

            <div class="featured-card">
                {{-- Image --}}
                <div class="featured-img">
                    @if ($latestPost->featured_image)
                        <img src="{{ asset('img/blog/' . $latestPost->featured_image) }}" alt="{{ $latestPost->title }}" />
                    @else
                        <div class="featured-img-placeholder">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                            </svg>
                            <p>WhatsApp Chatbot AI<br>untuk Bisnis Modern</p>
                        </div>
                    @endif
                </div>

                {{-- Body --}}
                <div class="featured-body">
                    <div class="art-meta">
                        <span class="art-tag-new">Terbaru</span>
                        <span class="art-dot"></span>
                        <span class="art-date">{{ $latestPost->published_at?->format('d M Y') ?? 'Segera' }}</span>
                        <span class="art-dot"></span>
                        <span class="art-read-time">5 menit baca</span>
                    </div>

                    <a href="{{ route('blog.show', $latestPost) }}" class="featured-title">
                        {{ $latestPost->title }}
                    </a>

                    <p class="featured-excerpt">{{ $latestPost->excerpt }}</p>

                    <div class="feat-author">
                        <div class="author-avatar">
                            <img src="{{ asset('landing_page/image/logo/logo.png') }}"
                                class="h-7 md:h-9 w-auto object-contain" alt="NexaBot AI Logo" />
                        </div>
                        <div>
                            <div class="author-name">NexaBot Team</div>
                            <div class="author-meta">NexaBot Blog</div>
                        </div>
                    </div>
                    <a href="{{ route('blog.show', $latestPost) }}" class="read-link">
                        Baca selengkapnya
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14" />
                            <path d="m12 5 7 7-7 7" />
                        </svg>
                    </a>
                </div>
            </div>

            {{-- ALL ARTICLES --}}
            <div class="section-header">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    aria-hidden="true">
                    <rect width="7" height="7" x="3" y="3" rx="1" />
                    <rect width="7" height="7" x="14" y="3" rx="1" />
                    <rect width="7" height="7" x="3" y="14" rx="1" />
                    <rect width="7" height="7" x="14" y="14" rx="1" />
                </svg>
                <span class="section-title">Semua Artikel</span>
            </div>

            <div class="all-header">
                <p class="all-subtitle">Koleksi artikel terbaru dan terpopuler</p>
                <div class="search-bar">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                    <input id="search-input" type="text" placeholder="Cari artikel..." />
                </div>
            </div>

            @if ($otherPosts->isNotEmpty())
                <div class="articles-grid" id="articles-grid">
                    @foreach ($otherPosts as $post)
                        <article class="art-card">
                            <div class="card-img">
                                @if ($post->featured_image)
                                    <img src="{{ asset('img/blog/' . $post->featured_image) }}" alt="{{ $post->title }}" />
                                @else
                                    <div class="card-img-placeholder">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                                        </svg>
                                    </div>
                                @endif
                            </div>
                            <div class="card-body">
                                <div class="card-meta">
                                    <span class="card-tag">WhatsApp AI</span>
                                    <span class="art-dot"></span>
                                    <span class="card-date">{{ $post->published_at?->format('d M Y') ?? 'Segera' }}</span>
                                </div>
                                <a href="{{ route('blog.show', $post) }}" class="card-title">
                                    {{ $post->title }}
                                </a>
                                <p class="card-excerpt">{{ $post->excerpt }}</p>
                                <div class="card-footer">
                                    <div class="card-author">
                                        <div class="sm-avatar">
                                            <img src="{{ asset('landing_page/image/logo/logo.png') }}"
                                                class="h-7 md:h-9 w-auto object-contain" alt="NexaBot AI Logo" />
                                        </div>
                                        <span class="card-author-name">NexaBot Blog</span>
                                    </div>
                                    <a href="{{ route('blog.show', $post) }}"
                                        class="text-sm font-medium inline-flex items-center gap-1.5 text-green-600 hover:text-green-700 transition-all duration-300 hover:translate-x-1 group">
                                        Baca selengkapnya
                                        <svg class="h-4 w-4 shrink-0 transition-transform duration-300 group-hover:translate-x-1"
                                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </a>
                                    
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="empty-state">
                    Belum ada artikel tambahan untuk ditampilkan.
                </div>
            @endif

        @else
            <div class="empty-state">
                Belum ada artikel yang tersedia.
            </div>
        @endif

    </main>

    {{-- Simple client-side search --}}
    <script>
        const searchInput = document.getElementById('search-input');
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                const q = this.value.toLowerCase();
                document.querySelectorAll('#articles-grid .art-card').forEach(card => {
                    const title = card.querySelector('.card-title')?.textContent.toLowerCase() ?? '';
                    const excerpt = card.querySelector('.card-excerpt')?.textContent.toLowerCase() ?? '';
                    card.style.display = (title.includes(q) || excerpt.includes(q)) ? '' : 'none';
                });
            });
        }
    </script>
</body>

</html>