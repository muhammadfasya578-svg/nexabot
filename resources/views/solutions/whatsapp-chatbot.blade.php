<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Chatbot AI - Automasi Percakapan 24/7 | NexaBot</title>
    <meta name="description"
        content="WhatsApp Chatbot AI NexaBot - Otomatisasi respons pelanggan 24/7, tingkatkan closing, dan kelola customer service dengan AI intelligent. Demo gratis sekarang!">
    <meta name="keywords"
        content="whatsapp chatbot, chatbot ai, whatsapp automation, customer service automation, ai response">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website" />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:title" content="WhatsApp Chatbot AI - Automasi Percakapan 24/7 | NexaBot" />
    <meta property="og:description" content="WhatsApp Chatbot AI NexaBot - Otomatisasi respons pelanggan 24/7, tingkatkan closing, dan kelola customer service dengan AI intelligent. Demo gratis sekarang!" />
    <meta property="og:image" content="{{ asset('landing_page/image/logo/logo.png') }}" />
    <meta property="og:image:width" content="512" />
    <meta property="og:image:height" content="512" />

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image" />
    <meta property="twitter:url" content="{{ url()->current() }}" />
    <meta property="twitter:title" content="WhatsApp Chatbot AI - Automasi Percakapan 24/7 | NexaBot" />
    <meta property="twitter:description" content="WhatsApp Chatbot AI NexaBot - Otomatisasi respons pelanggan 24/7, tingkatkan closing, dan kelola customer service dengan AI intelligent. Demo gratis sekarang!" />
    <meta property="twitter:image" content="{{ asset('landing_page/image/logo/logo.png') }}" />

    <!-- Search Engine Schema -->
    <link rel="image_src" href="{{ asset('landing_page/image/logo/logo.png') }}" />
    <meta itemprop="image" content="{{ asset('landing_page/image/logo/logo.png') }}" />

    @vite(['resources/css/app.css'])
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <link rel="shortcut icon" href="{{ asset('favicon.ico?v=3') }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('landing_page/image/logo/logo.png') }}" />
</head>

<body class="bg-gradient-to-br from-slate-50 to-slate-100">
    @include('components.navbar')
    @include('components.preloader')

    <!-- Hero Section -->
    <section class="pt-20 md:pt-32 pb-16 md:pb-24 px-4 sm:px-6 lg:px-8">
        <div class="max-w-5xl mx-auto">
            <div class="text-center mb-12">
                <span class="inline-block px-4 py-2 mb-6 text-sm font-semibold text-green-600 bg-green-50 rounded-full">
                    ✨ Solusi WhatsApp Chatbot Terdepan di Indonesia
                </span>

                <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-gray-900 mb-6 leading-tight">
                    WhatsApp Chatbot AI<br />
                    <span class="text-green-600">Otomatis & Cerdas</span>
                </h1>

                <p class="text-xl text-gray-600 max-w-3xl mx-auto mb-10 leading-relaxed">
                    Balas chat pelanggan otomatis 24/7 dengan AI cerdas. Tingkatkan customer satisfaction, closing rate,
                    dan efisiensi tim sales Anda.
                </p>

                <!-- CTA Buttons -->
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="{{ route('register') }}"
                        class="inline-flex items-center justify-center px-8 py-4 bg-green-600 hover:bg-green-700 text-white font-bold rounded-lg transition-all hover:shadow-lg transform hover:scale-105">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        Coba Fitur Ini
                    </a>
                    <a href="https://wa.me/628132024295?text=Halo%20NexaBot%20AI%20-%20Saya%20tertarik%20dengan%20WhatsApp%20Chatbot%20AI"
                        target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center justify-center px-8 py-4 border-2 border-green-600 text-green-600 hover:bg-green-50 font-bold rounded-lg transition-all">
                        Hubungi Support
                        <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Feature Highlights -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-16">
                <div class="p-6 bg-white rounded-xl shadow-md border border-gray-200 hover:shadow-lg transition-shadow">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-gray-900 mb-2">Respons Instan</h3>
                    <p class="text-gray-600">Balas chat pelanggan 24/7 secara otomatis tanpa henti</p>
                </div>

                <div class="p-6 bg-white rounded-xl shadow-md border border-gray-200 hover:shadow-lg transition-shadow">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-gray-900 mb-2">AI Cerdas</h3>
                    <p class="text-gray-600">Pembelajaran mesin untuk respons yang semakin akurat</p>
                </div>

                <div class="p-6 bg-white rounded-xl shadow-md border border-gray-200 hover:shadow-lg transition-shadow">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-gray-900 mb-2">Analytics Lengkap</h3>
                    <p class="text-gray-600">Dashboard real-time untuk monitor performa chatbot</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-16 md:py-24 px-4 sm:px-6 lg:px-8 bg-white">
        <div class="max-w-5xl mx-auto">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-12 text-center">Fitur Unggulan</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="flex gap-4">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 bg-green-600 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <div>
                        <h3 class="font-semibold text-lg text-gray-900 mb-2">Auto Reply Berbasis Keyword</h3>
                        <p class="text-gray-600">Atur respons otomatis berdasarkan kata kunci yang masuk</p>
                    </div>
                </div>

                <div class="flex gap-4">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 bg-green-600 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <div>
                        <h3 class="font-semibold text-lg text-gray-900 mb-2">Integrasi CRM</h3>
                        <p class="text-gray-600">Sinkronisasi dengan database pelanggan Anda</p>
                    </div>
                </div>

                <div class="flex gap-4">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 bg-green-600 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <div>
                        <h3 class="font-semibold text-lg text-gray-900 mb-2">Multi-Agent Support</h3>
                        <p class="text-gray-600">Transfer chat ke agent manusia jika diperlukan</p>
                    </div>
                </div>

                <div class="flex gap-4">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 bg-green-600 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                    <div>
                        <h3 class="font-semibold text-lg text-gray-900 mb-2">Laporan Komprehensif</h3>
                        <p class="text-gray-600">Export data interaksi untuk analisis lebih mendalam</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 md:py-24 px-4 sm:px-6 lg:px-8 bg-gradient-to-r from-green-600 to-green-700">
        <div class="max-w-4xl mx-auto text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-6">Siap Mengotomatisasi Customer Service?</h2>
            <p class="text-xl text-green-100 mb-10">Tingkatkan efisiensi dan kepuasan pelanggan dengan WhatsApp Chatbot
                AI</p>

            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="{{ route('register') }}"
                    class="inline-flex items-center justify-center px-8 py-4 bg-white text-green-600 hover:bg-gray-50 font-bold rounded-lg transition-all hover:shadow-lg transform hover:scale-105">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    Mulai Sekarang (Gratis)
                </a>
                <a href="https://wa.me/628132024295?text=Saya%20ingin%20mencoba%20WhatsApp%20Chatbot%20AI%20sekarang"
                    target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center justify-center px-8 py-4 border-2 border-white text-white hover:bg-green-600 font-bold rounded-lg transition-all">
                    Hubungi Support
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer with Internal Links -->
    @include('components.landing_page.footer')

    <script>
        // Smooth scroll behavior for links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });

        // Track page view
        if (typeof gtag !== 'undefined') {
            gtag('event', 'page_view', {
                'page_path': '/whatsapp-chatbot'
            });
        }
    </script>
</body>

</html>