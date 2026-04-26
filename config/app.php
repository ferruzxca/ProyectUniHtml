<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'UniVNube'),
    'env' => env('APP_ENV', 'production'),
    'debug' => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
    'url' => rtrim(env('APP_URL', 'http://localhost'), '/'),
    'timezone' => env('APP_TIMEZONE', 'America/Mexico_City'),
    'locale' => env('APP_LOCALE', 'es_MX'),
    'key' => env('APP_KEY', ''),
    'session' => [
        'name' => env('SESSION_NAME', 'univnube_session'),
        'secure' => filter_var(env('SESSION_SECURE', 'true'), FILTER_VALIDATE_BOOL),
        'lifetime' => (int) env('SESSION_LIFETIME', 120),
    ],
    'uploads' => [
        'max_mb' => (int) env('UPLOAD_MAX_MB', 256),
        'video_max_mb' => (int) env('VIDEO_MAX_MB', 512),
    ],
    'mail' => [
        'enabled' => filter_var(env('MAIL_ENABLED', 'false'), FILTER_VALIDATE_BOOL),
        'from' => env('MAIL_FROM', 'no-reply@example.com'),
        'from_name' => env('MAIL_FROM_NAME', 'UniVNube'),
    ],
    'course_video_slots' => [
        1 => 'Introduccion',
        2 => 'Modulo 1',
        3 => 'Modulo 2',
        4 => 'Modulo 3',
        5 => 'Modulo 4',
        6 => 'Cierre',
    ],
];

