@extends('dashboard.layout')

@section('title', 'Edit Kontak')
@section('page_title', 'Edit ' . $contact->name)

@section('content')
<div class="max-w-2xl">
    <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm animate-fadeIn">
        
        <form action="{{ route('dashboard.contacts.update', $contact) }}" method="POST" class="space-y-6">
            @csrf

            {{-- Name --}}
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Nama</label>
                <input type="text" name="name" placeholder="Nama Kontak" 
                       class="w-full px-4 py-2.5 border border-slate-200 rounded-lg text-sm focus:outline-none focus:border-emerald-500 @error('name') border-red-500 @enderror"
                       value="{{ old('name', $contact->name) }}" required>
                @error('name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Phone Number --}}
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Nomor Telepon</label>
                <input type="tel" name="phone_number" placeholder="62812345678" 
                       class="w-full px-4 py-2.5 border border-slate-200 rounded-lg text-sm focus:outline-none focus:border-emerald-500 @error('phone_number') border-red-500 @enderror"
                       value="{{ old('phone_number', $contact->phone_number) }}" required>
                @error('phone_number')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tags --}}
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Tag</label>
                <div class="space-y-2">
                    @forelse($tags as $tag)
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="tags[]" value="{{ $tag->id }}" 
                                   class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                   {{ in_array($tag->id, $contactTags) ? 'checked' : '' }}>
                            <span class="text-sm text-slate-700">{{ $tag->name }}</span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">Tidak ada tag yang tersedia</p>
                    @endforelse
                </div>
            </div>

            {{-- Danger Zone --}}
            <div class="pt-6 border-t border-slate-100 space-y-3">
                <p class="text-sm font-bold text-slate-700">Aksi Lainnya</p>
                
                @if($contact->is_blocked)
                    <form action="{{ route('dashboard.contacts.unblock', $contact) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2 border border-orange-200 text-orange-600 font-bold text-sm rounded-lg hover:bg-orange-50 transition">
                            Lepas Blokir Kontak
                        </button>
                    </form>
                @else
                    <form action="{{ route('dashboard.contacts.block', $contact) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2 border border-orange-200 text-orange-600 font-bold text-sm rounded-lg hover:bg-orange-50 transition" onclick="return confirm('Blokir kontak ini?')">
                            Blokir Kontak
                        </button>
                    </form>
                @endif
            </div>

            {{-- Actions --}}
            <div class="flex gap-3 pt-6 border-t border-slate-100">
                <a href="{{ route('dashboard.contacts.show', $contact) }}" class="px-4 py-2.5 border border-slate-200 text-slate-700 font-bold text-sm rounded-lg hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 text-white font-bold text-sm rounded-lg hover:bg-emerald-700 transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>

    </div>
</div>

<script>
    lucide.createIcons();
</script>
@endsection
