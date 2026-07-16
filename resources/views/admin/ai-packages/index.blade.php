@extends('layouts.admin')

@section('title', 'AI Subscription Packages')

@section('content')
<div class="container-fluid py-4">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">AI Subscription Packages</h1>
            <p class="text-muted dark:text-slate-400 mb-0">Kelola paket kecerdasan buatan terpisah, harga, batasan Vision, dan status Coming Soon.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.ai-packages.create') }}" class="btn btn-emerald d-flex align-items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Tambah Paket AI Baru
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-emerald alert-dismissible fade show mb-4" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Stats Row --}}
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-purple-500/10 text-purple-600 rounded-xl">
                        <i data-lucide="sparkles" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <span class="text-xs text-muted dark:text-slate-400 font-bold uppercase tracking-wider block">Total Paket AI</span>
                        <h3 class="h4 mb-0 font-extrabold text-slate-800 dark:text-slate-100">{{ $stats['total_plans'] }}</h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-emerald-500/10 text-emerald-500 rounded-xl">
                        <i data-lucide="check-circle" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <span class="text-xs text-muted dark:text-slate-400 font-bold uppercase tracking-wider block">Paket Aktif</span>
                        <h3 class="h4 mb-0 font-extrabold text-slate-800 dark:text-slate-100">{{ $stats['active_plans'] }}</h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-indigo-500/10 text-indigo-500 rounded-xl">
                        <i data-lucide="users" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <span class="text-xs text-muted dark:text-slate-400 font-bold uppercase tracking-wider block">Subscriber AI Aktif</span>
                        <h3 class="h4 mb-0 font-extrabold text-slate-800 dark:text-slate-100">{{ $stats['total_subscriptions'] }}</h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm dark:bg-slate-800 rounded-xl p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-purple-500/10 text-purple-650 rounded-xl">
                        <i data-lucide="dollar-sign" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <span class="text-xs text-muted dark:text-slate-400 font-bold uppercase tracking-wider block">Total Omset AI</span>
                        <h3 class="h4 mb-0 font-extrabold text-slate-800 dark:text-slate-100">Rp{{ number_format($stats['total_revenue'], 0, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Plans Grid / Cards --}}
    <div class="row g-4">
        @forelse($plans as $plan)
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm dark:bg-slate-800 rounded-xl overflow-hidden position-relative">
                <div class="card-body p-4">
                    {{-- Status Badge --}}
                    <div class="position-absolute top-0 end-0 mt-4 me-4">
                        @if($plan->status === 'coming_soon')
                            <span class="badge bg-amber-500/10 text-amber-500 rounded-pill px-3 py-1.5 font-bold text-xs uppercase">Coming Soon</span>
                        @elseif($plan->status === 'active')
                            <span class="badge bg-emerald-500/10 text-emerald-500 rounded-pill px-3 py-1.5 font-bold text-xs uppercase">Active</span>
                        @else
                            <span class="badge bg-slate-500/10 text-slate-500 rounded-pill px-3 py-1.5 font-bold text-xs uppercase">Inactive</span>
                        @endif
                    </div>

                    {{-- Plan Name & Description --}}
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="p-3 bg-purple-500/10 text-purple-600 rounded-xl">
                            <i data-lucide="sparkles" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="h5 mb-0 font-extrabold text-slate-800 dark:text-slate-100">{{ $plan->name }}</h3>
                            <span class="text-xs text-muted dark:text-slate-400 uppercase font-bold tracking-wider">{{ $plan->slug }}</span>
                        </div>
                    </div>

                    <p class="text-sm text-slate-500 dark:text-slate-400 mb-4 line-clamp-2">{{ $plan->description ?? 'Tidak ada deskripsi.' }}</p>

                    {{-- Price Tag --}}
                    <div class="mb-4">
                        <span class="h2 font-black text-slate-800 dark:text-slate-100">Rp{{ number_format($plan->price, 0, ',', '.') }}</span>
                        <span class="text-muted dark:text-slate-400 text-sm">/ 30 Hari</span>
                    </div>

                    <hr class="border-slate-100 dark:border-slate-700 my-4">

                    {{-- Limits list --}}
                    <h4 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-3">Spesifikasi AI</h4>
                    <ul class="list-unstyled space-y-2 mb-4 text-sm text-slate-600 dark:text-slate-300">
                        <li class="d-flex justify-content-between py-1">
                            <span>Vision AI Limit</span>
                            <strong class="text-slate-800 dark:text-slate-200">
                                @if($plan->hasUnlimitedVision())
                                    Unlimited
                                @elseif($plan->vision_limit === 0)
                                    Tidak didukung
                                @else
                                    {{ $plan->vision_limit }} request
                                @endif
                            </strong>
                        </li>
                        <li class="d-flex justify-content-between py-1">
                            <span>Text AI Limit</span>
                            <strong class="text-slate-800 dark:text-slate-200">
                                @if($plan->text_limit === -1)
                                    Unlimited
                                @else
                                    {{ number_format($plan->text_limit, 0, ',', '.') }} request
                                @endif
                            </strong>
                        </li>
                        <li class="d-flex justify-content-between py-1">
                            <span>AI Chat & Reply Suggestions</span>
                            <strong class="text-slate-800 dark:text-slate-200">
                                {{ $plan->has_ai_reply_suggestions ? 'Ya' : 'Tidak' }}
                            </strong>
                        </li>
                        <li class="d-flex justify-content-between py-1">
                            <span>Knowledge Base AI</span>
                            <strong class="text-slate-800 dark:text-slate-200">
                                {{ $plan->has_knowledge_base ? 'Ya' : 'Tidak' }}
                            </strong>
                        </li>
                    </ul>

                    {{-- Actions --}}
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.ai-packages.edit', $plan) }}" class="btn btn-outline-slate dark:btn-outline-slate-700 w-50 font-bold py-2 rounded-xl d-flex align-items-center justify-content-center gap-1.5">
                            <i data-lucide="edit" class="w-4 h-4"></i> Edit
                        </a>

                        <form action="{{ route('admin.ai-packages.destroy', $plan) }}" method="POST" class="w-50" onsubmit="return confirm('Apakah Anda yakin ingin menghapus paket AI ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger w-100 font-bold py-2 rounded-xl d-flex align-items-center justify-content-center gap-1.5">
                                <i data-lucide="trash-2" class="w-4 h-4"></i> Hapus
                            </button>
                        </form>
                    </div>

                    {{-- Coming Soon Toggle --}}
                    <form action="{{ route('admin.ai-packages.toggle-coming-soon', $plan) }}" method="POST" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-xs w-100 btn-light text-purple-650 font-bold text-xs py-2 border rounded-xl">
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5 inline mr-1"></i>
                            Toggle Coming Soon / Active
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card border-0 shadow-sm dark:bg-slate-800 text-center py-5 rounded-xl">
                <div class="card-body">
                    <i data-lucide="inbox" class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3 mx-auto"></i>
                    <h3 class="h5 font-bold text-slate-700 dark:text-slate-300">Belum Ada Paket AI</h3>
                    <p class="text-muted dark:text-slate-500 mb-0">Klik tombol "Tambah Paket AI Baru" untuk membuat.</p>
                </div>
            </div>
        </div>
        @endforelse
    </div>
</div>
@endsection
