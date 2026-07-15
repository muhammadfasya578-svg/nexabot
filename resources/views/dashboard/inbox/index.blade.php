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
            /* Lock page scroll on mobile */
            html, body {
                height: 100% !important;
                min-height: 100% !important;
                overflow: hidden !important;
            }

            /* Make the active chat card/sidebar fixed below the main header */
            html body main.flex-1.overflow-y-auto>div.grid>div:not(.hidden) {
                position: fixed !important;
                top: 5rem !important; /* height of header (h-20 is 5rem) */
                bottom: 0 !important;
                left: 0 !important;
                right: 0 !important;
                height: calc(100vh - 5rem) !important; /* fallback */
                height: calc(100dvh - 5rem) !important;
                display: flex !important;
                flex-direction: column !important;
                overflow: hidden !important;
                z-index: 30 !important;
                background-color: white !important;
                border-radius: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }

            /* Ensure chat panel flex column fills correctly */
            html body main.flex-1.overflow-y-auto>div.grid>div.flex.flex-col {
                display: flex !important;
                flex-direction: column !important;
                overflow: hidden !important;
            }

            /* Message thread scrollable area should grow */
            #message-thread-container {
                flex: 1 1 0% !important;
                min-height: 0 !important;
                overflow-y: auto !important;
            }

            /* Composer form must NOT shrink — always visible at bottom */
            #message-thread-container ~ form {
                flex-shrink: 0 !important;
                /* Respect Android navigation bar / home indicator */
                padding-bottom: max(1rem, env(safe-area-inset-bottom)) !important;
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
                <div class="p-3 sm:p-4 border-b border-slate-100 flex items-center justify-between gap-2 shrink-0 bg-white z-10">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1 mr-2">
                        <a href="{{ route('dashboard.inbox') }}"
                            class="lg:hidden p-2 hover:bg-slate-50 rounded-lg transition text-slate-500 shrink-0">
                            <i data-lucide="arrow-left" class="w-5 h-5"></i>
                        </a>
                        <div class="h-10 w-10 rounded-full overflow-hidden shrink-0 border border-slate-100">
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
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-slate-900 text-sm sm:text-base truncate leading-tight" title="{{ $activeConversation->contact->name }}">
                                {{ $activeConversation->contact->name }}
                            </h3>
                            <div class="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[10px] sm:text-xs text-slate-500 mt-0.5 leading-none">
                                <span class="font-medium shrink-0">{{ $activeConversation->contact->display_phone }}</span>
                                @if($activeConversation->is_ai_paused || $activeConversation->device)
                                    <span class="text-slate-300 select-none shrink-0">•</span>
                                @endif
                                @if($activeConversation->is_ai_paused)
                                    <span class="inline-flex items-center gap-0.5 text-[9px] font-semibold text-amber-600 bg-amber-50 dark:bg-amber-950/20 px-1.5 py-0.5 rounded border border-amber-200/50 shrink-0">
                                        <span class="w-1 h-1 rounded-full bg-amber-500"></span>
                                        AI Jeda
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-0.5 text-[9px] font-semibold text-emerald-600 bg-emerald-50 dark:bg-emerald-950/20 px-1.5 py-0.5 rounded border border-emerald-200/50 shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        AI Aktif
                                    </span>
                                @endif
                                @if($activeConversation->device)
                                    <span class="text-slate-300 select-none shrink-0">•</span>
                                    <span class="inline-flex items-center gap-0.5 text-[9px] font-semibold text-slate-600 bg-slate-50 px-1.5 py-0.5 rounded border border-slate-200/50 max-w-[120px] shrink-0" title="Device: {{ $activeConversation->device->phone_number }}">
                                        <i data-lucide="smartphone" class="w-2.5 h-2.5 text-slate-450"></i>
                                        <span class="truncate">{{ $activeConversation->device->profile_name ?: $activeConversation->device->session_name }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                        <div class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 select-none shrink-0"
                             title="Nyalakan/matikan Saran Balasan AI (Asisten CS)">
                             <i data-lucide="sparkles" class="w-3 h-3 text-emerald-500 animate-pulse shrink-0"></i>
                             <span class="hidden sm:inline">Asisten CS</span>
                             <label class="relative inline-flex items-center cursor-pointer ml-1">
                                  <input type="checkbox" id="toggle-inbox-suggestions" class="sr-only peer">
                                  <div class="w-6 h-3.5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[1px] after:left-[1px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-2.5 after:w-2.5 after:transition-all peer-checked:bg-emerald-600"></div>
                             </label>
                        </div>

                        <!-- Dropdown Actions Menu using Alpine.js -->
                        <div x-data="{ open: false }" class="relative inline-block text-left">
                            <button @click="open = !open" @click.outside="open = false" type="button" class="p-2 hover:bg-slate-100 rounded-lg transition text-slate-500" title="Pilihan Lainnya">
                                <i data-lucide="more-vertical" class="w-5 h-5"></i>
                            </button>
                            
                            <div x-show="open"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="transform opacity-100 scale-100"
                                 x-transition:leave-end="transform opacity-0 scale-95"
                                 class="absolute right-0 mt-2 w-48 origin-top-right rounded-xl bg-white border border-slate-100 shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none z-50 py-1"
                                 style="display: none;">
                                
                                <form action="{{ route('dashboard.inbox.toggle-pin', $activeConversation) }}" method="POST" class="block w-full">
                                    @csrf
                                    <button type="submit" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition text-left">
                                        <i data-lucide="pin" class="w-4 h-4 {{ $activeConversation->is_pinned ? 'text-emerald-600 fill-emerald-600' : 'text-slate-500' }}"></i>
                                        <span>{{ $activeConversation->is_pinned ? 'Batal Pin' : 'Sematkan Chat' }}</span>
                                    </button>
                                </form>

                                <form action="{{ route('dashboard.inbox.toggle-mute', $activeConversation) }}" method="POST" class="block w-full">
                                    @csrf
                                    <button type="submit" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition text-left">
                                        <i data-lucide="bell-off" class="w-4 h-4 {{ $activeConversation->is_muted ? 'text-amber-500 fill-amber-500' : 'text-slate-500' }}"></i>
                                        <span>{{ $activeConversation->is_muted ? 'Batal Bisukan' : 'Bisukan Chat' }}</span>
                                    </button>
                                </form>

                                <form action="{{ $activeConversation->is_archived ? route('dashboard.inbox.unarchive', $activeConversation) : route('dashboard.inbox.archive', $activeConversation) }}" method="POST" class="block w-full">
                                    @csrf
                                    <button type="submit" class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition text-left">
                                        <i data-lucide="archive" class="w-4 h-4 {{ $activeConversation->is_archived ? 'text-blue-600 fill-blue-600' : 'text-slate-500' }}"></i>
                                        <span>{{ $activeConversation->is_archived ? 'Batal Arsipkan' : 'Arsipkan Chat' }}</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Messages --}}
                <div id="message-thread-container" class="flex-1 overflow-y-auto p-4 space-y-6"
                    style="background-color: #efeae2; background-image: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png'); background-repeat: repeat; background-size: 360px;">
                    @forelse($messages as $message)
                        @if($message->message_type === 'note')
                            <div class="flex justify-center w-full my-1.5" data-msg-id="{{ $message->id }}">
                                <div class="max-w-[85%] md:max-w-md bg-amber-50/95 backdrop-blur-sm border border-amber-200/80 text-amber-900 rounded-2xl px-4 py-2.5 shadow-sm text-xs flex flex-col gap-1">
                                    <div class="flex items-center gap-1.5 font-bold text-amber-800">
                                        <i data-lucide="sticky-note" class="w-3.5 h-3.5 shrink-0"></i>
                                        <span>Catatan Internal: {{ $message->user->name ?? 'Agen' }}</span>
                                    </div>
                                    <p class="leading-relaxed whitespace-pre-wrap text-slate-700 text-sm mt-0.5">{{ $message->message_text }}</p>
                                    <span class="text-[9px] text-amber-600/80 text-right mt-1">{{ $message->created_at->format('H:i') }}</span>
                                </div>
                            </div>
                        @else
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
                                                    {{-- Custom WhatsApp-style Voice Note Player --}}
                                                    <div class="mt-2">
                                                        @php
                                                            $avatarUrl = $message->isOutbound() 
                                                                ? ($message->user->avatar ?? 'https://www.gravatar.com/avatar/' . md5(strtolower(trim($message->user->email ?? ''))) . '?d=mp') 
                                                                : ($activeConversation->contact->profile_picture ?? 'https://www.gravatar.com/avatar/?d=mp');
                                                            $unplayedClass = $message->isOutbound() ? 'bg-emerald-700/30' : 'bg-slate-300';
                                                        @endphp
                                                        <div class="custom-voice-note-player flex items-center gap-2 py-2 px-3 rounded-2xl select-none max-w-[280px]" data-src="{{ $attachment->file_url }}" style="direction: ltr;">
                                                            <audio class="hidden-native-audio" src="{{ $attachment->file_url }}" preload="metadata"></audio>
                                                            
                                                            <div class="relative flex-shrink-0 w-10 h-10">
                                                                <img class="w-full h-full rounded-full object-cover border border-white/10" src="{{ $avatarUrl }}" alt="Avatar" onerror="this.onerror=null; this.src='https://www.gravatar.com/avatar/?d=mp';">
                                                                <div class="absolute bottom-0 right-0 w-4 h-4 bg-emerald-600 rounded-full flex items-center justify-center border border-white dark:border-slate-800">
                                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="w-2.5 h-2.5 text-white">
                                                                        <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/>
                                                                        <path d="M19 10v1a7 7 0 0 1-14 0v-1"/>
                                                                        <line x1="12" x2="12" y1="19" y2="22"/>
                                                                    </svg>
                                                                </div>
                                                            </div>
                                                            
                                                            <button type="button" class="play-pause-btn flex-shrink-0 w-8 h-8 flex items-center justify-center text-slate-650 hover:scale-105 transition-transform focus:outline-none">
                                                                <svg class="play-icon w-5 h-5 fill-current" viewBox="0 0 24 24">
                                                                    <path d="M8 5v14l11-7z"/>
                                                                </svg>
                                                                <svg class="pause-icon w-5 h-5 fill-current hidden" viewBox="0 0 24 24">
                                                                    <path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/>
                                                                </svg>
                                                            </button>
                                                            
                                                            <div class="flex-1 min-w-0 flex flex-col justify-center">
                                                                <div class="waveform-progress-container relative h-5 flex items-center cursor-pointer">
                                                                    <div class="custom-waveform flex items-end gap-[1.5px] w-full h-[14px]">
                                                                        @foreach([15, 30, 45, 20, 35, 60, 80, 50, 40, 65, 90, 75, 45, 60, 85, 95, 55, 30, 45, 60, 40, 35, 25, 15, 10] as $h)
                                                                            <div class="waveform-bar w-[2.5px] rounded-full {{ $unplayedClass }} transition-colors duration-100" style="height: {{ $h }}%;"></div>
                                                                        @endforeach
                                                                    </div>
                                                                    <div class="slider-dot absolute w-2.5 h-2.5 bg-sky-500 rounded-full shadow-sm -ml-1 pointer-events-none transition-all duration-75" style="left: 0%;"></div>
                                                                </div>
                                                                <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5 vn-duration">0:00</div>
                                                            </div>

                                                            {{-- Download button inside the player to prevent overflow on mobile --}}
                                                            <a href="{{ $attachment->file_url }}" download="{{ $attachment->file_name ?: 'audio' }}"
                                                                title="Download Audio"
                                                                class="flex-shrink-0 w-6 h-6 flex items-center justify-center rounded-full text-slate-400 hover:text-emerald-600 transition-colors">
                                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                                                    <polyline points="7 10 12 15 17 10"/>
                                                                    <line x1="12" x2="12" y1="15" y2="3"/>
                                                                </svg>
                                                            </a>
                                                        </div>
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
                        @endif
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

                    {{-- Mode Switcher: WhatsApp vs Catatan Internal --}}
                    <div class="flex items-center gap-1.5 border-b border-slate-100/80 pb-2 select-none">
                        <button type="button" id="mode-whatsapp" class="px-2.5 py-1 text-[11px] font-bold rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200/50 flex items-center gap-1 transition-all duration-200 shadow-sm" title="Kirim Pesan ke WhatsApp Customer">
                            <i data-lucide="message-square" class="w-3 h-3"></i> WhatsApp
                        </button>
                        <button type="button" id="mode-note" class="px-2.5 py-1 text-[11px] font-bold rounded-full bg-slate-50 text-slate-500 border border-slate-200/20 hover:bg-slate-100/60 flex items-center gap-1 transition-all duration-200" title="Catatan Tim Internal (Hanya dilihat oleh Agen)">
                            <i data-lucide="sticky-note" class="w-3 h-3"></i> Catatan Internal
                        </button>
                        <input type="hidden" name="message_type" id="composer-message-type" value="text">
                    </div>

                    {{-- AI Reply Suggestions --}}
                    <div id="ai-suggestions-container" class="hidden space-y-2 border-b border-slate-50 pb-2">
                        <div class="flex items-center gap-1.5 text-xs text-emerald-600 font-semibold select-none">
                            <i data-lucide="sparkles" class="w-3.5 h-3.5 text-emerald-500 animate-pulse"></i>
                            <span>Saran Balasan AI:</span>
                            <button type="button" id="refresh-ai-suggestions" class="ml-auto text-[10px] text-slate-400 hover:text-emerald-600 flex items-center gap-0.5" title="Muat ulang saran">
                                <i data-lucide="rotate-ccw" class="w-3 h-3"></i> Muat Ulang
                            </button>
                        </div>
                        <div id="ai-suggestions-list" class="flex flex-wrap gap-2 py-1">
                            {{-- Suggestions pills will go here --}}
                        </div>
                    </div>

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
                        <div class="flex-1 min-w-0 h-5 flex items-center">
                            <canvas id="recording-waveform" class="w-full h-full block" style="min-width: 120px;"></canvas>
                        </div>
                        <button type="button" id="cancel-recording-btn" class="text-rose-400 hover:text-rose-600 p-1 rounded">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>

                    <div class="flex items-end gap-1.5 sm:gap-3">
                        {{-- Hidden file input (supports image, doc, audio) --}}
                        <input type="file" id="attachment-input" name="attachment" class="hidden"
                            accept="image/*,audio/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">

                        <button type="button" id="paperclip-btn" class="p-1.5 sm:p-2 hover:bg-slate-50 rounded-lg transition shrink-0"
                            title="Tambah Lampiran">
                            <i data-lucide="paperclip" class="w-4 h-4 text-slate-500"></i>
                        </button>

                        <textarea name="message" id="message-input" placeholder="Ketik pesan..." rows="1"
                            class="flex-1 px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl border border-slate-200 text-sm placeholder-slate-400 focus:outline-none focus:border-emerald-500 resize-none overflow-y-auto max-h-32 transition-all duration-150"
                            style="min-height: 38px; height: 38px;"></textarea>

                        {{-- Emoji Button with Popover --}}
                        <div class="relative shrink-0">
                            <button type="button" id="emoji-btn" class="p-1.5 sm:p-2 hover:bg-slate-50 rounded-lg transition"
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

                        {{-- Quick Replies / Canned Replies Button --}}
                        <div class="relative shrink-0" id="quick-reply-wrapper">
                            <button type="button" id="quick-reply-btn" class="p-1.5 sm:p-2 hover:bg-slate-50 rounded-lg transition"
                                title="Balasan Cepat (Canned Reply)">
                                <i data-lucide="zap" class="w-4 h-4 text-slate-500"></i>
                            </button>
                            {{-- Canned Replies Popover --}}
                            <div id="quick-reply-picker"
                                class="hidden absolute bottom-12 right-0 bg-white border border-slate-200 rounded-xl shadow-lg p-3 w-72 z-50 flex flex-col gap-2">
                                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                    <span class="text-xs font-semibold text-slate-600">Balasan Cepat</span>
                                    <button type="button" id="manage-canned-replies-btn" class="text-[10px] text-emerald-600 hover:text-emerald-700 font-bold flex items-center gap-0.5">
                                        <i data-lucide="plus-circle" class="w-3 h-3"></i> Kelola
                                    </button>
                                </div>
                                <div id="canned-replies-list" class="max-h-48 overflow-y-auto space-y-1 py-1">
                                    <div class="text-center py-4 text-xs text-slate-400">Loading...</div>
                                </div>
                            </div>
                        </div>

                        {{-- Mic / Stop recording button --}}
                        <button type="button" id="mic-btn" class="p-1.5 sm:p-2 hover:bg-slate-50 rounded-lg transition shrink-0"
                            title="Rekam Audio">
                            <i data-lucide="mic" class="w-4 h-4 text-slate-500" id="mic-icon"></i>
                        </button>

                        <button type="submit" id="send-btn"
                            class="p-1.5 sm:p-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition shrink-0">
                            <i data-lucide="send" class="w-4 h-4"></i>
                        </button>

                        {{-- Send recorded audio button (hidden by default) --}}
                        <button type="button" id="send-audio-btn"
                            class="hidden p-1.5 sm:p-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition shrink-0"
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
        class="hidden fixed inset-0 bg-slate-900/90 backdrop-blur-sm z-[9999] items-center justify-center p-4 transition-all duration-300 opacity-0 pointer-events-none">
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
    </div>


    <div id="canned-replies-modal" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-[9998] items-center justify-center p-4 transition-opacity duration-300 opacity-0 pointer-events-none">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden flex flex-col max-h-[90vh] transform scale-95 transition-transform duration-300">
            {{-- Modal Header --}}
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="p-2 bg-emerald-50 text-emerald-600 rounded-lg">
                        <i data-lucide="zap" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-bold text-slate-800 text-lg">Kelola Balasan Cepat</h3>
                </div>
                <button type="button" id="close-canned-modal-btn" class="p-1.5 hover:bg-slate-50 text-slate-400 hover:text-slate-600 rounded-lg transition-colors">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            {{-- Modal Content (Split: Add New Form & Existing List) --}}
            <div class="p-6 overflow-y-auto space-y-6 flex-1">
                {{-- Form: Add New --}}
                <form id="add-canned-form" class="space-y-4 bg-slate-50/70 p-4 rounded-xl border border-slate-200/50">
                    <div class="font-semibold text-xs text-slate-600 uppercase tracking-wider">Tambah Baru</div>
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Shortcut (Kata Kunci)</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2.5 text-slate-400 text-sm font-bold font-sans">/</span>
                                <input type="text" id="canned-shortcut" placeholder="contoh: salam" class="w-full pl-6 pr-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:border-emerald-500 font-sans" required>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1">Gunakan huruf kecil, angka, atau tanda hubung (-). Ketik "/" di chat untuk memicu.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Pesan Balasan</label>
                            <textarea id="canned-text" rows="3" placeholder="Tulis isi pesan balasan cepat..." class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:border-emerald-500 resize-none" required></textarea>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-lg transition shadow-sm flex items-center gap-1">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i> Simpan Balasan
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Existing List --}}
                <div class="space-y-3">
                    <div class="font-semibold text-xs text-slate-600 uppercase tracking-wider">Daftar Balasan Cepat</div>
                    <div id="canned-modal-list" class="space-y-2 max-h-64 overflow-y-auto pr-1">
                        {{-- Items dynamically appended here --}}
                        <div class="text-center py-6 text-slate-400 text-xs">Memuat daftar...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        // ── Server-side data for polling ──────────────────────────────────────────
        const POLL_CONVERSATIONS_URL = '{{ route("dashboard.inbox.poll") }}';
        const USER_ID = {{ Auth::id() }};
        @isset($activeConversation)
            const ACTIVE_CONVERSATION_ID = {{ $activeConversation->id }};
            const POLL_MESSAGES_URL = '{{ route("dashboard.inbox.poll-messages", $activeConversation) }}';
            const CUSTOMER_AVATAR_URL = "{{ $activeConversation->contact->profile_picture ?? 'https://www.gravatar.com/avatar/?d=mp' }}";
            const AGENT_AVATAR_URL = "{{ Auth::user()->avatar ?? 'https://www.gravatar.com/avatar/' . md5(strtolower(trim(Auth::user()->email))) . '?d=mp' }}";
        @else
            const ACTIVE_CONVERSATION_ID = null;
            const POLL_MESSAGES_URL = null;
            const CUSTOMER_AVATAR_URL = 'https://www.gravatar.com/avatar/?d=mp';
            const AGENT_AVATAR_URL = 'https://www.gravatar.com/avatar/?d=mp';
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
        let shouldSendAudio = false;
        let recordedVolumes = [];
        let lastSampleTime = 0;

        async function startRecording() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                audioChunks = [];
                isRecording = true;
                shouldSendAudio = false;
                recordedVolumes = [];
                lastSampleTime = Date.now();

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

                    if (!shouldSendAudio) {
                        attachmentInput.value = '';
                    } else {
                        const form = attachmentInput.closest('form');
                        if (form) {
                            form.dispatchEvent(new Event('submit', { cancelable: true }));
                        }
                    }
                };

                // Setup Web Audio API visualizer
                // Show recording UI
                recordingPreview.classList.remove('hidden');
                messageInput.classList.add('hidden');
                if (paperclipBtnEl) paperclipBtnEl.classList.add('hidden');
                if (emojiBtnEl) emojiBtnEl.classList.add('hidden');
                sendBtn.classList.add('hidden');
                sendAudioBtn.classList.remove('hidden');

                // Setup Web Audio API visualizer
                try {
                    audioContext = new (window.AudioContext || window.webkitAudioContext)();
                    if (audioContext.state === 'suspended') {
                        audioContext.resume();
                    }
                    analyser = audioContext.createAnalyser();
                    source = audioContext.createMediaStreamSource(stream);
                    source.connect(analyser);
                    analyser.fftSize = 2048;
                    dataArray = new Uint8Array(analyser.fftSize);
                    drawWaveform();
                } catch (audioErr) {
                    console.warn('AudioContext failed:', audioErr);
                }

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

            shouldSendAudio = shouldSend;
            if (!shouldSend) {
                isRecording = false; // Flag to skip sending
            }

            mediaRecorder.stop();
            resetRecordingUI();
        }

        function resetRecordingUI() {
            isRecording = false;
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

        function drawRoundedRect(ctx, x, y, w, h, r) {
            if (w < 2 * r) r = w / 2;
            if (h < 2 * r) r = h / 2;
            ctx.beginPath();
            ctx.moveTo(x + r, y);
            ctx.arcTo(x + w, y, x + w, y + h, r);
            ctx.arcTo(x + w, y + h, x, y + h, r);
            ctx.arcTo(x, y + h, x, y, r);
            ctx.arcTo(x, y, x + w, y, r);
            ctx.closePath();
            ctx.fill();
        }

        function drawWaveform() {
            if (!recordingWaveform) return;
            const canvas = recordingWaveform;
            const ctx = canvas.getContext('2d');

            function render() {
                if (!isRecording) return;
                animationFrameId = requestAnimationFrame(render);

                const width = canvas.width = canvas.offsetWidth || 300;
                const height = canvas.height = canvas.offsetHeight || 20;

                ctx.clearRect(0, 0, width, height);

                const barWidth = 4.5;
                const gap = 2.5;
                const barSpacing = barWidth + gap;
                const maxBars = Math.floor((width + gap) / barSpacing);

                // Sample volume every 100ms
                const now = Date.now();
                if (now - lastSampleTime >= 100) {
                    let volume = 0;
                    if (analyser && dataArray) {
                        analyser.getByteTimeDomainData(dataArray);
                        let sum = 0;
                        for (let i = 0; i < dataArray.length; i++) {
                            sum += Math.abs(dataArray[i] - 128);
                        }
                        const avgDev = sum / dataArray.length;
                        // Map avgDev (0 to 45) to volume (0.02 to 1.0)
                        if (avgDev < 1.0) {
                            volume = 0.02;
                        } else {
                            volume = avgDev / 40;
                            if (volume > 1.0) volume = 1.0;
                            volume = Math.pow(volume, 0.95);
                        }
                    } else {
                        // Ambient simulation (extremely quiet random fluctuation)
                        volume = 0.02 + Math.random() * 0.03;
                    }

                    // Apply smooth envelope decay to avoid unrealistic spiky drops
                    if (recordedVolumes.length > 0) {
                        const prevVolume = recordedVolumes[recordedVolumes.length - 1];
                        if (volume < prevVolume) {
                            volume = prevVolume * 0.55 + volume * 0.45;
                        }
                    }

                    recordedVolumes.push(volume);
                    lastSampleTime = now;
                }

                // If no bars recorded yet, add a tiny silent bar
                if (recordedVolumes.length === 0) {
                    recordedVolumes.push(0.02);
                }

                // Slice the volumes to show only what fits
                let displayVolumes = recordedVolumes;
                if (recordedVolumes.length > maxBars) {
                    displayVolumes = recordedVolumes.slice(recordedVolumes.length - maxBars);
                }

                // Draw the bars
                for (let i = 0; i < displayVolumes.length; i++) {
                    const volume = displayVolumes[i];
                    
                    // Height calculation: volume mapped to height (minimum 3px, max height * 0.75)
                    let displayHeight = volume * height * 1.5; // Responsive multiplier
                    displayHeight = Math.max(3, displayHeight);
                    displayHeight = Math.min(height * 0.75, displayHeight);

                    const x = i * barSpacing;
                    const y = (height - displayHeight) / 2;

                    ctx.fillStyle = '#e11d48'; // Rose-600
                    drawRoundedRect(ctx, x, y, barWidth, displayHeight, 1.5);
                }
            }
            render();
        }

        if (micBtn) {
            micBtn.addEventListener('click', () => {
                const recordingActive = mediaRecorder && mediaRecorder.state === 'recording';
                if (recordingActive) {
                    stopRecording(true);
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
            });
        }

        // Helper to append message bubble to UI instantly
        function appendMessage(text, attachmentName, isImage, attachmentUrl, status, isAudio) {
            if (!messageContainer) return null;

            const timeStr = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

            const messageTypeInput = document.getElementById('composer-message-type');
            const isNote = messageTypeInput && messageTypeInput.value === 'note';

            if (isNote) {
                const escapedText = text ? text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') : '';
                const bubbleHtml = `
                    <div class="flex justify-center w-full my-1.5" data-msg-id="__TEMP_ID__">
                        <div class="max-w-[85%] md:max-w-md bg-amber-50/90 backdrop-blur-sm border border-amber-200/80 text-amber-900 rounded-2xl px-4 py-2.5 shadow-sm text-xs flex flex-col gap-1 opacity-70 animate-pulse">
                            <div class="flex items-center gap-1.5 font-bold text-amber-800">
                                <i data-lucide="sticky-note" class="w-3.5 h-3.5 shrink-0"></i>
                                <span>Catatan Internal</span>
                            </div>
                            <p class="leading-relaxed whitespace-pre-wrap text-slate-700 text-sm mt-0.5">${escapedText}</p>
                            <span class="text-[9px] text-amber-600/80 text-right mt-1">${timeStr}</span>
                        </div>
                    </div>`;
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

            let attachmentHtml = '';
            if (attachmentName) {
                if (isAudio) {
                    const src = attachmentUrl || '#';
                    const waveHeights = [15, 30, 45, 20, 35, 60, 80, 50, 40, 65, 90, 75, 45, 60, 85, 95, 55, 30, 45, 60, 40, 35, 25, 15, 10];
                    let barsHtml = '';
                    waveHeights.forEach((h, idx) => {
                        barsHtml += `<div class="waveform-bar w-[2.5px] rounded-full bg-emerald-700/30 transition-colors duration-100" style="height: ${h}%;" data-index="${idx}"></div>`;
                    });

                    attachmentHtml = `
                            <div class="mt-2 audio-attachment-wrap">
                                <div class="custom-voice-note-player flex items-center gap-2 py-2 px-3 rounded-2xl select-none max-w-[280px]" data-src="${src}" style="direction: ltr;">
                                    <audio class="hidden-native-audio" src="${src}" preload="metadata"></audio>
                                    
                                    <div class="relative flex-shrink-0 w-10 h-10">
                                        <img class="w-full h-full rounded-full object-cover border border-white/10" src="${AGENT_AVATAR_URL}" alt="Avatar" onerror="this.onerror=null; this.src='https://www.gravatar.com/avatar/?d=mp';">
                                        <div class="absolute bottom-0 right-0 w-4 h-4 bg-emerald-600 rounded-full flex items-center justify-center border border-white dark:border-slate-800">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="w-2.5 h-2.5 text-white">
                                                <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/>
                                                <path d="M19 10v1a7 7 0 0 1-14 0v-1"/>
                                                <line x1="12" x2="12" y1="19" y2="22"/>
                                            </svg>
                                        </div>
                                    </div>
                                    
                                    <button type="button" class="play-pause-btn flex-shrink-0 w-8 h-8 flex items-center justify-center text-slate-650 hover:scale-105 transition-transform focus:outline-none">
                                        <svg class="play-icon w-5 h-5 fill-current" viewBox="0 0 24 24">
                                            <path d="M8 5v14l11-7z"/>
                                        </svg>
                                        <svg class="pause-icon w-5 h-5 fill-current hidden" viewBox="0 0 24 24">
                                            <path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/>
                                        </svg>
                                    </button>
                                    
                                    <div class="flex-1 min-w-0 flex flex-col justify-center">
                                        <div class="waveform-progress-container relative h-5 flex items-center cursor-pointer">
                                            <div class="custom-waveform flex items-end gap-[1.5px] w-full h-[14px]">
                                                ${barsHtml}
                                            </div>
                                            <div class="slider-dot absolute w-2.5 h-2.5 bg-sky-500 rounded-full shadow-sm -ml-1 pointer-events-none transition-all duration-75" style="left: 0%;"></div>
                                        </div>
                                        <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5 vn-duration">0:00</div>
                                    </div>

                                    <a href="${src}" download="${attachmentName}" title="Download Audio"
                                        class="flex-shrink-0 w-6 h-6 flex items-center justify-center rounded-full text-slate-400 hover:text-emerald-600 transition-colors audio-dl-link">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="7 10 12 15 17 10"/>
                                            <line x1="12" x2="12" y1="15" y2="3"/>
                                        </svg>
                                    </a>
                                </div>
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
                            // If it is a note, remove pulse animation and update text
                            const noteBubble = bubbleElement.querySelector('.bg-amber-50\\/90');
                            if (noteBubble) {
                                noteBubble.classList.remove('opacity-70', 'animate-pulse');
                                const titleSpan = noteBubble.querySelector('.text-amber-800 span');
                                if (titleSpan) {
                                    const agentName = (data.message && data.message.user && data.message.user.name) ? data.message.user.name : 'Anda';
                                    titleSpan.textContent = `Catatan Internal: ${agentName}`;
                                }
                                if (typeof modeWhatsapp !== 'undefined' && modeWhatsapp) {
                                    modeWhatsapp.click();
                                }
                            }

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
            lightbox.classList.add('flex');
            lightbox.classList.remove('hidden');
            lightbox.classList.remove('pointer-events-none');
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
                lightbox.classList.add('pointer-events-none');
                setTimeout(() => {
                    lightbox.classList.add('hidden');
                    lightbox.classList.remove('flex');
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

        // Start sidebar polling every 10 seconds (fallback when WebSocket is inactive)
        setInterval(pollConversationList, 10000);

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
            if (m.message_type === 'note') {
                const escapedText = m.message_text ? m.message_text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') : '';
                const agentName = m.agent_name || 'Agen';
                return `
                    <div class="flex justify-center w-full my-1.5" data-msg-id="${m.id}">
                        <div class="max-w-[85%] md:max-w-md bg-amber-50/95 backdrop-blur-sm border border-amber-200/80 text-amber-900 rounded-2xl px-4 py-2.5 shadow-sm text-xs flex flex-col gap-1">
                            <div class="flex items-center gap-1.5 font-bold text-amber-800">
                                <i data-lucide="sticky-note" class="w-3.5 h-3.5 shrink-0"></i>
                                <span>Catatan Internal: ${agentName}</span>
                            </div>
                            <p class="leading-relaxed whitespace-pre-wrap text-slate-700 text-sm mt-0.5">${escapedText}</p>
                            <span class="text-[9px] text-amber-600/80 text-right mt-1">${m.created_at}</span>
                        </div>
                    </div>`;
            }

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
                        const avatarUrl = isOutbound ? AGENT_AVATAR_URL : CUSTOMER_AVATAR_URL;
                        const unplayedColorClass = isOutbound ? 'bg-emerald-700/30' : 'bg-slate-300';
                        const waveHeights = [15, 30, 45, 20, 35, 60, 80, 50, 40, 65, 90, 75, 45, 60, 85, 95, 55, 30, 45, 60, 40, 35, 25, 15, 10];
                        let barsHtml = '';
                        waveHeights.forEach((h, idx) => {
                            barsHtml += `<div class="waveform-bar w-[2.5px] rounded-full ${unplayedColorClass} transition-colors duration-100" style="height: ${h}%;" data-index="${idx}"></div>`;
                        });

                        attHtml += `
                                <div class="mt-2">
                                    <div class="custom-voice-note-player flex items-center gap-2 py-2 px-3 rounded-2xl select-none max-w-[280px]" data-src="${a.file_url}" style="direction: ltr;">
                                        <audio class="hidden-native-audio" src="${a.file_url}" preload="metadata"></audio>
                                        
                                        <div class="relative flex-shrink-0 w-10 h-10">
                                            <img class="w-full h-full rounded-full object-cover border border-white/10" src="${avatarUrl || 'https://www.gravatar.com/avatar/?d=mp'}" alt="Avatar" onerror="this.onerror=null; this.src='https://www.gravatar.com/avatar/?d=mp';">
                                            <div class="absolute bottom-0 right-0 w-4 h-4 bg-emerald-600 rounded-full flex items-center justify-center border border-white dark:border-slate-800">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="w-2.5 h-2.5 text-white">
                                                    <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/>
                                                    <path d="M19 10v1a7 7 0 0 1-14 0v-1"/>
                                                    <line x1="12" x2="12" y1="19" y2="22"/>
                                                </svg>
                                            </div>
                                        </div>
                                        
                                        <button type="button" class="play-pause-btn flex-shrink-0 w-8 h-8 flex items-center justify-center text-slate-650 hover:scale-105 transition-transform focus:outline-none">
                                            <svg class="play-icon w-5 h-5 fill-current" viewBox="0 0 24 24">
                                                <path d="M8 5v14l11-7z"/>
                                            </svg>
                                            <svg class="pause-icon w-5 h-5 fill-current hidden" viewBox="0 0 24 24">
                                                <path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/>
                                            </svg>
                                        </button>
                                        
                                        <div class="flex-1 min-w-0 flex flex-col justify-center">
                                            <div class="waveform-progress-container relative h-5 flex items-center cursor-pointer">
                                                <div class="custom-waveform flex items-end gap-[1.5px] w-full h-[14px]">
                                                    ${barsHtml}
                                                </div>
                                                <div class="slider-dot absolute w-2.5 h-2.5 bg-sky-500 rounded-full shadow-sm -ml-1 pointer-events-none transition-all duration-75" style="left: 0%;"></div>
                                            </div>
                                            <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5 vn-duration">0:00</div>
                                        </div>

                                        <a href="${a.file_url}" download="${a.file_name || 'audio'}" title="Download Audio"
                                            class="flex-shrink-0 w-6 h-6 flex items-center justify-center rounded-full text-slate-400 hover:text-emerald-600 transition-colors">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                                <polyline points="7 10 12 15 17 10"/>
                                                <line x1="12" x2="12" y1="15" y2="3"/>
                                            </svg>
                                        </a>
                                    </div>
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
        // ═══════════════════════════════════════════════════════════════
        //  CUSTOM AUDIO PLAYER — WhatsApp-style voice note initializer
        // ═══════════════════════════════════════════════════════════════
        function fmtTime(sec) {
            if (!isFinite(sec)) return '0:00';
            const m = Math.floor(sec / 60);
            const s = Math.floor(sec % 60);
            return m + ':' + String(s).padStart(2, '0');
        }

        let _vnActive = null; // track currently playing audio

        function initCustomAudioPlayers(root) {
            root = root || document;
            root.querySelectorAll('.custom-voice-note-player:not([data-vn-init])').forEach(function(wrap) {
                wrap.setAttribute('data-vn-init', '1');

                const audio     = wrap.querySelector('audio.hidden-native-audio');
                const playBtn   = wrap.querySelector('.play-pause-btn');
                const iconPlay  = wrap.querySelector('.play-icon');
                const iconPause = wrap.querySelector('.pause-icon');
                const waveEl    = wrap.querySelector('.waveform-progress-container');
                const sliderDot = wrap.querySelector('.slider-dot');
                const bars      = wrap.querySelectorAll('.waveform-bar');
                const durEl     = wrap.querySelector('.vn-duration');

                if (!audio || !playBtn) return;

                // Determine active/inactive color classes based on the initial class of the first bar
                const firstBar = bars[0];
                let inactiveColorClass = 'bg-slate-300';
                let activeColorClass = 'bg-[#53bdeb]'; // Inbound blue play color
                
                if (firstBar) {
                    if (firstBar.classList.contains('bg-emerald-700/30')) {
                        inactiveColorClass = 'bg-emerald-700/30';
                        activeColorClass = 'bg-emerald-600'; // Outbound green play color
                    } else if (firstBar.classList.contains('bg-slate-300')) {
                        inactiveColorClass = 'bg-slate-300';
                        activeColorClass = 'bg-[#53bdeb]';
                    }
                }

                // Duration display when loaded or immediately if already loaded
                function updateDurationDisplay() {
                    if (durEl && audio.duration) {
                        durEl.textContent = fmtTime(audio.duration);
                    }
                }
                
                if (audio.readyState >= 1) {
                    updateDurationDisplay();
                }
                audio.addEventListener('loadedmetadata', updateDurationDisplay);
                audio.addEventListener('durationchange', updateDurationDisplay);

                // Sync progress on timeupdate
                audio.addEventListener('timeupdate', function() {
                    if (!audio.duration) return;
                    
                    // Show current time when playing/paused instead of total duration
                    if (durEl) {
                        durEl.textContent = fmtTime(audio.currentTime);
                    }
                    
                    const pct = audio.currentTime / audio.duration;
                    if (sliderDot) {
                        sliderDot.style.left = (pct * 100) + '%';
                    }
                    
                    bars.forEach(function(bar, i) {
                        const threshold = i / bars.length;
                        if (threshold <= pct) {
                            bar.classList.remove(inactiveColorClass);
                            bar.classList.add(activeColorClass);
                        } else {
                            bar.classList.remove(activeColorClass);
                            bar.classList.add(inactiveColorClass);
                        }
                    });
                });

                // Reset on end
                audio.addEventListener('ended', function() {
                    iconPlay.classList.remove('hidden');
                    iconPause.classList.add('hidden');
                    if (durEl) durEl.textContent = fmtTime(audio.duration);
                    if (sliderDot) sliderDot.style.left = '0%';
                    bars.forEach(function(bar) {
                        bar.classList.remove(activeColorClass);
                        bar.classList.add(inactiveColorClass);
                    });
                    _vnActive = null;
                });

                // Handle Audio loading errors
                audio.addEventListener('error', function() {
                    console.error('Audio error event. Source:', audio.src, audio.error);
                    if (durEl) {
                        durEl.textContent = 'Error';
                        durEl.classList.add('text-red-500');
                    }
                });

                // Play/Pause button
                playBtn.addEventListener('click', function() {
                    if (_vnActive && _vnActive !== audio) {
                        // Pause the previously playing note
                        _vnActive.pause();
                        const prevWrap = _vnActive.closest('.custom-voice-note-player');
                        if (prevWrap) {
                            prevWrap.querySelector('.play-icon').classList.remove('hidden');
                            prevWrap.querySelector('.pause-icon').classList.add('hidden');
                            // Reset text back to total duration
                            const prevDurEl = prevWrap.querySelector('.vn-duration');
                            if (prevDurEl && _vnActive.duration) {
                                prevDurEl.textContent = fmtTime(_vnActive.duration);
                            }
                        }
                    }
                    if (audio.paused) {
                        iconPlay.classList.add('hidden');
                        iconPause.classList.remove('hidden');
                        _vnActive = audio;
                        
                        audio.play().catch(function(e) {
                            console.error('Audio play failed:', e);
                            iconPlay.classList.remove('hidden');
                            iconPause.classList.add('hidden');
                            if (durEl) {
                                durEl.textContent = 'Error';
                                durEl.classList.add('text-red-550');
                            }
                            _vnActive = null;
                        });
                    } else {
                        audio.pause();
                        iconPlay.classList.remove('hidden');
                        iconPause.classList.add('hidden');
                        if (durEl && audio.duration) {
                            durEl.textContent = fmtTime(audio.duration);
                        }
                        _vnActive = null;
                    }
                });

                // Click on waveform to seek
                if (waveEl) {
                    waveEl.addEventListener('click', function(e) {
                        if (!audio.duration) return;
                        const rect = waveEl.getBoundingClientRect();
                        const pct  = (e.clientX - rect.left) / rect.width;
                        audio.currentTime = pct * audio.duration;
                    });
                }
            });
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
                let hasNewInbound = false;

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
                        if (m.direction === 'inbound') {
                            hasNewInbound = true;
                        }
                    }
                });

                // Update lastMessageId from all messages
                messages.forEach(m => {
                    if (!m.is_revoked && m.id > lastMessageId) lastMessageId = m.id;
                });

                if (changed) {
                    lucide.createIcons();
                    initCustomAudioPlayers(messageContainer);

                    // Smart scroll: only auto-scroll if user is near the bottom (within 120px)
                    const distFromBottom = messageContainer.scrollHeight - messageContainer.scrollTop - messageContainer.clientHeight;
                    if (distFromBottom < 120) {
                        messageContainer.scrollTop = messageContainer.scrollHeight;
                        const nudge = document.getElementById('new-msg-nudge');
                        if (nudge) nudge.classList.add('hidden');
                    } else if (hasNewInbound) {
                        // Show a floating "Pesan baru" bounce nudge so user knows to scroll down
                        let nudge = document.getElementById('new-msg-nudge');
                        if (!nudge) {
                            nudge = document.createElement('button');
                            nudge.id = 'new-msg-nudge';
                            nudge.type = 'button';
                            nudge.className = 'absolute bottom-4 left-1/2 -translate-x-1/2 flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-full shadow-lg z-20 animate-bounce cursor-pointer';
                            nudge.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m7 13 5 5 5-5"/><path d="m7 6 5 5 5-5"/></svg>&nbsp;Pesan baru';
                            nudge.addEventListener('click', () => {
                                messageContainer.scrollTop = messageContainer.scrollHeight;
                                nudge.classList.add('hidden');
                            });
                            const containerParent = messageContainer.parentElement;
                            if (containerParent) {
                                containerParent.style.position = 'relative';
                                containerParent.appendChild(nudge);
                            }
                        }
                        nudge.classList.remove('hidden');

                        // Auto-hide nudge when user scrolls to bottom
                        messageContainer.addEventListener('scroll', function hideNudge() {
                            const dist2 = messageContainer.scrollHeight - messageContainer.scrollTop - messageContainer.clientHeight;
                            if (dist2 < 30) {
                                nudge.classList.add('hidden');
                            }
                        }, { passive: true });
                    }

                    // Refresh sidebar since the latest message changed
                    pollConversationList();

                    if (hasNewInbound && typeof fetchReplySuggestions === 'function') {
                        fetchReplySuggestions();
                    }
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

        // Start message thread polling every 3 seconds (fast real-time fallback)
        if (POLL_MESSAGES_URL) {
            // Immediately poll on load to catch messages that arrived since page render
            pollNewMessages();
            setInterval(pollNewMessages, 3000);
        }

        // ── Laravel Echo Real-time Integration (using Reverb) ─────────────────────
        // Track whether WebSocket is connected so we can skip redundant polling
        let wsConnected = false;

        function initRealtime() {
            if (typeof window.Echo === 'undefined') {
                setTimeout(initRealtime, 100);
                return;
            }

            // Silence Pusher.js internal logs to keep console clean
            if (typeof window.Pusher !== 'undefined') {
                window.Pusher.logToConsole = false;
            }

            // Monitor the underlying socket connection state
            const socket = window.Echo.connector?.socket || window.Echo.connector?.pusher;
            if (socket) {
                socket.connection?.bind('connected', () => {
                    wsConnected = true;
                    console.info('[Reverb] WebSocket connected ✓');
                });
                socket.connection?.bind('disconnected', () => {
                    wsConnected = false;
                    console.info('[Reverb] WebSocket disconnected — polling fallback active');
                });
                socket.connection?.bind('failed', () => {
                    wsConnected = false;
                    // Suppress the native console error; polling already covers this
                });
                socket.connection?.bind('error', () => {
                    wsConnected = false;
                });
            }

            // 1. Subscribe to User channel for real-time sidebar conversation updates
            if (USER_ID) {
                window.Echo.private(`App.Models.User.${USER_ID}`)
                    .listen('.MessageSent', (e) => {
                        if (e.conversation && typeof pollConversationList === 'function') {
                            pollConversationList();
                        }
                    });
            }

            // 2. Subscribe to Active Conversation channel for real-time message bubble updates
            if (ACTIVE_CONVERSATION_ID) {
                window.Echo.private(`conversation.${ACTIVE_CONVERSATION_ID}`)
                    .listen('.MessageSent', (e) => {
                        if (e.message && typeof handleRealtimeMessage === 'function') {
                            handleRealtimeMessage(e.message);
                            // Advance lastMessageId so the next poll doesn't re-append this message
                            if (e.message.id && e.message.id > lastMessageId) {
                                lastMessageId = e.message.id;
                            }
                        }
                    });
            }
        }

        function handleRealtimeMessage(m) {
            if (!messageContainer) return;

            // --- Handle REVOKED messages (in-place update) ---
            if (m.is_revoked || m.message_type === 'revoke') {
                const existingBubble = messageContainer.querySelector(`[data-msg-id="${m.id}"]`);
                if (existingBubble) {
                    const pEl = existingBubble.querySelector('p.text-sm');
                    if (pEl && !pEl.classList.contains('italic')) {
                        pEl.className = 'text-sm leading-relaxed italic text-slate-400 flex items-center gap-1.5';
                        pEl.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg> Pesan ini telah dihapus`;
                        const attContainer = existingBubble.querySelector('.mt-2.space-y-1');
                        if (attContainer) attContainer.remove();
                    }
                }
                return;
            }

            // Update lastMessageId if newer
            if (m.id > lastMessageId) lastMessageId = m.id;

            const existingBubble = messageContainer.querySelector(`[data-msg-id="${m.id}"]`);
            if (!existingBubble) {
                // Render new message bubble
                const tmp = document.createElement('div');
                tmp.innerHTML = renderMessageBubble(m).trim();
                messageContainer.appendChild(tmp.firstElementChild);

                if (typeof lucide !== 'undefined') lucide.createIcons();
                messageContainer.scrollTop = messageContainer.scrollHeight;

                // Initialize custom audio players for new voice notes if present
                if (typeof initCustomAudioPlayers === 'function') {
                    initCustomAudioPlayers(messageContainer);
                }

                // If inbound message, fetch reply suggestions
                if (m.direction === 'inbound' && typeof fetchReplySuggestions === 'function') {
                    fetchReplySuggestions();
                }
            } else {
                // Message already exists: check if status changed
                const isOutbound = m.direction === 'outbound';
                const statusContainer = existingBubble.querySelector('.flex.items-center.justify-end.gap-1.mt-1');
                if (statusContainer && isOutbound) {
                    const checkIcon = m.status === 'delivered'
                        ? `<i data-lucide="check-check" class="w-3.5 h-3.5 text-[#53bdeb]"></i>`
                        : `<i data-lucide="check" class="w-3.5 h-3.5 text-[#8696a0]"></i>`;
                    
                    const oldIcon = statusContainer.querySelector('svg, i');
                    if (oldIcon) oldIcon.remove();

                    const temp = document.createElement('div');
                    temp.innerHTML = checkIcon;
                    if (temp.firstElementChild) {
                        statusContainer.appendChild(temp.firstElementChild);
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    }
                }
            }
        }

        // Initialize Echo setup
        initRealtime();

        // AI REPLY SUGGESTIONS SYSTEM
        const suggestionsContainer = document.getElementById('ai-suggestions-container');
        const suggestionsList = document.getElementById('ai-suggestions-list');
        const refreshSuggestionsBtn = document.getElementById('refresh-ai-suggestions');
        const toggleInboxSuggestions = document.getElementById('toggle-inbox-suggestions');
        
        let isSuggestionsEnabled = @json(auth()->user()->aiSetting?->is_suggestions_enabled ?? true);

        if (toggleInboxSuggestions) {
            toggleInboxSuggestions.checked = isSuggestionsEnabled;
            toggleInboxSuggestions.addEventListener('change', async function() {
                isSuggestionsEnabled = this.checked;
                
                if (!isSuggestionsEnabled) {
                    suggestionsContainer.classList.add('hidden');
                } else {
                    window.fetchReplySuggestions();
                }

                try {
                    const response = await fetch('{{ route("dashboard.inbox.toggle-suggestions") }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });
                    const data = await response.json();
                    if (data.status !== 'success') {
                        console.error('Failed to toggle suggestions:', data.message);
                    }
                } catch (err) {
                    console.error('Failed to toggle suggestions:', err);
                }
            });
        }

        window.fetchReplySuggestions = async function() {
            if (!ACTIVE_CONVERSATION_ID || !suggestionsList || !suggestionsContainer) return;
            
            if (!isSuggestionsEnabled) {
                suggestionsContainer.classList.add('hidden');
                return;
            }

            suggestionsContainer.classList.remove('hidden');
            
            // Show loading state
            suggestionsList.innerHTML = `
                <div class="flex items-center gap-1.5 py-1 text-xs text-slate-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                    <span>Merumuskan saran balasan...</span>
                </div>
            `;
            
            try {
                const response = await fetch(`/dashboard/inbox/${ACTIVE_CONVERSATION_ID}/suggest-replies`);
                const data = await response.json();
                
                if (!isSuggestionsEnabled) return;
                
                if (data.success && data.suggestions && data.suggestions.length > 0) {
                    suggestionsList.innerHTML = '';
                    data.suggestions.forEach(suggestion => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs rounded-xl border border-emerald-100 text-left transition duration-200 hover:scale-[1.02] active:scale-[0.98] max-w-full truncate';
                        btn.textContent = suggestion;
                        btn.title = suggestion;
                        btn.addEventListener('click', () => {
                            if (messageInput) {
                                messageInput.value = suggestion;
                                autoGrowTextarea();
                                messageInput.focus();
                            }
                        });
                        suggestionsList.appendChild(btn);
                    });
                } else {
                    suggestionsContainer.classList.add('hidden');
                }
            } catch (err) {
                console.error('Failed to fetch suggestions:', err);
                suggestionsContainer.classList.add('hidden');
            }
        }

        if (refreshSuggestionsBtn) {
            refreshSuggestionsBtn.addEventListener('click', window.fetchReplySuggestions);
        }

        // ── Note / WhatsApp Switcher ─────────────────────────────────────────────
        const modeWhatsapp = document.getElementById('mode-whatsapp');
        const modeNote = document.getElementById('mode-note');
        const composerMessageType = document.getElementById('composer-message-type');
        const paperclipBtnElement = document.getElementById('paperclip-btn');
        const micBtnElement = document.getElementById('mic-btn');
        const sendBtnElement = document.getElementById('send-btn');
        const sendAudioBtnElement = document.getElementById('send-audio-btn');

        if (modeWhatsapp && modeNote && composerMessageType) {
            modeWhatsapp.addEventListener('click', () => {
                modeWhatsapp.className = "px-2.5 py-1 text-[11px] font-bold rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200/50 flex items-center gap-1 transition-all duration-200 shadow-sm";
                modeNote.className = "px-2.5 py-1 text-[11px] font-bold rounded-full bg-slate-50 text-slate-500 border border-slate-200/20 hover:bg-slate-100/60 flex items-center gap-1 transition-all duration-200";
                composerMessageType.value = "text";
                if (messageInput) {
                    messageInput.placeholder = "Ketik pesan...";
                    messageInput.classList.remove('border-amber-300', 'bg-amber-50/20', 'focus:border-amber-500');
                    messageInput.classList.add('border-slate-200', 'focus:border-emerald-500');
                }
                if (sendBtnElement) {
                    sendBtnElement.className = "p-1.5 sm:p-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition shrink-0";
                }
                if (sendAudioBtnElement) {
                    sendAudioBtnElement.className = "hidden p-1.5 sm:p-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition shrink-0";
                }
                if (paperclipBtnElement) paperclipBtnElement.classList.remove('hidden');
                if (micBtnElement) micBtnElement.classList.remove('hidden');
                if (isSuggestionsEnabled && suggestionsContainer) {
                    suggestionsContainer.classList.remove('hidden');
                }
            });

            modeNote.addEventListener('click', () => {
                modeNote.className = "px-2.5 py-1 text-[11px] font-bold rounded-full bg-amber-100 text-amber-800 border border-amber-200/50 flex items-center gap-1 transition-all duration-200 shadow-sm";
                modeWhatsapp.className = "px-2.5 py-1 text-[11px] font-bold rounded-full bg-slate-50 text-slate-500 border border-slate-200/20 hover:bg-slate-100/60 flex items-center gap-1 transition-all duration-200";
                composerMessageType.value = "note";
                if (messageInput) {
                    messageInput.placeholder = "Tulis Catatan Internal (Hanya dilihat tim CS)...";
                    messageInput.classList.remove('border-slate-200', 'focus:border-emerald-500');
                    messageInput.classList.add('border-amber-300', 'bg-amber-50/20', 'focus:border-amber-500');
                }
                if (sendBtnElement) {
                    sendBtnElement.className = "p-1.5 sm:p-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg transition shrink-0";
                }
                if (sendAudioBtnElement) {
                    sendAudioBtnElement.className = "hidden p-1.5 sm:p-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg transition shrink-0";
                }
                if (paperclipBtnElement) paperclipBtnElement.classList.add('hidden');
                if (micBtnElement) micBtnElement.classList.add('hidden');
                if (suggestionsContainer) {
                    suggestionsContainer.classList.add('hidden');
                }
            });
        }

        // ── Canned Replies System ────────────────────────────────────────────────
        const quickReplyBtn = document.getElementById('quick-reply-btn');
        const quickReplyPicker = document.getElementById('quick-reply-picker');
        const cannedRepliesList = document.getElementById('canned-replies-list');
        const manageCannedRepliesBtn = document.getElementById('manage-canned-replies-btn');
        const cannedModal = document.getElementById('canned-replies-modal');
        const closeCannedModalBtn = document.getElementById('close-canned-modal-btn');
        const addCannedForm = document.getElementById('add-canned-form');
        const cannedShortcutInput = document.getElementById('canned-shortcut');
        const cannedTextInput = document.getElementById('canned-text');
        const cannedModalList = document.getElementById('canned-modal-list');

        let cannedReplies = [];

        if (quickReplyBtn && quickReplyPicker) {
            quickReplyBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                quickReplyPicker.classList.toggle('hidden');
                const emojiPicker = document.getElementById('emoji-picker');
                if (emojiPicker) emojiPicker.classList.add('hidden');
                loadCannedReplies();
            });

            document.addEventListener('click', (e) => {
                if (!quickReplyPicker.classList.contains('hidden') && !e.target.closest('#quick-reply-wrapper')) {
                    quickReplyPicker.classList.add('hidden');
                }
            });
        }

        async function loadCannedReplies() {
            try {
                const res = await fetch('{{ route("dashboard.canned-replies.index") }}');
                const data = await res.json();
                cannedReplies = data;
                renderCannedRepliesDropdown();
                renderCannedRepliesModalList();
            } catch (err) {
                console.error('Failed to load canned replies:', err);
            }
        }

        function renderCannedRepliesDropdown() {
            if (!cannedRepliesList) return;
            if (cannedReplies.length === 0) {
                cannedRepliesList.innerHTML = `<div class="text-center py-4 text-xs text-slate-400">Belum ada balasan cepat.</div>`;
                return;
            }
            cannedRepliesList.innerHTML = '';
            cannedReplies.forEach(reply => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full text-left px-2.5 py-2 rounded-lg hover:bg-slate-50 transition border border-transparent hover:border-slate-100 flex flex-col gap-0.5 group';
                btn.innerHTML = `
                    <div class="flex items-center justify-between w-full">
                        <span class="font-bold text-xs text-emerald-700 font-sans">/${reply.shortcut}</span>
                        <span class="text-[9px] text-slate-400 opacity-0 group-hover:opacity-100 transition-opacity font-sans font-normal">Klik untuk pakai</span>
                    </div>
                    <span class="text-[11px] text-slate-600 truncate w-full font-sans">${reply.text}</span>
                `;
                btn.addEventListener('click', () => {
                    if (messageInput) {
                        messageInput.value = reply.text;
                        autoGrowTextarea();
                        messageInput.focus();
                    }
                    quickReplyPicker.classList.add('hidden');
                });
                cannedRepliesList.appendChild(btn);
            });
        }

        if (messageInput) {
            messageInput.addEventListener('keydown', (e) => {
                if (e.key === ' ' || e.key === 'Tab') {
                    const text = messageInput.value;
                    const words = text.split(/\s+/);
                    const lastWord = words[words.length - 1];
                    if (lastWord.startsWith('/')) {
                        const shortcut = lastWord.substring(1).toLowerCase();
                        const match = cannedReplies.find(r => r.shortcut === shortcut);
                        if (match) {
                            e.preventDefault();
                            const startPos = text.lastIndexOf(lastWord);
                            const endPos = startPos + lastWord.length;
                            messageInput.value = text.substring(0, startPos) + match.text + (e.key === ' ' ? ' ' : '');
                            autoGrowTextarea();
                        }
                    }
                }
            });
        }

        if (manageCannedRepliesBtn && cannedModal) {
            manageCannedRepliesBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (quickReplyPicker) quickReplyPicker.classList.add('hidden');
                cannedModal.classList.add('flex');
                cannedModal.classList.remove('hidden');
                cannedModal.classList.remove('pointer-events-none');
                setTimeout(() => {
                    cannedModal.classList.remove('opacity-0');
                    cannedModal.firstElementChild.classList.remove('scale-95');
                }, 10);
                loadCannedReplies();
            });
        }

        const closeCannedModal = () => {
            if (!cannedModal) return;
            cannedModal.classList.add('opacity-0');
            cannedModal.classList.add('pointer-events-none');
            cannedModal.firstElementChild.classList.add('scale-95');
            setTimeout(() => {
                cannedModal.classList.add('hidden');
                cannedModal.classList.remove('flex');
            }, 300);
        };

        if (closeCannedModalBtn) {
            closeCannedModalBtn.addEventListener('click', closeCannedModal);
        }

        if (cannedModal) {
            cannedModal.addEventListener('click', (e) => {
                if (e.target === cannedModal) {
                    closeCannedModal();
                }
            });
        }

        if (addCannedForm) {
            addCannedForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const shortcut = cannedShortcutInput.value.trim();
                const text = cannedTextInput.value.trim();
                try {
                    const response = await fetch('{{ route("dashboard.canned-replies.store") }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ shortcut, text })
                    });
                    const data = await response.json();
                    if (!response.ok) {
                        alert(data.error || 'Gagal menyimpan balasan cepat.');
                        return;
                    }
                    cannedShortcutInput.value = '';
                    cannedTextInput.value = '';
                    loadCannedReplies();
                } catch (err) {
                    console.error('Error adding canned reply:', err);
                    alert('Terjadi kesalahan saat menyimpan.');
                }
            });
        }

        window.deleteCannedReply = async function(id) {
            if (!confirm('Apakah Anda yakin ingin menghapus balasan cepat ini?')) return;
            try {
                const response = await fetch(`/dashboard/inbox-canned-replies/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                if (response.ok) {
                    loadCannedReplies();
                } else {
                    const data = await response.json();
                    alert(data.error || 'Gagal menghapus balasan cepat.');
                }
            } catch (err) {
                console.error('Error deleting canned reply:', err);
            }
        };

        function renderCannedRepliesModalList() {
            if (!cannedModalList) return;
            if (cannedReplies.length === 0) {
                cannedModalList.innerHTML = `<div class="text-center py-6 text-slate-400 text-xs">Belum ada balasan cepat.</div>`;
                return;
            }
            cannedModalList.innerHTML = '';
            cannedReplies.forEach(reply => {
                const div = document.createElement('div');
                div.className = 'flex items-start justify-between p-3 rounded-xl border border-slate-100 hover:border-slate-200/80 hover:bg-slate-50/50 transition-all';
                div.innerHTML = `
                    <div class="flex-1 min-w-0 pr-3">
                        <div class="font-bold text-xs text-emerald-700 font-sans">/${reply.shortcut}</div>
                        <div class="text-xs text-slate-600 mt-1 whitespace-pre-wrap leading-relaxed font-sans">${reply.text}</div>
                    </div>
                    <button type="button" class="p-1 hover:bg-rose-50 text-slate-400 hover:text-rose-600 rounded transition-colors" onclick="deleteCannedReply(${reply.id})">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                `;
                cannedModalList.appendChild(div);
            });
            lucide.createIcons();
        }

        // Fetch on load
        if (ACTIVE_CONVERSATION_ID) {
            window.fetchReplySuggestions();
            loadCannedReplies();
            initCustomAudioPlayers();
        }
    </script>
@endsection