<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Subscription;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Show the dashboard overview.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Debugging KB
        try {
            $debugUser = \App\Models\User::find(50) ?: $user;
            if ($debugUser) {
                $output = "=== DEBUG FOR USER " . $debugUser->id . " ===\n";
                $output .= "Name: " . $debugUser->name . "\n";
                $output .= "Can Access KB: " . ($debugUser->canAccessKnowledgeBase() ? 'YES' : 'NO') . "\n";
                
                $aiSetting = $debugUser->aiSetting;
                if ($aiSetting) {
                    $output .= "AI Setting Mode: " . ($aiSetting->knowledge_source ?? 'N/A') . "\n";
                    $output .= "AI Priority Mode: " . ($aiSetting->priority_mode ?? 'N/A') . "\n";
                }
                
                $kb = $debugUser->knowledgeBases()->first();
                if ($kb) {
                    $output .= "KB ID: " . $kb->id . "\n";
                    $output .= "KB Total Chunks: " . $kb->total_chunks . "\n";
                    $docs = $kb->documents()->get();
                    $output .= "KB Total Docs in DB: " . $docs->count() . "\n";
                    foreach ($docs as $doc) {
                        $output .= "  - Doc ID: " . $doc->id . " | File: " . $doc->file_name . " | Status: " . $doc->status . " | Chunks: " . $doc->chunk_count . " | Err: " . ($doc->error_message ?? 'None') . "\n";
                        $dbChunksCount = \App\Models\KnowledgeChunk::where('document_id', $doc->id)->count();
                        $output .= "    Actual chunks in database: " . $dbChunksCount . "\n";
                    }
                    
                    // Search test
                    $searchEngine = app(\App\Services\Knowledge\KnowledgeSearchEngine::class);
                    $results = $searchEngine->search('Pegadaian', $kb->id, 5);
                    $output .= "Search 'Pegadaian' results count: " . count($results['combined'] ?? []) . "\n";
                    foreach ($results['combined'] ?? [] as $r) {
                        $output .= "    * [Relevance: " . round($r['relevance'], 2) . "] Source: " . $r['source'] . " | Content: " . substr($r['content'], 0, 100) . "...\n";
                    }
                } else {
                    $output .= "No KB found.\n";
                }
                
                // Check jobs
                $pendingJobs = \Illuminate\Support\Facades\DB::table('jobs')->count();
                $output .= "Pending Jobs in DB: " . $pendingJobs . "\n";
                if ($pendingJobs > 0) {
                    foreach (\Illuminate\Support\Facades\DB::table('jobs')->take(5)->get() as $j) {
                        $output .= "    - ID: " . $j->id . " | Queue: " . $j->queue . " | Payload: " . substr($j->payload, 0, 80) . "...\n";
                    }
                }
                
                // Check failed jobs
                $failedJobs = \Illuminate\Support\Facades\DB::table('failed_jobs')->count();
                $output .= "Failed Jobs in DB: " . $failedJobs . "\n";
                if ($failedJobs > 0) {
                    foreach (\Illuminate\Support\Facades\DB::table('failed_jobs')->latest('failed_at')->take(5)->get() as $fj) {
                        $output .= "    - ID: " . $fj->id . " | Failed At: " . $fj->failed_at . " | Err: " . substr($fj->exception, 0, 150) . "...\n";
                    }
                }
                
                file_put_contents(public_path('debug_kb_result.txt'), $output);
            }
        } catch (\Exception $e) {
            file_put_contents(public_path('debug_kb_result.txt'), "ERROR in debug code: " . $e->getMessage() . "\n" . $e->getTraceAsString());
        }

        $subscription = $user->subscription()->with('package')->first();
        $activeSubscription = $user->activeSubscription();
        $whatsappCount = $user->devices()->where('status', 'connected')->count();

        // Data AI / Knowledge Base stats
        $knowledgeBase = $user->knowledgeBases()->first();
        
        $packageSlug = $activeSubscription?->package?->slug ?? 'default';
        $limitData = config("package_features.{$packageSlug}.data_ai_entries_max", 0);
        
        $limitStorageBytes = match ($packageSlug) {
            'basic' => 500 * 1024,
            'pro', 'pro-ai', 'smart-admission' => 200 * 1024 * 1024,
            'business', 'business-ai' => 999999 * 1024 * 1024 * 1024,
            default => 0,
        };
        
        $totalData = 0;
        $storageUsedBytes = 0;
        $lastUpdatedText = 'Belum ada data';

        if ($knowledgeBase) {
            $totalData = $knowledgeBase->sources()
                ->whereIn('type', ['data_ai', 'manual'])
                ->count();
            
            $sourcesContentLength = $knowledgeBase->sources()
                ->whereIn('type', ['data_ai', 'manual'])
                ->selectRaw('SUM(LENGTH(question) + LENGTH(answer)) as total_length')
                ->first()
                ->total_length ?? 0;
            
            $docsSize = $knowledgeBase->documents()->sum('file_size');
            $storageUsedBytes = ((int)$sourcesContentLength) + $docsSize;
            
            $lastUpdatedEntry = $knowledgeBase->sources()
                ->whereIn('type', ['data_ai', 'manual'])
                ->latest('updated_at')
                ->first();
            if ($lastUpdatedEntry) {
                $lastUpdatedText = 'Terakhir diperbarui ' . $lastUpdatedEntry->updated_at->diffForHumans();
            }
        }

        // Format storage usage
        if ($storageUsedBytes < 1024) {
            $storageUsedText = $storageUsedBytes . ' B';
        } elseif ($storageUsedBytes < 1024 * 1024) {
            $storageUsedText = round($storageUsedBytes / 1024, 1) . ' KB';
        } else {
            $storageUsedText = round($storageUsedBytes / (1024 * 1024), 1) . ' MB';
        }

        // Format storage limit
        if ($limitStorageBytes >= 999999 * 1024 * 1024 * 1024) {
            $limitStorageText = 'Unlimited';
        } elseif ($limitStorageBytes < 1024 * 1024) {
            $limitStorageText = round($limitStorageBytes / 1024, 0) . ' KB';
        } else {
            $limitStorageText = round($limitStorageBytes / (1024 * 1024), 0) . ' MB';
        }

        // Onboarding checklist calculations
        $hasWhatsapp = $whatsappCount > 0;
        $hasAiSetup = !empty($user->aiSetting?->active_connection_id);
        $hasBusinessData = $totalData > 0;
        $hasFollowUp = \App\Models\FollowUpCampaign::where('user_id', $user->id)->count() > 0;
        
        $hasTestMessage = \App\Models\AIUsageLog::where('user_id', $user->id)->count() > 0 ||
            \App\Models\Message::whereHas('contact', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })->count() > 0;

        $checklistTasks = [
            [
                'id'        => 'connect_whatsapp',
                'icon'      => 'smartphone',
                'title'     => 'Hubungkan WhatsApp',
                'desc'      => 'Hubungkan minimal 1 nomor WhatsApp Anda.',
                'completed' => $hasWhatsapp,
                'link'      => route('dashboard.devices.index'),
            ],
            [
                'id'        => 'setup_ai',
                'icon'      => 'cpu',
                'title'     => 'Setup AI Gateway',
                'desc'      => 'Konfigurasikan provider AI pilihan Anda.',
                'completed' => $hasAiSetup,
                'link'      => route('dashboard.ai-settings'),
            ],
            [
                'id'        => 'fill_business_data',
                'icon'      => 'database',
                'title'     => 'Isi Data Bisnis',
                'desc'      => 'Masukkan data bisnis agar AI memahami profil Anda.',
                'completed' => $hasBusinessData,
                'link'      => route('dashboard.knowledge-base'),
            ],
            [
                'id'        => 'create_follow_up',
                'icon'      => 'repeat',
                'title'     => 'Buat Campaign Follow Up',
                'desc'      => 'Buat campaign follow up otomatis pertama Anda.',
                'completed' => $hasFollowUp,
                'link'      => route('dashboard.follow-up.index'),
            ],
            [
                'id'        => 'send_test_message',
                'icon'      => 'send',
                'title'     => 'Kirim Pesan Percobaan',
                'desc'      => 'Kirim pesan uji coba menggunakan simulator chat.',
                'completed' => $hasTestMessage,
                'link'      => route('dashboard.ai-settings'),
            ],
        ];

        $completedCount = collect($checklistTasks)->where('completed', true)->count();
        $checklistProgress = round(($completedCount / count($checklistTasks)) * 100);

        $showChecklist = $user->onboarding_completed && ($completedCount < count($checklistTasks));

        $aiSetting = $user->aiSetting ?? \App\Models\AISetting::create([
            'user_id' => $user->id,
            'bot_name' => 'NexaBot Assistant',
            'language' => 'indonesian',
            'system_prompt' => 'You are a professional customer service assistant. Always answer politely and keep responses concise.',
            'temperature' => 0.7,
            'max_tokens' => 800,
            'response_length' => 'medium',
            'fallback_message' => 'Maaf, saat ini saya tidak dapat menjawab pertanyaan tersebut. Silakan hubungi admin.',
            'is_enabled' => false,
            'auto_reply_delay' => 0,
            'knowledge_source' => 'use_knowledge',
            'priority_mode' => 'balanced',
        ]);
        $connections = $user->aiConnections()->get()->keyBy('provider');
        $modelCatalog = \App\Services\AI\Providers\BYOKProviderManager::getModelCatalog();

        $pendingRecommendationsCount = \App\Models\Contact::where('user_id', $user->id)
            ->where('ai_recommendation_status', 'pending')
            ->count();

        $pendingRecommendationsGrouped = \App\Models\Contact::where('user_id', $user->id)
            ->where('ai_recommendation_status', 'pending')
            ->selectRaw('ai_recommended_status, count(*) as total')
            ->groupBy('ai_recommended_status')
            ->pluck('total', 'ai_recommended_status')
            ->toArray();

        return view('dashboard.index', compact(
            'user', 
            'subscription', 
            'activeSubscription', 
            'whatsappCount',
            'totalData',
            'limitData',
            'storageUsedText',
            'limitStorageText',
            'lastUpdatedText',
            'checklistTasks',
            'checklistProgress',
            'showChecklist',
            'aiSetting',
            'connections',
            'modelCatalog',
            'pendingRecommendationsCount',
            'pendingRecommendationsGrouped'
        ));
    }

    /**
     * Show the subscription page.
     */
    public function subscription(Request $request)
    {
        $user = $request->user();
        $subscription = $user->subscription()->with('package')->first();
        $packages = Package::whereIn('status', ['active', 'coming_soon'])->orderBy('price', 'asc')->get();

        $aiIncluded = false;
        $aiQuota = 'N/A';
        $aiRemaining = 'N/A';
        $aiUsage = 0;

        if ($subscription) {
            $slug = $subscription->package->slug;
            if (in_array($slug, ['pro-ai', 'business-ai'])) {
                $aiIncluded = true;
                $limit = ($slug === 'pro-ai') ? 10000000 : 33300000;
                $aiQuota = number_format($limit, 0, ',', '.') . ' Token';
                
                $startDate = $subscription->started_at ?? now()->startOfMonth();
                $tokensUsed = \App\Models\AIUsageLog::where('user_id', $user->id)
                    ->where('created_at', '>=', $startDate)
                    ->sum('total_tokens');
                
                $aiUsage = $tokensUsed;
                $remaining = max(0, $limit - $tokensUsed);
                $aiRemaining = number_format($remaining, 0, ',', '.') . ' Token';
            }
        }

        return view('dashboard.subscription', compact('user', 'subscription', 'packages', 'aiIncluded', 'aiQuota', 'aiRemaining', 'aiUsage'));
    }

    /**
     * WhatsApp Account placeholder.
     */
    public function whatsapp(Request $request)
    {
        return $this->renderPlaceholder(
            $request->user(),
            'WhatsApp Account Connection',
            'qr-code',
            'Kelola koneksi perangkat WhatsApp Anda ke sistem automasi NexaBot AI.'
        );
    }

    /**
     * AI Settings placeholder.
     */
    public function aiSettings(Request $request)
    {
        return $this->renderPlaceholder(
            $request->user(),
            'AI Agent Configuration',
            'settings-2',
            'Konfigurasikan model AI, prompt system, dan kepribadian chatbot agen WhatsApp Anda.'
        );
    }

    /**
     * Knowledge Base placeholder.
     */
    public function knowledgeBase(Request $request)
    {
        return $this->renderPlaceholder(
            $request->user(),
            'Knowledge Base AI',
            'database',
            'Unggah dokumen teks, PDF, atau tautan situs sebagai basis pengetahuan respon AI Anda.'
        );
    }

    /**
     * Broadcast placeholder.
     */
    public function broadcast(Request $request)
    {
        return $this->renderPlaceholder(
            $request->user(),
            'WhatsApp Broadcast Campaign',
            'send',
            'Kirim pesan siaran massal terjadwal ke daftar kontak WhatsApp Anda.'
        );
    }

    /**
     * Render the placeholder view with locks.
     */
    protected function renderPlaceholder($user, $title, $icon, $description)
    {
        $hasActiveSubscription = $user->hasActiveSubscription();
        return view('dashboard.feature_placeholder', compact(
            'user',
            'title',
            'icon',
            'description',
            'hasActiveSubscription'
        ));
    }

    public function activateSubscription(Request $request)
    {
        $request->validate([
            'package_id' => 'required|exists:packages,id',
        ]);

        $user = $request->user();
        $package = \App\Models\Package::findOrFail($request->package_id);

        // Expire any existing subscription for clean state
        if ($user->subscription) {
            $user->subscription->delete();
        }

        // Create new active subscription valid for 30 days
        Subscription::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'started_at' => now(),
            'expired_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        // Create transaction history
        $transaction = \App\Models\Transaction::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'invoice_number' => 'INV-' . strtoupper(str_replace('.', '', uniqid('', true))),
            'amount' => $package->price,
            'payment_method' => $package->price == 0 ? 'free_activation' : 'mock_payment',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // Trigger payment success event (which sends the email and creates the web notification)
        event(new \App\Events\PaymentSuccess($transaction));

        return redirect()->route('dashboard')
            ->with('success', $package->price == 0 
                ? 'Paket Free berhasil diaktifkan! Selamat menikmati NexaBot.' 
                : 'Paket berhasil diaktifkan! Anda sekarang memiliki akses penuh ke Dashboard.');
    }

    public function readAllNotifications(Request $request)
    {
        $user = $request->attributes->get('original_user') ?? $request->user();
        $user->notifications()->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('success', 'Semua notifikasi ditandai sebagai dibaca.');
    }

    /**
     * Poll active notifications for the user.
     */
    public function pollNotifications(Request $request)
    {
        $user = $request->attributes->get('original_user') ?? $request->user();
        if (!$user) {
            return response()->json(['unread_count' => 0, 'notifications' => []]);
        }

        $activeSub = $user->activeSubscription();
        $isExpiringSoon = false;
        $expiringDaysLeft = 0;
        if ($activeSub && $activeSub->expired_at) {
            $expiringDaysLeft = (int) ceil(now()->diffInHours($activeSub->expired_at, false) / 24);
            if ($expiringDaysLeft >= 0 && $expiringDaysLeft <= 3) {
                $isExpiringSoon = true;
            }
        }

        $unreadCount = $user->notifications()->whereNull('read_at')->count();
        if ($isExpiringSoon) {
            $unreadCount++;
        }

        $latestNotifications = $user->notifications()->latest()->take(5)->get();

        $notificationsData = $latestNotifications->map(function ($notif) {
            return [
                'id' => $notif->id,
                'title' => $notif->title,
                'message' => $notif->message,
                'is_read' => $notif->read_at !== null,
                'time_ago' => $notif->created_at->diffForHumans(),
                'url' => route('dashboard.notifications.go', $notif->id),
            ];
        });

        return response()->json([
            'unread_count' => $unreadCount,
            'is_expiring_soon' => $isExpiringSoon,
            'expiring_days_left' => $expiringDaysLeft,
            'package_name' => $activeSub ? ($activeSub->package->name ?? '') : '',
            'expired_date' => $activeSub && $activeSub->expired_at ? $activeSub->expired_at->format('d M Y') : '',
            'checkout_url' => $activeSub && $activeSub->package ? route('checkout', ['package' => $activeSub->package->slug]) : '#',
            'notifications' => $notificationsData,
        ]);
    }

    /**
     * Mark a single notification as read and redirect based on type.
     */
    public function goNotification(Request $request, \App\Models\Notification $notification)
    {
        $user = $request->attributes->get('original_user') ?? $request->user();
        if ($notification->user_id !== $user->id) {
            abort(403);
        }

        $notification->markAsRead();

        // Redirect lead transfer notifications to Live Monitor
        if (in_array($notification->type, ['lead_transfer_pending', 'lead_transfer_approved', 'lead_transfer_rejected'])) {
            return redirect()->route('dashboard.live-monitor');
        }

        // If it's a workflow/admin notification targeting a contact
        $data = $notification->data;
        $contactId = null;
        if (is_array($data)) {
            $contactId = $data['contact_id'] ?? null;
        } elseif (is_object($data)) {
            $contactId = $data->contact_id ?? null;
        }

        if ($notification->type === 'admin_notification' && $contactId) {
            $conversation = \App\Models\Conversation::where('contact_id', $contactId)
                ->where('user_id', $request->user()->id)
                ->first();

            if ($conversation) {
                return redirect()->route('dashboard.inbox.show', $conversation->id);
            }
        }

        return redirect()->route('dashboard.inbox');
    }

    /**
     * Initialize WhatsApp connection for onboarding.
     */
    public function initOnboardingWhatsapp(Request $request)
    {
        $user = $request->user();

        // Auto-activate Basic subscription if none is active to keep flow running
        if (!$user->hasActiveSubscription()) {
            $basicPackage = Package::where('slug', 'basic')->first();
            if ($basicPackage) {
                Subscription::create([
                    'user_id'    => $user->id,
                    'package_id' => $basicPackage->id,
                    'started_at' => now(),
                    'expired_at' => now()->addDays(30),
                    'status'     => 'active',
                ]);
            }
        }

        $device = $user->devices()->first();
        $evolutionService = app(\App\Services\EvolutionApiService::class);

        if (!$device) {
            $sessionSuffix = sprintf('%03d', $user->devices()->count() + 1);
            $sessionName   = "session_user_{$user->id}_{$sessionSuffix}_" . time();

            try {
                $evolutionService->createInstance($sessionName);

                $activeSub = $user->activeSubscription();
                $device = \App\Models\WhatsappDevice::create([
                    'user_id'         => $user->id,
                    'subscription_id' => $activeSub ? $activeSub->id : null,
                    'session_name'    => $sessionName,
                    'status'          => 'connecting',
                ]);

                // Give wa-engine a moment to spin up the session
                sleep(2);
            } catch (\Exception $e) {
                return response()->json(['error' => $e->getMessage()], 500);
            }
        }

        // Retry loop: poll wa-engine up to 6 times (every 1.5 s) until QR is ready
        $qrPayload = ['type' => 'pending', 'value' => ''];
        $maxAttempts = 6;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $qrPayload = $evolutionService->getQrPayload($device->session_name);

                // Connected already
                if ($qrPayload['type'] === 'connected') {
                    $device->update(['status' => 'connected', 'connected_at' => now(), 'last_seen' => now()]);
                    break;
                }

                // Real QR received
                if (!empty($qrPayload['value'])) {
                    break;
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning("QR attempt {$attempt} failed: " . $e->getMessage());
            }

            // Still pending — wait before next attempt (skip sleep on last attempt)
            if ($attempt < $maxAttempts) {
                usleep(1500000); // 1.5 seconds
            }
        }

        // If QR is still pending after all retries, tell the frontend to re-poll
        if (empty($qrPayload['value']) && $qrPayload['type'] !== 'connected') {
            return response()->json([
                'id'           => $device->id,
                'session_name' => $device->session_name,
                'status'       => 'connecting',
                'qrType'       => 'pending',
                'qrValue'      => null,
            ]);
        }

        return response()->json([
            'id'           => $device->id,
            'session_name' => $device->session_name,
            'status'       => $device->fresh()->status,
            'qrType'       => $qrPayload['type'],
            'qrValue'      => $qrPayload['value'],
        ]);
    }


    /**
     * Request a WhatsApp pairing code using a phone number (alternative to QR scan).
     */
    public function requestOnboardingPairingCode(Request $request)
    {
        $user   = $request->user();
        $phone  = preg_replace('/[^0-9]/', '', $request->input('phone', ''));

        if (strlen($phone) < 8) {
            return response()->json(['error' => 'Nomor WhatsApp tidak valid. Gunakan format internasional, contoh: 628123456789'], 422);
        }

        // Auto-activate Basic subscription if none exists
        if (!$user->hasActiveSubscription()) {
            $basicPackage = \App\Models\Package::where('slug', 'basic')->first();
            if ($basicPackage) {
                \App\Models\Subscription::create([
                    'user_id'    => $user->id,
                    'package_id' => $basicPackage->id,
                    'started_at' => now(),
                    'expired_at' => now()->addDays(30),
                    'status'     => 'active',
                ]);
            }
        }

        $evolutionService = app(\App\Services\EvolutionApiService::class);

        // Ensure a device/session exists
        $device = $user->devices()->first();
        if (!$device) {
            $sessionSuffix = sprintf('%03d', $user->devices()->count() + 1);
            $sessionName   = "session_user_{$user->id}_{$sessionSuffix}_" . time();
            try {
                $evolutionService->createInstance($sessionName);
                $activeSub = $user->activeSubscription();
                $device = \App\Models\WhatsappDevice::create([
                    'user_id'         => $user->id,
                    'subscription_id' => $activeSub ? $activeSub->id : null,
                    'session_name'    => $sessionName,
                    'status'          => 'connecting',
                ]);
                sleep(2);
            } catch (\Exception $e) {
                return response()->json(['error' => $e->getMessage()], 500);
            }
        }

        try {
            $code = $evolutionService->requestPairingCode($device->session_name, $phone);
            return response()->json([
                'id'   => $device->id,
                'code' => $code,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    /**
     * Check WhatsApp connection status for onboarding.
     */
    public function checkOnboardingWhatsappStatus(Request $request, $id)
    {
        $user = $request->user();
        $device = \App\Models\WhatsappDevice::where('user_id', $user->id)->findOrFail($id);

        $evolutionService = app(\App\Services\EvolutionApiService::class);
        $result = $evolutionService->checkConnection($device->session_name);

        if ($result['connected']) {
            $device->update([
                'phone_number' => $result['phone'] ?? null,
                'status' => 'connected',
                'profile_name' => $result['profile_name'] ?? 'WhatsApp User',
                'profile_picture' => $result['profile_picture'] ?? null,
                'connected_at' => now(),
                'last_seen' => now(),
            ]);
            return response()->json(['connected' => true, 'status' => 'connected']);
        }

        return response()->json(['connected' => false, 'status' => $device->status]);
    }

    /**
     * Save onboarding step data.
     */
    public function saveOnboardingStep(Request $request)
    {
        $user = $request->user();
        $step = $request->input('step');

        if ($step == 2) {
            $user->update([
                'business_type' => $request->input('business_type')
            ]);
        } elseif ($step == 3) {
            $goals = $request->input('business_goals', []);
            $user->update([
                'business_goal' => json_encode($goals)
            ]);
        } elseif ($step == 5) {
            $provider = $request->input('ai_provider');
            $apiKey = $request->input('ai_api_key');
            $customUrl = $request->input('custom_url');
            $model = $request->input('selected_model');

            $isCloud = in_array($provider, ['google', 'openrouter', 'openai', 'anthropic', 'groq', 'grok', 'deepseek'], true);
            $connection = $user->aiConnections()->where('provider', $provider)->first();

            // If no connection exists yet and user didn't fill required inputs, do not create one
            if (!$connection) {
                if ($isCloud && empty($apiKey)) {
                    return response()->json(['status' => 'success']);
                }
                if (in_array($provider, ['ollama', 'openai_compatible'], true) && empty($customUrl)) {
                    return response()->json(['status' => 'success']);
                }
                $connection = new \App\Models\UserAIConnection(['provider' => $provider]);
                $connection->user_id = $user->id;
            }

            if ($apiKey && $apiKey !== '••••••••••••••••') {
                $connection->api_key = $apiKey;
            }

            if ($customUrl) {
                $connection->custom_url = $customUrl;
            }

            $connection->base_url = match ($provider) {
                'google' => 'https://generativelanguage.googleapis.com',
                'openrouter' => 'https://openrouter.ai/api/v1',
                'openai' => 'https://api.openai.com/v1',
                'anthropic' => 'https://api.anthropic.com',
                'grok' => 'https://api.x.ai/v1',
                'groq' => 'https://api.groq.com/openai/v1',
                'deepseek' => 'https://api.deepseek.com',
                'ollama', 'openai_compatible' => $connection->custom_url ? rtrim($connection->custom_url, '/') : null,
                default => null,
            };

            if ($model) {
                $connection->selected_model = $model;
            } elseif (!$connection->exists) {
                $connection->selected_model = match ($provider) {
                    'google' => env('GEMINI_MODEL') ?: 'gemini-1.5-flash',
                    'openrouter' => 'google/gemini-2.5-flash',
                    'grok' => 'grok-beta',
                    'ollama' => 'llama3',
                    default => '',
                };
            }

            $connection->status = 'connected';
            $connection->save();

            $aiSetting = $user->aiSetting;
            if (!$aiSetting) {
                $aiSetting = \App\Models\AISetting::create([
                    'user_id' => $user->id,
                    'bot_name' => 'NexaBot Assistant',
                    'language' => 'indonesian',
                    'system_prompt' => 'You are a professional customer service assistant. Always answer politely and keep responses concise.',
                    'temperature' => 0.7,
                    'max_tokens' => 800,
                    'response_length' => 'medium',
                    'fallback_message' => 'Maaf, saya tidak dapat menjawab pertanyaan tersebut saat ini. Silakan coba lagi nanti atau hubungi admin.',
                    'is_enabled' => true,
                    'auto_reply_delay' => 0,
                    'knowledge_source' => 'use_knowledge',
                    'priority_mode' => 'balanced',
                ]);
            }
            $aiSetting->update([
                'active_connection_id' => $connection->id,
                'is_enabled' => true,
            ]);
        } elseif ($step == 6) {
            $nama     = trim($request->input('business_name', ''));
            $deskripsi = trim($request->input('business_description', ''));
            $jam      = $request->input('business_hours');
            $admin    = $request->input('business_admin_phone');
            $website  = $request->input('business_website');

            // Guard: only save if the required fields are actually filled.
            // This prevents "Isi Data Bisnis" from being auto-marked SELESAI
            // when the user clicks Next without typing anything.
            if (empty($nama) || empty($deskripsi)) {
                return response()->json(['status' => 'success']);
            }

            $kb = $user->knowledgeBases()->first() ?? $user->knowledgeBases()->create([
                'name'        => $user->name . "'s Data AI",
                'description' => 'Data AI - Informasi bisnis untuk AI',
                'status'      => 'active',
            ]);

            $content = "Nama Bisnis: {$nama}\nDeskripsi: {$deskripsi}\nJam Operasional: {$jam}\nNomor Admin: {$admin}\nWebsite: {$website}";

            $entry = $kb->sources()->where('category', 'Profil Bisnis')->first();

            $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
            $type = 'data_ai';
            if ($driver !== 'sqlite') {
                try {
                    $col = collect(\Illuminate\Support\Facades\DB::select("SHOW COLUMNS FROM `knowledge_sources` LIKE 'type'"));
                    $enumDef = $col->first()?->Type ?? '';
                    $type = str_contains($enumDef, 'data_ai') ? 'data_ai' : 'manual';
                } catch (\Exception) {
                    $type = 'manual';
                }
            } else {
                $type = 'manual';
            }

            if ($entry) {
                $entry->update([
                    'title'    => 'Informasi Profil Bisnis',
                    'question' => 'Informasi Profil Bisnis',
                    'answer'   => $content,
                ]);
            } else {
                $kb->sources()->create([
                    'type'     => $type,
                    'title'    => 'Informasi Profil Bisnis',
                    'question' => 'Informasi Profil Bisnis',
                    'answer'   => $content,
                    'category' => 'Profil Bisnis',
                    'status'   => 'active',
                ]);
            }
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Complete the onboarding wizard.
     */
    public function completeOnboarding(Request $request)
    {
        $user = $request->user();
        $user->update([
            'onboarding_completed'    => true,
            'onboarding_completed_at' => now(),
        ]);

        // AJAX / fetch call → return JSON
        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json(['status' => 'success', 'redirect' => route('dashboard')]);
        }

        // Regular form POST (Lewati Wizard button or Step 7 form) → redirect
        return redirect()->route('dashboard')
            ->with('success', '🎉 Selamat! Akun NexaBot Anda sudah siap. Mulai jelajahi fitur-fitur AI-nya!');
    }

    /**
     * Complete the dashboard tour.
     */
    public function completeTour(Request $request)
    {
        $user = $request->user();
        $user->update([
            'dashboard_tour_completed'    => true,
            'dashboard_tour_completed_at' => now(),
        ]);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json(['status' => 'success']);
        }

        return redirect()->route('dashboard');
    }

    /**
     * Reset onboarding and tour (used for testing / admin re-trigger).
     */
    public function resetOnboarding(Request $request)
    {
        $user = $request->user();
        
        // 1. Reset user onboarding states
        $user->update([
            'onboarding_completed'        => false,
            'onboarding_completed_at'     => null,
            'dashboard_tour_completed'    => false,
            'dashboard_tour_completed_at' => null,
            'checklist_completed'         => false,
            'checklist_completed_at'      => null,
            'business_type'               => null,
            'business_goal'               => null,
        ]);

        // 2. Clear all onboarding/checklist related resources to ensure a clean 0/5 state
        try {
            // Delete WhatsApp devices (locally)
            $user->devices()->delete();
            
            // Delete AI settings and connections
            $user->aiConnections()->delete();
            if ($user->aiSetting) {
                $user->aiSetting->delete();
            }

            // Delete knowledge base and sources
            $user->knowledgeBases()->each(function ($kb) {
                $kb->sources()->delete();
                $kb->delete();
            });

            // Delete follow up campaigns and logs
            $user->followUpCampaigns()->delete();
            
            // Delete AI usage logs and chat history
            $user->aiUsageLogs()->delete();
            $user->messages()->delete();
            $user->contacts()->delete();
        } catch (\Exception $e) {
            \Log::error('Error clearing user resources during onboarding reset: ' . $e->getMessage());
        }

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json(['status' => 'success', 'redirect' => route('dashboard')]);
        }

        return redirect()->route('dashboard')
            ->with('info', 'Onboarding telah di-reset. Semua data simulasi telah dibersihkan.');
    }

    /**
     * Show the activation checklist completion celebration page.
     */
    public function celebration(Request $request)
    {
        $user = $request->user();

        // Check completion tasks dynamically to avoid illegal entry
        $whatsappCount = $user->devices()->where('status', 'connected')->count();
        $knowledgeBase = $user->knowledgeBases()->first();
        $totalData = $knowledgeBase ? $knowledgeBase->sources()->whereIn('type', ['data_ai', 'manual'])->count() : 0;
        
        $hasWhatsapp = $whatsappCount > 0;
        $hasAiSetup = !empty($user->aiSetting?->active_connection_id);
        $hasBusinessData = $totalData > 0;
        $hasFollowUp = \App\Models\FollowUpCampaign::where('user_id', $user->id)->count() > 0;
        $hasTestMessage = \App\Models\AIUsageLog::where('user_id', $user->id)->count() > 0 ||
            \App\Models\Message::whereHas('contact', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })->count() > 0;

        $completedCount = ($hasWhatsapp ? 1 : 0) + ($hasAiSetup ? 1 : 0) + ($hasBusinessData ? 1 : 0) + ($hasFollowUp ? 1 : 0) + ($hasTestMessage ? 1 : 0);

        if ($completedCount < 5) {
            return redirect()->route('dashboard')->with('warning', 'Selesaikan seluruh langkah aktivasi terlebih dahulu.');
        }

        return view('dashboard.onboarding.celebration', compact('user'));
    }

    /**
     * Mark the checklist as fully acknowledged/completed.
     */
    public function completeChecklist(Request $request)
    {
        $user = $request->user();
        
        // Auto-run schema fallback if columns are missing
        if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'checklist_completed')) {
            try {
                \Illuminate\Support\Facades\Schema::table('users', function ($table) {
                    $table->boolean('checklist_completed')->default(false)->after('dashboard_tour_completed_at');
                    $table->timestamp('checklist_completed_at')->nullable()->after('checklist_completed');
                });
            } catch (\Exception $e) {
                \Log::error('Checklist columns migration fallback failed: ' . $e->getMessage());
            }
        }

        $user->update([
            'checklist_completed'    => true,
            'checklist_completed_at' => now(),
        ]);

        return redirect()->route('dashboard')->with('success', 'Selamat! Akun NexaBot Anda telah aktif sepenuhnya.');
    }

    /**
     * Clear system configuration and application cache.
     */
    public function debugClear()
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('config:clear');
            $config = \Illuminate\Support\Facades\Artisan::output();
            \Illuminate\Support\Facades\Artisan::call('cache:clear');
            $cache = \Illuminate\Support\Facades\Artisan::output();
            return response()->json([
                'status' => 'success',
                'config' => trim($config),
                'cache' => trim($cache)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Restart queues and clear circuit breakers.
     */
    public function debugRestartQueue()
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('gemini:clear-circuit-breakers');
            $outputCB = \Illuminate\Support\Facades\Artisan::output();
            \Illuminate\Support\Facades\Artisan::call('queue:restart');
            $outputQueue = \Illuminate\Support\Facades\Artisan::output();
            return response()->json([
                'status' => 'success',
                'output' => 'Queue restarted and circuit breakers cleared!',
                'details' => [
                    'cb' => $outputCB,
                    'queue' => $outputQueue
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get user's subscription and notification cache status.
     */
    public function debugSubStatus()
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Not authenticated. Please login first.']);
        }

        $activeSub = $user->subscription()->with('package')->first();
        $hasActive = $user->hasActiveSubscription();
        
        $daysLeft = null;
        $cacheKey = null;
        $cacheExists = null;

        if ($activeSub && $activeSub->expired_at) {
            $daysLeft = (int) ceil(now()->diffInHours($activeSub->expired_at, false) / 24);
            $cacheKey = "user_{$user->id}_sub_expired_sent_{$activeSub->id}";
            $cacheExists = \Illuminate\Support\Facades\Cache::has($cacheKey);
        }

        return response()->json([
            'user_id' => $user->id,
            'email' => $user->email,
            'has_active_subscription' => $hasActive,
            'subscription' => $activeSub ? [
                'id' => $activeSub->id,
                'status' => $activeSub->status,
                'expired_at' => $activeSub->expired_at ? $activeSub->expired_at->toDateTimeString() : null,
                'package' => $activeSub->package ? [
                    'name' => $activeSub->package->name,
                    'price' => $activeSub->package->price,
                ] : null,
            ] : null,
            'calculated_days_left' => $daysLeft,
            'cache_key' => $cacheKey,
            'cache_exists' => $cacheExists,
            'current_time' => now()->toDateTimeString(),
        ]);
    }
}
