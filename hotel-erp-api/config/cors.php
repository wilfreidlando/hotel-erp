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
        // Next.js dev server defaults to 3000, but it can fall back
        // to the next free port (3001, 3002, ...) if 3000 is busy.
        // We allow the common dev ports here so the browser doesn't
        // get blocked by CORS preflight failures.
        'http://localhost:3000',
        'http://localhost:3001',
        'http://localhost:3002',
        'http://localhost:3003',
        'http://127.0.0.1:3000',
        'http://127.0.0.1:3001',
        'http://127.0.0.1:3002',
        'http://127.0.0.1:3003',
        'http://localhost:8000',
    ]),

    'allowed_origins_patterns' => [
        // Accept any localhost / 127.0.0.1 port during dev — we
        // already restrict the api group to known routes via the
        // `paths` key, so this loose origin list is safe in dev.
        '#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [
        'X-Request-Id',
    ],

    'max_age' => 86400,

    'supports_credentials' => true,
];
