<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Contact;
use App\Models\Message;
use App\Services\ConversationService;
use App\Services\MessageService;
use App\Services\ContactService;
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
        $deviceId = $request->query('device');
        $filter = $request->query('filter', 'all');
        $search = $request->query('search');

        // Get conversations
        if ($search) {
            $conversations = $this->conversationService->search($user->id, $search);
        } else {
            $conversations = $this->conversationService->getUserConversations($user->id, $deviceId, $filter);
        }

        // Get user devices
        $devices = $user->whatsappDevices()->where('status', 'connected')->get();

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

        // Get conversations for the left sidebar
        $user = Auth::user();
        $deviceId = $request->query('device');
        $filter = $request->query('filter', 'all');
        $search = $request->query('search');

        if ($search) {
            $conversations = $this->conversationService->search($user->id, $search);
        } else {
            $conversations = $this->conversationService->getUserConversations($user->id, $deviceId, $filter);
        }

        // Get user devices
        $devices = $user->whatsappDevices()->where('status', 'connected')->get();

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

        $validated = $request->validate([
            'message' => 'required|string|max:4096',
        ]);

        $message = $this->messageService->sendMessage(
            $conversation->device,
            $conversation->contact,
            $validated['message']
        );

        // Send to WhatsApp Engine API
        try {
            $evolutionService = new \App\Services\EvolutionApiService();
            $result = $evolutionService->sendMessage(
                $conversation->device->session_name,
                $conversation->contact->phone_number,
                $validated['message']
            );

            if (isset($result['success']) && $result['success']) {
                $this->messageService->markAsSent($message, $result['waMessageId'] ?? null);
            } else {
                Log::error('Evolution API Send Message Failed', [
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Evolution API Send Message Exception', [
                'error' => $e->getMessage(),
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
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
}
