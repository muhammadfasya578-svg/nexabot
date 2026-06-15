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
        return view('dashboard.live-monitor.index', compact('user', 'devices', 'useDemoData'));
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

        if ($useDemoData) {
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
                    'device_name' => 'NexaBot Office'
                ],
                [
                    'id' => 102,
                    'customer_name' => 'Rina Kartika',
                    'phone_number' => '+6285678901234',
                    'status' => 'Follow Up Aktif',
                    'last_active_raw' => now()->subMinutes(2)->toIso8601String(),
                    'last_active_human' => '2 menit lalu',
                    'agent' => 'None',
                    'device_name' => 'NexaBot Office'
                ],
                [
                    'id' => 103,
                    'customer_name' => 'Ahmad Fauzi',
                    'phone_number' => '+628991234567',
                    'status' => 'Menunggu Balasan',
                    'last_active_raw' => now()->subSeconds(45)->toIso8601String(),
                    'last_active_human' => '45 detik lalu',
                    'agent' => 'None',
                    'device_name' => 'Customer CS 1'
                ],
                [
                    'id' => 104,
                    'customer_name' => 'Siti Aminah',
                    'phone_number' => '+628111222333',
                    'status' => 'AI Menangani',
                    'last_active_raw' => now()->subMinutes(5)->toIso8601String(),
                    'last_active_human' => '5 menit lalu',
                    'agent' => 'AI Assistant',
                    'device_name' => 'Customer CS 1'
                ],
                [
                    'id' => 105,
                    'customer_name' => 'Joko Widodo',
                    'phone_number' => '+628777666555',
                    'status' => 'Selesai',
                    'last_active_raw' => now()->subHours(1)->toIso8601String(),
                    'last_active_human' => '1 jam lalu',
                    'agent' => 'Human Agent',
                    'device_name' => 'NexaBot Office'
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

            return $filtered->values()->all();
        } else {
            // Fetch real DB conversations
            $query = Conversation::with(['contact', 'device', 'messages' => function ($q) {
                $q->latest()->limit(1);
            }])->where('user_id', $userId);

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
                    ->whereIn('status', ['pending', 'running', 'active'])
                    ->exists();

                $lastMsg = $c->messages->first();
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

                $result[] = [
                    'id' => $c->id,
                    'customer_name' => $contactName,
                    'phone_number' => $phone,
                    'status' => $status,
                    'last_active_raw' => $c->last_message_at ? $c->last_message_at->toIso8601String() : $c->updated_at->toIso8601String(),
                    'last_active_human' => $c->last_message_at ? $c->last_message_at->diffForHumans() : $c->updated_at->diffForHumans(),
                    'agent' => $agent,
                    'device_name' => $c->device ? ($c->device->phone_number ?? $c->device->session_name) : 'Unknown Device'
                ];
            }

            return $result;
        }
    }
}
