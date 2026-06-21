<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ContactNote;
use App\Models\ContactTag;
use App\Services\ContactService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContactController extends Controller
{
    protected ContactService $contactService;

    public function __construct(ContactService $contactService)
    {
        $this->contactService = $contactService;
    }

    /**
     * Show all contacts
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $search = $request->query('search');
        $tagId = $request->query('tag');

        if ($search) {
            $contacts = $this->contactService->search($user->id, $search);
        } elseif ($tagId) {
            $contacts = $this->contactService->getByTag($user->id, $tagId);
        } else {
            $contacts = $this->contactService->getUserContacts($user->id);
        }

        // Get user's tags
        $tags = ContactTag::where('user_id', $user->id)->get();

        // Get statistics
        $stats = $this->contactService->getStatistics($user->id);

        return view('dashboard.contacts.index', compact('contacts', 'tags', 'stats', 'search', 'tagId'));
    }

    /**
     * Show contact profile
     */
    public function show(Contact $contact)
    {
        $this->authorize('view', $contact);

        // Get conversation count
        $conversationCount = $contact->conversation()->count();
        $messageCount = $contact->messages()->count();

        // Get recent messages
        $recentMessages = $contact->messages()
            ->with('attachments')
            ->latest()
            ->limit(10)
            ->get();

        return view('dashboard.contacts.show', compact('contact', 'conversationCount', 'messageCount', 'recentMessages'));
    }

    /**
     * Create contact form
     */
    public function create()
    {
        $user = Auth::user();
        $devices = $user->whatsappDevices()->where('status', 'connected')->get();
        $tags = ContactTag::where('user_id', $user->id)->get();

        return view('dashboard.contacts.create', compact('devices', 'tags'));
    }

    /**
     * Store new contact
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:20',
            'device_id' => 'required|exists:whatsapp_devices,id',
            'tags' => 'array|exists:contact_tags,id',
        ]);

        $subscription = $user->activeSubscription();
        $packageSlug = $subscription?->package?->slug ?? 'default';
        $maxLeads = config("package_features.{$packageSlug}.crm_leads_max", 0);

        // Check if the contact already exists
        $exists = Contact::where('user_id', $user->id)
            ->where('phone_number', $validated['phone_number'])
            ->exists();

        if (!$exists) {
            $currentLeads = Contact::where('user_id', $user->id)->count();
            if ($currentLeads >= $maxLeads) {
                return redirect()->route('dashboard.subscription')
                    ->with('error', "Limit kontak/lead paket Anda ({$maxLeads}) telah tercapai. Silakan tingkatkan paket Anda.");
            }
        }

        $device = $user->whatsappDevices()->findOrFail($validated['device_id']);

        $contact = $this->contactService->createOrUpdate(
            $device,
            $validated['phone_number'],
            $validated['name']
        );

        $wasRecentlyCreated = $contact->wasRecentlyCreated;

        // Add tags
        if ($request->has('tags')) {
            foreach ($validated['tags'] as $tagId) {
                $this->contactService->addTag($contact, $tagId);
            }
        }

        // Trigger contact_created workflows if any
        $subscription = $user->activeSubscription();
        if ($subscription && in_array($subscription->package->slug, ['basic', 'pro', 'pro-ai', 'business', 'business-ai', 'smart-admission'])) {
            if ($wasRecentlyCreated) {
                $contactTriggers = \App\Models\AutomationTrigger::where('trigger_type', 'contact_created')
                    ->whereHas('automation', function ($q) use ($user) {
                        $q->where('user_id', $user->id)->where('status', 'active');
                    })
                    ->get();

                foreach ($contactTriggers as $trigger) {
                    \App\Jobs\ExecuteWorkflowJob::dispatch(
                        $trigger->automation,
                        'contact_created',
                        [
                            'contact_id' => $contact->id,
                            'device_id' => $device->id,
                            'text' => '',
                        ],
                        $trigger->node_id
                    );
                }
            }
        }

        \App\Services\AuditLogger::log('Membuat lead baru', 'crm', [
            'name' => $contact->name,
            'phone' => $contact->phone_number,
        ]);

        return redirect()->route('dashboard.contacts.show', $contact)
            ->with('success', 'Kontak berhasil dibuat');
    }

    /**
     * Edit contact form
     */
    public function edit(Contact $contact)
    {
        $this->authorize('update', $contact);

        $user = Auth::user();
        $devices = $user->whatsappDevices()->where('status', 'connected')->get();
        $tags = ContactTag::where('user_id', $user->id)->get();
        $contactTags = $contact->tags()->pluck('contact_tags.id')->toArray();

        return view('dashboard.contacts.edit', compact('contact', 'devices', 'tags', 'contactTags'));
    }

    /**
     * Update contact
     */
    public function update(Request $request, Contact $contact)
    {
        $this->authorize('update', $contact);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:20',
            'tags' => 'array|exists:contact_tags,id',
        ]);

        $contact->update($validated);

        // Update tags
        if ($request->has('tags')) {
            $contact->tags()->sync($validated['tags']);
        } else {
            $contact->tags()->detach();
        }

        \App\Services\AuditLogger::log('Mengubah lead', 'crm', [
            'name' => $contact->name,
            'phone' => $contact->phone_number,
        ]);

        return redirect()->route('dashboard.contacts.show', $contact)
            ->with('success', 'Kontak berhasil diperbarui');
    }

    /**
     * Delete contact
     */
    public function delete(Contact $contact)
    {
        $this->authorize('delete', $contact);

        \App\Services\AuditLogger::log('Menghapus lead', 'crm', [
            'name' => $contact->name,
            'phone' => $contact->phone_number,
        ]);

        $this->contactService->delete($contact);

        return redirect()->route('dashboard.contacts')
            ->with('success', 'Kontak berhasil dihapus');
    }

    /**
     * Add note to contact
     */
    public function addNote(Request $request, Contact $contact)
    {
        $this->authorize('update', $contact);

        $validated = $request->validate([
            'content' => 'required|string',
            'note_type' => 'in:general,sales,support,internal',
        ]);

        $this->contactService->createNote(
            $contact,
            Auth::id(),
            $validated['content'],
            $validated['note_type'] ?? 'general'
        );

        return redirect()->back()->with('success', 'Catatan ditambahkan');
    }

    /**
     * Update note
     */
    public function updateNote(Request $request, ContactNote $note)
    {
        $this->authorize('update', $note->contact);

        $validated = $request->validate([
            'content' => 'required|string',
            'note_type' => 'in:general,sales,support,internal',
        ]);

        $this->contactService->updateNote($note, $validated['content'], $validated['note_type']);

        return redirect()->back()->with('success', 'Catatan diperbarui');
    }

    /**
     * Delete note
     */
    public function deleteNote(ContactNote $note)
    {
        $this->authorize('update', $note->contact);

        $this->contactService->deleteNote($note);

        return redirect()->back()->with('success', 'Catatan dihapus');
    }

    /**
     * Toggle note pin (AJAX)
     */
    public function toggleNotePin(ContactNote $note)
    {
        $this->authorize('update', $note->contact);

        $isPinned = $this->contactService->togglePinNote($note);

        return response()->json(['success' => true, 'is_pinned' => $isPinned]);
    }

    /**
     * Add tag to contact (AJAX)
     */
    public function addTag(Request $request, Contact $contact)
    {
        $this->authorize('update', $contact);

        $validated = $request->validate([
            'tag_id' => 'required|exists:contact_tags,id',
        ]);

        $this->contactService->addTag($contact, $validated['tag_id']);

        return response()->json(['success' => true]);
    }

    /**
     * Remove tag from contact (AJAX)
     */
    public function removeTag(Request $request, Contact $contact)
    {
        $this->authorize('update', $contact);

        $validated = $request->validate([
            'tag_id' => 'required|exists:contact_tags,id',
        ]);

        $this->contactService->removeTag($contact, $validated['tag_id']);

        return response()->json(['success' => true]);
    }

    /**
     * Block contact
     */
    public function block(Contact $contact)
    {
        $this->authorize('update', $contact);

        $this->contactService->block($contact);

        return redirect()->back()->with('success', 'Kontak diblokir');
    }

    /**
     * Unblock contact
     */
    public function unblock(Contact $contact)
    {
        $this->authorize('update', $contact);

        $this->contactService->unblock($contact);

        return redirect()->back()->with('success', 'Kontak dilepas blokir');
    }

    /**
     * Reset AI memory for this contact
     */
    public function resetAI(Contact $contact)
    {
        $this->authorize('update', $contact);

        $contact->update(['reset_ai_at' => now()]);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Percakapan AI berhasil direset.',
            ]);
        }

        return redirect()->back()->with('success', 'Percakapan AI berhasil direset');
    }
}
