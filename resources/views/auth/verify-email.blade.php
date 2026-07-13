<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Verifikasi Email — NexaBot AI</title>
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
            max-width: 500px;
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
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success bg-opacity-10 mb-3" style="width: 60px; height: 60px;">
                <i data-lucide="mail" class="text-success" style="width: 30px; height: 30px;"></i>
            </div>
            <h1 class="fs-4 fw-bold text-dark mb-1">Verifikasi Email Anda</h1>
            <p class="text-muted small mb-0">Sebelum melanjutkan, silakan verifikasi alamat email Anda terlebih dahulu</p>
        </div>

        <div class="p-4 text-center">
            @if (session('success'))
                <div class="alert alert-success border-0 d-flex align-items-center gap-2 mb-4 text-start" style="border-radius: 12px; font-size: 13px;">
                    <i data-lucide="check-circle" class="shrink-0" style="width: 18px; height: 18px;"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            <p class="text-muted small mb-4" style="line-height: 1.6;">
                Kami telah mengirimkan email berisi tautan verifikasi ke alamat email Anda. Jika Anda tidak menerima email tersebut, klik tombol di bawah ini untuk mengirim ulang.
            </p>

            <form action="{{ route('verification.send') }}" method="POST" onsubmit="showLoading(this)">
                @csrf
                <button type="submit" class="btn btn-primary-green w-100 d-flex align-items-center justify-content-center gap-2 mb-3">
                    <span class="btn-text">Kirim Ulang Email Verifikasi</span>
                    <span class="loading-spinner"></span>
                </button>
            </form>

            <form action="{{ route('logout') }}" method="POST" class="mt-2">
                @csrf
                <button type="submit" class="btn btn-link text-muted text-decoration-none small fw-bold">
                    <i data-lucide="log-out" class="me-1" style="width: 14px; height: 14px; display: inline-block; vertical-align: -2px;"></i> Keluar Akun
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
    </script>
</body>

</html>
