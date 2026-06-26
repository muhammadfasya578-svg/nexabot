<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\WhatsappDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LiveMonitorController extends Controller
{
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
        return view('dashboard.live-monitor.index', compact('user', 'devices', 'useDemoData', 'pipelines'));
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
                           str_contains($item['phone_number'], $search);
                });
            }

            if (!empty($statusFilter)) {
                $filtered = $filtered->filter(function ($item) use ($statusFilter) {
                    return $item['status'] === $statusFilter;
                });
            }

            if (!empty($deviceIdFilter)) {
                // Just for mockup, filter if it matches device_name or matches something
            }

            if (!empty($dateFilter)) {
                // Today filter
            }

            if (!empty($leadStatusIdFilter)) {
                $filtered = $filtered->filter(function ($item) use ($leadStatusIdFilter) {
                    return (int)$item['lead_status_id'] === (int)$leadStatusIdFilter;
                });
            }

            return $filtered->values()->all();
        } else {
            // Fetch real DB conversations
            $query = Conversation::with(['contact.leadStatus', 'device', 'latestMessage'])->where('user_id', $userId);

            // Filters
            if (!empty($search)) {
                $query->whereHas('contact', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('phone_number', 'like', "%{$search}%");
                });
            }

            if (!empty($deviceIdFilter)) {
                $query->where('device_id', $deviceIdFilter);
            }

            if (!empty($dateFilter)) {
                $query->whereDate('last_message_at', $dateFilter);
            }

            if (!empty($leadStatusIdFilter)) {
                $query->whereHas('contact', function ($q) use ($leadStatusIdFilter) {
                    $q->where('lead_status_id', $leadStatusIdFilter);
                });
            }

            $conversations = $query->orderBy('last_message_at', 'desc')->get();

            $now = now();
            $result = [];

            foreach ($conversations as $c) {
                $contactName = $c->contact ? $c->contact->name : 'Unknown Customer';
                $phone = $c->contact ? $c->contact->phone_number : 'Unknown';
                
                // Determine Status & Agent
                $status = 'Selesai';
                $agent = 'None';
                
                $hasActiveFollowUp = \App\Models\FollowUpCustomer::where('contact_id', $c->contact_id)
                    ->whereIn('status', ['pending', 'running', 'active', 'waiting', 'scheduled'])
                    ->exists();

                $lastMsg = $c->latestMessage;
                if ($lastMsg) {
                    if ($lastMsg->direction === 'inbound') {
                        $status = 'Menunggu Balasan';
                        $agent = 'None';
                    } elseif ($lastMsg->direction === 'outbound') {
                        if ($lastMsg->ai_reply) {
                            $status = 'AI Menangani';
                            $agent = 'AI Assistant';
                        } else {
                            $status = 'Selesai';
                            $agent = 'Human Agent';
                        }
                    }
                }

                if ($c->last_message_at && $c->last_message_at->diffInMinutes($now) <= 3) {
                    $status = 'Sedang Chat';
                }

                if ($hasActiveFollowUp) {
                    $status = 'Follow Up Aktif';
                }

                // If filter status is set and doesn't match, skip
                if (!empty($statusFilter) && $status !== $statusFilter) {
                    continue;
                }

                $pipelineName = $c->contact && $c->contact->leadStatus ? $c->contact->leadStatus->name : null;
                $pipelineColor = $c->contact && $c->contact->leadStatus ? $c->contact->leadStatus->color : '#cbd5e1';

                $result[] = [
                    'id' => $c->id,
                    'customer_name' => $contactName,
                    'phone_number' => $phone,
                    'status' => $status,
                    'last_active_raw' => $c->last_message_at ? $c->last_message_at->toIso8601String() : $c->updated_at->toIso8601String(),
                    'last_active_human' => $c->last_message_at ? $c->last_message_at->diffForHumans() : $c->updated_at->diffForHumans(),
                    'agent' => $agent,
                    'device_name' => $c->device ? ($c->device->phone_number ?? $c->device->session_name) : 'Unknown Device',
                    'pipeline_name' => $pipelineName,
                    'pipeline_color' => $pipelineColor,
                ];
            }

            return $result;
        }
    }
}
