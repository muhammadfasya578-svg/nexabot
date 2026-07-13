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
     * @return bool
     */
    public function checkStatus(string $url): bool
    {
        if (empty($url)) {
            return false;
        }

        $cleanUrl = rtrim($url, '/');

        // Check various standard paths for responsiveness
        foreach (['', '/api/tags', '/v1/models'] as $path) {
            try {
                $response = Http::timeout(2)->get($cleanUrl . $path);
                // 2xx, 401 (unauthorized), or 403 (forbidden) means the server is online/active
                if ($response->successful() || $response->status() === 401 || $response->status() === 403) {
                    return true;
                }
            } catch (\Exception $e) {
                // Continue to the next check
            }
        }

        return false;
    }

    /**
     * Get installed models from the local AI server.
     * Supports Ollama (/api/tags), OpenAI Compatible (/v1/models), and Open WebUI (/api/models).
     *
     * @param string $url
     * @return array
     * @throws \Exception
     */
    public function getInstalledModels(string $url): array
    {
        if (empty($url)) {
            throw new \Exception("Server URL is empty.");
        }

        $cleanUrl = rtrim($url, '/');
        $errors = [];

        // 1. Try Ollama tags endpoint
        try {
            $response = Http::timeout(4)->get($cleanUrl . '/api/tags');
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
            $errors[] = "Ollama tags check: " . $e->getMessage();
        }

        // 2. Try OpenAI compatible /v1/models endpoint
        try {
            $response = Http::timeout(4)->get($cleanUrl . '/v1/models');
            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['data']) && is_array($data['data'])) {
                    return collect($data['data'])->map(function ($model) {
                        return [
                            'id' => $model['id'],
                            'name' => $model['id'],
                            'provider' => 'OpenAI Compatible',
                        ];
                    })->toArray();
                }
            }
        } catch (\Exception $e) {
            $errors[] = "OpenAI models check: " . $e->getMessage();
        }

        // 3. Try /api/models (e.g., Open WebUI)
        try {
            $response = Http::timeout(4)->get($cleanUrl . '/api/models');
            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['models']) && is_array($data['models'])) {
                    return collect($data['models'])->map(function ($model) {
                        return [
                            'id' => $model['id'] ?? $model['name'],
                            'name' => $model['name'] ?? $model['id'],
                            'provider' => 'Open WebUI',
                        ];
                    })->toArray();
                }
            }
        } catch (\Exception $e) {
            $errors[] = "Open WebUI models check: " . $e->getMessage();
        }

        Log::warning("AI Server fetch models failed for {$url}: " . implode(' | ', $errors));
        throw new \Exception("Cannot connect or fetch models from local AI Server.");
    }
}
