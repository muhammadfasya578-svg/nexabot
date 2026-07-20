<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>NexaBot AI — Automasi Bisnis Modern dengan AI Chatbot</title>
    <meta name="google-site-verification" content="tC84irlrN-pP3Hc7be00RWq8VPBDGeWJwpobq6zTpfA" />
    <meta name="description"
        content="NexaBot AI membantu bisnis otomatis merespon chat WhatsApp, meningkatkan closing, dan mengelola workflow dengan dashboard premium." />

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website" />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:title" content="NexaBot AI — Automasi Bisnis Modern dengan AI Chatbot" />
    <meta property="og:description" content="NexaBot AI membantu bisnis otomatis merespon chat WhatsApp, meningkatkan closing, dan mengelola workflow dengan dashboard premium." />
    <meta property="og:image" content="{{ asset('landing_page/image/logo/logo.png') }}" />
    <meta property="og:image:width" content="512" />
    <meta property="og:image:height" content="512" />

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image" />
    <meta property="twitter:url" content="{{ url()->current() }}" />
    <meta property="twitter:title" content="NexaBot AI — Automasi Bisnis Modern dengan AI Chatbot" />
    <meta property="twitter:description" content="NexaBot AI membantu bisnis otomatis merespon chat WhatsApp, meningkatkan closing, dan mengelola workflow dengan dashboard premium." />
    <meta property="twitter:image" content="{{ asset('landing_page/image/logo/logo.png') }}" />

    <!-- Search Engine Schema -->
    <link rel="image_src" href="{{ asset('landing_page/image/logo/logo.png') }}" />
    <meta itemprop="image" content="{{ asset('landing_page/image/logo/logo.png') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="manifest" href="{{ asset('manifest.json') }}" />
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    @vite(['resources/css/app.css'])
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @verbatim
        :root {
            color-scheme: light;
        }

        html, body {
            max-width: 100vw;
            overflow-x: clip;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            color: #0f172a;
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(22, 163, 74, 0.12);
        }

        .floating-soft {
            animation: floatSoft 7s ease-in-out infinite;
        }

        @keyframes floatSoft {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-15px);
            }
        }

        /* Scroll Reveal Animation System */
        .reveal-on-scroll {
            opacity: 0;
            transform: translateY(48px);
            transition: opacity 1.2s cubic-bezier(0.16, 1, 0.3, 1), transform 1.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .reveal-on-scroll.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .reveal-up {
            opacity: 0;
            transform: translateY(24px);
            animation: revealUp 1.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes revealUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .whatsapp-shadow {
            box-shadow: 0 28px 80px rgba(22, 163, 74, 0.18);
        }

        details>summary {
            list-style: none;
        }

        details>summary::-webkit-details-marker {
            display: none;
        }

        /* Smooth FAQ Reveal */
        details[open] summary~* {
            animation: accordionReveal 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes accordionReveal {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Preloader Animations */
        @keyframes pulseSoft {

            0%,
            100% {
                transform: scale(0.95);
                filter: drop-shadow(0 0 0px rgba(22, 163, 74, 0));
            }

            50% {
                transform: scale(1.05);
                filter: drop-shadow(0 10px 30px rgba(22, 163, 74, 0.2));
            }
        }

        @keyframes progressSoft {
            0% {
                left: -100%;
                width: 100%;
            }

            50% {
                left: 0%;
                width: 40%;
            }

            100% {
                left: 100%;
                width: 100%;
            }
        }

        /* Responsive Hero Image Style */
        .hero-image {
            transform: scale(1.0) translateX(10px) translateY(-10px);
            max-height: 400px;
            width: auto;
            object-fit: contain;
            margin-left: auto;
            margin-right: auto;
            transition: transform 0.3s ease;
        }

        @media (min-width: 1024px) {
            .hero-image {
                transform: scale(0.75) translateX(30px) translateY(-50px) !important;
                max-height: 1200px !important;
            }
        }

        /* Trust & Credibility Section Styles */
        .glow-spot-green {
            filter: blur(120px);
            background: radial-gradient(circle, rgba(34, 197, 94, 0.12) 0%, rgba(22, 163, 74, 0.02) 100%);
        }

        @keyframes floatUp {

            0%,
            100% {
                transform: translateY(0px) rotate(0deg);
            }

            50% {
                transform: translateY(-12px) rotate(3deg);
            }
        }

        @keyframes floatDown {

            0%,
            100% {
                transform: translateY(0px) rotate(0deg);
            }

            50% {
                transform: translateY(12px) rotate(-3deg);
            }
        }

        @keyframes floatLeftRight {

            0%,
            100% {
                transform: translateX(0px) translateY(0px);
            }

            50% {
                transform: translateX(-8px) translateY(-8px);
            }
        }

        .animate-float-slow-1 {
            animation: floatUp 8s ease-in-out infinite;
        }

        .animate-float-slow-2 {
            animation: floatDown 7s ease-in-out infinite;
        }

        .animate-float-slow-3 {
            animation: floatLeftRight 9s ease-in-out infinite;
        }

        @keyframes glowPulse {

            0%,
            100% {
                opacity: 0.15;
                transform: scale(1);
            }

            50% {
                opacity: 0.3;
                transform: scale(1.1);
            }
        }

        .animate-glow-pulse {
            animation: glowPulse 4s ease-in-out infinite;
        }

        @keyframes dash {
            to {
                stroke-dashoffset: -40;
            }
        }

        .animate-svg-dash {
            stroke-dasharray: 8, 12;
            animation: dash 3s linear infinite;
        }

        .animate-svg-dash-fast {
            stroke-dasharray: 6, 10;
            animation: dash 1.8s linear infinite;
        }

        .animate-svg-dash-slow {
            stroke-dasharray: 10, 15;
            animation: dash 4.5s linear infinite;
        }

        @keyframes pulseParticle {

            0%,
            100% {
                opacity: 0.2;
                transform: scale(0.8) translate(0, 0);
            }

            50% {
                opacity: 0.6;
                transform: scale(1.2) translate(8px, -8px);
            }
        }

        .animate-pulse-particle {
            animation: pulseParticle 6s ease-in-out infinite;
        }
        @endverbatim
</style>
</head>

<body class="min-h-screen bg-[#f8fafc] text-[#0f172a] overflow-x-clip">
    @include('components.preloader')
    @include('components.navbar')

    <main class="mx-auto w-full max-w-[1400px] px-6 pb-20 pt-10 lg:px-12 xl:px-20" id="home">
        <!-- hero section -->
        @include('components.landing_page.hero-section')

        <!-- Trusted Companies & Institutions Section -->
        @include('components.landing_page.trusted-companies-section')

        <!-- Trust & Credibility Section -->
        @include('components.landing_page.trush-section')

        <!-- Problem Section -->
        @include('components.landing_page.problem-section')

        <!-- Features Section -->
        @include('components.landing_page.features-section')

        <!-- AI Sales & CRM Automation Section -->
        @include('components.landing_page.ai-sales-crm-section')

        <!-- Workflow Automation Section -->
        @include('components.landing_page.workflow-automation-section')

        <!-- Interactive Demo Preview Section -->
        @include('components.landing_page.interactive-semo-preview-section')

        <!-- Solutions Section -->
        @include('components.solutions-section')

        <!-- Workflow Automation Section -->
        @include('components.landing_page.pricing-section')

        <!-- Interactive Demo Preview Section -->
        @include('components.landing_page.why-choose-us-section')

        <!-- Testimonials Section -->
        @include('components.landing_page.testimonials-section')

        <!-- Pricing Section -->
        @include('components.landing_page.faq-section')

        <!-- Founding Partner Portal Section -->
        @include('components.landing_page.founding-partner-portal-section')

        <!-- Call to Action Section -->
        @include('components.landing_page.cta-section')

        <!-- FAQ Section -->
        @include('components.landing_page.pricing-paket-section')

        <!-- Contact Section -->
        @include('components.landing_page.contact-section')

        <!-- Social Media Section -->
        @include('components.landing_page.social-section')
        
    </main>

    <!-- Nexa Group Section -->
    @include('components.landing_page.nexa-group')

    @include('components.landing_page.footer')

    <script type="application/ld+json">
@verbatim
{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": "NexaBot AI",
  "url": "https://nexabot.click",
  "logo": "https://nexabot.click/landing_page/image/logo/logo.png",
  "description": "Platform Chatbot WhatsApp AI yang membantu bisnis membalas pesan otomatis, melakukan follow up customer, mengirim broadcast WhatsApp.",
  "contactPoint": {
    "@type": "ContactPoint",
    "telephone": "+628132024295",
    "contactType": "customer service"
  }
}
@endverbatim
</script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            // Custom Page Transition for internal links
            document.querySelectorAll('a[href^="/pricing/"], a[href="/"]').forEach(link => {
                link.addEventListener("click", function (e) {
                    const href = this.getAttribute("href");
                    if (e.metaKey || e.ctrlKey || e.shiftKey || this.getAttribute("target") === "_blank") {
                        return;
                    }
                    e.preventDefault();

                    // Create and append preloader immediately
                    const loader = document.createElement("div");
                    loader.className = "fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-[#f8fafc] opacity-0 transition-opacity duration-300";
                    loader.innerHTML = `
                        <div class="relative flex flex-col items-center gap-6">
                            <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-28 w-auto object-contain animate-[pulseSoft_1.8s_infinite_ease-in-out]" alt="NexaBot AI" />
                            <div class="h-[3px] w-28 overflow-hidden rounded-full bg-slate-100 relative">
                                <div class="absolute h-full bg-[#16a34a] rounded-full animate-[progressSoft_1.5s_infinite_ease-in-out]"></div>
                            </div>
                        </div>
                    `;
                    document.body.appendChild(loader);

                    // Trigger reflow
                    loader.offsetHeight;

                    // Fade in
                    loader.classList.remove("opacity-0");

                    setTimeout(() => {
                        window.location.href = href;
                    }, 300);
                });
            });

            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("visible");
                    }
                });
            }, {
                threshold: 0.05,
                rootMargin: "0px 0px -50px 0px"
            });

            document.querySelectorAll(".reveal-on-scroll").forEach((el) => {
                observer.observe(el);
            });

            // Initialize Lucide Icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Stats Count-Up Animation System
            const counterObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const target = entry.target;
                        const targetValue = parseFloat(target.getAttribute('data-target'));
                        const duration = 2000; // 2 seconds
                        const startTime = performance.now();

                        const animate = (currentTime) => {
                            const elapsedTime = currentTime - startTime;
                            const progress = Math.min(elapsedTime / duration, 1);

                            // Easing function (easeOutQuad)
                            const easeProgress = progress * (2 - progress);

                            let currentValue;
                            if (targetValue % 1 === 0) {
                                currentValue = Math.floor(easeProgress * targetValue);
                            } else {
                                currentValue = (easeProgress * targetValue).toFixed(1);
                            }

                            target.innerText = currentValue;

                            if (progress < 1) {
                                requestAnimationFrame(animate);
                            } else {
                                target.innerText = targetValue;
                            }
                        };

                        requestAnimationFrame(animate);
                        observer.unobserve(target);
                    }
                });
            }, {
                threshold: 0.2
            });

            document.querySelectorAll('.counter-value').forEach(el => {
                counterObserver.observe(el);
            });
        });
    </script>

    <script>
        (function () {
            const installBtn = document.getElementById('install-app-btn');
            if (!installBtn) return;

            let deferredPrompt = null;

            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                deferredPrompt = e;
                window.__nexabotAppInstalled = false;
                installBtn.classList.remove('hidden');
            });

            window.addEventListener('appinstalled', () => {
                deferredPrompt = null;
                window.__nexabotAppInstalled = true;
                installBtn.classList.add('hidden');
            });

            installBtn.addEventListener('click', async () => {
                if (!deferredPrompt) {
                    window.open('https://play.google.com/store', '_blank');
                    return;
                }

                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                if (outcome === 'accepted') {
                    installBtn.classList.add('hidden');
                }
                deferredPrompt = null;
            });
        })();
    </script>
</body>

</html>
