@extends('dashboard.layout')

@section('title', $contact->name)
@section('page_title', $contact->name)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 animate-fadeIn">
    
    {{-- Left Column: Contact Info --}}
    <div class="lg:col-span-2 space-y-6">
        {{-- Contact Header Card --}}
        <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
            <div class="flex items-start gap-4">
                <div class="h-16 w-16 rounded-full overflow-hidden shrink-0">
                    @if($contact->profile_picture)
                        <img src="{{ $contact->profile_picture }}" class="h-full w-full object-cover">
                    @else
                        <div class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold text-2xl">
                            {{ substr($contact->name ?? 'C', 0, 1) }}
                        </div>
                    @endif
                </div>

                <div class="flex-1">
                    <h2 class="text-2xl font-extrabold text-slate-900">{{ $contact->name }}</h2>
                    <a href="https://wa.me/{{ str_replace(['+', '-', ' ', '@s.whatsapp.net', '@lid'], '', $contact->clean_phone) }}" target="_blank" class="text-sm text-emerald-600 hover:text-emerald-700 font-semibold">
                        {{ $contact->display_phone }}
                    </a>

                    <div class="mt-3 flex items-center gap-2">
                        <a href="{{ route('dashboard.inbox', ['contact' => $contact->id]) }}" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg font-bold text-xs hover:bg-emerald-700 transition inline-flex items-center gap-1">
                            <i data-lucide="message-circle" class="w-3 h-3"></i>
                            Chat
                        </a>
                        <a href="{{ route('dashboard.contacts.edit', $contact) }}" class="px-3 py-1.5 bg-slate-100 text-slate-700 rounded-lg font-bold text-xs hover:bg-slate-200 transition inline-flex items-center gap-1">
                            <i data-lucide="edit" class="w-3 h-3"></i>
                            Edit
                        </a>
                        <form action="{{ route('dashboard.contacts.reset-ai', $contact) }}" method="POST" onsubmit="return confirm('Reset memori AI untuk kontak ini?')">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg font-bold text-xs transition inline-flex items-center gap-1">
                                <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                Reset AI
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Stats --}}
            <div class="grid grid-cols-2 gap-4 mt-6 pt-6 border-t border-slate-100">
                <div>
                    <p class="text-xs text-slate-500 font-bold uppercase">Total Pesan</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $messageCount }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500 font-bold uppercase">Percakapan</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $conversationCount }}</p>
                </div>
                <div class="col-span-2">
                    <p class="text-xs text-slate-500 font-bold uppercase">Interaksi Terakhir</p>
                    <p class="text-sm font-bold text-slate-900 mt-1">{{ $contact->last_interaction?->format('d M Y, H:i') ?? 'Belum pernah' }}</p>
                </div>
            </div>
        </div>

        {{-- Tags --}}
        @if($contact->tags->count() > 0)
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <h3 class="font-bold text-slate-900 mb-3">Tag</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($contact->tags as $tag)
                        <span class="px-3 py-1.5 text-sm rounded-lg" style="background-color: {{ $tag->color }}20; color: {{ $tag->color }}">
                            {{ $tag->name }}
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Recent Messages --}}
        @if($recentMessages->count() > 0)
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <h3 class="font-bold text-slate-900 mb-4">Pesan Terakhir</h3>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    @foreach($recentMessages as $message)
                        <div class="pb-3 border-b border-slate-100 last:border-0">
                            <div class="flex items-start justify-between mb-1">
                                <span class="text-xs font-bold text-slate-600">
                                    {{ $message->isOutbound() ? 'Terkirim' : 'Diterima' }}
                                </span>
                                <span class="text-xs text-slate-400">{{ $message->created_at->format('H:i') }}</span>
                            </div>
                            <p class="text-sm text-slate-700">{{ $message->message_text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>

    {{-- Right Column: Notes --}}
    <div class="space-y-6">
        {{-- Add Note --}}
        <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
            <h3 class="font-bold text-slate-900 mb-3">Tambah Catatan</h3>
            <form action="{{ route('dashboard.contacts.add-note', $contact) }}" method="POST" class="space-y-3">
                @csrf
                <select name="note_type" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-emerald-500">
                    <option value="general">Catatan Umum</option>
                    <option value="sales">Catatan Penjualan</option>
                    <option value="support">Catatan Dukungan</option>
                    <option value="internal">Catatan Internal</option>
                </select>
                <textarea name="content" placeholder="Tulis catatan..." rows="4" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-emerald-500 placeholder-slate-400" required></textarea>
                <button type="submit" class="w-full px-3 py-2 bg-emerald-600 text-white font-bold text-xs rounded-lg hover:bg-emerald-700 transition">
                    Simpan Catatan
                </button>
            </form>
        </div>

        {{-- Notes List --}}
        @if($contact->notes->count() > 0)
            <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                <h3 class="font-bold text-slate-900 mb-3">Catatan</h3>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    @foreach($contact->notes as $note)
                        <div class="pb-3 border-b border-slate-100 last:border-0">
                            <div class="flex items-start justify-between mb-1">
                                <span class="text-xs font-bold px-1.5 py-0.5 rounded-full {{ $note->getNoteTypeBadgeColor() }}">
                                    {{ $note->getNoteTypeLabel() }}
                                </span>
                                <span class="text-xs text-slate-400">{{ $note->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-sm text-slate-700 mt-2">{{ $note->content }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>

</div>

<script>
    lucide.createIcons();
</script>
@endsection
