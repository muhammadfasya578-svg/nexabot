@extends('dashboard.layout')

@section('title', 'Contacts')
@section('page_title', 'Contacts')

@section('content')
<div class="space-y-6 animate-fadeIn">
    
    {{-- Header with Actions --}}
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-2xl font-extrabold text-slate-900">Manajemen Kontak</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $stats['total'] }} kontak terdaftar</p>
        </div>
        <a href="{{ route('dashboard.contacts.create') }}" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-sm transition flex items-center gap-2">
            <i data-lucide="plus" class="w-4 h-4"></i>
            Tambah Kontak
        </a>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-slate-100 rounded-2xl p-4 shadow-sm">
            <div class="text-xs text-slate-500 font-bold uppercase mb-1">Total Kontak</div>
            <div class="text-2xl font-extrabold text-slate-900">{{ $stats['total'] }}</div>
        </div>
        <div class="bg-white border border-slate-100 rounded-2xl p-4 shadow-sm">
            <div class="text-xs text-slate-500 font-bold uppercase mb-1">Aktif (30 Hari)</div>
            <div class="text-2xl font-extrabold text-emerald-600">{{ $stats['active'] }}</div>
        </div>
        <div class="bg-white border border-slate-100 rounded-2xl p-4 shadow-sm">
            <div class="text-xs text-slate-500 font-bold uppercase mb-1">Diblokir</div>
            <div class="text-2xl font-extrabold text-red-600">{{ $stats['blocked'] }}</div>
        </div>
    </div>

    {{-- Search & Filter --}}
    <div class="bg-white border border-slate-100 rounded-2xl p-4 shadow-sm flex flex-col md:flex-row gap-3">
        <form method="GET" class="flex-1 flex gap-2">
            <input type="text" name="search" placeholder="Cari kontak..." value="{{ $search }}"
                   class="flex-1 px-4 py-2 rounded-lg border border-slate-200 text-sm placeholder-slate-400 focus:outline-none focus:border-emerald-500">
            <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg font-bold text-sm hover:bg-emerald-700 transition">
                Cari
            </button>
        </form>

        {{-- Tag Filter --}}
        <select onchange="window.location.href='{{ route('dashboard.contacts') }}?tag=' + this.value" class="px-4 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:border-emerald-500">
            <option value="">Semua Tag</option>
            @foreach($tags as $tag)
                <option value="{{ $tag->id }}" {{ $tagId == $tag->id ? 'selected' : '' }}>
                    {{ $tag->name }}
                </option>
            @endforeach
        </select>
    </div>

    {{-- Contacts Table --}}
    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-slate-50/70 border-b border-slate-100">
                    <tr class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                        <th class="pl-6 pr-4 py-3.5 text-left whitespace-nowrap">Kontak</th>
                        <th class="px-4 py-3.5 text-left whitespace-nowrap">Telepon</th>
                        <th class="px-4 py-3.5 text-left whitespace-nowrap">Tag</th>
                        <th class="px-4 py-3.5 text-left whitespace-nowrap">Pesan</th>
                        <th class="px-4 py-3.5 text-left whitespace-nowrap">Interaksi Terakhir</th>
                        <th class="pl-4 pr-6 py-3.5 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($contacts as $contact)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="pl-6 pr-4 py-3.5 align-middle whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 rounded-full overflow-hidden shrink-0">
                                        @if($contact->profile_picture)
                                            <img src="{{ $contact->profile_picture }}" class="h-full w-full object-cover">
                                        @else
                                            <div class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold text-xs">
                                                {{ substr($contact->name ?? 'C', 0, 1) }}
                                            </div>
                                        @endif
                                    </div>
                                    <a href="{{ route('dashboard.contacts.show', $contact) }}" class="font-bold text-slate-900 hover:text-emerald-600 whitespace-nowrap">
                                        {{ $contact->name }}
                                    </a>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 align-middle text-slate-600 whitespace-nowrap">
                                <a href="https://wa.me/{{ str_replace(['+', '-', ' ', '@s.whatsapp.net', '@lid'], '', $contact->clean_phone) }}" target="_blank" class="hover:text-emerald-600 font-medium tabular-nums whitespace-nowrap">
                                    {{ $contact->display_phone }}
                                </a>
                            </td>
                            <td class="px-4 py-3.5 align-middle whitespace-nowrap">
                                @if($contact->tags->count() > 0)
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($contact->tags->take(2) as $tag)
                                            <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full whitespace-nowrap" style="background-color: {{ $tag->color }}20; color: {{ $tag->color }}">
                                                {{ $tag->name }}
                                            </span>
                                        @endforeach
                                        @if($contact->tags->count() > 2)
                                            <span class="text-xs text-slate-500">+{{ $contact->tags->count() - 2 }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-middle font-bold text-slate-900 tabular-nums whitespace-nowrap">
                                {{ $contact->total_messages }}
                            </td>
                            <td class="px-4 py-3.5 align-middle text-slate-600 whitespace-nowrap">
                                {{ $contact->last_interaction?->diffForHumans() ?? 'Belum pernah' }}
                            </td>
                            <td class="pl-4 pr-6 py-3.5 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <a href="{{ route('dashboard.contacts.show', $contact) }}" class="p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition" title="Lihat">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                    <a href="{{ route('dashboard.contacts.edit', $contact) }}" class="p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition" title="Edit">
                                        <i data-lucide="edit" class="w-4 h-4"></i>
                                    </a>
                                    <form action="{{ route('dashboard.contacts.reset-ai', $contact) }}" method="POST" class="inline" onsubmit="return confirm('Reset memori AI untuk kontak ini?')">
                                        @csrf
                                        <button type="submit" class="p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition" title="Reset AI">
                                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('dashboard.contacts.delete', $contact) }}" method="POST" class="inline" onsubmit="return confirm('Hapus kontak ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition" title="Hapus">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <i data-lucide="users" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
                                <p class="text-slate-500">Tidak ada kontak</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="px-6 py-4 border-t border-slate-100">
            {{ $contacts->links('pagination::tailwind') }}
        </div>
    </div>

</div>

<script>
    lucide.createIcons();
</script>
@endsection
