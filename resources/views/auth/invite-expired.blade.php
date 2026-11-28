@extends('dashboard.layout')

@section('title', 'Undangan Kedaluwarsa')

@section('content')
<div class="min-h-[60vh] flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white border border-slate-200 rounded-2xl p-6 text-center space-y-4">
        <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center mx-auto">
            <svg class="w-6 h-6" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>

        <h1 class="text-xl font-extrabold text-slate-900">Tautan Undangan Kedaluwarsa</h1>
        <p class="text-sm text-slate-600 leading-relaxed">
            Maaf, tautan undangan untuk bergabung ke workspace <strong>{{ $workspace->name ?? 'Tim' }}</strong> sudah melewati batas waktu 7 hari.
        </p>

        @if(auth()->check() && (int) (session('original_user_id') ?? auth()->id()) === (int) ($workspace->owner_id ?? 0))
            <form action="{{ route('dashboard.team.resend', $member->id) }}" method="POST" class="pt-2">
                @csrf
                <button type="submit"
                        class="w-full px-5 py-3 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs rounded-xl transition">
                    Kirim Ulang Undangan
                </button>
            </form>
        @else
            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600">
                Silakan hubungi pemilik workspace untuk menekan tombol <strong>Kirim Ulang</strong> pada menu Anggota Tim.
            </div>
            <a href="{{ route('login') }}"
               class="inline-flex items-center justify-center w-full px-5 py-3 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs rounded-xl transition">
                Kembali ke Halaman Login
            </a>
        @endif
    </div>
</div>
@endsection
