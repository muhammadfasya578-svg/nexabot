<?php

namespace App\Services;

use App\Models\WhatsappDevice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class EvolutionApiService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected bool $isMock;

    public function __construct()
    {
        $baseUrl = rtrim(config('services.evolution.url', ''), '/');

        // Automatically resolve docker service hostname if running inside a container and URL points to localhost/127.0.0.1
        if ((str_contains($baseUrl, '127.0.0.1') || str_contains($baseUrl, 'localhost')) && gethostbyname('wa-engine') !== 'wa-engine') {
            $baseUrl = preg_replace('/127\.0\.0\.1|localhost/', 'wa-engine', $baseUrl);
        }

        $this->baseUrl = $baseUrl;
        $this->apiKey = config('services.evolution.key', '');

        // Use mock only when explicitly enabled.
        $this->isMock = filter_var(env('EVOLUTION_MOCK', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Create a new WhatsApp session via wa-engine microservice.
     * Maps to: POST /session/create
     */
    public function createInstance(string $instanceName): array
    {
        if ($this->isMock) {
            Log::info("WA-Engine (Mock): Creating session {$instanceName}");
            return ['success' => true, 'status' => 'connecting'];
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])
                ->timeout(15)
                ->post("{$this->baseUrl}/session/create", [
                    'sessionId' => $instanceName,
                ]);

            if ($response->failed()) {
                Log::error("WA-Engine Error: Failed to create session {$instanceName}. Code: " . $response->status());
                throw new Exception("Server WhatsApp sedang tidak tersedia");
            }

            return $response->json();
        } catch (Exception $e) {
            Log::error("WA-Engine Exception creating session: " . $e->getMessage());
            throw new Exception("Server WhatsApp sedang tidak tersedia");
        }
    }

    /**
     * Delete a session via wa-engine microservice.
     * Maps to: DELETE /session/delete/{sessionId}
     */
    public function deleteInstance(string $instanceName): bool
    {
        if ($this->isMock) {
            Log::info("WA-Engine (Mock): Deleting session {$instanceName}");
            cache()->forget("mock_conn_state_" . $instanceName);
            return true;
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey
            ])
                ->timeout(10)
                ->delete("{$this->baseUrl}/session/delete/{$instanceName}");

            return $response->successful();
        } catch (Exception $e) {
            Log::error("WA-Engine Exception deleting session: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get QR code image (for initial page render).
     */
    public function getQrCode(string $instanceName): string
    {
        $payload = $this->getQrPayload($instanceName);

        if ($payload['type'] === 'image') {
            return $payload['value'];
        }

        return '';
    }

    /**
     * Get the QR code or pairing code payload.
     * Maps to: GET /session/status/{sessionId}
     */
    public function getQrPayload(string $instanceName): array
    {
        if ($this->isMock) {
            Log::info("WA-Engine (Mock): Getting QR payload for {$instanceName}");
            return [
                'type' => 'image',
                'value' => "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=NexaBot_Simulated_Session_" . urlencode($instanceName)
            ];
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey
            ])
                ->timeout(10)
                ->get("{$this->baseUrl}/session/status/{$instanceName}");

            if ($response->failed()) {
                throw new Exception("Gagal mengambil status sesi dari WA-Engine");
            }

            $data = $response->json();

            // Already connected? No QR needed.
            if (!empty($data['connected']) && $data['connected'] === true) {
                return ['type' => 'connected', 'value' => ''];
            }

            $qrRaw = $data['qrCode'] ?? null;
            $qrType = $data['qrType'] ?? null;

            if (empty($qrRaw)) {
                // QR not ready yet, still initialising
                return ['type' => 'pending', 'value' => ''];
            }

            // wa-engine sends qrType explicitly: 'image' or 'code'
            if ($qrType === 'code') {
                return ['type' => 'code', 'value' => $qrRaw];
            }

            // Default: base64 image QR
            return ['type' => 'image', 'value' => $qrRaw];
        } catch (Exception $e) {
            Log::error("WA-Engine Exception getting QR payload: " . $e->getMessage());
            return [
                'type' => 'image',
                'value' => "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($instanceName)
            ];
        }
    }

    /**
     * Check connection state.
     * Maps to: GET /session/status/{sessionId}
     */
    public function checkConnection(string $instanceName): array
    {
        if ($this->isMock) {
            $cacheKey = "mock_conn_state_" . $instanceName;
            $attempts = cache()->get($cacheKey, 0);

            if ($attempts >= 2) {
                return [
                    'connected' => true,
                    'phone' => '6281234567890',
                    'profile_name' => 'NexaBot Simulator',
                    'profile_picture' => 'https://images.unsplash.com/photo-1570295999919-56ceb5ecca61?auto=format&fit=crop&w=150&q=80',
                ];
            }

            cache()->put($cacheKey, $attempts + 1, 120);
            return ['connected' => false, 'state' => 'connecting'];
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey
            ])
                ->timeout(5)
                ->get("{$this->baseUrl}/session/status/{$instanceName}");

            if ($response->failed()) {
                return ['connected' => false, 'state' => 'error'];
            }

            $data = $response->json();

            if (!empty($data['connected']) && $data['connected'] === true) {
                return [
                    'connected' => true,
                    'phone' => $data['phone'] ?? null,
                    'profile_name' => $data['profile_name'] ?? 'WhatsApp User',
                    'profile_picture' => $data['profile_picture'] ?? null,
                    'state' => 'open',
                ];
            }

            return [
                'connected' => false,
                'state' => $data['state'] ?? 'connecting'
            ];
        } catch (Exception $e) {
            Log::error("WA-Engine Connection Check Exception: " . $e->getMessage());
            return ['connected' => false, 'state' => 'timeout'];
        }
    }

    /**
     * Normalize a phone number into international E.164 digits (without leading +) for WhatsApp pairing.
     */
    public function normalizePairingPhone(string $phone, string $defaultCountryCode = '62'): string
    {
        $clean = trim($phone);
        if ($clean === '') {
            return '';
        }

        // Strip JID domain and multi-device companion suffix if present (e.g. 6281234567890:12@s.whatsapp.net)
        $clean = explode('@', $clean)[0];
        $clean = explode(':', $clean)[0];

        $digits = preg_replace('/\D+/', '', $clean) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $digits = $defaultCountryCode . ltrim($digits, '0');
        } elseif ($defaultCountryCode === '62' && str_starts_with($digits, '620')) {
            // Fix accidental +62 + 08... input (e.g. 6208123456789 -> 628123456789)
            $digits = '62' . ltrim(substr($digits, 2), '0');
        }

        return $digits;
    }

    /**
     * Extract clean phone digits from a WhatsApp JID or phone string.
     */
    public function extractPhoneDigits(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        return $this->normalizePairingPhone($phone);
    }

    /**
     * Check whether two phone/JID values refer to the same WhatsApp number.
     */
    public function phonesMatch(?string $expected, ?string $actual): bool
    {
        $normalizedExpected = $this->extractPhoneDigits($expected);
        $normalizedActual = $this->extractPhoneDigits($actual);

        if ($normalizedExpected === '' || $normalizedActual === '') {
            return true;
        }

        return $normalizedActual === $normalizedExpected
            || str_ends_with($normalizedActual, $normalizedExpected)
            || str_ends_with($normalizedExpected, $normalizedActual);
    }

    /**
     * Sync the local device row with the live WA-Engine session state.
     */
    public function syncDeviceStatus(WhatsappDevice $device): array
    {
        $result = $this->checkConnection($device->session_name);

        if (!empty($result['connected'])) {
            $cleanPhone = !empty($result['phone']) ? $this->extractPhoneDigits($result['phone']) : null;
            $result['phone'] = $cleanPhone ?: ($result['phone'] ?? null);

            $device->update([
                'phone_number' => $result['phone'] ?? $device->phone_number,
                'status' => 'connected',
                'profile_name' => $result['profile_name'] ?? $device->profile_name,
                'profile_picture' => $result['profile_picture'] ?? $device->profile_picture,
                'connected_at' => $device->connected_at ?? now(),
                'last_seen' => now(),
            ]);

            return $result;
        }

        $state = $result['state'] ?? 'connecting';
        $status = in_array($state, ['connecting', 'open'], true) ? 'connecting' : 'disconnected';

        if ($device->status === 'connected' || $device->status !== $status) {
            $device->update([
                'status' => $status,
            ]);
        }

        return $result;
    }

    /**
     * Request a pairing code for linking a phone number without QR scan.
     * Maps to: POST /session/pairing-code/{sessionId}
     */
    public function requestPairingCode(string $instanceName, string $phone): string
    {
        $normalizedPhone = $this->normalizePairingPhone($phone);
        if (strlen($normalizedPhone) < 8 || strlen($normalizedPhone) > 15) {
            throw new Exception("Nomor WhatsApp tidak valid. Gunakan format internasional, contoh: 6281234567890.");
        }

        if ($this->isMock) {
            Log::info("WA-Engine (Mock): Requesting pairing code for {$instanceName} with {$normalizedPhone}");
            return 'NEXA-1234';
        }

        try {
            $this->ensureSessionForPairing($instanceName);

            $response = $this->sendPairingCodeRequest($instanceName, $normalizedPhone);

            // If wa-engine reports session missing/not ready, re-initialize once and retry.
            if ($response->failed() && $this->shouldRetryPairingRequest($response->status(), $response->body())) {
                Log::warning("WA-Engine pairing code retry triggered for {$instanceName}. Status: " . $response->status());
                $this->createInstance($instanceName);
                usleep(1500000);
                $response = $this->sendPairingCodeRequest($instanceName, $normalizedPhone);
            }

            if ($response->failed()) {
                Log::error("WA-Engine Error requesting pairing code: " . $response->status() . " " . $response->body());
                $serverError = $response->json('error') ?? $response->json('message') ?? '';
                $message = $serverError !== ''
                    ? "Gagal mendapatkan kode pairing: {$serverError}"
                    : "Gagal mendapatkan kode pairing. Pastikan nomor WhatsApp Anda benar dan coba lagi.";
                throw new Exception($message);
            }

            $data = $response->json();
            if (is_array($data) && ($data['success'] ?? true) === false) {
                $serverError = $data['error'] ?? $data['message'] ?? 'Gagal mendapatkan kode pairing.';
                throw new Exception((string) $serverError);
            }

            $code = '';
            if (is_array($data)) {
                $code = trim((string) (
                    $data['code']
                    ?? $data['pairingCode']
                    ?? ($data['data']['code'] ?? ($data['data']['pairingCode'] ?? ''))
                ));
            }

            if ($code === '') {
                Log::error("WA-Engine returned empty pairing code for {$instanceName}: " . $response->body());
                throw new Exception("Kode pairing tidak tersedia dari server WhatsApp. Silakan coba lagi.");
            }

            return $code;
        } catch (Exception $e) {
            Log::error("WA-Engine PairingCode Exception: " . $e->getMessage());
            throw new Exception($e->getMessage());
        }
    }

    /**
     * Ensure a WA-Engine session exists and is ready for pairing code generation.
     */
    protected function ensureSessionForPairing(string $instanceName): void
    {
        $status = $this->checkConnection($instanceName);

        if (!empty($status['connected'])) {
            throw new Exception("Perangkat WhatsApp sudah terhubung.");
        }

        $state = $status['state'] ?? 'error';
        if (in_array($state, ['error', 'timeout', 'disconnected', 'close', 'not_found'], true)) {
            $this->createInstance($instanceName);
            usleep(1500000);
        }
    }

    /**
     * Send HTTP request to WA-Engine pairing code endpoint.
     */
    protected function sendPairingCodeRequest(string $instanceName, string $phone)
    {
        return Http::withHeaders([
            'apikey' => $this->apiKey,
            'Content-Type' => 'application/json'
        ])
            ->timeout(20)
            ->post("{$this->baseUrl}/session/pairing-code/{$instanceName}", [
                'phone' => $phone
            ]);
    }

    /**
     * Determine whether a failed pairing code request should re-create the session and retry.
     */
    protected function shouldRetryPairingRequest(int $statusCode, string $body): bool
    {
        if (in_array($statusCode, [404, 425, 503], true)) {
            return true;
        }

        $lowerBody = strtolower($body);
        foreach (['not found', 'not ready', 'initializing', 'closed', 'no session', 'qr'] as $needle) {
            if (str_contains($lowerBody, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Disconnect/Logout WhatsApp session.
     * Maps to: POST /session/disconnect/{sessionId}
     */
    public function disconnect(string $instanceName): bool
    {
        if ($this->isMock) {
            Log::info("WA-Engine (Mock): Disconnecting {$instanceName}");
            cache()->forget("mock_conn_state_" . $instanceName);
            return true;
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey
            ])
                ->timeout(10)
                ->post("{$this->baseUrl}/session/disconnect/{$instanceName}");

            return $response->successful();
        } catch (Exception $e) {
            Log::error("WA-Engine Disconnect Exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send a WhatsApp message.
     * Maps to: POST /session/send-text/{sessionId}
     */
    public function sendMessage(string $instanceName, string $to, string $message, ?array $quoted = null): array
    {
        if ($this->isMock) {
            Log::info("WA-Engine (Mock): Sending message to {$to}: {$message}");
            return ['success' => true, 'waMessageId' => 'mock_wa_msg_' . uniqid()];
        }

        try {
            $payload = [
                'to' => $to,
                'text' => $message
            ];
            if ($quoted) {
                $payload['quoted'] = $quoted;
            }

            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])
                ->timeout(60)
                // Removed retry to prevent duplicate message sending on slow responses
                ->post("{$this->baseUrl}/session/send-text/{$instanceName}", $payload);

            $data = $response->json();
            if ($response->successful()) {
                $data['success'] = true;
                $data['waMessageId'] = $data['messageId'] ?? $data['waMessageId'] ?? null;
            } else {
                $data['success'] = false;
                $data['error'] = $data['error'] ?? $response->body();
            }

            return $data;
        } catch (Exception $e) {
            Log::error("WA-Engine SendMessage Exception: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Send a WhatsApp media/document message.
     * Maps to: POST /session/send-media/{sessionId}
     */
    public function sendMedia(string $instanceName, string $to, string $url, string $type, ?string $mimeType = null, ?string $fileName = null, ?string $caption = null, ?array $quoted = null): array
    {
        if ($this->isMock) {
            Log::info("WA-Engine (Mock): Sending media to {$to}: {$url} (type: {$type})");
            return ['success' => true, 'waMessageId' => 'mock_wa_media_' . uniqid()];
        }

        try {
            $payload = [
                'to' => $to,
                'url' => $url,
                'type' => $type
            ];
            if ($mimeType) $payload['mimeType'] = $mimeType;
            if ($fileName) $payload['fileName'] = $fileName;
            if ($caption) $payload['caption'] = $caption;
            if ($quoted) $payload['quoted'] = $quoted;

            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])
                ->timeout(120)
                ->post("{$this->baseUrl}/session/send-media/{$instanceName}", $payload);

            $data = $response->json();
            if ($response->successful()) {
                $data['success'] = true;
                $data['waMessageId'] = $data['messageId'] ?? $data['waMessageId'] ?? null;
            } else {
                $data['success'] = false;
                $data['error'] = $data['error'] ?? $response->body();
            }

            return $data;
        } catch (Exception $e) {
            Log::error("WA-Engine SendMedia Exception: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Send a read receipt (mark message as read / blue checkmark).
     * Maps to: POST /session/mark-read/{sessionId}
     */
    public function sendReadReceipt(string $instanceName, string $to, string $messageId): array
    {
        if ($this->isMock) {
            Log::info("WA-Engine (Mock): Mark read for {$to}, msg ID {$messageId}");
            return ['success' => true];
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])
                ->timeout(5)
                ->post("{$this->baseUrl}/session/mark-read/{$instanceName}", [
                    'to' => $to,
                    'messageId' => $messageId
                ]);

            return $response->json() ?? ['success' => $response->successful()];
        } catch (Exception $e) {
            Log::error("WA-Engine sendReadReceipt Exception: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Send presence status update (e.g. typing/composing).
     * Maps to: POST /session/presence/{sessionId}
     */
    public function sendPresenceUpdate(string $instanceName, string $to, string $presence = 'composing'): array
    {
        if ($this->isMock) {
            Log::info("WA-Engine (Mock): Send presence {$presence} to {$to}");
            return ['success' => true];
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])
                ->timeout(5)
                ->post("{$this->baseUrl}/session/presence/{$instanceName}", [
                    'to' => $to,
                    'presence' => $presence
                ]);

            return $response->json() ?? ['success' => $response->successful()];
        } catch (Exception $e) {
            Log::error("WA-Engine sendPresenceUpdate Exception: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
