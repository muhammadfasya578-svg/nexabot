<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <!-- SEO Tags -->
    <title>NexaBot AI Founding Partner — Indonesia's Next-Gen AI Infrastructure</title>
    <meta name="description" content="Bergabunglah sebagai Strategic Partner dalam pengembangan AI Infrastructure generasi baru NexaBot. Akses eksklusif model AI, proteksi tarif khusus, dan kolaborasi roadmap jangka panjang." />
    <link rel="canonical" href="{{ url()->current() }}" />

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website" />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:title" content="NexaBot AI Founding Partner — Indonesia's Next-Gen AI Infrastructure" />
    <meta property="og:description" content="Bergabunglah sebagai Strategic Partner dalam pengembangan AI Infrastructure generasi baru NexaBot. Akses eksklusif model AI, proteksi tarif khusus, dan kolaborasi roadmap jangka panjang." />
    <meta property="og:image" content="{{ asset('landing_page/image/logo/logo.png') }}" />

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image" />
    <meta property="twitter:url" content="{{ url()->current() }}" />
    <meta property="twitter:title" content="NexaBot AI Founding Partner — Indonesia's Next-Gen AI Infrastructure" />
    <meta property="twitter:description" content="Bergabunglah sebagai Strategic Partner dalam pengembangan AI Infrastructure generasi baru NexaBot. Akses eksklusif model AI, proteksi tarif khusus, dan kolaborasi roadmap jangka panjang." />
    <meta property="twitter:image" content="{{ asset('landing_page/image/logo/logo.png') }}" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        :root {
            --emerald-400: #22c55e;
            --emerald-500: #16a34a;
            --emerald-600: #15803d;
            --emerald-700: #166534;
            --emerald-950: #064e3b;
            
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-300: #cbd5e1;
            --slate-400: #94a3b8;
            --slate-500: #64748b;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --slate-900: #0f172a;
            --slate-950: #020617;
            
            --bg-light: #f8fafc;
            --border-light: rgba(15, 23, 42, 0.08);
            --border-light-glow: rgba(22, 163, 74, 0.12);
        }

        /* Base styles */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
            background-color: var(--bg-light);
            overflow-x: hidden;
            width: 100%;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-light);
            color: var(--slate-800);
            overflow-x: hidden;
            line-height: 1.6;
            width: 100%;
            position: relative;
        }

        /* Container grid */
        .container {
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
            padding: 0 24px;
        }

        @media (min-width: 1024px) {
            .container {
                padding: 0 80px;
            }
        }

        /* Typography */
        h1, h2, h3, h4 {
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--slate-900);
        }

        /* Ambient Glow Backgrounds */
        .glow-spot {
            position: absolute;
            border-radius: 50%;
            filter: blur(120px);
            pointer-events: none;
            z-index: 0;
            opacity: 0.4;
        }

        .glow-green {
            background: radial-gradient(circle, rgba(22, 163, 74, 0.12) 0%, transparent 70%);
            width: 600px;
            height: 600px;
        }

        .glow-blue {
            background: radial-gradient(circle, rgba(59, 130, 246, 0.06) 0%, transparent 70%);
            width: 500px;
            height: 500px;
        }

        /* Tech grid lines overlay */
        .grid-overlay {
            position: absolute;
            inset: 0;
            background-image: 
                linear-gradient(rgba(15, 23, 42, 0.015) 1px, transparent 1px),
                linear-gradient(90deg, rgba(15, 23, 42, 0.015) 1px, transparent 1px);
            background-size: 50px 50px;
            pointer-events: none;
            z-index: 1;
        }

        /* Button styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 28px;
            border-radius: 9999px; /* Rounded pill matching your website's buttons */
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            cursor: pointer;
            border: 1px solid transparent;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--emerald-500) 0%, var(--emerald-600) 100%);
            color: #ffffff;
            border-color: var(--emerald-400);
            box-shadow: 0 4px 20px rgba(22, 163, 74, 0.2);
        }

        .btn-primary:hover {
            box-shadow: 0 6px 24px rgba(22, 163, 74, 0.35);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #ffffff;
            color: var(--slate-800);
            border-color: var(--slate-200);
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
        }

        .btn-secondary:hover {
            background: var(--slate-50);
            border-color: var(--slate-300);
            transform: translateY(-2px);
        }

        /* Badge/Pill */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 9999px;
            background: rgba(22, 163, 74, 0.06);
            border: 1px solid rgba(22, 163, 74, 0.15);
            color: var(--emerald-600);
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            width: fit-content;
            margin-bottom: 20px;
        }

        .badge-dot {
            width: 6px;
            height: 6px;
            background-color: var(--emerald-500);
            border-radius: 50%;
            box-shadow: 0 0 8px var(--emerald-500);
            animation: blink 1.5s infinite alternate;
        }

        @keyframes blink {
            0% { opacity: 0.4; }
            100% { opacity: 1; }
        }

        /* Glass Cards - Reconfigured for premium light mode */
        .glass-card {
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 20px;
            box-shadow: 0 10px 30px -10px rgba(15, 23, 42, 0.04);
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .glass-card:hover {
            border-color: rgba(22, 163, 74, 0.25);
            box-shadow: 0 20px 40px -15px rgba(22, 163, 74, 0.12);
            transform: translateY(-4px);
        }

        /* Navbar - Light Mode styling */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            padding: 20px 0;
        }

        .navbar.solid {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-light);
            box-shadow: 0 2px 15px -3px rgba(15, 23, 42, 0.03);
            padding: 14px 0;
        }

        .navbar-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
            font-weight: 800;
            text-decoration: none;
            color: var(--slate-900);
        }

        .logo svg {
            width: 22px;
            height: 22px;
            fill: var(--emerald-500);
        }

        .nav-links {
            display: none;
            align-items: center;
            gap: 32px;
        }

        @media (min-width: 1024px) {
            .nav-links {
                display: flex;
            }
        }

        .nav-link {
            text-decoration: none;
            color: var(--slate-600);
            font-size: 13px;
            font-weight: 600;
            transition: color 0.3s;
            position: relative;
            padding: 4px 0;
        }

        .nav-link:hover {
            color: var(--emerald-600);
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 1.5px;
            background-color: var(--emerald-500);
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        /* Mobile nav toggle */
        .mobile-toggle {
            display: flex;
            flex-direction: column;
            gap: 6px;
            background: none;
            border: none;
            cursor: pointer;
            z-index: 102;
        }

        @media (min-width: 1024px) {
            .mobile-toggle {
                display: none;
            }
        }

        .mobile-toggle span {
            width: 24px;
            height: 2px;
            background-color: var(--slate-900);
            transition: all 0.3s ease;
        }

        /* Mobile Menu */
        .mobile-menu {
            position: fixed;
            inset: 0;
            background-color: #ffffff;
            z-index: 101;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 24px;
            transform: translateY(-100%);
            transition: transform 0.5s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .mobile-menu.open {
            transform: translateY(0);
        }

        .mobile-menu a {
            font-size: 20px;
            font-weight: 700;
            color: var(--slate-700);
            text-decoration: none;
            transition: color 0.3s;
        }

        .mobile-menu a:hover {
            color: var(--emerald-600);
        }

        /* Hero Section */
        .hero {
            position: relative;
            padding-top: 160px;
            padding-bottom: 100px;
            overflow: hidden;
            display: flex;
            align-items: center;
        }

        .hero-inner {
            display: grid;
            grid-template-columns: 1fr;
            gap: 40px;
            align-items: center;
            position: relative;
            z-index: 2;
        }

        @media (min-width: 1024px) {
            .hero-inner {
                grid-template-columns: 1.2fr 0.8fr;
            }
        }

        .hero-text {
            display: flex;
            flex-direction: column;
        }

        .hero-title {
            font-size: 40px;
            line-height: 1.1;
            margin-bottom: 20px;
            color: var(--slate-900);
            background: linear-gradient(135deg, var(--slate-900) 40%, var(--emerald-600) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        @media (min-width: 768px) {
            .hero-title {
                font-size: 56px;
            }
        }

        @media (min-width: 1200px) {
            .hero-title {
                font-size: 64px;
            }
        }

        .typing-cursor {
            display: inline-block;
            width: 3px;
            background-color: var(--emerald-500);
            animation: cursorBlink 1s infinite;
            margin-left: 4px;
        }

        @keyframes cursorBlink {
            0%, 100% { opacity: 0; }
            50% { opacity: 1; }
        }

        .hero-desc {
            font-size: 15px;
            color: var(--slate-600);
            margin-bottom: 35px;
            line-height: 1.7;
            max-width: 600px;
        }

        @media (min-width: 768px) {
            .hero-desc {
                font-size: 18px;
            }
        }

        .hero-btns {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
        }

        /* Floating neural animation box - Light Mode styled */
        .hero-visual {
            display: flex;
            justify-content: center;
            position: relative;
        }

        .hero-visual-box {
            width: 100%;
            max-width: 400px;
            height: 300px;
            border-radius: 24px;
            background: linear-gradient(135deg, rgba(22, 163, 74, 0.05) 0%, rgba(22, 163, 74, 0.1) 100%);
            border: 1px solid rgba(22, 163, 74, 0.2);
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-15px) rotate(1deg); }
        }

        /* Section Layouts */
        .section {
            padding: 80px 0;
            position: relative;
        }

        @media (min-width: 1024px) {
            .section {
                padding: 100px 0;
            }
        }

        .section-header {
            max-width: 700px;
            margin-bottom: 60px;
        }

        .section-title {
            font-size: 32px;
            margin-bottom: 16px;
            color: var(--slate-900);
            background: linear-gradient(135deg, var(--slate-900) 60%, var(--emerald-600) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        @media (min-width: 768px) {
            .section-title {
                font-size: 40px;
            }
        }

        .section-desc {
            color: var(--slate-500);
            font-size: 15px;
            line-height: 1.7;
        }

        @media (min-width: 768px) {
            .section-desc {
                font-size: 16px;
            }
        }

        /* Why Build Section Grid */
        .why-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 40px;
            align-items: center;
        }

        @media (min-width: 1024px) {
            .why-grid {
                grid-template-columns: 1fr 1.1fr;
                gap: 80px;
            }
        }

        .why-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .why-item {
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }

        .why-icon {
            width: 44px;
            height: 44px;
            background: rgba(22, 163, 74, 0.08);
            border: 1px solid rgba(22, 163, 74, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--emerald-500);
            flex-shrink: 0;
        }

        .why-item-title {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 6px;
            color: var(--slate-900);
        }

        .why-item-desc {
            font-size: 13.5px;
            color: var(--slate-500);
            line-height: 1.6;
        }

        .why-visual-display {
            background-color: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 24px;
            padding: 30px;
            height: 350px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02);
        }

        /* Visi Besar / Pipeline Timeline - Light Theme */
        .pipeline-scroll-box {
            position: relative;
            margin-top: 40px;
        }

        .pipeline-track {
            position: absolute;
            left: 20px;
            top: 20px;
            bottom: 20px;
            width: 2px;
            background: var(--slate-200);
        }

        .pipeline-progress {
            position: absolute;
            left: 20px;
            top: 20px;
            width: 2px;
            height: 0%;
            background: linear-gradient(to bottom, var(--emerald-500), var(--emerald-600));
            box-shadow: 0 0 8px rgba(22, 163, 74, 0.3);
            transition: height 0.6s ease;
        }

        @media (min-width: 1024px) {
            .pipeline-track {
                left: 50%;
                transform: translateX(-50%);
            }
            .pipeline-progress {
                left: 50%;
                transform: translateX(-50%);
            }
        }

        .pipeline-nodes {
            display: flex;
            flex-direction: column;
            gap: 40px;
            position: relative;
            z-index: 2;
        }

        .pipeline-node {
            display: grid;
            grid-template-columns: 40px 1fr;
            gap: 20px;
            align-items: center;
            opacity: 0.3;
            transform: translateY(20px);
            transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @media (min-width: 1024px) {
            .pipeline-node {
                grid-template-columns: 1fr 60px 1fr;
                text-align: right;
            }
            .pipeline-node:nth-child(even) {
                text-align: left;
            }
            .pipeline-node:nth-child(even) .pipeline-node-info {
                grid-column: 3;
            }
            .pipeline-node:nth-child(even) .pipeline-node-meta {
                grid-column: 1;
            }
        }

        .pipeline-node.active {
            opacity: 1;
            transform: translateY(0);
        }

        .pipeline-node-dot {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background-color: #ffffff;
            border: 3px solid var(--slate-300);
            margin: 0 auto;
            transition: all 0.4s;
            box-shadow: 0 0 0 4px rgba(0,0,0,0.01);
            z-index: 10;
        }

        .pipeline-node.active .pipeline-node-dot {
            border-color: var(--emerald-500);
            background-color: #ffffff;
            box-shadow: 0 0 10px rgba(22, 163, 74, 0.5);
        }

        .pipeline-node-info h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 6px;
            color: var(--slate-900);
        }

        .pipeline-node-info p {
            font-size: 13.5px;
            color: var(--slate-500);
        }

        .pipeline-node-meta {
            font-family: 'Fira Code', monospace;
            font-size: 11px;
            font-weight: 700;
            color: var(--emerald-600);
        }

        @media (max-width: 1023px) {
            .pipeline-node-meta {
                display: none;
            }
        }

        /* Benefit Founding Partner Cards */
        .benefit-cards {
            display: grid;
            grid-template-columns: 1fr;
            gap: 24px;
        }

        @media (min-width: 768px) {
            .benefit-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 1200px) {
            .benefit-cards {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        .benefit-card {
            padding: 35px 30px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .benefit-card-icon {
            width: 48px;
            height: 48px;
            background: rgba(22, 163, 74, 0.05);
            border: 1px solid rgba(22, 163, 74, 0.15);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--emerald-500);
        }

        .benefit-card h3 {
            font-size: 18px;
            color: var(--slate-900);
        }

        .benefit-card p {
            font-size: 13.5px;
            color: var(--slate-500);
            line-height: 1.6;
        }

        /* Technology Stack Chips */
        .tech-chips {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 14px;
            margin-top: 30px;
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
        }

        .tech-chip {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            border-radius: 9999px;
            background: #ffffff;
            border: 1px solid var(--border-light);
            font-size: 13px;
            font-weight: 600;
            color: var(--slate-700);
            transition: all 0.3s;
            box-shadow: 0 2px 10px rgba(0,0,0,0.01);
        }

        .tech-chip:hover {
            border-color: rgba(22, 163, 74, 0.4);
            background: rgba(22, 163, 74, 0.04);
            color: var(--emerald-600);
            transform: scale(1.03);
        }

        .tech-chip svg {
            width: 16px;
            height: 16px;
            color: var(--emerald-500);
        }

        /* Sectors Grid */
        .sectors-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        @media (min-width: 768px) {
            .sectors-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        .sector-card {
            padding: 24px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
        }

        .sector-icon {
            font-size: 28px;
            width: 50px;
            height: 50px;
            background: var(--slate-100);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--border-light);
        }

        .sector-card h3 {
            font-size: 14px;
            font-weight: 700;
            color: var(--slate-800);
        }

        /* Urgensi / Why Now Layout */
        .now-panel {
            display: grid;
            grid-template-columns: 1fr;
            gap: 40px;
            align-items: center;
            padding: 50px;
        }

        @media (min-width: 1024px) {
            .now-panel {
                grid-template-columns: 1.1fr 0.9fr;
                gap: 80px;
            }
        }

        .now-title {
            font-size: 28px;
            margin-bottom: 20px;
            line-height: 1.2;
            color: var(--slate-900);
        }

        @media (min-width: 768px) {
            .now-title {
                font-size: 34px;
            }
        }

        .now-checks {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .now-check {
            display: flex;
            gap: 14px;
            align-items: flex-start;
        }

        .now-check-box {
            width: 20px;
            height: 20px;
            border-radius: 6px;
            background-color: rgba(22, 163, 74, 0.1);
            color: var(--emerald-600);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 11px;
            font-weight: bold;
            margin-top: 2px;
        }

        .now-check h4 {
            font-size: 15px;
            font-weight: 700;
            color: var(--slate-900);
            margin-bottom: 4px;
        }

        .now-check p {
            font-size: 13px;
            color: var(--slate-500);
        }

        /* FAQ Section */
        .faq-accordion {
            display: flex;
            flex-direction: column;
            gap: 14px;
            max-width: 800px;
            margin: 0 auto;
        }

        .faq-item {
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 14px;
            overflow: hidden;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(0,0,0,0.01);
        }

        .faq-item:hover {
            border-color: var(--slate-300);
        }

        .faq-question {
            width: 100%;
            padding: 22px 28px;
            background: none;
            border: none;
            text-align: left;
            color: var(--slate-900);
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .faq-icon {
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--slate-400);
            transition: transform 0.3s;
        }

        .faq-item.active .faq-icon {
            transform: rotate(45deg);
            color: var(--emerald-500);
        }

        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
        }

        .faq-answer-inner {
            padding: 0 28px 22px 28px;
            font-size: 13.5px;
            color: var(--slate-500);
            line-height: 1.6;
        }

        /* Closing CTA Card - White matching Web app */
        .cta-box {
            padding: 80px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            background-color: #ffffff;
            box-shadow: 0 20px 50px rgba(15,23,42,0.04);
        }

        @media (min-width: 1024px) {
            .cta-box {
                padding: 100px 80px;
            }
        }

        .cta-glow {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(22, 163, 74, 0.08) 0%, transparent 70%);
            filter: blur(50px);
            pointer-events: none;
        }

        .cta-box h2 {
            font-size: 32px;
            line-height: 1.2;
            margin-bottom: 16px;
            max-width: 700px;
            color: var(--slate-900);
            background: linear-gradient(135deg, var(--slate-900) 40%, var(--emerald-600) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        @media (min-width: 768px) {
            .cta-box h2 {
                font-size: 44px;
            }
        }

        .cta-box p {
            color: var(--slate-500);
            font-size: 15px;
            margin-bottom: 40px;
            max-width: 550px;
        }

        /* Footer */
        .footer {
            border-top: 1px solid var(--border-light);
            padding: 60px 0 30px 0;
            background-color: #ffffff;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 40px;
            margin-bottom: 60px;
        }

        @media (min-width: 768px) {
            .footer-grid {
                grid-template-columns: 1.5fr 1fr 1fr;
            }
        }

        .footer-brand {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .footer-brand p {
            font-size: 13px;
            color: var(--slate-500);
            line-height: 1.6;
            max-width: 300px;
        }

        .footer-col-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--slate-900);
            margin-bottom: 20px;
        }

        .footer-links {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .footer-links a {
            text-decoration: none;
            color: var(--slate-500);
            font-size: 13.5px;
            transition: color 0.3s;
        }

        .footer-links a:hover {
            color: var(--emerald-600);
        }

        .footer-bottom {
            display: flex;
            flex-direction: column;
            gap: 20px;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid var(--slate-100);
            padding-top: 30px;
            font-size: 12px;
            color: var(--slate-400);
        }

        @media (min-width: 768px) {
            .footer-bottom {
                flex-direction: row;
            }
        }

        /* Application Modal - White Mode themed */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 200;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            padding: 16px;
        }

        .modal.open {
            opacity: 1;
            pointer-events: auto;
        }

        .modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(8px);
        }

        .modal-container {
            position: relative;
            width: 100%;
            max-width: 550px;
            background: #ffffff;
            border: 1px solid var(--slate-200);
            box-shadow: 0 30px 60px -15px rgba(15,23,42,0.16);
            border-radius: 24px;
            padding: 40px;
            z-index: 201;
            transform: scale(0.95);
            transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            max-height: 90vh;
            overflow-y: auto;
        }

        @media (max-width: 576px) {
            .modal-container {
                padding: 24px 20px;
                border-radius: 16px;
            }
        }

        .modal.open .modal-container {
            transform: scale(1);
        }

        .modal-close {
            position: absolute;
            top: 20px;
            right: 20px;
            background: none;
            border: none;
            color: var(--slate-400);
            cursor: pointer;
            transition: color 0.3s;
        }

        .modal-close:hover {
            color: var(--slate-900);
        }

        .modal-title {
            font-size: 22px;
            margin-bottom: 8px;
            color: var(--slate-900);
        }

        .modal-desc {
            font-size: 13.5px;
            color: var(--slate-500);
            margin-bottom: 25px;
        }

        /* Form styling */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--slate-600);
            margin-bottom: 8px;
        }

        .form-control {
            width: 100%;
            background-color: #ffffff;
            border: 1px solid var(--slate-200);
            border-radius: 10px;
            padding: 12px 16px;
            color: var(--slate-900);
            font-family: inherit;
            font-size: 13.5px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--emerald-500);
            box-shadow: 0 0 10px rgba(22, 163, 74, 0.12);
        }

        textarea.form-control {
            resize: none;
            height: 100px;
        }

        /* Scroll reveal class defaults */
        .reveal {
            opacity: 0;
            transform: translateY(30px);
            transition: all 1s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>
<body>

    <!-- Ambient glows container to prevent overflow -->
    <div style="position: absolute; inset: 0; overflow: hidden; pointer-events: none; z-index: 0; max-width: 100vw; width: 100%;">
        <div class="glow-spot glow-green" style="top: -200px; left: -100px;"></div>
        <div class="glow-spot glow-blue" style="top: 300px; right: -150px;"></div>
        <div class="glow-spot glow-green" style="bottom: 100px; left: 10%; width: 450px; height: 450px;"></div>
    </div>

    <div class="grid-overlay"></div>

    <!-- NAVBAR -->
    <header class="navbar" id="navbar">
        <div class="container navbar-content">
            <a href="/" class="logo">
                <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                NexaBot AI
            </a>
            
            <nav class="nav-links">
                <a href="#home" class="nav-link">Home</a>
                <a href="#vision" class="nav-link">Vision</a>
                <a href="#roadmap" class="nav-link">Roadmap</a>
                <a href="#benefit" class="nav-link">Benefit</a>
                <a href="#faq" class="nav-link">FAQ</a>
                <a href="#contact" class="nav-link">Contact</a>
            </nav>

            <div style="display: flex; align-items: center; gap: 16px;">
                <button class="btn btn-primary" onclick="openModal()" style="display: none; padding: 10px 20px; font-size: 11px; @media (min-width: 768px) { display: inline-flex; }">Become a Partner</button>
                <button class="mobile-toggle" onclick="toggleMobileMenu()">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    <!-- MOBILE MENU -->
    <div class="mobile-menu" id="mobile-menu">
        <a href="#home" onclick="toggleMobileMenu()">Home</a>
        <a href="#vision" onclick="toggleMobileMenu()">Vision</a>
        <a href="#roadmap" onclick="toggleMobileMenu()">Roadmap</a>
        <a href="#benefit" onclick="toggleMobileMenu()">Benefit</a>
        <a href="#faq" onclick="toggleMobileMenu()">FAQ</a>
        <a href="#contact" onclick="toggleMobileMenu()">Contact</a>
        <button class="btn btn-primary" onclick="openModal(); toggleMobileMenu();" style="margin-top: 15px;">Become a Partner</button>
    </div>

    <!-- HERO SECTION -->
    <section class="hero" id="home">
        <div class="container hero-inner">
            <div class="hero-text">
                <div class="badge">
                    <span class="badge-dot"></span>
                    <span>Fase Peluncuran Awal 2026</span>
                </div>
                <h1 class="hero-title">
                    Become a NexaBot AI<br>
                    <span id="typing-text"></span><span class="typing-cursor">|</span>
                </h1>
                <p class="hero-desc">
                    Bersama membangun kedaulatan teknologi nasional. Bermitra secara strategis dalam pengembangan arsitektur AI Infrastructure Indonesia yang lebih cepat, stabil, berbiaya efisien, serta siap menopang ribuan ekosistem bisnis masa depan.
                </p>
                <div class="hero-btns">
                    <button class="btn btn-primary" onclick="openModal()">Ajukan Menjadi Founding Partner</button>
                    <a href="#vision" class="btn btn-secondary">Pelajari Program</a>
                </div>
            </div>
            
            <div class="hero-visual">
                <div class="hero-visual-box">
                    <!-- Glowing Neural connection animation with custom elements -->
                    <svg viewBox="0 0 200 200" style="width: 100%; height: 100%; padding: 40px; overflow: visible;">
                        <circle cx="100" cy="100" r="8" fill="#16a34a" filter="drop-shadow(0 0 6px rgba(22,163,74,0.4))"/>
                        <circle cx="40" cy="50" r="5" fill="#2563eb" opacity="0.8"/>
                        <circle cx="160" cy="60" r="5" fill="#2563eb" opacity="0.8"/>
                        <circle cx="60" cy="150" r="5" fill="#16a34a" opacity="0.8"/>
                        <circle cx="150" cy="140" r="5" fill="#16a34a" opacity="0.8"/>
                        
                        <line x1="100" y1="100" x2="40" y2="50" stroke="rgba(15,23,42,0.06)" stroke-width="1.5"/>
                        <line x1="100" y1="100" x2="160" y2="60" stroke="rgba(15,23,42,0.06)" stroke-width="1.5"/>
                        <line x1="100" y1="100" x2="60" y2="150" stroke="rgba(15,23,42,0.06)" stroke-width="1.5"/>
                        <line x1="100" y1="100" x2="150" y2="140" stroke="rgba(15,23,42,0.06)" stroke-width="1.5"/>

                        <circle cx="70" cy="75" r="3" fill="#16a34a">
                            <animateMotion path="M 100 100 L 40 50" dur="3s" repeatCount="indefinite" />
                        </circle>
                        <circle cx="130" cy="80" r="3" fill="#2563eb">
                            <animateMotion path="M 100 100 L 160 60" dur="2.2s" repeatCount="indefinite" />
                        </circle>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    <!-- WHY AI INFRASTRUCTURE -->
    <section class="section" id="why">
        <div class="container why-grid">
            <div class="reveal">
                <div class="badge">
                    <svg viewBox="0 0 24 24" style="width:12px; height:12px; fill:currentColor;"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                    <span>Analisis Hambatan</span>
                </div>
                <h2 class="section-title">Mengapa Kami Membangun AI Infrastructure Mandiri?</h2>
                <p class="section-desc" style="margin-top: 15px; margin-bottom: 25px;">
                    Integrasi sistem kecerdasan buatan komersial asing membebankan masalah laten baru pada ekosistem operasional lokal. NexaBot merancang sistem lokal komputasi cerdas terdistribusi yang memangkas kendala tersebut dari akarnya.
                </p>
                <div class="why-list">
                    <div class="why-item">
                        <div class="why-icon"><i data-lucide="trending-up" style="width:20px; height:20px;"></i></div>
                        <div>
                            <h3 class="why-item-title">Memangkas Biaya Token API Asing</h3>
                            <p class="why-item-desc">Kenaikan skala volume chat berbanding lurus dengan pelonjakan tagihan dollar. Arsitektur lokal memangkas pengeluaran token hingga 60%.</p>
                        </div>
                    </div>
                    <div class="why-item">
                        <div class="why-icon"><i data-lucide="shield-check" style="width:20px; height:20px;"></i></div>
                        <div>
                            <h3 class="why-item-title">Kedaulatan & Keamanan Data</h3>
                            <p class="why-item-desc">Pencegahan kebocoran database percakapan korporasi ke server luar. Kami menjamin pemrosesan data lokal berstandar kepatuhan industri.</p>
                        </div>
                    </div>
                    <div class="why-item">
                        <div class="why-icon"><i data-lucide="zap" style="width:20px; height:20px;"></i></div>
                        <div>
                            <h3 class="why-item-title">Latensi Rendah & Stabilitas 99.9%</h3>
                            <p class="why-item-desc">Pemrosesan respons percakapan di bawah 1.5 detik menggunakan server lokal multi-zona guna mencegah delay penanganan chat di jam sibuk.</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="why-visual-display reveal" style="transition-delay: 0.2s;">
                <svg viewBox="0 0 200 160" style="width:100%; height:100%;">
                    <!-- Central Cloud Engine Visual -->
                    <rect x="70" y="55" width="60" height="50" rx="12" fill="none" stroke="#16a34a" stroke-width="2" stroke-dasharray="4 2"/>
                    <text x="100" y="83" fill="#0f172a" font-size="10" font-weight="bold" text-anchor="middle">NexaBot</text>
                    <text x="100" y="93" fill="#16a34a" font-size="8" font-weight="bold" text-anchor="middle">AI Engine</text>
                    
                    <!-- Left Node (Client) -->
                    <circle cx="30" cy="80" r="14" fill="#ffffff" stroke="rgba(15,23,42,0.12)" stroke-width="1"/>
                    <text x="30" y="83" fill="var(--slate-600)" font-size="8" text-anchor="middle">Client</text>
                    
                    <!-- Right Node (WhatsApp) -->
                    <circle cx="170" cy="80" r="14" fill="#ffffff" stroke="rgba(15,23,42,0.12)" stroke-width="1"/>
                    <text x="170" y="83" fill="var(--slate-600)" font-size="8" text-anchor="middle">WA</text>

                    <!-- Animating flow lines -->
                    <path d="M 44 80 L 70 80" stroke="rgba(15,23,42,0.06)" stroke-width="1.5"/>
                    <path d="M 130 80 L 156 80" stroke="rgba(15,23,42,0.06)" stroke-width="1.5"/>

                    <circle cx="44" cy="80" r="3" fill="#16a34a">
                        <animate attributeName="cx" from="44" to="70" dur="2s" repeatCount="indefinite" />
                    </circle>
                    <circle cx="130" cy="80" r="3" fill="#2563eb">
                        <animate attributeName="cx" from="130" to="156" dur="2s" repeatCount="indefinite" />
                    </circle>
                </svg>
            </div>
        </div>
    </section>

    <!-- VISI BESAR / PIPELINE -->
    <section class="section" id="vision">
        <div class="container">
            <div class="section-header reveal" style="margin-left: auto; margin-right: auto; text-align: center;">
                <div class="badge">
                    <svg viewBox="0 0 24 24" style="width:12px; height:12px; fill:currentColor;"><path d="M12 2A10 10 0 0 0 2 12a10 10 0 0 0 10 10 10 10 0 0 0 10-10A10 10 0 0 0 12 2zm1 17.93c-3.95-.49-7-3.85-7-7.93h2a5 5 0 0 1 5 5v2.93zm-2-13.86a8.003 8.003 0 0 1 7.9 6.93h-1.9c-.26-.81-1-1.39-1.9-1.39h-1v-3.04a2.99 2.99 0 0 0-3.1 3.1v1.93a3 3 0 0 0-3 3h-1.9a8.003 8.003 0 0 1 4.9-10.62z"/></svg>
                    <span>Visi Infrastruktur</span>
                </div>
                <h2 class="section-title">Building Indonesia's Next Generation AI Infrastructure</h2>
                <p class="section-desc">Peta arsitektur modular yang dirancang bertahap demi penyediaan ekosistem kognitif berkinerja tinggi yang otonom.</p>
            </div>

            <div class="pipeline-scroll-box">
                <div class="pipeline-track"></div>
                <div class="pipeline-progress" id="pipeline-progress"></div>

                <div class="pipeline-nodes">
                    <div class="pipeline-node reveal">
                        <div class="pipeline-node-meta">Phase 01</div>
                        <div class="pipeline-node-dot"></div>
                        <div class="pipeline-node-info">
                            <h3>Conversational AI Chat Core</h3>
                            <p>Pemrosesan bahasa alami (NLU) untuk melayani respon chat berulang secara kontekstual.</p>
                        </div>
                    </div>

                    <div class="pipeline-node reveal">
                        <div class="pipeline-node-meta">Phase 02</div>
                        <div class="pipeline-node-dot"></div>
                        <div class="pipeline-node-info">
                            <h3>Vision AI & Intelligent OCR</h3>
                            <p>Kemampuan analisis data visual sehingga AI dapat mengenali bukti transaksi, foto produk, dan dokumen legal secara instan.</p>
                        </div>
                    </div>

                    <div class="pipeline-node reveal">
                        <div class="pipeline-node-meta">Phase 03</div>
                        <div class="pipeline-node-dot"></div>
                        <div class="pipeline-node-info">
                            <h3>Voice AI & Conversational Flow</h3>
                            <p>Sintesis pesan suara (Voice-to-Text dan sebaliknya) guna memfasilitasi interaksi asisten telepon cerdas.</p>
                        </div>
                    </div>

                    <div class="pipeline-node reveal">
                        <div class="pipeline-node-meta">Phase 04</div>
                        <div class="pipeline-node-dot"></div>
                        <div class="pipeline-node-info">
                            <h3>Reasoning & Agentic Workflows</h3>
                            <p>Kemampuan penyelesaian masalah kompleks secara rasional serta eksekusi alur kerja otonom antar-sistem.</p>
                        </div>
                    </div>

                    <div class="pipeline-node reveal">
                        <div class="pipeline-node-meta">Phase 05</div>
                        <div class="pipeline-node-dot"></div>
                        <div class="pipeline-node-info">
                            <h3>Enterprise AI Core & Multi-Server Cluster</h3>
                            <p>Penerapan database terenkripsi end-to-end terisolasi dan pembagian komputasi beban kerja GPU terdistribusi.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- BENEFIT FOUNDING PARTNER -->
    <section class="section" id="benefit">
        <div class="container">
            <div class="section-header reveal">
                <div class="badge">
                    <svg viewBox="0 0 24 24" style="width:12px; height:12px; fill:currentColor;"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                    <span>Aliansi Strategis</span>
                </div>
                <h2 class="section-title">Hak Istimewa Founding Partner</h2>
                <p class="section-desc">Keuntungan komersial dan akses eksklusif yang didapatkan oleh 10 organisasi terpilih dalam program kemitraan awal ini.</p>
            </div>

            <div class="benefit-cards">
                <div class="glass-card benefit-card reveal">
                    <div class="benefit-card-icon"><i data-lucide="sparkles"></i></div>
                    <h3>Prioritas Fitur Terbaru</h3>
                    <p>Akses pemanfaatan pertama untuk setiap peluncuran modul baru, model kognitif baru, dan peningkatan performa sebelum dipublikasikan.</p>
                </div>

                <div class="glass-card benefit-card reveal" style="transition-delay: 0.1s;">
                    <div class="benefit-card-icon"><i data-lucide="git-branch"></i></div>
                    <h3>Kolaborasi Arah Roadmap</h3>
                    <p>Hak istimewa untuk memberikan umpan balik dan memprioritaskan fitur-fitur khusus yang selaras dengan model operasional bisnis Anda.</p>
                </div>

                <div class="glass-card benefit-card reveal" style="transition-delay: 0.2s;">
                    <div class="benefit-card-icon"><i data-lucide="test-tube"></i></div>
                    <h3>Sandbox & Akses Beta</h3>
                    <p>Uji coba awal lingkungan pengujian (sandbox) tertutup untuk model multimodal Vision AI, OCR, dan Conversational Voice.</p>
                </div>

                <div class="glass-card benefit-card reveal">
                    <div class="benefit-card-icon"><i data-lucide="lock"></i></div>
                    <h3>Proteksi Tarif Khusus</h3>
                    <p>Tarif khusus Founding Partner yang permanen (flat-rate) guna melindungi organisasi dari inflasi biaya sewa GPU di masa depan.</p>
                </div>

                <div class="glass-card benefit-card reveal" style="transition-delay: 0.1s;">
                    <div class="benefit-card-icon"><i data-lucide="headphones"></i></div>
                    <h3>Dukungan Teknis Prioritas</h3>
                    <p>Akses hotline penanganan gangguan tingkat prioritas utama langsung dengan Dedicated Senior Solutions Architect kami.</p>
                </div>

                <div class="glass-card benefit-card reveal" style="transition-delay: 0.2s;">
                    <div class="benefit-card-icon"><i data-lucide="award"></i></div>
                    <h3>Co-Branding Jangka Panjang</h3>
                    <p>Publikasi studi kasus bersama, validasi teknologi di pers, serta aliansi komersial prioritas untuk program ekosistem lanjutan.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ROADMAP SECTION -->
    <section class="section" id="roadmap">
        <div class="container">
            <div class="section-header reveal" style="margin-left: auto; margin-right: auto; text-align: center;">
                <div class="badge">
                    <svg viewBox="0 0 24 24" style="width:12px; height:12px; fill:currentColor;"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
                    <span>Timeline Proyek</span>
                </div>
                <h2 class="section-title">Roadmap Infrastruktur 2026</h2>
                <p class="section-desc">Peta jalan target pencapaian pengembangan teknologi kecerdasan buatan lokal.</p>
            </div>

            <!-- Modern timeline display -->
            <div class="pipeline-scroll-box">
                <div class="pipeline-track"></div>
                <div class="pipeline-progress" id="roadmap-progress"></div>

                <div class="pipeline-nodes">
                    <div class="pipeline-node reveal">
                        <div class="pipeline-node-meta">Q1 2026</div>
                        <div class="pipeline-node-dot"></div>
                        <div class="pipeline-node-info">
                            <h3>Conversational Core Optimization</h3>
                            <p>Penguatan performa server antrean chat WhatsApp, implementasi smart-cache otomatis, dan integrasi fallback multi-engine.</p>
                        </div>
                    </div>

                    <div class="pipeline-node reveal">
                        <div class="pipeline-node-meta">Q2 2026</div>
                        <div class="pipeline-node-dot"></div>
                        <div class="pipeline-node-info">
                            <h3>Multimodal Vision & OCR</h3>
                            <p>Rilis fitur pembacaan dokumen gambar, struk pembayaran, dan transkripsi data visual langsung di WhatsApp.</p>
                        </div>
                    </div>

                    <div class="pipeline-node reveal">
                        <div class="pipeline-node-meta">Q3 2026</div>
                        <div class="pipeline-node-dot"></div>
                        <div class="pipeline-node-info">
                            <h3>Voice AI & Dynamic Speech</h3>
                            <p>Implementasi transkripsi voice note WhatsApp ke teks serta pembuatan asisten telepon cerdas berbasis audio interaktif.</p>
                        </div>
                    </div>

                    <div class="pipeline-node reveal">
                        <div class="pipeline-node-meta">Q4 2026</div>
                        <div class="pipeline-node-dot"></div>
                        <div class="pipeline-node-info">
                            <h3>Enterprise Cluster Deployment</h3>
                            <p>Penyediaan isolasi server penuh untuk korporasi skala besar, migrasi kluster GPU lokal mandiri, dan setup auto-scaling.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- TEKNOLOGI YANG SEDANG DIBANGUN -->
    <section class="section" id="tech">
        <div class="container">
            <div class="section-header reveal" style="margin-left: auto; margin-right: auto; text-align: center;">
                <div class="badge">
                    <svg viewBox="0 0 24 24" style="width:12px; height:12px; fill:currentColor;"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                    <span>Capabilities</span>
                </div>
                <h2 class="section-title">Teknologi Yang Sedang Dikembangkan</h2>
                <p class="section-desc">Seluruh ekosistem otomasi kognitif modular yang kami bangun di atas pondasi AI Infrastructure kami.</p>
            </div>

            <div class="tech-chips reveal">
                <div class="tech-chip"><i data-lucide="message-square"></i> AI Chat Core</div>
                <div class="tech-chip"><i data-lucide="eye"></i> Vision AI</div>
                <div class="tech-chip"><i data-lucide="scan"></i> Intelligent OCR</div>
                <div class="tech-chip"><i data-lucide="database"></i> Vector Knowledge Base</div>
                <div class="tech-chip"><i data-lucide="brain"></i> Memory Context Engine</div>
                <div class="tech-chip"><i data-lucide="bot"></i> WhatsApp Automation</div>
                <div class="tech-chip"><i data-lucide="activity"></i> Realtime Monitor</div>
                <div class="tech-chip"><i data-lucide="bar-chart-2"></i> Cognitive Analytics</div>
                <div class="tech-chip"><i data-lucide="shield"></i> Enterprise Guardrails</div>
            </div>
        </div>
    </section>

    <!-- SIAPA YANG COCOK -->
    <section class="section" id="sectors">
        <div class="container">
            <div class="section-header reveal">
                <div class="badge">
                    <svg viewBox="0 0 24 24" style="width:12px; height:12px; fill:currentColor;"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17.93c-3.95-.49-7-3.85-7-7.93h2c0 2.76 2.24 5 5 5v2.93zm-2-13.86c-2.93 1.19-5 4.06-5 7.41 0 1.25.29 2.43.8 3.49L12 9V5.07z"/></svg>
                    <span>Kesesuaian Mitra</span>
                </div>
                <h2 class="section-title">Siapa yang Cocok Menjadi Founding Partner?</h2>
                <p class="section-desc">Program kemitraan strategis ini dirancang bagi organisasi dengan visi jangka panjang yang membutuhkan sistem otomasi chat berskala besar.</p>
            </div>

            <div class="sectors-grid">
                <div class="glass-card sector-card reveal">
                    <div class="sector-icon"><i data-lucide="school" style="width: 24px; height: 24px; color: var(--emerald-500);"></i></div>
                    <h3>Sekolah</h3>
                </div>
                <div class="glass-card sector-card reveal" style="transition-delay: 0.1s;">
                    <div class="sector-icon"><i data-lucide="graduation-cap" style="width: 24px; height: 24px; color: var(--emerald-500);"></i></div>
                    <h3>Universitas</h3>
                </div>
                <div class="glass-card sector-card reveal" style="transition-delay: 0.2s;">
                    <div class="sector-icon"><i data-lucide="plane" style="width: 24px; height: 24px; color: var(--emerald-500);"></i></div>
                    <h3>Travel & Umroh</h3>
                </div>
                <div class="glass-card sector-card reveal" style="transition-delay: 0.3s;">
                    <div class="sector-icon"><i data-lucide="store" style="width: 24px; height: 24px; color: var(--emerald-500);"></i></div>
                    <h3>Retail & Brand</h3>
                </div>
                <div class="glass-card sector-card reveal">
                    <div class="sector-icon"><i data-lucide="building-2" style="width: 24px; height: 24px; color: var(--emerald-500);"></i></div>
                    <h3>Developer Properti</h3>
                </div>
                <div class="glass-card sector-card reveal" style="transition-delay: 0.1s;">
                    <div class="sector-icon"><i data-lucide="shopping-cart" style="width: 24px; height: 24px; color: var(--emerald-500);"></i></div>
                    <h3>Marketplace</h3>
                </div>
                <div class="glass-card sector-card reveal" style="transition-delay: 0.2s;">
                    <div class="sector-icon"><i data-lucide="headphones" style="width: 24px; height: 24px; color: var(--emerald-500);"></i></div>
                    <h3>CS Center</h3>
                </div>
                <div class="glass-card sector-card reveal" style="transition-delay: 0.3s;">
                    <div class="sector-icon"><i data-lucide="briefcase" style="width: 24px; height: 24px; color: var(--emerald-500);"></i></div>
                    <h3>Korporasi</h3>
                </div>
            </div>
        </div>
    </section>

    <!-- MENGAPA SEKARANG / URGENSI -->
    <section class="section" id="whynow">
        <div class="container">
            <div class="glass-card now-panel reveal">
                <div>
                    <div class="badge">
                        <svg viewBox="0 0 24 24" style="width:12px; height:12px; fill:currentColor;"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                        <span>Eksklusivitas</span>
                    </div>
                    <h2 class="now-title">Mengapa Bergabung Sekarang?</h2>
                    <p class="section-desc" style="margin-bottom: 20px;">
                        Kemitraan strategis ini hanya ditawarkan untuk <strong>10 perusahaan pelopor</strong> yang berkomitmen mengadopsi dan mendukung validasi arsitektur AI lokal ini sejak awal pengembangan. 
                    </p>
                    <p class="section-desc">
                        Kami menerapkan sistem seleksi dan kelayakan teknis yang ketat untuk menjamin keselarasan tujuan dan keberhasilan implementasi jangka panjang bagi setiap mitra.
                    </p>
                </div>
                
                <div class="now-checks">
                    <div class="now-check">
                        <div class="now-check-box">✓</div>
                        <div>
                            <h4>Slot Kemitraan Terbatas</h4>
                            <p>Hanya 10 perusahaan terpilih yang diterima pada fase pertama pengembangan ini.</p>
                        </div>
                    </div>
                    <div class="now-check">
                        <div class="now-check-box">✓</div>
                        <div>
                            <h4>Sistem Tinjauan Kelayakan</h4>
                            <p>Setiap berkas pengajuan akan dievaluasi oleh tim arsitek solusi NexaBot.</p>
                        </div>
                    </div>
                    <div class="now-check">
                        <div class="now-check-box">✓</div>
                        <div>
                            <h4>Investasi Waktu & Integrasi</h4>
                            <p>Aliansi ini memfokuskan kolaborasi erat antara tim teknis kami dengan tim bisnis Anda.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ SECTION -->
    <section class="section" id="faq">
        <div class="container">
            <div class="section-header reveal" style="margin-left: auto; margin-right: auto; text-align: center;">
                <div class="badge">
                    <svg viewBox="0 0 24 24" style="width:12px; height:12px; fill:currentColor;"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 16h-2v-2h2v2zm1.07-7.75l-.9.92C12.45 11.9 12 12.5 12 14h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H7c0-2.76 2.24-5 5-5s5 2.24 5 5c0 1.04-.42 1.99-1.07 2.75z"/></svg>
                    <span>Tanya Jawab</span>
                </div>
                <h2 class="section-title">Pertanyaan Umum</h2>
                <p class="section-desc">Segala informasi penting mengenai skema program kemitraan strategis NexaBot AI.</p>
            </div>

            <div class="faq-accordion">
                <div class="faq-item reveal">
                    <button class="faq-question">
                        <span>Apa itu program Founding Partner?</span>
                        <span class="faq-icon">+</span>
                    </button>
                    <div class="faq-answer">
                        <div class="faq-answer-inner">
                            Program Founding Partner adalah program kemitraan eksklusif bagi 10 organisasi terpilih untuk mengadopsi lebih awal teknologi AI Infrastructure NexaBot, berkolaborasi aktif dalam memberikan input roadmap produk, serta menikmati proteksi biaya sewa flat permanen.
                        </div>
                    </div>
                </div>

                <div class="faq-item reveal">
                    <button class="faq-question">
                        <span>Apakah ini program pencarian investor atau investasi modal?</span>
                        <span class="faq-icon">+</span>
                    </button>
                    <div class="faq-answer">
                        <div class="faq-answer-inner">
                            Sama sekali bukan. Ini bukan program pencarian modal ekuitas, bukan crowdfunding, dan bukan pinjaman dana. Ini murni aliansi dan kemitraan teknologi strategis jangka panjang antara penyedia teknologi (NexaBot) dan perusahaan mitra.
                        </div>
                    </div>
                </div>

                <div class="faq-item reveal">
                    <button class="faq-question">
                        <span>Bagaimana proses seleksi dan pengajuannya?</span>
                        <span class="faq-icon">+</span>
                    </button>
                    <div class="faq-answer">
                        <div class="faq-answer-inner">
                            Anda mengajukan profil perusahaan melalui form pendaftaran. Tim Solutions Architect kami akan melakukan sesi penilaian teknis singkat untuk memastikan model bisnis dan sistem data Anda siap untuk berintegrasi secara sukses dengan infrastruktur kami.
                        </div>
                    </div>
                </div>

                <div class="faq-item reveal">
                    <button class="faq-question">
                        <span>Apakah ada komitmen biaya jangka panjang?</span>
                        <span class="faq-icon">+</span>
                    </button>
                    <div class="faq-answer">
                        <div class="faq-answer-inner">
                            Kemitraan ini didasarkan pada model langganan infrastruktur (SaaS/IaaS) dengan jaminan proteksi harga khusus Founding Partner yang flat dan dilindungi kontrak jangka panjang.
                        </div>
                    </div>
                </div>

                <div class="faq-item reveal">
                    <button class="faq-question">
                        <span>Apakah semua pendaftar pasti akan diterima?</span>
                        <span class="faq-icon">+</span>
                    </button>
                    <div class="faq-answer">
                        <div class="faq-answer-inner">
                            Tidak. Guna memastikan kualitas alokasi server GPU dan dukungan teknis harian yang sangat prima, kami membatasi penerimaan maksimal hanya 10 perusahaan untuk fase pertama di tahun 2026.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CLOSING CTA -->
    <section class="section" id="contact" style="padding-bottom: 120px;">
        <div class="container">
            <div class="glass-card cta-box reveal">
                <div class="cta-glow"></div>
                <h2>Let's Build The Future of AI Together.</h2>
                <p>Masa depan kecerdasan buatan dibangun melalui kolaborasi strategis yang kokoh. Daftarkan organisasi Anda sekarang untuk memulai langkah awal aliansi kognitif ini.</p>
                <button class="btn btn-primary" onclick="openModal()" style="font-size: 15px; padding: 16px 36px;">Ajukan Menjadi Founding Partner</button>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a href="/" class="logo">
                    <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                    NexaBot AI
                </a>
                <p>Membangun fondasi komputasi kognitif terdistribusi yang otonom untuk kedaulatan teknologi nasional Indonesia.</p>
            </div>

            <div>
                <h4 class="footer-col-title">Tautan Resmi</h4>
                <ul class="footer-links">
                    <li><a href="#home">Home</a></li>
                    <li><a href="#vision">Vision</a></li>
                    <li><a href="#roadmap">Roadmap</a></li>
                    <li><a href="#benefit">Benefit</a></li>
                    <li><a href="#faq">FAQ</a></li>
                </ul>
            </div>

            <div>
                <h4 class="footer-col-title">Hubungi Kami</h4>
                <ul class="footer-links" style="font-family: 'Fira Code', monospace; font-size: 12.5px;">
                    <li><a href="mailto:nexabot.click@gmail.com"><i data-lucide="mail" style="width:14px; height:14px; display:inline-block; vertical-align:middle; margin-right:8px; color:var(--emerald-500);"></i> nexabot.click@gmail.com</a></li>
                    <li><a href="https://wa.me/628132024295"><i data-lucide="message-square" style="width:14px; height:14px; display:inline-block; vertical-align:middle; margin-right:8px; color:var(--emerald-500);"></i> 08132024295</a></li>
                    <li><a href="https://nexabot.ti-project.site"><i data-lucide="globe" style="width:14px; height:14px; display:inline-block; vertical-align:middle; margin-right:8px; color:var(--emerald-500);"></i> https://nexabot.ti-project.site</a></li>
                    <li style="margin-top: 15px;"><a href="{{ asset('landing_page/dokumen_founding_partner/NexaBot - AI Founding Partner Deck.pdf') }}" class="btn btn-secondary" style="padding: 8px 16px; font-size: 10px; width: 100%; text-align: center;" download><i data-lucide="download" style="width:12px; height:12px; display:inline-block; vertical-align:middle; margin-right:6px;"></i> Download Partner Deck (PDF)</a></li>
                </ul>
            </div>
        </div>

        <div class="container footer-bottom">
            <div>&copy; 2026 NexaBot AI. All rights reserved. Strategic Partnership Initiative.</div>
            <div style="display: flex; gap: 24px;">
                <a href="/privacy" style="color: var(--slate-600); text-decoration: none; transition: color 0.3s;">Privacy Policy</a>
                <a href="/terms" style="color: var(--slate-600); text-decoration: none; transition: color 0.3s;">Terms of Service</a>
            </div>
        </div>
    </footer>

    <!-- APPLICATION MODAL -->
    <div class="modal" id="modal">
        <div class="modal-overlay" onclick="closeModal()"></div>
        <div class="modal-container">
            <button class="modal-close" onclick="closeModal()">
                <i data-lucide="x" style="width: 24px; height: 24px;"></i>
            </button>
            <h3 class="modal-title">Formulir Pengajuan Kemitraan</h3>
            <p class="modal-desc">Sampaikan ketertarikan Anda untuk berkolaborasi dalam pengembangan AI Infrastructure NexaBot. Tim arsitek solusi kami akan segera menghubungi Anda.</p>
            
            <form onsubmit="submitForm(event)">
                <div class="form-group">
                    <label class="form-label" for="partner_name">Nama Lengkap Pengaju</label>
                    <input type="text" class="form-control" id="partner_name" required placeholder="Contoh: Budi Santoso" />
                </div>
                <div class="form-group">
                    <label class="form-label" for="partner_company">Nama Perusahaan / Organisasi</label>
                    <input type="text" class="form-control" id="partner_company" required placeholder="Contoh: Universitas Nusantara atau PT Sukses Bersama" />
                </div>
                <div class="form-group">
                    <label class="form-label" for="partner_email">Email Instansi / Profesional</label>
                    <input type="email" class="form-control" id="partner_email" required placeholder="Contoh: budi@nusantara.ac.id" />
                </div>
                <div class="form-group">
                    <label class="form-label" for="partner_whatsapp">Nomor WhatsApp Aktif</label>
                    <input type="text" class="form-control" id="partner_whatsapp" required placeholder="Contoh: 08123456789" />
                </div>
                <div class="form-group">
                    <label class="form-label" for="partner_notes">Catatan Tambahan & Kebutuhan Khusus</label>
                    <textarea class="form-control" id="partner_notes" placeholder="Tuliskan estimasi volume chat harian atau kebutuhan integrasi spesifik yang ingin dipecahkan..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px 0;">Kirim Berkas Pengajuan</button>
            </form>
        </div>
    </div>

    <!-- JS Scripts for Animations & Interactivity -->
    <script>
        // Lucide Icons initialization
        document.addEventListener("DOMContentLoaded", () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            
            // Start typing animation on hero headline
            initTypingEffect();

            // Setup scroll reveal and progress bar
            initScrollEffects();
        });

        // Typing Effect
        function initTypingEffect() {
            const textArray = ["Founding Partner", "Strategic Alliance", "Enterprise Partner"];
            let textIndex = 0;
            let charIndex = 0;
            let isDeleting = false;
            const typingText = document.getElementById("typing-text");

            function type() {
                const currentText = textArray[textIndex];
                if (isDeleting) {
                    typingText.textContent = currentText.substring(0, charIndex - 1);
                    charIndex--;
                } else {
                    typingText.textContent = currentText.substring(0, charIndex + 1);
                    charIndex++;
                }

                let typingSpeed = 100;
                if (isDeleting) {
                    typingSpeed /= 2;
                }

                if (!isDeleting && charIndex === currentText.length) {
                    typingSpeed = 2000; // pause at end of word
                    isDeleting = true;
                } else if (isDeleting && charIndex === 0) {
                    isDeleting = false;
                    textIndex = (textIndex + 1) % textArray.length;
                    typingSpeed = 500; // pause before typing next word
                }

                setTimeout(type, typingSpeed);
            }

            type();
        }

        // Scroll Effects (Navbar, Progress Line, Scroll Reveal)
        function initScrollEffects() {
            const navbar = document.getElementById("navbar");
            const pipelineProgress = document.getElementById("pipeline-progress");
            const roadmapProgress = document.getElementById("roadmap-progress");
            
            window.addEventListener("scroll", () => {
                // Navbar style toggle
                if (window.scrollY > 50) {
                    navbar.classList.add("solid");
                } else {
                    navbar.classList.remove("solid");
                }

                // Visi & Roadmap pipeline tracks scroll animation height calculation
                updateProgressLine("vision", pipelineProgress);
                updateProgressLine("roadmap", roadmapProgress);
            });

            // Intersection Observer for scroll reveal elements
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("visible");
                        
                        // If it's a pipeline node, activate its dot & details
                        if (entry.target.classList.contains("pipeline-node")) {
                            entry.target.classList.add("active");
                        }
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: "0px 0px -60px 0px"
            });

            document.querySelectorAll(".reveal, .pipeline-node, .faq-item").forEach(el => {
                observer.observe(el);
            });

            // FAQ accordion click handler
            document.querySelectorAll(".faq-question").forEach(q => {
                q.addEventListener("click", () => {
                    const item = q.parentElement;
                    const answer = item.querySelector(".faq-answer");
                    const isActive = item.classList.contains("active");

                    // Close all FAQs
                    document.querySelectorAll(".faq-item").forEach(otherItem => {
                        otherItem.classList.remove("active");
                        otherItem.querySelector(".faq-answer").style.maxHeight = null;
                    });

                    // If not active, open clicked FAQ
                    if (!isActive) {
                        item.classList.add("active");
                        answer.style.maxHeight = answer.scrollHeight + "px";
                    }
                });
            });
        }

        // Helper to update linear progress of roadmap/vision pipelines based on scroll position
        function updateProgressLine(sectionId, progressBarEl) {
            const section = document.getElementById(sectionId);
            if (!section || !progressBarEl) return;

            const rect = section.getBoundingClientRect();
            const sectionHeight = rect.height;
            const windowHeight = window.innerHeight;

            // Percentage of section scrolled through screen view
            const startScroll = window.scrollY + windowHeight - (section.offsetTop + 100);
            const endScroll = sectionHeight + 100;
            
            let percent = (startScroll / endScroll) * 100;
            percent = Math.min(Math.max(percent, 0), 100);
            progressBarEl.style.height = percent + "%";
        }

        // Modal triggers
        const modal = document.getElementById("modal");
        
        function openModal() {
            modal.classList.add("open");
            document.body.style.overflow = "hidden"; // lock scroll
        }

        function closeModal() {
            modal.classList.remove("open");
            document.body.style.overflow = ""; // unlock scroll
        }

        // Mobile Nav Toggle
        const mobileMenu = document.getElementById("mobile-menu");
        
        function toggleMobileMenu() {
            mobileMenu.classList.toggle("open");
            document.querySelector(".mobile-toggle").classList.toggle("active");
        }

        // Submit submission via AJAX
        function submitForm(event) {
            event.preventDefault();
            
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Mengirim...';
            
            const partner_name = document.getElementById('partner_name').value;
            const partner_company = document.getElementById('partner_company').value;
            const partner_email = document.getElementById('partner_email').value;
            const partner_whatsapp = document.getElementById('partner_whatsapp').value;
            const partner_notes = document.getElementById('partner_notes').value;
            
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            
            fetch("{{ route('founding-partner.store') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    partner_name: partner_name,
                    partner_company: partner_company,
                    partner_email: partner_email,
                    partner_whatsapp: partner_whatsapp,
                    partner_notes: partner_notes
                })
            })
            .then(response => response.json())
            .then(data => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                
                if (data.success) {
                    alert(data.message);
                    closeModal();
                    event.target.reset();
                    // Optional: reload CRM page list if admin is viewing it, but since it is on the landing page, we just reset.
                } else {
                    alert(data.message || 'Gagal mengirim berkas pengajuan. Silakan coba lagi.');
                }
            })
            .catch(error => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                console.error('Error:', error);
                alert('Terjadi kesalahan koneksi. Silakan coba lagi.');
            });
        }
    </script>
</body>
</html>
