<?php

namespace App\Services\AI;

use App\Models\User;
use App\Models\Contact;
use App\Models\FollowUpCampaign;
use App\Models\Message;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\BYOKProviderManager;
use App\Services\Knowledge\KnowledgeSearchEngine;
use Illuminate\Support\Facades\Log;

class FollowUpEngine
{
    protected GeminiProvider $defaultProvider;

    public function __construct()
    {
        $this->defaultProvider = new GeminiProvider();
    }

    /**
     * Generate the follow-up message text
     */
    public function generateFollowUpMessage(
        User $user,
        Contact $contact,
        FollowUpCampaign $campaign,
        int $followUpCount,
        array $previousMessages = []
    ): string {
        $aiSetting = $user->aiSetting;
        $botName = $aiSetting->bot_name ?? 'NexaBot AI';
        $subscription = $user->activeSubscription();
        $packageSlug = $subscription?->package?->slug ?? 'default';
        
        // Base system prompt from AI settings
        $basePrompt = $aiSetting->system_prompt ?? "Anda adalah asisten virtual WA Customer Service.";

        // Data AI / Knowledge Base Context (only if allowed by package tier)
        $knowledgeContext = "";
        if ($user->canAccessKnowledgeBase() && ($aiSetting->knowledge_source ?? 'use_knowledge') === 'use_knowledge') {
            $knowledgeBase = $user->knowledgeBases()->first();
            if ($knowledgeBase) {
                try {
                    $searchEngine = app(KnowledgeSearchEngine::class);
                    // Search knowledge based on campaign instructions
                    $searchResults = $searchEngine->search($campaign->ai_instruction, $knowledgeBase->id, 5);
                    $combinedResults = $searchResults['combined'] ?? [];
                    if (!empty($combinedResults)) {
                        $knowledgeContext = "Informasi Tambahan Bisnis (Data AI):\n";
                        foreach ($combinedResults as $idx => $chunk) {
                            $knowledgeContext .= "[" . ($idx + 1) . "] Content: " . $chunk['content'] . "\n";
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('FollowUpEngine Knowledge Search failed: ' . $e->getMessage());
                }
            }
        }

        // Customer Info
        $customerName = $contact->name ?? 'Pelanggan';
        $customerPhone = $contact->phone_number;

        // Build prompt system instructions
        $systemPrompt = "Nama Bot Anda: {$botName}\n\n";
        $systemPrompt .= "Instruksi Sistem Umum Anda:\n{$basePrompt}\n\n";
        
        if (!empty($knowledgeContext)) {
            $systemPrompt .= "{$knowledgeContext}\n\n";
        }

        $systemPrompt .= "--- INSTRUKSI DETAIL FOLLOW UP ---\n";
        $systemPrompt .= "Tujuan Campaign Follow Up: {$campaign->ai_instruction}\n";
        $systemPrompt .= "Ini adalah pesan follow-up ke-{$followUpCount} dari maksimal {$campaign->max_follow_up}.\n";

        // Adaptive AI (Smart Follow Up) context
        $adaptiveEnabled = config("package_features.{$packageSlug}.follow_up_adaptive_ai", false);
        if ($campaign->adaptive_ai && $adaptiveEnabled) {
            $systemPrompt .= "\nCRITICAL DIRECTIVE (AI Follow Up Adaptif):\n";
            $systemPrompt .= "Anda HARUS membaca dan menganalisis riwayat percakapan terakhir dengan pelanggan ini. Sesuaikan pesan follow up agar sangat relevan dengan konteks obrolan terakhir mereka.\n";
            $systemPrompt .= "- Jika pelanggan bertanya tentang harga/diskon, fokuskan follow up pada penawaran, harga, atau promo khusus penjualan.\n";
            $systemPrompt .= "- Jika pelanggan bertanya tentang PPDB/pendaftaran, fokuskan follow up pada informasi pendaftaran, berkas, atau bantuan pengisian formulir.\n";
            $systemPrompt .= "- Jika pelanggan menanyakan produk spesifik, sebutkan produk tersebut dan berikan info relevan atau tawarkan bantuan tambahan terkait produk tersebut.\n";
            $systemPrompt .= "Buat pesan yang mengalir natural seolah-olah Anda mengingat obrolan terakhir mereka.\n\n";
        }
        
        if (!empty($previousMessages)) {
            $systemPrompt .= "Pesan follow-up yang sudah Anda kirim sebelumnya (JANGAN diulangi/buat variasi baru):\n";
            foreach ($previousMessages as $idx => $prevMsg) {
                $systemPrompt .= "- Follow up #" . ($idx + 1) . ": {$prevMsg}\n";
            }
            $systemPrompt .= "\n";
        }

        $systemPrompt .= "--- DATA PELANGGAN ---\n";
        $systemPrompt .= "Nama Pelanggan: {$customerName}\n";
        $systemPrompt .= "Nomor WA Pelanggan: {$customerPhone}\n\n";

        $systemPrompt .= "--- PETUNJUK FORMAT OUTPUT ---\n";
        $systemPrompt .= "1. Tulis pesan follow up yang natural, personal, dan persuasif sesuai tujuan campaign.\n";
        $systemPrompt .= "2. Jangan terlalu memaksa (soft-selling).\n";
        $systemPrompt .= "3. Gunakan sapaan yang sopan (Kak/Bapak/Ibu/sesuai konteks).\n";
        $systemPrompt .= "4. JANGAN menyertakan label seperti 'Follow up #', 'Bot:', atau teks pembuka seperti 'Ini pesan follow up:'.\n";
        $systemPrompt .= "5. Tulis HANYA isi pesan WhatsApp yang siap dikirim langsung.\n";

        // Enforce plan limits on prompt instruction
        if ($packageSlug === 'basic') {
            $systemPrompt .= "6. Batasan Penting: Tulis pesan yang sangat singkat dan padat (maksimal 300 karakter).\n";
        }

        // Language consistency
        if ($aiSetting->language && $aiSetting->language !== 'custom') {
            $langName = match ($aiSetting->language) {
                'indonesian' => 'Indonesian',
                'english' => 'English',
                'malay' => 'Malay',
                default => null
            };
            if ($langName) {
                $systemPrompt .= "\nCRITICAL DIRECTIVE: You MUST write the response in {$langName}. Do not use any other language under any circumstances.";
            }
        }

        // Get conversation history (last 500 messages)
        $messages = Message::where('contact_id', $contact->id)
            ->orderBy('created_at', 'asc')
            ->limit(500)
            ->get();

        $messageHistory = [];
        foreach ($messages as $msg) {
            $messageHistory[] = [
                'role' => $msg->direction === 'inbound' ? 'user' : 'assistant',
                'content' => $msg->message_text,
            ];
        }

        // Run LLM call
        $userMessage = "Buat pesan follow-up ke-{$followUpCount} yang ramah dan persuasif sesuai instruksi.";

        try {
            $connection = $aiSetting ? $aiSetting->activeConnection : null;
            if ($connection) {
                $driver = BYOKProviderManager::makeDriver($connection);
                $response = $driver->generateResponse(
                    $systemPrompt,
                    $messageHistory,
                    $userMessage,
                    $aiSetting->temperature ?? 0.7,
                    300
                );
                $resultText = $response['content'] ?? '';
            } else {
                $response = $this->defaultProvider->generateResponse(
                    $systemPrompt,
                    $messageHistory,
                    $userMessage,
                    $aiSetting->temperature ?? 0.7,
                    300
                );
                $resultText = $response['content'] ?? '';
            }

            return trim($resultText);
        } catch (\Exception $e) {
            Log::error('FollowUpEngine generation failed: ' . $e->getMessage());
            return "Halo Kak {$customerName}, kami ingin bertanya apakah ada yang bisa kami bantu lagi mengenai penawaran sebelumnya? 😊";
        }
    }

    /**
     * Generate follow up preview message for simulator
     */
    public function generatePreviewMessage(User $user, string $instruction): string
    {
        $aiSetting = $user->aiSetting;
        $botName = $aiSetting->bot_name ?? 'NexaBot AI';
        $basePrompt = $aiSetting->system_prompt ?? "Anda adalah asisten virtual WA Customer Service.";

        $systemPrompt = "Nama Bot Anda: {$botName}\n\n";
        $systemPrompt .= "Instruksi Sistem Umum Anda:\n{$basePrompt}\n\n";
        $systemPrompt .= "--- INSTRUKSI DETAIL FOLLOW UP ---\n";
        $systemPrompt .= "Tujuan Campaign Follow Up: {$instruction}\n";
        $systemPrompt .= "Ini adalah SIMULASI preview follow-up ke-1.\n\n";
        $systemPrompt .= "--- DATA PELANGGAN ---\n";
        $systemPrompt .= "Nama Pelanggan: Budi Santoso\n";
        $systemPrompt .= "Nomor WA Pelanggan: 6281234567890\n\n";
        $systemPrompt .= "--- PETUNJUK FORMAT OUTPUT ---\n";
        $systemPrompt .= "1. Tulis pesan follow up yang natural, personal, dan persuasif sesuai tujuan campaign.\n";
        $systemPrompt .= "2. Jangan terlalu memaksa (soft-selling).\n";
        $systemPrompt .= "3. JANGAN menyertakan label seperti 'Follow up #', 'Bot:', atau teks pembuka.\n";
        $systemPrompt .= "4. Tulis HANYA isi pesan WhatsApp.\n";

        // Language consistency
        if ($aiSetting->language && $aiSetting->language !== 'custom') {
            $langName = match ($aiSetting->language) {
                'indonesian' => 'Indonesian',
                'english' => 'English',
                'malay' => 'Malay',
                default => null
            };
            if ($langName) {
                $systemPrompt .= "\nCRITICAL DIRECTIVE: You MUST write the response in {$langName}. Do not use any other language under any circumstances.";
            }
        }

        $messageHistory = [
            ['role' => 'user', 'content' => 'Halo, berapa harga Paket Pro nexabot?'],
            ['role' => 'assistant', 'content' => 'Halo Kak Budi! Paket Pro NexaBot seharga Rp99.000/bulan dengan fitur lengkap AI, WA Automation, dan Data AI.'],
            ['role' => 'user', 'content' => 'Apakah bisa dicoba gratis?'],
            ['role' => 'assistant', 'content' => 'Tentu bisa Kak! Silakan daftar akun dan aktifkan paket Basic gratis untuk mencoba fitur WA automation dasar.'],
        ];

        $userMessage = "Buat pesan follow-up pertama yang ramah dan persuasif sesuai instruksi.";

        try {
            $connection = $aiSetting ? $aiSetting->activeConnection : null;
            if ($connection) {
                $driver = BYOKProviderManager::makeDriver($connection);
                $response = $driver->generateResponse($systemPrompt, $messageHistory, $userMessage, $aiSetting->temperature ?? 0.7, 300);
                return trim($response['content'] ?? '');
            } else {
                $response = $this->defaultProvider->generateResponse($systemPrompt, $messageHistory, $userMessage, $aiSetting->temperature ?? 0.7, 300);
                return trim($response['content'] ?? '');
            }
        } catch (\Exception $e) {
            return "Halo Kak Budi, kemarin sempat menanyakan Paket Pro NexaBot. Apakah ada yang ingin ditanyakan lagi tentang fiturnya? Kami siap membantu! 😊";
        }
    }
}
