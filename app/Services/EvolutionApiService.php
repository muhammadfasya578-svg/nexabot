<?php

namespace App\Services;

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
        $this->baseUrl = rtrim(config('services.evolution.url', ''), '/');
        $this->apiKey = config('services.evolution.key', '');

        // Use mock only when explicitly enabled.
        $this->isMock = filter_var(env('EVOLUTION_MOCK', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Create a new Evolution API v2 WhatsApp Baileys Instance.
     */
    public function createInstance(string $instanceName): array
    {
        if ($this->isMock) {
            Log::info("EvolutionAPI (Mock): Creating instance {$instanceName}");
            return [
                'success' => true,
                'instance' => [
                    'instanceName' => $instanceName,
                    'status' => 'created'
                ]
            ];
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])
                ->timeout(10)
                ->post("{$this->baseUrl}/instance/create", [
                    'instanceName' => $instanceName,
                    'qrcode' => true,
                    'integration' => 'WHATSAPP-BAILEYS'
                ]);

            if ($response->failed()) {
                Log::error("EvolutionAPI Error: Failed to create instance {$instanceName}. Code: " . $response->status());
                throw new Exception("Server WhatsApp sedang tidak tersedia");
            }

            return $response->json();
        } catch (Exception $e) {
            Log::error("EvolutionAPI Exception: " . $e->getMessage());
            throw new Exception("Server WhatsApp sedang tidak tersedia");
        }
    }

    /**
     * Delete an instance from Evolution API.
     */
    public function deleteInstance(string $instanceName): bool
    {
        if ($this->isMock) {
            Log::info("EvolutionAPI (Mock): Deleting instance {$instanceName}");
            cache()->forget("mock_conn_state_" . $instanceName);
            return true;
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey
            ])
                ->timeout(10)
                ->delete("{$this->baseUrl}/instance/delete/{$instanceName}");

            return $response->successful();
        } catch (Exception $e) {
            Log::error("EvolutionAPI Exception deleting instance: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get instance connect QR code.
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
     * Get instance connect QR or pairing code payload.
     */
    public function getQrPayload(string $instanceName): array
    {
        if ($this->isMock) {
            Log::info("EvolutionAPI (Mock): Getting QR Code payload for {$instanceName}");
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
                ->get("{$this->baseUrl}/instance/qrcode/{$instanceName}");

            if ($response->failed()) {
                if ($response->status() === 404) {
                    $this->createInstance($instanceName);
                    $response = Http::withHeaders([
                        'apikey' => $this->apiKey
                    ])
                        ->timeout(10)
                        ->get("{$this->baseUrl}/instance/qrcode/{$instanceName}");
                }
            }

            if ($response->failed()) {
                Log::error("EvolutionAPI Error getting QR Code payload for {$instanceName}. Status: " . $response->status() . " Body: " . $response->body());
                throw new Exception("Gagal membuat QR Code");
            }

            $data = $response->json();
            $value = null;
            $type = 'image';

            if (isset($data['pairingCode'])) {
                $value = $data['pairingCode'];
                $type = 'code';
            } elseif (isset($data['base64'])) {
                $value = $data['base64'];
                $type = 'image';
            } elseif (isset($data['code'])) {
                $value = $data['code'];
                $type = $this->detectQrType($value);
            } elseif (isset($data['qrcode'])) {
                $value = $data['qrcode'];
                $type = $this->detectQrType($value);
            } elseif (is_string($data)) {
                $value = $data;
                $type = $this->detectQrType($value);
            }

            if (empty($value)) {
                throw new Exception('Unexpected QR response structure');
            }

            return [
                'type' => $type,
                'value' => $value,
            ];
        } catch (Exception $e) {
            Log::error("EvolutionAPI Exception getting QR payload: " . $e->getMessage());
            return [
                'type' => 'image',
                'value' => "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($instanceName)
            ];
        }
    }

    protected function detectQrType(string $value): string
    {
        $trimmed = trim($value);
        if (str_starts_with($trimmed, 'data:') || str_starts_with($trimmed, 'http')) {
            return 'image';
        }

        if (preg_match('/^[0-9A-Z]{1,4}(?:-[0-9A-Z]{1,4})+$/i', $trimmed)) {
            return 'code';
        }

        if (preg_match('/[^A-Za-z0-9+\/\r\n=]/', $trimmed)) {
            return 'code';
        }

        if (strlen($trimmed) > 100) {
            return 'image';
        }

        return 'code';
    }

    /**
     * Check connection state of instance.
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
            return [
                'connected' => false,
                'state' => 'connecting'
            ];
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey
            ])
                ->timeout(5)
                ->get("{$this->baseUrl}/instance/connectionState/{$instanceName}");

            if ($response->failed()) {
                return [
                    'connected' => false,
                    'state' => 'error'
                ];
            }

            $data = $response->json();
            $state = $data['instance']['state'] ?? 'close';

            if ($state === 'open') {
                $profile = $this->getProfile($instanceName);
                return [
                    'connected' => true,
                    'phone' => $profile['phone'] ?? null,
                    'profile_name' => $profile['name'] ?? 'WhatsApp User',
                    'profile_picture' => $profile['picture'] ?? null,
                ];
            }

            return [
                'connected' => false,
                'state' => $state
            ];
        } catch (Exception $e) {
            Log::error("EvolutionAPI Connection Check Exception: " . $e->getMessage());
            return [
                'connected' => false,
                'state' => 'timeout'
            ];
        }
    }

    /**
     * Disconnect/Logout WhatsApp session.
     */
    public function disconnect(string $instanceName): bool
    {
        if ($this->isMock) {
            Log::info("EvolutionAPI (Mock): Disconnecting {$instanceName}");
            cache()->forget("mock_conn_state_" . $instanceName);
            return true;
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey
            ])
                ->timeout(10)
                ->post("{$this->baseUrl}/instance/logout/{$instanceName}");

            return $response->successful();
        } catch (Exception $e) {
            Log::error("EvolutionAPI Disconnect Exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get profile of connected instance.
     */
    public function getProfile(string $instanceName): array
    {
        if ($this->isMock) {
            return [
                'phone' => '6281234567890',
                'name' => 'NexaBot Simulator',
                'picture' => 'https://images.unsplash.com/photo-1570295999919-56ceb5ecca61?auto=format&fit=crop&w=150&q=80',
            ];
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey
            ])
                ->timeout(10)
                ->get("{$this->baseUrl}/instance/profile/{$instanceName}");

            if ($response->failed()) {
                return [];
            }

            $data = $response->json();
            return [
                'phone' => $data['profile']['number'] ?? null,
                'name' => $data['profile']['name'] ?? null,
                'picture' => $data['profile']['profilePictureUrl'] ?? null,
            ];
        } catch (Exception $e) {
            Log::error("EvolutionAPI Get Profile Exception: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Send a WhatsApp message.
     */
    public function sendMessage(string $instanceName, string $to, string $message): array
    {
        if ($this->isMock) {
            Log::info("EvolutionAPI (Mock): Sending message to {$to}: {$message}");
            return ['success' => true];
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])
                ->timeout(10)
                ->post("{$this->baseUrl}/message/sendText/{$instanceName}", [
                    'number' => $to,
                    'text' => $message
                ]);

            return $response->json();
        } catch (Exception $e) {
            Log::error("EvolutionAPI SendMessage Exception: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
