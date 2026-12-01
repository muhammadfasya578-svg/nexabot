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
        $owner = method_exists($user, 'getWorkspaceOwner') ? ($user->getWorkspaceOwner() ?? $user) : $user;
        $broadcastSetting = \App\Models\BroadcastSetting::forOwner($owner);

        return view('dashboard.broadcast.create', compact(
            'user',
            'devices',
            'contacts',
            'tags',
            'broadcastSetting'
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
            'message_delay' => 'nullable|integer|min:5|max:86400',
            'send_delay_seconds' => 'nullable|integer|min:5|max:86400',
            'jitter_enabled' => 'nullable|boolean',
            'daily_limit_per_device' => 'nullable|integer|min:1|max:1000',
            'messages_per_recipient' => 'nullable|integer|min:1|max:3',
            'intra_message_delay_seconds' => 'nullable|integer|min:5|max:86400',
            'message_content_2' => 'nullable|string',
            'message_content_3' => 'nullable|string',
            'media_url_2' => 'nullable|string|max:2048',
            'media_url_3' => 'nullable|string|max:2048',
            'send_now' => 'nullable|boolean',
            'scheduled_at' => 'nullable|date|after:now',
            'timezone' => 'nullable|string',
        ]);

        $validated['message_type'] = $messageType;

        // Verify device belongs to workspace owner and is connected
        $owner = method_exists($user, 'getWorkspaceOwner') ? ($user->getWorkspaceOwner() ?? $user) : $user;
        $device = WhatsappDevice::where('id', $validated['device_id'])
            ->where('user_id', $owner->id)
            ->where('status', 'connected')
            ->first();

        if (!$device) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'device_id' => 'Perangkat WhatsApp tidak ditemukan untuk workspace ini atau belum terhubung (connected).',
            ]);
        }

        // Persist delivery settings for workspace owner if submitted in create form
        $broadcastSetting = \App\Models\BroadcastSetting::forOwner($owner);
        if ($request->hasAny(['send_delay_seconds', 'daily_limit_per_device', 'jitter_enabled', 'messages_per_recipient', 'intra_message_delay_seconds'])) {
            $broadcastSetting = \App\Models\BroadcastSetting::updateOrCreate(
                ['user_id' => $owner->id],
                [
                    'send_delay_seconds' => max(5, (int) ($validated['send_delay_seconds'] ?? $validated['message_delay'] ?? $broadcastSetting->send_delay_seconds)),
                    'jitter_enabled' => $request->boolean('jitter_enabled'),
                    'daily_limit_per_device' => (int) ($validated['daily_limit_per_device'] ?? $broadcastSetting->daily_limit_per_device),
                    'messages_per_recipient' => max(1, min(3, (int) ($validated['messages_per_recipient'] ?? $broadcastSetting->messages_per_recipient ?? 1))),
                    'intra_message_delay_seconds' => max(5, (int) ($validated['intra_message_delay_seconds'] ?? $broadcastSetting->intra_message_delay_seconds ?? 8)),
                ]
            );
        }

        // Sequential messages (2 and 3 are optional; empty falls back to message 1)
        $msgCount = max(1, min(3, (int) ($validated['messages_per_recipient'] ?? $broadcastSetting->messages_per_recipient ?? 1)));
        $m1 = trim((string) ($validated['message_content'] ?? ''));
        $m2 = trim((string) ($validated['message_content_2'] ?? ''));
        $m3 = trim((string) ($validated['message_content_3'] ?? ''));
        $extraMessages = [];

        if ($msgCount >= 2) {
            $extraMessages[] = $m2 !== '' ? $m2 : $m1;
        }

        if ($msgCount >= 3) {
            $extraMessages[] = $m3 !== '' ? $m3 : $m1;
        }

        if (!empty($extraMessages)) {
            $validated['variables'] = array_merge($validated['variables'] ?? [], [
                'extra_messages' => $extraMessages,
                'extra_media_urls' => [
                    $validated['media_url_2'] ?? null,
                    $validated['media_url_3'] ?? null,
                ],
            ]);
        }

        $validated['message_delay'] = max(
            \App\Models\BroadcastSetting::MIN_SEND_DELAY,
            (int) ($validated['message_delay'] ?? $validated['send_delay_seconds'] ?? $broadcastSetting->effectiveDelaySeconds())
        );

        // Check package limits (monthly package limit is per recipient)
        $totalRecipients = $this->getTotalRecipientsFromRequest($request, $user);

        // Check daily per-device limit (counted per message, i.e. recipients * messages_per_recipient)
        $totalMessagesRequested = $totalRecipients * $msgCount;
        $dailyLimit = max(1, (int) $broadcastSetting->daily_limit_per_device);
        $usedToday = $this->broadcastService->getDeviceDailyUsage($device->id);
        if (($usedToday + $totalMessagesRequested) > $dailyLimit) {
            $remaining = max(0, $dailyLimit - $usedToday);
            Log::warning('Broadcast rejected: daily device limit exceeded', [
                'user_id' => $user->id,
                'device_id' => $device->id,
                'used_today' => $usedToday,
                'daily_limit' => $dailyLimit,
                'remaining' => $remaining,
                'requested_messages' => $totalMessagesRequested,
            ]);

            return redirect()->back()->with(
                'error',
                "Kuota harian device tercapai (terpakai {$usedToday} dari {$dailyLimit}, sisa {$remaining}). Kurangi penerima atau lanjutkan besok."
            );
        }

        if (!$this->broadcastService->canSendBroadcast($user->id, $totalRecipients)) {
            $monthlyUsage = $this->broadcastService->getMonthlyUsage($user->id);
            $monthlyLimit = $this->getMonthlyLimit($user);
            Log::warning('Broadcast rejected: package or monthly limit exceeded', [
                'user_id' => $user->id,
                'monthly_usage' => $monthlyUsage,
                'monthly_limit' => $monthlyLimit,
                'requested_recipients' => $totalRecipients,
            ]);

            $limitMessage = ($monthlyLimit === null || $monthlyLimit <= 0)
                ? 'Paket Anda saat ini tidak mendukung fitur WhatsApp Broadcast.'
                : "Kuota broadcast bulanan tercapai (terpakai {$monthlyUsage} dari {$monthlyLimit}, butuh {$totalRecipients}).";

            return redirect()->back()->with('error', $limitMessage);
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
                $queued = $this->broadcastService->queueBroadcast($broadcast, true);
                if (!$queued) {
                    $broadcast->update(['status' => 'failed']);
                    Log::error('Broadcast queueBroadcast(sendNow) returned false', [
                        'broadcast_id' => $broadcast->id,
                        'user_id' => $user->id,
                    ]);
                    return redirect()->back()
                        ->with('error', 'Gagal memproses antrean broadcast. Silakan coba lagi.');
                }
                \App\Services\AuditLogger::log('Menjalankan broadcast: ' . $broadcast->campaign_name, 'broadcast', [
                    'campaign' => $broadcast->campaign_name,
                    'recipients' => $totalRecipients,
                ]);
                return redirect()->route('dashboard.broadcast.show', $broadcast->id)
                    ->with('success', 'Broadcast queued successfully');
            } else {
                $scheduled = $this->broadcastService->queueBroadcast($broadcast, false);
                if (!$scheduled) {
                    $broadcast->update(['status' => 'failed']);
                    Log::error('Broadcast queueBroadcast(schedule) returned false', [
                        'broadcast_id' => $broadcast->id,
                        'user_id' => $user->id,
                    ]);
                    return redirect()->back()
                        ->with('error', 'Gagal menjadwalkan broadcast. Silakan coba lagi.');
                }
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
    public function show(Request $request, Broadcast $broadcast): View|\Illuminate\Http\JsonResponse
    {
        $this->authorize('view', $broadcast);

        $user = $request->user();
        $stats = $this->broadcastService->getStats($broadcast);

        if ($request->boolean('poll') || $request->wantsJson()) {
            $signature = md5(json_encode([
                'status' => $broadcast->status,
                'stats' => $stats,
                'logs_count' => $broadcast->logs()->count(),
                'updated_at' => $broadcast->updated_at?->toIso8601String(),
            ]));

            return response()->json([
                'signature' => $signature,
                'status' => $broadcast->status,
                'stats' => $stats,
            ]);
        }
        $recipients = $broadcast->recipients()
            ->with('contact')
            ->paginate(20);

        $contactIds = $recipients->getCollection()
            ->pluck('contact_id')
            ->filter()
            ->unique()
            ->values();

        $logsByContact = $contactIds->isNotEmpty()
            ? $broadcast->logs()
                ->whereIn('contact_id', $contactIds)
                ->orderBy('id')
                ->get()
                ->groupBy('contact_id')
            : collect();

        return view('dashboard.broadcast.show', compact(
            'user',
            'broadcast',
            'stats',
            'recipients',
            'logsByContact'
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
        $owner = method_exists($user, 'getWorkspaceOwner') ? ($user->getWorkspaceOwner() ?? $user) : $user;
        $devices = WhatsappDevice::where('user_id', $owner->id)
            ->where('status', 'connected')
            ->get();
        $contacts = Contact::where('user_id', $owner->id)->get();
        $tags = ContactTag::where('user_id', $owner->id)->get();
        $broadcastSetting = \App\Models\BroadcastSetting::forOwner($owner);

        $vars = is_array($broadcast->variables) ? $broadcast->variables : [];
        $extraMessages = is_array($vars['extra_messages'] ?? null) ? $vars['extra_messages'] : [];
        $extraMediaUrls = is_array($vars['extra_media_urls'] ?? null) ? $vars['extra_media_urls'] : [];
        $initialMessagesPerRecipient = min(3, max(1, count($extraMessages) + 1));
        $selectedContactIds = $broadcast->recipients()->pluck('contact_id')->filter()->values()->toArray();

        return view('dashboard.broadcast.edit', compact(
            'user',
            'broadcast',
            'devices',
            'contacts',
            'tags',
            'broadcastSetting',
            'extraMessages',
            'extraMediaUrls',
            'initialMessagesPerRecipient',
            'selectedContactIds'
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
            'message_delay' => 'nullable|integer|min:5|max:86400',
            'send_delay_seconds' => 'nullable|integer|min:5|max:86400',
            'jitter_enabled' => 'nullable|boolean',
            'daily_limit_per_device' => 'nullable|integer|min:1|max:1000',
            'messages_per_recipient' => 'nullable|integer|min:1|max:3',
            'intra_message_delay_seconds' => 'nullable|integer|min:5|max:86400',
            'message_content_2' => 'nullable|string',
            'message_content_3' => 'nullable|string',
            'media_url_2' => 'nullable|string|max:2048',
            'media_url_3' => 'nullable|string|max:2048',
            'recipient_selection_type' => 'nullable|in:individual,tags,all,filtered,imported',
            'send_now' => 'nullable|boolean',
        ]);

        $user = $request->user();
        $owner = method_exists($user, 'getWorkspaceOwner') ? ($user->getWorkspaceOwner() ?? $user) : $user;
        $broadcastSetting = \App\Models\BroadcastSetting::forOwner($owner);

        if ($request->hasAny(['send_delay_seconds', 'daily_limit_per_device', 'jitter_enabled', 'messages_per_recipient', 'intra_message_delay_seconds'])) {
            $broadcastSetting = \App\Models\BroadcastSetting::updateOrCreate(
                ['user_id' => $owner->id],
                [
                    'send_delay_seconds' => max(5, (int) ($validated['send_delay_seconds'] ?? $validated['message_delay'] ?? $broadcastSetting->send_delay_seconds)),
                    'jitter_enabled' => $request->boolean('jitter_enabled'),
                    'daily_limit_per_device' => max(1, (int) ($validated['daily_limit_per_device'] ?? $broadcastSetting->daily_limit_per_device)),
                    'messages_per_recipient' => max(1, min(3, (int) ($validated['messages_per_recipient'] ?? $broadcastSetting->messages_per_recipient))),
                    'intra_message_delay_seconds' => max(5, (int) ($validated['intra_message_delay_seconds'] ?? $broadcastSetting->intra_message_delay_seconds)),
                ]
            );
        }

        $messagesPerRecipient = (int) ($validated['messages_per_recipient'] ?? $broadcastSetting->messages_per_recipient ?? 1);
        $baseMessage = (string) ($validated['message_content'] ?? '');
        $extraMessages = [];
        if ($messagesPerRecipient >= 2) {
            $msg2 = trim((string) ($validated['message_content_2'] ?? ''));
            $extraMessages[] = $msg2 !== '' ? $msg2 : $baseMessage;
        }
        if ($messagesPerRecipient >= 3) {
            $msg3 = trim((string) ($validated['message_content_3'] ?? ''));
            $extraMessages[] = $msg3 !== '' ? $msg3 : $baseMessage;
        }

        $variables = is_array($broadcast->variables) ? $broadcast->variables : [];
        if (!empty($extraMessages)) {
            $variables['extra_messages'] = $extraMessages;
            $variables['extra_media_urls'] = [
                !empty($validated['media_url_2']) ? $validated['media_url_2'] : null,
                !empty($validated['media_url_3']) ? $validated['media_url_3'] : null,
            ];
        } else {
            unset($variables['extra_messages'], $variables['extra_media_urls']);
        }

        $validated['message_type'] = $messageType;
        $validated['message_delay'] = max(
            \App\Models\BroadcastSetting::MIN_SEND_DELAY,
            (int) ($validated['send_delay_seconds'] ?? $validated['message_delay'] ?? $broadcastSetting->effectiveDelaySeconds())
        );
        $validated['variables'] = !empty($variables) ? $variables : null;

        $newRecipients = null;
        if ($request->filled('recipient_selection_type')) {
            $newRecipients = $this->getRecipientsFromRequest($request, $owner);
            if (empty($newRecipients)) {
                return redirect()->back()->withInput()->with('error', 'Minimal pilih 1 penerima broadcast.');
            }
        }

        if ($request->boolean('send_now')) {
            $recipientCount = $newRecipients !== null ? count($newRecipients) : $broadcast->recipients()->count();
            if ($recipientCount > 0 && !$this->broadcastService->canSendBroadcast($owner->id, $recipientCount)) {
                $monthlyUsage = $this->broadcastService->getMonthlyUsage($owner->id);
                $monthlyLimit = $this->getMonthlyLimit($owner);
                $limitMessage = ($monthlyLimit === null || $monthlyLimit <= 0)
                    ? 'Paket Anda saat ini tidak mendukung fitur WhatsApp Broadcast.'
                    : "Kuota broadcast bulanan tercapai (terpakai {$monthlyUsage} dari {$monthlyLimit}, butuh {$recipientCount}).";

                return redirect()->back()->withInput()->with('error', $limitMessage);
            }
        }

        try {
            $broadcast->update($validated);

            if ($newRecipients !== null) {
                $broadcast->recipients()->delete();
                $this->broadcastService->addRecipients($broadcast, $newRecipients);
                $broadcast->update(['total_recipients' => count($newRecipients)]);
            }

            if ($request->boolean('send_now') && $broadcast->recipients()->count() > 0) {
                $queued = $this->broadcastService->queueBroadcast($broadcast, true);
                if (!$queued) {
                    return redirect()->back()->withInput()
                        ->with('error', 'Gagal memproses pengiriman broadcast. Pastikan perangkat WhatsApp aktif dan terhubung.');
                }
                return redirect()->route('dashboard.broadcast.show', $broadcast->id)
                    ->with('success', 'Broadcast berhasil diperbarui dan sedang dikirim');
            }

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
     * Get broadcast delivery settings for the current workspace owner.
     */
    public function settings(Request $request)
    {
        $user = $request->user();
        if (!$this->canAccessBroadcasts($user)) {
            return response()->json(['status' => 'error', 'message' => 'Fitur Broadcast tidak tersedia pada paket Anda.'], 403);
        }

        $owner = method_exists($user, 'getWorkspaceOwner') ? ($user->getWorkspaceOwner() ?? $user) : $user;
        $setting = \App\Models\BroadcastSetting::forOwner($owner);

        return response()->json([
            'status' => 'success',
            'data' => $setting,
        ]);
    }

    /**
     * Update broadcast delivery settings for the current workspace owner.
     */
    public function updateSettings(\App\Http\Requests\BroadcastSettingRequest $request)
    {
        $user = $request->user();
        $owner = method_exists($user, 'getWorkspaceOwner') ? ($user->getWorkspaceOwner() ?? $user) : $user;
        $validated = $request->validated();

        $setting = \App\Models\BroadcastSetting::updateOrCreate(
            ['user_id' => $owner->id],
            [
                'send_delay_seconds' => max(\App\Models\BroadcastSetting::MIN_SEND_DELAY, (int) $validated['send_delay_seconds']),
                'jitter_enabled' => $request->boolean('jitter_enabled'),
                'daily_limit_per_device' => (int) $validated['daily_limit_per_device'],
                'messages_per_recipient' => max(1, min(3, (int) ($validated['messages_per_recipient'] ?? 1))),
                'intra_message_delay_seconds' => max(5, (int) ($validated['intra_message_delay_seconds'] ?? 8)),
            ]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan pengiriman broadcast berhasil disimpan.',
            'data' => $setting,
        ]);
    }

    /**
     * Check if user can access broadcasts.
     */
    protected function canAccessBroadcasts($user): bool
    {
        return app(\App\Services\EntitlementService::class)->can($user, 'broadcast_enabled');
    }

    /**
     * Get monthly limit for user's package.
     */
    protected function getMonthlyLimit($user): ?int
    {
        $entitlements = app(\App\Services\EntitlementService::class);
        if (!$entitlements->plan($user)) {
            return null;
        }

        $max = $entitlements->limit($user, 'broadcast_recipients_max', 0);

        return $max >= 999999 ? null : $max;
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
        $entitlements = app(\App\Services\EntitlementService::class);
        if (!$entitlements->hasActiveAi($user)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fitur AI Generate memerlukan Add-on AI aktif (atau paket Enterprise).',
            ], 403);
        }

        $aiSetting = $user->aiSetting;

        if (!$aiSetting || !$aiSetting->is_enabled) {
            return response()->json([
                'status' => 'error',
                'message' => 'Koneksi AI Asisten belum diaktifkan. Silakan hubungkan dan aktifkan AI Anda di menu Pengaturan AI terlebih dahulu.',
            ], 422);
        }

        if ($aiSetting->isDeprecatedAiServerSaya()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Engine AI Server Saya sudah tidak tersedia, silakan pilih Cloud AI atau 9Router.',
            ], 422);
        }

        $effectiveEngine = $aiSetting->getEffectiveAiEngine();
        $isNexaEngine = in_array($effectiveEngine, ['nexabot_ai_server', 'ai_nexa', 'ai_9router', 'ai_server_saya'], true);
        if ($isNexaEngine && !$user->canAccessAIServer()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda memerlukan AI Subscription aktif untuk menggunakan Nexa AI.',
            ], 403);
        }

        if ($isNexaEngine) {
            if ($quotaError = app(\App\Services\AiSubscriptionService::class)->isNexaAiQuotaExceeded($user)) {
                return response()->json([
                    'status' => 'error',
                    'message' => $quotaError,
                    'upgrade_url' => route('dashboard.ai-subscription.index'),
                ], 429);
            }
        }

        $connection = $aiSetting->activeConnection;
        $allowedByokProviders = array_keys(config('ai.byok_providers', ['google' => [], 'openrouter' => []]));
        if ($effectiveEngine === 'byok' && $connection && !in_array($connection->provider, $allowedByokProviders, true)) {
            return response()->json([
                'status' => 'error',
                'message' => "Provider {$connection->provider} sudah tidak tersedia, pilih Gemini atau OpenRouter.",
            ], 422);
        }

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
                if ($aiSetting->fallback_provider && in_array($aiSetting->fallback_provider, $allowedByokProviders, true) && $entitlements->can($user, 'custom_fallback_ai')) {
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

            if ($isNexaEngine) {
                $totalTokens = (int) ($response['total_tokens'] ?? (($response['input_tokens'] ?? 0) + ($response['output_tokens'] ?? 0)));
                $usedModel = $aiSetting->local_server_model ?: ($response['model'] ?? 'Nexa AI');

                \App\Models\AIUsageLog::create([
                    'user_id' => $user->id,
                    'device_id' => null,
                    'conversation_id' => null,
                    'request_type' => 'broadcast_ai',
                    'input_tokens' => (int) ($response['input_tokens'] ?? 0),
                    'output_tokens' => (int) ($response['output_tokens'] ?? 0),
                    'total_tokens' => $totalTokens,
                    'response_time_ms' => 0,
                    'status' => 'success',
                    'input_text' => mb_substr($userPrompt, 0, 500),
                    'response_text' => mb_substr(trim($response['content']), 0, 500),
                ]);

                app(\App\Services\AiSubscriptionService::class)->recordUsage(
                    $user,
                    'text',
                    'broadcast_ai',
                    $usedModel,
                    $totalTokens
                );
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
