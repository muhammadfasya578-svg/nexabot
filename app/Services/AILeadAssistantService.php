<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Message;
use App\Models\AILeadAssistantSetting;
use App\Services\AI\Providers\BYOKProviderManager;
use App\Services\AI\Providers\GeminiProvider;
use Illuminate\Support\Facades\Log;

class AILeadAssistantService
{
    /**
     * Analyze message and generate status recommendation for the contact.
     */
    public function analyzeMessage(Contact $contact, Message $message, AILeadAssistantSetting $settings): void
    {
        if ($message->direction === 'outbound' || $message->ai_reply) {
            return;
        }

        $text = trim($message->message_text ?? '');
        
        // Detect image from message file_url or attachments
        $imageUrl = null;
        if (!empty($message->file_url)) {
            $imageUrl = $message->file_url;
        } else {
            $firstAttachment = $message->attachments()->first();
            if ($firstAttachment && (
                in_array($firstAttachment->attachment_type, ['image', 'png', 'jpg', 'jpeg', 'gif', 'webp']) ||
                str_starts_with(strtolower((string) $firstAttachment->mime_type), 'image/')
            )) {
                $imageUrl = $firstAttachment->file_url;
            }
        }

        if (empty($text) && empty($imageUrl)) {
            return;
        }

        // Perform OCR on image if detected
        $ocrText = null;
        if ($imageUrl) {
            try {
                Log::info('AI Lead Assistant: image detected, performing OCR', [
                    'contact_id' => $contact->id,
                    'message_id' => $message->id,
                    'image_url' => $imageUrl,
                ]);
                $ocrService = app(\App\Services\ImageToTextService::class);
                $ocrText = $ocrService->extractTextFromUrl($imageUrl);
                if (!empty($ocrText)) {
                    Log::info('AI Lead Assistant OCR extracted text successfully', [
                        'contact_id' => $contact->id,
                        'text' => substr($ocrText, 0, 150),
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning('AI Lead Assistant OCR failed: ' . $e->getMessage());
            }
        }

        // Append OCR text to the message text for analysis
        if (!empty($ocrText)) {
            if (empty($text) || $text === '[Customer mengirim gambar]') {
                $text = "[Gambar dengan teks: {$ocrText}]";
            } else {
                $text .= "\n[Teks Terdeteksi di Gambar: {$ocrText}]";
            }
        } elseif ($imageUrl && empty($text)) {
            $text = "[Customer mengirim gambar]";
        }

        $user = $contact->user;
        $aiSetting = $user?->aiSetting;
        $connection = $aiSetting?->activeConnection;

        if (!$connection && !empty($aiSetting?->id)) {
            $connection = \App\Models\UserAIConnection::where('user_id', $aiSetting->user_id)->first();
        }

        Log::info('AI Lead Assistant analyzeMessage start', [
            'contact_id' => $contact->id,
            'contact_lead_status_id' => $contact->lead_status_id,
            'message_id' => $message->id,
            'message_direction' => $message->direction,
            'message_ai_reply' => $message->ai_reply,
            'message_text' => substr($text, 0, 150),
            'image_url' => $imageUrl,
            'ocr_text_length' => strlen($ocrText ?? ''),
            'lead_setting_enabled' => (bool) $settings->enabled,
            'lead_setting_min_confidence' => $settings->min_confidence ?? 75,
            'ai_setting_exists' => !is_null($aiSetting),
            'ai_setting_is_enabled' => (bool) ($aiSetting->is_enabled ?? false),
            'primary_connection_exists' => !is_null($connection),
            'primary_connection_id' => $connection->id ?? null,
            'primary_connection_provider' => $connection->provider ?? null,
            'primary_connection_model' => $connection->selected_model ?? null,
            'fallback_configured' => !empty($aiSetting->fallback_provider),
            'fallback_provider' => $aiSetting->fallback_provider ?? null,
            'fallback_model' => $aiSetting->fallback_model ?? null,
        ]);

        $statuses = \App\Models\LeadStatus::where('user_id', $user->id)
            ->orderBy('sort_order', 'asc')
            ->get();

        if ($statuses->isEmpty()) {
            \App\Models\LeadStatus::initializeDefaultPipeline($user->id);
            $statuses = \App\Models\LeadStatus::where('user_id', $user->id)
                ->orderBy('sort_order', 'asc')
                ->get();
        }

        if (!$settings->enabled) {
            Log::info('AI Lead Assistant skipped: lead setting not enabled', ['contact_id' => $contact->id]);
            return;
        }

        if (!($aiSetting && $aiSetting->is_enabled)) {
            Log::warning('AI Lead Assistant skipped: main AI setting disabled', [
                'contact_id' => $contact->id,
                'user_id' => $user->id,
            ]);
            return;
        }

        $driver = null;
        $usedFallback = false;

        try {
            $prompt = $this->buildClassificationPrompt($contact, $text, $statuses, $settings);

            if ($connection) {
                try {
                    Log::info('AI Lead Assistant: trying primary connection', [
                        'contact_id' => $contact->id,
                        'provider' => $connection->provider,
                        'model' => $connection->selected_model,
                    ]);

                    $driver = BYOKProviderManager::makeDriver($connection);
                    $response = $driver->generateResponse(
                        "Anda adalah AI CRM Pipeline Analyzer yang bertugas menganalisis percakapan pelanggan dan menentukan status lead yang paling sesuai.",
                        [],
                        $prompt,
                        0.1,
                        500,
                        $imageUrl
                    );

                    if (empty($response['content'])) {
                        throw new \Exception('Primary connection returned empty content');
                    }

                    Log::info('AI Lead Assistant: primary connection succeeded', [
                        'contact_id' => $contact->id,
                        'provider' => $connection->provider,
                    ]);
                } catch (\Exception $primaryEx) {
                    Log::warning('AI Lead Assistant: primary connection failed', [
                        'contact_id' => $contact->id,
                        'provider' => $connection->provider,
                        'error' => $primaryEx->getMessage(),
                    ]);
                    $driver = null;
                }
            }

            if (!$driver && !empty($aiSetting->fallback_provider)) {
                try {
                    Log::info('AI Lead Assistant: trying custom fallback', [
                        'contact_id' => $contact->id,
                        'fallback_provider' => $aiSetting->fallback_provider,
                        'fallback_model' => $aiSetting->fallback_model,
                        'fallback_api_key_encrypted' => !empty($aiSetting->fallback_api_key_encrypted) ? 'set' : 'empty',
                        'fallback_api_key_raw' => substr((string) ($aiSetting->fallback_api_key ?? ''), 0, 20) . '...',
                        'fallback_api_key_length' => strlen((string) ($aiSetting->fallback_api_key ?? '')),
                    ]);

                    $fallbackConnection = new \App\Models\UserAIConnection([
                        'provider' => $aiSetting->fallback_provider,
                        'selected_model' => $aiSetting->fallback_model,
                        'custom_url' => $aiSetting->fallback_base_url,
                        'api_key' => $aiSetting->fallback_api_key,
                    ]);

                    Log::info('AI Lead Assistant: fallback connection built', [
                        'contact_id' => $contact->id,
                        'fallback_connection_api_key_raw' => substr((string) ($fallbackConnection->api_key ?? ''), 0, 20) . '...',
                        'fallback_connection_api_key_length' => strlen((string) ($fallbackConnection->api_key ?? '')),
                    ]);

                    $driver = BYOKProviderManager::makeDriver($fallbackConnection);
                    $response = $driver->generateResponse(
                        "Anda adalah AI CRM Pipeline Analyzer yang bertugas menganalisis percakapan pelanggan dan menentukan status lead yang paling sesuai.",
                        [],
                        $prompt,
                        0.1,
                        500,
                        $imageUrl
                    );

                    if (empty($response['content'])) {
                        throw new \Exception('Custom fallback returned empty content');
                    }

                    Log::info('AI Lead Assistant: custom fallback succeeded', [
                        'contact_id' => $contact->id,
                        'provider' => $aiSetting->fallback_provider,
                    ]);
                    $usedFallback = true;
                } catch (\Exception $fallbackEx) {
                    Log::warning('AI Lead Assistant: custom fallback failed', [
                        'contact_id' => $contact->id,
                        'provider' => $aiSetting->fallback_provider,
                        'error' => $fallbackEx->getMessage(),
                    ]);
                    $driver = null;
                }
            }

            if (!$driver) {
                try {
                    Log::info('AI Lead Assistant: trying platform Gemini fallback', [
                        'contact_id' => $contact->id,
                    ]);

                    $geminiProvider = GeminiProvider::forPlatformFallback();
                    if (!$geminiProvider->isAvailable()) {
                        Log::warning('AI Lead Assistant: platform Gemini not available', [
                            'contact_id' => $contact->id,
                        ]);
                        throw new \Exception('Platform Gemini not available');
                    }

                    $geminiResponse = $geminiProvider->generateResponse(
                        "Anda adalah AI CRM Pipeline Analyzer yang bertugas menganalisis percakapan pelanggan dan menentukan status lead yang paling sesuai.",
                        [],
                        $prompt,
                        0.1,
                        500,
                        $imageUrl
                    );

                    if (empty($geminiResponse['content'])) {
                        throw new \Exception('Platform Gemini returned empty content');
                    }

                    Log::info('AI Lead Assistant: platform Gemini fallback succeeded', [
                        'contact_id' => $contact->id,
                    ]);

                    $response = $geminiResponse;
                    $usedFallback = true;
                } catch (\Exception $geminiEx) {
                    Log::error('AI Lead Assistant: all fallbacks exhausted', [
                        'contact_id' => $contact->id,
                        'error' => $geminiEx->getMessage(),
                    ]);
                    return;
                }
            }

            if (empty($response['content'])) {
                Log::warning('AI Lead Assistant: empty response from all providers', [
                    'contact_id' => $contact->id,
                ]);
                return;
            }

            $jsonStart = strpos($response['content'], '{');
            $jsonEnd = strrpos($response['content'], '}');

            if ($jsonStart !== false && $jsonEnd !== false) {
                $jsonStr = substr($response['content'], $jsonStart, $jsonEnd - $jsonStart + 1);
                $data = json_decode($jsonStr, true);

                if (isset($data['recommended_status'])) {
                    $recName = trim($data['recommended_status']);
                    $confidence = intval($data['confidence'] ?? 80);
                    $reason = trim($data['reason'] ?? 'Analisis kontekstual AI.');

                    Log::info('AI Lead confidence details', [
                        'contact_id' => $contact->id,
                        'recommended_status' => $recName,
                        'confidence' => $confidence,
                        'min_confidence' => $settings->min_confidence ?? 75,
                        'provider_used' => $usedFallback ? 'fallback' : 'primary',
                    ]);

                    $minConfidence = $settings->min_confidence ?? 75;
                    if ($confidence < $minConfidence) {
                        Log::info('AI confidence below threshold, skipping recommendation', [
                            'contact_id' => $contact->id,
                            'confidence' => $confidence,
                            'min_confidence' => $minConfidence,
                            'recommended_status' => $recName,
                        ]);
                        return;
                    }

                    $matchedStatus = null;
                    foreach ($statuses as $st) {
                        if (strtolower(trim($st->name)) === strtolower(trim($recName))) {
                            $matchedStatus = $st;
                            break;
                        }
                    }

                    if ($matchedStatus) {
                        $this->saveRecommendation($contact, $matchedStatus->name, $confidence, $reason);
                        Log::info('AI Lead Assistant recommendation saved via fallback chain', [
                            'contact_id' => $contact->id,
                            'status' => $matchedStatus->name,
                            'confidence' => $confidence,
                            'provider_used' => $usedFallback ? 'fallback' : 'primary',
                        ]);
                        return;
                    }

                    Log::warning('AI Lead Assistant: recommended status not found in pipeline', [
                        'contact_id' => $contact->id,
                        'recommended_status' => $recName,
                        'available_statuses' => $statuses->pluck('name')->toArray(),
                    ]);
                } else {
                    Log::warning('AI Lead Assistant: response missing recommended_status', [
                        'contact_id' => $contact->id,
                        'json_keys' => array_keys($data ?? []),
                    ]);
                }
            } else {
                Log::warning('AI Lead Assistant: no valid JSON found in response', [
                    'contact_id' => $contact->id,
                    'content' => substr($response['content'], 0, 500),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('AI Lead Assistant unexpected error: ' . $e->getMessage(), [
                'contact_id' => $contact->id,
                'trace' => $e->getTraceAsString(),
            ]);
        }

        Log::info('AI Lead Assistant: no valid recommendation produced', [
            'contact_id' => $contact->id,
        ]);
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

        $chatHistory = "";
        if ($settings->analyze_chat_history) {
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

        $latestMessagePrompt = "";
        if ($settings->analyze_latest_message) {
            $latestMessagePrompt = "PESAN TERBARU DARI CUSTOMER:\n\"{$currentMessageText}\"\n\nPerhatikan pesan terbaru ini secara khusus saat menganalisis status.";
        }

        $intentPrompt = "";
        if ($settings->analyze_customer_intent) {
            $intentPrompt = "ANALISIS INTENT CUSTOMER:\nAnalisis dengan cermat maksud/intent dari customer secara kontekstual berdasarkan percakapan di atas (contoh: apakah berminat, apakah membatalkan, apakah sedang bernegosiasi/bertanya berkas, dll) dan bukan hanya berdasarkan pencocokan kata secara harfiah.";
        } else {
            $intentPrompt = "ANALISIS INTENT CUSTOMER:\nLakukan klasifikasi pesan secara langsung berdasarkan teks literal saja.";
        }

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
