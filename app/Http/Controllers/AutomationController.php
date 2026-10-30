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
use App\Services\IncomingMessagePreprocessor;
use App\Services\MessageService;
use App\Jobs\ExecuteWorkflowJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AutomationController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if (!$this->canAccessAutomation($user)) {
            return view('dashboard.feature_placeholder', [
                'user' => $user,
                'title' => 'Automation',
                'icon' => 'git-branch',
                'description' => 'Buat dan jalankan workflow otomasi untuk follow-up, lead management, dan integrasi bisnis.',
                'hasActiveSubscription' => false,
            ]);
        }

        $totalWorkflows = $user->automations()->count();
        $activeWorkflows = $user->automations()->where('status', 'active')->count();
        $inactiveWorkflows = $user->automations()->where('status', 'inactive')->count();

        $executionsQuery = AutomationExecution::whereIn('automation_id', $user->automations()->pluck('id'));

        $executedToday = (clone $executionsQuery)->whereDate('created_at', today())->count();
        $executedThisMonth = (clone $executionsQuery)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();
        $totalExecutions = (clone $executionsQuery)->count();
        $successfulExecutions = (clone $executionsQuery)->where('status', 'completed')->count();
        $failedExecutions = (clone $executionsQuery)->where('status', 'failed')->count();

        $successRate = $totalExecutions > 0
            ? round(($successfulExecutions / $totalExecutions) * 100, 1)
            : 100;

        $recentActivity = (clone $executionsQuery)->with('automation')->latest()->limit(10)->get();

        $workflows = $user->automations()->withCount('executions')->latest()->paginate(10);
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

    protected function canAccessAutomation($user): bool
    {
        $subscription = $user->activeSubscription();
        if (!$subscription)
            return false;
        $package = $subscription->package;
        return $package && in_array($package->slug, ['basic', 'pro', 'pro-ai', 'smart-admission', 'business', 'business-ai']);
    }

    public function create()
    {
        $user = Auth::user();
        if (!$this->canAccessAutomation($user)) {
            return redirect()->route('dashboard.automation.index');
        }
        return view('dashboard.automation.create');
    }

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

        if ($package && !in_array($package->slug, ['business', 'business-ai'])) {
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
        return redirect($redirectUrl)->with('success', 'Aturan otomatisasi berhasil dibuat! Silakan sesuaikan konfigurasinya.');
    }

    public function builder(Automation $automation)
    {
        $this->authorize('update', $automation);

        $user = Auth::user();
        $devices = $user->devices()->where('status', 'connected')->get();
        $tags = ContactTag::where('user_id', $user->id)->get();
        $mockSheets = $user->mockSheets()->get();

        $nodes = $automation->nodes()->get()->map(function ($node) {
            return [
                'id' => $node->node_id,
                'type' => $node->node_type,
                'configuration' => $node->configuration,
                'x' => $node->position_x,
                'y' => $node->position_y,
            ];
        });

        $connections = $automation->connections()->get()->map(function ($conn) {
            return [
                'sourceId' => $conn->source_node_id,
                'targetId' => $conn->target_node_id,
                'sourcePort' => $conn->source_port,
                'targetPort' => $conn->target_port,
            ];
        });

        return view('dashboard.automation.builder', compact('automation', 'devices', 'tags', 'mockSheets', 'nodes', 'connections'));
    }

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
            return response()->json(['success' => false, 'error' => 'Paket Basic dibatasi maksimal 3 Aksi (THEN) per Automation. Silakan upgrade ke paket Pro atau Business.'], 422);
        }
        if (in_array($slug, ['pro', 'pro-ai']) && $actionNodesCount > 5) {
            return response()->json(['success' => false, 'error' => 'Paket Pro dibatasi maksimal 5 Aksi (THEN) per Automation. Silakan upgrade ke paket Business.'], 422);
        }

        foreach ($validated['nodes'] as $n) {
            if (isset($n['type']) && $n['type'] === 'contains_text') {
                $keywordInput = $n['configuration']['keyword'] ?? '';
                $keywords = array_filter(array_map('trim', explode(',', $keywordInput)));
                if ($slug === 'basic' && count($keywords) > 1) {
                    return response()->json(['success' => false, 'error' => 'Paket Basic dibatasi maksimal 1 kata kunci. Silakan hapus tanda koma.'], 422);
                }
                if (in_array($slug, ['pro', 'pro-ai']) && count($keywords) > 5) {
                    return response()->json(['success' => false, 'error' => 'Paket Pro dibatasi maksimal 5 kata kunci (pisahkan dengan koma).'], 422);
                }
            }
        }

        try {
            DB::transaction(function () use ($automation, $validated) {
                $automation->nodes()->delete();
                $automation->connections()->delete();
                $automation->triggers()->delete();

                foreach ($validated['nodes'] as $n) {
                    $automation->nodes()->create([
                        'node_id' => $n['id'],
                        'node_type' => $n['type'],
                        'configuration' => $n['configuration'] ?? [],
                        'position_x' => doubleval($n['x'] ?? 0),
                        'position_y' => doubleval($n['y'] ?? 0),
                    ]);

                    $triggerTypes = ['message_received', 'contact_created', 'broadcast_completed', 'subscription_expiring', 'manual_trigger', 'webhook_trigger'];
                    if (in_array($n['type'], $triggerTypes)) {
                        $automation->triggers()->create([
                            'node_id' => $n['id'],
                            'trigger_type' => $n['type'],
                            'configuration' => $n['configuration'] ?? [],
                        ]);
                    }
                }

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

    public function toggleStatus(Automation $automation)
    {
        $this->authorize('update', $automation);

        $newStatus = $automation->status === 'active' ? 'inactive' : 'active';

        if ($newStatus === 'active' && $automation->triggers()->count() === 0) {
            return redirect()->back()->with('error', 'Workflow must contain at least one Trigger node before activation.');
        }

        $automation->update(['status' => $newStatus]);
        return redirect()->back()->with('success', 'Workflow ' . ($newStatus === 'active' ? 'activated!' : 'deactivated.'));
    }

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

        if (!in_array($slug, ['business', 'business-ai'])) {
            $existingCount = $user->automations()->count();
            if ($slug === 'basic' && $existingCount >= 1) {
                return redirect()->back()->with('error', 'Paket Basic dibatasi maksimal 1 Automation.');
            }
            if ($existingCount >= 10) {
                return redirect()->back()->with('error', 'Paket Pro dibatasi maksimal 10 Automation.');
            }
        }

        try {
            DB::transaction(function () use ($automation) {
                $newAutomation = $automation->replicate();
                $newAutomation->name = $automation->name . ' (Salinan)';
                $newAutomation->status = 'inactive';
                $newAutomation->save();

                foreach ($automation->nodes as $node) {
                    $newNode = $node->replicate();
                    $newNode->automation_id = $newAutomation->id;
                    $newNode->save();
                }
                foreach ($automation->connections as $conn) {
                    $newConn = $conn->replicate();
                    $newConn->automation_id = $newAutomation->id;
                    $newConn->save();
                }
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

    public function destroy(Automation $automation)
    {
        $this->authorize('delete', $automation);
        $automation->delete();
        return redirect()->route('dashboard.automation.index')->with('success', 'Workflow deleted.');
    }

    public function logs(Automation $automation)
    {
        $this->authorize('view', $automation);
        $executions = $automation->executions()->latest()->paginate(15);
        return view('dashboard.automation.logs', compact('automation', 'executions'));
    }

    public function executionDetails(AutomationExecution $execution)
    {
        $automation = $execution->automation;
        $this->authorize('view', $automation);
        $logs = $execution->logs()->orderBy('id', 'asc')->get();
        return view('dashboard.automation.execution_details', compact('automation', 'execution', 'logs'));
    }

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

    public function sheetsIndex()
    {
        $user = Auth::user();
        $sheets = $user->mockSheets()->latest()->paginate(10);
        return view('dashboard.automation.sheets.index', compact('sheets'));
    }

    public function sheetsShow(AutomationMockSheet $sheet)
    {
        if ($sheet->user_id !== Auth::id())
            abort(403);
        return view('dashboard.automation.sheets.show', compact('sheet'));
    }

    public function sheetsDestroy(AutomationMockSheet $sheet)
    {
        if ($sheet->user_id !== Auth::id())
            abort(403);
        $sheet->delete();
        return redirect()->route('dashboard.automation.sheets.index')->with('success', 'Data berhasil dihapus.');
    }

    public function sheetsAddRow(Request $request, AutomationMockSheet $sheet)
    {
        if ($sheet->user_id !== Auth::id())
            abort(403);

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

    public function sheetsUpdateRow(Request $request, AutomationMockSheet $sheet, $rowId)
    {
        if ($sheet->user_id !== Auth::id())
            abort(403);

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

    public function sheetsDeleteRow(AutomationMockSheet $sheet, $rowId)
    {
        if ($sheet->user_id !== Auth::id())
            abort(403);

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
            foreach ($filteredRows as $index => $row)
                $filteredRows[$index]['id'] = $index + 1;
            $sheet->update(['data' => $filteredRows]);
            return redirect()->back()->with('success', 'Data berhasil dihapus.');
        }
        return redirect()->back()->with('error', 'Data tidak ditemukan.');
    }

    public function sheetsBulkDelete(Request $request, AutomationMockSheet $sheet)
    {
        if ($sheet->user_id !== Auth::id())
            abort(403);

        $selectedIds = $request->input('ids', []);
        if (empty($selectedIds)) {
            return redirect()->back()->with('error', 'Pilih data yang ingin dihapus terlebih dahulu.');
        }

        $rows = $sheet->data ?? [];
        $filteredRows = [];
        foreach ($rows as $row) {
            if (isset($row['id']) && in_array($row['id'], $selectedIds))
                continue;
            $filteredRows[] = $row;
        }
        foreach ($filteredRows as $index => $row)
            $filteredRows[$index]['id'] = $index + 1;

        $sheet->update(['data' => $filteredRows]);
        return redirect()->back()->with('success', count($selectedIds) . ' data berhasil dihapus.');
    }

    public function sheetsExport(Request $request, AutomationMockSheet $sheet)
    {
        if ($sheet->user_id !== Auth::id())
            abort(403);

        $format = $request->query('format', 'csv');
        $rows = $sheet->data ?? [];
        if (empty($rows)) {
            return redirect()->back()->with('error', 'Tidak ada data untuk diexport.');
        }

        $headers = [];
        foreach ($rows as $row) {
            if (is_array($row))
                $headers = array_unique(array_merge($headers, array_keys($row)));
        }
        $headers = array_values(array_filter($headers, fn($h) => strtolower($h) !== 'id'));

        $otherHeaders = [];
        foreach ($headers as $h) {
            $lower = strtolower($h);
            if ($lower !== 'status' && $lower !== 'timestamp')
                $otherHeaders[] = $h;
        }
        $headers = array_merge(['status'], $otherHeaders, ['timestamp']);

        if ($format === 'csv') {
            $filename = str_replace(' ', '_', $sheet->name) . '_' . date('Ymd_His') . '.csv';
            $callback = function () use ($rows, $headers) {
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
            return response()->streamDownload($callback, $filename, ['Content-Type' => 'text/csv']);
        } elseif ($format === 'excel') {
            $filename = str_replace(' ', '_', $sheet->name) . '_' . date('Ymd_His') . '.xls';
            $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta http-equiv="Content-type" content="text/html;charset=utf-8" /></head><body><table border="1">';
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
        } elseif ($format === 'pdf') {
            return view('dashboard.automation.sheets.print', compact('sheet', 'rows', 'headers'));
        }

        return redirect()->back();
    }

    /**
     * Webhook Endpoint: receives WhatsApp incoming events from wa-engine.
     */
    public function handleWebhook(Request $request)
    {
        $sessionId = $this->firstFilledInput($request, [
            'sessionId',
            'session_id',
            'instance',
            'instanceName',
            'instance_name',
            'data.instance',
            'data.instanceName',
            'data.instance_name',
        ]);

        if (empty($sessionId)) {
            Log::warning('Webhook received without sessionId:', $request->all());
            return response()->json(['error' => 'Invalid parameters: missing sessionId'], 400);
        }

        // Per-contact request isolation: lock per contact & session to prevent concurrent race conditions
        $lockSender = !empty($senderPhone) ? preg_replace('/\D+/', '', $senderPhone) : 'general';
        $lockKey = "webhook_contact_lock_{$sessionId}_{$lockSender}";
        $lock = \Illuminate\Support\Facades\Cache::lock($lockKey, 5);

        try {
            // Block up to 5 seconds to acquire lock, but NEVER drop incoming messages if lock times out
            $lock->block(5);
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
            Log::warning("Webhook: Timeout waiting for contact lock on session {$sessionId} contact {$senderPhone}, proceeding with DB save anyway.");
        }

        try {
            Log::info('WhatsApp Webhook Received:', $request->all());

        // Skip status/stories (SW), group, and newsletter messages
        $remoteJid = $request->input('remoteJid')
            ?? $request->input('data.key.remoteJid')
            ?? $request->input('key.remoteJid')
            ?? $request->input('data.message.key.remoteJid')
            ?? $request->input('message.key.remoteJid')
            ?? $request->input('data.remoteJid');

        $participant = $request->input('participant')
            ?? $request->input('data.key.participant')
            ?? $request->input('key.participant')
            ?? $request->input('data.participant');

        $senderPhone = $this->firstFilledInput($request, [
            'senderPhone',
            'sender_phone',
            'from',
            'data.senderPhone',
            'data.sender_phone',
            'data.from',
            'data.key.participant',
            'key.participant',
        ]) ?? $remoteJid;

        $senderName = $this->firstFilledInput($request, [
            'senderName',
            'sender_name',
            'pushName',
            'push_name',
            'contactName',
            'contact_name',
            'data.senderName',
            'data.sender_name',
            'data.pushName',
            'data.push_name',
            'data.contactName',
            'data.contact_name',
        ]);

        $text = $this->firstFilledInput($request, [
            'text',
            'message',
            'messageText',
            'message_text',
            'data.text',
            'data.messageText',
            'data.message_text',
            'data.message.conversation',
            'data.message.extendedTextMessage.text',
            'data.message.imageMessage.caption',
            'data.message.videoMessage.caption',
            'message.conversation',
            'message.extendedTextMessage.text',
            'message.imageMessage.caption',
            'message.videoMessage.caption',
        ]) ?? '';

        $messageType = $this->firstFilledInput($request, [
            'messageType',
            'message_type',
            'type',
            'data.messageType',
            'data.message_type',
            'data.type',
        ]) ?? 'text';

        if (empty($sessionId) || empty($senderPhone)) {
            return response()->json(['error' => 'Invalid parameters'], 400);
        }

        // Handle message deletion/revocation (revoke event)
        $revokedMessageId = $request->input('revokedMessageId')
            ?? $request->input('revoked_message_id')
            ?? $request->input('data.message.protocolMessage.key.id')
            ?? $request->input('message.protocolMessage.key.id')
            ?? $request->input('payload.before.id')
            ?? $request->input('payload.after.id');

        $isRevoke = ($messageType === 'revoke' || $request->input('event') === 'message.revoked' || !empty($revokedMessageId));

        if ($isRevoke && !empty($revokedMessageId)) {
            Log::info("Webhook: processing message revocation/deletion", ['revokedMessageId' => $revokedMessageId]);
            $msg = Message::where('wa_message_id', $revokedMessageId)->first();
            if ($msg) {
                $conversation = $msg->conversation;

                // Soft-revoke: mark as revoked so UI can show 'Pesan ini telah dihapus'
                $msg->update([
                    'message_type' => 'revoke',
                    'message_text' => '',
                ]);

                if ($conversation) {
                    (new \App\Services\ConversationService())->updateAfterMessageDeletion($conversation);
                }

                Log::info("Webhook: message soft-revoked successfully", ['revokedMessageId' => $revokedMessageId]);
                return response()->json(['success' => true, 'action' => 'message_deleted']);
            } else {
                Log::info("Webhook: revoked message not found in DB", ['revokedMessageId' => $revokedMessageId]);
                return response()->json(['success' => true, 'action' => 'message_not_found']);
            }
        }

        if (
            $this->isGroupOrBroadcastJid($senderPhone) ||
            $this->isGroupOrBroadcastJid($remoteJid) ||
            $this->isGroupOrBroadcastJid($participant) ||
            $request->input('isGroup') === true ||
            $request->input('isGroup') === 'true' ||
            $request->boolean('isGroup') ||
            $request->input('data.isGroup') === true ||
            $request->input('data.isGroup') === 'true' ||
            $request->boolean('data.isGroup')
        ) {
            Log::info('Webhook: skipping status broadcast, group, or newsletter message', [
                'senderPhone' => $senderPhone,
                'remoteJid' => $remoteJid,
                'participant' => $participant,
                'isGroup' => $request->input('isGroup') ?? $request->input('data.isGroup')
            ]);
            return response()->json(['success' => true, 'skipped' => 'group_or_broadcast']);
        }

        // 1. Find or auto-create device
        $device = WhatsappDevice::where('session_name', $sessionId)->first();

        // Self-healing device metadata retrieval
        if ($device) {
            $incomingDevicePhone = $request->input('devicePhone')
                ?? $request->input('data.devicePhone')
                ?? $request->input('device_phone')
                ?? $request->input('data.device_phone')
                ?? $request->input('instancePhone')
                ?? $request->input('data.instancePhone');

            if (!empty($incomingDevicePhone)) {
                $incomingDevicePhoneClean = preg_replace('/\D+/', '', $incomingDevicePhone);
                $storedPhoneClean = preg_replace('/\D+/', '', $device->phone_number ?? '');

                if ($incomingDevicePhoneClean !== '' && $storedPhoneClean !== $incomingDevicePhoneClean) {
                    $device->phone_number = $incomingDevicePhoneClean;
                    $device->save();
                    Log::info('Self-healed device phone number from webhook request payload', [
                        'device_id' => $device->id,
                        'phone_number' => $incomingDevicePhoneClean,
                    ]);
                }
            }

            if (empty($device->phone_number)) {
                try {
                    $evolutionService = app(\App\Services\EvolutionApiService::class);
                    $result = $evolutionService->checkConnection($device->session_name);
                    if (!empty($result['connected']) && !empty($result['phone'])) {
                        $device->phone_number = preg_replace('/\D+/', '', $result['phone']);
                        $device->save();
                        Log::info('Self-healed device phone number from Evolution API checkConnection', [
                            'device_id' => $device->id,
                            'phone_number' => $device->phone_number,
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::warning('Self-healing failed to retrieve device phone number from Evolution API: ' . $e->getMessage());
                }
            }
        }

        // FIX #2: fromMe check lebih ketat — hanya skip jika benar-benar outgoing
        $fromMe = $request->boolean('fromMe')
            || $request->boolean('isFromMe')
            || $request->boolean('from_me')
            || $request->boolean('is_from_me')
            || $request->input('key.fromMe') === true
            || $request->input('key.fromMe') === 'true'
            || $request->input('data.key.fromMe') === true
            || $request->input('data.key.fromMe') === 'true'
            || $request->input('data.message.key.fromMe') === true
            || $request->input('data.message.key.fromMe') === 'true'
            || $request->input('message.key.fromMe') === true
            || $request->input('message.key.fromMe') === 'true'
            || $request->input('data.fromMe') === true
            || $request->input('data.fromMe') === 'true'
            || $request->input('data.message.fromMe') === true
            || $request->input('data.message.fromMe') === 'true';

        Log::info('Webhook fromMe check details', [
            'fromMe_final' => $fromMe,
            'fromMe_param' => $request->input('fromMe'),
            'data_key_fromMe' => $request->input('data.key.fromMe'),
            'key_fromMe' => $request->input('key.fromMe'),
            'senderPhone' => $senderPhone,
            'devicePhone' => $device ? $device->phone_number : null,
        ]);


        // Pengaman tambahan: Jika nomor pengirim adalah nomor bot/perangkat itu sendiri
        if ($device && !empty($device->phone_number) && !empty($senderPhone)) {
            $normalizedSender = ltrim(preg_replace('/\D+/', '', $senderPhone), '0');
            $normalizedDevice = ltrim(preg_replace('/\D+/', '', $device->phone_number), '0');
            if (strlen($normalizedSender) >= 8 && strlen($normalizedDevice) >= 8 && $normalizedSender === $normalizedDevice) {
                $fromMe = true;
            }
        }

        // Outgoing messages sent from the connected WhatsApp app must still be stored
        // so the dashboard stays in sync with human CS replies.

        if (!$device) {
            if (preg_match('/^session_user_(\d+)_\d+_/', $sessionId, $matches)) {
                $possibleUser = \App\Models\User::find($matches[1]);
                if ($possibleUser) {
                    $subscription = $possibleUser->activeSubscription();

                    // Fetch device phone number from Evolution API if not in request
                    $phone = $request->input('devicePhone');
                    if (empty($phone)) {
                        try {
                            $evolutionService = app(\App\Services\EvolutionApiService::class);
                            $result = $evolutionService->checkConnection($sessionId);
                            if (!empty($result['connected']) && !empty($result['phone'])) {
                                $phone = $result['phone'];
                            }
                        } catch (\Exception $e) {
                            Log::warning('Failed to fetch device phone number from Evolution API during auto-creation: ' . $e->getMessage());
                        }
                    }

                    $device = WhatsappDevice::create([
                        'user_id' => $possibleUser->id,
                        'subscription_id' => $subscription?->id,
                        'session_name' => $sessionId,
                        'status' => 'connected',
                        'connected_at' => now(),
                        'last_seen' => now(),
                        'phone_number' => $phone ?? null,
                    ]);

                    Log::warning('WhatsApp Device auto-created from webhook session', [
                        'session' => $sessionId,
                        'user_id' => $possibleUser->id
                    ]);
                }
            }
        }

        if (!$device) {
            Log::warning("WhatsApp Device not found for session: {$sessionId}");
            return response()->json(['error' => 'Device not found'], 404);
        }

        // 2. Verify owner & subscription
        $user = $device->user;
        if (!$user) {
            return response()->json(['error' => 'Owner user not found'], 404);
        }

        $subscription = $user->activeSubscription();
        if (!$subscription) {
            Log::warning("User {$user->id} does not have an active subscription.");
            return response()->json(['error' => 'Feature locked. Active subscription required.'], 403);
        }

        // 3. Find or create contact
        $contactJid = $senderPhone;
        if ($fromMe) {
            $contactJid = $this->resolveOutgoingContactJid($request, $senderPhone, $device);

            if (empty($contactJid)) {
                Log::warning('Webhook: outgoing message skipped because recipient contact could not be resolved', [
                    'sessionId' => $sessionId,
                    'senderPhone' => $senderPhone,
                    'remoteJid' => $remoteJid,
                ]);

                return response()->json(['success' => true, 'skipped' => 'outgoing_recipient_not_found']);
            }
        }

        $whatsappLid = $request->input('whatsappLid');
        $senderPhoneClean = explode('@', $contactJid)[0];

        if (empty($whatsappLid) && str_ends_with($contactJid, '@lid')) {
            $whatsappLid = explode('@', $contactJid)[0];
        }

        $contact = null;

        if (!empty($whatsappLid)) {
            $contact = Contact::where('user_id', $user->id)
                ->where(function ($query) use ($whatsappLid) {
                    $query->where('whatsapp_lid', $whatsappLid)
                        ->orWhere('phone_number', $whatsappLid)
                        ->orWhere('phone_number', $whatsappLid . '@lid');
                })
                ->first();
        }

        if (!$contact) {
            $contact = Contact::where('user_id', $user->id)
                ->where(function ($query) use ($senderPhoneClean) {
                    $query->where('phone_number', $senderPhoneClean)
                        ->orWhere('phone_number', $senderPhoneClean . '@lid');
                })
                ->first();
        }

        if ($contact) {
            $updates = [];

            if (!empty($whatsappLid) && $contact->whatsapp_lid !== $whatsappLid) {
                $updates['whatsapp_lid'] = $whatsappLid;
            }

            if (!empty($whatsappLid) && $contact->phone_number === $whatsappLid && $senderPhoneClean !== $whatsappLid) {
                $updates['phone_number'] = $senderPhoneClean;
                Log::info("Webhook: Healed contact phone number from LID {$whatsappLid} to real phone number {$senderPhoneClean}");
            }

            if (empty($contact->device_id) || $contact->device_id !== $device->id) {
                $updates['device_id'] = $device->id;
            }

            if (!empty($updates)) {
                $contact->update($updates);
            }
        } else {
            $contact = Contact::create([
                'user_id' => $user->id,
                'device_id' => $device->id,
                'phone_number' => $senderPhoneClean,
                'whatsapp_lid' => $whatsappLid,
                'name' => $senderName,
                'status' => 'active',
                'total_messages' => 0
            ]);
        }

        // 4. Idempotency check & save message
        $messageService = new MessageService();
        $messageId = $this->firstFilledInput($request, [
            'messageId',
            'message_id',
            'id',
            'key.id',
            'data.key.id',
            'message.key.id',
            'data.message.key.id',
            'data.id',
            'data.messageId',
            'data.message_id',
        ]);

        $message = null;
        $existing = null;
        if ($messageId) {
            $expectedDirection = $fromMe ? 'outbound' : 'inbound';
            $existing = Message::where('wa_message_id', $messageId)
                ->where('direction', $expectedDirection)
                ->first();

            if ($existing) {
                $isExistingPlaceholder = empty(trim($existing->message_text)) || 
                    str_contains(strtolower($existing->message_text), 'menunggu pesan ini') || 
                    str_contains(strtolower($existing->message_text), 'waiting for this message');
                
                $isNewPlaceholder = empty(trim($text)) || 
                    str_contains(strtolower($text), 'menunggu pesan ini') || 
                    str_contains(strtolower($text), 'waiting for this message');

                if ($isExistingPlaceholder && !$isNewPlaceholder && !empty(trim($text))) {
                    Log::info('Webhook: updating previously encrypted/placeholder message content', ['messageId' => $messageId]);
                    $existing->update([
                        'message_text' => $text,
                        'message_type' => $messageType,
                    ]);
                    $message = $existing;
                } elseif (trim($existing->message_text) === trim($text)) {
                    Log::info('Webhook: duplicate messageId skipped', ['messageId' => $messageId, 'text' => substr($text, 0, 30)]);
                    return response()->json(['success' => true, 'skipped' => 'duplicate']);
                }
            }
        }

        // Extract attachments early to check if message is empty
        $attachmentPayloads = $this->extractWebhookAttachments($request);

        // Skip empty text messages with no attachments (usually system notifications, reaction updates, revoke messages)
        if ($messageType === 'text' && empty(trim($text)) && empty($attachmentPayloads)) {
            Log::info('Webhook: skipping empty text message without attachments (system notification/reaction/revoke)', compact('sessionId', 'senderPhone'));
            return response()->json(['success' => true, 'skipped' => 'empty_text_or_system']);
        }

        if (!$message) {
            $message = $messageService->receiveMessage(
                $device,
                $contact,
                $text,
                $messageType,
                $messageId,
                $fromMe ? 'outbound' : 'inbound'
            );
        }


        // 4a. Extract attachments (already done above)

        if (!empty($attachmentPayloads) && (!$existing || !$existing->attachments()->exists())) {
            Log::info('Webhook: incoming attachments detected', [
                'message_id' => $message->id,
                'attachment_count' => count($attachmentPayloads),
            ]);

            $firstAttachment = $attachmentPayloads[0];
            $fileUrlForMessage = $firstAttachment['file_url'] ?? null;
            if (!empty($fileUrlForMessage) && !str_starts_with($fileUrlForMessage, 'data:')) {
                $messageUpdates = array_filter([
                    'message_type' => $messageType,
                    'file_url' => $fileUrlForMessage,
                    'file_name' => $firstAttachment['file_name'] ?? null,
                    'file_mime' => $firstAttachment['mime_type'] ?? null,
                    'file_size' => isset($firstAttachment['file_size']) ? intval($firstAttachment['file_size']) : null,
                    'thumbnail_url' => $firstAttachment['thumbnail_url'] ?? null,
                ]);
                if (!empty($messageUpdates)) {
                    $message->update($messageUpdates);
                    $message->refresh(); // FIX #3: refresh agar file_url tersedia untuk OCR
                }
            }

            foreach ($attachmentPayloads as $attachmentPayload) {
                $fileUrl = $attachmentPayload['file_url'] ?? null;
                if (empty($fileUrl) || str_starts_with($fileUrl, 'data:')) {
                    continue;
                }
                $messageService->attachFile(
                    $message,
                    $this->normalizeAttachmentType($attachmentPayload['attachment_type'] ?? $attachmentPayload['type'] ?? $messageType),
                    $attachmentPayload['file_name'] ?? basename(parse_url($fileUrl, PHP_URL_PATH) ?: 'attachment'),
                    $attachmentPayload['mime_type'] ?? 'application/octet-stream',
                    intval($attachmentPayload['file_size'] ?? 0),
                    $fileUrl,
                    $attachmentPayload['thumbnail_url'] ?? null,
                    $attachmentPayload['metadata'] ?? null
                );
            }
        }

        // 4b. Semua media visual diperlakukan sebagai placeholder teks saja.
        $preprocessor = app(IncomingMessagePreprocessor::class);
        $hasVisualMedia = $preprocessor->isVisualMedia($messageType, $attachmentPayloads, $message);
        $hasAudioMedia = $preprocessor->isAudioMedia($messageType, $attachmentPayloads, $message);
        $hasDocumentMedia = $preprocessor->isDocumentMedia($messageType, $attachmentPayloads, $message);
        if ($hasVisualMedia) {
            $text = $preprocessor->preprocess($text, $messageType, $attachmentPayloads, $message);
            Log::info('Webhook: visual media treated as placeholder text only', [
                'message_id' => $message->id,
                'message_type' => $messageType,
                'attachment_count' => count($attachmentPayloads),
            ]);

            $safeText = mb_substr(strip_tags($text), 0, 10000);
            $message->update(['message_text' => $safeText]);
        } elseif ($hasAudioMedia) {
            $text = $preprocessor->preprocess($text, $messageType, $attachmentPayloads, $message);
            Log::info('Webhook: audio media treated as placeholder text only', [
                'message_id' => $message->id,
                'message_type' => $messageType,
                'attachment_count' => count($attachmentPayloads),
            ]);

            $safeText = mb_substr(strip_tags($text), 0, 10000);
            $message->update(['message_text' => $safeText]);
        } elseif ($hasDocumentMedia) {
            $text = $preprocessor->preprocess($text, $messageType, $attachmentPayloads, $message);
            Log::info('Webhook: document media treated as placeholder text only', [
                'message_id' => $message->id,
                'message_type' => $messageType,
                'attachment_count' => count($attachmentPayloads),
            ]);

            $safeText = mb_substr(strip_tags($text), 0, 10000);
            $message->update(['message_text' => $safeText]);
        }

        // Ensure conversation's last_message reflects the final message text after attachments/text processing
        $finalConversation = $message->conversation;
        if ($finalConversation) {
            $finalConversation->update([
                'last_message' => $message->message_text ?? '',
                'last_message_at' => $message->created_at,
            ]);
        }

        $devicePhoneClean = preg_replace('/\D/', '', $device->phone_number ?? '');
        $senderPhoneClean = preg_replace('/\D/', '', $senderPhone ?? '');
        $contactPhoneClean = preg_replace('/\D/', '', $contact->phone_number ?? '');

        $isSelfChat = (!empty($devicePhoneClean) && ($senderPhoneClean === $devicePhoneClean || $contactPhoneClean === $devicePhoneClean));

        if ($fromMe && !$isSelfChat) {
            Log::info('Webhook: outgoing human message saved to inbox', [
                'message_id' => $message->id,
                'contact_id' => $contact->id,
                'contact_jid' => $contactJid,
            ]);

            return response()->json([
                'success' => true,
                'saved' => true,
                'direction' => 'outbound',
            ]);
        }



        // 4.5 Resume wait_reply
        $waitReplyKey = "automation_wait_reply_{$contact->id}_{$device->id}";
        if (\Illuminate\Support\Facades\Cache::has($waitReplyKey)) {
            $cached = \Illuminate\Support\Facades\Cache::pull($waitReplyKey);
            $automation = Automation::find($cached['automation_id']);
            if ($automation && $automation->status === 'active') {
                $nextConn = $automation->connections()
                    ->where('source_node_id', $cached['node_id'])
                    ->where('source_port', 'output')
                    ->first();

                if ($nextConn) {
                    ExecuteWorkflowJob::dispatch(
                        $automation,
                        'message_received',
                        ['contact_id' => $contact->id, 'device_id' => $device->id, 'message_id' => $message->id, 'text' => $text],
                        $nextConn->target_node_id,
                        $cached['execution_id']
                    );
                    return response()->json(['success' => true, 'triggered_workflows' => 1, 'resumed_wait_reply' => true]);
                }
            }
        }

        // 5. Cek matching triggers
        $triggeredWorkflows = 0;
        $packageSlug = $subscription->package->slug;
        $matchedMessageTriggers = collect();
        $contactTriggers = collect();

        if (in_array($packageSlug, ['basic', 'pro', 'pro-ai', 'business', 'business-ai', 'smart-admission'])) {
            $messageTriggers = AutomationTrigger::where('trigger_type', 'message_received')
                ->whereHas('automation', fn($q) => $q->where('user_id', $user->id)->where('status', 'active'))
                ->with('automation')
                ->get()
                ->filter(function ($trigger) use ($device) {
                    $triggerDeviceId = $trigger->configuration['device_id'] ?? null;
                    if ($triggerDeviceId) {
                        $deviceExists = \App\Models\WhatsappDevice::where('id', $triggerDeviceId)->exists();
                        if ($deviceExists && (int) $triggerDeviceId !== (int) $device->id) {
                            return false;
                        }
                    }
                    return true;
                });

            Log::info('Webhook: checking triggers', [
                'user_id' => $user->id,
                'trigger_count' => $messageTriggers->count(),
                'text' => substr($text, 0, 100),
                'message_type' => $messageType,
            ]);

            foreach ($messageTriggers as $trigger) {
                $automation = $trigger->automation;
                if (!$automation)
                    continue;

                // Check if this automation is already running for this contact
                $inProgressKey = "workflow_in_progress_{$automation->id}_{$contact->id}";
                if (\Illuminate\Support\Facades\Cache::has($inProgressKey)) {
                    Log::info("Webhook: Skipping trigger because automation is already in progress for contact", [
                        'automation_id' => $automation->id,
                        'contact_id' => $contact->id,
                    ]);
                    continue;
                }

                $connections = $automation->connections()->where('source_node_id', $trigger->node_id)->get();

                // FIX #6: trigger tanpa koneksi lanjutan tetap di-push (bukan skip)
                if ($connections->isEmpty()) {
                    $matchedMessageTriggers->push($trigger);
                    continue;
                }

                $isConditional = false;
                $conditionMatches = false;

                foreach ($connections as $conn) {
                    $targetNode = $automation->nodes()->where('node_id', $conn->target_node_id)->first();
                    if (!$targetNode)
                        continue;

                    if ($targetNode->node_type === 'contains_text') {
                        $isConditional = true;
                        $keywordInput = $targetNode->configuration['keyword'] ?? '';
                        if (!empty($keywordInput)) {
                            $keywords = array_filter(array_map('trim', explode(',', $keywordInput)));
                            if ($packageSlug === 'basic')
                                $keywords = array_slice($keywords, 0, 1);
                            elseif (in_array($packageSlug, ['pro', 'pro-ai']))
                                $keywords = array_slice($keywords, 0, 5);

                            foreach ($keywords as $kw) {
                                if (!empty($kw) && str_contains(strtolower($text), strtolower($kw))) {
                                    $conditionMatches = true;
                                    break;
                                }
                            }
                        }
                    } elseif ($targetNode->node_type === 'equals') {
                        $isConditional = true;
                        $targetValue = $targetNode->configuration['value'] ?? '';
                        if (!empty($targetValue) && trim(strtolower($text)) === trim(strtolower($targetValue))) {
                            $conditionMatches = true;
                        }
                    }
                }

                if (!$isConditional || $conditionMatches) {
                    $matchedMessageTriggers->push($trigger);
                }
            }

            if ($contact->wasRecentlyCreated) {
                $contactTriggers = AutomationTrigger::where('trigger_type', 'contact_created')
                    ->whereHas('automation', fn($q) => $q->where('user_id', $user->id)->where('status', 'active'))
                    ->with('automation')
                    ->get()
                    ->filter(function ($trigger) use ($device, $contact) {
                        $triggerDeviceId = $trigger->configuration['device_id'] ?? null;
                        if ($triggerDeviceId) {
                            $deviceExists = \App\Models\WhatsappDevice::where('id', $triggerDeviceId)->exists();
                            if ($deviceExists && (int) $triggerDeviceId !== (int) $device->id) {
                                    return false;
                            }
                        }

                        // Check if this automation is already running for this contact
                        $inProgressKey = "workflow_in_progress_{$trigger->automation_id}_{$contact->id}";
                        if (\Illuminate\Support\Facades\Cache::has($inProgressKey)) {
                            return false;
                        }

                        return true;
                    });
            }
        }

        $hasActiveWorkflow = ($matchedMessageTriggers->count() > 0 || $contactTriggers->count() > 0);

        $workflowWillReply = false;
        if ($hasActiveWorkflow) {
            foreach ($matchedMessageTriggers as $mTrigger) {
                $auto = $mTrigger->automation;
                if ($auto) {
                    $hasReplyNode = $auto->nodes()
                        ->whereIn('node_type', ['send_message', 'generate_ai_reply'])
                        ->exists();
                    if ($hasReplyNode) {
                        $workflowWillReply = true;
                        break;
                    }
                }
            }
        }

        $aiSetting = $user->aiSetting;

        $isImageMessage = in_array($messageType, ['image', 'image_message', 'imageMessage', 'photo', 'picture', 'picture_message'])
            || str_starts_with(strtolower((string) ($message->file_mime ?? '')), 'image/')
            || (!empty($message->file_url) && preg_match('/\.(png|jpe?g|gif|webp|bmp)(\?.*)?$/i', (string) $message->file_url))
            || collect($attachmentPayloads)->contains(function ($attachment) {
                $mime = strtolower((string) ($attachment['mime_type'] ?? ''));
                $fileUrl = (string) ($attachment['file_url'] ?? '');

                return str_starts_with($mime, 'image/')
                    || preg_match('/\.(png|jpe?g|gif|webp|bmp)(\?.*)?$/i', $fileUrl);
            });

        Log::info('Webhook dispatch checks:', [
            'user_id' => $user->id,
            'message_type' => $messageType,
            'text' => substr($text, 0, 100),
            'has_active_workflow' => $hasActiveWorkflow,
            'workflow_will_reply' => $workflowWillReply,
            'matched_triggers' => $matchedMessageTriggers->count(),
            'ai_enabled' => $aiSetting?->is_enabled,
            'ai_setting_exists' => !is_null($aiSetting),
        ]);

        // 6. Dispatch AI reply jika tidak ada workflow yang membalas pesan
        $activeBroadcastExists = false;
        if ($device) {
            $activeBroadcastExists = \App\Models\Broadcast::where('device_id', $device->id)
                ->whereIn('status', ['queued', 'sending'])
                ->exists();
        }

        if ($aiSetting && $aiSetting->is_enabled) {
            $isLocalAI = in_array(($aiSetting->ai_engine ?? 'byok'), ['nexabot_ai_server', 'ai_nexa', 'ai_server_saya', 'ai_9router'], true) || 
                         ($aiSetting->activeConnection && $aiSetting->activeConnection->provider === 'openai_compatible');

            if ($activeBroadcastExists) {
                Log::info('Webhook: AI auto reply SKIPPED — active broadcast is running on this device', [
                    'device_id' => $device->id,
                    'message_id' => $message->id,
                ]);
            } elseif ($hasActiveWorkflow && $workflowWillReply) {
                Log::info('Webhook: AI auto reply SKIPPED — matched active workflow will send reply', [
                    'message_id' => $message->id,
                ]);
            } else {
                Log::info('Webhook: dispatching AI auto reply', [
                    'message_id' => $message->id,
                    'message_type' => $messageType,
                    'image_message' => $isImageMessage,
                ]);
                \App\Jobs\ProcessAIAutoReplyJob::dispatch($message);

                // Dispatch CRM Analysis AFTER AI Auto Reply to ensure zero delay on WhatsApp replies
                try {
                    $packageSlug = $subscription?->package?->slug ?? 'basic';
                    $enabled = config("package_features.{$packageSlug}.ai_lead_assistant_enabled", false);
                    if ($enabled) {
                        $leadSetting = $user->getAiLeadAssistantSetting();
                        if ($leadSetting && $leadSetting->enabled) {
                            if ($contact->wasRecentlyCreated && !$contact->lead_status_id) {
                                $firstStatus = \App\Models\LeadStatus::where('user_id', $user->id)
                                    ->orderBy('sort_order', 'asc')
                                    ->first();
                                if (!$firstStatus) {
                                    \App\Models\LeadStatus::initializeDefaultPipeline($user->id);
                                    $firstStatus = \App\Models\LeadStatus::where('user_id', $user->id)
                                        ->orderBy('sort_order', 'asc')
                                        ->first();
                                }
                                if ($firstStatus) {
                                    $contact->update([
                                        'lead_status_id' => $firstStatus->id,
                                        'lead_status' => $firstStatus->name,
                                    ]);
                                }
                            }
                            $message->refresh();
                            \App\Jobs\AnalyzeLeadMessageJob::dispatch($contact, $message, $leadSetting);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('AI Lead Assistant Webhook Integration Error: ' . $e->getMessage());
                }
            }
        } elseif (!$aiSetting || !$aiSetting->is_enabled) {
            Log::warning('Webhook: AI auto reply SKIPPED — ai_setting not configured or disabled', [
                'user_id' => $user->id,
                'ai_setting_exists' => !is_null($aiSetting),
            ]);
        }

        // 7. Execute matched workflows
        if ($hasActiveWorkflow) {
            foreach ($matchedMessageTriggers as $trigger) {
                ExecuteWorkflowJob::dispatch(
                    $trigger->automation,
                    'message_received',
                    ['contact_id' => $contact->id, 'device_id' => $device->id, 'message_id' => $message->id, 'text' => $text],
                    $trigger->node_id
                );
                $triggeredWorkflows++;
            }

            foreach ($contactTriggers as $trigger) {
                ExecuteWorkflowJob::dispatch(
                    $trigger->automation,
                    'contact_created',
                    ['contact_id' => $contact->id, 'device_id' => $device->id, 'message_id' => $message->id, 'text' => $text],
                    $trigger->node_id
                );
                $triggeredWorkflows++;
            }
        }

        return response()->json([
            'success' => true,
            'triggered_workflows' => $triggeredWorkflows,
            'ai_triggered' => ($aiSetting && $aiSetting->is_enabled),
            // FIX #8: tambah debug info di response untuk memudahkan troubleshoot
            'debug' => [
                'text_received' => substr($text, 0, 80),
                'message_type' => $messageType,
                'has_active_workflow' => $hasActiveWorkflow,
                'ai_enabled' => (bool) $aiSetting?->is_enabled,
            ],
        ]);
        } finally {
            $lock->release();
        }
    }

    private function extractWebhookAttachments(Request $request): array
    {
        $attachments = [];

        $payloads = $request->input('attachments')
            ?? $request->input('media')
            ?? $request->input('files')
            ?? $request->input('attachments_payload')
            ?? $request->input('media_payload');

        if (!empty($payloads) && is_array($payloads)) {
            foreach ($payloads as $payload) {
                if (is_array($payload) || is_object($payload)) {
                    $attachments[] = $this->normalizeAttachmentPayload((array) $payload);
                }
            }
        } else {
            $singleFileUrl = $request->input('mediaUrl')
                ?? $request->input('fileUrl')
                ?? $request->input('media_url')
                ?? $request->input('file_url')
                ?? $request->input('image_url')
                ?? $request->input('url')
                ?? $request->input('downloadUrl')
                ?? $request->input('download_url');

            if (!empty($singleFileUrl)) {
                $attachments[] = $this->normalizeAttachmentPayload([
                    'file_url' => $singleFileUrl,
                    'file_name' => $request->input('fileName') ?? $request->input('file_name') ?? $request->input('filename'),
                    'mime_type' => $request->input('mimeType') ?? $request->input('mime_type') ?? $request->input('mimetype'),
                    'file_size' => $request->input('fileSize') ?? $request->input('file_size') ?? $request->input('size'),
                    'thumbnail_url' => $request->input('thumbnailUrl') ?? $request->input('thumbnail_url'),
                    'attachment_type' => $request->input('type') ?? $request->input('messageType') ?? $request->input('message_type') ?? $request->input('media_type') ?? $request->input('attachment_type'),
                    'metadata' => $request->input('metadata'),
                ]);
            }
        }

        // FIX UTAMA: filter lolos jika ada file_url (URL publik) ATAU _base64_data (gambar base64)
        return array_values(array_filter($attachments, function ($attachment) {
            return !empty($attachment['file_url']) || !empty($attachment['_base64_data']);
        }));
    }

    private function resolveOutgoingContactJid(Request $request, ?string $senderPhone, WhatsappDevice $device): ?string
    {
        $candidates = [
            $request->input('remoteJid'),
            $request->input('data.key.remoteJid'),
            $request->input('key.remoteJid'),
            $request->input('data.message.key.remoteJid'),
            $request->input('message.key.remoteJid'),
            $request->input('data.remoteJid'),
            $request->input('recipientPhone'),
            $request->input('recipient_phone'),
            $request->input('data.recipientPhone'),
            $request->input('data.recipient_phone'),
            $request->input('to'),
            $request->input('data.to'),
            $request->input('chatId'),
            $request->input('data.chatId'),
            $senderPhone,
        ];

        $devicePhone = preg_replace('/\D+/', '', (string) $device->phone_number);

        foreach ($candidates as $candidate) {
            if (empty($candidate) || !is_string($candidate)) {
                continue;
            }

            if ($this->isGroupOrBroadcastJid($candidate)) {
                continue;
            }

            $cleanCandidate = preg_replace('/\D+/', '', $candidate);
            if ($cleanCandidate === '') {
                continue;
            }
            return $candidate;
        }

        return $senderPhone;
    }

    private function firstFilledInput(Request $request, array $keys): mixed
    {
        foreach ($keys as $key) {
            $value = $request->input($key);

            if (is_string($value)) {
                $value = trim($value);
            }

            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function saveBase64File(string $base64Data): ?string
    {
        try {
            // Match anything before ';base64,' lazily to support mime type parameters (like ; codecs=opus)
            if (preg_match('/^data:(.*?);base64,(.*)$/s', $base64Data, $matches)) {
                $mimeType = trim($matches[1]);
                $data = base64_decode(trim($matches[2]));
 
                // Map base mime type to extension
                $extension = 'bin';
                if (preg_match('/^([a-zA-Z0-9\-]+\/[a-zA-Z0-9\-]+)/', $mimeType, $mimeMatches)) {
                    $baseMime = strtolower($mimeMatches[1]);
                    $extension = match ($baseMime) {
                        'image/jpeg', 'image/jpg' => 'jpg',
                        'image/png' => 'png',
                        'image/gif' => 'gif',
                        'image/webp' => 'webp',
                        'application/pdf' => 'pdf',
                        'audio/mpeg', 'audio/mp3' => 'mp3',
                        'audio/ogg' => 'ogg',
                        'audio/wav' => 'wav',
                        'audio/webm' => 'webm',
                        'audio/amr' => 'amr',
                        'audio/mp4' => 'm4a',
                        'video/mp4' => 'mp4',
                        default => 'bin'
                    };
                }
 
                $fileName = 'incoming_' . \Illuminate\Support\Str::uuid() . '.' . $extension;
                $path = 'incoming_attachments/' . $fileName;
 
                /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
                $disk = \Illuminate\Support\Facades\Storage::disk('public');
                $disk->put($path, $data);
 
                $publicUrl = $disk->url($path);
                return str_starts_with($publicUrl, 'http') ? $publicUrl : url($publicUrl);
            }
        } catch (\Exception $e) {
            Log::error('Failed to save base64 attachment: ' . $e->getMessage());
        }
        return null;
    }

    private function normalizeAttachmentPayload(array $payload): array
    {
        $clean = [];
        $rawUrl = $payload['file_url'] ?? $payload['fileUrl'] ?? $payload['media_url'] ?? $payload['mediaUrl']
            ?? $payload['image_url'] ?? $payload['imageUrl'] ?? $payload['url']
            ?? $payload['downloadUrl'] ?? $payload['download_url'] ?? null;

        $clean['_base64_data'] = null;
        if (!empty($rawUrl) && str_starts_with($rawUrl, 'data:')) {
            $clean['_base64_data'] = $rawUrl;
            $publicUrl = $this->saveBase64File($rawUrl);
            $clean['file_url'] = $publicUrl;
        } else {
            $clean['file_url'] = $rawUrl;
        }

        $clean['file_name'] = $payload['file_name'] ?? $payload['fileName'] ?? $payload['name'] ?? $payload['filename'] ?? null;
        $clean['mime_type'] = $payload['mime_type'] ?? $payload['mimeType'] ?? $payload['mimetype'] ?? $payload['mime'] ?? $payload['file_mime'] ?? null;
        $clean['file_size'] = $payload['file_size'] ?? $payload['fileSize'] ?? $payload['size'] ?? null;
        $clean['thumbnail_url'] = $payload['thumbnail_url'] ?? $payload['thumbnailUrl'] ?? $payload['thumbnail'] ?? null;
        $clean['attachment_type'] = $payload['attachment_type'] ?? $payload['attachmentType'] ?? $payload['type']
            ?? $payload['messageType'] ?? $payload['message_type'] ?? $payload['media_type'] ?? null;
        $clean['metadata'] = $payload['metadata'] ?? null;

        if (empty($clean['mime_type']) && !empty($rawUrl) && str_starts_with($rawUrl, 'data:')) {
            if (preg_match('/^data:([^;]+);/', $rawUrl, $m)) {
                $clean['mime_type'] = $m[1];
            }
        }
        if (empty($clean['file_size']) && !empty($rawUrl) && str_starts_with($rawUrl, 'data:')) {
            if (preg_match('/^data:[^;]+;base64,(.*)$/', $rawUrl, $m)) {
                $clean['file_size'] = strlen(base64_decode($m[1]));
            }
        }

        return $clean;
    }

    private function normalizeAttachmentType(?string $type): string
    {
        $type = strtolower(trim((string) $type));

        if (in_array($type, ['image', 'image_message', 'photo', 'picture', 'picture_message']))
            return 'image';
        if (in_array($type, ['document', 'file', 'pdf', 'doc', 'docx', 'xlsx', 'ppt']))
            return 'document';
        if (in_array($type, ['audio', 'voice', 'mp3', 'wav', 'ogg', 'ptt', 'audiomessage', 'audio_message']))
            return 'audio';
        if (in_array($type, ['video', 'mp4', 'mov', 'avi']))
            return 'video';

        return 'file';
    }

    private function isGroupOrBroadcastJid(?string $jid): bool
    {
        if (empty($jid)) {
            return false;
        }
        $jid = strtolower(trim($jid));
        return str_contains($jid, '@g.us') ||
            str_contains($jid, 'g.us') ||
            str_contains($jid, '@newsletter') ||
            str_contains($jid, 'newsletter') ||
            str_contains($jid, '@broadcast') ||
            str_contains($jid, 'broadcast') ||
            str_contains($jid, 'status') ||
            str_contains($jid, '-') ||
            (str_starts_with($jid, '1203') && strlen($jid) >= 15);
    }

    private function containsGroupOrBroadcastJid(array $data): bool
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                if ($this->containsGroupOrBroadcastJid($value)) {
                    return true;
                }
            } elseif (is_string($value)) {
                $valLower = strtolower(trim($value));
                if (
                    str_contains($valLower, '@g.us') ||
                    str_contains($valLower, '@newsletter') ||
                    str_contains($valLower, '@broadcast') ||
                    $valLower === 'status@broadcast' ||
                    (str_contains($valLower, '-') && str_contains($valLower, '@')) ||
                    (str_starts_with($valLower, '1203') && strlen($valLower) >= 15)
                ) {
                    return true;
                }
            }
        }
        return false;
    }
}
