<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kolaborasi Tim & Hak Akses | NexaBot</title>
    <meta name="description"
        content="Manajemen Tim NexaBot - Undang anggota tim, kelola CS, admin, dan manajer dengan hak akses granular pada setiap workspace. Tingkatkan produktivitas tim Anda!">
    <meta name="keywords"
        content="manajemen tim, multi admin, kolaborasi tim whatsapp, hak akses cs, nexabot team">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website" />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:title" content="Manajemen Kolaborasi Tim & Hak Akses | NexaBot" />
    <meta property="og:description" content="Manajemen Tim NexaBot - Undang anggota tim, kelola CS, admin, dan manajer dengan hak akses granular pada setiap workspace. Tingkatkan produktivitas tim Anda!" />
    <meta property="og:image" content="{{ asset('landing_page/image/logo/logo.png') }}" />
    <meta property="og:image:width" content="512" />
    <meta property="og:image:height" content="512" />

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image" />
    <meta property="twitter:url" content="{{ url()->current() }}" />
    <meta property="twitter:title" content="Manajemen Kolaborasi Tim & Hak Akses | NexaBot" />
    <meta property="twitter:description" content="Manajemen Tim NexaBot - Undang anggota tim, kelola CS, admin, dan manajer dengan hak akses granular pada setiap workspace. Tingkatkan produktivitas tim Anda!" />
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
                    👥 Manajemen & Kolaborasi Tim Multi-User
                </span>

                <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-gray-900 mb-6 leading-tight">
                    Kolaborasi Tim &<br />
                    <span class="text-green-600">Kontrol Hak Akses Granular</span>
                </h1>

                <p class="text-xl text-gray-600 max-w-3xl mx-auto mb-10 leading-relaxed">
                    Satu workspace untuk semua anggota tim Anda. Undang CS, Admin, dan Manager dengan hak akses modul dashboard yang dapat diatur secara spesifik dan aman.
                </p>

                <!-- CTA Buttons -->
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="{{ route('register') }}"
                        class="inline-flex items-center justify-center px-8 py-4 bg-green-600 hover:bg-green-700 text-white font-bold rounded-lg transition-all hover:shadow-lg transform hover:scale-105">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        Coba Fitur Tim
                    </a>
                    <a href="https://wa.me/628132024295?text=Halo%20NexaBot%20AI%20-%20Saya%20tertarik%20dengan%20Fitur%20Manajemen%20Tim"
                        target="_blank" rel="noopener noreferrer"
                        class="inline-flex items-center justify-center px-8 py-4 border-2 border-green-600 text-green-600 hover:bg-green-50 font-bold rounded-lg transition-all">
                        Tanya Support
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
                                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-gray-900 mb-2">Undang Anggota Tim</h3>
                    <p class="text-gray-600">Kirim undangan via email kepada anggota tim Anda dengan peran yang disesuaikan.</p>
                </div>

                <div class="p-6 bg-white rounded-xl shadow-md border border-gray-200 hover:shadow-lg transition-shadow">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-gray-900 mb-2">Hak Akses Granular</h3>
                    <p class="text-gray-600">Batasi modul seperti CRM, Auto Reply, Broadcast, atau AI Settings per anggota tim.</p>
                </div>

                <div class="p-6 bg-white rounded-xl shadow-md border border-gray-200 hover:shadow-lg transition-shadow">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-gray-900 mb-2">Audit Logs</h3>
                    <p class="text-gray-600">Catat semua aktivitas penting yang dilakukan oleh anggota tim di dalam workspace Anda.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-16 md:py-24 px-4 sm:px-6 lg:px-8 bg-white">
        <div class="max-w-5xl mx-auto">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-12 text-center">Mengapa Memilih Kolaborasi NexaBot?</h2>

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
                        <h3 class="font-semibold text-lg text-gray-900 mb-2">Pemisahan Workspace Terisolasi</h3>
                        <p class="text-gray-600">Setiap data pelanggan dan chatbot terisolasi dengan aman di dalam workspace Anda.</p>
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
                        <h3 class="font-semibold text-lg text-gray-900 mb-2">Login Tim yang Cepat & Aman</h3>
                        <p class="text-gray-600">Login instan menggunakan akun Google masing-masing setelah menerima email undangan.</p>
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
                        <h3 class="font-semibold text-lg text-gray-900 mb-2">Hak Akses Fleksibel</h3>
                        <p class="text-gray-600">Sesuaikan peran anggota tim kapan saja dari tab pengaturan tim yang intuitif.</p>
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
                        <h3 class="font-semibold text-lg text-gray-900 mb-2">Audit Keamanan Terjamin</h3>
                        <p class="text-gray-600">Pantau aktivitas pengiriman pesan, pembaruan workflow, dan pergantian model AI.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 md:py-24 px-4 sm:px-6 lg:px-8 bg-gradient-to-r from-green-600 to-green-700">
        <div class="max-w-4xl mx-auto text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-6">Siap Berkolaborasi Bersama Tim Anda?</h2>
            <p class="text-xl text-green-100 mb-10">Optimalkan performa CS dan automasi penjualan dengan manajemen tim profesional.</p>

            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="{{ route('register') }}"
                    class="inline-flex items-center justify-center px-8 py-4 bg-white text-green-600 hover:bg-gray-50 font-bold rounded-lg transition-all hover:shadow-lg transform hover:scale-105">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    Mulai Sekarang (Gratis)
                </a>
                <a href="https://wa.me/628132024295?text=Saya%20ingin%20mencoba%20fitur%20Manajemen%20Tim%20NexaBot%20AI"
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
    </script>
</body>

</html>
