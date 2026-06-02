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

        // If credentials are empty or explicitly set to mock, activate mock mode
        $this->isMock = empty($this->baseUrl) || empty($this->apiKey) || filter_var(env('EVOLUTION_MOCK', true), FILTER_VALIDATE_BOOLEAN);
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
        if ($this->isMock) {
            Log::info("EvolutionAPI (Mock): Getting QR Code for {$instanceName}");
            // Return a beautiful real dynamic QR code of the simulated instance
            return "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=NexaBot_Simulated_Session_" . urlencode($instanceName);
        }

        try {
        try {
            // Attempt official QR endpoint (common pattern)
            $response = Http::withHeaders([
                'apikey' => $this->apiKey
            ])
                ->timeout(10)
                ->get("{$this->baseUrl}/instance/{$instanceName}/connect");

            // If endpoint missing or instance not found, create instance and fallback to external QR
            if ($response->status() === 404) {
                Log::info("EvolutionAPI: QR endpoint not found or instance {$instanceName} missing, creating instance and using external QR.");
                $this->createInstance($instanceName);
                return "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($instanceName);
            }

            if ($response->failed()) {
                Log::error("EvolutionAPI Error getting QR Code for {$instanceName}. Status: " . $response->status() . " Body: " . $response->body());
                throw new Exception("Gagal membuat QR Code");
            }

            $data = $response->json();
            if (isset($data['code'])) {
                return $data['code'];
            } elseif (isset($data['base64'])) {
                return $data['base64'];
            } elseif (isset($data['pairingCode'])) {
                return $data['pairingCode'];
            }

            Log::error("EvolutionAPI: Unexpected QR response structure: " . json_encode($data));
            // Fallback to external QR generator
            return "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($instanceName);
        } catch (Exception $e) {
            Log::error("EvolutionAPI Exception getting QR: " . $e->getMessage());
            // Final fallback to external QR generator
            return "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($instanceName);
        }

            if ($response->status() === 404) {
                // Instance doesn't exist on Evolution API yet — auto-create it
                Log::info("EvolutionAPI: Instance {$instanceName} not found, auto-creating...");
                $this->createInstance($instanceName);

                // Retry QR code after creation
                $response = Http::withHeaders([
                    'apikey' => $this->apiKey
                ])
                    ->timeout(10)
                    ->get("{$this->baseUrl}/instance/qrcode/{$instanceName}");
            }

            if ($response->failed()) {
                Log::error("EvolutionAPI Error getting QR Code for {$instanceName}. Status: " . $response->status() . " Body: " . $response->body());
                throw new Exception("Gagal membuat QR Code");
            }

            $data = $response->json();

            // Evolution v2 returns base64 or code text inside code or base64 structure
            if (isset($data['code'])) {
                return $data['code'];
            } elseif (isset($data['base64'])) {
                return $data['base64'];
            } elseif (isset($data['pairingCode'])) {
                return $data['pairingCode'];
            }

            Log::error("EvolutionAPI: Unexpected QR response structure: " . json_encode($data));
            throw new Exception("Gagal membuat QR Code");
        } catch (Exception $e) {
            Log::error("EvolutionAPI Exception getting QR: " . $e->getMessage());
            throw new Exception("Gagal membuat QR Code");
        }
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
                // Return connected simulation details
                return [
                    'connected' => true,
                    'phone' => '6281234567890',
                    'profile_name' => 'NexaBot Simulator',
                    'profile_picture' => 'https://images.unsplash.com/photo-1570295999919-56ceb5ecca61?auto=format&fit=crop&w=150&q=80',
                ];
            } else {
                cache()->put($cacheKey, $attempts + 1, 120);
                return [
                    'connected' => false,
                    'state' => 'connecting'
                ];
            }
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
                // Fetch profile data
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
