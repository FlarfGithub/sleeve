<?php

return [
    'mode' => env('SLEEVE_AI_MODE', 'mock'),
    'key' => env('FAL_KEY'),
    'access_token' => env('SLEEVE_AI_ACCESS_TOKEN'),
    'editorial_model' => env('FAL_EDITORIAL_MODEL', 'google/gemini-3.5-flash-lite'),
];
