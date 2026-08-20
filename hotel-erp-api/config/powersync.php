<?php

declare(strict_types=1);

return [
    'url' => env('POWERSYNC_URL', 'http://127.0.0.1:8080'),
    'jwt_secret' => env('POWERSYNC_JWT_SECRET', 'dev-powersync-secret-change-in-prod'),
    'jwt_ttl_seconds' => (int) env('POWERSYNC_JWT_TTL_SECONDS', 3600),
    'audience' => env('POWERSYNC_AUDIENCE', 'powersync'),
    'issuer' => env('APP_URL', 'http://localhost'),
    // Doit correspondre exactement au `kid` déclaré dans le JWKS statique
    // de docker/powersync/service.yaml (`client_auth.jwks.keys[0].kid`).
    // Sans ce header, le service PowerSync rejette tout token (erreur
    // PSYNC_S2101 « no key matched the token KID ») — trouvé le 18 août
    // 2026 en testant réellement la chaîne d'authentification.
    'jwt_kid' => env('POWERSYNC_JWT_KID', 'hotel-erp-api-hs256'),
];
