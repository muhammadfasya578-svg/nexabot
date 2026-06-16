<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Message;
use App\Models\AILeadAssistantSetting;
use App\Services\AI\Providers\BYOKProviderManager;
use Illuminate\Support\Facades\Log;

class AILeadAssistantService
{
    /**
     * Analyze message and generate status recommendation for the contact.
     */
    public function analyzeMessage(Contact $contact, Message $message, AILeadAssistantSetting $settings): void
    {
        // Only analyze incoming messages (from customer)
        if ($message->direction === 'outbound' || $message->ai_reply) {
            return;
        }

        $text = trim($message->message_text ?? '');
        if (empty($text)) {
            return;
        }

        $user = $contact->user;
        $aiSetting = $user?->aiSetting;
        $connection = $aiSetting?->activeConnection;

        // Fetch custom statuses for the user
        $statuses = \App\Models\LeadStatus::where('user_id', $user->id)
            ->orderBy('sort_order', 'asc')
            ->get();

        // If no custom statuses exist, auto-initialize the default pipeline
        if ($statuses->isEmpty()) {
            \App\Models\LeadStatus::initializeDefaultPipeline($user->id);
            $statuses = \App\Models\LeadStatus::where('user_id', $user->id)
                ->orderBy('sort_order', 'asc')
                ->get();
        }

        if ($aiSetting && $aiSetting->is_enabled && $connection) {
            try {
                $prompt = $this->buildClassificationPrompt($contact, $text, $statuses);
                $driver = BYOKProviderManager::makeDriver($connection);
                
                $response = $driver->generateResponse(
                    "Anda adalah AI CRM Lead Analyzer yang bertugas menganalisis percakapan pelanggan dan menentukan status lead yang paling sesuai.",
                    [],
                    $prompt,
                    0.1, // low temperature for consistency
                    500
                );

                if (isset($response['content']) && !empty(trim($response['content']))) {
                    $jsonStart = strpos($response['content'], '{');
                    $jsonEnd = strrpos($response['content'], '}');
                    
                    if ($jsonStart !== false && $jsonEnd !== false) {
                        $jsonStr = substr($response['content'], $jsonStart, $jsonEnd - $jsonStart + 1);
                        $data = json_decode($jsonStr, true);

                        if (isset($data['recommended_status'])) {
                            $recName = $data['recommended_status'];
                            $confidence = intval($data['confidence'] ?? 80);
                            $reason = $data['reason'] ?? 'Analisis kontekstual AI.';

                            // Verify that the recommended status exists in the user's statuses
                            $matchedStatus = null;
                            foreach ($statuses as $st) {
                                if (strtolower($st->name) === strtolower($recName)) {
                                    $matchedStatus = $st;
                                    break;
                                }
                            }

                            if ($matchedStatus) {
                                // Don't recommend if the lead is already in this status
                                $currentStatusId = $contact->lead_status_id;
                                if ($currentStatusId !== $matchedStatus->id) {
                                    $this->saveRecommendation($contact, $matchedStatus->name, $confidence, $reason);
                                    return;
                                }
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::error('AI Lead Assistant LLM analysis failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * Save recommendation to contact.
     */
    protected function saveRecommendation(Contact $contact, string $statusName, int $confidence, string $reason): void
    {
        $contact->update([
            'ai_recommended_status' => $statusName,
            'ai_confidence' => $confidence,
            'ai_recommendation_reason' => $reason,
            'ai_recommendation_status' => 'pending'
        ]);

        Log::info('AI Lead Recommendation Saved:', [
            'contact_id' => $contact->id,
            'status' => $statusName,
            'confidence' => $confidence,
            'reason' => $reason
        ]);
    }

    /**
     * Build prompt for LLM-based classification.
     */
    protected function buildClassificationPrompt(Contact $contact, string $currentMessageText, $statuses): string
    {
        $currentStatusName = $contact->leadStatus?->name ?: $contact->lead_status ?: 'Tidak ada';
        $currentStatusDesc = $contact->leadStatus?->description ?: '';
        $currentStatusCond = $contact->leadStatus?->conditions ?: '';

        $statusesList = "";
        foreach ($statuses as $status) {
            $statusesList .= "- Status: {$status->name}\n";
            if ($status->description) {
                $statusesList .= "  Deskripsi: {$status->description}\n";
            }
            if ($status->conditions) {
                $statusesList .= "  Contoh Kondisi:\n";
                $lines = explode("\n", $status->conditions);
                foreach ($lines as $line) {
                    if (trim($line)) {
                        $statusesList .= "  * " . trim($line) . "\n";
                    }
                }
            }
            $statusesList .= "\n";
        }

        // Get recent conversation history (last 10 messages)
        $messages = Message::where('contact_id', $contact->id)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get()
            ->reverse();

        $chatHistory = "";
        foreach ($messages as $msg) {
            $sender = $msg->direction === 'inbound' ? 'Customer' : 'Agent/Bot';
            $chatHistory .= "{$sender}: \"{$msg->message_text}\"\n";
        }

        return <<<PROMPT
Anda adalah AI CRM Lead Analyzer.
Tugas Anda adalah menganalisis percakapan pelanggan dan menentukan status lead yang paling sesuai.

Aturan:
- Baca seluruh status yang tersedia.
- Baca deskripsi setiap status.
- Baca contoh kondisi setiap status.
- Analisis percakapan.
- Pilih status yang paling sesuai.
- Jika tidak yakin, pertahaman status saat ini.
- Jangan membuat status baru.
- Pilih hanya dari status yang diberikan.

STATUS SAAT INI:
Nama: {$currentStatusName}
Deskripsi: {$currentStatusDesc}
Contoh Kondisi: {$currentStatusCond}

DAFTAR SELURUH STATUS YANG TERSEDIA:
{$statusesList}

RIWAYAT PERCAKAPAN:
{$chatHistory}

Output JSON saja.
Format:
{
  "recommended_status": "Nama Status",
  "confidence": 95,
  "reason": "Alasan singkat"
}
PROMPT;
    }
}
