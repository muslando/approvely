<?php

return [
    // fake | gemini
    'driver' => env('AI_DRIVER', 'fake'),

    // Total AI requests per day across all users (null = unlimited). Set in production.
    'daily_limit' => env('AI_DAILY_LIMIT') ?: null,

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        // Tried in order; the next one is used when a model is overloaded or times out.
        // Free-tier "flash" models were frequently 503 at build time, "flash-lite" ones answered in 1–4 s.
        'models' => array_values(array_filter(explode(',', (string) env('GEMINI_MODELS', 'gemini-3.5-flash-lite,gemini-3.1-flash-lite')))),
        'timeout' => (int) env('GEMINI_TIMEOUT', 15),
    ],
];
