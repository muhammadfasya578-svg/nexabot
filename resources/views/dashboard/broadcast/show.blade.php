@extends('dashboard.layout')

@section('content')
@php
if (!function_exists('parseWhatsappMarkdown')) {
    function parseWhatsappMarkdown($text) {
        if (empty($text)) return '';

        // Escape HTML first to prevent XSS/injection
        $html = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        // Parse Monospace Code block: ```code```
        $html = preg_replace('/```([\s\S]*?)```/', '<code class="bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded text-slate-700 font-mono text-xs">$1</code>', $html);

        // Parse Bold: *text*
        $html = preg_replace('/\*([^\*]+)\*/', '<strong>$1</strong>', $html);

        // Parse Italic: _text_
        $html = preg_replace('/_([^_]+)_/', '<em>$1</em>', $html);

        // Parse Strikethrough: ~text~
        $html = preg_replace('/~([^~]+)~/', '<del class="line-through text-slate-400">$1</del>', $html);

        // Parse Links
        $html = preg_replace('/(https?:\/\/[^\s]+)/', '<a href="$1" target="_blank" class="text-emerald-600 hover:text-emerald-700 hover:underline font-medium transition">$1</a>', $html);

        // Parse Variables: @name, @phone, @tag, @my-phone, @my_phone
        $variables = ['@name', '@phone', '@tag', '@my-phone', '@my_phone'];
        foreach ($variables as $var) {
            $html = str_replace(
                $var,
                '<span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-250 select-all var-badge">' . $var . '</span>',
                $html
            );
        }

        // Parse Lists
        // Split by lines
        $lines = explode("\n", $html);
        $inUl = false;
        $inOl = false;
        $parsedLines = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            
            // Check for unordered list: - item
            if (preg_match('/^-\s+(.*)$/', $trimmed, $matches)) {
                if ($inOl) {
                    $parsedLines[] = '</ol>';
                    $inOl = false;
                }
                if (!$inUl) {
                    $parsedLines[] = '<ul class="list-disc pl-5 my-1.5">';
                    $inUl = true;
                }
                $parsedLines[] = '<li>' . $matches[1] . '</li>';
            }
            // Check for ordered list: 1. item
            elseif (preg_match('/^(\d+)\.\s+(.*)$/', $trimmed, $matches)) {
                if ($inUl) {
                    $parsedLines[] = '</ul>';
                    $inUl = false;
                }
                if (!$inOl) {
                    $parsedLines[] = '<ol class="list-decimal pl-5 my-1.5">';
                    $inOl = true;
                }
                $parsedLines[] = '<li>' . $matches[2] . '</li>';
            }
            // Normal line
            else {
                if ($inUl) {
                    $parsedLines[] = '</ul>';
                    $inUl = false;
                }
                if ($inOl) {
                    $parsedLines[] = '</ol>';
                    $inOl = false;
                }
                $parsedLines[] = $line;
            }
        }

        // Close any open lists
        if ($inUl) {
            $parsedLines[] = '</ul>';
        }
        if ($inOl) {
            $parsedLines[] = '</ol>';
        }

        // Convert newlines to br except if they are inside lists or near tags
        $finalLines = [];
        foreach ($parsedLines as $line) {
            $trimmed = trim($line);
            if (strpos($trimmed, '<ul') === 0 || strpos($trimmed, '</ul') === 0 || 
                strpos($trimmed, '<ol') === 0 || strpos($trimmed, '</ol') === 0 ||
                strpos($trimmed, '<li') === 0 || strpos($trimmed, '</li') === 0) {
                $finalLines[] = $line;
            } else {
                $finalLines[] = $line . '<br>';
            }
        }
        
        return implode("", $finalLines);
    }
}
@endphp
<div class="space-y-6 animate-fadeIn">
        <!-- Header -->
        <div>
            <a href="{{ route('dashboard.broadcast.index') }}" class="text-slate-500 hover:text-slate-900 text-xs font-bold mb-2 inline-flex items-center gap-1.5 transition rounded">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Kembali ke Campaign</span>
            </a>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mt-1">
                <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight mb-1.5">{{ $broadcast->campaign_name }}</h1>
                    <p class="text-slate-600 text-sm">Dibuat pada {{ $broadcast->created_at->format('d M Y H:i') }}</p>
                </div>
                <div class="flex flex-wrap gap-2.5">
                    @if($broadcast->status === 'draft')
                        <a href="{{ route('dashboard.broadcast.edit', $broadcast->id) }}" class="min-h-[44px] px-4 py-2.5 bg-amber-700 hover:bg-amber-800 text-white rounded-xl font-bold text-xs transition duration-200 inline-flex items-center gap-2 focus-visible:outline-2 focus-visible:outline-emerald-700">
                            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Ubah Kampanye
                        </a>
                    @endif
                    @if($broadcast->status === 'scheduled' || $broadcast->status === 'queued')
                        <form action="{{ route('dashboard.broadcast.cancel', $broadcast->id) }}" method="POST" class="inline" onsubmit="return confirm('Batalkan broadcast?')">
                            @csrf
                            <button type="submit" class="min-h-[44px] px-4 py-2.5 bg-rose-700 hover:bg-rose-800 text-white rounded-xl font-bold text-xs transition duration-200 inline-flex items-center gap-2 focus-visible:outline-2 focus-visible:outline-emerald-700">
                                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                Batalkan
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('dashboard.broadcast.export', $broadcast->id) }}" class="min-h-[44px] px-4 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl font-bold text-xs transition duration-200 inline-flex items-center gap-2 focus-visible:outline-2 focus-visible:outline-emerald-700">
                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Ekspor CSV
                    </a>
                </div>
            </div>
        </div>

        <!-- Status Badge -->
        <div id="broadcast-live-status" class="mb-6 flex flex-wrap items-center gap-3">
            <span class="px-4 py-2 rounded-full text-xs font-bold border 
                @if($broadcast->status === 'sent') bg-emerald-50 text-emerald-700 border-emerald-100
                @elseif($broadcast->status === 'queued' || $broadcast->status === 'scheduled') bg-blue-50 text-blue-700 border-blue-100
                @elseif($broadcast->status === 'draft') bg-amber-50 text-amber-700 border-amber-100
                @else bg-rose-50 text-rose-700 border-rose-100
                @endif">
                Status: 
                @if($broadcast->status === 'sent') Terkirim
                @elseif($broadcast->status === 'queued') Mengantri
                @elseif($broadcast->status === 'scheduled') Terjadwal
                @elseif($broadcast->status === 'draft') Draf
                @else Gagal
                @endif
            </span>
            @if(in_array($broadcast->status, ['queued', 'scheduled'], true) || ($stats['queued_messages'] ?? 0) > 0 || ($stats['pending_messages'] ?? 0) > 0)
                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-500">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Auto-refresh aktif</span>
                </span>
            @endif
        </div>

        <!-- Analytics Cards -->
        <div id="broadcast-analytics-cards" class="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-5 mb-6 md:mb-8">
            <div class="bg-white border border-slate-100 rounded-2xl shadow-sm p-4 md:p-5">
                <p class="text-xs font-semibold text-slate-500 mb-1.5">Total Penerima</p>
                <p class="text-2xl md:text-3xl font-extrabold text-slate-900 tabular-nums">{{ $stats['total'] }}</p>
                @if(($stats['messages_per_recipient'] ?? 1) > 1)
                    <p class="text-xs text-slate-500 mt-1 font-medium">{{ $stats['total_messages'] }} total pesan ({{ $stats['messages_per_recipient'] }}x beruntun)</p>
                @endif
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl shadow-sm p-4 md:p-5">
                <p class="text-xs font-semibold text-slate-500 mb-1.5">Terkirim</p>
                <p class="text-2xl md:text-3xl font-extrabold text-emerald-600 tabular-nums">{{ $stats['delivered_messages'] ?? $stats['delivered'] }}</p>
                <p class="text-xs text-slate-500 mt-1 font-medium">Rasio pengiriman {{ $stats['delivery_rate'] }}%</p>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl shadow-sm p-4 md:p-5">
                <p class="text-xs font-semibold text-slate-500 mb-1.5">Gagal</p>
                <p class="text-2xl md:text-3xl font-extrabold text-rose-600 tabular-nums">{{ $stats['failed_messages'] ?? $stats['failed'] }}</p>
                <p class="text-xs text-slate-500 mt-1 font-medium">Rasio kegagalan {{ $stats['failure_rate'] }}%</p>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl shadow-sm p-4 md:p-5">
                <p class="text-xs font-semibold text-slate-500 mb-1.5">Rasio Sukses</p>
                <p class="text-2xl md:text-3xl font-extrabold text-slate-900 tabular-nums">{{ $stats['success_rate'] }}%</p>
            </div>
        </div>

        <!-- Campaign Details -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Main Details -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-slate-800 mb-4">Informasi Kampanye</h2>

                    <div class="space-y-1">
                        <div class="flex justify-between py-3.5 border-b border-slate-100 text-sm">
                            <span class="text-slate-400 font-medium">Tipe Pesan</span>
                            <span class="text-slate-800 font-bold">
                                @if($broadcast->message_type === 'text') Pesan Teks
                                @elseif($broadcast->message_type === 'image') Pesan Gambar
                                @elseif($broadcast->message_type === 'document') Pesan Dokumen
                                @elseif($broadcast->message_type === 'image_caption') Gambar + Keterangan
                                @elseif($broadcast->message_type === 'document_caption') Dokumen + Keterangan
                                @else {{ ucfirst(str_replace('_', ' ', $broadcast->message_type)) }}
                                @endif
                            </span>
                        </div>

                        <div class="flex justify-between py-3.5 border-b border-slate-100 text-sm">
                            <span class="text-slate-400 font-medium">Perangkat</span>
                            <span class="text-slate-800 font-bold">
                                {{ $broadcast->device ? explode('@', $broadcast->device->phone_number)[0] : 'N/A' }}
                            </span>
                        </div>

                        <div class="flex justify-between py-3.5 border-b border-slate-100 text-sm">
                            <span class="text-slate-400 font-medium">Pemilihan Penerima</span>
                            <span class="text-slate-800 font-bold">
                                @if($broadcast->recipient_selection_type === 'individual') Kontak Individual
                                @elseif($broadcast->recipient_selection_type === 'tags') Tag Kontak
                                @elseif($broadcast->recipient_selection_type === 'all') Semua Kontak
                                @elseif($broadcast->recipient_selection_type === 'filtered') Difilter Berdasarkan Tipe
                                @elseif($broadcast->recipient_selection_type === 'imported') Daftar Impor
                                @else {{ ucfirst(str_replace('_', ' ', $broadcast->recipient_selection_type)) }}
                                @endif
                            </span>
                        </div>

                        <div class="flex justify-between py-3.5 border-b border-slate-100 text-sm">
                            <span class="text-slate-400 font-medium">Jeda Pengiriman</span>
                            <span class="text-slate-800 font-bold">{{ $broadcast->message_delay }} detik</span>
                        </div>

                        @if($broadcast->scheduled_at)
                            <div class="flex justify-between py-3.5 border-b border-slate-100 text-sm">
                                <span class="text-slate-400 font-medium">Dijadwalkan Untuk</span>
                                <span class="text-slate-800 font-bold">{{ $broadcast->scheduled_at->format('d M Y H:i') }}</span>
                            </div>
                        @endif

                        @if($broadcast->sent_at)
                            <div class="flex justify-between py-3.5 text-sm">
                                <span class="text-slate-400 font-medium">Dikirim Pada</span>
                                <span class="text-slate-800 font-bold">{{ $broadcast->sent_at->format('d M Y H:i') }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Message Content -->
                @php
                    $sequentialMessages = $broadcast->getSequentialMessages();
                    $sequentialMediaUrls = $broadcast->getSequentialMediaUrls();
                    $hasMultipleSequences = count($sequentialMessages) > 1;
                @endphp
                <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-bold text-slate-800">Isi Pesan</h2>
                        @if($hasMultipleSequences)
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                {{ count($sequentialMessages) }} Pesan per Penerima
                            </span>
                        @endif
                    </div>

                    <div class="space-y-4">
                        @foreach($sequentialMessages as $seqIdx => $seqMessage)
                            @php
                                $seqMedia = $sequentialMediaUrls[$seqIdx] ?? null;
                            @endphp
                            <div class="@if($hasMultipleSequences) border border-slate-200 rounded-xl p-4 bg-slate-50/40 @endif">
                                @if($hasMultipleSequences)
                                    <div class="text-xs font-bold text-slate-600 uppercase tracking-wider mb-2.5">
                                        Pesan ke-{{ $seqIdx + 1 }}
                                    </div>
                                @endif

                                @if(!empty($seqMedia))
                                    <div class="mb-3">
                                        <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Lampiran Media</span>
                                        @php
                                            $path = parse_url($seqMedia, PHP_URL_PATH) ?: '';
                                            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                                            $isImg = in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp']);
                                        @endphp
                                        @if($isImg)
                                            <div class="relative inline-block border border-slate-200 rounded-xl overflow-hidden bg-slate-50 p-1.5 max-w-full">
                                                <img src="{{ $seqMedia }}" alt="Lampiran media pesan ke-{{ $seqIdx + 1 }}" width="192" height="192" class="max-h-48 w-auto rounded-lg object-contain">
                                            </div>
                                        @else
                                            <a href="{{ $seqMedia }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold text-xs transition">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                                Unduh Lampiran
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                @if(!empty($seqMessage))
                                    <div class="bg-slate-50 border border-slate-200 p-4 rounded-xl text-slate-700 text-sm break-words leading-relaxed">
                                        {!! parseWhatsappMarkdown($seqMessage) !!}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Progress -->
                <div id="broadcast-progress-card" class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                    <h3 class="text-md font-bold text-slate-800 mb-4">Status Pengiriman</h3>
                    @php
                        $totalMsg = max(0, (int) ($stats['total_messages'] ?? $stats['total']));
                        $pendingMsg = (int) ($stats['pending_messages'] ?? $stats['pending']);
                        $queuedMsg = (int) ($stats['queued_messages'] ?? $stats['queued']);
                        $deliveredMsg = (int) ($stats['delivered_messages'] ?? $stats['delivered']);
                        $failedMsg = (int) ($stats['failed_messages'] ?? $stats['failed']);
                    @endphp
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1.5">
                                <span class="text-slate-400 uppercase tracking-wider">Tertunda</span>
                                <span class="text-slate-800 font-bold tabular-nums">{{ $pendingMsg }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5">
                                <div class="bg-yellow-500 h-1.5 rounded-full transition-all duration-300" style="width: {{ $totalMsg > 0 ? min(100, ($pendingMsg / $totalMsg) * 100) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1.5">
                                <span class="text-slate-400 uppercase tracking-wider">Mengantri</span>
                                <span class="text-slate-800 font-bold tabular-nums">{{ $queuedMsg }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5">
                                <div class="bg-blue-500 h-1.5 rounded-full transition-all duration-300" style="width: {{ $totalMsg > 0 ? min(100, ($queuedMsg / $totalMsg) * 100) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1.5">
                                <span class="text-slate-400 uppercase tracking-wider">Terkirim</span>
                                <span class="text-slate-800 font-bold tabular-nums">{{ $deliveredMsg }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5">
                                <div class="bg-emerald-600 h-1.5 rounded-full transition-all duration-300" style="width: {{ $totalMsg > 0 ? min(100, ($deliveredMsg / $totalMsg) * 100) : 0 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1.5">
                                <span class="text-slate-400 uppercase tracking-wider">Gagal</span>
                                <span class="text-slate-800 font-bold tabular-nums">{{ $failedMsg }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5">
                                <div class="bg-rose-500 h-1.5 rounded-full transition-all duration-300" style="width: {{ $totalMsg > 0 ? min(100, ($failedMsg / $totalMsg) * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                    <h3 class="text-md font-bold text-slate-800 mb-4">Operasi</h3>
                    
                    <div class="space-y-3">
                        @if($stats['failed'] > 0)
                            <form action="{{ route('dashboard.broadcast.resend-failed', $broadcast->id) }}" method="POST" class="w-full">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl transition duration-200 text-xs font-bold shadow-sm">
                                    Kirim Ulang Pesan Gagal
                                </button>
                            </form>
                        @endif
                        
                        <form action="{{ route('dashboard.broadcast.duplicate', $broadcast->id) }}" method="POST" class="w-full">
                            @csrf
                            <button type="submit" class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl transition duration-200 text-center text-xs font-bold shadow-sm">
                                Duplikat Kampanye
                            </button>
                        </form>
                        
                        <form action="{{ route('dashboard.broadcast.destroy', $broadcast->id) }}" method="POST" class="w-full" onsubmit="return confirm('Hapus kampanye broadcast ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full px-4 py-2.5 border border-rose-200 hover:bg-rose-50 text-rose-600 rounded-xl transition duration-200 text-xs font-bold">
                                Hapus Kampanye
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recipients Table -->
        <div id="broadcast-recipients-card" class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-900">Daftar Penerima</h2>
            </div>

            <!-- Mobile Reflow Cards -->
            <div class="md:hidden divide-y divide-slate-200">
                @forelse($recipients as $recipient)
                    @php
                        $recipientLogs = $recipient->contact_id ? ($logsByContact[$recipient->contact_id] ?? collect()) : collect();
                    @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-bold text-slate-900">{{ explode('@', $recipient->phone_number)[0] }}</p>
                                <p class="text-xs text-slate-600">{{ $recipient->contact?->name ?? 'N/A' }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-md text-xs font-bold border
                                @if($recipient->status === 'delivered') bg-emerald-50 text-emerald-800 border-emerald-200
                                @elseif($recipient->status === 'sending') bg-blue-50 text-blue-800 border-blue-200
                                @elseif($recipient->status === 'pending' || $recipient->status === 'queued') bg-amber-50 text-amber-800 border-amber-200
                                @else bg-rose-50 text-rose-800 border-rose-200
                                @endif">
                                @if($recipient->status === 'delivered') Terkirim
                                @elseif($recipient->status === 'sending') Mengirim
                                @elseif($recipient->status === 'pending') Tertunda
                                @elseif($recipient->status === 'queued') Mengantri
                                @else Gagal
                                @endif
                            </span>
                        </div>
                        @if($recipientLogs->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($recipientLogs as $logIdx => $log)
                                    <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md text-xs font-semibold {{ $log->status === 'delivered' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' }}">
                                        Pesan {{ $logIdx + 1 }}: {{ $log->status === 'delivered' ? 'Terkirim' : 'Gagal' }}
                                        <span class="font-mono text-[11px] text-slate-600">{{ ($log->delivered_at ?? $log->sent_at ?? $log->created_at)?->format('H:i:s') }}</span>
                                    </span>
                                @endforeach
                            </div>
                        @endif
                        <div class="flex justify-between text-xs text-slate-600 pt-1">
                            <span>Dikirim: {{ $recipient->sent_at?->format('d M H:i:s') ?? '-' }}</span>
                            <span>Terkirim: {{ $recipient->delivered_at?->format('d M H:i:s') ?? '-' }}</span>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-600">Tidak ada penerima dalam broadcast ini.</div>
                @endforelse
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-50/70 border-b border-slate-100">
                        <tr class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                            <th class="pl-6 pr-4 py-3.5 text-left whitespace-nowrap">Nomor Telepon</th>
                            <th class="px-4 py-3.5 text-left whitespace-nowrap">Nama Kontak</th>
                            <th class="px-4 py-3.5 text-left whitespace-nowrap">Status</th>
                            <th class="px-4 py-3.5 text-left whitespace-nowrap">Detail Pengiriman Pesan</th>
                            <th class="px-4 py-3.5 text-left whitespace-nowrap">Waktu Dikirim</th>
                            <th class="pl-4 pr-6 py-3.5 text-left whitespace-nowrap">Waktu Terkirim</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recipients as $recipient)
                            @php
                                $recipientLogs = $recipient->contact_id ? ($logsByContact[$recipient->contact_id] ?? collect()) : collect();
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="pl-6 pr-4 py-3.5 align-middle font-bold text-slate-800 tabular-nums whitespace-nowrap">{{ explode('@', $recipient->phone_number)[0] }}</td>
                                <td class="px-4 py-3.5 align-middle text-slate-600 font-medium whitespace-nowrap">{{ $recipient->contact?->name ?? 'N/A' }}</td>
                                <td class="px-4 py-3.5 align-middle whitespace-nowrap">
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-bold border whitespace-nowrap
                                        @if($recipient->status === 'delivered') bg-emerald-50 text-emerald-700 border-emerald-200
                                        @elseif($recipient->status === 'sending') bg-blue-50 text-blue-700 border-blue-200
                                        @elseif($recipient->status === 'pending' || $recipient->status === 'queued') bg-amber-50 text-amber-700 border-amber-200
                                        @else bg-rose-50 text-rose-700 border-rose-200
                                        @endif">
                                        @if($recipient->status === 'delivered') Terkirim
                                        @elseif($recipient->status === 'sending') Mengirim
                                        @elseif($recipient->status === 'pending') Tertunda
                                        @elseif($recipient->status === 'queued') Mengantri
                                        @else Gagal
                                        @endif
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 align-middle whitespace-nowrap">
                                    @if($recipientLogs->isNotEmpty())
                                        <div class="flex flex-col gap-1.5">
                                            @foreach($recipientLogs as $logIdx => $log)
                                                <div class="flex items-center gap-2 text-xs whitespace-nowrap">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md font-bold whitespace-nowrap {{ $log->status === 'delivered' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                                        Pesan {{ $logIdx + 1 }}: {{ $log->status === 'delivered' ? 'Terkirim' : 'Gagal' }}
                                                    </span>
                                                    <span class="text-slate-400 font-mono text-[11px] tabular-nums whitespace-nowrap">
                                                        {{ ($log->delivered_at ?? $log->sent_at ?? $log->created_at)?->format('H:i:s') }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-middle text-slate-500 text-xs tabular-nums whitespace-nowrap">{{ $recipient->sent_at?->format('d M H:i:s') ?? '-' }}</td>
                                <td class="pl-4 pr-6 py-3.5 align-middle text-slate-500 text-xs tabular-nums whitespace-nowrap">{{ $recipient->delivered_at?->format('d M H:i:s') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                    Tidak ada penerima dalam broadcast ini
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($recipients->hasPages())
                <div class="px-6 py-4 border-t border-slate-100">
                    {{ $recipients->links() }}
                </div>
            @endif
        </div>
</div>

<script>
(function() {
    let lastSignature = null;
    const pollUrl = new URL(window.location.href);
    pollUrl.searchParams.set('poll', '1');

    const isActiveStatus = () => {
        const statusEl = document.getElementById('broadcast-live-status');
        return statusEl && statusEl.textContent.includes('Auto-refresh aktif');
    };

    async function refreshBroadcastSections() {
        try {
            const res = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
            });
            if (!res.ok) return;
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            ['broadcast-live-status', 'broadcast-analytics-cards', 'broadcast-progress-card', 'broadcast-recipients-card'].forEach(id => {
                const nextEl = doc.getElementById(id);
                const currEl = document.getElementById(id);
                if (nextEl && currEl) {
                    currEl.replaceWith(nextEl);
                }
            });
        } catch (e) {
            console.debug('Broadcast refresh failed:', e);
        }
    }

    async function pollBroadcastStatus() {
        if (!isActiveStatus()) return;
        try {
            const res = await fetch(pollUrl.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const data = await res.json();
            if (lastSignature === null) {
                lastSignature = data.signature;
                return;
            }
            if (data.signature && data.signature !== lastSignature) {
                lastSignature = data.signature;
                await refreshBroadcastSections();
            }
        } catch (e) {
            console.debug('Broadcast poll error:', e);
        }
    }

    if (isActiveStatus()) {
        pollBroadcastStatus();
        setInterval(pollBroadcastStatus, 4000);
    }
})();
</script>
@endsection
