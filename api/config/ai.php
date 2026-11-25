<?php

return [
    // fake | gemini
    'driver' => env('AI_DRIVER', 'fake'),

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL') ?: 'gemini-flash-latest',
        'timeout' => (int) env('GEMINI_TIMEOUT', 20),
    ],
];
