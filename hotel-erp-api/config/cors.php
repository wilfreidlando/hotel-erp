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

    // Bug corrigé (18 août 2026) : cette clé était déclarée deux fois —
    // la seconde (vide) écrasait silencieusement celle-ci en PHP, donc le
    // motif ci-dessous n'était JAMAIS appliqué. Un développeur dont le
    // port dev sortait de la liste 3000-3003 en dur ci-dessus (ex. 3100,
    // port déjà pris par un autre projet sur la machine) se heurtait à un
    // CORS refusé sans raison apparente.
    'allowed_origins_patterns' => env('APP_ENV', 'production') === 'production' ? [] : [
        // Accepte n'importe quel port localhost/127.0.0.1 hors production
        // — le groupe api est déjà restreint aux routes connues via la
        // clé `paths`, donc cette liste large est sûre hors prod.
        '#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#',
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [
        'X-Request-Id',
    ],

    'max_age' => 86400,

    'supports_credentials' => true,
];
