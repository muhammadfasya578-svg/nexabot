<?php

namespace App\Http\Controllers;

use App\Models\Automation;
use App\Models\AutomationNode;
use App\Models\AutomationConnection;
use App\Models\AutomationTrigger;
use App\Models\AutomationExecution;
use App\Models\AutomationLog;
use App\Models\AutomationMockSheet;
use App\Models\WhatsappDevice;
use App\Models\Contact;
use App\Models\ContactTag;
use App\Models\Message;
use App\Services\MessageService;
use App\Jobs\ExecuteWorkflowJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AutomationController extends Controller
{
    /**
     * Display the automation dashboard overview.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // If user cannot access Automation, show the upgrade placeholder (like Broadcast)
        if (!$this->canAccessAutomation($user)) {
            return view('dashboard.feature_placeholder', [
                'user' => $user,
                'title' => 'Automation',
                'icon' => 'git-branch',
                'description' => 'Buat dan jalankan workflow otomasi untuk follow-up, lead management, dan integrasi bisnis.',
                'hasActiveSubscription' => false,
            ]);
        }

        // Load statistics
        $totalWorkflows = $user->automations()->count();
        $activeWorkflows = $user->automations()->where('status', 'active')->count();
        $inactiveWorkflows = $user->automations()->where('status', 'inactive')->count();
        
        $executionsQuery = AutomationExecution::whereIn('automation_id', $user->automations()->pluck('id'));
        
        $executedToday = (clone $executionsQuery)
            ->whereDate('created_at', today())
            ->count();

        $executedThisMonth = (clone $executionsQuery)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
            
        $totalExecutions = (clone $executionsQuery)->count();
        $successfulExecutions = (clone $executionsQuery)->where('status', 'completed')->count();
        $failedExecutions = (clone $executionsQuery)->where('status', 'failed')->count();
        
        $successRate = $totalExecutions > 0 
            ? round(($successfulExecutions / $totalExecutions) * 100, 1) 
            : 100;

        // Recent activity: recent executions
        $recentActivity = (clone $executionsQuery)
            ->with('automation')
            ->latest()
            ->limit(10)
            ->get();

        // Paginated workflow list
        $workflows = $user->automations()
            ->withCount('executions')
            ->latest()
            ->paginate(10);

        // Get count of mock sheets
        $mockSheetsCount = $user->mockSheets()->count();

        return view('dashboard.automation.index', compact(
            'user',
            'totalWorkflows',
            'activeWorkflows',
            'inactiveWorkflows',
            'executedToday',
            'executedThisMonth',
            'successRate',
            'failedExecutions',
            'recentActivity',
            'workflows',
            'mockSheetsCount'
        ));
    }

    /**
     * Check if user can access automation features (PRO, smart-admission, or Business plans).
     */
    protected function canAccessAutomation($user): bool
    {
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return false;
        }

        $package = $subscription->package;

        return $package && in_array($package->slug, ['basic', 'pro', 'smart-admission', 'business']);
    }

    /**
     * Show creation form.
     */
    public function create()
    {
        $user = Auth::user();
        if (!$this->canAccessAutomation($user)) {
            return redirect()->route('dashboard.automation.index');
        }
        return view('dashboard.automation.create');
    }

    /**
     * Store new workflow.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();
        
        if (!$this->canAccessAutomation($user)) {
            return redirect()->route('dashboard.automation.index')->with('error', 'Anda memerlukan paket aktif untuk menggunakan fitur ini.');
        }

        $subscription = $user->activeSubscription();
        $package = $subscription?->package;
        
        if ($package && $package->slug !== 'business') {
            $existingCount = $user->automations()->count();
            if ($package->slug === 'basic' && $existingCount >= 1) {
                return redirect()->back()->with('error', 'Paket Basic dibatasi maksimal 1 Automation. Silakan upgrade ke paket Pro atau Business untuk membuat lebih banyak.');
            }
            if ($existingCount >= 10) {
                return redirect()->back()->with('error', 'Paket Pro dibatasi maksimal 10 Automation. Silakan upgrade ke paket Business untuk jumlah tak terbatas.');
            }
        }
        
        $automation = $user->automations()->create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'status' => 'inactive',
        ]);

        $redirectUrl = route('dashboard.automation.builder', $automation->id);
        if ($request->filled('template')) {
            $redirectUrl .= '?template=' . urlencode($request->input('template'));
        }
        return redirect($redirectUrl)
            ->with('success', 'Aturan otomatisasi berhasil dibuat! Silakan sesuaikan konfigurasinya.');
    }

    /**
     * Display visual workflow builder canvas.
     */
    public function builder(Automation $automation)
    {
        $this->authorize('update', $automation);

        $user = Auth::user();
        $devices = $user->devices()->where('status', 'connected')->get();
        $tags = ContactTag::where('user_id', $user->id)->get();
        
        $mockSheets = $user->mockSheets()->get();

        // Load existing nodes and connections for the visual canvas
        $nodes = $automation->nodes()->get()->map(function($node) {
            return [
                'id' => $node->node_id,
                'type' => $node->node_type,
                'configuration' => $node->configuration,
                'x' => $node->position_x,
                'y' => $node->position_y
            ];
        });

        $connections = $automation->connections()->get()->map(function($conn) {
            return [
                'sourceId' => $conn->source_node_id,
                'targetId' => $conn->target_node_id,
                'sourcePort' => $conn->source_port,
                'targetPort' => $conn->target_port
            ];
        });

        return view('dashboard.automation.builder', compact('automation', 'devices', 'tags', 'mockSheets', 'nodes', 'connections'));
    }

    /**
     * Save visual builder workflow nodes & connections.
     */
    public function saveWorkflow(Request $request, Automation $automation)
    {
        $this->authorize('update', $automation);

        $validated = $request->validate([
            'nodes' => 'required|array',
            'connections' => 'present|array',
        ]);

        $user = Auth::user();
        $subscription = $user->activeSubscription();
        $package = $subscription?->package;
        $slug = $package?->slug ?? 'basic';

        $actionTypes = ['send_message', 'generate_ai_reply', 'delay', 'add_tag', 'sheets_write', 'webhook'];
        $actionNodesCount = 0;
        foreach ($validated['nodes'] as $n) {
            if (isset($n['type']) && in_array($n['type'], $actionTypes)) {
                $actionNodesCount++;
            }
        }

        if ($slug === 'basic' && $actionNodesCount > 3) {
            return response()->json([
                'success' => false,
                'error' => 'Paket Basic dibatasi maksimal 3 Aksi (THEN) per Automation. Silakan upgrade ke paket Pro atau Business.'
            ], 422);
        }

        if ($slug === 'pro' && $actionNodesCount > 5) {
            return response()->json([
                'success' => false,
                'error' => 'Paket Pro dibatasi maksimal 5 Aksi (THEN) per Automation. Silakan upgrade ke paket Business.'
            ], 422);
        }

        // Enforce keyword limit for contains_text
        foreach ($validated['nodes'] as $n) {
            if (isset($n['type']) && $n['type'] === 'contains_text') {
                $keywordInput = $n['configuration']['keyword'] ?? '';
                $keywords = array_filter(array_map('trim', explode(',', $keywordInput)));
                
                if ($slug === 'basic' && count($keywords) > 1) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Paket Basic dibatasi maksimal 1 kata kunci. Silakan hapus tanda koma.'
                    ], 422);
                }
                if ($slug === 'pro' && count($keywords) > 5) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Paket Pro dibatasi maksimal 5 kata kunci (pisahkan dengan koma).'
                    ], 422);
                }
            }
        }

        try {
            DB::transaction(function () use ($automation, $validated) {
                // Delete old nodes, connections, and triggers
                $automation->nodes()->delete();
                $automation->connections()->delete();
                $automation->triggers()->delete();

                // Save nodes
                foreach ($validated['nodes'] as $n) {
                    $node = $automation->nodes()->create([
                        'node_id' => $n['id'],
                        'node_type' => $n['type'],
                        'configuration' => $n['configuration'] ?? [],
                        'position_x' => doubleval($n['x'] ?? 0),
                        'position_y' => doubleval($n['y'] ?? 0),
                    ]);

                    // If node is a trigger, index it in automation_triggers
                    $triggerTypes = ['message_received', 'contact_created', 'broadcast_completed', 'subscription_expiring', 'manual_trigger', 'webhook_trigger'];
                    if (in_array($n['type'], $triggerTypes)) {
                        $automation->triggers()->create([
                            'node_id' => $n['id'],
                            'trigger_type' => $n['type'],
                            'configuration' => $n['configuration'] ?? [],
                        ]);
                    }
                }

                // Save connections
                foreach ($validated['connections'] as $c) {
                    $automation->connections()->create([
                        'source_node_id' => $c['sourceId'],
                        'target_node_id' => $c['targetId'],
                        'source_port' => $c['sourcePort'] ?? 'output',
                        'target_port' => $c['targetPort'] ?? 'input',
                    ]);
                }
            });

            return response()->json(['success' => true, 'message' => 'Workflow saved successfully!']);
        } catch (\Exception $e) {
            Log::error('Save Workflow Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Failed to save workflow.'], 500);
        }
    }

    /**
     * Toggle active/inactive status.
     */
    public function toggleStatus(Automation $automation)
    {
        $this->authorize('update', $automation);

        $newStatus = $automation->status === 'active' ? 'inactive' : 'active';
        
        // Ensure workflow has at least one trigger node before activating
        if ($newStatus === 'active' && $automation->triggers()->count() === 0) {
            return redirect()->back()->with('error', 'Workflow must contain at least one Trigger node before activation.');
        }

        $automation->update(['status' => $newStatus]);

        return redirect()->back()->with('success', 'Workflow ' . ($newStatus === 'active' ? 'activated!' : 'deactivated.'));
    }

    /**
     * Duplicate workflow.
     */
    public function duplicate(Automation $automation)
    {
        $this->authorize('update', $automation);

        $user = Auth::user();
        
        if (!$this->canAccessAutomation($user)) {
            return redirect()->back()->with('error', 'Anda memerlukan paket aktif untuk menduplikasi alur kerja.');
        }

        $subscription = $user->activeSubscription();
        $package = $subscription?->package;
        $slug = $package?->slug ?? 'basic';

        if ($slug !== 'business') {
            $existingCount = $user->automations()->count();
            if ($slug === 'basic' && $existingCount >= 1) {
                return redirect()->back()->with('error', 'Paket Basic dibatasi maksimal 1 Automation. Silakan upgrade ke paket Pro atau Business untuk menduplikasi/membuat baru.');
            }
            if ($existingCount >= 10) {
                return redirect()->back()->with('error', 'Paket Pro dibatasi maksimal 10 Automation. Silakan upgrade ke paket Business untuk jumlah tak terbatas.');
            }
        }

        try {
            DB::transaction(function () use ($automation) {
                $newAutomation = $automation->replicate();
                $newAutomation->name = $automation->name . ' (Salinan)';
                $newAutomation->status = 'inactive';
                $newAutomation->save();

                // Duplicate nodes
                foreach ($automation->nodes as $node) {
                    $newNode = $node->replicate();
                    $newNode->automation_id = $newAutomation->id;
                    $newNode->save();
                }

                // Duplicate connections
                foreach ($automation->connections as $conn) {
                    $newConn = $conn->replicate();
                    $newConn->automation_id = $newAutomation->id;
                    $newConn->save();
                }

                // Duplicate triggers
                foreach ($automation->triggers as $trig) {
                    $newTrig = $trig->replicate();
                    $newTrig->automation_id = $newAutomation->id;
                    $newTrig->save();
                }
            });

            return redirect()->route('dashboard.automation.index')->with('success', 'Workflow duplicated successfully.');
        } catch (\Exception $e) {
            Log::error('Duplicate Workflow Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to duplicate workflow.');
        }
    }

    /**
     * Delete workflow.
     */
    public function destroy(Automation $automation)
    {
        $this->authorize('delete', $automation);

        $automation->delete();

        return redirect()->route('dashboard.automation.index')->with('success', 'Workflow deleted.');
    }

    /**
     * Display execution logs list.
     */
    public function logs(Automation $automation)
    {
        $this->authorize('view', $automation);

        $executions = $automation->executions()
            ->latest()
            ->paginate(15);

        return view('dashboard.automation.logs', compact('automation', 'executions'));
    }

    /**
     * Display details of a single execution flow run.
     */
    public function executionDetails(AutomationExecution $execution)
    {
        $automation = $execution->automation;
        $this->authorize('view', $automation);

        $logs = $execution->logs()->orderBy('id', 'asc')->get();

        return view('dashboard.automation.execution_details', compact('automation', 'execution', 'logs'));
    }

    /**
     * Mock spreadsheet list.
     */
    public function sheetsIndex()
    {
        $user = Auth::user();
        $sheets = $user->mockSheets()->latest()->paginate(10);
        return view('dashboard.automation.sheets.index', compact('sheets'));
    }

    /**
     * Show mock spreadsheet rows.
     */
    public function sheetsShow(AutomationMockSheet $sheet)
    {
        if ($sheet->user_id !== Auth::id()) {
            abort(403);
        }

        return view('dashboard.automation.sheets.show', compact('sheet'));
    }

    /**
     * Delete mock spreadsheet.
     */
    public function sheetsDestroy(AutomationMockSheet $sheet)
    {
        if ($sheet->user_id !== Auth::id()) {
            abort(403);
        }

        $sheet->delete();
        return redirect()->route('dashboard.automation.sheets.index')->with('success', 'Data berhasil dihapus.');
    }

    /**
     * Add manual data row.
     */
    public function sheetsAddRow(Request $request, AutomationMockSheet $sheet)
    {
        if ($sheet->user_id !== Auth::id()) {
            abort(403);
        }

        $rows = $sheet->data ?? [];
        
        $newRow = [
            'id' => count($rows) + 1,
            'timestamp' => now()->toDateTimeString(),
            'status' => $request->input('status', 'Baru'),
        ];

        foreach ($request->except(['_token', '_method', 'status']) as $key => $value) {
            $newRow[$key] = $value ?? '';
        }

        $rows[] = $newRow;
        $sheet->update(['data' => $rows]);

        return redirect()->back()->with('success', 'Data berhasil ditambahkan secara manual.');
    }

    /**
     * Update data row.
     */
    public function sheetsUpdateRow(Request $request, AutomationMockSheet $sheet, $rowId)
    {
        if ($sheet->user_id !== Auth::id()) {
            abort(403);
        }

        $rows = $sheet->data ?? [];
        $updated = false;

        foreach ($rows as $index => $row) {
            if (isset($row['id']) && $row['id'] == $rowId) {
                $updatedRow = [
                    'id' => $row['id'],
                    'timestamp' => $row['timestamp'] ?? now()->toDateTimeString(),
                    'status' => $request->input('status', $row['status'] ?? 'Baru'),
                ];

                foreach ($request->except(['_token', '_method', 'status']) as $key => $value) {
                    $updatedRow[$key] = $value ?? '';
                }

                $rows[$index] = $updatedRow;
                $updated = true;
                break;
            }
        }

        if ($updated) {
            $sheet->update(['data' => $rows]);
            return redirect()->back()->with('success', 'Data berhasil diperbarui.');
        }

        return redirect()->back()->with('error', 'Data tidak ditemukan.');
    }

    /**
     * Delete data row.
     */
    public function sheetsDeleteRow(AutomationMockSheet $sheet, $rowId)
    {
        if ($sheet->user_id !== Auth::id()) {
            abort(403);
        }

        $rows = $sheet->data ?? [];
        $filteredRows = [];
        $deleted = false;

        foreach ($rows as $row) {
            if (isset($row['id']) && $row['id'] == $rowId) {
                $deleted = true;
                continue;
            }
            $filteredRows[] = $row;
        }

        if ($deleted) {
            foreach ($filteredRows as $index => $row) {
                $filteredRows[$index]['id'] = $index + 1;
            }
            
            $sheet->update(['data' => $filteredRows]);
            return redirect()->back()->with('success', 'Data berhasil dihapus.');
        }

        return redirect()->back()->with('error', 'Data tidak ditemukan.');
    }

    /**
     * Bulk delete data rows.
     */
    public function sheetsBulkDelete(Request $request, AutomationMockSheet $sheet)
    {
        if ($sheet->user_id !== Auth::id()) {
            abort(403);
        }

        $selectedIds = $request->input('ids', []);
        if (empty($selectedIds)) {
            return redirect()->back()->with('error', 'Pilih data yang ingin dihapus terlebih dahulu.');
        }

        $rows = $sheet->data ?? [];
        $filteredRows = [];

        foreach ($rows as $row) {
            if (isset($row['id']) && in_array($row['id'], $selectedIds)) {
                continue;
            }
            $filteredRows[] = $row;
        }

        foreach ($filteredRows as $index => $row) {
            $filteredRows[$index]['id'] = $index + 1;
        }

        $sheet->update(['data' => $filteredRows]);

        return redirect()->back()->with('success', count($selectedIds) . ' data berhasil dihapus.');
    }

    /**
     * Export data.
     */
    public function sheetsExport(Request $request, AutomationMockSheet $sheet)
    {
        if ($sheet->user_id !== Auth::id()) {
            abort(403);
        }

        $format = $request->query('format', 'csv');
        $rows = $sheet->data ?? [];
        if (empty($rows)) {
            return redirect()->back()->with('error', 'Tidak ada data untuk diexport.');
        }

        $headers = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $headers = array_unique(array_merge($headers, array_keys($row)));
            }
        }

        // Exclude ID (case-insensitive)
        $headers = array_values(array_filter($headers, function($h) {
            return strtolower($h) !== 'id';
        }));

        $hasStatus = false;
        $hasTimestamp = false;
        $otherHeaders = [];

        foreach ($headers as $h) {
            $lower = strtolower($h);
            if ($lower === 'status') {
                $hasStatus = true;
            } elseif ($lower === 'timestamp') {
                $hasTimestamp = true;
            } else {
                $otherHeaders[] = $h;
            }
        }

        $headers = array_merge(['status'], $otherHeaders, ['timestamp']);

        if ($format === 'csv') {
            $filename = str_replace(' ', '_', $sheet->name) . '_' . date('Ymd_His') . '.csv';
            $callback = function() use ($rows, $headers) {
                $file = fopen('php://output', 'w');
                fputcsv($file, $headers);
                foreach ($rows as $row) {
                    $line = [];
                    foreach ($headers as $header) {
                        $line[] = is_array($row[$header] ?? '') ? json_encode($row[$header]) : ($row[$header] ?? '');
                    }
                    fputcsv($file, $line);
                }
                fclose($file);
            };
            return response()->streamDownload($callback, $filename, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        } else if ($format === 'excel') {
            $filename = str_replace(' ', '_', $sheet->name) . '_' . date('Ymd_His') . '.xls';
            $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
            $html .= '<head><meta http-equiv="Content-type" content="text/html;charset=utf-8" /></head><body><table border="1">';
            $html .= '<tr>';
            foreach ($headers as $header) {
                $html .= '<th style="background-color: #16a34a; color: white; font-weight: bold;">' . htmlspecialchars(ucfirst($header)) . '</th>';
            }
            $html .= '</tr>';
            foreach ($rows as $row) {
                $html .= '<tr>';
                foreach ($headers as $header) {
                    $val = is_array($row[$header] ?? '') ? json_encode($row[$header]) : ($row[$header] ?? '');
                    $html .= '<td>' . htmlspecialchars($val) . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</table></body></html>';
            return response($html, 200, [
                'Content-Type' => 'application/vnd.ms-excel',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        } else if ($format === 'pdf') {
            return view('dashboard.automation.sheets.print', compact('sheet', 'rows', 'headers'));
        }

        return redirect()->back();
    }

    /**
     * Webhook Endpoint: receives WhatsApp incoming events from wa-engine.
     */
    public function handleWebhook(Request $request)
    {
        // Log incoming webhook data for auditing
        Log::info('WhatsApp Webhook Received:', $request->all());

        $sessionId = $request->input('sessionId');
        $senderPhone = $request->input('senderPhone');
        $senderName = $request->input('senderName');
        $text = $request->input('text');
        $messageType = $request->input('messageType', 'text');

        if (empty($sessionId) || empty($senderPhone)) {
            return response()->json(['error' => 'Invalid parameters'], 400);
        }

        // 1. Find device by session name
        $device = WhatsappDevice::where('session_name', $sessionId)->first();
        if (!$device) {
            Log::warning("WhatsApp Device not found for session: {$sessionId}");
            return response()->json(['error' => 'Device not found'], 404);
        }

        // 2. Fetch owner and verify subscription lock
        $user = $device->user;
        if (!$user) {
            return response()->json(['error' => 'Owner user not found'], 404);
        }

        $subscription = $user->activeSubscription();
        if (!$subscription) {
            Log::warning("User {$user->id} does not have an active subscription.");
            return response()->json(['error' => 'Feature locked. Active subscription required.'], 403);
        }

        // 3. Find or Create Contact
        $contact = Contact::firstOrCreate(
            [
                'user_id' => $user->id,
                'phone_number' => $senderPhone,
            ],
            [
                'device_id' => $device->id,
                'name' => $senderName,
                'status' => 'active',
                'total_messages' => 0,
            ]
        );

        // 4. Save Message in local database
        $messageService = new MessageService();
        $messageId = $request->input('messageId');
        $message = $messageService->receiveMessage($device, $contact, $text ?? '', $messageType, $messageId);

        // 4.5 Check if contact has a pending wait_reply step in any active automation execution
        $waitReplyKey = "automation_wait_reply_{$contact->id}";
        if (\Illuminate\Support\Facades\Cache::has($waitReplyKey)) {
            $cached = \Illuminate\Support\Facades\Cache::pull($waitReplyKey);
            $automation = Automation::find($cached['automation_id']);
            if ($automation && $automation->status === 'active') {
                $nextConn = $automation->connections()
                    ->where('source_node_id', $cached['node_id'])
                    ->where('source_port', 'output')
                    ->first();

                if ($nextConn) {
                    \App\Jobs\ExecuteWorkflowJob::dispatch(
                        $automation,
                        'message_received',
                        [
                            'contact_id' => $contact->id,
                            'device_id' => $device->id,
                            'message_id' => $message->id,
                            'text' => $text ?? '',
                        ],
                        $nextConn->target_node_id,
                        $cached['execution_id']
                    );
                    return response()->json([
                        'success' => true,
                        'triggered_workflows' => 1,
                        'resumed_wait_reply' => true
                    ]);
                }
            }
        }

        // 5. Check for any active trigger nodes matching 'message_received' or 'contact_created' for this user
        $triggeredWorkflows = 0;
        $packageSlug = $subscription->package->slug;

        $matchedMessageTriggers = collect();
        $contactTriggers = collect();

        if (in_array($packageSlug, ['basic', 'pro', 'business', 'smart-admission'])) {
            // Find message_received triggers
            $messageTriggers = AutomationTrigger::where('trigger_type', 'message_received')
                ->whereHas('automation', function ($q) use ($user) {
                    $q->where('user_id', $user->id)->where('status', 'active');
                })
                ->get();

            foreach ($messageTriggers as $trigger) {
                $automation = $trigger->automation;
                if (!$automation) {
                    continue;
                }

                // Check if the trigger node connects to any condition node
                $connections = $automation->connections()
                    ->where('source_node_id', $trigger->node_id)
                    ->get();

                if ($connections->isEmpty()) {
                    // Trigger with no outgoing connections doesn't match
                    continue;
                }

                $isConditional = false;
                $conditionMatches = false;

                foreach ($connections as $conn) {
                    $targetNode = $automation->nodes()
                        ->where('node_id', $conn->target_node_id)
                        ->first();

                    if ($targetNode) {
                        if ($targetNode->node_type === 'contains_text') {
                            $isConditional = true;
                            $keywordInput = $targetNode->configuration['keyword'] ?? '';
                            if (!empty($keywordInput)) {
                                $keywords = array_filter(array_map('trim', explode(',', $keywordInput)));
                                
                                // Limit keywords based on package
                                if ($packageSlug === 'basic') {
                                    $keywords = array_slice($keywords, 0, 1);
                                } elseif ($packageSlug === 'pro') {
                                    $keywords = array_slice($keywords, 0, 5);
                                }

                                foreach ($keywords as $kw) {
                                    if (!empty($kw) && str_contains(strtolower($text ?? ''), strtolower($kw))) {
                                        $conditionMatches = true;
                                        break;
                                    }
                                }
                            }
                        } elseif ($targetNode->node_type === 'equals') {
                            $isConditional = true;
                            $targetValue = $targetNode->configuration['value'] ?? '';
                            if (!empty($targetValue)) {
                                if (trim(strtolower($text ?? '')) === trim(strtolower($targetValue))) {
                                    $conditionMatches = true;
                                }
                            }
                        }
                    }
                }

                // If no condition nodes were connected, or if any condition matched
                if (!$isConditional || $conditionMatches) {
                    $matchedMessageTriggers->push($trigger);
                }
            }

            // Find contact_created triggers if the contact was recently created
            if ($contact->wasRecentlyCreated) {
                $contactTriggers = AutomationTrigger::where('trigger_type', 'contact_created')
                    ->whereHas('automation', function ($q) use ($user) {
                        $q->where('user_id', $user->id)->where('status', 'active');
                    })
                    ->get();
            }
        }

        $hasActiveWorkflow = ($matchedMessageTriggers->count() > 0 || $contactTriggers->count() > 0);

        // Dispatch AI Auto Reply if enabled AND no active automation workflow is triggered for this message
        $aiSetting = $user->aiSetting;
        Log::info('Webhook AI Auto Reply dispatch checks:', [
            'user_id' => $user->id,
            'ai_setting_exists' => !empty($aiSetting),
            'is_enabled' => $aiSetting?->is_enabled,
            'active_connection_id' => $aiSetting?->active_connection_id,
            'has_active_workflow' => $hasActiveWorkflow,
        ]);
        if ($aiSetting && $aiSetting->is_enabled && !$hasActiveWorkflow) {
            Log::info('Dispatching ProcessAIAutoReplyJob for message: ' . $message->id);
            \App\Jobs\ProcessAIAutoReplyJob::dispatch($message);
        }

        // Execute automation workflows if any
        if ($hasActiveWorkflow) {
            foreach ($matchedMessageTriggers as $trigger) {
                // Dispatch async job to execute the workflow
                ExecuteWorkflowJob::dispatch(
                    $trigger->automation,
                    'message_received',
                    [
                        'contact_id' => $contact->id,
                        'device_id' => $device->id,
                        'message_id' => $message->id,
                        'text' => $text ?? '',
                    ],
                    $trigger->node_id
                );
                $triggeredWorkflows++;
            }

            foreach ($contactTriggers as $trigger) {
                // Dispatch async job to execute the workflow
                ExecuteWorkflowJob::dispatch(
                    $trigger->automation,
                    'contact_created',
                    [
                        'contact_id' => $contact->id,
                        'device_id' => $device->id,
                        'message_id' => $message->id,
                        'text' => $text ?? '',
                    ],
                    $trigger->node_id
                );
                $triggeredWorkflows++;
            }
        }

        return response()->json([
            'success' => true,
            'triggered_workflows' => $triggeredWorkflows,
            'ai_triggered' => ($aiSetting && $aiSetting->is_enabled)
        ]);
    }
}
