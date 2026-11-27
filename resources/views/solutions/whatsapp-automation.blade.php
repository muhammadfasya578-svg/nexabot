<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Automation - Otomasi Workflow Bisnis | NexaBot</title>
    <meta name="description" content="WhatsApp Automation NexaBot - Kelola alur kerja bisnis, picu kampanye pemasaran, dan pandu siklus hidup pelanggan langsung via WhatsApp.">
    <meta name="keywords" content="whatsapp automation, workflow automation, marketing automation, business automation">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website" />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:title" content="WhatsApp Automation - Otomasi Workflow Bisnis | NexaBot" />
    <meta property="og:description" content="WhatsApp Automation NexaBot - Kelola alur kerja bisnis, picu kampanye pemasaran, dan pandu siklus hidup pelanggan langsung via WhatsApp." />
    <meta property="og:image" content="{{ asset('landing_page/image/logo/logo.png') }}" />
    <meta property="og:image:width" content="512" />
    <meta property="og:image:height" content="512" />

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image" />
    <meta property="twitter:url" content="{{ url()->current() }}" />
    <meta property="twitter:title" content="WhatsApp Automation - Otomasi Workflow Bisnis | NexaBot" />
    <meta property="twitter:description" content="WhatsApp Automation NexaBot - Kelola alur kerja bisnis, picu kampanye pemasaran, dan pandu siklus hidup pelanggan langsung via WhatsApp." />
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

    <!-- Hero Section -->
    <section class="pt-20 md:pt-32 pb-16 md:pb-24 px-4 sm:px-6 lg:px-8">
        <div class="max-w-5xl mx-auto">
            <div class="text-center mb-12">
                <span class="inline-block px-4 py-2 mb-6 text-sm font-semibold text-green-600 bg-green-50 rounded-full">
                    ⚡ Otomasi Workflow Bisnis Cerdas
                </span>
                
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-gray-900 mb-6 leading-tight">
                    WhatsApp Automation<br/>
                    <span class="text-green-600">Workflow Tanpa Batas</span>
                </h1>
                
                <p class="text-xl text-gray-600 max-w-3xl mx-auto mb-10 leading-relaxed">
                    Otomasi workflow bisnis kompleks melalui WhatsApp. Trigger campaigns, manage customer lifecycle, dan skalakan operasi bisnis Anda tanpa batas.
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
                    <a href="https://wa.me/628132024295?text=Halo%20NexaBot%20AI%20-%20Saya%20tertarik%20dengan%20WhatsApp%20Automation" 
                       target="_blank" 
                       rel="noopener noreferrer"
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <h3 class="font-bold text-gray-900 mb-2">Workflow Builder</h3>
                    <p class="text-gray-600">Buat workflow otomatis tanpa coding dengan drag-drop</p>
                </div>

                <div class="p-6 bg-white rounded-xl shadow-md border border-gray-200 hover:shadow-lg transition-shadow">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="font-bold text-gray-900 mb-2">Trigger & Action</h3>
                    <p class="text-gray-600">Atur trigger dan action untuk otomasi cerdas</p>
                </div>

                <div class="p-6 bg-white rounded-xl shadow-md border border-gray-200 hover:shadow-lg transition-shadow">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h3 class="font-bold text-gray-900 mb-2">Campaign Management</h3>
                    <p class="text-gray-600">Kelola campaign marketing dari satu dashboard</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Use Cases Section -->
    <section class="py-16 md:py-24 px-4 sm:px-6 lg:px-8 bg-white">
        <div class="max-w-5xl mx-auto">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-12 text-center">Use Case Bisnis</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="p-6 bg-gradient-to-br from-green-50 to-green-100 rounded-xl border border-green-200">
                    <h3 class="font-bold text-lg text-gray-900 mb-3">Lead Nurturing Otomatis</h3>
                    <p class="text-gray-700">Kirim follow-up messages otomatis dengan delay timing yang tepat untuk nurture leads secara efektif.</p>
                </div>

                <div class="p-6 bg-gradient-to-br from-green-50 to-green-100 rounded-xl border border-green-200">
                    <h3 class="font-bold text-lg text-gray-900 mb-3">Customer Loyalty Program</h3>
                    <p class="text-gray-700">Kelola reward points, reminder membership, dan exclusive offers melalui automation.</p>
                </div>

                <div class="p-6 bg-gradient-to-br from-green-50 to-green-100 rounded-xl border border-green-200">
                    <h3 class="font-bold text-lg text-gray-900 mb-3">Order Management</h3>
                    <p class="text-gray-700">Automatic order confirmation, tracking updates, dan delivery notifications.</p>
                </div>

                <div class="p-6 bg-gradient-to-br from-green-50 to-green-100 rounded-xl border border-green-200">
                    <h3 class="font-bold text-lg text-gray-900 mb-3">Survey & Feedback</h3>
                    <p class="text-gray-700">Kirim survey otomatis dan kumpulkan feedback pelanggan untuk improve service.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 md:py-24 px-4 sm:px-6 lg:px-8 bg-gradient-to-r from-green-600 to-green-700">
        <div class="max-w-4xl mx-auto text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-6">Otomasi Bisnis Anda Sekarang</h2>
            <p class="text-xl text-green-100 mb-10">Skalakan operasi tanpa menambah tim dengan automation cerdas</p>
            
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="{{ route('register') }}"
                   class="inline-flex items-center justify-center px-8 py-4 bg-white text-green-600 hover:bg-gray-50 font-bold rounded-lg transition-all hover:shadow-lg transform hover:scale-105">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    Mulai Sekarang (Gratis)
                </a>
                <a href="https://wa.me/628132024295?text=Saya%20ingin%20mengotomasi%20workflow%20bisnis%20saya" 
                   target="_blank" 
                   rel="noopener noreferrer"
                   class="inline-flex items-center justify-center px-8 py-4 border-2 border-white text-white hover:bg-green-600 font-bold rounded-lg transition-all">
                    Hubungi Support
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </a>
            </div>
        </div>
    </section>

    @include('components.landing_page.footer')

    <script>
        if (typeof gtag !== 'undefined') {
            gtag('event', 'page_view', {
                'page_path': '/whatsapp-automation'
            });
        }
    </script>
</body>
</html>
