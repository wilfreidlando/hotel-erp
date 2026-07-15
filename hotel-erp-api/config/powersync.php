<?php

declare(strict_types=1);

return [
    'url' => env('POWERSYNC_URL', 'http://127.0.0.1:8080'),
    'jwt_secret' => env('POWERSYNC_JWT_SECRET', 'dev-powersync-secret-change-in-prod'),
    'jwt_ttl_seconds' => (int) env('POWERSYNC_JWT_TTL_SECONDS', 3600),
    'audience' => env('POWERSYNC_AUDIENCE', 'powersync'),
    'issuer' => env('APP_URL', 'http://localhost'),
];
