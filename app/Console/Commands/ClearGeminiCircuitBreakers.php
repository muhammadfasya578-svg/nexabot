<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearGeminiCircuitBreakers extends Command
{
    protected $signature   = 'gemini:clear-circuit-breakers';
    protected $description = 'Clear all Gemini circuit breaker cache entries so quota-limited keys are retried.';

    public function handle(): int
    {
        $keysToCheck = array_filter(array_unique([
            config('ai.fallback.api_key'),
            config('services.gemini.api_key'),
            ...array_map('trim', explode(',', config('ai.fallback.api_keys', ''))),
        ]));

        if (empty($keysToCheck)) {
            $this->warn('No API keys found in config.');
            return self::FAILURE;
        }

        $cleared = 0;
        foreach ($keysToCheck as $key) {
            $suffix   = substr($key, -8);
            $cacheKey = 'gemini_cb:' . $suffix;
            $existed  = Cache::has($cacheKey);
            Cache::forget($cacheKey);

            $status = $existed ? '<info>cleared</info>' : 'not set';
            $this->line("  Key ...{$suffix} → {$status}");
            if ($existed) $cleared++;
        }

        $this->info("Done. {$cleared} circuit breaker(s) cleared.");
        $this->line('');
        $this->line('Current fallback model: <comment>' . config('ai.fallback.model', 'gemini-2.0-flash') . '</comment>');

        return self::SUCCESS;
    }
}
