<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Automation - Otomasi Workflow Bisnis | NexaBot</title>
    <meta name="description" content="WhatsApp Automation NexaBot - Otomatisasi workflow bisnis, trigger marketing campaigns, dan kelola customer lifecycle secara otomatis.">
    <meta name="keywords" content="whatsapp automation, workflow automation, marketing automation, business automation">
    
    @vite(['resources/css/app.css'])
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/logo_title.png') }}" />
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
                    <a href="https://wa.me/6289605309300?text=Saya%20tertarik%20dengan%20WhatsApp%20Automation%20NexaBot" 
                       target="_blank" 
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center px-8 py-4 bg-green-600 hover:bg-green-700 text-white font-bold rounded-lg transition-all hover:shadow-lg transform hover:scale-105">
                        <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.67-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.076 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421-7.403h-.004a9.87 9.87 0 00-5.031 1.378c-3.055 2.2-5.043 5.697-5.043 9.652 0 3.254 1.083 6.413 3.132 9.073l-3.328 3.329c-.036.036-.077.055-.12.054C3.926 23.98 0 20.054 0 15.309 0 8.008 5.738 2 12.726 2c3.456 0 6.67 1.278 9.125 3.566h.004c2.455 2.288 3.972 5.508 3.972 8.743 0 7.305-5.938 13.218-13.304 13.218-1.208 0-2.391-.167-3.523-.48l-3.749 3.749c-.037.037-.079.054-.121.054-.042 0-.084-.017-.121-.054l-3.328-3.328c2.049-2.66 3.132-5.819 3.132-9.073 0-3.955-1.988-7.452-5.043-9.652"/>
                        </svg>
                        Hubungi via WhatsApp
                    </a>
                    <a href="https://wa.me/6289605309300?text=Saya%20ingin%20demo%20gratis%20WhatsApp%20Automation" 
                       target="_blank" 
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center px-8 py-4 border-2 border-green-600 text-green-600 hover:bg-green-50 font-bold rounded-lg transition-all">
                        Demo Gratis
                        <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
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
                <a href="https://wa.me/6289605309300?text=Saya%20ingin%20mengotomasi%20workflow%20bisnis%20saya" 
                   target="_blank" 
                   rel="noopener noreferrer"
                   class="inline-flex items-center justify-center px-8 py-4 bg-white text-green-600 hover:bg-gray-50 font-bold rounded-lg transition-all hover:shadow-lg transform hover:scale-105">
                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.67-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.076 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421-7.403h-.004a9.87 9.87 0 00-5.031 1.378c-3.055 2.2-5.043 5.697-5.043 9.652 0 3.254 1.083 6.413 3.132 9.073l-3.328 3.329c-.036.036-.077.055-.12.054C3.926 23.98 0 20.054 0 15.309 0 8.008 5.738 2 12.726 2c3.456 0 6.67 1.278 9.125 3.566h.004c2.455 2.288 3.972 5.508 3.972 8.743 0 7.305-5.938 13.218-13.304 13.218-1.208 0-2.391-.167-3.523-.48l-3.749 3.749c-.037.037-.079.054-.121.054-.042 0-.084-.017-.121-.054l-3.328-3.328c2.049-2.66 3.132-5.819 3.132-9.073 0-3.955-1.988-7.452-5.043-9.652"/>
                    </svg>
                    Hubungi Kami
                </a>
                <a href="/" 
                   class="inline-flex items-center justify-center px-8 py-4 border-2 border-white text-white hover:bg-green-600 font-bold rounded-lg transition-all">
                    Kembali
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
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
