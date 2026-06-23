<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Pilih Workspace — NexaBot AI</title>
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8 bg-slate-50 relative overflow-hidden">
    {{-- Decorative Background Glows --}}
    <div class="absolute top-0 left-0 w-96 h-96 bg-green-200/30 rounded-full blur-3xl -translate-x-1/2 -translate-y-1/2"></div>
    <div class="absolute bottom-0 right-0 w-96 h-96 bg-emerald-200/20 rounded-full blur-3xl translate-x-1/2 translate-y-1/2"></div>

    <div class="w-full max-w-md relative z-10 animate-fadeIn">
        {{-- Card Container --}}
        <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_20px_50px_-12px_rgba(15,23,42,0.08)] overflow-hidden">
            
            {{-- Header/Banner --}}
            <div class="p-8 text-center border-b border-slate-50 bg-slate-50/50">
                <div class="inline-flex items-center gap-2 mb-4 hover:opacity-90 transition">
                    <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-10 w-auto object-contain" alt="NexaBot AI Logo" />
                    <span class="font-bold text-lg text-slate-900">NexaBot <span class="text-green-600">AI</span></span>
                </div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                    Pilih Workspace Anda
                </h1>
                <p class="text-xs text-slate-400 mt-1.5 font-medium">
                    Silakan pilih ruang kerja yang ingin Anda kelola hari ini
                </p>
            </div>

            {{-- Body --}}
            <div class="p-8">
                <form action="{{ route('workspace.select.submit') }}" method="POST" class="space-y-4">
                    @csrf
                    
                    <div class="space-y-3 max-h-[300px] overflow-y-auto pr-1">
                        {{-- Personal Account Workspace --}}
                        @if($ownedWorkspace)
                            <label class="relative flex items-center gap-4 p-4 border border-slate-200 rounded-2xl cursor-pointer hover:bg-slate-50 hover:border-slate-300 transition-all duration-200 group">
                                <input type="radio" name="workspace_id" value="{{ $ownedWorkspace->id }}" checked
                                    class="w-4 h-4 text-green-600 border-slate-300 focus:ring-green-500" />
                                <div class="flex-1">
                                    <span class="block text-sm font-bold text-slate-800">Akun Pribadi</span>
                                    <span class="block text-[11px] text-slate-400 font-medium">Workspace pribadi Anda</span>
                                </div>
                                <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 group-hover:bg-green-50 group-hover:text-green-600 transition-colors">
                                    <i data-lucide="user" class="w-4 h-4"></i>
                                </div>
                            </label>
                        @endif

                        {{-- Invited Team Workspaces --}}
                        @foreach($teamWorkspaces as $tw)
                            @php
                                $memberRecord = \App\Models\WorkspaceMember::where('workspace_id', $tw->id)
                                    ->where('email', Auth::user()->email)
                                    ->first();
                            @endphp
                            <label class="relative flex items-center gap-4 p-4 border border-slate-200 rounded-2xl cursor-pointer hover:bg-slate-50 hover:border-slate-300 transition-all duration-200 group">
                                <input type="radio" name="workspace_id" value="{{ $tw->id }}"
                                    class="w-4 h-4 text-green-600 border-slate-300 focus:ring-green-500" />
                                <div class="flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="block text-sm font-bold text-slate-800">{{ $tw->name }}</span>
                                        @if($memberRecord)
                                            <span class="inline-flex items-center px-1.5 py-0.5 bg-blue-50 text-blue-700 border border-blue-100 rounded-md text-[9px] font-extrabold uppercase tracking-wider">
                                                {{ $memberRecord->role ?? 'Tim' }}
                                            </span>
                                        @endif
                                    </div>
                                    <span class="block text-[11px] text-slate-400 font-medium">Workspace Tim (Owner: {{ $tw->owner->name }})</span>
                                </div>
                                <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 group-hover:bg-green-50 group-hover:text-green-600 transition-colors">
                                    <i data-lucide="briefcase" class="w-4 h-4"></i>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <button type="submit"
                        class="w-full mt-4 flex items-center justify-center gap-2 px-6 py-3.5 bg-green-600 hover:bg-green-700 active:scale-[0.98] font-bold text-sm text-white rounded-2xl shadow-md hover:shadow-lg transition-all duration-200">
                        Masuk ke Workspace
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>

            {{-- Footer --}}
            <div class="px-8 py-4 bg-slate-50/50 border-t border-slate-50 text-center text-xs font-semibold text-slate-500">
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="text-red-500 hover:underline">Keluar dari Akun</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide Icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
</body>

</html>
