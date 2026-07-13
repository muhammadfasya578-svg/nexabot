<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Lupa Password — NexaBot AI</title>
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
            <h1 class="fs-5 fw-bold text-dark mb-1">Lupa Password</h1>
            <p class="text-muted small mb-0">Masukkan email Anda untuk menerima tautan reset password</p>
        </div>

        <div class="p-4">
            @if (session('success'))
                <div class="alert alert-success border-0 d-flex align-items-center gap-2 mb-4" style="border-radius: 12px; font-size: 13px;">
                    <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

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

            <form action="{{ route('password.email') }}" method="POST" onsubmit="showLoading(this)">
                @csrf
                <div class="mb-4">
                    <label class="form-label-custom">Alamat Email</label>
                    <input type="email" name="email" class="form-control form-control-custom" placeholder="nama@perusahaan.com" required value="{{ old('email') }}" />
                </div>
                <button type="submit" class="btn btn-primary-green w-100 d-flex align-items-center justify-content-center gap-2 mb-3">
                    <span class="btn-text">Kirim Tautan Reset</span>
                    <span class="loading-spinner"></span>
                </button>
            </form>
        </div>

        <div class="card-footer bg-light/50 border-top text-center py-3" style="font-size: 12px;">
            <a href="{{ route('login') }}" class="text-muted text-decoration-none hover:text-success fw-bold"> Kembali ke Login</a>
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
    </script>
</body>

</html>
