<?php

namespace App\Http\Controllers;

use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\Contact;
use App\Models\ContactTag;
use App\Models\WhatsappDevice;
use App\Services\Broadcast\BroadcastService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;

class BroadcastController extends Controller
{
    protected BroadcastService $broadcastService;

    public function __construct(BroadcastService $broadcastService)
    {
        $this->broadcastService = $broadcastService;
        $this->middleware('auth');
    }

    /**
     * Display broadcast dashboard.
     */
    public function index(Request $request): View
    {
        $this->ensureMediaUrlColumnExists();
        $user = $request->user();

        // Check if user has access to broadcasts
        if (!$this->canAccessBroadcasts($user)) {
            return view('dashboard.feature_placeholder', [
                'user' => $user,
                'title' => 'WhatsApp Broadcast Campaign',
                'icon' => 'send',
                'description' => 'Kirim pesan siaran massal terjadwal ke daftar kontak WhatsApp Anda.',
                'hasActiveSubscription' => false,
            ]);
        }

        $broadcasts = Broadcast::where('user_id', $user->id)
            ->with(['device', 'subscription.package'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $stats = [
            'total_sent' => Broadcast::where('user_id', $user->id)
                ->whereIn('status', ['sent', 'queued'])
                ->sum('total_recipients'),
            'total_delivered' => Broadcast::where('user_id', $user->id)
                ->sum('delivered_count'),
            'total_failed' => Broadcast::where('user_id', $user->id)
                ->sum('failed_count'),
            'total_recipients' => Broadcast::where('user_id', $user->id)
                ->sum('total_recipients'),
            'monthly_usage' => $this->broadcastService->getMonthlyUsage($user->id),
        ];

        $monthlyLimit = $this->getMonthlyLimit($user);
        $packageName = $user->activeSubscription()?->package->name ?? 'No Subscription';

        return view('dashboard.broadcast.index', compact(
            'user',
            'broadcasts',
            'stats',
            'monthlyLimit',
            'packageName'
        ));
    }

    /**
     * Show the form for creating a new broadcast.
     */
    public function create(Request $request)
    {
        $this->ensureMediaUrlColumnExists();
        $user = $request->user();

        // Check if user has access
        if (!$this->canAccessBroadcasts($user)) {
            return view('dashboard.feature_placeholder', [
                'user' => $user,
                'title' => 'WhatsApp Broadcast Campaign',
                'icon' => 'send',
                'description' => 'Kirim pesan siaran massal terjadwal ke daftar kontak WhatsApp Anda.',
                'hasActiveSubscription' => false,
            ]);
        }

        $devices = WhatsappDevice::where('user_id', $user->id)
            ->where('status', 'connected')
            ->get();

        if ($devices->isEmpty()) {
            return redirect()->route('dashboard.broadcast.index')
                ->with('error', 'Please connect at least one WhatsApp device first');
        }

        $contacts = Contact::where('user_id', $user->id)->get();
        $tags = ContactTag::where('user_id', $user->id)->get();

        return view('dashboard.broadcast.create', compact(
            'user',
            'devices',
            'contacts',
            'tags'
        ));
    }

    /**
     * Store a newly created broadcast in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        @set_time_limit(0);
        $this->ensureMediaUrlColumnExists();
        $user = $request->user();

        // Determine message_type based on presence of media_url and message_content
        $mediaUrl = $request->input('media_url');
        $messageContent = $request->input('message_content');

        if (!empty($mediaUrl)) {
            $path = parse_url($mediaUrl, PHP_URL_PATH) ?: '';
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $isImg = in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp']);
            
            if ($isImg) {
                $messageType = !empty($messageContent) ? 'image_caption' : 'image';
            } else {
                $messageType = !empty($messageContent) ? 'document_caption' : 'document';
            }
        } else {
            $messageType = 'text';
        }

        // Validate input
        $validated = $request->validate([
            'campaign_name' => 'required|string|max:255',
            'device_id' => 'required|exists:whatsapp_devices,id',
            'message_content' => 'nullable|string',
            'media_url' => 'nullable|string|max:2048',
            'recipient_selection_type' => 'required|in:individual,tags,all,filtered,imported',
            'contact_filter' => 'nullable|json',
            'message_delay' => 'nullable|integer|min:1|max:60',
            'send_now' => 'nullable|boolean',
            'scheduled_at' => 'nullable|date|after:now',
            'timezone' => 'nullable|string',
        ]);

        $validated['message_type'] = $messageType;

        // Check package limits
        $totalRecipients = $this->getTotalRecipientsFromRequest($request, $user);

        if (!$this->broadcastService->canSendBroadcast($user->id, $totalRecipients)) {
            return redirect()->back()
                ->with('error', 'You have exceeded your monthly broadcast limit');
        }

        try {
            // Create broadcast
            $broadcast = $this->broadcastService->create($user->id, $validated);

            // Add recipients
            $recipients = $this->getRecipientsFromRequest($request, $user);
            $this->broadcastService->addRecipients($broadcast, $recipients);

            // Queue, schedule, or save as draft
            $isDraft = !$request->has('send_now');

            if ($isDraft) {
                \App\Services\AuditLogger::log('Membuat broadcast draf: ' . $broadcast->campaign_name, 'broadcast', [
                    'campaign' => $broadcast->campaign_name,
                    'recipients' => $totalRecipients,
                ]);
                return redirect()->route('dashboard.broadcast.show', $broadcast->id)
                    ->with('success', 'Broadcast saved as draft successfully');
            }

            $sendNow = empty($validated['scheduled_at']);
            if ($sendNow) {
                $this->broadcastService->queueBroadcast($broadcast, true);
                \App\Services\AuditLogger::log('Menjalankan broadcast: ' . $broadcast->campaign_name, 'broadcast', [
                    'campaign' => $broadcast->campaign_name,
                    'recipients' => $totalRecipients,
                ]);
                return redirect()->route('dashboard.broadcast.show', $broadcast->id)
                    ->with('success', 'Broadcast queued successfully');
            } else {
                $this->broadcastService->queueBroadcast($broadcast, false);
                \App\Services\AuditLogger::log('Menjadwalkan broadcast: ' . $broadcast->campaign_name, 'broadcast', [
                    'campaign' => $broadcast->campaign_name,
                    'recipients' => $totalRecipients,
                    'scheduled_at' => $validated['scheduled_at'] ?? '',
                ]);
                return redirect()->route('dashboard.broadcast.show', $broadcast->id)
                    ->with('success', 'Broadcast scheduled successfully');
            }
        } catch (\Exception $e) {
            Log::error('Broadcast Store Error: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Failed to create broadcast: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified broadcast.
     */
    public function show(Request $request, Broadcast $broadcast): View
    {
        $this->authorize('view', $broadcast);

        $user = $request->user();
        $stats = $this->broadcastService->getStats($broadcast);
        $recipients = $broadcast->recipients()
            ->with('contact')
            ->paginate(20);

        return view('dashboard.broadcast.show', compact(
            'user',
            'broadcast',
            'stats',
            'recipients'
        ));
    }

    /**
     * Show the form for editing the specified broadcast.
     */
    public function edit(Request $request, Broadcast $broadcast): View
    {
        $this->ensureMediaUrlColumnExists();
        $this->authorize('update', $broadcast);

        $user = $request->user();
        $devices = WhatsappDevice::where('user_id', $user->id)
            ->where('status', 'connected')
            ->get();
        $contacts = Contact::where('user_id', $user->id)->get();
        $tags = ContactTag::where('user_id', $user->id)->get();

        return view('dashboard.broadcast.edit', compact(
            'user',
            'broadcast',
            'devices',
            'contacts',
            'tags'
        ));
    }

    /**
     * Update the specified broadcast in storage.
     */
    public function update(Request $request, Broadcast $broadcast): RedirectResponse
    {
        @set_time_limit(0);
        $this->ensureMediaUrlColumnExists();
        $this->authorize('update', $broadcast);

        // Only allow editing draft broadcasts
        if ($broadcast->status !== 'draft') {
            return redirect()->back()
                ->with('error', 'Cannot edit non-draft broadcasts');
        }

        // Determine message_type based on presence of media_url and message_content
        $mediaUrl = $request->input('media_url');
        $messageContent = $request->input('message_content');

        if (!empty($mediaUrl)) {
            $path = parse_url($mediaUrl, PHP_URL_PATH) ?: '';
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $isImg = in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp']);
            
            if ($isImg) {
                $messageType = !empty($messageContent) ? 'image_caption' : 'image';
            } else {
                $messageType = !empty($messageContent) ? 'document_caption' : 'document';
            }
        } else {
            $messageType = 'text';
        }

        $validated = $request->validate([
            'campaign_name' => 'required|string|max:255',
            'device_id' => 'required|exists:whatsapp_devices,id',
            'message_content' => 'nullable|string',
            'media_url' => 'nullable|string|max:2048',
            'message_delay' => 'nullable|integer|min:1|max:60',
        ]);

        $validated['message_type'] = $messageType;

        try {
            $broadcast->update($validated);
            return redirect()->route('dashboard.broadcast.show', $broadcast->id)
                ->with('success', 'Broadcast updated successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to update broadcast');
        }
    }

    /**
     * Delete the specified broadcast.
     */
    public function destroy(Request $request, Broadcast $broadcast): RedirectResponse
    {
        $this->authorize('delete', $broadcast);

        try {
            $campaignName = $broadcast->campaign_name;
            $this->broadcastService->delete($broadcast);

            \App\Services\AuditLogger::log('Menghapus broadcast: ' . $campaignName, 'broadcast', [
                'campaign' => $campaignName,
            ]);

            return redirect()->route('dashboard.broadcast.index')
                ->with('success', 'Broadcast deleted successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to delete broadcast');
        }
    }

    /**
     * Duplicate a broadcast.
     */
    public function duplicate(Request $request, Broadcast $broadcast): RedirectResponse
    {
        $this->authorize('view', $broadcast);

        try {
            $newBroadcast = $this->broadcastService->duplicate($broadcast);
            return redirect()->route('dashboard.broadcast.edit', $newBroadcast->id)
                ->with('success', 'Broadcast duplicated successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to duplicate broadcast');
        }
    }

    /**
     * Cancel a broadcast.
     */
    public function cancel(Request $request, Broadcast $broadcast): RedirectResponse
    {
        $this->authorize('cancel', $broadcast);

        if (!in_array($broadcast->status, ['scheduled', 'queued'])) {
            return redirect()->back()
                ->with('error', 'Cannot cancel broadcast in current state');
        }

        try {
            $this->broadcastService->cancel($broadcast);
            return redirect()->route('dashboard.broadcast.show', $broadcast->id)
                ->with('success', 'Broadcast cancelled successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to cancel broadcast');
        }
    }

    /**
     * Resend failed messages.
     */
    public function resendFailed(Request $request, Broadcast $broadcast): RedirectResponse
    {
        $this->authorize('resendFailed', $broadcast);

        try {
            $failedRecipients = $broadcast->recipients()
                ->where('status', 'failed')
                ->get();

            foreach ($failedRecipients as $recipient) {
                $recipient->update(['status' => 'pending']);
            }

            $this->broadcastService->sendNow($broadcast);

            return redirect()->route('dashboard.broadcast.show', $broadcast->id)
                ->with('success', 'Retrying failed messages');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to resend messages');
        }
    }

    /**
     * Export broadcast results.
     */
    public function export(Request $request, Broadcast $broadcast)
    {
        $this->authorize('view', $broadcast);

        $filename = 'broadcast_' . $broadcast->id . '_' . now()->format('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $recipients = $broadcast->recipients()->with('contact')->get();

        $callback = function () use ($recipients) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Phone Number', 'Contact Name', 'Status', 'Sent At', 'Delivered At', 'Failed Reason']);

            foreach ($recipients as $recipient) {
                fputcsv($file, [
                    $recipient->phone_number,
                    $recipient->contact?->name ?? 'N/A',
                    $recipient->status,
                    $recipient->sent_at?->format('Y-m-d H:i:s'),
                    $recipient->delivered_at?->format('Y-m-d H:i:s'),
                    $recipient->failed_reason,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Check if user can access broadcasts.
     */
    protected function canAccessBroadcasts($user): bool
    {
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return false;
        }

        $package = $subscription->package;

        return $package && in_array($package->slug, ['basic', 'pro', 'pro-ai', 'smart-admission', 'business', 'business-ai']);
    }

    /**
     * Get monthly limit for user's package.
     */
    protected function getMonthlyLimit($user): ?int
    {
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return null;
        }

        $package = $subscription->package;

        return match ($package->slug) {
            'basic' => 10,
            'pro', 'pro-ai', 'smart-admission' => 1000,
            'business', 'business-ai' => null, // Unlimited
            default => 0,
        };
    }

    /**
     * Get recipients from request.
     */
    protected function getRecipientsFromRequest(Request $request, $user): array
    {
        $type = $request->input('recipient_selection_type');

        return match ($type) {
            'individual' => $this->getIndividualRecipients($request),
            'tags' => $this->getTagRecipients($request, $user),
            'all' => $this->getAllRecipients($user),
            'filtered' => $this->getFilteredRecipients($request, $user),
            'imported' => $this->getImportedRecipients($request),
            default => [],
        };
    }

    /**
     * Get individual recipients.
     */
    protected function getIndividualRecipients(Request $request): array
    {
        $contactIds = $request->input('contact_ids', []);

        return Contact::whereIn('id', $contactIds)
            ->get()
            ->map(fn($contact) => [
                'contact_id' => $contact->id,
                'phone_number' => $contact->phone_number,
            ])
            ->toArray();
    }

    /**
     * Get recipients from tags.
     */
    protected function getTagRecipients(Request $request, $user): array
    {
        $tagIds = $request->input('tag_ids', []);

        return Contact::where('user_id', $user->id)
            ->whereHas('tags', function ($q) use ($tagIds) {
                $q->whereIn('id', $tagIds);
            })
            ->get()
            ->map(fn($contact) => [
                'contact_id' => $contact->id,
                'phone_number' => $contact->phone_number,
            ])
            ->toArray();
    }

    /**
     * Get all recipients.
     */
    protected function getAllRecipients($user): array
    {
        return Contact::where('user_id', $user->id)
            ->get()
            ->map(fn($contact) => [
                'contact_id' => $contact->id,
                'phone_number' => $contact->phone_number,
            ])
            ->toArray();
    }

    /**
     * Get filtered recipients.
     */
    protected function getFilteredRecipients(Request $request, $user): array
    {
        // For now, return all contacts of the user
        // Can be extended with more filtering options later
        return Contact::where('user_id', $user->id)
            ->get()
            ->map(fn($contact) => [
                'contact_id' => $contact->id,
                'phone_number' => $contact->phone_number,
            ])
            ->toArray();
    }

    /**
     * Get imported recipients.
     */
    protected function getImportedRecipients(Request $request): array
    {
        $phoneNumbers = $request->input('phone_numbers', []);

        return array_map(function ($phone) {
            return [
                'phone_number' => $phone,
            ];
        }, $phoneNumbers);
    }

    /**
     * Get total recipients from request.
     */
    protected function getTotalRecipientsFromRequest(Request $request, $user): int
    {
        $recipients = $this->getRecipientsFromRequest($request, $user);
        return count($recipients);
    }

    /**
     * Generate / rewrite message content using user's active AI connection.
     */
    public function aiGenerate(Request $request)
    {
        $request->validate([
            'message_content' => 'nullable|string',
            'prompt' => 'nullable|string',
        ]);

        $user = $request->user();
        $aiSetting = $user->aiSetting;

        if (!$aiSetting || !$aiSetting->is_enabled) {
            return response()->json([
                'status' => 'error',
                'message' => 'Koneksi AI Asisten belum diaktifkan. Silakan hubungkan dan aktifkan AI Anda di menu Pengaturan AI terlebih dahulu.',
            ], 422);
        }

        $connection = $aiSetting->activeConnection;

        $userMessage = $request->input('message_content') ?: '';
        $customPrompt = $request->input('prompt') ?: '';

        if (empty($userMessage) && empty($customPrompt)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Silakan ketik draf pesan atau instruksi AI terlebih dahulu.',
            ], 422);
        }

        $systemPrompt = "You are a professional marketing and communications assistant. " .
            "Your task is to create, improve, rewrite, or expand the user's draft WhatsApp message.\n\n" .
            "CRITICAL RULES:\n" .
            "1. You MUST preserve or include custom variables in the text where appropriate, specifically: `@name`, `@phone`, `@tag`, and `@my-phone`. " .
            "Ensure these variables remain in the message exactly as written (e.g. do not translate them, do not replace them with dummy names, do not wrap them in braces, do not remove the `@` symbol).\n" .
            "2. Make the message engaging, neat, and highly effective for WhatsApp broadcasting.\n" .
            "3. Format the response nicely using line breaks, emojis, and professional formatting.\n" .
            "4. Return ONLY the final message content. Do not include conversational remarks, prefixes like 'Here is your message:', or quotes around the text.\n" .
            "5. You can use standard WhatsApp Markdown formatting to highlight key terms or create lists:\n" .
            "   - Bold: wrap text in `*` (e.g. `*bold text*`)\n" .
            "   - Italic: wrap text in `_` (e.g. `_italic text_`)\n" .
            "   - Strikethrough: wrap text in `~` (e.g. `~strikethrough text~`)\n" .
            "   - Monospace (Code): wrap text in ```` ``` ```` (e.g. ```` ```monospace text``` ````)\n" .
            "   - Bullet Lists: start lines with `- ` followed by a space\n" .
            "   - Numbered Lists: start lines with `<number>. ` (e.g. `1. `, `2. `) followed by a space\n" .
            "   - Links: write full URLs directly (e.g. `https://example.com`)";

        if ($customPrompt && !empty($userMessage)) {
            $systemPrompt .= "\n\nSpecific Instruction from user: " . $customPrompt;
        }

        try {
            $response = null;
            $connectionFailure = false;
            $userPrompt = empty($userMessage)
                ? "Create a new WhatsApp broadcast message from scratch based on this instruction: " . $customPrompt
                : "Rewrite this message: " . $userMessage;

            // 1. Try active connection
            if ($connection) {
                try {
                    $driver = \App\Services\AI\Providers\BYOKProviderManager::makeDriver($connection);
                    $res = $driver->generateResponse(
                        $systemPrompt,
                        [],
                        $userPrompt
                    );

                    if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                        $response = $res;
                    } else {
                        $connectionFailure = true;
                        Log::warning('Broadcast AI Generate: active connection response invalid (empty or default fallback).');
                    }
                } catch (\Exception $e) {
                    $connectionFailure = true;
                    Log::warning('Broadcast AI Generate: active connection failed, checking custom fallback...', [
                        'user_id' => $user->id,
                        'provider' => $connection->provider,
                        'error' => $e->getMessage(),
                    ]);
                }
            } else {
                $connectionFailure = true;
            }

            // 2. Custom Premium AI Fallback (anti-down)
            if (!$response || $connectionFailure) {
                if ($aiSetting->fallback_provider) {
                    try {
                        Log::info('Broadcast AI Generate: Using custom AI Fallback (anti-down)', [
                            'user_id' => $user->id,
                            'fallback_provider' => $aiSetting->fallback_provider,
                            'fallback_model' => $aiSetting->fallback_model,
                        ]);

                        $fallbackConnection = new \App\Models\UserAIConnection();
                        $fallbackConnection->provider = $aiSetting->fallback_provider;
                        $fallbackConnection->api_key = $aiSetting->fallback_api_key;
                        $fallbackConnection->selected_model = $aiSetting->fallback_model;
                        $fallbackConnection->custom_url = $aiSetting->fallback_base_url;

                        $fallbackDriver = \App\Services\AI\Providers\BYOKProviderManager::makeDriver($fallbackConnection);
                        $res = $fallbackDriver->generateResponse(
                            $systemPrompt,
                            [],
                            $userPrompt
                        );

                        if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                            $response = $res;
                            $connectionFailure = false;
                        } else {
                            Log::warning('Broadcast AI Generate: Custom AI Fallback response invalid (empty or default fallback).');
                        }
                    } catch (\Exception $fallbackEx) {
                        Log::error('Broadcast AI Generate: Custom AI Fallback failed', [
                            'user_id' => $user->id,
                            'error' => $fallbackEx->getMessage(),
                        ]);
                    }
                }
            }

            // 3. Platform Fallback
            if (!$response || $connectionFailure) {
                $fallbackProvider = \App\Services\AI\Providers\GeminiProvider::forPlatformFallback();
                if ($fallbackProvider->isAvailable()) {
                    Log::info('Broadcast AI Generate: Using platform Gemini fallback', [
                        'model' => $fallbackProvider->getModel(),
                    ]);
                    try {
                        $res = $fallbackProvider->generateResponse(
                            $systemPrompt,
                            [],
                            $userPrompt
                        );

                        if (\App\Services\AI\AIResponseService::isValidAIResponse($res)) {
                            $response = $res;
                            $connectionFailure = false;
                        } else {
                            Log::warning('Broadcast AI Generate: Platform Gemini fallback response invalid (empty or default fallback).');
                        }
                    } catch (\Exception $geminiEx) {
                        Log::error('Broadcast AI Generate: Platform Gemini fallback failed', [
                            'user_id' => $user->id,
                            'error' => $geminiEx->getMessage(),
                        ]);
                    }
                }
            }

            if (!$response) {
                throw new \Exception('All AI generators failed or returned invalid responses.');
            }

            return response()->json([
                'status' => 'success',
                'content' => trim($response['content']),
            ]);
        } catch (\Exception $e) {
            Log::error('AI generate broadcast message failed: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menghasilkan pesan via AI: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload media file for broadcast campaigns.
     */
    public function uploadMedia(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:20480', // up to 20MB
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('automation_uploads', 'public');
            
            return response()->json([
                'success' => true,
                'url' => asset('storage/' . $path)
            ]);
        }

        return response()->json([
            'success' => false,
            'error' => 'No file uploaded.'
        ], 400);
    }

    /**
     * Ensure the media_url column exists in the broadcasts table.
     */
    protected function ensureMediaUrlColumnExists()
    {
        if (!\Schema::hasColumn('broadcasts', 'media_url')) {
            try {
                \Schema::table('broadcasts', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('media_url', 2048)->nullable()->after('message_content');
                });
            } catch (\Exception $e) {
                \Log::error('BroadcastController: Failed to add media_url column: ' . $e->getMessage());
            }
        }
    }
}
