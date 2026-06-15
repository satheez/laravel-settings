<?php

declare(strict_types=1);

return [
    'connection' => env('LARAVEL_SETTINGS_DB_CONNECTION'),
    'table' => env('LARAVEL_SETTINGS_TABLE', 'settings'),

    'encryption' => [
        'enabled' => env('LARAVEL_SETTINGS_ENCRYPTION_ENABLED', true),
    ],

    'cache' => [
        'enabled' => env('LARAVEL_SETTINGS_CACHE_ENABLED', true),
        'store' => env('LARAVEL_SETTINGS_CACHE_STORE'),
        'prefix' => env('LARAVEL_SETTINGS_CACHE_PREFIX', 'laravel-settings'),
        'ttl' => (int) env('LARAVEL_SETTINGS_CACHE_TTL', 3600),
    ],

    'migration' => [
        'chunk' => (int) env('LARAVEL_SETTINGS_MIGRATION_CHUNK', 500),
    ],
];
