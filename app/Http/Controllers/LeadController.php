<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ContactActivity;
use App\Models\ContactNote;
use App\Models\ContactReminder;
use App\Models\ContactTag;
use App\Models\Message;
use App\Models\Notification;
use App\Services\ContactService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeadController extends Controller
{
    protected ContactService $contactService;

    public function __construct(ContactService $contactService)
    {
        $this->contactService = $contactService;
    }

    /**
     * Show the CRM Kanban board
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Ensure CRM default tags exist
        $crmTags = [
            ['name' => 'Hot Lead', 'color' => '#ef4444'],
            ['name' => 'Cold Lead', 'color' => '#3b82f6'],
            ['name' => 'Business', 'color' => '#6366f1'],
            ['name' => 'UMKM', 'color' => '#f59e0b'],
            ['name' => 'Customer Lama', 'color' => '#10b981'],
            ['name' => 'Customer Baru', 'color' => '#ec4899'],
        ];
        foreach ($crmTags as $t) {
            ContactTag::firstOrCreate(
                ['user_id' => $user->id, 'name' => $t['name']],
                ['color' => $t['color']]
            );
        }

        // Get query parameters
        $search = $request->query('search');
        $tagId = $request->query('tag');
        $statusFilter = $request->query('status');

        // Build core query
        $query = Contact::where('user_id', $user->id)
            ->with(['tags', 'device']);

        // Search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhereHas('tags', function ($tagQuery) use ($search) {
                      $tagQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Tag filter
        if ($tagId) {
            $query->whereHas('tags', function ($q) use ($tagId) {
                $q->where('contact_tags.id', $tagId);
            });
        }

        // Status filter
        if ($statusFilter) {
            $query->where('lead_status', $statusFilter);
        }

        $allLeads = $query->orderBy('last_interaction', 'desc')->get();

        // Stages structure
        $stages = [
            'new' => [
                'label' => 'Lead Baru',
                'color' => 'bg-blue-50 text-blue-700 border-blue-200',
                'header_color' => 'border-blue-500',
                'dot_color' => 'bg-blue-500',
                'leads' => collect()
            ],
            'prospect' => [
                'label' => 'Prospek',
                'color' => 'bg-purple-50 text-purple-700 border-purple-200',
                'header_color' => 'border-purple-500',
                'dot_color' => 'bg-purple-500',
                'leads' => collect()
            ],
            'follow_up' => [
                'label' => 'Follow Up',
                'color' => 'bg-yellow-50 text-yellow-700 border-yellow-200',
                'header_color' => 'border-yellow-500',
                'dot_color' => 'bg-yellow-500',
                'leads' => collect()
            ],
            'negotiation' => [
                'label' => 'Negosiasi',
                'color' => 'bg-orange-50 text-orange-700 border-orange-200',
                'header_color' => 'border-orange-500',
                'dot_color' => 'bg-orange-500',
                'leads' => collect()
            ],
            'closing' => [
                'label' => 'Closing',
                'color' => 'bg-green-50 text-green-700 border-green-200',
                'header_color' => 'border-green-500',
                'dot_color' => 'bg-green-500',
                'leads' => collect()
            ],
            'lost' => [
                'label' => 'Tidak Jadi',
                'color' => 'bg-red-50 text-red-700 border-red-200',
                'header_color' => 'border-red-500',
                'dot_color' => 'bg-red-500',
                'leads' => collect()
            ],
        ];

        // Populate stages
        foreach ($allLeads as $lead) {
            $status = $lead->lead_status ?: 'new';
            if (isset($stages[$status])) {
                $stages[$status]['leads']->push($lead);
            } else {
                $stages['new']['leads']->push($lead);
            }
        }

        // Calculate statistics based on ALL user leads (unfiltered)
        $totalLeads = Contact::where('user_id', $user->id)->count();
        $totalPipelineValue = Contact::where('user_id', $user->id)->sum('lead_value');

        $stats = [];
        foreach (array_keys($stages) as $key) {
            $stats[$key] = Contact::where('user_id', $user->id)
                ->where('lead_status', $key)
                ->count();
        }

        // Value stats per stage
        $valueStats = [];
        foreach (array_keys($stages) as $key) {
            $valueStats[$key] = Contact::where('user_id', $user->id)
                ->where('lead_status', $key)
                ->sum('lead_value');
        }

        // All tags for filters
        $tags = ContactTag::where('user_id', $user->id)->get();

        // Upcoming reminders for the user (next 24 hours, unnotified)
        $upcomingReminders = ContactReminder::where('user_id', $user->id)
            ->where('is_notified', false)
            ->where('reminder_at', '<=', now()->addHours(24))
            ->where('reminder_at', '>=', now())
            ->with('contact')
            ->orderBy('reminder_at', 'asc')
            ->get();

        return view('dashboard.leads.index', compact(
            'stages', 'stats', 'totalLeads', 'totalPipelineValue', 'valueStats',
            'tags', 'search', 'tagId', 'statusFilter', 'upcomingReminders'
        ));
    }

    /**
     * Update lead status (Kanban Drag & Drop)
     */
    public function updateStatus(Request $request)
    {
        $stageLabels = [
            'new' => 'Lead Baru',
            'prospect' => 'Prospek',
            'follow_up' => 'Follow Up',
            'negotiation' => 'Negosiasi',
            'closing' => 'Closing',
            'lost' => 'Tidak Jadi',
        ];

        $validated = $request->validate([
            'contact_id' => 'required|exists:contacts,id',
            'status' => 'required|in:new,prospect,follow_up,negotiation,closing,lost'
        ]);

        $contact = Contact::where('user_id', Auth::id())
            ->findOrFail($validated['contact_id']);

        $oldStatus = $contact->lead_status ?: 'new';
        $newStatus = $validated['status'];

        $contact->update(['lead_status' => $newStatus]);

        // Log activity
        if ($oldStatus !== $newStatus) {
            ContactActivity::create([
                'contact_id' => $contact->id,
                'user_id'    => Auth::id(),
                'activity_type' => 'status_change',
                'description' => "Lead dipindahkan dari **{$stageLabels[$oldStatus]}** ke **{$stageLabels[$newStatus]}**",
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status lead berhasil diperbarui',
            'lead_status' => $newStatus
        ]);
    }

    /**
     * Show lead details in side panel (JSON)
     */
    public function show(Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        // Load relationships
        $contact->load(['tags', 'device']);
        $notes = $contact->notes()->with('user')->get();

        // Load recent messages
        $messages = $contact->messages()
            ->orderBy('created_at', 'asc')
            ->take(100)
            ->get();

        $allTags = ContactTag::where('user_id', Auth::id())->get();

        // Load reminders (not yet notified + future)
        $reminders = ContactReminder::where('contact_id', $contact->id)
            ->orderBy('reminder_at', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'contact' => [
                'id' => $contact->id,
                'name' => $contact->name ?: $contact->phone_number,
                'phone_number' => $contact->phone_number,
                'lead_status' => $contact->lead_status ?: 'new',
                'lead_value' => $contact->lead_value ?? 0,
                'created_at' => $contact->created_at->format('d M Y H:i'),
                'last_active' => $contact->last_interaction ? $contact->last_interaction->diffForHumans() : 'Tidak aktif',
                'total_messages' => $contact->messages()->count(),
                'profile_picture' => $contact->profile_picture,
            ],
            'notes' => $notes->map(function ($note) {
                return [
                    'id' => $note->id,
                    'content' => $note->content,
                    'note_type' => $note->note_type,
                    'is_pinned' => $note->is_pinned,
                    'created_at' => $note->created_at->format('d M Y H:i'),
                    'user_name' => $note->user ? $note->user->name : 'System',
                ];
            }),
            'tags' => $contact->tags->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'color' => $tag->color,
                ];
            }),
            'all_tags' => $allTags->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'color' => $tag->color,
                ];
            }),
            'messages' => $messages->map(function ($msg) {
                return [
                    'id' => $msg->id,
                    'direction' => $msg->direction,
                    'message_text' => $msg->message_text,
                    'created_at' => $msg->created_at->format('d M Y H:i'),
                    'ai_reply' => (bool)$msg->ai_reply,
                ];
            }),
            'reminders' => $reminders->map(function ($r) {
                return [
                    'id' => $r->id,
                    'reminder_at' => $r->reminder_at->format('d M Y H:i'),
                    'reminder_at_raw' => $r->reminder_at->toDateTimeLocalString(),
                    'note' => $r->note,
                    'is_notified' => $r->is_notified,
                    'is_overdue' => $r->reminder_at->isPast(),
                ];
            }),
        ]);
    }

    /**
     * Get activity timeline for a lead
     */
    public function activities(Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        $activities = ContactActivity::where('contact_id', $contact->id)
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get();

        return response()->json([
            'success' => true,
            'activities' => $activities->map(function (ContactActivity $a) {
                return [
                    'id' => $a->id,
                    'activity_type' => $a->activity_type,
                    'description' => $a->description,
                    'icon' => $a->getIcon(),
                    'color_classes' => $a->getColorClasses(),
                    'created_at' => $a->created_at->format('d M Y H:i'),
                    'created_at_human' => $a->created_at->diffForHumans(),
                ];
            }),
        ]);
    }

    /**
     * Update specific lead fields
     */
    public function updateField(Request $request, Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:20',
            'lead_status' => 'nullable|in:new,prospect,follow_up,negotiation,closing,lost',
        ]);

        $contact->update(array_filter($validated));

        return response()->json([
            'success' => true,
            'message' => 'Detail lead berhasil diperbarui',
            'contact' => $contact
        ]);
    }

    /**
     * Update lead value (Potensi Nilai Transaksi)
     */
    public function updateValue(Request $request, Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'lead_value' => 'required|numeric|min:0',
        ]);

        $oldValue = $contact->lead_value ?? 0;
        $contact->update(['lead_value' => $validated['lead_value']]);

        // Log activity if value changed
        if ((float)$oldValue !== (float)$validated['lead_value']) {
            $formatted = 'Rp' . number_format($validated['lead_value'], 0, ',', '.');
            ContactActivity::create([
                'contact_id'    => $contact->id,
                'user_id'       => Auth::id(),
                'activity_type' => 'value_updated',
                'description'   => "Nilai transaksi diperbarui menjadi **{$formatted}**",
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Nilai lead berhasil diperbarui',
            'lead_value' => $contact->lead_value,
        ]);
    }

    /**
     * Add note via CRM
     */
    public function addNote(Request $request, Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'content' => 'required|string',
            'note_type' => 'nullable|string|in:general,sales,support,internal',
        ]);

        $note = $this->contactService->createNote(
            $contact,
            Auth::id(),
            $validated['content'],
            $validated['note_type'] ?? 'general'
        );

        // Log activity
        ContactActivity::create([
            'contact_id'    => $contact->id,
            'user_id'       => Auth::id(),
            'activity_type' => 'note_added',
            'description'   => 'Catatan baru ditambahkan: "' . \Str::limit($validated['content'], 80) . '"',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Catatan berhasil ditambahkan',
            'note' => [
                'id' => $note->id,
                'content' => $note->content,
                'note_type' => $note->note_type,
                'is_pinned' => $note->is_pinned,
                'created_at' => $note->created_at->format('d M Y H:i'),
                'user_name' => Auth::user()->name,
            ]
        ]);
    }

    /**
     * Add tag via CRM
     */
    public function addTag(Request $request, Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'tag_id' => 'required|exists:contact_tags,id',
        ]);

        $this->contactService->addTag($contact, $validated['tag_id']);
        $tag = ContactTag::find($validated['tag_id']);

        // Log activity
        ContactActivity::create([
            'contact_id'    => $contact->id,
            'user_id'       => Auth::id(),
            'activity_type' => 'tag_added',
            'description'   => "Tag **{$tag->name}** ditambahkan ke lead ini",
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tag berhasil ditambahkan',
            'tag' => [
                'id' => $tag->id,
                'name' => $tag->name,
                'color' => $tag->color,
            ]
        ]);
    }

    /**
     * Remove tag via CRM
     */
    public function removeTag(Request $request, Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'tag_id' => 'required|exists:contact_tags,id',
        ]);

        $this->contactService->removeTag($contact, $validated['tag_id']);

        return response()->json([
            'success' => true,
            'message' => 'Tag berhasil dihapus'
        ]);
    }

    /**
     * Add reminder for a lead
     */
    public function addReminder(Request $request, Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'reminder_at' => 'required|date|after:now',
            'note'        => 'nullable|string|max:500',
        ]);

        $reminder = ContactReminder::create([
            'contact_id'  => $contact->id,
            'user_id'     => Auth::id(),
            'reminder_at' => $validated['reminder_at'],
            'note'        => $validated['note'] ?? null,
            'is_notified' => false,
        ]);

        // Log activity
        ContactActivity::create([
            'contact_id'    => $contact->id,
            'user_id'       => Auth::id(),
            'activity_type' => 'reminder_set',
            'description'   => 'Reminder dijadwalkan pada ' . $reminder->reminder_at->format('d M Y H:i'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Reminder berhasil ditambahkan',
            'reminder' => [
                'id'             => $reminder->id,
                'reminder_at'    => $reminder->reminder_at->format('d M Y H:i'),
                'reminder_at_raw'=> $reminder->reminder_at->toDateTimeLocalString(),
                'note'           => $reminder->note,
                'is_notified'    => false,
                'is_overdue'     => false,
            ],
        ]);
    }

    /**
     * Delete a reminder
     */
    public function deleteReminder(ContactReminder $reminder)
    {
        if ($reminder->user_id !== Auth::id()) {
            abort(403);
        }

        $reminder->delete();
 
        return response()->json([
            'success' => true,
            'message' => 'Reminder berhasil dihapus',
        ]);
    }

    /**
     * Show AI Lead Assistant Settings page.
     */
    public function aiLeadSettings(Request $request)
    {
        $user = Auth::user();
        $settings = $user->getAiLeadAssistantSetting();

        return view('dashboard.leads.ai_settings', compact('settings'));
    }

    /**
     * Update AI Lead Assistant Settings.
     */
    public function updateAiLeadSettings(Request $request)
    {
        $user = Auth::user();
        $settings = $user->getAiLeadAssistantSetting();

        $validated = $request->validate([
            'enabled' => 'nullable|boolean',
            'auto_analyze_chat' => 'nullable|boolean',
            'rec_lead_status' => 'nullable|boolean',
            'detect_closing' => 'nullable|boolean',
            'detect_negotiation' => 'nullable|boolean',
            'detect_cancelled' => 'nullable|boolean',
            'detect_prospect' => 'nullable|boolean',
            'show_ai_confidence' => 'nullable|boolean',
            'auto_create_lead' => 'nullable|boolean',
            'closing_keywords' => 'nullable|string',
            'cancelled_keywords' => 'nullable|string',
        ]);

        // Map checkboxes (missing in request means false)
        $fields = [
            'enabled' => $request->has('enabled'),
            'auto_analyze_chat' => $request->has('auto_analyze_chat'),
            'rec_lead_status' => $request->has('rec_lead_status'),
            'detect_closing' => $request->has('detect_closing'),
            'detect_negotiation' => $request->has('detect_negotiation'),
            'detect_cancelled' => $request->has('detect_cancelled'),
            'detect_prospect' => $request->has('detect_prospect'),
            'show_ai_confidence' => $request->has('show_ai_confidence'),
            'auto_create_lead' => $request->has('auto_create_lead'),
            'closing_keywords' => $validated['closing_keywords'] ?? '',
            'cancelled_keywords' => $validated['cancelled_keywords'] ?? '',
        ];

        $settings->update($fields);

        return redirect()->back()->with('success', 'Pengaturan AI Lead Assistant berhasil diperbarui.');
    }

    /**
     * Approve AI Recommendation for a Lead.
     */
    public function approveAiRecommendation(Request $request, Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        if ($contact->ai_recommendation_status !== 'pending' || !$contact->ai_recommended_status) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada rekomendasi AI aktif untuk lead ini.'
            ], 400);
        }

        $stageLabels = [
            'new' => 'Lead Baru',
            'prospect' => 'Prospek',
            'follow_up' => 'Follow Up',
            'negotiation' => 'Negosiasi',
            'closing' => 'Closing',
            'lost' => 'Tidak Jadi',
        ];

        $oldStatus = $contact->lead_status ?: 'new';
        $newStatus = $contact->ai_recommended_status;

        // Update contact status
        $contact->update([
            'lead_status' => $newStatus,
            'ai_recommendation_status' => 'approved'
        ]);

        // Log activity
        if ($oldStatus !== $newStatus) {
            ContactActivity::create([
                'contact_id' => $contact->id,
                'user_id'    => Auth::id(),
                'activity_type' => 'status_change',
                'description' => "Lead dipindahkan ke **{$stageLabels[$newStatus]}** berdasarkan rekomendasi AI (Confidence: {$contact->ai_confidence}%)",
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Rekomendasi AI disetujui. Lead berhasil dipindahkan ke {$stageLabels[$newStatus]}.",
            'lead_status' => $newStatus
        ]);
    }

    /**
     * Dismiss AI Recommendation for a Lead.
     */
    public function dismissAiRecommendation(Request $request, Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        if ($contact->ai_recommendation_status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada rekomendasi AI aktif untuk lead ini.'
            ], 400);
        }

        // Update recommendation status to ignored
        $contact->update([
            'ai_recommendation_status' => 'ignored'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Rekomendasi AI diabaikan.'
        ]);
    }
}
