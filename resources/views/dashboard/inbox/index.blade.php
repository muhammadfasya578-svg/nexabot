@extends('dashboard.layout')

@section('title', 'Inbox')
@section('page_title', 'Inbox')

@section('content')
<style>
    /* Desktop layout constraints */
    html body main.flex-1.overflow-y-auto {
        overflow: hidden !important;
        height: calc(100vh - 5rem) !important; /* h-20 header is 5rem */
        min-height: 0 !important;
        padding-bottom: 1.5rem !important; /* balanced space at bottom */
    }

    /* Mobile responsive chat constraints */
    @media (max-width: 1023px) {
        html body main.flex-1.overflow-y-auto {
            height: auto !important;
            overflow: visible !important;
            padding: 1rem !important;
        }
        /* Make the chat card itself fit the viewport height on mobile */
        html body main.flex-1.overflow-y-auto > div.grid > div {
            height: calc(100vh - 11rem) !important;
            min-height: 450px !important;
        }
    }
</style>
<div class="grid grid-cols-1 lg:grid-cols-4 gap-6 h-full min-h-0">
    
    {{-- Left Sidebar: Conversations List --}}
    <div class="{{ isset($activeConversation) ? 'hidden lg:flex' : 'flex' }} lg:col-span-1 bg-white rounded-2xl border border-slate-100 flex flex-col shadow-sm h-full min-h-0">
        {{-- Header with Search --}}
        <div class="p-4 border-b border-slate-100 space-y-3">
            <div class="flex items-center gap-2">
                <input type="text" placeholder="Cari percakapan..." 
                       class="flex-1 px-3 py-2 rounded-lg border border-slate-200 text-sm placeholder-slate-400 focus:outline-none focus:border-emerald-500">
                <button class="p-2 hover:bg-slate-50 rounded-lg transition">
                    <i data-lucide="search" class="w-4 h-4 text-slate-500"></i>
                </button>
            </div>

            {{-- Filter Dropdown --}}
            <select class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-emerald-500">
                <option value="all">Semua</option>
                <option value="unread" {{ $filter === 'unread' ? 'selected' : '' }}>Belum Dibaca</option>
                <option value="today">Hari Ini</option>
                <option value="archived">Diarsipkan</option>
            </select>
        </div>

        {{-- Conversations List --}}
        <div class="flex-1 overflow-y-auto">
            @forelse($conversations as $conversation)
                <a href="{{ route('dashboard.inbox.show', $conversation) }}" 
                   class="px-4 py-3 border-b border-slate-50 hover:bg-slate-50 transition flex items-start gap-3 group">
                    {{-- Avatar --}}
                    <div class="relative h-10 w-10 rounded-full shrink-0 overflow-hidden">
                        @if($conversation->contact->profile_picture)
                            <img src="{{ $conversation->contact->profile_picture }}" 
                                 class="h-full w-full object-cover" alt="{{ $conversation->contact->name }}">
                        @else
                            <div class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold text-sm">
                                {{ substr($conversation->contact->name ?? 'C', 0, 1) }}
                            </div>
                        @endif
                        @if($conversation->unread_count > 0)
                            <span class="absolute top-0 right-0 w-2.5 h-2.5 bg-emerald-500 rounded-full border border-white"></span>
                        @endif
                    </div>

                    {{-- Content --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="font-bold text-sm text-slate-900 truncate">{{ $conversation->contact->name }}</h4>
                            <span class="text-xs text-slate-400 shrink-0">{{ $conversation->last_message_at?->diffForHumans() ?? '-' }}</span>
                        </div>
                        <p class="text-xs text-slate-500 truncate">{{ $conversation->contact->phone_number }}</p>
                        <p class="text-xs text-slate-600 truncate mt-1">{{ Str::limit($conversation->last_message, 50) ?? 'Tidak ada pesan' }}</p>
                    </div>

                    {{-- Unread Badge --}}
                    @if($conversation->unread_count > 0)
                        <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-full">
                            {{ $conversation->unread_count }}
                        </span>
                    @endif
                </a>
            @empty
                <div class="p-6 text-center">
                    <i data-lucide="inbox" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
                    <p class="text-sm text-slate-500">Tidak ada percakapan</p>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        <div class="p-4 border-t border-slate-100">
            {{ $conversations->links('pagination::tailwind') }}
        </div>
    </div>

    {{-- Center: Message Thread --}}
    @isset($activeConversation)
        <div class="col-span-1 lg:col-span-2 bg-white rounded-2xl border border-slate-100 flex flex-col shadow-sm h-full min-h-0">
            {{-- Header --}}
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <a href="{{ route('dashboard.inbox') }}" class="lg:hidden p-2 hover:bg-slate-50 rounded-lg mr-1 transition text-slate-500 shrink-0">
                        <i data-lucide="arrow-left" class="w-5 h-5"></i>
                    </a>
                    <div class="h-10 w-10 rounded-full overflow-hidden">
                        @if($activeConversation->contact->profile_picture)
                            <img src="{{ $activeConversation->contact->profile_picture }}" 
                                 class="h-full w-full object-cover" alt="{{ $activeConversation->contact->name }}">
                        @else
                            <div class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold">
                                {{ substr($activeConversation->contact->name ?? 'C', 0, 1) }}
                            </div>
                        @endif
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900">{{ $activeConversation->contact->name }}</h3>
                        <p class="text-xs text-slate-500">{{ $activeConversation->contact->phone_number }}</p>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex items-center gap-1">
                    <button onclick="alert('Pin conversation')" class="p-2 hover:bg-slate-50 rounded-lg transition">
                        <i data-lucide="pin" class="w-4 h-4 text-slate-500"></i>
                    </button>
                    <button onclick="alert('Mute conversation')" class="p-2 hover:bg-slate-50 rounded-lg transition">
                        <i data-lucide="bell-off" class="w-4 h-4 text-slate-500"></i>
                    </button>
                </div>
            </div>

            {{-- Messages --}}
            <div id="message-thread-container" class="flex-1 overflow-y-auto p-4 space-y-4">
                @forelse($messages as $message)
                    <div class="flex {{ $message->isOutbound() ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[75%] md:max-w-md {{ $message->isOutbound() ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-900' }} rounded-2xl px-4 py-2 shadow-sm">
                            <p class="text-sm leading-relaxed">{{ $message->message_text }}</p>
                            <div class="flex items-center justify-end gap-1.5 mt-1 text-[10px] {{ $message->isOutbound() ? 'text-emerald-100/80' : 'text-slate-400' }}">
                                <span>{{ $message->created_at->format('H:i') }}</span>
                                @if($message->isOutbound())
                                    @if($message->status === 'delivered')
                                        <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
                                    @else
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                    @endif
                                @endif
                            </div>

                            {{-- Attachments --}}
                            @if($message->attachments->count() > 0)
                                <div class="mt-2 space-y-1">
                                    @foreach($message->attachments as $attachment)
                                        @if($attachment->isImage())
                                            <img src="{{ $attachment->file_url }}" class="max-w-full rounded-lg mt-2 object-cover">
                                        @else
                                            <a href="{{ $attachment->file_url }}" class="block text-xs underline {{ $message->isOutbound() ? 'text-emerald-100' : 'text-emerald-600' }}">
                                                📎 {{ $attachment->file_name }}
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center py-12">
                        <i data-lucide="message-circle" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
                        <p class="text-sm text-slate-500">Mulai percakapan dengan mengirim pesan</p>
                    </div>
                @endforelse
            </div>

            {{-- Message Composer --}}
            <form action="{{ route('dashboard.inbox.send', $activeConversation) }}" method="POST" class="p-4 border-t border-slate-100">
                @csrf
                <div class="flex items-end gap-3">
                    <button type="button" class="p-2 hover:bg-slate-50 rounded-lg transition">
                        <i data-lucide="paperclip" class="w-4 h-4 text-slate-500"></i>
                    </button>
                    <input type="text" name="message" placeholder="Ketik pesan..." 
                           class="flex-1 px-4 py-2 rounded-lg border border-slate-200 text-sm placeholder-slate-400 focus:outline-none focus:border-emerald-500"
                           required>
                    <button type="button" class="p-2 hover:bg-slate-50 rounded-lg transition">
                        <i data-lucide="smile" class="w-4 h-4 text-slate-500"></i>
                    </button>
                    <button type="submit" class="p-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition">
                        <i data-lucide="send" class="w-4 h-4"></i>
                    </button>
                </div>
            </form>
        </div>
    @endisset

    {{-- Right Sidebar: Contact Info --}}
    @isset($contact)
        <div class="hidden lg:flex lg:col-span-1 bg-white rounded-2xl border border-slate-100 flex flex-col shadow-sm overflow-hidden h-full min-h-0">
            {{-- Contact Header --}}
            <div class="p-4 border-b border-slate-100 text-center">
                <div class="h-12 w-12 rounded-full mx-auto mb-3 overflow-hidden">
                    @if($contact->profile_picture)
                        <img src="{{ $contact->profile_picture }}" class="h-full w-full object-cover" alt="{{ $contact->name }}">
                    @else
                        <div class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold">
                            {{ substr($contact->name ?? 'C', 0, 1) }}
                        </div>
                    @endif
                </div>
                <h4 class="font-bold text-slate-900">{{ $contact->name }}</h4>
                <p class="text-xs text-slate-500">{{ $contact->phone_number }}</p>
            </div>

            {{-- Stats --}}
            <div class="p-4 space-y-2 border-b border-slate-100 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">Total Pesan:</span>
                    <span class="font-bold">{{ $contact->total_messages }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Interaksi Terakhir:</span>
                    <span class="font-bold">{{ $contact->last_interaction?->diffForHumans() ?? '-' }}</span>
                </div>
            </div>

            {{-- Tags --}}
            @if($contact->tags->count() > 0)
                <div class="p-4 border-b border-slate-100">
                    <p class="text-xs font-bold text-slate-600 mb-2">Tag</p>
                    <div class="flex flex-wrap gap-1">
                        @foreach($contact->tags as $tag)
                            <span class="px-2 py-1 text-xs rounded-full" style="background-color: {{ $tag->color }}20; color: {{ $tag->color }}">
                                {{ $tag->name }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Actions --}}
            <div class="p-4 space-y-2">
                <a href="{{ route('dashboard.contacts.show', $contact) }}" class="w-full px-3 py-2 bg-emerald-50 text-emerald-600 font-bold text-xs rounded-lg hover:bg-emerald-100 transition text-center block">
                    Lihat Profil Kontak
                </a>
                <a href="{{ route('dashboard.contacts.edit', $contact) }}" class="w-full px-3 py-2 bg-slate-100 text-slate-700 font-bold text-xs rounded-lg hover:bg-slate-200 transition text-center block">
                    Edit Kontak
                </a>
                <form action="{{ route('dashboard.inbox.reset-ai', $activeConversation) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mereset memori AI untuk kontak ini? Percakapan berikutnya akan dimulai dari awal.')">
                    @csrf
                    <button type="submit" class="w-full px-3 py-2 bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold text-xs rounded-lg transition flex items-center justify-center gap-1.5 w-full">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        Reset Percakapan AI
                    </button>
                </form>
            </div>
        </div>
    @endisset

</div>

<script>
    lucide.createIcons();
    // Auto-scroll to bottom of messages
    const messageContainer = document.getElementById('message-thread-container');
    if (messageContainer) {
        messageContainer.scrollTop = messageContainer.scrollHeight;
    }
</script>
@endsection
