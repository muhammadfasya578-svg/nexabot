<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\ContactActivity;
use App\Models\User;
use App\Models\WhatsappDevice;
use App\Services\LiveMonitorLeadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LiveMonitorController extends Controller
{
    public function __construct(protected ?LiveMonitorLeadService $leadService = null)
    {
        $this->leadService ??= app(LiveMonitorLeadService::class);
    }

    /**
     * Display the live conversation monitor.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $userId = $user->id;

        // Fetch WhatsApp Devices for the filter dropdown
        $devices = WhatsappDevice::where('user_id', $userId)->get();

        // Fetch Pipeline Statuses (LeadStatuses) for the filter dropdown
        $pipelines = \App\Models\LeadStatus::where('user_id', $userId)->orderBy('sort_order', 'asc')->get();

        $originalUser = $request->attributes->get('original_user') ?? $user;
        // Fetch active agents for transfer modal (owner and other members, excluding current user)
        $agents = $this->resolveAgentList($user, $originalUser);
        if ($pipelines->isEmpty()) {
            \App\Models\LeadStatus::initializeDefaultPipeline($userId);
            $pipelines = \App\Models\LeadStatus::where('user_id', $userId)->orderBy('sort_order', 'asc')->get();
        }

        // Check if there is actual conversation history in the database
        $dbConversationsCount = Conversation::where('user_id', $userId)->count();

        // Check query param for demo toggle
        $demoParam = $request->query('demo');
        if ($demoParam === '1') {
            $useDemoData = true;
        } elseif ($demoParam === '0') {
            $useDemoData = false;
        } else {
            $useDemoData = ($dbConversationsCount === 0);
        }

        if ($request->ajax() || $request->expectsJson()) {
            $data = $this->getConversationsData($request, $userId, $useDemoData);
            return response()->json($data);
        }

        // Return initial view
        return view('dashboard.live-monitor.index', compact('user', 'devices', 'useDemoData', 'pipelines', 'agents'));
    }

    public function claim(Request $request, Contact $contact)
    {
        $user = $request->attributes->get('original_user') ?? Auth::user();
        $result = $this->leadService->claim($contact, $user);

        return response()->json(array_merge($result, [
            'contact_id' => $contact->id,
            'agent_name' => $contact->fresh()->agent_name,
        ]));
    }

    public function release(Request $request, Contact $contact)
    {
        $user = $request->attributes->get('original_user') ?? Auth::user();
        $result = $this->leadService->release($contact, $user);

        return response()->json(array_merge($result, [
            'contact_id' => $contact->id,
            'agent_name' => $contact->fresh()->agent_name,
        ]));
    }

    public function transfer(Request $request, Contact $contact)
    {
        $user = $request->attributes->get('original_user') ?? Auth::user();
        $targetAgentId = (int) $request->input('target_agent_id');
        $result = $this->leadService->transfer($contact, $user, $targetAgentId);

        return response()->json(array_merge($result, [
            'contact_id' => $contact->id,
            'agent_name' => $contact->fresh()->agent_name,
            'transfer_status' => $contact->fresh()->transfer_status,
            'transfer_requested_to' => $contact->fresh()->transfer_requested_to,
        ]));
    }

    public function approveTransfer(Request $request, Contact $contact)
    {
        $user = $request->attributes->get('original_user') ?? Auth::user();
        $result = $this->leadService->approveTransfer($contact, $user);

        return response()->json(array_merge($result, [
            'contact_id' => $contact->id,
            'agent_name' => $contact->fresh()->agent_name,
            'transfer_status' => $contact->fresh()->transfer_status,
        ]));
    }

    public function rejectTransfer(Request $request, Contact $contact)
    {
        $user = $request->attributes->get('original_user') ?? Auth::user();
        $result = $this->leadService->rejectTransfer($contact, $user);

        return response()->json(array_merge($result, [
            'contact_id' => $contact->id,
            'transfer_status' => $contact->fresh()->transfer_status,
        ]));
    }

    public function updateStatus(Request $request, Contact $contact)
    {
        $user = $request->attributes->get('original_user') ?? Auth::user();
        $status = (string) $request->input('status', 'Belum Ditangani');
        $result = $this->leadService->updateStatus($contact, $user, $status);

        return response()->json(array_merge($result, ['contact_id' => $contact->id]));
    }

    public function updateLabel(Request $request, Contact $contact)
    {
        $user = $request->attributes->get('original_user') ?? Auth::user();
        $label = $request->input('label');
        $result = $this->leadService->updateLabel($contact, $user, $label);

        return response()->json(array_merge($result, ['contact_id' => $contact->id]));
    }

    public function activity(Request $request, Contact $contact)
    {
        $activities = ContactActivity::where('contact_id', $contact->id)
            ->with('user')
            ->latest()
            ->limit(20)
            ->get();

        return response()->json($activities->map(function ($activity) {
            return [
                'id' => $activity->id,
                'type' => $activity->activity_type,
                'description' => $activity->description,
                'created_at' => $activity->created_at?->format('H:i d/m/Y'),
                'user_name' => $activity->user?->name ?? 'System',
            ];
        }));
    }

    public function export(Request $request)
    {
        $userId = Auth::id();
        $dbConversationsCount = Conversation::where('user_id', $userId)->count();
        $demoParam = $request->query('demo');
        if ($demoParam === '1') {
            $useDemoData = true;
        } elseif ($demoParam === '0') {
            $useDemoData = false;
        } else {
            $useDemoData = ($dbConversationsCount === 0);
        }

        $data = $this->getConversationsData($request, $userId, $useDemoData);
        $format = $request->query('format', 'csv');

        $rows = [];
        foreach ($data as $row) {
            $rows[] = [
                'customer_name' => $row['customer_name'] ?? '',
                'phone_number' => $row['phone_number'] ?? '',
                'status' => $row['status'] ?? '',
                'agent' => $row['agent'] ?? '',
                'lead_status' => $row['pipeline_name'] ?? '',
                'device_name' => $row['device_name'] ?? '',
            ];
        }

        if ($format === 'xlsx') {
            if (class_exists('\ZipArchive')) {
                $tmpPath = tempnam(sys_get_temp_dir(), 'live-monitor-export');
                $zip = new \ZipArchive();
                $zip->open($tmpPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
                $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Live Monitor" sheetId="1" r:id="rId1"/></sheets></workbook>');
                $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
                $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
                $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildXlsxSheet($rows));
                $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
                $zip->close();

                $filename = 'live-monitor-export-' . now()->format('YmdHi') . '.xlsx';
                return response()->download($tmpPath, $filename)->deleteFileAfterSend(true);
            }
        }

        $filename = 'live-monitor-export-' . now()->format('YmdHi') . '.csv';
        $path = storage_path('app/' . $filename);

        $handle = fopen($path, 'w');
        fputcsv($handle, ['customer_name', 'phone_number', 'status', 'agent', 'lead_status', 'device_name']);

        foreach ($rows as $row) {
            fputcsv($handle, array_values($row));
        }

        fclose($handle);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    protected function buildXlsxSheet(array $rows): string
    {
        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        $headers = ['customer_name', 'phone_number', 'status', 'agent', 'lead_status', 'device_name'];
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
     * Get conversations data (real or demo).
     */
    protected function getConversationsData(Request $request, $userId, $useDemoData)
    {
        $search = $request->input('search');
        $statusFilter = $request->input('status');
        $deviceIdFilter = $request->input('device_id');
        $dateFilter = $request->input('date');
        $leadStatusIdFilter = $request->input('lead_status_id');
        $leadStatusFilter = $request->input('lead_status');
        $labelFilter = $request->input('label');
        $agentFilter = $request->input('agent');
        $handledFilter = $request->input('handled');

        if ($useDemoData) {
            $pipelines = \App\Models\LeadStatus::where('user_id', $userId)->orderBy('sort_order', 'asc')->get();
            if ($pipelines->isEmpty()) {
                \App\Models\LeadStatus::initializeDefaultPipeline($userId);
                $pipelines = \App\Models\LeadStatus::where('user_id', $userId)->orderBy('sort_order', 'asc')->get();
            }
            $pipelineIds = $pipelines->pluck('id')->all();

            // Mock static demo conversations
            $demoList = [
                [
                    'id' => 101,
                    'customer_name' => 'Budi Santoso',
                    'phone_number' => '+6281234567890',
                    'status' => 'Sedang Chat',
                    'last_active_raw' => now()->subSeconds(10)->toIso8601String(),
                    'last_active_human' => '10 detik lalu',
                    'agent' => 'AI Assistant',
                    'device_name' => 'NexaBot Office',
                    'device_phone' => '628132024295',
                    'lead_status_id' => $pipelineIds[0] ?? null,
                    'pipeline_name' => isset($pipelines[0]) ? $pipelines[0]->name : 'Lead Baru',
                    'pipeline_color' => isset($pipelines[0]) ? $pipelines[0]->color : '#3b82f6'
                ],
                [
                    'id' => 102,
                    'customer_name' => 'Rina Kartika',
                    'phone_number' => '+6285678901234',
                    'status' => 'Follow Up Aktif',
                    'last_active_raw' => now()->subMinutes(2)->toIso8601String(),
                    'last_active_human' => '2 menit lalu',
                    'agent' => 'None',
                    'device_name' => 'NexaBot Office',
                    'device_phone' => '628132024295',
                    'lead_status_id' => $pipelineIds[1] ?? null,
                    'pipeline_name' => isset($pipelines[1]) ? $pipelines[1]->name : 'Prospek',
                    'pipeline_color' => isset($pipelines[1]) ? $pipelines[1]->color : '#6366f1'
                ],
                [
                    'id' => 103,
                    'customer_name' => 'Ahmad Fauzi',
                    'phone_number' => '+628991234567',
                    'status' => 'Menunggu Balasan',
                    'last_active_raw' => now()->subSeconds(45)->toIso8601String(),
                    'last_active_human' => '45 detik lalu',
                    'agent' => 'None',
                    'device_name' => 'Customer CS 1',
                    'device_phone' => '628222222222',
                    'lead_status_id' => $pipelineIds[2] ?? null,
                    'pipeline_name' => isset($pipelines[2]) ? $pipelines[2]->name : 'Negosiasi',
                    'pipeline_color' => isset($pipelines[2]) ? $pipelines[2]->color : '#f59e0b'
                ],
                [
                    'id' => 104,
                    'customer_name' => 'Siti Aminah',
                    'phone_number' => '+628111222333',
                    'status' => 'AI Menangani',
                    'last_active_raw' => now()->subMinutes(5)->toIso8601String(),
                    'last_active_human' => '5 menit lalu',
                    'agent' => 'AI Assistant',
                    'device_name' => 'Customer CS 1',
                    'device_phone' => '628222222222',
                    'lead_status_id' => $pipelineIds[3] ?? null,
                    'pipeline_name' => isset($pipelines[3]) ? $pipelines[3]->name : 'Closing',
                    'pipeline_color' => isset($pipelines[3]) ? $pipelines[3]->color : '#10b981'
                ],
                [
                    'id' => 105,
                    'customer_name' => 'Joko Widodo',
                    'phone_number' => '+628777666555',
                    'status' => 'Selesai',
                    'last_active_raw' => now()->subHours(1)->toIso8601String(),
                    'last_active_human' => '1 jam lalu',
                    'agent' => 'Human Agent',
                    'device_name' => 'NexaBot Office',
                    'device_phone' => '628132024295',
                    'lead_status_id' => $pipelineIds[4] ?? null,
                    'pipeline_name' => isset($pipelines[4]) ? $pipelines[4]->name : 'Tidak Jadi',
                    'pipeline_color' => isset($pipelines[4]) ? $pipelines[4]->color : '#ef4444'
                ]
            ];

            // Apply PHP filters to demo list
            $filtered = collect($demoList);

            if (!empty($search)) {
                $filtered = $filtered->filter(function ($item) use ($search) {
                    return str_contains(strtolower($item['customer_name']), strtolower($search)) ||
                           str_contains($item['phone_number'], $search) ||
                           str_contains(strtolower($item['agent'] ?? ''), strtolower($search));
                });
            }

            if (!empty($statusFilter)) {
                $filtered = $filtered->filter(function ($item) use ($statusFilter) {
                    return $item['status'] === $statusFilter;
                });
            }

            if (!empty($leadStatusFilter)) {
                $filtered = $filtered->filter(function ($item) use ($leadStatusFilter) {
                    return ($item['lead_status'] ?? '') === $leadStatusFilter;
                });
            }

            if (!empty($labelFilter)) {
                $filtered = $filtered->filter(function ($item) use ($labelFilter) {
                    return ($item['lead_label'] ?? '') === $labelFilter;
                });
            }

            if (!empty($agentFilter)) {
                $filtered = $filtered->filter(function ($item) use ($agentFilter) {
                    return str_contains(strtolower($item['agent'] ?? ''), strtolower($agentFilter));
                });
            }

            if (!empty($handledFilter)) {
                $filtered = $filtered->filter(function ($item) use ($handledFilter) {
                    $hasAgent = !empty($item['agent_id']) || !empty($item['agent_name']);
                    return $handledFilter === 'handled' ? $hasAgent : !$hasAgent;
                });
            }

            if (!empty($deviceIdFilter)) {
                $selectedDev = \App\Models\WhatsappDevice::find($deviceIdFilter);
                if ($selectedDev) {
                    $selectedName = $selectedDev->profile_name ?? $selectedDev->session_name;
                    $filtered = $filtered->filter(function ($item) use ($selectedName) {
                        return str_contains(strtolower($item['device_name']), strtolower($selectedName)) ||
                               str_contains(strtolower($item['device_name']), strtolower(explode('_', $selectedName)[0]));
                    });
                }
            }

            if (!empty($dateFilter)) {
                // Today filter
            }

            if (!empty($leadStatusIdFilter)) {
                $filtered = $filtered->filter(function ($item) use ($leadStatusIdFilter) {
                    return (string) $item['lead_status_id'] === (string) $leadStatusIdFilter;
                });
            }

            return $filtered->values()->all();
        } else {
            // ── Single optimised JOIN query replacing 7-relation Eloquent eager-load ─
            $limit = min((int) request('limit', 100), 300);

            $query = \Illuminate\Support\Facades\DB::table('conversations as c')
                ->join('contacts as ct', 'ct.id', '=', 'c.contact_id')
                ->leftJoin('whatsapp_devices as d', 'd.id', '=', 'c.device_id')
                ->leftJoin('lead_statuses as ls', 'ls.id', '=', 'ct.lead_status_id')
                ->leftJoin('users as tr_to', 'tr_to.id', '=', 'ct.transfer_requested_to')
                ->leftJoin('users as tr_by', 'tr_by.id', '=', 'ct.transfer_requested_by')
                ->leftJoin('messages as m', function ($join) {
                    $join->on('m.id', '=', \Illuminate\Support\Facades\DB::raw(
                        '(SELECT MAX(m2.id) FROM messages m2 WHERE m2.conversation_id = c.id)'
                    ));
                })
                ->where('c.user_id', $userId)
                ->selectRaw("
                    c.id,
                    c.contact_id,
                    c.last_message_at,
                    c.updated_at,
                    ct.id          AS ct_id,
                    ct.name        AS ct_name,
                    ct.phone_number,
                    ct.agent_id,
                    ct.agent_name,
                    ct.lead_status,
                    ct.lead_label,
                    ct.lead_status_id,
                    ct.claimed_at,
                    ct.released_at,
                    ct.transfer_status,
                    ct.transfer_requested_to,
                    ct.transfer_requested_by,
                    ls.name  AS pipeline_name,
                    ls.color AS pipeline_color,
                    COALESCE(NULLIF(d.profile_name, ''), d.session_name, 'Unknown Device') AS device_name,
                    d.phone_number AS device_phone,
                    m.direction,
                    m.ai_reply,
                    tr_to.name AS transfer_to_name,
                    tr_by.name AS transfer_by_name,
                    EXISTS(
                        SELECT 1 FROM follow_up_customers fc
                        WHERE fc.contact_id = ct.id
                          AND fc.status IN ('pending','running','active','waiting','scheduled')
                    ) AS has_active_followup
                ");

            // ── Filters ──────────────────────────────────────────────────────────────
            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('ct.name', 'like', "%{$search}%")
                      ->orWhere('ct.phone_number', 'like', "%{$search}%")
                      ->orWhere('ct.agent_name', 'like', "%{$search}%")
                      ->orWhere('ct.lead_label', 'like', "%{$search}%");
                });
            }

            if (!empty($deviceIdFilter)) {
                $query->where('c.device_id', $deviceIdFilter);
            }

            if (!empty($dateFilter)) {
                $query->whereDate('c.last_message_at', $dateFilter);
            }

            if (!empty($leadStatusFilter)) {
                $query->where('ct.lead_status', $leadStatusFilter);
            }

            if (!empty($labelFilter)) {
                $query->where('ct.lead_label', $labelFilter);
            }

            if (!empty($agentFilter)) {
                $query->where(function ($q) use ($agentFilter) {
                    $q->where('ct.agent_name', 'like', "%{$agentFilter}%")
                      ->orWhere('tr_to.name', 'like', "%{$agentFilter}%");
                });
            }

            if (!empty($handledFilter)) {
                if ($handledFilter === 'handled') {
                    $query->whereNotNull('ct.agent_id');
                } else {
                    $query->whereNull('ct.agent_id');
                }
            }

            $rows = $query->orderBy('c.last_message_at', 'desc')->limit($limit)->get();

            $now    = now();
            $result = [];

            foreach ($rows as $c) {
                // ── Determine conversation status ─────────────────────────────────────
                $status = 'Selesai';
                $agent  = 'None';

                if ($c->direction === 'inbound') {
                    $status = 'Menunggu Balasan';
                } elseif ($c->direction === 'outbound') {
                    $status = $c->ai_reply ? 'AI Menangani' : 'Selesai';
                    $agent  = $c->ai_reply ? 'AI Assistant' : 'Human Agent';
                }

                if ($c->last_message_at &&
                    \Carbon\Carbon::parse($c->last_message_at)->diffInMinutes($now) <= 3) {
                    $status = 'Sedang Chat';
                }

                if ((bool) $c->has_active_followup) {
                    $status = 'Follow Up Aktif';
                }

                // ── Status filter ────────────────────────────────────────────────────
                if (!empty($statusFilter) && $status !== $statusFilter) {
                    continue;
                }

                $agentName  = $c->agent_name ?: null;
                $leadStatus = $c->lead_status ?: 'Belum Ditangani';
                $lastActive = $c->last_message_at ?? $c->updated_at;

                $result[] = [
                    'id'                         => $c->id,
                    'contact_id'                 => $c->ct_id,
                    'customer_name'              => $c->ct_name ?? 'Unknown Customer',
                    'contact_phone'              => $c->phone_number ?? 'Unknown',
                    'phone_number'               => $c->phone_number ?? 'Unknown',
                    'status'                     => $status,
                    'lead_status'                => $leadStatus,
                    'lead_label'                 => $c->lead_label,
                    'agent'                      => $agentName ?: $agent,
                    'agent_id'                   => $c->agent_id,
                    'agent_name'                 => $agentName,
                    'claimed_at'                 => $c->claimed_at,
                    'released_at'                => $c->released_at,
                    'last_active_raw'            => $lastActive,
                    'last_active_human'          => $lastActive
                        ? \Carbon\Carbon::parse($lastActive)->diffForHumans()
                        : 'Unknown',
                    'device_name'                => $c->device_name,
                    'device_phone'               => $c->device_phone ?? null,
                    'pipeline_name'              => $c->pipeline_name,
                    'pipeline_color'             => $c->pipeline_color ?? '#cbd5e1',
                    'lead_status_id'             => $c->lead_status_id,
                    'transfer_status'            => $c->transfer_status,
                    'transfer_requested_to'      => $c->transfer_requested_to,
                    'transfer_requested_to_name' => $c->transfer_to_name,
                    'transfer_requested_by'      => $c->transfer_requested_by,
                    'transfer_requested_by_name' => $c->transfer_by_name,
                ];
            }

            return $result;
        }
    }

    protected function resolveAgentList(User $owner, User $currentUser)
    {
        $query = User::query();

        // 1. Get emails of active members in the active workspace
        $emails = collect();
        if (session()->has('active_workspace_id') && class_exists('\App\\Models\\WorkspaceMember')) {
            $workspaceId = session('active_workspace_id');
            $emails = \App\Models\WorkspaceMember::where('workspace_id', $workspaceId)
                ->where('status', 'active')
                ->pluck('email')
                ->filter()
                ->unique();
        }

        // 2. Query users: must be either the owner, or a member in the workspace
        $query->where(function ($q) use ($owner, $emails) {
            $q->where('id', $owner->id);
            if ($emails->isNotEmpty()) {
                $q->orWhereIn('email', $emails->toArray());
            }
        });

        // 3. Exclude the currently logged-in user (so they don't see themselves in the dropdown)
        $query->where('id', '!=', $currentUser->id);

        return $query->orderBy('name')->get();
    }
}
