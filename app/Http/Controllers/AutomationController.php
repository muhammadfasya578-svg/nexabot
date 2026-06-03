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
        
        // Load statistics
        $totalWorkflows = $user->automations()->count();
        $activeWorkflows = $user->automations()->where('status', 'active')->count();
        
        $executionsQuery = AutomationExecution::whereIn('automation_id', $user->automations()->pluck('id'));
        
        $executedToday = (clone $executionsQuery)
            ->whereDate('created_at', today())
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

        return view('dashboard.automation.index', compact(
            'user',
            'totalWorkflows',
            'activeWorkflows',
            'executedToday',
            'successRate',
            'failedExecutions',
            'recentActivity',
            'workflows',
            'mockSheetsCount'
        ));
    }

    /**
     * Check if user can access automation features (Business plan only).
     */
    protected function canAccessAutomation($user): bool
    {
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return false;
        }

        $package = $subscription->package;

        return $package && $package->slug === 'business';
    }

    /**
     * Show creation form.
     */
    public function create()
    {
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
        
        $automation = $user->automations()->create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'status' => 'inactive',
        ]);

        return redirect()->route('dashboard.automation.builder', $automation->id)
            ->with('success', 'Workflow created! Customize your automation canvas.');
    }

    /**
     * Display visual workflow builder canvas.
     */
    public function builder(Automation $automation)
    {
        $this->authorize('update', $automation);

        $user = Auth::user();
        $devices = $user->devices()->where('status', 'connected')->get();
        $tags = $user->contacts()->join('contact_tag', 'contacts.id', '=', 'contact_tag.contact_id')
            ->join('contact_tags', 'contact_tag.contact_tag_id', '=', 'contact_tags.id')
            ->select('contact_tags.id', 'contact_tags.name')
            ->distinct()
            ->get();
        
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

        try {
            DB::transaction(function () use ($automation) {
                $newAutomation = $automation->replicate();
                $newAutomation->name = $automation->name . ' (Copy)';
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
        return redirect()->route('dashboard.automation.sheets.index')->with('success', 'Mock spreadsheet deleted.');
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

        // Dispatch AI Auto Reply if enabled
        $aiSetting = $user->aiSetting;
        Log::info('Webhook AI Auto Reply dispatch checks:', [
            'user_id' => $user->id,
            'ai_setting_exists' => !empty($aiSetting),
            'is_enabled' => $aiSetting?->is_enabled,
            'active_connection_id' => $aiSetting?->active_connection_id,
        ]);
        if ($aiSetting && $aiSetting->is_enabled) {
            Log::info('Dispatching ProcessAIAutoReplyJob for message: ' . $message->id);
            \App\Jobs\ProcessAIAutoReplyJob::dispatch($message);
        }

        // 5. Look for any active trigger nodes matching 'message_received' for this user (Business plan only)
        $triggeredWorkflows = 0;
        if ($subscription->package->slug === 'business') {
            $matchingTriggers = AutomationTrigger::where('trigger_type', 'message_received')
                ->whereHas('automation', function ($q) use ($user) {
                    $q->where('user_id', $user->id)->where('status', 'active');
                })
                ->get();

            foreach ($matchingTriggers as $trigger) {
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
            }
            $triggeredWorkflows = count($matchingTriggers);
        }

        return response()->json([
            'success' => true,
            'triggered_workflows' => $triggeredWorkflows,
            'ai_triggered' => ($aiSetting && $aiSetting->is_enabled)
        ]);
    }
}
