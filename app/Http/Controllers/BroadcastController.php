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
    public function create(Request $request): View
    {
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
        $user = $request->user();

        // Validate input
        $validated = $request->validate([
            'campaign_name' => 'required|string|max:255',
            'device_id' => 'required|exists:whatsapp_devices,id',
            'message_type' => 'required|in:text,image,document,image_caption,document_caption',
            'message_content' => 'required|string',
            'recipient_selection_type' => 'required|in:individual,tags,all,filtered,imported',
            'contact_filter' => 'nullable|json',
            'message_delay' => 'nullable|integer|min:1|max:60',
            'send_now' => 'nullable|boolean',
            'scheduled_at' => 'nullable|date|after:now',
            'timezone' => 'nullable|string',
        ]);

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

            // Queue or schedule
            $sendNow = $request->boolean('send_now', false);
            if ($sendNow) {
                $this->broadcastService->queueBroadcast($broadcast, true);
                return redirect()->route('dashboard.broadcast.show', $broadcast->id)
                    ->with('success', 'Broadcast queued successfully');
            } else {
                $this->broadcastService->queueBroadcast($broadcast, false);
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
        $this->authorize('update', $broadcast);

        // Only allow editing draft broadcasts
        if ($broadcast->status !== 'draft') {
            return redirect()->back()
                ->with('error', 'Cannot edit non-draft broadcasts');
        }

        $validated = $request->validate([
            'campaign_name' => 'required|string|max:255',
            'device_id' => 'required|exists:whatsapp_devices,id',
            'message_type' => 'required|in:text,image,document,image_caption,document_caption',
            'message_content' => 'required|string',
            'message_delay' => 'nullable|integer|min:1|max:60',
        ]);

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
            $this->broadcastService->delete($broadcast);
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
        $this->authorize('update', $broadcast);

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
        $this->authorize('update', $broadcast);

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

        $callback = function() use ($recipients) {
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
        
        // Basic package doesn't have broadcast access
        return $package && $package->slug !== 'basic';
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
            'pro' => 1000,
            'business' => null, // Unlimited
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
            ->whereHas('tags', function($q) use ($tagIds) {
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
        
        return array_map(function($phone) {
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
}
