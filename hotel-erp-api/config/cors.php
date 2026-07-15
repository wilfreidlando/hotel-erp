<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Browsers use CORS to defend against cross-domain attacks. Sanctum's
    | stateful domains list (in `config/sanctum.php`) is authoritative for
    | authenticated SPA/cookie flows; this CORS list governs cross-origin
    | web requests, including the unauthenticated pre-flight probes.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter([
        env('FRONTEND_URL'),
        'http://localhost:3000',
        'http://localhost:8000',
    ]),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [
        'X-Request-Id',
    ],

    'max_age' => 86400,

    'supports_credentials' => true,
];
