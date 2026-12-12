<?php

return [
    'mode' => env('SLEEVE_AI_MODE', 'mock'),
    'key' => env('FAL_KEY'),
    'workspace' => array_map('trim', explode(',', (string) env('SLEEVE_AI_WORKSPACE_PROVIDERS', ''))),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    'groq_model' => env('GROQ_STT_MODEL', 'whisper-large-v3-turbo'),
    'access_token' => env('SLEEVE_AI_ACCESS_TOKEN'),
    'editorial_model' => env('FAL_EDITORIAL_MODEL', 'google/gemini-3.5-flash-lite'),
];
