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

        // Check if settings is enabled
        if (!$settings->enabled) {
            return;
        }

        if ($aiSetting && $aiSetting->is_enabled && $connection) {
            try {
                $prompt = $this->buildClassificationPrompt($contact, $text, $statuses, $settings);
                $driver = BYOKProviderManager::makeDriver($connection);
                
                $response = $driver->generateResponse(
                    "Anda adalah AI CRM Pipeline Analyzer yang bertugas menganalisis percakapan pelanggan dan menentukan status lead yang paling sesuai.",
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

                            // Check minimum confidence requirement
                            $minConfidence = $settings->min_confidence ?? 75;
                            if ($confidence < $minConfidence) {
                                Log::info("AI confidence score {$confidence}% is below the minimum confidence setting ({$minConfidence}%), skipping recommendation.", [
                                    'contact_id' => $contact->id,
                                    'recommended_status' => $recName
                                ]);
                                return;
                            }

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
    protected function buildClassificationPrompt(Contact $contact, string $currentMessageText, $statuses, AILeadAssistantSetting $settings): string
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
                $statusesList .= "  Contoh Percakapan/Pemicu:\n";
                $lines = explode("\n", $status->conditions);
                foreach ($lines as $line) {
                    if (trim($line)) {
                        $statusesList .= "  * " . trim($line) . "\n";
                    }
                }
            }
            $statusesList .= "\n";
        }

        // 1. Analyze Chat History Setting
        $chatHistory = "";
        if ($settings->analyze_chat_history) {
            // Get recent conversation history (last 10 messages)
            $messages = Message::where('contact_id', $contact->id)
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get()
                ->reverse();

            foreach ($messages as $msg) {
                $sender = $msg->direction === 'inbound' ? 'Customer' : 'Agent/Bot';
                $chatHistory .= "{$sender}: \"{$msg->message_text}\"\n";
            }
        } else {
            $chatHistory = "Pesan Terakhir Customer: \"{$currentMessageText}\" (Riwayat percakapan tidak dianalisis berdasarkan pengaturan user.)\n";
        }

        // 2. Analyze Latest Message Setting
        $latestMessagePrompt = "";
        if ($settings->analyze_latest_message) {
            $latestMessagePrompt = "PESAN TERBARU DARI CUSTOMER:\n\"{$currentMessageText}\"\n\nPerhatikan pesan terbaru ini secara khusus saat menganalisis status.";
        }

        // 3. Analyze Customer Intent Setting
        $intentPrompt = "";
        if ($settings->analyze_customer_intent) {
            $intentPrompt = "ANALISIS INTENT CUSTOMER:\nAnalisis dengan cermat maksud/intent dari customer secara kontekstual berdasarkan percakapan di atas (contoh: apakah berminat, apakah membatalkan, apakah sedang bernegosiasi/bertanya berkas, dll) dan bukan hanya berdasarkan pencocokan kata secara harfiah.";
        } else {
            $intentPrompt = "ANALISIS INTENT CUSTOMER:\nLakukan klasifikasi pesan secara langsung berdasarkan teks literal saja.";
        }

        // 4. Analyze Pipeline Status Setting
        $pipelineStatusSection = "";
        if ($settings->analyze_pipeline_status) {
            $pipelineStatusSection = <<<SECTION
STATUS PIPELINE SAAT INI:
Nama: {$currentStatusName}
Deskripsi: {$currentStatusDesc}
Contoh Percakapan/Pemicu: {$currentStatusCond}
SECTION;
        } else {
            $pipelineStatusSection = "STATUS PIPELINE SAAT INI:\n(Abaikan status saat ini dan lakukan pencocokan murni ke seluruh status yang tersedia.)\n";
        }

        return <<<PROMPT
Anda adalah AI CRM Pipeline Analyzer yang fleksibel. Tugas Anda adalah menganalisis pesan percakapan pelanggan dan menentukan rekomendasi transisi status dari pipeline kustom yang didefinisikan oleh user.

ATURAN:
1. Pahami deskripsi dan contoh percakapan pada masing-masing status.
2. Tentukan status mana yang paling tepat untuk mewakili kondisi customer saat ini.
3. Berikan nilai keyakinan (confidence score) dari skala 0-100% untuk rekomendasi Anda.
4. Jika tidak ada status baru yang terdeteksi atau tidak yakin, pertahankan status saat ini: "{$currentStatusName}".
5. Jangan pernah merekomendasikan nama status yang tidak ada di daftar di bawah ini.
6. Berikan alasan analisis kontekstual singkat.

{$pipelineStatusSection}

DAFTAR SELURUH STATUS PIPELINE YANG TERSEDIA:
{$statusesList}

{$latestMessagePrompt}

{$intentPrompt}

RIWAYAT PERCAKAPAN:
{$chatHistory}

Output JSON saja.
Format:
{
  "recommended_status": "Nama Status",
  "confidence": 95,
  "reason": "Alasan singkat mengapa status ini direkomendasikan"
}
PROMPT;
    }
}
