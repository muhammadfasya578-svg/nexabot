<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiServerService
{
    /**
     * Check if the local AI server is online.
     *
     * @param string $url
     * @param string|null $apiKey
     * @return bool
     */
    public function checkStatus(string $url, ?string $apiKey = null): bool
    {
        if (empty($url)) {
            return false;
        }

        $cleanUrl = rtrim($url, '/');
        $baseUrl = preg_replace('/\/v1$/i', '', $cleanUrl);

        // Check various standard paths for responsiveness
        $testUrls = array_unique([
            $cleanUrl,
            $baseUrl . '/api/tags',
            $cleanUrl . '/models',
            $baseUrl . '/v1/models',
            $baseUrl . '/api/models',
        ]);

        foreach ($testUrls as $targetUrl) {
            try {
                $req = Http::timeout(3);
                if (!empty($apiKey)) {
                    $req = $req->withHeaders(['Authorization' => "Bearer {$apiKey}"]);
                }
                $response = $req->get($targetUrl);
                // 2xx, 401 (unauthorized), or 403 (forbidden) means the server is online/active
                if ($response->successful() || $response->status() === 401 || $response->status() === 403) {
                    return true;
                }
            } catch (\Exception $e) {
                // Continue to next check
            }
        }

        return false;
    }

    /**
     * Get installed models from the local AI server.
     * Supports Ollama (/api/tags), OpenAI Compatible (/v1/models), and Open WebUI (/api/models).
     *
     * @param string $url
     * @param string|null $apiKey
     * @return array
     * @throws \Exception
     */
    public function getInstalledModels(string $url, ?string $apiKey = null): array
    {
        if (empty($url)) {
            throw new \Exception("Server URL is empty.");
        }

        $cleanUrl = rtrim($url, '/');
        $baseUrl = preg_replace('/\/v1$/i', '', $cleanUrl);
        $errors = [];

        $headers = [];
        if (!empty($apiKey)) {
            $headers['Authorization'] = "Bearer {$apiKey}";
        }

        // 1. Try Ollama tags endpoint
        foreach ([$baseUrl . '/api/tags', $cleanUrl . '/api/tags'] as $targetUrl) {
            try {
                $response = Http::withHeaders($headers)->timeout(4)->get($targetUrl);
                if ($response->successful()) {
                    $data = $response->json();
                    if (isset($data['models']) && is_array($data['models'])) {
                        return collect($data['models'])->map(function ($model) {
                            return [
                                'id' => $model['name'],
                                'name' => $model['name'],
                                'provider' => 'Ollama',
                            ];
                        })->toArray();
                    }
                }
            } catch (\Exception $e) {
                $errors[] = "Ollama tags check ({$targetUrl}): " . $e->getMessage();
            }
        }

        // 2. Try OpenAI compatible /v1/models endpoint
        foreach ([$cleanUrl . '/models', $baseUrl . '/v1/models'] as $targetUrl) {
            try {
                $response = Http::withHeaders($headers)->timeout(4)->get($targetUrl);
                if ($response->successful()) {
                    $data = $response->json();
                    $modelsList = $data['data'] ?? $data['models'] ?? null;
                    if (is_array($modelsList)) {
                        return collect($modelsList)->map(function ($model) {
                            $id = $model['id'] ?? $model['name'] ?? 'unknown';
                            return [
                                'id' => $id,
                                'name' => $id,
                                'provider' => 'OpenAI Compatible',
                            ];
                        })->toArray();
                    }
                }
            } catch (\Exception $e) {
                $errors[] = "OpenAI models check ({$targetUrl}): " . $e->getMessage();
            }
        }

        // 3. Try /api/models (e.g., Open WebUI)
        foreach ([$baseUrl . '/api/models', $cleanUrl . '/api/models'] as $targetUrl) {
            try {
                $response = Http::withHeaders($headers)->timeout(4)->get($targetUrl);
                if ($response->successful()) {
                    $data = $response->json();
                    $modelsList = $data['models'] ?? $data['data'] ?? null;
                    if (is_array($modelsList)) {
                        return collect($modelsList)->map(function ($model) {
                            $id = $model['id'] ?? $model['name'] ?? 'unknown';
                            return [
                                'id' => $id,
                                'name' => $model['name'] ?? $id,
                                'provider' => 'Open WebUI',
                            ];
                        })->toArray();
                    }
                }
            } catch (\Exception $e) {
                $errors[] = "Open WebUI models check ({$targetUrl}): " . $e->getMessage();
            }
        }

        Log::warning("AI Server fetch models failed for {$url}: " . implode(' | ', $errors));
        throw new \Exception("Cannot connect or fetch models from AI Server.");
    }
}
