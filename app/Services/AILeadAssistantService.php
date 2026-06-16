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

        // 1. Keyword-based Detection (Fast, Free, Highly Accurate)
        $detected = $this->detectByKeywords($text, $settings);

        if ($detected) {
            $this->saveRecommendation($contact, $detected['status'], $detected['confidence'], $detected['reason']);
            return;
        }

        // 2. LLM-based AI Classification (Fallback to LLM if keyword is not caught)
        $user = $contact->user;
        $aiSetting = $user?->aiSetting;
        $connection = $aiSetting?->activeConnection;

        if ($aiSetting && $aiSetting->is_enabled && $connection) {
            try {
                $prompt = $this->buildClassificationPrompt($text, $settings);
                $driver = BYOKProviderManager::makeDriver($connection);
                
                $response = $driver->generateResponse(
                    "Anda adalah AI Lead Classifier CRM yang bertugas mengklasifikasikan pesan pelanggan.",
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

                        if (isset($data['status']) && in_array($data['status'], ['prospect', 'negotiation', 'closing', 'lost'])) {
                            $status = $data['status'];
                            $confidence = intval($data['confidence'] ?? 80);
                            $reason = $data['reason'] ?? 'Analisis kontekstual AI.';

                            // Map status to setting enabled checks
                            $isAllowed = false;
                            if ($status === 'closing' && $settings->detect_closing) $isAllowed = true;
                            if ($status === 'negotiation' && $settings->detect_negotiation) $isAllowed = true;
                            if ($status === 'lost' && $settings->detect_cancelled) $isAllowed = true;
                            if ($status === 'prospect' && $settings->detect_prospect) $isAllowed = true;

                            if ($isAllowed && $contact->lead_status !== $status) {
                                $this->saveRecommendation($contact, $status, $confidence, $reason);
                                return;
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
    protected function saveRecommendation(Contact $contact, string $status, int $confidence, string $reason): void
    {
        // Don't recommend if lead is already in this status
        if ($contact->lead_status === $status) {
            return;
        }

        $contact->update([
            'ai_recommended_status' => $status,
            'ai_confidence' => $confidence,
            'ai_recommendation_reason' => $reason,
            'ai_recommendation_status' => 'pending'
        ]);

        Log::info('AI Lead Recommendation Saved:', [
            'contact_id' => $contact->id,
            'status' => $status,
            'confidence' => $confidence,
            'reason' => $reason
        ]);
    }

    /**
     * Keyword-based classification.
     */
    protected function detectByKeywords(string $text, AILeadAssistantSetting $settings): ?array
    {
        $textLower = strtolower($text);

        // 1. Detect Closing (Closing)
        if ($settings->detect_closing) {
            $defaultClosing = ['transfer', 'bayar', 'checkout', 'booking', 'deal', 'lunas', 'bukti transfer', 'sudah kirim', 'trf', 'tf'];
            $customClosing = array_filter(array_map('trim', explode(',', $settings->closing_keywords ?? '')));
            $closingKeywords = array_merge($defaultClosing, $customClosing);

            foreach ($closingKeywords as $kw) {
                if (!empty($kw) && str_contains($textLower, strtolower($kw))) {
                    return [
                        'status' => 'closing',
                        'confidence' => 95,
                        'reason' => "Mendeteksi kata kunci pembelian/pembayaran '{$kw}' dalam pesan."
                    ];
                }
            }
        }

        // 2. Detect Cancelled / Lost
        if ($settings->detect_cancelled) {
            $defaultCancelled = ['batal', 'tidak jadi', 'cancel', 'mahal', 'belum dulu', 'lain kali', 'tidak tertarik', 'kemahalan', 'kemahalan mas', 'batalin'];
            $customCancelled = array_filter(array_map('trim', explode(',', $settings->cancelled_keywords ?? '')));
            $cancelledKeywords = array_merge($defaultCancelled, $customCancelled);

            foreach ($cancelledKeywords as $kw) {
                if (!empty($kw) && str_contains($textLower, strtolower($kw))) {
                    return [
                        'status' => 'lost',
                        'confidence' => 93,
                        'reason' => "Mendeteksi kata penolakan/pembatalan '{$kw}' dalam pesan."
                    ];
                }
            }
        }

        // 3. Detect Negotiation
        if ($settings->detect_negotiation) {
            $negotiationKeywords = ['diskon', 'kurang', 'nego', 'harga pas', 'potongan', 'cicilan', 'murah', 'bisa kurang', 'dapat kurang', 'kurangin'];
            foreach ($negotiationKeywords as $kw) {
                if (str_contains($textLower, $kw)) {
                    return [
                        'status' => 'negotiation',
                        'confidence' => 88,
                        'reason' => "Mendeteksi kata negosiasi atau potongan harga '{$kw}' dalam pesan."
                    ];
                }
            }
        }

        // 4. Detect Prospect
        if ($settings->detect_prospect) {
            $prospectKeywords = ['cara', 'bagaimana', 'tanya', 'info', 'minat', 'tertarik', 'price list', 'brosur', 'harga', 'paket', 'biaya'];
            foreach ($prospectKeywords as $kw) {
                if (str_contains($textLower, $kw)) {
                    return [
                        'status' => 'prospect',
                        'confidence' => 85,
                        'reason' => "Mendeteksi ketertarikan/pertanyaan informasi produk '{$kw}'."
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Build prompt for LLM-based classification.
     */
    protected function buildClassificationPrompt(string $text, AILeadAssistantSetting $settings): string
    {
        $stages = [];
        if ($settings->detect_prospect) $stages[] = "- prospect: customer tertarik, bertanya detail, harga, cara kerja, atau info lebih lanjut.";
        if ($settings->detect_negotiation) $stages[] = "- negotiation: customer menawar harga, diskon, opsi cicilan, atau menegosiasikan opsi pembayaran.";
        if ($settings->detect_closing) $stages[] = "- closing: customer menyatakan setuju membeli, sudah mentransfer, sedang transfer, atau meminta detail nomor rekening.";
        if ($settings->detect_cancelled) $stages[] = "- lost: customer membatalkan, tidak jadi, menolak, menyatakan tidak tertarik, atau meminta pembatalan.";

        $stagesList = implode("\n", $stages);

        return <<<PROMPT
Klasifikasikan pesan pelanggan WhatsApp berikut ke salah satu kategori status CRM ini:
{$stagesList}

Pesan pelanggan: "{$text}"

Balas HANYA dalam format JSON valid seperti berikut, jangan tambahkan markdown atau penjelasan lain di luar JSON:
{
  "status": "prospect" | "negotiation" | "closing" | "lost" | null,
  "confidence": 0-100,
  "reason": "Alasan singkat dalam bahasa Indonesia mengapa memilih status tersebut."
}
PROMPT;
    }
}
