@extends('layouts.admin')

@section('title', 'Subscription Plans')

@section('content')
<div class="container-fluid py-4">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-slate-800 dark:text-slate-100 font-extrabold">Subscription Plans</h1>
            <p class="text-muted dark:text-slate-400 mb-0">Kelola paket langganan dan batasan sumber daya client NexaBot.</p>
        </div>
        @can('subscription.create')
        <a href="{{ route('admin.plans.create') }}" class="btn btn-emerald d-flex align-items-center gap-2">
            <i data-lucide="plus" class="w-4 h-4"></i>
            Tambah Paket Baru
        </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="alert alert-emerald alert-dismissible fade show mb-4" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Plans Grid / Cards --}}
    <div class="row g-4">
        @forelse($plans as $plan)
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm dark:bg-slate-800 rounded-xl overflow-hidden position-relative">
                <div class="card-body p-4">
                    {{-- Status Badge --}}
                    <div class="position-absolute top-0 end-0 mt-4 me-4">
                        <span class="badge {{ $plan->status === 'active' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-rose-500/10 text-rose-500' }} rounded-pill px-3 py-1.5 font-bold text-xs uppercase">
                            {{ $plan->status }}
                        </span>
                    </div>

                    {{-- Plan Name & Description --}}
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="p-3 bg-emerald-500/10 text-emerald-500 rounded-xl">
                            <i data-lucide="package" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="h5 mb-0 font-extrabold text-slate-800 dark:text-slate-100">{{ $plan->name }}</h3>
                            <span class="text-xs text-muted dark:text-slate-400 uppercase font-bold tracking-wider">{{ $plan->billing_cycle }}</span>
                        </div>
                    </div>

                    <p class="text-sm text-slate-500 dark:text-slate-400 mb-4 line-clamp-2">{{ $plan->description ?? 'Tidak ada deskripsi.' }}</p>

                    {{-- Price Tag --}}
                    <div class="mb-4">
                        <span class="h2 font-black text-slate-800 dark:text-slate-100">Rp{{ number_format($plan->price, 0, ',', '.') }}</span>
                        <span class="text-muted dark:text-slate-400 text-sm">/ {{ $plan->billing_cycle === 'monthly' ? 'bulan' : 'tahun' }}</span>
                    </div>

                    <hr class="border-slate-100 dark:border-slate-700 my-4">

                    {{-- Limits list --}}
                    <h4 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-3">Batasan Fitur</h4>
                    <ul class="list-unstyled space-y-2 mb-4 text-sm text-slate-600 dark:text-slate-300">
                        <li class="d-flex justify-content-between py-1">
                            <span>WhatsApp Devices</span>
                            <strong class="text-slate-800 dark:text-slate-200">{{ $plan->max_whatsapp_device }} JID</strong>
                        </li>
                        <li class="d-flex justify-content-between py-1">
                            <span>Users</span>
                            <strong class="text-slate-800 dark:text-slate-200">{{ $plan->max_user }} Admin</strong>
                        </li>
                        <li class="d-flex justify-content-between py-1">
                            <span>AI Requests</span>
                            <strong class="text-slate-800 dark:text-slate-200">{{ number_format($plan->max_ai_request, 0, ',', '.') }} token</strong>
                        </li>
                        <li class="d-flex justify-content-between py-1">
                            <span>Knowledge Base</span>
                            <strong class="text-slate-800 dark:text-slate-200">{{ $plan->max_knowledge_base }} KB</strong>
                        </li>
                        <li class="d-flex justify-content-between py-1">
                            <span>Storage</span>
                            <strong class="text-slate-800 dark:text-slate-200">{{ $plan->max_storage }} MB</strong>
                        </li>
                    </ul>

                    {{-- Actions --}}
                    <div class="d-flex gap-2">
                        @can('subscription.edit')
                        <a href="{{ route('admin.plans.edit', $plan) }}" class="btn btn-outline-slate dark:btn-outline-slate-700 w-50 font-bold py-2 rounded-xl d-flex align-items-center justify-content-center gap-1.5">
                            <i data-lucide="edit" class="w-4 h-4"></i> Edit
                        </a>
                        @endcan

                        @can('subscription.delete')
                        <form action="{{ route('admin.plans.destroy', $plan) }}" method="POST" class="w-50" onsubmit="return confirm('Apakah Anda yakin ingin menghapus paket ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger w-100 font-bold py-2 rounded-xl d-flex align-items-center justify-content-center gap-1.5">
                                <i data-lucide="trash-2" class="w-4 h-4"></i> Hapus
                            </button>
                        </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12">
            <div class="card border-0 shadow-sm dark:bg-slate-800 text-center py-5 rounded-xl">
                <div class="card-body">
                    <i data-lucide="inbox" class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3 mx-auto"></i>
                    <h3 class="h5 font-bold text-slate-700 dark:text-slate-300">Belum Ada Paket</h3>
                    <p class="text-muted dark:text-slate-500 mb-0">Klik tombol "Tambah Paket Baru" untuk membuat.</p>
                </div>
            </div>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <div class="mt-4">
        {{ $plans->links() }}
    </div>
</div>
@endsection
