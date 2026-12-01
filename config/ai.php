<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Platform AI Fallback (fixed — not user-configurable)
    |--------------------------------------------------------------------------
    |
    | Used when the user's primary BYOK provider fails or is rate-limited.
    | Supports multiple API key rotation: add comma-separated keys to
    | AI_FALLBACK_API_KEYS, or fall back to GEMINI_API_KEY as primary.
    |
    | circuit_breaker_ttl: seconds a quota-exceeded key is skipped (default 3600 = 1 hour)
    |
    */
    'fallback' => [
        'provider'            => 'google_gemini',
        'model'               => env('AI_FALLBACK_MODEL', env('GEMINI_MODEL', 'gemini-2.0-flash')),
        'api_key'             => env('GEMINI_API_KEY'),
        // Comma-separated list of additional Gemini API keys for rotation.
        // Example: AI_FALLBACK_API_KEYS=AIzaSy...,AIzaSy...
        'api_keys'            => env('AI_FALLBACK_API_KEYS', ''),
        'history_limit'       => (int) env('AI_FALLBACK_HISTORY_LIMIT', 6),
        'max_retries'         => (int) env('AI_FALLBACK_MAX_RETRIES', 1),
        'circuit_breaker_ttl' => (int) env('AI_FALLBACK_CB_TTL', 3600),
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional comma-separated Gemini fallback models (empty = fetch from API)
    |--------------------------------------------------------------------------
    */
    'gemini_models' => array_values(array_filter(array_map('trim', explode(',', (string) env('GEMINI_FALLBACK_MODELS', ''))))),

    'ninerouter' => [
        'base_url' => env('NINEROUTER_BASE_URL', ''),
        'api_key'  => env('NINEROUTER_API_KEY', ''),
    ],

    'local_server' => [
        'default_url' => env('LOCAL_AI_SERVER_URL', 'http://localhost:11434'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Supported Cloud AI (BYOK) Providers (Single Source of Truth)
    |--------------------------------------------------------------------------
    */
    'byok_providers' => [
        'google' => [
            'id' => 'google',
            'name' => 'Google AI Studio (Gemini)',
            'logo' => 'G',
            'bg' => 'bg-blue-50 border border-blue-100 text-blue-600',
            'desc' => 'Google Gemini via a managed cloud endpoint; no URL needed.',
        ],
        'openrouter' => [
            'id' => 'openrouter',
            'name' => 'OpenRouter',
            'logo' => 'OR',
            'bg' => 'bg-indigo-50 border border-indigo-100 text-indigo-600',
            'desc' => 'Connect with OpenRouter using only your API key.',
        ],
    ],
];
