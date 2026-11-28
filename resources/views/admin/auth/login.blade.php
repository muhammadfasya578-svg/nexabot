<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Portal Login — NexaBot AI</title>
    <meta name="robots" content="noindex,nofollow" />
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>

<body class="min-h-screen bg-[#f8fafc] text-slate-900 flex flex-col items-center justify-center p-6">
    <div class="w-full max-w-md space-y-6">
        {{-- Brand Header --}}
        <div class="flex flex-col items-center text-center space-y-3">
            <div class="inline-flex items-center gap-2.5">
                <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-10 w-auto object-contain" alt="NexaBot AI Logo" />
                <span class="text-lg font-extrabold tracking-tight text-slate-900">NexaBot <span class="text-emerald-600">Admin</span></span>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-[11px] font-bold uppercase tracking-wider">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                Portal Internal Administrator
            </span>
        </div>

        {{-- Login Card --}}
        <div class="bg-white border border-slate-200/80 rounded-3xl p-8 shadow-[0_20px_60px_rgba(15,23,42,0.06)] space-y-6">
            <div class="space-y-1">
                <h1 class="text-xl font-extrabold tracking-tight text-slate-900">Masuk Panel Admin</h1>
                <p class="text-xs text-slate-500 leading-relaxed">Hanya untuk administrator berwenang. Semua aktivitas login dicatat.</p>
            </div>

            @if(session('error'))
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label for="email" class="block text-xs font-bold text-slate-700">Email Admin</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                        placeholder="admin@nexabot.click" />
                </div>

                <div class="space-y-1.5">
                    <label for="password" class="block text-xs font-bold text-slate-700">Password</label>
                    <div class="relative">
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 pr-11 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            placeholder="••••••••" />
                        <button type="button" onclick="toggleAdminPassword()" aria-label="Tampilkan password"
                            class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                            <svg id="eye-icon" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer select-none">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                    Ingat sesi admin ini
                </label>

                <button type="submit"
                    class="w-full rounded-xl bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 px-4 py-3 text-sm font-bold text-white shadow-sm shadow-emerald-600/20 transition cursor-pointer">
                    Masuk ke Panel Admin
                </button>
            </form>
        </div>

        <p class="text-center text-[11px] text-slate-400 font-medium">
            &copy; {{ date('Y') }} NexaBot AI &bull; Sesi Terpisah &amp; Terenkripsi
        </p>
    </div>

    <script>
        function toggleAdminPassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>

</html>
