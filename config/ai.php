<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Platform AI Fallback (fixed — not user-configurable)
    |--------------------------------------------------------------------------
    |
    | Used when the user's primary BYOK provider fails or is rate-limited.
    | Fallback now defaults to a Gemma-based model for better rate-limit resilience.
    |
    */
    'fallback' => [
        'provider' => 'google_gemini',
        'model' => env('AI_FALLBACK_MODEL', env('GEMINI_MODEL', 'gemma-2-9b-it')),
        'api_key' => env('GEMINI_API_KEY'),
        'history_limit' => (int) env('AI_FALLBACK_HISTORY_LIMIT', 6),
        'max_retries' => 3,
    ],
];
