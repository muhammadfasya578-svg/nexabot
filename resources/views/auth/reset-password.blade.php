<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Atur Ulang Password — NexaBot AI</title>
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
            --slate-700: #334155;
            --slate-800: #1e293b;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }

        .bg-glow {
            position: absolute;
            width: 400px;
            height: 400px;
            background: rgba(22, 163, 74, 0.08);
            border-radius: 50%;
            filter: blur(100px);
            z-index: 1;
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
            max-width: 450px;
            overflow: hidden;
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

        .btn-loading .loading-spinner {
            display: inline-block;
        }

        .btn-loading .btn-text {
            display: none;
        }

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
    </style>
</head>

<body>
    <div class="bg-glow"></div>

    <div class="glass-card shadow-lg mx-3">
        <div class="card-header-accent text-center">
            <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 mb-3 text-decoration-none">
                <img src="{{ asset('landing_page/image/logo/logo.png') }}" style="height: 32px;" alt="NexaBot AI Logo" />
                <span class="fs-5 fw-extrabold text-dark">NexaBot <span style="color: var(--emerald-500);">AI</span></span>
            </a>
            <h1 class="fs-5 fw-bold text-dark mb-1">Atur Ulang Password</h1>
            <p class="text-muted small mb-0">Silakan buat password baru yang kuat untuk akun Anda</p>
        </div>

        <div class="p-4">
            @if (session('error'))
                <div class="alert alert-danger border-0 d-flex align-items-center gap-2 mb-4" style="border-radius: 12px; font-size: 13px;">
                    <i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger border-0 mb-4" style="border-radius: 12px; font-size: 13px;">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST" onsubmit="showLoading(this)">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}" />
                
                <div class="mb-3">
                    <label class="form-label-custom">Alamat Email</label>
                    <input type="email" name="email" class="form-control form-control-custom" placeholder="nama@perusahaan.com" required value="{{ $email ?? old('email') }}" readonly />
                </div>
                
                <div class="mb-3">
                    <label class="form-label-custom">Password Baru</label>
                    <input type="password" id="reset-password-input" name="password" class="form-control form-control-custom" placeholder="Minimal 8 karakter" required />
                    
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
                    <label class="form-label-custom">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" class="form-control form-control-custom" placeholder="Ulangi password baru" required />
                </div>

                <button type="submit" class="btn btn-primary-green w-100 d-flex align-items-center justify-content-center gap-2">
                    <span class="btn-text">Atur Ulang Password</span>
                    <span class="loading-spinner"></span>
                </button>
            </form>
        </div>
    </div>

    <script>
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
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
            const passwordInput = document.getElementById('reset-password-input');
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
