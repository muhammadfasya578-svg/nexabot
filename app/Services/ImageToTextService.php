<?php

namespace App\Services;

use App\Services\AI\Providers\GeminiProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ImageToTextService
{
    public function extractTextFromUrl(string $imageUrl): ?string
    {
        if (empty($imageUrl)) {
            return null;
        }

        if ($this->isTesseractAvailable()) {
            $text = $this->extractTextWithTesseract($imageUrl);
            if (!empty($text)) {
                return $text;
            }
        } else {
            Log::info('ImageToTextService: tesseract command not available, falling back to AI-based OCR');
        }

        return $this->extractTextWithAI($imageUrl);
    }

    protected function extractTextWithTesseract(string $imageUrl): ?string
    {
        try {
            $response = Http::timeout(20)->get($imageUrl);
            if (! $response->successful()) {
                Log::warning('ImageToTextService: failed to fetch image for OCR', [
                    'image_url' => $imageUrl,
                    'status' => $response->status(),
                ]);
                return null;
            }

            $imageData = $response->body();
            if (empty($imageData)) {
                return null;
            }

            $extension = $this->resolveImageExtension($imageUrl, $response->header('Content-Type'));
            $tempPath = tempnam(sys_get_temp_dir(), 'img_') . '.' . $extension;
            file_put_contents($tempPath, $imageData);

            $output = $this->runTesseract($tempPath);
            @unlink($tempPath);

            if (empty($output)) {
                return null;
            }

            return $this->normalizeText($output);
        } catch (\Exception $e) {
            Log::warning('ImageToTextService: Tesseract OCR extraction failed', [
                'image_url' => $imageUrl,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    protected function extractTextWithAI(string $imageUrl): ?string
    {
        try {
            $provider = new GeminiProvider();
            $prompt = "Kamu adalah OCR. Ambil teks yang terlihat dalam gambar ini dan kembalikan hanya teks tersebut. Jangan tambahkan penjelasan, opini, atau pemformatan tambahan.";
            $response = $provider->generateResponse($prompt, [], '', 0.0, 120, $imageUrl);
            $text = trim($response['content'] ?? '');
            if (empty($text)) {
                return null;
            }
            return $this->normalizeText($text);
        } catch (\Exception $e) {
            Log::warning('ImageToTextService: AI-based OCR extraction failed', [
                'image_url' => $imageUrl,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    protected function isTesseractAvailable(): bool
    {
        try {
            $result = trim(shell_exec('which tesseract 2>/dev/null'));
            return ! empty($result);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function runTesseract(string $imagePath): ?string
    {
        $escapedPath = escapeshellarg($imagePath);
        $command = "tesseract {$escapedPath} stdout 2>/dev/null";
        $output = shell_exec($command);
        return is_string($output) ? $output : null;
    }

    protected function resolveImageExtension(string $imageUrl, ?string $contentType): string
    {
        if (! empty($contentType)) {
            $mime = strtolower(explode(';', $contentType)[0]);
            return match ($mime) {
                'image/jpeg', 'image/jpg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
                'image/bmp' => 'bmp',
                default => 'jpg',
            };
        }

        $path = parse_url($imageUrl, PHP_URL_PATH) ?: '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']) ? $ext : 'jpg';
    }

    protected function normalizeText(string $text): string
    {
        $text = preg_replace('/\s+/u', ' ', trim($text));
        return trim($text);
    }
}
