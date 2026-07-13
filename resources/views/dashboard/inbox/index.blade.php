@extends('dashboard.layout')

@section('title', 'Inbox')
@section('page_title', 'Inbox')

@section('content')
    <style>
        /* Desktop layout constraints */
        html body main.flex-1.overflow-y-auto {
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
            height: calc(100vh - 5rem) !important;
            /* h-20 header is 5rem */
            min-height: 0 !important;
            padding-bottom: 1.5rem !important;
            /* balanced space at bottom */
        }

        html body main.flex-1.overflow-y-auto>div.grid {
            flex: 1 1 0% !important;
            min-height: 0 !important;
            height: auto !important;
        }

        /* Mobile responsive chat constraints */
        @media (max-width: 1023px) {
            html body main.flex-1.overflow-y-auto {
                display: flex !important;
                flex-direction: column !important;
                overflow: hidden !important;
                height: calc(100vh - 5rem) !important;
                height: calc(100dvh - 5rem) !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            /* Make the grid fill the container */
            html body main.flex-1.overflow-y-auto>div.grid {
                flex: 1 1 0% !important;
                min-height: 0 !important;
                height: 100% !important;
                gap: 0 !important;
            }

            /* Make the chat card and sidebar full screen on mobile */
            html body main.flex-1.overflow-y-auto>div.grid>div {
                height: 100% !important;
                min-height: 0 !important;
                border-radius: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }
        }

        /* Reply button responsiveness and design */
        .reply-button {
            opacity: 0.8;
            transform: scale(1);
            transition: all 0.2s ease-in-out;
        }

        @media (hover: hover) {
            .reply-button {
                opacity: 0;
                transform: scale(0.85);
            }

            .group\/msg:hover .reply-button {
                opacity: 1;
                transform: scale(1);
            }
        }
    </style>
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 h-full min-h-0">

        {{-- Left Sidebar: Conversations List --}}
        <div
            class="{{ isset($activeConversation) ? 'hidden lg:flex' : 'flex' }} lg:col-span-1 bg-white rounded-2xl border border-slate-100 flex flex-col shadow-sm h-full min-h-0">
            {{-- Header with Search & Filter --}}
            <form action="{{ request()->url() }}" method="GET" class="p-4 border-b border-slate-100 space-y-3">
                <div class="flex items-center gap-2">
                    <input type="text" name="search" placeholder="Cari percakapan..." value="{{ request('search') }}"
                        class="flex-1 px-3 py-2 rounded-lg border border-slate-200 text-sm placeholder-slate-400 focus:outline-none focus:border-emerald-500">
                    <button type="submit" class="p-2 hover:bg-slate-50 rounded-lg transition">
                        <i data-lucide="search" class="w-4 h-4 text-slate-500"></i>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    {{-- Filter Dropdown --}}
                    <select name="filter" onchange="this.form.submit()"
                        class="w-full px-2 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-emerald-500">
                        <option value="all" {{ request('filter') === 'all' || !request('filter') ? 'selected' : '' }}>Semua
                            Chat</option>
                        <option value="unread" {{ request('filter') === 'unread' ? 'selected' : '' }}>Belum Dibaca</option>
                        <option value="pinned" {{ request('filter') === 'pinned' ? 'selected' : '' }}>Disematkan</option>
                        <option value="muted" {{ request('filter') === 'muted' ? 'selected' : '' }}>Dibisukan</option>
                        <option value="archived" {{ request('filter') === 'archived' ? 'selected' : '' }}>Diarsipkan</option>
                    </select>

                    {{-- Device Dropdown --}}
                    <select name="device" onchange="this.form.submit()"
                        class="w-full px-2 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-emerald-500">
                        <option value="">Semua Perangkat</option>
                        @foreach($devices as $dev)
                            <option value="{{ $dev->id }}" {{ request('device') == $dev->id ? 'selected' : '' }}>
                                {{ $dev->profile_name ?: $dev->session_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>

            {{-- WhatsApp-style Archived Chats Bar --}}
            @if(request('filter') !== 'archived')
                <a href="{{ request()->fullUrlWithQuery(['filter' => 'archived']) }}"
                    class="px-4 py-3 border-b border-slate-100 bg-slate-50 hover:bg-slate-100 flex items-center justify-between text-slate-700 transition">
                    <div class="flex items-center gap-3">
                        <i data-lucide="archive" class="w-4 h-4 text-slate-500"></i>
                        <span class="text-sm font-semibold">Diarsipkan</span>
                    </div>
                    <span class="text-xs bg-slate-200 text-slate-600 px-2 py-0.5 rounded-full font-bold">
                        Lihat
                    </span>
                </a>
            @else
                <a href="{{ request()->fullUrlWithQuery(['filter' => 'all']) }}"
                    class="px-4 py-3 border-b border-slate-100 bg-slate-100 hover:bg-slate-200 flex items-center justify-between text-slate-700 transition">
                    <div class="flex items-center gap-3">
                        <i data-lucide="arrow-left" class="w-4 h-4 text-slate-500"></i>
                        <span class="text-sm font-semibold">Kembali ke Semua Chat</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
                </a>
            @endif

            {{-- Conversations List --}}
            <div id="conversation-list" class="flex-1 overflow-y-auto">
                @forelse($conversations as $conversation)
                    <a href="{{ route('dashboard.inbox.show', $conversation) }}" data-conv-id="{{ $conversation->id }}"
                        class="px-4 py-3 border-b border-slate-50 hover:bg-slate-50 transition flex items-start gap-3 group">
                        {{-- Avatar --}}
                        <div class="relative h-10 w-10 rounded-full shrink-0 overflow-hidden">
                            @if($conversation->contact->profile_picture)
                                <img src="{{ $conversation->contact->profile_picture }}" class="h-full w-full object-cover"
                                    alt="{{ $conversation->contact->name }}">
                            @else
                                <div
                                    class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold text-sm">
                                    {{ substr($conversation->contact->name ?? 'C', 0, 1) }}
                                </div>
                            @endif
                            @if($conversation->unread_count > 0)
                                <span
                                    class="absolute top-0 right-0 w-2.5 h-2.5 bg-emerald-500 rounded-full border border-white"></span>
                            @endif
                        </div>

                        {{-- Content --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="font-bold text-sm text-slate-900 flex items-center gap-1.5 min-w-0 w-full">
                                    <span class="truncate">{{ $conversation->contact->name }}</span>
                                    @if($conversation->is_pinned)
                                        <i data-lucide="pin" class="w-3.5 h-3.5 text-emerald-600 fill-emerald-600 shrink-0"></i>
                                    @endif
                                    @if($conversation->is_muted)
                                        <i data-lucide="bell-off" class="w-3.5 h-3.5 text-amber-500 fill-amber-500 shrink-0"></i>
                                    @endif
                                    @if($conversation->is_archived)
                                        <i data-lucide="archive" class="w-3.5 h-3.5 text-blue-600 fill-blue-600 shrink-0"></i>
                                    @endif
                                    @if($conversation->is_ai_paused)
                                        <span
                                            class="inline-flex items-center px-1 py-0.5 text-[9px] font-semibold bg-amber-50 text-amber-600 border border-amber-200/60 rounded shrink-0 select-none">
                                            Jeda AI
                                        </span>
                                    @endif
                                </h4>
                                <span
                                    class="text-xs text-slate-400 shrink-0">{{ $conversation->last_message_at?->diffForHumans() ?? '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2 mt-0.5">
                                <p class="text-xs text-slate-500 truncate">{{ $conversation->contact->display_phone }}</p>
                                @if($conversation->device)
                                    <span
                                        class="inline-flex items-center gap-0.5 px-1 py-0.5 text-[9px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60 rounded shrink-0 select-none">
                                        <i data-lucide="smartphone" class="w-2.5 h-2.5"></i>
                                        {{ $conversation->device->profile_name ?: $conversation->device->session_name }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-600 truncate mt-1">
                                {{ Str::limit($conversation->last_message, 50) ?? 'Tidak ada pesan' }}
                            </p>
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
            <div
                class="col-span-1 lg:col-span-2 bg-white rounded-2xl border border-slate-100 flex flex-col shadow-sm h-full min-h-0">
                {{-- Header --}}
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('dashboard.inbox') }}"
                            class="lg:hidden p-2 hover:bg-slate-50 rounded-lg mr-1 transition text-slate-500 shrink-0">
                            <i data-lucide="arrow-left" class="w-5 h-5"></i>
                        </a>
                        <div class="h-10 w-10 rounded-full overflow-hidden">
                            @if($activeConversation->contact->profile_picture)
                                <img src="{{ $activeConversation->contact->profile_picture }}" class="h-full w-full object-cover"
                                    alt="{{ $activeConversation->contact->name }}">
                            @else
                                <div
                                    class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold">
                                    {{ substr($activeConversation->contact->name ?? 'C', 0, 1) }}
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-bold text-slate-900">{{ $activeConversation->contact->name }}</h3>
                                @if($activeConversation->is_ai_paused)
                                    <span
                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        AI Jeda
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        AI Aktif
                                    </span>
                                @endif
                                @if($activeConversation->device)
                                    <span
                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-medium bg-slate-50 text-slate-600 border border-slate-200"
                                        title="{{ $activeConversation->device->phone_number }}">
                                        <i data-lucide="smartphone" class="w-3 h-3 text-slate-400"></i>
                                        Device:
                                        {{ $activeConversation->device->profile_name ?: $activeConversation->device->session_name }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500">{{ $activeConversation->contact->display_phone }}</p>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center gap-1">
                        <form action="{{ route('dashboard.inbox.toggle-pin', $activeConversation) }}" method="POST"
                            class="inline">
                            @csrf
                            <button type="submit" class="p-2 hover:bg-slate-50 rounded-lg transition"
                                title="{{ $activeConversation->is_pinned ? 'Batal Pin' : 'Sematkan Chat' }}">
                                <i data-lucide="pin"
                                    class="w-4 h-4 {{ $activeConversation->is_pinned ? 'text-emerald-600 fill-emerald-600' : 'text-slate-500' }}"></i>
                            </button>
                        </form>
                        <form action="{{ route('dashboard.inbox.toggle-mute', $activeConversation) }}" method="POST"
                            class="inline">
                            @csrf
                            <button type="submit" class="p-2 hover:bg-slate-50 rounded-lg transition"
                                title="{{ $activeConversation->is_muted ? 'Batal Bisukan' : 'Bisukan Chat' }}">
                                <i data-lucide="bell-off"
                                    class="w-4 h-4 {{ $activeConversation->is_muted ? 'text-amber-500 fill-amber-500' : 'text-slate-500' }}"></i>
                            </button>
                        </form>
                        <form
                            action="{{ $activeConversation->is_archived ? route('dashboard.inbox.unarchive', $activeConversation) : route('dashboard.inbox.archive', $activeConversation) }}"
                            method="POST" class="inline">
                            @csrf
                            <button type="submit" class="p-2 hover:bg-slate-50 rounded-lg transition"
                                title="{{ $activeConversation->is_archived ? 'Batal Arsipkan' : 'Arsipkan Chat' }}">
                                <i data-lucide="archive"
                                    class="w-4 h-4 {{ $activeConversation->is_archived ? 'text-blue-600 fill-blue-600' : 'text-slate-500' }}"></i>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Messages --}}
                <div id="message-thread-container" class="flex-1 overflow-y-auto p-4 space-y-6"
                    style="background-color: #efeae2; background-image: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png'); background-repeat: repeat; background-size: 360px;">
                    @forelse($messages as $message)
                        <div class="flex {{ $message->isOutbound() ? 'justify-end' : 'justify-start' }} items-center gap-2 group/msg"
                            data-msg-id="{{ $message->id }}">
                            @if($message->isOutbound())
                                <button type="button"
                                    class="reply-button p-2 bg-white/90 hover:bg-white text-slate-500 hover:text-emerald-600 shadow-sm border border-slate-200/50 rounded-full shrink-0 flex items-center justify-center w-8 h-8 order-first"
                                    onclick="setReplyTo('{{ $message->id }}')" title="Balas">
                                    <i data-lucide="reply" class="w-4 h-4"></i>
                                </button>
                            @endif
                            <div
                                class="max-w-[75%] md:max-w-md {{ $message->isOutbound() ? 'bg-[#d9fdd3] text-[#111b21] rounded-2xl rounded-tr-none' : 'bg-white text-[#111b21] rounded-2xl rounded-tl-none' }} px-4 py-2 shadow-[0_1px_0.5px_rgba(0,0,0,0.13)]">
                                @if($message->replyTo)
                                    <div onclick="scrollToMessage('{{ $message->reply_to_message_id }}')"
                                        class="cursor-pointer mb-2 bg-black/[0.03] hover:bg-black/[0.06] border-l-4 {{ $message->replyTo->isOutbound() ? 'border-emerald-600' : 'border-emerald-500' }} rounded-r-lg p-2 text-xs flex flex-col gap-0.5 select-none transition-colors">
                                        <span
                                            class="font-semibold text-[11px] {{ $message->replyTo->isOutbound() ? 'text-emerald-700' : 'text-emerald-600' }}">
                                            {{ $message->replyTo->isOutbound() ? 'Anda' : ($activeConversation->contact->name ?? 'Customer') }}
                                        </span>
                                        <span
                                            class="text-slate-500 text-[11px] truncate">{{ $message->replyTo->message_text ?: '[Gambar/Media]' }}</span>
                                    </div>
                                @endif
                                @if($message->message_type === 'revoke')
                                    <p class="text-sm leading-relaxed italic text-slate-400 flex items-center gap-1.5">
                                        <i data-lucide="ban" class="w-3.5 h-3.5 shrink-0"></i>
                                        Pesan ini telah dihapus
                                    </p>
                                @else
                                    @php
                                        $hasOnlyAudio = $message->attachments->count() > 0 && $message->attachments->every(fn($a) => $a->isAudio());
                                        $isAudioPlaceholder = empty($message->message_text) || str_contains($message->message_text, '[Customer mengirim audio]') || str_contains($message->message_text, '[Audio]');
                                        $hideText = $hasOnlyAudio && $isAudioPlaceholder;
                                    @endphp
                                    @if(!$hideText)
                                        <p class="text-sm leading-relaxed whitespace-pre-wrap">{{ $message->message_text }}</p>
                                    @endif
                                @endif
                                <div class="flex items-center justify-end gap-1 mt-1 text-[10px] text-[#667781]">
                                    <span>{{ $message->created_at->format('H:i') }}</span>
                                    @if($message->isOutbound())
                                        @if($message->status === 'delivered')
                                            <i data-lucide="check-check" class="w-3.5 h-3.5 text-[#53bdeb]"></i>
                                        @else
                                            <i data-lucide="check" class="w-3.5 h-3.5 text-[#8696a0]"></i>
                                        @endif
                                    @endif
                                </div>

                                {{-- Attachments --}}
                                @if($message->attachments->count() > 0)
                                    <div class="mt-2 space-y-1">
                                        @foreach($message->attachments as $attachment)
                                            @if($attachment->isImage())
                                                <a href="{{ $attachment->file_url }}" data-lightbox="true"
                                                    download="{{ basename($attachment->file_name) }}"
                                                    class="block relative group overflow-hidden rounded-xl mt-1.5 max-w-[240px] border border-slate-200/50 shadow-sm">
                                                    <img src="{{ $attachment->file_url }}"
                                                        class="max-w-full max-h-[180px] object-cover hover:scale-105 transition-transform duration-300">
                                                    <div
                                                        class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                                        <div class="bg-white/20 backdrop-blur-md p-2 rounded-full text-white shadow-lg">
                                                            <i data-lucide="download" class="w-6 h-6"></i>
                                                        </div>
                                                    </div>
                                                </a>
                                            @elseif($attachment->isAudio())
                                                {{-- Audio Player Bubble with inline Download --}}
                                                <div class="mt-2 flex items-center gap-2" style="max-width:320px;">
                                                    <audio controls preload="metadata" class="flex-1 rounded-xl focus:outline-none"
                                                        style="height:36px; min-width:200px;">
                                                        <source src="{{ $attachment->file_url }}"
                                                            type="{{ $attachment->mime_type ?: 'audio/ogg' }}">
                                                    </audio>
                                                    <a href="{{ $attachment->file_url }}" download="{{ $attachment->file_name ?: 'audio' }}"
                                                        title="Download Audio"
                                                        class="flex-shrink-0 w-8 h-8 flex items-center justify-center rounded-full bg-emerald-50 text-emerald-600 hover:bg-emerald-100 hover:text-emerald-700 transition-colors shadow-sm border border-emerald-100">
                                                        <i data-lucide="download" class="w-4 h-4"></i>
                                                    </a>
                                                </div>
                                            @else
                                                <a href="{{ $attachment->file_url }}" target="_blank"
                                                    class="flex items-center gap-3 p-3 rounded-xl border border-slate-200/60 bg-white/70 hover:bg-slate-50 transition-all shadow-sm max-w-[240px] group mt-2">
                                                    <div
                                                        class="flex-shrink-0 w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:scale-105 transition-transform">
                                                        <i data-lucide="file-text" class="w-5 h-5"></i>
                                                    </div>
                                                    <div class="flex-1 min-w-0">
                                                        <p
                                                            class="text-xs font-semibold text-slate-800 truncate group-hover:text-emerald-700 transition-colors">
                                                            {{ $attachment->file_name }}
                                                        </p>
                                                        <p class="text-[10px] text-slate-500 mt-0.5 uppercase">
                                                            {{ pathinfo($attachment->file_name, PATHINFO_EXTENSION) ?: 'Document' }} •
                                                            {{ $attachment->getFormattedFileSize() }}
                                                        </p>
                                                    </div>
                                                    <div
                                                        class="flex-shrink-0 w-8 h-8 rounded-full bg-slate-100/80 text-slate-600 flex items-center justify-center group-hover:bg-slate-200/80 transition-colors">
                                                        <i data-lucide="download" class="w-4 h-4"></i>
                                                    </div>
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            @if(!$message->isOutbound())
                                <button type="button"
                                    class="reply-button p-2 bg-white/90 hover:bg-white text-slate-500 hover:text-emerald-600 shadow-sm border border-slate-200/50 rounded-full shrink-0 flex items-center justify-center w-8 h-8"
                                    onclick="setReplyTo('{{ $message->id }}')" title="Balas">
                                    <i data-lucide="reply" class="w-4 h-4"></i>
                                </button>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-12 bg-white/80 backdrop-blur-sm rounded-xl p-6">
                            <i data-lucide="message-circle" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
                            <p class="text-sm text-slate-500">Mulai percakapan dengan mengirim pesan</p>
                        </div>
                    @endforelse
                </div>

                {{-- Message Composer --}}
                <form action="{{ route('dashboard.inbox.send', $activeConversation) }}" method="POST"
                    enctype="multipart/form-data" class="p-4 border-t border-slate-100 space-y-3">
                    @csrf
                    <input type="hidden" name="reply_to_message_id" id="reply-to-message-id" value="">

                    {{-- Reply Preview Area --}}
                    <div id="reply-preview"
                        class="hidden flex items-start justify-between bg-emerald-500/5 border-l-4 border-emerald-600 px-3 py-2 rounded-r-lg">
                        <div class="flex-1 min-w-0">
                            <p class="text-[11px] font-semibold text-emerald-700 tracking-wide">Membalas Pesan</p>
                            <p id="reply-preview-text" class="text-xs text-slate-500 truncate mt-0.5 whitespace-pre-wrap"></p>
                        </div>
                        <button type="button" id="remove-reply-btn"
                            class="p-1 hover:bg-emerald-100/50 rounded text-slate-400 hover:text-slate-600 self-center">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>

                    {{-- Attachment Preview Area --}}
                    <div id="attachment-preview"
                        class="hidden flex items-center justify-between bg-slate-50 px-3 py-2 rounded-lg border border-slate-100">
                        <div class="flex items-center gap-2 text-xs text-slate-600">
                            <i data-lucide="paperclip" class="w-3.5 h-3.5 text-emerald-600"></i>
                            <span id="attachment-filename" class="font-semibold truncate max-w-xs"></span>
                        </div>
                        <button type="button" id="remove-attachment-btn"
                            class="p-1 hover:bg-slate-200 rounded text-slate-400 hover:text-slate-600">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>

                    {{-- Recording Preview --}}
                    <div id="recording-preview"
                        class="hidden flex items-center gap-3 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2">
                        <div class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></div>
                        <span id="recording-timer" class="text-xs font-semibold text-rose-600">0:00</span>
                        <div class="flex-1 flex items-center gap-1 h-5">
                            <canvas id="recording-waveform" class="w-full h-5"></canvas>
                        </div>
                        <button type="button" id="cancel-recording-btn" class="text-rose-400 hover:text-rose-600 p-1 rounded">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>

                    <div class="flex items-end gap-3">
                        {{-- Hidden file input (supports image, doc, audio) --}}
                        <input type="file" id="attachment-input" name="attachment" class="hidden"
                            accept="image/*,audio/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">

                        <button type="button" id="paperclip-btn" class="p-2 hover:bg-slate-50 rounded-lg transition"
                            title="Tambah Lampiran">
                            <i data-lucide="paperclip" class="w-4 h-4 text-slate-500"></i>
                        </button>

                        <textarea name="message" id="message-input" placeholder="Ketik pesan..." rows="1"
                            class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-sm placeholder-slate-400 focus:outline-none focus:border-emerald-500 resize-none overflow-y-auto max-h-32 transition-all duration-150"
                            style="min-height: 40px; height: 40px;"></textarea>

                        {{-- Emoji Button with Popover --}}
                        <div class="relative">
                            <button type="button" id="emoji-btn" class="p-2 hover:bg-slate-50 rounded-lg transition"
                                title="Emoji">
                                <i data-lucide="smile" class="w-4 h-4 text-slate-500"></i>
                            </button>
                            {{-- Emoji Picker Popover --}}
                            <div id="emoji-picker"
                                class="hidden absolute bottom-12 right-0 bg-white border border-slate-200 rounded-xl shadow-lg p-3 w-64 z-50">
                                <div class="text-xs font-semibold text-slate-400 mb-2">Emoji Populer</div>
                                <div class="grid grid-cols-8 gap-1 text-lg max-h-48 overflow-y-auto">
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😀</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😃</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😄</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😁</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😆</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😅</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😂</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">🤣</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😊</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😇</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">🙂</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😉</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😍</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">🥰</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😘</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😋</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😜</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">😎</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">👍</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">🙏</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">👏</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">❤️</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">🔥</button>
                                    <button type="button" class="emoji-item hover:bg-slate-50 rounded p-0.5">✨</button>
                                </div>
                            </div>
                        </div>

                        {{-- Mic / Stop recording button --}}
                        <button type="button" id="mic-btn" class="p-2 hover:bg-slate-50 rounded-lg transition"
                            title="Rekam Audio">
                            <i data-lucide="mic" class="w-4 h-4 text-slate-500" id="mic-icon"></i>
                        </button>

                        <button type="submit" id="send-btn"
                            class="p-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition">
                            <i data-lucide="send" class="w-4 h-4"></i>
                        </button>

                        {{-- Send recorded audio button (hidden by default) --}}
                        <button type="button" id="send-audio-btn"
                            class="hidden p-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition"
                            title="Kirim Audio">
                            <i data-lucide="send" class="w-4 h-4"></i>
                        </button>
                    </div>
                </form>
            </div>
        @endisset

        {{-- Right Sidebar: Contact Info --}}
        @isset($contact)
            <div
                class="hidden lg:flex lg:col-span-1 bg-white rounded-2xl border border-slate-100 flex flex-col shadow-sm overflow-hidden h-full min-h-0">
                {{-- Contact Header --}}
                <div class="p-4 border-b border-slate-100 text-center">
                    <div class="h-12 w-12 rounded-full mx-auto mb-3 overflow-hidden">
                        @if($contact->profile_picture)
                            <img src="{{ $contact->profile_picture }}" class="h-full w-full object-cover"
                                alt="{{ $contact->name }}">
                        @else
                            <div
                                class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold">
                                {{ substr($contact->name ?? 'C', 0, 1) }}
                            </div>
                        @endif
                    </div>
                    <h4 class="font-bold text-slate-900">{{ $contact->name }}</h4>
                    <p class="text-xs text-slate-500">{{ $contact->display_phone }}</p>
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
                                <span class="px-2 py-1 text-xs rounded-full"
                                    style="background-color: {{ $tag->color }}20; color: {{ $tag->color }}">
                                    {{ $tag->name }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Actions --}}
                <div class="p-4 space-y-2">
                    <a href="{{ route('dashboard.contacts.show', $contact) }}"
                        class="w-full px-3 py-2 bg-emerald-50 text-emerald-600 font-bold text-xs rounded-lg hover:bg-emerald-100 transition text-center block">
                        Lihat Profil Kontak
                    </a>
                    <a href="{{ route('dashboard.contacts.edit', $contact) }}"
                        class="w-full px-3 py-2 bg-slate-100 text-slate-700 font-bold text-xs rounded-lg hover:bg-slate-200 transition text-center block">
                        Edit Kontak
                    </a>
                    <form action="{{ route('dashboard.inbox.toggle-ai-pause', $activeConversation) }}" method="POST">
                        @csrf
                        @if($activeConversation->is_ai_paused)
                            <button type="submit"
                                class="w-full px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-lg transition flex items-center justify-center gap-1.5 w-full shadow-sm">
                                <i data-lucide="play" class="w-3.5 h-3.5"></i>
                                Aktifkan Auto Reply AI
                            </button>
                        @else
                            <button type="submit"
                                class="w-full px-3 py-2 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 font-bold text-xs rounded-lg transition flex items-center justify-center gap-1.5 w-full">
                                <i data-lucide="pause" class="w-3.5 h-3.5"></i>
                                Jeda Auto Reply AI
                            </button>
                        @endif
                    </form>
                    <form action="{{ route('dashboard.inbox.reset-ai', $activeConversation) }}" method="POST"
                        onsubmit="return confirm('Apakah Anda yakin ingin mereset memori AI untuk kontak ini? Percakapan berikutnya akan dimulai dari awal.')">
                        @csrf
                        <button type="submit"
                            class="w-full px-3 py-2 bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold text-xs rounded-lg transition flex items-center justify-center gap-1.5 w-full">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            Reset Percakapan AI
                        </button>
                    </form>
                </div>
            </div>
        @endisset

    </div>

    {{-- Image Lightbox Modal --}}
    <div id="image-lightbox"
        class="hidden fixed inset-0 bg-slate-900/90 backdrop-blur-sm z-[9999] flex items-center justify-center p-4 transition-all duration-300 opacity-0">
        <button id="close-lightbox-btn"
            class="absolute top-4 right-4 text-white/80 hover:text-white p-2 rounded-full hover:bg-white/10 transition-colors">
            <i data-lucide="x" class="w-8 h-8"></i>
        </button>
        <button id="download-lightbox-btn"
            class="absolute top-4 right-16 text-white/80 hover:text-white p-2 rounded-full hover:bg-white/10 transition-colors"
            title="Download Gambar">
            <i data-lucide="download" class="w-6 h-6"></i>
        </button>
        <div class="relative max-w-full max-h-full flex items-center justify-center">
            <img id="lightbox-img" src=""
                class="max-w-[95vw] max-h-[90vh] object-contain rounded-xl shadow-2xl border border-white/10">
        </div>
    </div>

    <script>
        lucide.createIcons();

        // ── Server-side data for polling ──────────────────────────────────────────
        const POLL_CONVERSATIONS_URL = '{{ route("dashboard.inbox.poll") }}';
        @isset($activeConversation)
            const ACTIVE_CONVERSATION_ID = {{ $activeConversation->id }};
            const POLL_MESSAGES_URL = '{{ route("dashboard.inbox.poll-messages", $activeConversation) }}';
        @else
                const ACTIVE_CONVERSATION_ID = null;
            const POLL_MESSAGES_URL = null;
        @endisset
            const CURRENT_FILTER = '{{ request("filter", "all") }}';
        const CURRENT_SEARCH = '{{ request("search", "") }}';
        const CURRENT_DEVICE = '{{ request("device", "") }}';
        // ─────────────────────────────────────────────────────────────────────────

        // Auto-scroll to bottom of messages
        const messageContainer = document.getElementById('message-thread-container');
        if (messageContainer) {
            messageContainer.scrollTop = messageContainer.scrollHeight;
        }

        // Attachment Input & Preview Handler
        const paperclipBtn = document.getElementById('paperclip-btn');
        const attachmentInput = document.getElementById('attachment-input');
        const attachmentPreview = document.getElementById('attachment-preview');
        const attachmentFilename = document.getElementById('attachment-filename');
        const removeAttachmentBtn = document.getElementById('remove-attachment-btn');
        const messageInput = document.getElementById('message-input');

        // Auto-grow textarea as the user types or pastes
        function autoGrowTextarea() {
            if (!messageInput) return;
            messageInput.style.height = 'auto'; // reset to auto
            const newHeight = Math.min(messageInput.scrollHeight, 128); // max-h-32 = 128px
            messageInput.style.height = newHeight + 'px';
        }
        if (messageInput) {
            messageInput.addEventListener('input', autoGrowTextarea);
            // Handle paste event: after paste, trigger auto-grow
            messageInput.addEventListener('paste', () => setTimeout(autoGrowTextarea, 0));
        }

        if (paperclipBtn && attachmentInput) {
            paperclipBtn.addEventListener('click', () => {
                attachmentInput.click();
            });

            attachmentInput.addEventListener('change', () => {
                if (attachmentInput.files && attachmentInput.files.length > 0) {
                    const file = attachmentInput.files[0];
                    attachmentFilename.textContent = file.name;
                    attachmentPreview.classList.remove('hidden');
                }
            });
        }

        if (removeAttachmentBtn && attachmentInput && attachmentPreview) {
            removeAttachmentBtn.addEventListener('click', () => {
                attachmentInput.value = '';
                attachmentPreview.classList.add('hidden');
            });
        }

        // ═══════════════════════════════════════════════════════════════
        //  AUDIO RECORDING SYSTEM (VOICE NOTES)
        // ═══════════════════════════════════════════════════════════════
        const micBtn = document.getElementById('mic-btn');
        const micIcon = document.getElementById('mic-icon');
        const recordingPreview = document.getElementById('recording-preview');
        const recordingTimer = document.getElementById('recording-timer');
        const recordingWaveform = document.getElementById('recording-waveform');
        const cancelRecordingBtn = document.getElementById('cancel-recording-btn');
        const sendAudioBtn = document.getElementById('send-audio-btn');
        const sendBtn = document.getElementById('send-btn');
        const paperclipBtnEl = document.getElementById('paperclip-btn');
        const emojiBtnEl = document.getElementById('emoji-btn');

        let mediaRecorder = null;
        let audioChunks = [];
        let recordingStartTime = null;
        let recordingInterval = null;
        let audioContext = null;
        let analyser = null;
        let dataArray = null;
        let source = null;
        let animationFrameId = null;
        let isRecording = false;

        async function startRecording() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                audioChunks = [];
                isRecording = true;

                // Detect supported mime type
                let options = { mimeType: 'audio/webm' };
                if (!MediaRecorder.isTypeSupported(options.mimeType)) {
                    options = { mimeType: 'audio/ogg' };
                }
                if (!MediaRecorder.isTypeSupported(options.mimeType)) {
                    options = { mimeType: 'audio/mp4' };
                }
                if (!MediaRecorder.isTypeSupported(options.mimeType)) {
                    options = {}; // Let browser decide
                }

                mediaRecorder = new MediaRecorder(stream, options);
                mediaRecorder.ondataavailable = (e) => {
                    if (e.data && e.data.size > 0) {
                        audioChunks.push(e.data);
                    }
                };

                mediaRecorder.onstop = async () => {
                    const audioBlob = new Blob(audioChunks, { type: options.mimeType || 'audio/webm' });
                    const fileExt = (options.mimeType || 'audio/webm').split('/')[1]?.split(';')[0] || 'webm';
                    const file = new File([audioBlob], `voice_note_${Date.now()}.${fileExt}`, { type: audioBlob.type });

                    // Load into hidden audio input
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);
                    attachmentInput.files = dataTransfer.files;

                    // Clean up stream tracks
                    stream.getTracks().forEach(track => track.stop());

                    // If not cancelled, trigger form submit via sendAudioBtn click
                    if (isRecording === false) {
                        // User cancelled
                        attachmentInput.value = '';
                    }
                };

                // Setup Web Audio API visualizer
                try {
                    audioContext = new (window.AudioContext || window.webkitAudioContext)();
                    analyser = audioContext.createAnalyser();
                    source = audioContext.createMediaStreamSource(stream);
                    source.connect(analyser);
                    analyser.fftSize = 64;
                    const bufferLength = analyser.frequencyBinCount;
                    dataArray = new Uint8Array(bufferLength);
                    drawWaveform();
                } catch (audioErr) {
                    console.warn('AudioContext failed:', audioErr);
                }

                // Show recording UI
                recordingPreview.classList.remove('hidden');
                messageInput.classList.add('hidden');
                if (paperclipBtnEl) paperclipBtnEl.classList.add('hidden');
                if (emojiBtnEl) emojiBtnEl.classList.add('hidden');
                sendBtn.classList.add('hidden');
                sendAudioBtn.classList.remove('hidden');

                // Toggle Mic Icon and Color to red
                if (micIcon) {
                    micIcon.setAttribute('data-lucide', 'square');
                    micIcon.classList.add('text-rose-600', 'animate-pulse');
                    if (typeof lucide !== 'undefined') lucide.createIcons();
                }

                mediaRecorder.start();
                recordingStartTime = Date.now();
                recordingInterval = setInterval(updateRecordingTimer, 1000);
            } catch (err) {
                console.error('Failed to start recording:', err);
                alert('Tidak dapat mengakses mikrofon. Pastikan Anda memberikan izin akses mikrofon.');
                resetRecordingUI();
            }
        }

        function stopRecording(shouldSend = true) {
            if (!mediaRecorder || mediaRecorder.state === 'inactive') return;

            clearInterval(recordingInterval);
            if (animationFrameId) cancelAnimationFrame(animationFrameId);
            if (audioContext) audioContext.close();

            if (!shouldSend) {
                isRecording = false; // Flag to skip sending
            }

            mediaRecorder.stop();
            resetRecordingUI();
        }

        function resetRecordingUI() {
            clearInterval(recordingInterval);
            if (animationFrameId) cancelAnimationFrame(animationFrameId);

            recordingPreview.classList.add('hidden');
            messageInput.classList.remove('hidden');
            if (paperclipBtnEl) paperclipBtnEl.classList.remove('hidden');
            if (emojiBtnEl) emojiBtnEl.classList.remove('hidden');
            sendBtn.classList.remove('hidden');
            sendAudioBtn.classList.add('hidden');

            if (micIcon) {
                micIcon.setAttribute('data-lucide', 'mic');
                micIcon.classList.remove('text-rose-600', 'animate-pulse');
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
            recordingTimer.textContent = '0:00';
        }

        function updateRecordingTimer() {
            const elapsed = Math.floor((Date.now() - recordingStartTime) / 1000);
            const minutes = Math.floor(elapsed / 60);
            const seconds = elapsed % 60;
            recordingTimer.textContent = `${minutes}:${seconds < 10 ? '0' : ''}${seconds}`;
        }

        function drawWaveform() {
            if (!recordingWaveform) return;
            const canvas = recordingWaveform;
            const ctx = canvas.getContext('2d');
            const width = canvas.width = canvas.offsetWidth;
            const height = canvas.height = canvas.offsetHeight;

            function render() {
                if (!mediaRecorder || mediaRecorder.state === 'inactive') return;
                animationFrameId = requestAnimationFrame(render);
                analyser.getByteFrequencyData(dataArray);

                ctx.fillStyle = '#fff5f5'; // Bg matches preview color
                ctx.fillRect(0, 0, width, height);

                const barWidth = (width / dataArray.length) * 1.5;
                let barHeight;
                let x = 0;

                for (let i = 0; i < dataArray.length; i++) {
                    barHeight = (dataArray[i] / 255) * height * 0.8;
                    ctx.fillStyle = '#e11d48'; // Rose-600
                    ctx.fillRect(x, (height - barHeight) / 2, barWidth - 1, barHeight);
                    x += barWidth;
                }
            }
            render();
        }

        if (micBtn) {
            micBtn.addEventListener('click', () => {
                const recordingActive = mediaRecorder && mediaRecorder.state === 'recording';
                if (recordingActive) {
                    stopRecording(true);
                    // Wait brief moment for blob to save and then submit form
                    setTimeout(() => {
                        const form = micBtn.closest('form');
                        if (form) form.dispatchEvent(new Event('submit', { cancelable: true }));
                    }, 200);
                } else {
                    startRecording();
                }
            });
        }

        if (cancelRecordingBtn) {
            cancelRecordingBtn.addEventListener('click', () => {
                stopRecording(false);
            });
        }

        if (sendAudioBtn) {
            sendAudioBtn.addEventListener('click', () => {
                stopRecording(true);
                // Wait brief moment and submit form
                setTimeout(() => {
                    const form = sendAudioBtn.closest('form');
                    if (form) form.dispatchEvent(new Event('submit', { cancelable: true }));
                }, 200);
            });
        }

        // Helper to append message bubble to UI instantly
        function appendMessage(text, attachmentName, isImage, attachmentUrl, status, isAudio) {
            if (!messageContainer) return null;

            const timeStr = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

            let attachmentHtml = '';
            if (attachmentName) {
                if (isAudio) {
                    const src = attachmentUrl || '#';
                    attachmentHtml = `
                            <div class="mt-2 flex items-center gap-2 audio-attachment-wrap" style="max-width:320px;">
                                <audio controls preload="metadata"
                                    class="flex-1 rounded-xl focus:outline-none audio-player-el"
                                    style="height:36px; min-width:200px;">
                                    <source src="${src}" type="audio/webm">
                                </audio>
                                <a href="${src}" download="${attachmentName}" title="Download Audio"
                                    class="flex-shrink-0 w-8 h-8 flex items-center justify-center rounded-full bg-emerald-50 text-emerald-600 hover:bg-emerald-100 hover:text-emerald-700 transition-colors shadow-sm border border-emerald-100 audio-dl-link">
                                    <i data-lucide="download" class="w-4 h-4"></i>
                                </a>
                            </div>
                        `;
                } else if (isImage) {
                    const src = attachmentUrl || '#';
                    const baseName = attachmentName || 'image.png';
                    attachmentHtml = `
                            <div class="mt-2">
                                <a href="${src}" data-lightbox="true" download="${baseName}" class="block relative group overflow-hidden rounded-xl mt-1.5 max-w-[240px] border border-slate-200/50 shadow-sm">
                                    <img src="${src}" class="max-w-full max-h-[180px] object-cover hover:scale-105 transition-transform duration-300 ${!attachmentUrl ? 'opacity-50 animate-pulse' : ''}">
                                    <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                        <div class="bg-white/20 backdrop-blur-md p-2 rounded-full text-white shadow-lg">
                                            <i data-lucide="download" class="w-6 h-6"></i>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        `;
                } else {
                    const href = attachmentUrl ? `href="${attachmentUrl}" target="_blank"` : '';
                    const ext = attachmentName.split('.').pop().toUpperCase() || 'DOCUMENT';
                    attachmentHtml = `
                            <a ${href} class="flex items-center gap-3 p-3 rounded-xl border border-slate-200/60 bg-white/70 hover:bg-slate-50 transition-all shadow-sm max-w-[240px] group mt-2">
                                <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:scale-105 transition-transform">
                                    <i data-lucide="file-text" class="w-5 h-5"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-semibold text-slate-800 truncate group-hover:text-emerald-700 transition-colors font-sans">
                                        ${attachmentName}
                                    </p>
                                    <p class="text-[10px] text-slate-500 mt-0.5 uppercase font-sans">
                                        ${ext} ${!attachmentUrl ? '• Mengunggah...' : '• Unduh'}
                                    </p>
                                </div>
                                <div class="flex-shrink-0 w-8 h-8 rounded-full bg-slate-100/80 text-slate-600 flex items-center justify-center group-hover:bg-slate-200/80 transition-colors">
                                    <i data-lucide="download" class="w-4 h-4"></i>
                                </div>
                            </a>
                        `;
                }
            }

            const checkIcon = status === 'delivered'
                ? '<i data-lucide="check-check" class="w-3.5 h-3.5 text-[#53bdeb]"></i>'
                : '<i data-lucide="check" class="w-3.5 h-3.5 text-[#8696a0]"></i>';

            // Quoted message in appended bubble
            let replyHtml = '';
            const replyToInput = document.getElementById('reply-to-message-id');
            const replyToId = replyToInput ? replyToInput.value : '';
            if (replyToId) {
                const targetMsgEl = document.querySelector(`[data-msg-id="${replyToId}"]`);
                if (targetMsgEl) {
                    const targetTextEl = targetMsgEl.querySelector('p.text-sm');
                    const targetText = targetTextEl ? targetTextEl.textContent.trim() : '[Gambar/Media]';
                    const isTargetOutbound = targetMsgEl.classList.contains('justify-end') || (targetMsgEl.querySelector('.max-w-\\[75\\%\\]') && targetMsgEl.querySelector('.max-w-\\[75\\%\\]').classList.contains('bg-\\[\\#d9fdd3\\]'));

                    const contactNameEl = document.querySelector('h3.font-bold.text-slate-900');
                    const contactName = contactNameEl ? contactNameEl.textContent.trim() : 'Customer';
                    const quotedSender = isTargetOutbound ? 'Anda' : contactName;
                    const borderClass = isTargetOutbound ? 'border-emerald-600' : 'border-emerald-500';
                    const textClass = isTargetOutbound ? 'text-emerald-800' : 'text-emerald-700';

                    replyHtml = `
                            <div onclick="scrollToMessage('${replyToId}')" class="cursor-pointer mb-2 bg-black/[0.03] hover:bg-black/[0.06] border-l-4 ${borderClass} rounded-r-lg p-2 text-xs flex flex-col gap-0.5 select-none transition-colors">
                                <span class="font-semibold text-[11px] ${textClass}">${quotedSender}</span>
                                <span class="text-slate-500 text-[11px] truncate">${targetText}</span>
                            </div>`;
                }
            }

            const escapedText = text ? text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') : '';

            const bubbleHtml = `
                    <div class="flex justify-end items-center gap-2 group/msg mb-2">
                        <button type="button" class="reply-button p-2 bg-white/90 hover:bg-white text-slate-500 hover:text-emerald-600 shadow-sm border border-slate-200/50 rounded-full shrink-0 flex items-center justify-center w-8 h-8 order-first" 
                            onclick="setReplyTo('__TEMP_ID__')" title="Balas">
                            <i data-lucide="reply" class="w-4 h-4"></i>
                        </button>
                        <div class="max-w-[75%] md:max-w-md bg-[#d9fdd3] text-[#111b21] rounded-2xl rounded-tr-none px-4 py-2 shadow-[0_1px_0.5px_rgba(0,0,0,0.13)]">
                            ${replyHtml}
                            <p class="text-sm leading-relaxed whitespace-pre-wrap">${escapedText}</p>
                            <div class="flex items-center justify-end gap-1 mt-1 text-[10px] text-[#667781]">
                                <span>${timeStr}</span>
                                <span class="status-icon">${checkIcon}</span>
                            </div>
                            ${attachmentHtml}
                        </div>
                    </div>
                `;

            const tempContainer = document.createElement('div');
            tempContainer.innerHTML = bubbleHtml.trim();
            const bubbleElement = tempContainer.firstChild;

            const emptyState = messageContainer.querySelector('.text-center.py-12');
            if (emptyState) {
                emptyState.remove();
            }

            messageContainer.appendChild(bubbleElement);
            lucide.createIcons();
            messageContainer.scrollTop = messageContainer.scrollHeight;

            return bubbleElement;
        }

        // AJAX Message Submission
        const composerForm = document.querySelector('form[action*="send"]');

        // Enter = send, Shift+Enter = new line
        if (messageInput) {
            messageInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    if (composerForm) composerForm.dispatchEvent(new Event('submit', { cancelable: true }));
                }
            });
        }

        if (composerForm && messageInput && attachmentInput) {
            composerForm.addEventListener('submit', (e) => {
                e.preventDefault();

                const text = messageInput.value.trim();
                const hasFile = attachmentInput.files && attachmentInput.files.length > 0;

                if (!text && !hasFile) {
                    alert('Silakan ketik pesan atau pilih lampiran terlebih dahulu.');
                    return;
                }

                let fileName = '';
                let isImage = false;
                let isAudio = false;
                let fileObjectURL = null;

                if (hasFile) {
                    const file = attachmentInput.files[0];
                    fileName = file.name;
                    isImage = file.type.startsWith('image/');
                    isAudio = file.type.startsWith('audio/') ||
                        /\.(mp3|ogg|wav|webm|m4a|aac|amr|opus)$/i.test(file.name) ||
                        file.name.startsWith('voice_note_');
                    if (isAudio) isImage = false;
                    fileObjectURL = URL.createObjectURL(file);
                }

                // Instantly show message in UI
                const bubbleElement = appendMessage(text, fileName, isImage, fileObjectURL, 'pending', isAudio);

                // Get form data BEFORE resetting inputs
                const formData = new FormData(composerForm);

                // Reset composer input immediately
                messageInput.value = '';
                messageInput.style.height = '40px'; // reset textarea height
                attachmentInput.value = '';
                attachmentPreview.classList.add('hidden');
                if (window.clearReplyTo) window.clearReplyTo();

                fetch(composerForm.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(response => {
                        return response.json().then(data => {
                            if (!response.ok) {
                                throw new Error(data.error || 'Gagal mengirim pesan');
                            }
                            return data;
                        });
                    })
                    .then(data => {
                        if (data.success) {
                            if (data.message && data.message.id) {
                                bubbleElement.dataset.msgId = data.message.id;
                                const savedId = parseInt(data.message.id, 10);
                                if (savedId > lastMessageId) lastMessageId = savedId;

                                // Update reply button's onclick parameter with the real ID
                                const replyBtn = bubbleElement.querySelector('button[onclick*="setReplyTo"]');
                                if (replyBtn) {
                                    replyBtn.setAttribute('onclick', `setReplyTo('${data.message.id}')`);
                                }
                            }

                            // Update checkmark to double check (delivered)
                            const statusIconSpan = bubbleElement.querySelector('.status-icon');
                            if (statusIconSpan) {
                                statusIconSpan.innerHTML = '<i data-lucide="check-check" class="w-3.5 h-3.5 text-[#53bdeb]"></i>';
                                lucide.createIcons();
                            }
                            // Update temporary preview URLs to permanent server URLs
                            if (isAudio && data.message && data.message.attachments && data.message.attachments.length > 0) {
                                const realUrl = data.message.attachments[0].file_url;
                                const audioEl = bubbleElement.querySelector('.audio-player-el');
                                if (audioEl) {
                                    audioEl.src = realUrl;
                                    const srcEl = audioEl.querySelector('source');
                                    if (srcEl) srcEl.src = realUrl;
                                    audioEl.load();
                                }
                                const dlLink = bubbleElement.querySelector('.audio-dl-link');
                                if (dlLink) {
                                    dlLink.href = realUrl;
                                    dlLink.setAttribute('download', data.message.attachments[0].file_name || 'audio');
                                }
                            } else if (isImage && data.message && data.message.attachments && data.message.attachments.length > 0) {
                                const img = bubbleElement.querySelector('img');
                                if (img) {
                                    img.src = data.message.attachments[0].file_url;
                                    img.classList.remove('opacity-50', 'animate-pulse');
                                    const link = img.closest('a');
                                    if (link) {
                                        link.href = data.message.attachments[0].file_url;
                                        const attachmentName = data.message.attachments[0].file_name || 'image.png';
                                        link.setAttribute('download', attachmentName);
                                    }
                                }
                            } else if (!isImage && !isAudio && fileName && data.message && data.message.attachments && data.message.attachments.length > 0) {
                                const link = bubbleElement.querySelector('a');
                                if (link) {
                                    link.href = data.message.attachments[0].file_url;
                                    link.setAttribute('target', '_blank');

                                    const statusTextEl = link.querySelector('.text-slate-500');
                                    if (statusTextEl) {
                                        const ext = fileName.split('.').pop().toUpperCase() || 'DOCUMENT';
                                        statusTextEl.textContent = `${ext} • UNDUH`;
                                    }
                                }
                            }
                        } else {
                            alert('Error: ' + (data.error || 'Gagal mengirim pesan'));
                        }
                        if (fileObjectURL) {
                            URL.revokeObjectURL(fileObjectURL);
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Error: ' + err.message);
                        const statusIconSpan = bubbleElement.querySelector('.status-icon');
                        if (statusIconSpan) {
                            statusIconSpan.innerHTML = '<span class="text-rose-500 text-xs font-bold" title="Gagal terkirim">⚠️ Gagal</span>';
                        }
                        if (fileObjectURL) {
                            URL.revokeObjectURL(fileObjectURL);
                        }
                    });
            });
        }

        // Emoji Picker Handler
        const emojiBtn = document.getElementById('emoji-btn');
        const emojiPicker = document.getElementById('emoji-picker');

        if (emojiBtn && emojiPicker && messageInput) {
            emojiBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                emojiPicker.classList.toggle('hidden');
            });

            document.addEventListener('click', (e) => {
                if (!emojiPicker.contains(e.target) && e.target !== emojiBtn && !emojiBtn.contains(e.target)) {
                    emojiPicker.classList.add('hidden');
                }
            });

            emojiPicker.querySelectorAll('.emoji-item').forEach(btn => {
                btn.addEventListener('click', () => {
                    const startPos = messageInput.selectionStart || 0;
                    const endPos = messageInput.selectionEnd || 0;
                    const text = messageInput.value;
                    const emoji = btn.textContent;
                    messageInput.value = text.substring(0, startPos) + emoji + text.substring(endPos);
                    messageInput.focus();
                    messageInput.selectionStart = messageInput.selectionEnd = startPos + emoji.length;
                    autoGrowTextarea();
                });
            });
        }

        // Lightbox modal logic
        const lightbox = document.getElementById('image-lightbox');
        const lightboxImg = document.getElementById('lightbox-img');
        const closeLightboxBtn = document.getElementById('close-lightbox-btn');
        const downloadLightboxBtn = document.getElementById('download-lightbox-btn');
        let pendingLightboxSrc = null;

        if (lightbox) {
            document.body.appendChild(lightbox);
        }

        if (typeof window.__nexabotAppInstalled === 'undefined') {
            window.__nexabotAppInstalled = false;
        }

        function openLightbox(src) {
            if (!src || src === '#') return;
            lightboxImg.src = src;
            pendingLightboxSrc = src;
            lightbox.classList.remove('hidden');
            setTimeout(() => lightbox.classList.remove('opacity-0'), 10);
        }

        if (lightbox && lightboxImg && closeLightboxBtn) {
            if (messageContainer) {
                messageContainer.addEventListener('click', (e) => {
                    const imgLink = e.target.closest('a[data-lightbox="true"]');
                    if (!imgLink) return;
                    e.preventDefault();
                    const src = imgLink.getAttribute('href') || '';
                    if (!src || src === '#') return;
                    openLightbox(src);
                });
            }

            const closeLightbox = () => {
                lightbox.classList.add('opacity-0');
                setTimeout(() => {
                    lightbox.classList.add('hidden');
                    lightboxImg.src = '';
                }, 300);
            };

            closeLightboxBtn.addEventListener('click', closeLightbox);
            lightbox.addEventListener('click', (e) => {
                if (e.target === lightbox) {
                    closeLightbox();
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !lightbox.classList.contains('hidden')) {
                    closeLightbox();
                }
            });

            if (downloadLightboxBtn) {
                downloadLightboxBtn.addEventListener('click', () => {
                    if (!pendingLightboxSrc) return;
                    const a = document.createElement('a');
                    a.href = pendingLightboxSrc;
                    a.download = 'image.png';
                    a.target = '_blank';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                });
            }
        }

        // ═══════════════════════════════════════════════════════════════
        //  AUTO POLLING — Sidebar Conversations (every 5 seconds)
        // ═══════════════════════════════════════════════════════════════
        const convList = document.getElementById('conversation-list');

        function buildConvParams() {
            const p = new URLSearchParams();
            p.set('filter', CURRENT_FILTER);
            if (CURRENT_SEARCH) p.set('search', CURRENT_SEARCH);
            if (CURRENT_DEVICE) p.set('device', CURRENT_DEVICE);
            return p.toString();
        }

        function renderConvItem(c) {
            const initials = (c.contact_name || 'C').trim().split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
            const avatarHtml = c.contact_avatar
                ? `<img src="${c.contact_avatar}" class="h-full w-full object-cover" alt="${c.contact_name}">`
                : `<div class="h-full w-full bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white font-bold text-sm">${initials}</div>`;
            const dotHtml = c.unread_count > 0
                ? `<span class="absolute top-0 right-0 w-2.5 h-2.5 bg-emerald-500 rounded-full border border-white"></span>` : '';
            const badgeHtml = c.unread_count > 0
                ? `<span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-full">${c.unread_count}</span>` : '';
            const pinIcon = c.is_pinned ? `<i data-lucide="pin" class="w-3.5 h-3.5 text-emerald-600 fill-emerald-600 shrink-0"></i>` : '';
            const muteIcon = c.is_muted ? `<i data-lucide="bell-off" class="w-3.5 h-3.5 text-amber-500 fill-amber-500 shrink-0"></i>` : '';
            const archIcon = c.is_archived ? `<i data-lucide="archive" class="w-3.5 h-3.5 text-blue-600 fill-blue-600 shrink-0"></i>` : '';
            const aiPauseBadge = c.is_ai_paused ? `<span class="inline-flex items-center px-1 py-0.5 text-[9px] font-semibold bg-amber-50 text-amber-600 border border-amber-200/60 rounded shrink-0 select-none">Jeda AI</span>` : '';

            const deviceBadgeHtml = c.device_name
                ? `<span class="inline-flex items-center gap-0.5 px-1 py-0.5 text-[9px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60 rounded shrink-0 select-none">
                        <i data-lucide="smartphone" class="w-2.5 h-2.5"></i>
                        ${c.device_name}
                       </span>`
                : '';

            const isActive = ACTIVE_CONVERSATION_ID && c.id === ACTIVE_CONVERSATION_ID;
            const href = `/dashboard/inbox/${c.id}`;

            return `
                    <a href="${href}" data-conv-id="${c.id}"
                        class="px-4 py-3 border-b border-slate-50 ${isActive ? 'bg-emerald-50/60' : 'hover:bg-slate-50'} transition flex items-start gap-3 group">
                        <div class="relative h-10 w-10 rounded-full shrink-0 overflow-hidden">
                            ${avatarHtml}
                            ${dotHtml}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="font-bold text-sm text-slate-900 flex items-center gap-1.5 min-w-0 w-full">
                                    <span class="truncate">${c.contact_name}</span>
                                    ${pinIcon}${muteIcon}${archIcon}${aiPauseBadge}
                                </h4>
                                <span class="text-xs text-slate-400 shrink-0">${c.last_message_human}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2 mt-0.5">
                                <p class="text-xs text-slate-500 truncate">${c.contact_phone}</p>
                                ${deviceBadgeHtml}
                            </div>
                            <p class="text-xs text-slate-600 truncate mt-1">${c.last_message || 'Tidak ada pesan'}</p>
                        </div>
                        ${badgeHtml}
                    </a>`;
        }

        async function pollConversationList() {
            if (!convList) return;
            try {
                const res = await fetch(`${POLL_CONVERSATIONS_URL}?${buildConvParams()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                if (!res.ok) {
                    console.warn('Poll conversations failed:', res.status);
                    return;
                }
                const conversations = await res.json();

                // Build a map of current items by id
                const existing = {};
                convList.querySelectorAll('a[data-conv-id]').forEach(el => {
                    existing[el.dataset.convId] = el;
                });

                let changed = false;

                conversations.forEach((c, idx) => {
                    let el = existing[c.id];
                    const newHtml = renderConvItem(c).trim();

                    if (!el) {
                        // New conversation: prepend
                        const tmp = document.createElement('div');
                        tmp.innerHTML = newHtml;
                        el = tmp.firstElementChild;
                        convList.insertBefore(el, convList.children[idx] || null);
                        changed = true;
                    } else {
                        // Existing: update unread badge and last message in-place if changed
                        const unreadBadge = el.querySelector('.bg-emerald-100');
                        if (c.unread_count > 0 && !unreadBadge) {
                            // Update in-place cheaply
                            const tmp = document.createElement('div');
                            tmp.innerHTML = newHtml;
                            const replacement = tmp.firstElementChild;
                            el.replaceWith(replacement);
                            el = replacement;
                            changed = true;
                        } else if (unreadBadge && c.unread_count === 0) {
                            unreadBadge.remove();
                        }
                        // Update last message time text
                        const timeEl = el.querySelector('.text-slate-400');
                        if (timeEl) timeEl.textContent = c.last_message_human;
                        const msgEl = el.querySelectorAll('p.text-xs')[1];
                        if (msgEl) msgEl.textContent = c.last_message || 'Tidak ada pesan';
                    }

                    const targetEl = convList.children[idx];
                    if (targetEl !== el) {
                        convList.insertBefore(el, targetEl || null);
                        changed = true;
                    }
                });

                if (changed && typeof lucide !== 'undefined') lucide.createIcons();
            } catch (err) {
                console.warn('Poll conversations error:', err);
            }
        }

        // Start sidebar polling every 5 seconds
        setInterval(pollConversationList, 5000);

        // ═══════════════════════════════════════════════════════════════
        //  AUTO POLLING — Active Message Thread (every 3 seconds)
        // ═══════════════════════════════════════════════════════════════

        // Track the highest message ID we've seen so far
        let lastMessageId = 0;
        if (messageContainer) {
            const allBubbles = messageContainer.querySelectorAll('[data-msg-id]');
            allBubbles.forEach(b => {
                const id = parseInt(b.dataset.msgId, 10);
                if (id > lastMessageId) lastMessageId = id;
            });
        }

        function renderMessageBubble(m) {
            const isOutbound = m.direction === 'outbound';
            const side = isOutbound ? 'justify-end' : 'justify-start';
            const bubble = isOutbound
                ? 'bg-[#d9fdd3] rounded-2xl rounded-tr-none'
                : 'bg-white rounded-2xl rounded-tl-none';
            const checkIcon = isOutbound
                ? (m.status === 'delivered'
                    ? `<i data-lucide="check-check" class="w-3.5 h-3.5 text-[#53bdeb]"></i>`
                    : `<i data-lucide="check" class="w-3.5 h-3.5 text-[#8696a0]"></i>`)
                : '';

            let attHtml = '';
            if (m.attachments && m.attachments.length > 0) {
                m.attachments.forEach(a => {
                    if (a.is_image) {
                        attHtml += `
                                <a href="${a.file_url}" data-lightbox="true" download="${a.file_name}" class="block relative group overflow-hidden rounded-xl mt-1.5 max-w-[240px] border border-slate-200/50 shadow-sm">
                                    <img src="${a.file_url}" class="max-w-full max-h-[180px] object-cover hover:scale-105 transition-transform duration-300">
                                </a>`;
                    } else if (a.is_audio) {
                        attHtml += `
                                <div class="mt-2 flex items-center gap-2" style="max-width:320px;">
                                    <audio controls preload="metadata" class="flex-1 rounded-xl focus:outline-none" style="height:36px; min-width:200px;">
                                        <source src="${a.file_url}" type="${a.mime_type || 'audio/ogg'}">
                                    </audio>
                                    <a href="${a.file_url}" download="${a.file_name || 'audio'}" title="Download Audio"
                                        class="flex-shrink-0 w-8 h-8 flex items-center justify-center rounded-full bg-emerald-50 text-emerald-600 hover:bg-emerald-100 hover:text-emerald-700 transition-colors shadow-sm border border-emerald-100">
                                        <i data-lucide="download" class="w-4 h-4"></i>
                                    </a>
                                </div>`;
                    } else {
                        const ext = (a.file_name || '').split('.').pop().toUpperCase() || 'DOC';
                        attHtml += `
                                <a href="${a.file_url}" target="_blank" class="flex items-center gap-3 p-3 rounded-xl border border-slate-200/60 bg-white/70 hover:bg-slate-50 transition-all shadow-sm max-w-[240px] group mt-2">
                                    <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                        <i data-lucide="file-text" class="w-5 h-5"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-semibold text-slate-800 truncate">${a.file_name}</p>
                                        <p class="text-[10px] text-slate-500 mt-0.5 uppercase">${ext} • ${a.file_size}</p>
                                    </div>
                                    <div class="flex-shrink-0 w-8 h-8 rounded-full bg-slate-100/80 text-slate-600 flex items-center justify-center">
                                        <i data-lucide="download" class="w-4 h-4"></i>
                                    </div>
                                </a>`;
                    }
                });
            }

            // Handle quoted message
            let replyHtml = '';
            if (m.reply_to_message) {
                const contactNameEl = document.querySelector('h3.font-bold.text-slate-900');
                const contactName = contactNameEl ? contactNameEl.textContent.trim() : 'Customer';
                const quotedSender = m.reply_to_message.is_outbound ? 'Anda' : contactName;
                const borderClass = m.reply_to_message.is_outbound ? 'border-emerald-600' : 'border-emerald-500';
                const textClass = m.reply_to_message.is_outbound ? 'text-emerald-800' : 'text-emerald-700';
                const quotedText = m.reply_to_message.text || '[Gambar/Media]';

                replyHtml = `
                        <div onclick="scrollToMessage('${m.reply_to_message_id}')" class="cursor-pointer mb-2 bg-black/[0.03] hover:bg-black/[0.06] border-l-4 ${borderClass} rounded-r-lg p-2 text-xs flex flex-col gap-0.5 select-none transition-colors">
                            <span class="font-semibold text-[11px] ${textClass}">${quotedSender}</span>
                            <span class="text-slate-500 text-[11px] truncate">${quotedText}</span>
                        </div>`;
            }

            // Reply button on hover
            const replyButton = `
                    <button type="button" class="reply-button p-2 bg-white/90 hover:bg-white text-slate-500 hover:text-emerald-600 shadow-sm border border-slate-200/50 rounded-full shrink-0 flex items-center justify-center w-8 h-8 ${isOutbound ? 'order-first' : ''}" 
                        onclick="setReplyTo('${m.id}')" title="Balas">
                        <i data-lucide="reply" class="w-4 h-4"></i>
                    </button>`;

            // Determine if text should be hidden (pure audio/image attachment messages with placeholder text)
            const AUDIO_PLACEHOLDERS = ['[Customer mengirim audio]', '[Audio]', '[customer mengirim audio]'];
            const hasAudioOnly = m.attachments && m.attachments.length > 0 && m.attachments.every(a => a.is_audio);
            const isPlaceholderText = !m.message_text || AUDIO_PLACEHOLDERS.some(p => (m.message_text || '').includes(p));
            const hideText = hasAudioOnly && isPlaceholderText;

            const escapedText = m.message_text ? m.message_text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') : '';
            const messageBodyHtml = (m.message_type === 'revoke')
                ? `<p class="text-sm leading-relaxed italic text-slate-400 flex items-center gap-1.5"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg> Pesan ini telah dihapus</p>`
                : (hideText ? '' : `<p class="text-sm leading-relaxed whitespace-pre-wrap">${escapedText}</p>`);

            return `
                    <div class="flex ${side} items-center gap-2 group/msg mb-2" data-msg-id="${m.id}">
                        <div class="max-w-[75%] md:max-w-md ${bubble} text-[#111b21] px-4 py-2 shadow-[0_1px_0.5px_rgba(0,0,0,0.13)]">
                            ${replyHtml}
                            ${messageBodyHtml}
                            <div class="flex items-center justify-end gap-1 mt-1 text-[10px] text-[#667781]">
                                <span>${m.created_at}</span>
                                ${checkIcon}
                            </div>
                            ${attHtml}
                        </div>
                        ${replyButton}
                    </div>`;
        }

        async function pollNewMessages() {
            if (!POLL_MESSAGES_URL || !messageContainer) return;
            try {
                const res = await fetch(`${POLL_MESSAGES_URL}?after=${lastMessageId}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                if (!res.ok) {
                    console.warn('Poll messages failed:', res.status);
                    return;
                }
                const messages = await res.json();
                if (!messages || messages.length === 0) return;

                let changed = false;

                messages.forEach(m => {
                    // --- Handle REVOKED messages (in-place update) ---
                    if (m.is_revoked || m.message_type === 'revoke') {
                        const existingBubble = messageContainer.querySelector(`[data-msg-id="${m.id}"]`);
                        if (existingBubble) {
                            // Replace the message text paragraph with deleted indicator
                            const pEl = existingBubble.querySelector('p.text-sm');
                            if (pEl && !pEl.classList.contains('italic')) {
                                pEl.className = 'text-sm leading-relaxed italic text-slate-400 flex items-center gap-1.5';
                                pEl.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg> Pesan ini telah dihapus`;
                                // Remove attachments if any
                                const attContainer = existingBubble.querySelector('.mt-2.space-y-1');
                                if (attContainer) attContainer.remove();
                                changed = true;
                            }
                        }
                        // Don't advance lastMessageId for revoke messages so new ones still come through
                        return;
                    }

                    // --- Handle NEW messages ---
                    if (m.id > lastMessageId) lastMessageId = m.id;

                    const alreadyExists = messageContainer.querySelector(`[data-msg-id="${m.id}"]`);
                    if (!alreadyExists) {
                        const tmp = document.createElement('div');
                        tmp.innerHTML = renderMessageBubble(m).trim();
                        messageContainer.appendChild(tmp.firstElementChild);
                        changed = true;
                    }
                });

                // Update lastMessageId from all messages
                messages.forEach(m => {
                    if (!m.is_revoked && m.id > lastMessageId) lastMessageId = m.id;
                });

                if (changed) {
                    lucide.createIcons();
                    messageContainer.scrollTop = messageContainer.scrollHeight;
                    // Also refresh sidebar since the latest message changed
                    pollConversationList();
                }
            } catch (err) {
                console.warn('Poll messages error:', err);
            }
        }

        // Reply System Functions
        window.setReplyTo = function (messageId) {
            const msgElement = document.querySelector(`[data-msg-id="${messageId}"]`);
            if (!msgElement) return;
            const textElement = msgElement.querySelector('p.text-sm');
            const text = textElement ? textElement.textContent.trim() : '[Gambar/Media]';

            const replyInput = document.getElementById('reply-to-message-id');
            const replyPreview = document.getElementById('reply-preview');
            const replyPreviewText = document.getElementById('reply-preview-text');

            if (replyInput && replyPreview && replyPreviewText) {
                replyInput.value = messageId;
                replyPreviewText.textContent = text;
                replyPreview.classList.remove('hidden');

                // Focus message input
                if (messageInput) {
                    messageInput.focus();
                }
            }
        };

        window.clearReplyTo = function () {
            const replyInput = document.getElementById('reply-to-message-id');
            const replyPreview = document.getElementById('reply-preview');
            const replyPreviewText = document.getElementById('reply-preview-text');

            if (replyInput && replyPreview && replyPreviewText) {
                replyInput.value = '';
                replyPreviewText.textContent = '';
                replyPreview.classList.add('hidden');
            }
        };

        window.scrollToMessage = function (id) {
            const el = document.querySelector(`[data-msg-id="${id}"]`);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                // Flash highlight effect
                const bubble = el.querySelector('.max-w-\\[75\\%\\]') || el.querySelector('.max-w-md');
                if (bubble) {
                    bubble.classList.add('ring-4', 'ring-emerald-500/40', 'transition-all', 'duration-300');
                    setTimeout(() => {
                        bubble.classList.remove('ring-4', 'ring-emerald-500/40');
                    }, 1500);
                }
            }
        };

        const removeReplyBtn = document.getElementById('remove-reply-btn');
        if (removeReplyBtn) {
            removeReplyBtn.addEventListener('click', window.clearReplyTo);
        }

        // Start message thread polling every 3 seconds
        if (POLL_MESSAGES_URL) {
            setInterval(pollNewMessages, 3000);
        }
    </script>
@endsection