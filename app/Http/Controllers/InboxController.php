<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Contact;
use App\Models\Message;
use App\Services\ConversationService;
use App\Services\MessageService;
use App\Services\ContactService;
use App\Services\AI\AIResponseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class InboxController extends Controller
{
    protected ConversationService $conversationService;
    protected MessageService $messageService;
    protected ContactService $contactService;

    public function __construct(
        ConversationService $conversationService,
        MessageService $messageService,
        ContactService $contactService
    ) {
        $this->conversationService = $conversationService;
        $this->messageService = $messageService;
        $this->contactService = $contactService;
    }

    /**
     * Show inbox page
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Handle initiating a chat with a specific contact directly
        if ($contactId = $request->query('contact')) {
            $contact = Contact::where('user_id', $user->id)->find($contactId);
            if ($contact) {
                $conversation = Conversation::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'contact_id' => $contact->id,
                    ],
                    [
                        'device_id' => $contact->device_id ?? $user->whatsappDevices()->where('status', 'connected')->first()?->id,
                        'unread_count' => 0,
                        'last_message_at' => now(), // Set to now to ensure it appears at the top of the list
                    ]
                );

                return redirect()->route('dashboard.inbox.show', $conversation);
            }
        }

        $deviceId = $request->query('device');
        $filter = $request->query('filter', 'all');
        $search = $request->query('search');

        // Get conversations
        if ($search) {
            $conversations = $this->conversationService->search($user->id, $search, $deviceId);
        } else {
            $conversations = $this->conversationService->getUserConversations($user->id, $deviceId, $filter);
        }

        // Get user devices
        $devices = $user->whatsappDevices()->get();

        // Get statistics
        $stats = $this->conversationService->getStatistics($user->id);
        $messageStats = $this->messageService->getStatistics($user->id);

        return view('dashboard.inbox.index', compact('conversations', 'devices', 'stats', 'messageStats', 'filter', 'search', 'deviceId'));
    }

    /**
     * Show single conversation
     */
    public function show(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        // Mark conversation as read
        $this->conversationService->markAsRead($conversation);

        // Get messages with attachments
        $messages = $this->messageService->getMessageThread($conversation);

        // Get contact with notes and tags
        $contact = $conversation->contact()->with(['notes', 'tags'])->first();

        // Log audit trail
        \App\Services\AuditLogger::log('Membuka chat dengan ' . ($contact->name ?? $contact->phone_number ?? 'Kontak'), 'inbox', ['conversation_id' => $conversation->id]);

        // Get conversations for the left sidebar
        $user = Auth::user();
        $deviceId = $request->query('device');
        $filter = $request->query('filter', 'all');
        $search = $request->query('search');

        if ($search) {
            $conversations = $this->conversationService->search($user->id, $search, $deviceId);
        } else {
            $conversations = $this->conversationService->getUserConversations($user->id, $deviceId, $filter);
        }

        // Get user devices
        $devices = $user->whatsappDevices()->get();

        // Get statistics
        $stats = $this->conversationService->getStatistics($user->id);
        $messageStats = $this->messageService->getStatistics($user->id);

        $activeConversation = $conversation;

        return view('dashboard.inbox.index', compact(
            'conversations',
            'devices',
            'stats',
            'messageStats',
            'filter',
            'search',
            'deviceId',
            'activeConversation',
            'messages',
            'contact'
        ));
    }

    /**
     * Send message
     */
    public function sendMessage(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $user = Auth::user();

        // Handle internal notes
        $isNote = $request->input('is_note') || $request->input('message_type') === 'note';
        if ($isNote) {
            $validated = $request->validate([
                'message' => 'required|string|max:4096',
            ]);

            $message = $this->messageService->createNote(
                $conversation,
                $validated['message'],
                $user->id
            );

            \App\Services\AuditLogger::log('Menambahkan catatan internal', 'inbox', [
                'to' => $conversation->contact->name ?? $conversation->contact->phone_number,
                'note' => \Illuminate\Support\Str::limit($validated['message'], 100),
            ]);

            if ($request->wantsJson()) {
                $message->load('user');
                return response()->json([
                    'success' => true,
                    'message' => $message,
                ]);
            }

            return redirect()->back()->with('success', 'Catatan internal ditambahkan.');
        }

        // Ensure the conversation uses an active connected device if the current one is disconnected or null
        $device = $conversation->device;
        if (!$device || $device->status !== 'connected') {
            $connectedDevice = $user->whatsappDevices()->where('status', 'connected')->first();
            if ($connectedDevice) {
                $conversation->update(['device_id' => $connectedDevice->id]);
                $conversation->setRelation('device', $connectedDevice);
            }
        }
        if ($conversation->device) {
            $connectionState = app(\App\Services\EvolutionApiService::class)->syncDeviceStatus($conversation->device);
            $conversation->device->refresh();

            if (empty($connectionState['connected'])) {
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'error' => 'Perangkat WhatsApp sedang tidak terhubung. Silakan scan QR atau pairing ulang.'], 400);
                }
                return redirect()->back()->with('error', 'Perangkat WhatsApp sedang tidak terhubung. Silakan scan QR atau pairing ulang.');
            }
        }

        if (!$conversation->device) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'error' => 'Tidak ada perangkat WhatsApp yang terhubung.'], 400);
            }
            return redirect()->back()->with('error', 'Tidak ada perangkat WhatsApp yang terhubung.');
        }

        $validated = $request->validate([
            'message' => 'nullable|string|max:4096',
            'attachment' => 'nullable|file|max:10240', // Max 10MB
            'reply_to_message_id' => 'nullable|integer|exists:messages,id',
        ]);

        if (empty($validated['message']) && !$request->hasFile('attachment')) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'error' => 'Pesan atau lampiran harus diisi.'], 400);
            }
            return redirect()->back()->with('error', 'Pesan atau lampiran harus diisi.');
        }

        $messageText = $validated['message'] ?? '';
        $attachmentData = null;

        // Fetch quoted message details if replying to a specific message
        $quoted = null;
        if (!empty($validated['reply_to_message_id'])) {
            $quotedMessage = Message::find($validated['reply_to_message_id']);
            if ($quotedMessage && $quotedMessage->wa_message_id) {
                $quoted = [
                    'id' => $quotedMessage->wa_message_id,
                    'fromMe' => $quotedMessage->isOutbound(),
                    'text' => $quotedMessage->message_text ?? '[Gambar/Media]',
                ];
            }
        }

        // Handle attachment file upload
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');

            // Extract metadata BEFORE moving the file
            $originalName = $file->getClientOriginalName();
            $mimeType = $file->getMimeType();
            $fileSize = $file->getSize();

            $fileName = time() . '_' . $originalName;
            $file->move(public_path('uploads/attachments'), $fileName);
            $fileUrl = asset('uploads/attachments/' . $fileName);

            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $isAudioExtension = in_array($extension, ['mp3', 'wav', 'ogg', 'm4a', 'webm', 'aac', 'amr', 'opus']);
            $isVoiceNoteName = str_starts_with($originalName, 'voice_note_');

            if (str_starts_with($mimeType, 'image/')) {
                $attachmentType = 'image';
            } elseif (str_starts_with($mimeType, 'audio/') || $isAudioExtension || $isVoiceNoteName) {
                $attachmentType = 'audio';
            } else {
                $attachmentType = 'document';
            }

            $attachmentData = [
                'type' => $attachmentType,
                'name' => $originalName,
                'mime' => $mimeType,
                'size' => $fileSize,
                'url' => $fileUrl,
            ];
        }

        $message = $this->messageService->sendMessage(
            $conversation->device,
            $conversation->contact,
            $messageText
        );

        if (!empty($validated['reply_to_message_id'])) {
            $message->update(['reply_to_message_id' => $validated['reply_to_message_id']]);
        }

        if ($attachmentData) {
            $this->messageService->attachFile(
                $message,
                $attachmentData['type'],
                $attachmentData['name'],
                $attachmentData['mime'],
                $attachmentData['size'],
                $attachmentData['url']
            );
        }

        // Send to WhatsApp Engine API
        try {
            $evolutionService = app(\App\Services\EvolutionApiService::class);
            $recipient = $conversation->contact->whatsappRecipient();

            if ($attachmentData) {
                $waMediaUrl = $attachmentData['url'];
                $parsedUrl = parse_url($waMediaUrl);
                $path = $parsedUrl['path'] ?? '';

                // Read local file and encode to base64 to avoid single-threaded deadlocks
                $localFilePath = public_path(ltrim(rawurldecode($path), '/'));
                if (file_exists($localFilePath)) {
                    $fileContent = file_get_contents($localFilePath);
                    $base64Data = base64_encode($fileContent);
                    $waMediaUrl = 'data:' . $attachmentData['mime'] . ';base64,' . $base64Data;
                } else {
                    $waMediaUrl = 'http://app:8000' . $path;
                }

                // Strip codec parameters from mime type (e.g. "audio/webm; codecs=opus" → "audio/webm")
                // wa-engine handles ptt vs audio decision based on the clean base mime type
                $cleanMime = $attachmentData['mime'];
                if (str_contains($cleanMime, ';')) {
                    $cleanMime = trim(explode(';', $cleanMime)[0]);
                }

                $result = $evolutionService->sendMedia(
                    $conversation->device->session_name,
                    $recipient,
                    $waMediaUrl,
                    $attachmentData['type'],
                    $cleanMime,
                    $attachmentData['name'],
                    !empty($messageText) ? $messageText : null,
                    $quoted
                );
            } else {
                $result = $evolutionService->sendMessage(
                    $conversation->device->session_name,
                    $recipient,
                    $messageText,
                    $quoted
                );
            }

            if (isset($result['success']) && $result['success']) {
                $this->messageService->markAsSent($message, $result['waMessageId'] ?? null);
                \App\Services\AuditLogger::log('Membalas chat', 'inbox', [
                    'to' => $conversation->contact->name ?? $conversation->contact->phone_number,
                    'message' => \Illuminate\Support\Str::limit($messageText, 100),
                ]);
            } else {
                $errorMessage = $result['error'] ?? 'Unknown error';
                Log::error('Evolution API Send Message Failed', [
                    'error' => $errorMessage,
                ]);
                $message->update(['status' => 'failed']);
                throw new \Exception($errorMessage);
            }
        } catch (\Exception $e) {
            Log::error('Evolution API Send Message Exception', [
                'error' => $e->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Gagal mengirim pesan: ' . $e->getMessage());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message->load('attachments'),
            ]);
        }

        return redirect()->back()->with('success', 'Pesan terkirim');
    }

    /**
     * Toggle conversation pin
     */
    public function togglePin(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $isPinned = $this->conversationService->togglePin($conversation);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_pinned' => $isPinned,
            ]);
        }

        return redirect()->back();
    }

    /**
     * Toggle conversation mute
     */
    public function toggleMute(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $isMuted = $this->conversationService->toggleMute($conversation);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_muted' => $isMuted,
            ]);
        }

        return redirect()->back();
    }

    /**
     * Archive conversation
     */
    public function archive(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $this->conversationService->archive($conversation);

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('dashboard.inbox')->with('success', 'Percakapan diarsipkan');
    }

    /**
     * Unarchive conversation
     */
    public function unarchive(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $this->conversationService->unarchive($conversation);

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back();
    }

    /**
     * Mark as read (AJAX)
     */
    public function markAsRead(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $this->conversationService->markAsRead($conversation);

        return response()->json(['success' => true]);
    }

    /**
     * Delete conversation
     */
    public function delete(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        \App\Services\AuditLogger::log('Menghapus chat', 'inbox', ['with' => $conversation->contact->name ?? $conversation->contact->phone_number]);

        $conversation->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('dashboard.inbox')->with('success', 'Percakapan dihapus');
    }

    /**
     * Reset AI memory for the contact in this conversation
     */
    public function resetAI(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $contact = $conversation->contact;
        if ($contact) {
            $contact->update(['reset_ai_at' => now()]);
        }

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Percakapan AI berhasil direset.',
            ]);
        }

        return redirect()->back()->with('success', 'Percakapan AI berhasil direset');
    }

    /**
     * Poll for new/updated conversations (sidebar list).
     * Returns lightweight JSON for the conversation sidebar.
     */
    public function pollConversations(Request $request)
    {
        $user = Auth::user();
        $deviceId = $request->query('device');
        $filter = $request->query('filter', 'all');
        $search = $request->query('search');
        // Timestamp: only return conversations whose last_message_at is after this
        $since = $request->query('since'); // ISO8601 string

        if ($search) {
            $conversations = $this->conversationService->search($user->id, $search, $deviceId);
        } else {
            $conversations = $this->conversationService->getUserConversations($user->id, $deviceId, $filter);
        }

        if ($since) {
            $conversations = $conversations->filter(function ($c) use ($since) {
                return !$c->last_message_at || $c->last_message_at->greaterThan($since);
            });
        }

        $data = $conversations->map(function ($c) {
            return [
                'id' => $c->id,
                'contact_name' => $c->contact->name ?? 'Unknown',
                'contact_phone' => $c->contact->display_phone ?? '',
                'contact_avatar' => $c->contact->profile_picture,
                'last_message' => \Illuminate\Support\Str::limit($c->last_message, 50) ?? '',
                'last_message_at' => $c->last_message_at?->toIso8601String(),
                'last_message_human' => $c->last_message_at?->diffForHumans() ?? '-',
                'unread_count' => $c->unread_count,
                'is_pinned' => (bool) $c->is_pinned,
                'is_muted' => (bool) $c->is_muted,
                'is_archived' => (bool) $c->is_archived,
                'is_ai_paused' => (bool) $c->is_ai_paused,
                'device_name' => $c->device ? ($c->device->profile_name ?: $c->device->session_name) : null,
            ];
        });

        return response()->json($data);
    }

    /**
     * Poll for new messages in an active thread.
     * Returns messages with ID greater than ?after=<last_message_id>
     */
    public function pollMessages(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $afterId = (int) $request->query('after', 0);

        // New messages (id > afterId)
        $newMessages = $conversation->messages()
            ->with(['attachments', 'replyTo', 'user'])
            ->where('id', '>', $afterId)
            ->orderBy('id', 'asc')
            ->get();

        // Recently revoked messages — updated in last 30 seconds with message_type = revoke
        // These may have id <= afterId but need to be reflected in the UI in real-time
        $revokedMessages = $conversation->messages()
            ->with(['attachments', 'replyTo', 'user'])
            ->where('message_type', 'revoke')
            ->where('updated_at', '>=', now()->subSeconds(30))
            ->get();

        $allMessages = $newMessages->merge($revokedMessages)->unique('id')->sortBy('id')->values();

        $data = $allMessages->map(function ($m) {
            return [
                'id' => $m->id,
                'direction' => $m->direction,
                'message_text' => $m->message_text,
                'message_type' => $m->message_type,
                'status' => $m->status,
                'ai_reply' => (bool) $m->ai_reply,
                'created_at' => $m->created_at->format('H:i'),
                'is_revoked' => $m->message_type === 'revoke',
                'agent_name' => $m->user?->name ?? 'Agen',
                'attachments' => $m->attachments->map(fn($a) => [
                    'file_url' => $a->file_url,
                    'file_name' => $a->file_name,
                    'mime_type' => $a->mime_type,
                    'file_size' => $a->getFormattedFileSize(),
                    'is_image' => $a->isImage(),
                    'is_audio' => $a->isAudio(),
                ]),
                'reply_to_message_id' => $m->reply_to_message_id,
                'reply_to_message' => $m->replyTo ? [
                    'id' => $m->replyTo->id,
                    'text' => $m->replyTo->message_text,
                    'is_outbound' => $m->replyTo->isOutbound(),
                ] : null,
            ];
        });

        return response()->json($data);
    }

    /**
     * Toggle AI pause status for this conversation
     */
    public function toggleAiPause(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $conversation->update([
            'is_ai_paused' => !$conversation->is_ai_paused
        ]);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_ai_paused' => (bool) $conversation->is_ai_paused,
                'message' => $conversation->is_ai_paused ? 'AI Auto Reply berhasil dijeda.' : 'AI Auto Reply berhasil diaktifkan kembali.',
            ]);
        }

        return redirect()->back()->with('success', $conversation->is_ai_paused ? 'AI Auto Reply berhasil dijeda' : 'AI Auto Reply berhasil diaktifkan kembali');
    }

    /**
     * Get suggested replies for the active conversation
     */
    public function suggestReplies(Conversation $conversation, AIResponseService $aiResponseService)
    {
        $this->authorize('view', $conversation);
        
        $user = Auth::user();
        
        try {
            $suggestions = $aiResponseService->generateSuggestions($user, $conversation);
            
            return response()->json([
                'success' => true,
                'suggestions' => $suggestions,
            ]);
        } catch (\Exception $e) {
            Log::error('Error generating reply suggestions', [
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'suggestions' => [],
            ], 500);
        }
    }

    public function toggleSuggestions(\Illuminate\Http\Request $request)
    {
        $user = Auth::user();
        $aiSetting = $user->aiSetting;
        if (!$aiSetting) {
            $aiSetting = \App\Models\AISetting::create([
                'user_id' => $user->id,
                'bot_name' => 'NexaBot Assistant',
                'language' => 'indonesian',
                'system_prompt' => 'You are a professional customer service assistant. Always answer politely and keep responses concise.',
                'temperature' => 0.7,
                'max_tokens' => 800,
                'response_length' => 'medium',
                'fallback_message' => 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut. Silakan hubungi admin.',
                'is_enabled' => false,
                'is_suggestions_enabled' => true,
                'auto_reply_delay' => 0,
                'knowledge_source' => 'use_knowledge',
                'priority_mode' => 'balanced',
                'context_limit' => 50,
            ]);
        }

        $aiSetting->is_suggestions_enabled = !$aiSetting->is_suggestions_enabled;
        $aiSetting->save();

        \App\Services\AuditLogger::log(
            $aiSetting->is_suggestions_enabled ? 'Mengaktifkan Asisten CS' : 'Menonaktifkan Asisten CS',
            'ai',
            ['is_suggestions_enabled' => $aiSetting->is_suggestions_enabled]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Status Asisten CS ' . ($aiSetting->is_suggestions_enabled ? 'diaktifkan' : 'dinonaktifkan'),
            'is_suggestions_enabled' => $aiSetting->is_suggestions_enabled,
        ]);
    }
}
