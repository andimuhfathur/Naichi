<?php
return [
    'base_url' => env('NAICHI_AI_BASE_URL', 'http://127.0.0.1:8001'),
    'api_key' => env('NAICHI_AI_API_KEY'),
    'timeout' => (int) env('NAICHI_AI_TIMEOUT', 20),
    'connect_timeout' => (int) env('NAICHI_AI_CONNECT_TIMEOUT', 5),
    'timezone' => 'Asia/Makassar',
];
