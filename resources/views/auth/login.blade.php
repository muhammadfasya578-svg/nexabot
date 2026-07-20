<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Masuk & Daftar — NexaBot AI</title>
    <meta name="description" content="Masuk ke dashboard NexaBot AI menggunakan akun Anda." />
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        :root {
            --emerald-500: #16a34a;
            --emerald-600: #15803d;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-300: #cbd5e1;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --slate-900: #0f172a;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: var(--slate-800);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
            padding: 16px;
        }

        .bg-glow-1 {
            position: absolute;
            top: 0;
            left: 0;
            width: 400px;
            height: 400px;
            background: rgba(22, 163, 74, 0.08);
            border-radius: 50%;
            filter: blur(100px);
            z-index: 1;
            transform: translate(-30%, -30%);
            pointer-events: none;
        }

        .bg-glow-2 {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 450px;
            height: 450px;
            background: rgba(21, 128, 61, 0.06);
            border-radius: 50%;
            filter: blur(120px);
            z-index: 1;
            transform: translate(30%, 30%);
            pointer-events: none;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 24px;
            box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.05);
            z-index: 10;
            width: 100%;
            max-width: 480px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .card-header-accent {
            background: linear-gradient(180deg, rgba(248, 250, 252, 0.5) 0%, rgba(255, 255, 255, 0) 100%);
            border-bottom: 1px solid var(--slate-100);
            padding: 32px 32px 16px 32px;
        }

        .btn-primary-green {
            background-color: var(--emerald-500);
            border-color: var(--emerald-500);
            color: #fff;
            font-weight: 700;
            border-radius: 12px;
            padding: 12px 24px;
            transition: all 0.2s ease;
        }

        .btn-primary-green:hover, .btn-primary-green:focus {
            background-color: var(--emerald-600);
            border-color: var(--emerald-600);
            color: #fff;
            box-shadow: 0 8px 20px -6px rgba(22, 163, 74, 0.3);
        }

        .btn-google {
            background-color: #fff;
            border: 1px solid var(--slate-200);
            color: var(--slate-700);
            font-weight: 600;
            border-radius: 12px;
            padding: 12px 24px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
        }

        .btn-google:hover {
            background-color: var(--slate-50);
            border-color: var(--slate-300);
            color: var(--slate-900);
        }

        .form-control-custom {
            border-radius: 12px;
            padding: 12px 16px;
            border: 1px solid var(--slate-200);
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .form-control-custom:focus {
            border-color: var(--emerald-500);
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.1);
            outline: none;
        }

        .form-label-custom {
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-700);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .nav-tabs-custom {
            border-bottom: 1px solid var(--slate-200);
            margin-bottom: 24px;
            display: flex;
            gap: 4px;
        }

        .nav-link-custom {
            border: none;
            background: none;
            color: var(--slate-700);
            font-weight: 700;
            font-size: 14px;
            padding: 12px 16px;
            border-bottom: 2px solid transparent;
            transition: all 0.2s ease;
            flex: 1;
            text-align: center;
            cursor: pointer;
        }

        .nav-link-custom.active {
            color: var(--emerald-500);
            border-bottom: 2px solid var(--emerald-500);
        }

        /* Toast / Alert animation */
        @keyframes slideIn {
            from { transform: translateY(-10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .custom-alert {
            animation: slideIn 0.3s ease forwards;
            border-radius: 12px;
            font-size: 13px;
        }

        /* Spinner */
        .loading-spinner {
            display: none;
            width: 1.2rem;
            height: 1.2rem;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .btn-loading .loading-spinner {
            display: inline-block;
        }

        .btn-loading .btn-text {
            display: none;
        }

        @media (max-width: 576px) {
            .glass-card {
                border-radius: 16px;
            }
            .card-header-accent {
                padding: 24px 20px 12px 20px;
            }
            .p-4 {
                padding: 1.25rem !important;
            }
        }
    </style>
</head>

<body>
    <div class="bg-glow-1"></div>
    <div class="bg-glow-2"></div>

    <div class="glass-card my-4 shadow-lg">
        {{-- Brand / Logo --}}
        <div class="card-header-accent text-center">
            <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 mb-3 text-decoration-none">
                <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="object-contain" style="height: 36px;" alt="NexaBot AI Logo" />
                <span class="fs-5 fw-extrabold text-dark">NexaBot <span style="color: var(--emerald-500);">AI</span></span>
            </a>
            <h1 class="fs-4 fw-bold text-dark mb-1" id="page-title">Selamat Datang Kembali</h1>
            <p class="text-muted small mb-0" id="page-desc">Masuk ke Dashboard Customer NexaBot AI</p>
        </div>

        <div class="p-4">
            {{-- Friendly Checkout Notice --}}
            @if (session()->has('url.intended') && (str_contains(session()->get('url.intended'), '/checkout') || str_contains(session()->get('url.intended'), '/ai/checkout')))
                <div class="alert alert-warning border-0 custom-alert d-flex align-items-start gap-2.5 mb-4" style="background: rgba(245, 158, 11, 0.1); color: #d97706; padding: 14px;">
                    <i data-lucide="info" class="shrink-0 mt-0.5" style="width: 18px; height: 18px;"></i>
                    <div style="font-size: 12px; line-height: 1.5; font-weight: 500;">
                        <strong>Pemberitahuan:</strong> Silakan masuk atau daftar akun terlebih dahulu untuk melanjutkan pembelian paket pilihan Anda. Setelah masuk, Anda akan langsung diarahkan ke halaman checkout.
                    </div>
                </div>
            @endif

            {{-- Flash Alert Messages --}}
            @if (session('error'))
                <div class="alert alert-danger border-0 custom-alert d-flex align-items-center gap-2 mb-4">
                    <i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if (session('success'))
                <div class="alert alert-success border-0 custom-alert d-flex align-items-center gap-2 mb-4">
                    <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger border-0 custom-alert mb-4">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Custom Tabs --}}
            <div class="nav-tabs-custom">
                <button type="button" class="nav-link-custom id-tab active" onclick="switchTab('login')">Masuk</button>
                <button type="button" class="nav-link-custom id-tab" onclick="switchTab('register')">Daftar</button>
                <button type="button" class="nav-link-custom id-tab" onclick="switchTab('team')">Tim</button>
            </div>

            {{-- Login Form --}}
            <form id="login-form" action="{{ route('login.submit') }}" method="POST" onsubmit="showLoading(this)">
                @csrf
                <div class="mb-3">
                    <label class="form-label-custom">Alamat Email</label>
                    <input type="email" name="email" class="form-control form-control-custom" placeholder="nama@perusahaan.com" required value="{{ old('email') }}" />
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label-custom mb-0">Password</label>
                        <a href="{{ route('password.request') }}" class="text-decoration-none text-muted small fw-bold">Lupa Password?</a>
                    </div>
                    <input type="password" name="password" class="form-control form-control-custom" placeholder="••••••••" required />
                </div>
                <div class="mb-4 form-check">
                    <input type="checkbox" name="remember" class="form-check-input" id="remember-me" />
                    <label class="form-check-label text-muted small fw-bold" for="remember-me">Ingat saya di perangkat ini</label>
                </div>
                <button type="submit" class="btn btn-primary-green w-100 d-flex align-items-center justify-content-center gap-2">
                    <span class="btn-text">Masuk</span>
                    <span class="loading-spinner"></span>
                </button>
            </form>

            {{-- Register Form --}}
            <form id="register-form" action="{{ route('register.submit') }}" method="POST" class="d-none" onsubmit="showLoading(this)">
                @csrf
                <div class="mb-3">
                    <label class="form-label-custom">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control form-control-custom" placeholder="Nama Lengkap Anda" required value="{{ old('name') }}" />
                </div>
                <div class="mb-3">
                    <label class="form-label-custom">Alamat Email</label>
                    <input type="email" name="email" class="form-control form-control-custom" placeholder="nama@perusahaan.com" required value="{{ old('email') }}" />
                </div>
                <div class="mb-3">
                    <label class="form-label-custom">Password Baru</label>
                    <input type="password" id="register-password" name="password" class="form-control form-control-custom" placeholder="Minimal 8 karakter (Huruf, Angka, Simbol)" required />
                    
                    <!-- Progress Bar -->
                    <div class="progress mt-2 d-none" id="password-strength-container" style="height: 6px; border-radius: 3px; background-color: var(--slate-100);">
                        <div id="password-strength-bar" class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1 d-none" id="password-strength-text-container" style="font-size: 11px;">
                        <span class="text-muted">Kekuatan Password: <strong id="password-strength-label" class="text-danger">Sangat Lemah</strong></span>
                        <span class="text-muted" id="password-strength-percent">0%</span>
                    </div>

                    <!-- Checklist -->
                    <div class="row g-2 mt-2" id="password-requirements" style="font-size: 11px;">
                        <div class="col-6 req-item d-flex align-items-center gap-1 text-muted" data-rule="length">
                            <span class="icon-unchecked"><i data-lucide="circle" style="width: 12px; height: 12px; stroke-width: 3;"></i></span>
                            <span class="icon-checked d-none"><i data-lucide="check-circle-2" class="text-success" style="width: 12px; height: 12px; stroke-width: 3;"></i></span>
                            <span>Min. 8 Karakter</span>
                        </div>
                        <div class="col-6 req-item d-flex align-items-center gap-1 text-muted" data-rule="uppercase">
                            <span class="icon-unchecked"><i data-lucide="circle" style="width: 12px; height: 12px; stroke-width: 3;"></i></span>
                            <span class="icon-checked d-none"><i data-lucide="check-circle-2" class="text-success" style="width: 12px; height: 12px; stroke-width: 3;"></i></span>
                            <span>Huruf Besar (A-Z)</span>
                        </div>
                        <div class="col-6 req-item d-flex align-items-center gap-1 text-muted" data-rule="lowercase">
                            <span class="icon-unchecked"><i data-lucide="circle" style="width: 12px; height: 12px; stroke-width: 3;"></i></span>
                            <span class="icon-checked d-none"><i data-lucide="check-circle-2" class="text-success" style="width: 12px; height: 12px; stroke-width: 3;"></i></span>
                            <span>Huruf Kecil (a-z)</span>
                        </div>
                        <div class="col-6 req-item d-flex align-items-center gap-1 text-muted" data-rule="number">
                            <span class="icon-unchecked"><i data-lucide="circle" style="width: 12px; height: 12px; stroke-width: 3;"></i></span>
                            <span class="icon-checked d-none"><i data-lucide="check-circle-2" class="text-success" style="width: 12px; height: 12px; stroke-width: 3;"></i></span>
                            <span>Angka (0-9)</span>
                        </div>
                        <div class="col-12 req-item d-flex align-items-center gap-1 text-muted" data-rule="symbol">
                            <span class="icon-unchecked"><i data-lucide="circle" style="width: 12px; height: 12px; stroke-width: 3;"></i></span>
                            <span class="icon-checked d-none"><i data-lucide="check-circle-2" class="text-success" style="width: 12px; height: 12px; stroke-width: 3;"></i></span>
                            <span>Simbol/Karakter Khusus (!@#$%^&*)</span>
                        </div>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label-custom">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" class="form-control form-control-custom" placeholder="Ulangi password baru" required />
                </div>
                <button type="submit" class="btn btn-primary-green w-100 d-flex align-items-center justify-content-center gap-2">
                    <span class="btn-text">Daftar Akun Baru</span>
                    <span class="loading-spinner"></span>
                </button>
            </form>

            {{-- Team Login Form --}}
            <form id="team-form" action="{{ route('login.team.submit') }}" method="POST" class="d-none" onsubmit="showLoading(this)">
                @csrf
                <div class="mb-3">
                    <label class="form-label-custom">Workspace Slug</label>
                    <input type="text" name="workspace_slug" class="form-control form-control-custom" placeholder="Contoh: Nexabot Team" required />
                </div>
                <div class="mb-3">
                    <label class="form-label-custom">Email Anggota Tim</label>
                    <input type="email" name="email" class="form-control form-control-custom" placeholder="nama@anggota.com" required />
                </div>
                <div class="p-3 bg-light rounded-3 mb-4 text-muted" style="font-size: 11px; line-height: 1.5;">
                    <span class="fw-bold text-dark d-block mb-1">💡 Panduan Login Anggota Tim:</span>
                    <ul class="mb-0 ps-3">
                        <li>Dapatkan Workspace Slug dari pemilik akun (bisa dilihat di dashboard menu Tim).</li>
                        <li>Gunakan tombol Google Login di bawah untuk masuk setelah form ini divalidasi.</li>
                    </ul>
                </div>
                <button type="submit" class="btn btn-primary-green w-100 d-flex align-items-center justify-content-center gap-2">
                    <span class="btn-text">Verifikasi Tim & Lanjut Google</span>
                    <span class="loading-spinner"></span>
                </button>
            </form>

            {{-- OAuth Divider --}}
            <div class="d-flex align-items-center my-4">
                <hr class="flex-grow-1 text-muted opacity-25">
                <span class="px-3 text-muted small fw-bold uppercase">Atau</span>
                <hr class="flex-grow-1 text-muted opacity-25">
            </div>

            {{-- Google Login Button --}}
            <div class="mb-3">
                <a href="{{ route('auth.google') }}" class="btn btn-google">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" width="20" height="20" xmlns="http://www.w3.org/2000/svg">
                        <path d="M21.35,11.1H12v2.7h5.38C16.88,16.63,14.7,18,12,18c-3.3,0-6-2.7-6-6s2.7-6,6-6c1.55,0,2.97,0.59,4.05,1.55l2-2C16.3,3.75,14.28,3,12,3C7.03,3,3,7.03,3,12s4.03,9,9,9c4.75,0,8.75-3.43,8.75-8.9C20.75,11.75,21.35,11.1,21.35,11.1z" fill="#4285F4" />
                        <path d="M3.18,7.66l2.7,1.98C6.63,8.08,8.08,6.63,10,6.63c1.55,0,2.97,0.59,4.05,1.55l2-2C14.3,4.35,12.28,3.6,10,3.6C6.68,3.6,3.88,5.27,3.18,7.66z" fill="#EA4335" />
                        <path d="M12,20.4c2.28,0,4.3-0.75,6.05-2.03l-2.03-2.03c-1.08,0.96-2.5,1.55-4.02,1.55c-1.92,0-3.37-1.45-4.12-3.02l-2.7,1.98C3.88,18.73,6.68,20.4,12,20.4z" fill="#34A853" />
                        <path d="M20.75,12.1c0-0.55-0.05-1.1-0.15-1.63H12v3.1h4.92c-0.21,1.11-0.83,2.05-1.78,2.68l2.03,2.03C18.98,16.8,20.75,14.65,20.75,12.1z" fill="#FBBC05" />
                    </svg>
                    <span id="google-btn-text">Masuk dengan Google</span>
                </a>
            </div>

            {{-- Feature list --}}
            <div class="mt-4 pt-3 border-top border-slate-100">
                <div class="d-flex align-items-center gap-2 text-muted mb-2" style="font-size: 12px;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-success" style="background: rgba(22,163,74,0.1); width: 22px; height: 22px;">
                        <i data-lucide="check" style="width: 14px; height: 14px;"></i>
                    </div>
                    <span>Akses Dashboard SaaS Instan</span>
                </div>
                <div class="d-flex align-items-center gap-2 text-muted mb-2" style="font-size: 12px;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-success" style="background: rgba(22,163,74,0.1); width: 22px; height: 22px;">
                        <i data-lucide="check" style="width: 14px; height: 14px;"></i>
                    </div>
                    <span>Integrasi WhatsApp & AI Termudah</span>
                </div>
            </div>
        </div>

        <div class="card-footer bg-light/50 border-top text-center py-3 fs-7" style="font-size: 12px;">
            <a href="{{ route('home') }}" class="text-muted text-decoration-none hover:text-success transition">Kembali ke Beranda</a>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Initialize Lucide Icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        // Handle URL Hash or Query Mode to auto switch Tab
        window.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            const pathName = window.location.pathname;
            
            if (pathName.includes('register') || urlParams.get('mode') === 'register') {
                switchTab('register');
            } else if (urlParams.get('mode') === 'team') {
                switchTab('team');
            }
        });

        function switchTab(tabName) {
            // Forms
            const loginForm = document.getElementById('login-form');
            const registerForm = document.getElementById('register-form');
            const teamForm = document.getElementById('team-form');
            
            // Header texts
            const pageTitle = document.getElementById('page-title');
            const pageDesc = document.getElementById('page-desc');
            const googleBtnText = document.getElementById('google-btn-text');

            // Reset tab button states
            document.querySelectorAll('.id-tab').forEach(btn => btn.classList.remove('active'));

            if (tabName === 'login') {
                loginForm.classList.remove('d-none');
                registerForm.classList.add('d-none');
                teamForm.classList.add('d-none');
                
                pageTitle.textContent = 'Selamat Datang Kembali';
                pageDesc.textContent = 'Masuk ke Dashboard Customer NexaBot AI';
                googleBtnText.textContent = 'Masuk dengan Google';
                
                // Add active state to login tab
                document.querySelectorAll('.id-tab')[0].classList.add('active');
            } else if (tabName === 'register') {
                loginForm.classList.add('d-none');
                registerForm.classList.remove('d-none');
                teamForm.classList.add('d-none');

                pageTitle.textContent = 'Daftar Akun Baru';
                pageDesc.textContent = 'Mulai otomatisasi WhatsApp bisnis Anda secara instan';
                googleBtnText.textContent = 'Daftar dengan Google';

                // Add active state to register tab
                document.querySelectorAll('.id-tab')[1].classList.add('active');
            } else if (tabName === 'team') {
                loginForm.classList.add('d-none');
                registerForm.classList.add('d-none');
                teamForm.classList.remove('d-none');

                pageTitle.textContent = 'Login Anggota Tim';
                pageDesc.textContent = 'Verifikasi keanggotaan workspace NexaBot Anda';
                googleBtnText.textContent = 'Masuk dengan Google';

                // Add active state to team tab
                document.querySelectorAll('.id-tab')[2].classList.add('active');
            }
        }

        function showLoading(form) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.classList.add('btn-loading');
                submitBtn.setAttribute('disabled', 'disabled');
            }
        }

        // Password Strength & Requirement Checklist
        document.addEventListener('DOMContentLoaded', () => {
            const passwordInput = document.getElementById('register-password');
            if (!passwordInput) return;

            const strengthContainer = document.getElementById('password-strength-container');
            const strengthTextContainer = document.getElementById('password-strength-text-container');
            const strengthBar = document.getElementById('password-strength-bar');
            const strengthLabel = document.getElementById('password-strength-label');
            const strengthPercent = document.getElementById('password-strength-percent');

            const rules = {
                length: val => val.length >= 8,
                uppercase: val => /[A-Z]/.test(val),
                lowercase: val => /[a-z]/.test(val),
                number: val => /[0-9]/.test(val),
                symbol: val => /[^A-Za-z0-9]/.test(val)
            };

            passwordInput.addEventListener('input', function() {
                const val = this.value;
                
                if (val === '') {
                    strengthContainer.classList.add('d-none');
                    strengthTextContainer.classList.add('d-none');
                    resetRequirements();
                    return;
                }
                
                strengthContainer.classList.remove('d-none');
                strengthTextContainer.classList.remove('d-none');
                
                let passedCount = 0;
                
                // Check requirements
                Object.keys(rules).forEach(rule => {
                    const item = document.querySelector(`.req-item[data-rule="${rule}"]`);
                    if (!item) return;

                    const isValid = rules[rule](val);
                    
                    if (isValid) {
                        passedCount++;
                        item.classList.remove('text-muted');
                        item.classList.add('text-success');
                        item.querySelector('.icon-unchecked').classList.add('d-none');
                        item.querySelector('.icon-checked').classList.remove('d-none');
                    } else {
                        item.classList.add('text-muted');
                        item.classList.remove('text-success');
                        item.querySelector('.icon-unchecked').classList.remove('d-none');
                        item.querySelector('.icon-checked').classList.add('d-none');
                    }
                });
                
                // Calculate percentage
                const percent = Math.round((passedCount / 5) * 100);
                strengthPercent.textContent = percent + '%';
                strengthBar.style.width = percent + '%';
                
                // Color and Label based on passedCount
                if (passedCount <= 2) {
                    strengthBar.className = 'progress-bar bg-danger';
                    strengthLabel.textContent = 'Sangat Lemah';
                    strengthLabel.className = 'text-danger fw-bold';
                } else if (passedCount <= 4) {
                    strengthBar.className = 'progress-bar bg-warning';
                    strengthLabel.textContent = 'Sedang';
                    strengthLabel.className = 'text-warning fw-bold';
                } else {
                    strengthBar.className = 'progress-bar bg-success';
                    strengthLabel.textContent = 'Kuat';
                    strengthLabel.className = 'text-success fw-bold';
                }
            });

            function resetRequirements() {
                Object.keys(rules).forEach(rule => {
                    const item = document.querySelector(`.req-item[data-rule="${rule}"]`);
                    if (!item) return;

                    item.classList.add('text-muted');
                    item.classList.remove('text-success');
                    item.querySelector('.icon-unchecked').classList.remove('d-none');
                    item.querySelector('.icon-checked').classList.add('d-none');
                });
            }
        });
    </script>
</body>

</html>