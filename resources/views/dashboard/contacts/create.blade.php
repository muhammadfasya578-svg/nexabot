@extends('dashboard.layout')

@section('title', 'Tambah Kontak')
@section('page_title', 'Tambah Kontak Baru')

@section('content')
<div class="max-w-2xl">
    <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm animate-fadeIn">
        
        <form action="{{ route('dashboard.contacts.store') }}" method="POST" class="space-y-6">
            @csrf

            {{-- Name --}}
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Nama</label>
                <input type="text" name="name" placeholder="Nama Kontak" 
                       class="w-full px-4 py-2.5 border border-slate-200 rounded-lg text-sm focus:outline-none focus:border-emerald-500 @error('name') border-red-500 @enderror"
                       value="{{ old('name') }}" required>
                @error('name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Phone Number --}}
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Nomor Telepon</label>
                <input type="tel" name="phone_number" placeholder="62812345678" 
                       class="w-full px-4 py-2.5 border border-slate-200 rounded-lg text-sm focus:outline-none focus:border-emerald-500 @error('phone_number') border-red-500 @enderror"
                       value="{{ old('phone_number') }}" required>
                @error('phone_number')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Device --}}
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Perangkat WhatsApp</label>
                <select name="device_id" class="w-full px-4 py-2.5 border border-slate-200 rounded-lg text-sm focus:outline-none focus:border-emerald-500 @error('device_id') border-red-500 @enderror" required>
                    <option value="">Pilih Perangkat</option>
                    @forelse($devices as $device)
                        <option value="{{ $device->id }}" {{ old('device_id') == $device->id ? 'selected' : '' }}>
                            {{ $device->profile_name ?? $device->phone_number }}
                        </option>
                    @empty
                        <option value="">Tidak ada perangkat yang terhubung</option>
                    @endforelse
                </select>
                @error('device_id')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tags --}}
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Tag (Opsional)</label>
                <div class="space-y-2">
                    @forelse($tags as $tag)
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="tags[]" value="{{ $tag->id }}" 
                                   class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                   {{ in_array($tag->id, old('tags', [])) ? 'checked' : '' }}>
                            <span class="text-sm text-slate-700">{{ $tag->name }}</span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">Tidak ada tag yang tersedia</p>
                    @endforelse
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex gap-3 pt-6 border-t border-slate-100">
                <a href="{{ route('dashboard.contacts') }}" class="px-4 py-2.5 border border-slate-200 text-slate-700 font-bold text-sm rounded-lg hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 text-white font-bold text-sm rounded-lg hover:bg-emerald-700 transition">
                    Simpan Kontak
                </button>
            </div>
        </form>

    </div>
</div>

<script>
    lucide.createIcons();
</script>
@endsection
