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
            ['name' => 'Prioritas Tinggi', 'color' => '#ef4444'],
            ['name' => 'Prioritas Rendah', 'color' => '#3b82f6'],
            ['name' => 'Bisnis', 'color' => '#6366f1'],
            ['name' => 'UMKM', 'color' => '#f59e0b'],
            ['name' => 'Pelanggan Lama', 'color' => '#10b981'],
            ['name' => 'Pelanggan Baru', 'color' => '#ec4899'],
        ];
        foreach ($crmTags as $t) {
            ContactTag::firstOrCreate(
                ['user_id' => $user->id, 'name' => $t['name']],
                ['color' => $t['color']]
            );
        }

        // Get custom lead statuses for the user
        $customStatuses = \App\Models\LeadStatus::where('user_id', $user->id)->orderBy('sort_order', 'asc')->get();

        // If no custom statuses exist, automatically create a neutral default pipeline.
        if ($customStatuses->isEmpty()) {
            $this->applyPipelineTemplate($user->id, 'umum');
            $customStatuses = \App\Models\LeadStatus::where('user_id', $user->id)->orderBy('sort_order', 'asc')->get();
        }

        // Get query parameters
        $search = $request->query('search');
        $tagId = $request->query('tag');
        $statusFilter = $request->query('status');
        $deviceId = $request->query('device_id');

        // Build core query
        $query = Contact::where('user_id', $user->id)
            ->with(['tags', 'device', 'leadStatus', 'activities']);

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
            $query->where('lead_status_id', $statusFilter);
        }

        // Device filter
        if ($deviceId) {
            $query->where('device_id', $deviceId);
        }

        $allLeads = $query->orderBy('last_interaction', 'desc')->get();

        $allLeads->each(function (Contact $lead) {
            if ($lead->ai_recommendation_status !== 'pending' || !$lead->ai_recommended_status) {
                $lead->setAttribute('ai_recommended_status_previous_count', 0);
                $lead->setAttribute('ai_recommended_status_sequence', null);
                $lead->syncOriginalAttributes([
                    'ai_recommended_status_previous_count',
                    'ai_recommended_status_sequence',
                ]);
                return;
            }

            $recommendedStatus = strtolower(trim($lead->ai_recommended_status));
            $previousCount = $lead->activities
                ->where('activity_type', 'status_change')
                ->filter(function (ContactActivity $activity) use ($recommendedStatus) {
                    $status = $this->extractStatusFromActivity($activity->description);
                    return $status && strtolower(trim($status)) === $recommendedStatus;
                })
                ->count();

            $lead->setAttribute('ai_recommended_status_previous_count', $previousCount);
            $lead->setAttribute('ai_recommended_status_sequence', $previousCount + 1);
            $lead->syncOriginalAttributes([
                'ai_recommended_status_previous_count',
                'ai_recommended_status_sequence',
            ]);
        });

        // Stages structure dynamically loaded
        $stages = [];
        foreach ($customStatuses as $status) {
            $styles = $this->getStageStyles($status->color);
            $stages[$status->id] = [
                'id' => $status->id,
                'label' => $status->name,
                'description' => $status->description,
                'conditions' => $status->conditions,
                'color_hex' => $status->color,
                'color' => $styles['color'],
                'header_color' => $styles['header_color'],
                'dot_color' => $styles['dot_color'],
                'bg_color' => $styles['bg_color'],
                'leads' => collect()
            ];
        }

        // Populate stages
        foreach ($allLeads as $lead) {
            $statusId = $lead->lead_status_id;
            if ($statusId && isset($stages[$statusId])) {
                $stages[$statusId]['leads']->push($lead);
            } else {
                // If lead has a legacy status string or no status, find first status
                $firstStatusId = array_key_first($stages);
                if ($firstStatusId) {
                    $stages[$firstStatusId]['leads']->push($lead);
                    if (!$lead->lead_status_id) {
                        /** @var \App\Models\Contact $lead */
                        $lead->update([
                            'lead_status_id' => $firstStatusId,
                            'lead_status' => $stages[$firstStatusId]['label']
                        ]);
                    }
                }
            }
        }

        // Calculate statistics based on filtered user leads
        $totalLeadsQuery = Contact::where('user_id', $user->id);
        $totalPipelineValueQuery = Contact::where('user_id', $user->id);
        if ($deviceId) {
            $totalLeadsQuery->where('device_id', $deviceId);
            $totalPipelineValueQuery->where('device_id', $deviceId);
        }
        $totalLeads = $totalLeadsQuery->count();
        $totalPipelineValue = $totalPipelineValueQuery->sum('lead_value');

        $stats = [];
        $valueStats = [];
        foreach (array_keys($stages) as $id) {
            $stageStatsQuery = Contact::where('user_id', $user->id)->where('lead_status_id', $id);
            $stageValueStatsQuery = Contact::where('user_id', $user->id)->where('lead_status_id', $id);
            if ($deviceId) {
                $stageStatsQuery->where('device_id', $deviceId);
                $stageValueStatsQuery->where('device_id', $deviceId);
            }
            $stats[$id] = $stageStatsQuery->count();
            $valueStats[$id] = $stageValueStatsQuery->sum('lead_value');
        }

        // All tags for filters
        $tags = ContactTag::where('user_id', $user->id)->get();

        // Query user's WhatsApp devices for filtering
        $devices = \App\Models\WhatsappDevice::where('user_id', $user->id)->get();

        // Upcoming reminders for the user (next 24 hours, unnotified)
        $upcomingReminders = ContactReminder::where('user_id', $user->id)
            ->where('is_notified', false)
            ->where('reminder_at', '<=', now()->addHours(24))
            ->where('reminder_at', '>=', now())
            ->with('contact')
            ->orderBy('reminder_at', 'asc')
            ->get();

        $subscription = $user->activeSubscription();
        $packageSlug = $subscription?->package?->slug ?? 'default';
        $maxLeads = config("package_features.{$packageSlug}.crm_leads_max", 0);

        return view('dashboard.leads.index', compact(
            'stages', 'stats', 'totalLeads', 'totalPipelineValue', 'valueStats',
            'tags', 'search', 'tagId', 'statusFilter', 'deviceId', 'devices', 'upcomingReminders', 'maxLeads', 'allLeads'
        ));
    }

    /**
     * Poll for updated lead data.
     * Returns lightweight JSON to detect changes in lead stats or ordering.
     */
    public function pollLeads(Request $request)
    {
        $user = Auth::user();

        $search = $request->query('search');
        $tagId = $request->query('tag');
        $statusFilter = $request->query('status');
        $deviceId = $request->query('device_id');

        $query = Contact::where('user_id', $user->id)
            ->with(['tags', 'device', 'leadStatus', 'activities']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhereHas('tags', function ($tagQuery) use ($search) {
                      $tagQuery->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($tagId) {
            $query->whereHas('tags', function ($q) use ($tagId) {
                $q->where('contact_tags.id', $tagId);
            });
        }

        if ($statusFilter) {
            $query->where('lead_status_id', $statusFilter);
        }

        if ($deviceId) {
            $query->where('device_id', $deviceId);
        }

        $totalLeadsQuery = Contact::where('user_id', $user->id);
        $totalPipelineValueQuery = Contact::where('user_id', $user->id);
        if ($deviceId) {
            $totalLeadsQuery->where('device_id', $deviceId);
            $totalPipelineValueQuery->where('device_id', $deviceId);
        }
        $totalLeads = $totalLeadsQuery->count();
        $totalPipelineValue = $totalPipelineValueQuery->sum('lead_value');

        $leads = $query->orderBy('last_interaction', 'desc')->get([
            'id',
            'last_interaction',
            'total_messages',
            'lead_status_id',
        ]);

        return response()->json([
            'total_leads' => $totalLeads,
            'total_pipeline_value' => $totalPipelineValue,
            'leads' => $leads->map(function ($lead) {
                return [
                    'id' => $lead->id,
                    'last_interaction' => $lead->last_interaction?->toIso8601String(),
                    'total_messages' => $lead->total_messages,
                    'lead_status_id' => $lead->lead_status_id,
                ];
            })->values(),
        ]);
    }

    public function export(Request $request)
    {
        $user = Auth::user();
        $search = $request->query('search');
        $tagId = $request->query('tag');
        $statusFilter = $request->query('status');
        $deviceId = $request->query('device_id');
        $format = $request->query('format', 'csv');

        $query = Contact::where('user_id', $user->id)
            ->with(['tags', 'device', 'leadStatus']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%")
                    ->orWhere('whatsapp_lid', 'like', "%{$search}%")
                    ->orWhereHas('tags', function ($tagQuery) use ($search) {
                        $tagQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($tagId) {
            $query->whereHas('tags', function ($q) use ($tagId) {
                $q->where('contact_tags.id', $tagId);
            });
        }

        if ($statusFilter) {
            $query->where('lead_status_id', $statusFilter);
        }

        if ($deviceId) {
            $query->where('device_id', $deviceId);
        }

        $leads = $query->orderBy('last_interaction', 'desc')->get();

        $rows = $leads->map(function (Contact $lead) {
            return [
                'name' => $lead->name ?: '',
                'phone' => $lead->display_phone ?: '',
                'status' => $lead->leadStatus?->name ?: $lead->lead_status ?: '',
                'label' => $lead->tags->pluck('name')->join(', '),
                'value' => $lead->lead_value ?? 0,
                'messages' => $lead->total_messages ?? 0,
                'last_interaction' => $lead->last_interaction?->format('Y-m-d H:i:s') ?: '',
                'agent' => $lead->agent_name ?: '',
                'device' => $lead->device?->session_name ?: '',
            ];
        })->all();

        if ($format === 'xlsx') {
            if (!class_exists('\ZipArchive')) {
                return $this->downloadCsv($rows, 'leads-export.csv');
            }

            $tmpPath = tempnam(sys_get_temp_dir(), 'leads-export');
            $zip = new \ZipArchive();
            $zip->open($tmpPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Leads" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
            $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildXlsxSheet($rows));
            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $zip->close();

            return response()->download($tmpPath, 'leads-export.xlsx')->deleteFileAfterSend(true);
        }

        $filename = 'leads-export-' . now()->format('YmdHi') . '.csv';
        $path = storage_path('app/' . $filename);

        $handle = fopen($path, 'w');
        fputcsv($handle, ['name', 'phone', 'status', 'labels', 'value', 'messages', 'last_interaction', 'agent', 'device']);

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        fclose($handle);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    protected function downloadCsv(array $rows, string $filename)
    {
        $path = storage_path('app/' . $filename);
        $handle = fopen($path, 'w');
        fputcsv($handle, ['name', 'phone', 'status', 'labels', 'value', 'messages', 'last_interaction', 'agent', 'device']);

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        fclose($handle);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    protected function buildXlsxSheet(array $rows): string
    {
        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        $headers = ['name', 'phone', 'status', 'labels', 'value', 'messages', 'last_interaction', 'agent', 'device'];
        $xml[] = '<row>';
        foreach ($headers as $header) {
            $xml[] = '<c t="inlineStr"><is><t>' . htmlspecialchars($header, ENT_QUOTES) . '</t></is></c>';
        }
        $xml[] = '</row>';

        foreach ($rows as $row) {
            $xml[] = '<row>';
            foreach ($headers as $header) {
                $value = $row[$header] ?? '';
                $xml[] = '<c t="inlineStr"><is><t>' . htmlspecialchars((string) $value, ENT_QUOTES) . '</t></is></c>';
            }
            $xml[] = '</row>';
        }

        $xml[] = '</sheetData></worksheet>';

        return implode('', $xml);
    }

    /**
     * Update lead status (Kanban Drag & Drop)
     */
    public function updateStatus(Request $request)
    {
        $validated = $request->validate([
            'contact_id' => 'required|exists:contacts,id',
            'status' => 'required' // Now represents the lead_status_id
        ]);

        $contact = Contact::where('user_id', Auth::id())
            ->findOrFail($validated['contact_id']);

        $newStatus = \App\Models\LeadStatus::where('user_id', Auth::id())
            ->findOrFail($validated['status']);

        $oldStatusName = $contact->leadStatus?->name ?: $contact->lead_status ?: 'Baru';

        $contact->update([
            'lead_status_id' => $newStatus->id,
            'lead_status' => $newStatus->name,
        ]);

        // Log activity
        if ($oldStatusName !== $newStatus->name) {
            ContactActivity::create([
                'contact_id' => $contact->id,
                'user_id' => Auth::id(),
                'activity_type' => 'status_change',
                'description' => "Status diubah dari **{$oldStatusName}** ke **{$newStatus->name}**",
            ]);
            \App\Services\AuditLogger::log('Mengubah Status Lead', 'crm', [
                'lead' => $contact->name ?: $contact->phone_number,
                'detail' => "{$oldStatusName} → {$newStatus->name}",
            ]);
        }
        return response()->json([
            'success' => true,
            'message' => 'Status lead berhasil diperbarui',
            'lead_status' => $newStatus->name,
            'lead_status_id' => $newStatus->id,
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
        $contact->load(['tags', 'device', 'leadStatus']);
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

        $insights = $this->buildLeadInsights($contact);

        return response()->json([
            'success' => true,
            'contact' => [
                'id' => $contact->id,
                'name' => $contact->name ?: $contact->phone_number,
                'phone_number' => $contact->phone_number,
                'lead_status' => $contact->lead_status ?: 'new',
                'lead_status_id' => $contact->lead_status_id,
                'lead_value' => $contact->lead_value ?? 0,
                'created_at' => $contact->created_at->format('d M Y H:i'),
                'first_seen' => $contact->created_at->format('d M Y H:i'),
                'last_active' => $contact->last_interaction ? $contact->last_interaction->diffForHumans() : 'Tidak aktif',
                'last_activity' => $contact->last_interaction ? $contact->last_interaction->format('d M Y H:i') : '-',
                'assigned_user' => null,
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
            'insights' => $insights,
        ]);
    }

    /**
     * Build CRM insights for a lead from existing CRM, WhatsApp, follow-up, broadcast, and AI data.
     */
    private function buildLeadInsights(Contact $contact): array
    {
        $messages = $contact->messages()->orderBy('created_at', 'asc')->get();
        $activities = ContactActivity::where('contact_id', $contact->id)->orderBy('created_at', 'asc')->get();
        $followUpLogs = $contact->followUpLogs()->orderBy('sent_at', 'asc')->get();
        $followUpCustomers = $contact->followUpCustomers()->orderBy('next_follow_up_at', 'asc')->get();
        $broadcastLogs = $contact->broadcastLogs()->orderBy('sent_at', 'asc')->get();
        $statuses = \App\Models\LeadStatus::where('user_id', $contact->user_id)
            ->orderBy('sort_order', 'asc')
            ->get();

        $totalChat = $messages->count();
        $inboundCount = $messages->where('direction', 'inbound')->count();
        $outboundCount = $messages->where('direction', 'outbound')->count();
        $aiInteractions = $messages->where('ai_reply', true)->count();
        $statusChangeActivities = $activities->where('activity_type', 'status_change')->values();
        $totalFollowUp = $followUpLogs->count();
        $totalBroadcast = $broadcastLogs->count();

        $statusHistory = collect();
        if ($contact->lead_status || $contact->leadStatus) {
            $statusHistory->push([
                'date' => $contact->created_at->format('d M Y'),
                'time' => $contact->created_at->format('H:i'),
                'status' => 'Lead Baru',
                'description' => 'Lead pertama kali masuk ke CRM.',
            ]);
        }

        foreach ($statusChangeActivities as $activity) {
            $status = $this->extractStatusFromActivity($activity->description) ?: 'Status diperbarui';
            $statusHistory->push([
                'date' => $activity->created_at->format('d M Y'),
                'time' => $activity->created_at->format('H:i'),
                'status' => $status,
                'description' => strip_tags(str_replace('**', '', $activity->description)),
            ]);
        }

        if ($statusHistory->isEmpty()) {
            $statusHistory->push([
                'date' => $contact->created_at->format('d M Y'),
                'time' => $contact->created_at->format('H:i'),
                'status' => $contact->leadStatus?->name ?: $contact->lead_status ?: 'Lead Baru',
                'description' => 'Status awal lead.',
            ]);
        }

        $statusAnalytics = [];
        foreach ($statuses as $status) {
            $statusAnalytics[$status->name] = 0;
        }
        foreach ($statusHistory as $entry) {
            $statusAnalytics[$entry['status']] = ($statusAnalytics[$entry['status']] ?? 0) + 1;
        }
        $currentStatusName = $contact->leadStatus?->name ?: $contact->lead_status ?: 'Lead Baru';
        if (!array_key_exists($currentStatusName, $statusAnalytics)) {
            $statusAnalytics[$currentStatusName] = 1;
        }

        $lastFollowUp = $followUpLogs->whereNotNull('sent_at')->last();
        $nextFollowUp = $followUpCustomers->first(function ($customer) {
            return $customer->next_follow_up_at && $customer->next_follow_up_at->isFuture();
        });
        $followUpReplies = $lastFollowUp
            ? $messages->where('direction', 'inbound')->where('created_at', '>', $lastFollowUp->sent_at)->count()
            : 0;
        $followUpReplies = min($followUpReplies, $totalFollowUp);
        $followUpResponseRate = $totalFollowUp > 0 ? round(($followUpReplies / $totalFollowUp) * 100) : 0;

        $broadcastRead = $broadcastLogs->filter(fn ($log) => !is_null($log->read_at))->count();
        $firstBroadcastAt = optional($broadcastLogs->first())->sent_at;
        $broadcastReplies = $firstBroadcastAt
            ? $messages->where('direction', 'inbound')->where('created_at', '>', $firstBroadcastAt)->count()
            : 0;
        $broadcastReplies = min($broadcastReplies, $totalBroadcast);
        $broadcastEngagementRate = $totalBroadcast > 0 ? round(($broadcastReplies / $totalBroadcast) * 100) : 0;

        $leadScore = $this->calculateLeadScore(
            $contact,
            $totalChat,
            $inboundCount,
            $totalFollowUp,
            $totalBroadcast,
            $aiInteractions,
            $statusChangeActivities->count(),
            $statuses
        );
        $engagementLevel = $leadScore >= 75 ? 'Tinggi' : ($leadScore >= 45 ? 'Sedang' : 'Rendah');
        $pipelineProgress = $this->calculatePipelineProgress($contact, $statuses);
        $recommendedNextStatus = $this->resolveRecommendedNextStatus($contact, $statuses);
        $recommendationConfidence = $contact->ai_confidence ?: min(95, max(10, round(($leadScore * 0.65) + ($pipelineProgress * 0.35))));

        $timeline = collect();
        $timeline->push([
            'time' => $contact->created_at->format('d M Y H:i'),
            'type' => 'Lead dibuat',
            'description' => 'Lead pertama kali tercatat di CRM NexaBot.',
            'icon' => 'user-plus',
        ]);

        foreach ($messages->take(80) as $message) {
            $timeline->push([
                'time' => $message->created_at->format('d M Y H:i'),
                'type' => $message->direction === 'inbound' ? 'Customer mengirim pesan' : ($message->ai_reply ? 'AI membalas pesan' : 'Pesan dikirim'),
                'description' => \Str::limit($message->message_text ?: 'Pesan WhatsApp', 120),
                'icon' => $message->ai_reply ? 'bot' : 'message-square',
            ]);
        }

        foreach ($activities as $activity) {
            $timeline->push([
                'time' => $activity->created_at->format('d M Y H:i'),
                'type' => $activity->activity_type === 'status_change' ? 'Status CRM berubah' : 'Aktivitas CRM',
                'description' => str_replace('**', '', $activity->description),
                'icon' => $activity->getIcon(),
            ]);
        }

        foreach ($followUpLogs as $log) {
            $timeline->push([
                'time' => optional($log->sent_at ?? $log->created_at)->format('d M Y H:i'),
                'type' => 'Follow Up dikirim',
                'description' => \Str::limit($log->message_text ?: 'Follow up WhatsApp dikirim.', 120),
                'icon' => 'send',
            ]);
        }

        foreach ($broadcastLogs as $log) {
            $timeline->push([
                'time' => optional($log->sent_at ?? $log->created_at)->format('d M Y H:i'),
                'type' => 'Broadcast dikirim',
                'description' => \Str::limit($log->personalized_content ?: 'Broadcast WhatsApp dikirim ke lead.', 120),
                'icon' => 'megaphone',
            ]);
        }

        $timeline = $timeline
            ->filter(fn ($item) => !empty($item['time']))
            ->sortByDesc('time')
            ->take(80)
            ->values();

        $aiSummary = $this->buildAiSummary($engagementLevel, $currentStatusName, $totalChat, $totalFollowUp, $totalBroadcast);
        $aiRecommendations = $this->buildAiRecommendations($engagementLevel, $currentStatusName, $followUpResponseRate, $broadcastEngagementRate, $recommendedNextStatus['status']);

        return [
            'overview' => [
                'name' => $contact->name ?: $contact->phone_number,
                'phone_number' => $contact->phone_number,
                'first_seen' => $contact->created_at->format('d M Y H:i'),
                'current_status' => $currentStatusName,
                'last_activity' => $contact->last_interaction ? $contact->last_interaction->format('d M Y H:i') : '-',
                'assigned_user' => null,
            ],
            'summary' => [
                'total_chat' => $totalChat,
                'total_follow_up' => $totalFollowUp,
                'total_broadcast' => $totalBroadcast,
                'status_changes' => $statusChangeActivities->count(),
                'lead_score' => $leadScore,
                'pipeline_progress' => $pipelineProgress,
                'engagement_level' => $engagementLevel,
            ],
            'statistics' => [
                'total_chat' => ['value' => $totalChat, 'description' => 'Total percakapan yang pernah terjadi dengan lead.'],
                'total_follow_up' => ['value' => $totalFollowUp, 'description' => 'Jumlah follow up yang pernah dikirim.'],
                'total_broadcast' => ['value' => $totalBroadcast, 'description' => 'Jumlah broadcast yang pernah diterima lead.'],
                'total_status_changes' => ['value' => $statusChangeActivities->count(), 'description' => 'Jumlah perpindahan status CRM yang pernah terjadi.'],
                'ai_interactions' => ['value' => $aiInteractions, 'description' => 'Jumlah interaksi yang ditangani AI.'],
            ],
            'status_history' => $statusHistory->values(),
            'status_analytics' => collect($statusAnalytics)->map(fn ($count, $name) => [
                'status' => $name,
                'count' => $count,
            ])->values(),
            'timeline' => $timeline,
            'ai' => [
                'pipeline_progress' => $pipelineProgress,
                'engagement_level' => $engagementLevel,
                'current_status' => $currentStatusName,
                'recommended_next_status' => $recommendedNextStatus['status'],
                'recommendation_confidence' => $recommendationConfidence,
                'recommendation_reason' => $contact->ai_recommendation_reason ?: $recommendedNextStatus['reason'],
                'summary' => $contact->ai_recommendation_reason ?: $aiSummary,
                'recommendations' => $aiRecommendations,
            ],
            'follow_up' => [
                'sent' => $totalFollowUp,
                'replied' => $followUpReplies,
                'last_follow_up' => $lastFollowUp?->sent_at?->format('d M Y H:i') ?: '-',
                'next_follow_up' => $nextFollowUp?->next_follow_up_at?->format('d M Y H:i') ?: '-',
                'response_rate' => $followUpResponseRate,
            ],
            'broadcast' => [
                'sent' => $totalBroadcast,
                'read' => $broadcastRead,
                'replied' => $broadcastReplies,
                'engagement_rate' => $broadcastEngagementRate,
            ],
            'score' => [
                'value' => $leadScore,
                'category' => 'Engagement ' . $engagementLevel,
            ],
        ];
    }

    private function extractStatusFromActivity(string $description): ?string
    {
        if (preg_match('/ke \*\*(.*?)\*\*/i', $description, $matches)) {
            return trim($matches[1]);
        }

        if (preg_match('/ke ([^\.]+)$/i', strip_tags(str_replace('**', '', $description)), $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    private function calculateLeadScore(Contact $contact, int $totalChat, int $inboundCount, int $totalFollowUp, int $totalBroadcast, int $aiInteractions, int $statusChanges, $statuses): int
    {
        $score = 10;
        $score += min(25, $totalChat * 1.5);
        $score += min(15, $inboundCount * 2);
        $score += min(12, $totalFollowUp * 2);
        $score += min(8, $totalBroadcast);
        $score += min(12, $aiInteractions * 1.5);
        $score += min(8, $statusChanges * 2);

        if ($contact->last_interaction && $contact->last_interaction->greaterThanOrEqualTo(now()->subDays(3))) {
            $score += 10;
        }

        $score += min(10, round($this->calculatePipelineProgress($contact, $statuses) / 10));

        if ($contact->ai_confidence) {
            $score = round(($score * 0.7) + (((int) $contact->ai_confidence) * 0.3));
        }

        return (int) max(0, min(100, round($score)));
    }

    private function calculatePipelineProgress(Contact $contact, $statuses): int
    {
        $totalStatuses = $statuses->count();
        if ($totalStatuses === 0) {
            return 0;
        }

        $statusIds = $statuses->pluck('id')->values();
        $position = $statusIds->search($contact->lead_status_id);

        if ($position === false) {
            $currentName = strtolower($contact->leadStatus?->name ?: $contact->lead_status ?: '');
            $position = $statuses->search(fn ($status) => strtolower($status->name) === $currentName);
        }

        if ($position === false) {
            $position = 0;
        }

        return (int) min(100, max(0, round((($position + 1) / $totalStatuses) * 100)));
    }

    private function resolveRecommendedNextStatus(Contact $contact, $statuses): array
    {
        if ($contact->ai_recommended_status) {
            return [
                'status' => $contact->ai_recommended_status,
                'reason' => $contact->ai_recommendation_reason ?: 'AI merekomendasikan status ini berdasarkan isi percakapan dan aktivitas lead.',
            ];
        }

        if ($statuses->isEmpty()) {
            return [
                'status' => '-',
                'reason' => 'Belum ada status pipeline yang tersedia.',
            ];
        }

        $statusIds = $statuses->pluck('id')->values();
        $position = $statusIds->search($contact->lead_status_id);

        if ($position === false) {
            $position = 0;
        }

        $next = $statuses->values()->get(min($position + 1, $statuses->count() - 1));

        return [
            'status' => $next?->name ?: '-',
            'reason' => $next
                ? 'Rekomendasi mengikuti urutan pipeline yang Anda buat dan aktivitas terbaru lead.'
                : 'Lead sudah berada pada status terakhir di pipeline.',
        ];
    }

    private function buildAiSummary(string $engagementLevel, string $statusName, int $totalChat, int $totalFollowUp, int $totalBroadcast): string
    {
        if ($engagementLevel === 'Tinggi') {
            return "Lead memiliki engagement tinggi dan aktif berinteraksi. Status saat ini {$statusName}, dengan {$totalChat} percakapan, {$totalFollowUp} follow up, dan {$totalBroadcast} broadcast tercatat.";
        }

        if ($engagementLevel === 'Sedang') {
            return "Lead memiliki aktivitas cukup baik dan masih perlu dipelihara. Pantau respon terbaru dan lakukan follow up yang relevan agar progress pipeline meningkat.";
        }

        return "Lead masih berada pada fase awal atau aktivitasnya rendah. Perlu pendekatan ringan, edukasi, dan follow up berkala sebelum diarahkan ke tahap berikutnya.";
    }

    private function buildAiRecommendations(string $engagementLevel, string $statusName, int $followUpRate, int $broadcastRate, ?string $nextStatus): array
    {
        $recommendations = [];

        if ($engagementLevel === 'Tinggi') {
            $recommendations[] = 'Follow up dalam 1 hari.';
            $recommendations[] = 'Siapkan informasi atau tindakan yang relevan untuk tahap berikutnya.';
            if ($nextStatus && $nextStatus !== '-') {
                $recommendations[] = "Pertimbangkan pindahkan lead ke status {$nextStatus} jika syaratnya sudah terpenuhi.";
            }
        } elseif ($engagementLevel === 'Sedang') {
            $recommendations[] = 'Kirim follow up edukatif dalam 2-3 hari.';
            $recommendations[] = 'Tambahkan ke campaign yang sesuai dengan kebutuhan lead.';
        } else {
            $recommendations[] = 'Mulai dengan pesan edukasi atau informasi dasar.';
            $recommendations[] = 'Pantau respon sebelum menaikkan prioritas lead.';
        }

        if ($followUpRate < 50) {
            $recommendations[] = 'Uji template follow up baru untuk meningkatkan response rate.';
        }

        if ($broadcastRate > 0 && $broadcastRate < 40) {
            $recommendations[] = 'Segmentasikan broadcast agar pesan lebih relevan.';
        }

        return array_values(array_unique($recommendations));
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
            'lead_status_id' => 'nullable|integer|exists:lead_statuses,id',
        ]);

        if (isset($validated['lead_status_id'])) {
            $status = \App\Models\LeadStatus::where('user_id', Auth::id())
                ->findOrFail($validated['lead_status_id']);
            $oldStatusName = $contact->leadStatus?->name ?: $contact->lead_status ?: 'Baru';
            
            $contact->update([
                'lead_status_id' => $status->id,
                'lead_status' => $status->name,
            ]);

            if ($oldStatusName !== $status->name) {
                ContactActivity::create([
                    'contact_id' => $contact->id,
                    'user_id' => Auth::id(),
                    'activity_type' => 'status_change',
                    'description' => "Status diubah dari **{$oldStatusName}** ke **{$status->name}**",
                ]);
            }
        }

        if (isset($validated['name'])) {
            $contact->update(['name' => $validated['name']]);
        }

        if (isset($validated['phone_number'])) {
            $contact->update(['phone_number' => $validated['phone_number']]);
        }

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
        $subscription = $user->activeSubscription();
        $packageSlug = $subscription?->package?->slug ?? 'basic';
        $enabled = config("package_features.{$packageSlug}.ai_lead_assistant_enabled", false);

        if (!$enabled) {
            $workspaceId = session('active_workspace_id');
            $workspace = \App\Models\Workspace::find($workspaceId);
            return view('dashboard.settings.ai-locked', compact('workspace', 'packageSlug'));
        }

        $settings = $user->getAiLeadAssistantSetting();

        return view('dashboard.leads.ai_settings', compact('settings'));
    }

    public function updateAiLeadSettings(Request $request)
    {
        $user = Auth::user();
        $subscription = $user->activeSubscription();
        $packageSlug = $subscription?->package?->slug ?? 'basic';
        $enabled = config("package_features.{$packageSlug}.ai_lead_assistant_enabled", false);

        if (!$enabled) {
            return redirect()->route('dashboard.subscription')
                ->with('error', 'Fitur AI Lead Assistant tidak tersedia di paket Anda.');
        }

        $settings = $user->getAiLeadAssistantSetting();

        $validated = $request->validate([
            'enabled' => 'nullable|boolean',
            'min_confidence' => 'required|integer|min:0|max:100',
            'analyze_chat_history' => 'nullable|boolean',
            'analyze_latest_message' => 'nullable|boolean',
            'analyze_customer_intent' => 'nullable|boolean',
            'analyze_pipeline_status' => 'nullable|boolean',
        ]);

        $fields = [
            'enabled' => $request->has('enabled'),
            'min_confidence' => intval($validated['min_confidence']),
            'analyze_chat_history' => $request->has('analyze_chat_history'),
            'analyze_latest_message' => $request->has('analyze_latest_message'),
            'analyze_customer_intent' => $request->has('analyze_customer_intent'),
            'analyze_pipeline_status' => $request->has('analyze_pipeline_status'),
        ];

        $settings->update($fields);

        return redirect()->back()->with('success', 'Pengaturan AI Pipeline Analyzer berhasil diperbarui.');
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

        $oldStatusName = $contact->leadStatus?->name ?: $contact->lead_status ?: 'Baru';
        $newStatusName = $contact->ai_recommended_status;

        // Find matching LeadStatus by name
        $customStatus = \App\Models\LeadStatus::where('user_id', Auth::id())
            ->where('name', $newStatusName)
            ->first();

        // Update contact status
        $contact->update([
            'lead_status_id' => $customStatus ? $customStatus->id : $contact->lead_status_id,
            'lead_status' => $customStatus ? $customStatus->name : $newStatusName,
            'ai_recommendation_status' => 'approved'
        ]);

        // Log activity
        if ($oldStatusName !== $newStatusName) {
            ContactActivity::create([
                'contact_id' => $contact->id,
                'user_id'    => Auth::id(),
                'activity_type' => 'status_change',
                'description' => "Lead dipindahkan ke **{$newStatusName}** berdasarkan rekomendasi AI (Confidence: {$contact->ai_confidence}%)",
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Rekomendasi AI disetujui. Lead berhasil dipindahkan ke {$newStatusName}.",
            'lead_status' => $newStatusName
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

    /**
     * Manage Lead Pipeline custom page.
     */
    public function pipelineIndex(Request $request)
    {
        $user = Auth::user();
        
        $statuses = \App\Models\LeadStatus::where('user_id', $user->id)
            ->orderBy('sort_order', 'asc')
            ->get();

        if ($statuses->isEmpty()) {
            $this->applyPipelineTemplate($user->id, 'umum');
            $statuses = \App\Models\LeadStatus::where('user_id', $user->id)
                ->orderBy('sort_order', 'asc')
                ->get();
        }

        return view('dashboard.leads.pipeline', compact('statuses'));
    }

    /**
     * Store new status.
     */
    public function pipelineStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'required|string|max:7',
            'description' => 'nullable|string',
            'conditions' => 'nullable|string',
        ]);

        $user = Auth::user();

        // Get max order
        $maxOrder = \App\Models\LeadStatus::where('user_id', $user->id)->max('sort_order') ?? 0;

        $status = \App\Models\LeadStatus::create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'color' => $validated['color'],
            'description' => $validated['description'] ?? null,
            'conditions' => $validated['conditions'] ?? null,
            'sort_order' => $maxOrder + 1,
        ]);

        \App\Services\AuditLogger::log("Menambahkan tahapan CRM baru: '{$status->name}'", 'crm', [
            'name' => $status->name,
            'color' => $status->color,
        ]);

        return redirect()->back()->with('success', "Status '{$status->name}' berhasil ditambahkan.");
    }

    /**
     * Update existing status.
     */
    public function pipelineUpdate(Request $request, $id)
    {
        $status = \App\Models\LeadStatus::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'required|string|max:7',
            'description' => 'nullable|string',
            'conditions' => 'nullable|string',
        ]);

        $oldName = $status->name;

        $status->update([
            'name' => $validated['name'],
            'color' => $validated['color'],
            'description' => $validated['description'] ?? null,
            'conditions' => $validated['conditions'] ?? null,
        ]);

        // Also update the lead_status name in contacts that currently reference this status
        Contact::where('lead_status_id', $status->id)->update([
            'lead_status' => $status->name
        ]);

        \App\Services\AuditLogger::log("Mengubah tahapan CRM: '{$oldName}' → '{$status->name}'", 'crm', [
            'old_name' => $oldName,
            'new_name' => $status->name,
            'color' => $status->color,
        ]);

        return redirect()->back()->with('success', "Status '{$status->name}' berhasil diperbarui.");
    }

    /**
     * Delete status.
     */
    public function pipelineDestroy(Request $request, $id)
    {
        $status = \App\Models\LeadStatus::where('user_id', Auth::id())->findOrFail($id);
        
        $user = Auth::user();
        
        // Count total statuses left. We cannot delete if it's the last status!
        $totalLeft = \App\Models\LeadStatus::where('user_id', $user->id)->count();
        if ($totalLeft <= 1) {
            return redirect()->back()->with('error', "Anda harus memiliki minimal satu status dalam pipeline.");
        }

        // Before deleting, find the fallback status (first status in the list, or next available)
        $fallbackStatus = \App\Models\LeadStatus::where('user_id', $user->id)
            ->where('id', '!=', $status->id)
            ->orderBy('sort_order', 'asc')
            ->first();

        // Move all contacts referencing this status to the fallback status
        if ($fallbackStatus) {
            Contact::where('lead_status_id', $status->id)->update([
                'lead_status_id' => $fallbackStatus->id,
                'lead_status' => $fallbackStatus->name,
            ]);
        }

        $statusName = $status->name;
        $status->delete();

        // Reorder remaining statuses
        $remaining = \App\Models\LeadStatus::where('user_id', $user->id)->orderBy('sort_order', 'asc')->get();
        $order = 1;
        foreach ($remaining as $r) {
            $r->update(['sort_order' => $order++]);
        }

        \App\Services\AuditLogger::log("Menghapus tahapan CRM: '{$statusName}'", 'crm', [
            'name' => $statusName,
        ]);

        return redirect()->back()->with('success', "Status '{$statusName}' berhasil dihapus.");
    }

    /**
     * Apply industry template.
     */
    public function pipelineApplyTemplate(Request $request)
    {
        $validated = $request->validate([
            'template' => 'required|in:umum,toko_online,ppdb_sekolah,klinik,properti,travel,agency'
        ]);

        $this->applyPipelineTemplate(Auth::id(), $validated['template']);

        \App\Services\AuditLogger::log("Menerapkan template pipeline CRM: '{$validated['template']}'", 'crm', [
            'template' => $validated['template'],
        ]);

        return redirect()->back()->with('success', 'Template pipeline berhasil diterapkan.');
    }

    /**
     * Reorder statuses.
     */
    public function pipelineReorder(Request $request)
    {
        $validated = $request->validate([
            'orders' => 'required|array',
            'orders.*' => 'required|integer|exists:lead_statuses,id'
        ]);

        $order = 1;
        foreach ($validated['orders'] as $id) {
            \App\Models\LeadStatus::where('user_id', Auth::id())
                ->where('id', $id)
                ->update(['sort_order' => $order++]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Urutan status berhasil diperbarui.'
        ]);
    }

    /**
     * Helper to apply industry template.
     */
    protected function applyPipelineTemplate($userId, $template)
    {
        $templates = [
            'umum' => [
                ['name' => 'Masuk Baru', 'color' => '#3b82f6', 'description' => 'Data baru masuk ke CRM', 'conditions' => "Baru menghubungi\nData baru dibuat"],
                ['name' => 'Diproses', 'color' => '#6366f1', 'description' => 'Sedang ditindaklanjuti oleh tim', 'conditions' => "Sedang dibalas\nSedang dikonfirmasi"],
                ['name' => 'Butuh Tindak Lanjut', 'color' => '#f59e0b', 'description' => 'Perlu follow up atau kelengkapan informasi', 'conditions' => "Belum merespon\nPerlu dokumen/info tambahan"],
                ['name' => 'Selesai', 'color' => '#10b981', 'description' => 'Proses sudah selesai sesuai tujuan pipeline', 'conditions' => "Sudah selesai\nSudah terpenuhi"],
                ['name' => 'Tidak Lanjut', 'color' => '#ef4444', 'description' => 'Tidak dilanjutkan atau berhenti di proses ini', 'conditions' => "Tidak merespon\nBatal melanjutkan"],
            ],
            'toko_online' => [
                ['name' => 'Lead Baru', 'color' => '#3b82f6', 'description' => 'Prospek baru masuk dari chat', 'conditions' => "Baru pertama kali menyapa\nBertanya umum"],
                ['name' => 'Prospek', 'color' => '#6366f1', 'description' => 'Calon pembeli menunjukkan ketertarikan', 'conditions' => "Tanya harga produk\nTanya ongkir"],
                ['name' => 'Negosiasi', 'color' => '#f59e0b', 'description' => 'Tawar menawar harga atau metode pembayaran', 'conditions' => "Minta diskon\nTanya cicilan"],
                ['name' => 'Selesai', 'color' => '#10b981', 'description' => 'Pembayaran lunas dan transaksi selesai', 'conditions' => "Sudah transfer\nKirim bukti bayar"],
                ['name' => 'Tidak Jadi', 'color' => '#ef4444', 'description' => 'Transaksi dibatalkan', 'conditions' => "Batal beli\nTidak merespon"],
            ],
            'ppdb_sekolah' => [
                ['name' => 'Pendaftar Baru', 'color' => '#3b82f6', 'description' => 'Calon siswa baru menghubungi sekolah', 'conditions' => "Baru bertanya\nBaru mendaftar"],
                ['name' => 'Konsultasi', 'color' => '#6366f1', 'description' => 'Calon siswa/orang tua berkonsultasi mengenai program sekolah', 'conditions' => "Tanya program belajar\nTanya biaya"],
                ['name' => 'Kirim Berkas', 'color' => '#ec4899', 'description' => 'Calon siswa diminta mengirim dokumen pendaftaran', 'conditions' => "Sudah kirim KK\nSudah kirim Akta"],
                ['name' => 'Verifikasi', 'color' => '#a855f7', 'description' => 'Petugas memverifikasi dokumen calon siswa', 'conditions' => "Dokumen sedang dicek\nData sedang dicocokkan"],
                ['name' => 'Diterima', 'color' => '#10b981', 'description' => 'Calon siswa dinyatakan lolos dan diterima', 'conditions' => "Lolos seleksi\nBayar uang pangkal"],
                ['name' => 'Tidak Jadi', 'color' => '#ef4444', 'description' => 'Calon siswa mengundurkan diri atau batal', 'conditions' => "Batal mendaftar\nTidak lulus berkas"],
            ],
            'klinik' => [
                ['name' => 'Pasien Baru', 'color' => '#3b82f6', 'description' => 'Pasien baru pertama kali menghubungi klinik', 'conditions' => "Bertanya jadwal dokter\nKonsultasi awal"],
                ['name' => 'Konsultasi', 'color' => '#6366f1', 'description' => 'Pasien berkonsultasi dengan tim medis', 'conditions' => "Tanya keluhan\nTanya layanan medis"],
                ['name' => 'Booking', 'color' => '#f59e0b', 'description' => 'Pasien membuat janji temu/booking jadwal tindakan', 'conditions' => "Sudah booking jam\nReservasi jadwal"],
                ['name' => 'Datang', 'color' => '#a855f7', 'description' => 'Pasien datang ke klinik sesuai janji', 'conditions' => "Pasien di klinik\nRegistrasi ulang"],
                ['name' => 'Selesai', 'color' => '#10b981', 'description' => 'Tindakan medis selesai dan pembayaran lunas', 'conditions' => "Tindakan selesai\nLunas pembayaran"],
                ['name' => 'Tidak Datang', 'color' => '#ef4444', 'description' => 'Pasien membatalkan janji temu', 'conditions' => "Cancel kedatangan\nNo show"],
            ],
            'properti' => [
                ['name' => 'Leads Baru', 'color' => '#3b82f6', 'description' => 'Peminat baru menanyakan properti', 'conditions' => "Tanya lokasi\nTanya harga rumah"],
                ['name' => 'Survei Lokasi', 'color' => '#6366f1', 'description' => 'Kunjungan ke lokasi properti', 'conditions' => "Ingin survei\nJadwal kunjungan"],
                ['name' => 'NUP/Booking Fee', 'color' => '#f59e0b', 'description' => 'Mengisi NUP atau membayar booking fee', 'conditions' => "Bayar booking fee\nPilih unit"],
                ['name' => 'Pengajuan KPR', 'color' => '#a855f7', 'description' => 'Proses pengajuan KPR ke bank', 'conditions' => "Kirim berkas KPR\nMenunggu persetujuan"],
                ['name' => 'Akad/Handover', 'color' => '#10b981', 'description' => 'Akad kredit atau serah terima kunci properti', 'conditions' => "Tanda tangan akad\nSerah terima kunci"],
                ['name' => 'Batal', 'color' => '#ef4444', 'description' => 'Batal membeli atau pengajuan KPR ditolak', 'conditions' => "KPR ditolak\nBatal beli"],
            ],
            'travel' => [
                ['name' => 'Tanya Paket', 'color' => '#3b82f6', 'description' => 'Calon traveler menanyakan paket tour/trip', 'conditions' => "Tanya destinasi\nMinta itinerary"],
                ['name' => 'Penawaran Harga', 'color' => '#6366f1', 'description' => 'Mengirimkan rincian biaya dan penawaran trip', 'conditions' => "Kirim invoice penawaran\nMinta diskon grup"],
                ['name' => 'DP/Down Payment', 'color' => '#f59e0b', 'description' => 'Pembayaran DP untuk mengamankan seat/tiket', 'conditions' => "Bayar DP\nKirim slip DP"],
                ['name' => 'Pelunasan', 'color' => '#a855f7', 'description' => 'Pembayaran sisa biaya trip sebelum keberangkatan', 'conditions' => "Tagihan lunas\nTiket terbit"],
                ['name' => 'Selesai Trip', 'color' => '#10b981', 'description' => 'Perjalanan selesai dengan sukses', 'conditions' => "Trip selesai\nMemberi ulasan"],
                ['name' => 'Batal/Refund', 'color' => '#ef4444', 'description' => 'Pembatalan perjalanan atau refund dana', 'conditions' => "Minta refund\nBatal berangkat"],
            ],
            'agency' => [
                ['name' => 'Lead Masuk', 'color' => '#3b82f6', 'description' => 'Klien potensial mengirimkan inquiry proyek', 'conditions' => "Tanya jasa\nMinta proposal"],
                ['name' => 'Discovery Call', 'color' => '#6366f1', 'description' => 'Melakukan panggilan konsultasi awal', 'conditions' => "Jadwal meeting awal\nTanya kebutuhan"],
                ['name' => 'Proposal & Nego', 'color' => '#f59e0b', 'description' => 'Proposal penawaran proyek dan negosiasi biaya', 'conditions' => "Proposal terkirim\nNego rate"],
                ['name' => 'Project Kickoff', 'color' => '#a855f7', 'description' => 'Klien membayar DP dan proyek dimulai', 'conditions' => "DP masuk\nProyek kickoff"],
                ['name' => 'Project Selesai', 'color' => '#10b981', 'description' => 'Proyek diserahterimakan dan pelunasan selesai', 'conditions' => "Handover pekerjaan\nLunas tagihan"],
                ['name' => 'Project Batal', 'color' => '#ef4444', 'description' => 'Proyek dibatalkan atau dicancel', 'conditions' => "Batal kontrak\nKlien cancel"],
            ],
        ];

        if (!isset($templates[$template])) {
            return;
        }

        // Delete existing custom statuses for this user
        $existingStatuses = \App\Models\LeadStatus::where('user_id', $userId)->get();
        
        $firstStatus = null;
        $order = 1;
        $newStatuses = [];
        foreach ($templates[$template] as $t) {
            $status = \App\Models\LeadStatus::create([
                'user_id' => $userId,
                'name' => $t['name'],
                'color' => $t['color'],
                'description' => $t['description'],
                'conditions' => $t['conditions'],
                'sort_order' => $order++,
            ]);
            $newStatuses[$t['name']] = $status;
            if (!$firstStatus) {
                $firstStatus = $status;
            }
        }

        // Migrate existing contacts to new statuses based on name mapping, or first status
        $contacts = \App\Models\Contact::where('user_id', $userId)->get();
        foreach ($contacts as $contact) {
            $matched = null;
            $oldStatusName = $contact->leadStatus?->name ?: $contact->lead_status;
            if ($oldStatusName) {
                foreach ($newStatuses as $name => $status) {
                    if (strtolower($name) === strtolower($oldStatusName)) {
                        $matched = $status;
                        break;
                    }
                }
            }

            if (!$matched && $oldStatusName) {
                // If it was a legacy status like 'new' or 'prospect', let's map them to the corresponding template name!
                $legacyMap = [
                    'new' => 'Lead Baru',
                    'prospect' => 'Prospek',
                    'follow_up' => 'Follow Up',
                    'negotiation' => 'Negosiasi',
                    'lost' => 'Tidak Jadi',
                ];
                $mappedName = $legacyMap[strtolower($oldStatusName)] ?? null;
                if ($mappedName) {
                    foreach ($newStatuses as $name => $status) {
                        if (strtolower($name) === strtolower($mappedName)) {
                            $matched = $status;
                            break;
                        }
                    }
                }
            }

            if (!$matched) {
                $matched = $firstStatus;
            }

            $contact->update([
                'lead_status_id' => $matched?->id,
                'lead_status' => $matched?->name,
            ]);
        }
        
        // Delete old statuses
        if ($existingStatuses->isNotEmpty()) {
            foreach ($existingStatuses as $es) {
                $es->delete();
            }
        }
    }

    /**
     * Helper to get nice CSS Tailwind mapping from hex or common color names.
     */
    protected function getStageStyles(string $color): array
    {
        $bg = 'bg-blue-50';
        $text = 'text-blue-700';
        $border = 'border-blue-200';
        $header = 'border-blue-500';
        $dot = 'bg-blue-500';

        $color = strtolower($color);
        if ($color === 'blue' || $color === '#3b82f6') {
            $bg = 'bg-blue-50'; $text = 'text-blue-700'; $border = 'border-blue-200'; $header = 'border-blue-500'; $dot = 'bg-blue-500';
        } elseif ($color === 'green' || $color === '#10b981') {
            $bg = 'bg-emerald-50'; $text = 'text-emerald-700'; $border = 'border-emerald-200'; $header = 'border-emerald-500'; $dot = 'bg-emerald-500';
        } elseif ($color === 'yellow' || $color === '#f59e0b') {
            $bg = 'bg-amber-50'; $text = 'text-amber-700'; $border = 'border-amber-200'; $header = 'border-amber-500'; $dot = 'bg-amber-500';
        } elseif ($color === 'purple' || $color === '#a855f7') {
            $bg = 'bg-purple-50'; $text = 'text-purple-700'; $border = 'border-purple-200'; $header = 'border-purple-500'; $dot = 'bg-purple-500';
        } elseif ($color === 'red' || $color === '#ef4444') {
            $bg = 'bg-rose-50'; $text = 'text-rose-700'; $border = 'border-rose-200'; $header = 'border-rose-500'; $dot = 'bg-rose-500';
        } elseif ($color === 'indigo' || $color === '#6366f1') {
            $bg = 'bg-indigo-50'; $text = 'text-indigo-700'; $border = 'border-indigo-200'; $header = 'border-indigo-500'; $dot = 'bg-indigo-500';
        } elseif ($color === 'orange' || $color === '#f97316' || $color === '#ec4899') {
            $bg = 'bg-pink-50'; $text = 'text-pink-700'; $border = 'border-pink-200'; $header = 'border-pink-500'; $dot = 'bg-pink-500';
        } else {
            $bg = 'bg-slate-50'; $text = 'text-slate-700'; $border = 'border-slate-200'; $header = 'border-slate-500'; $dot = 'bg-slate-500';
        }

        return [
            'color' => "{$bg} {$text} {$border}",
            'header_color' => $header,
            'dot_color' => $dot,
            'bg_color' => $bg,
        ];
    }
}
