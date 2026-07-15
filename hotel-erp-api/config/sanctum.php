<?php

declare(strict_types=1);

use Laravel\Sanctum\Sanctum;

return [
    'stateful' => explode(',', (string) env('SANCTUM_STATEFUL_DOMAINS', 'localhost,localhost:3000,127.0.0.1,127.0.0.1:3000')),
    'guard' => ['web'],
    'expiration' => null,
    'token_lifetime_user_days' => (int) env('SANCTUM_TOKEN_LIFETIME_USER_DAYS', 7),
    'token_lifetime_terminal_days' => (int) env('SANCTUM_TOKEN_LIFETIME_TERMINAL_DAYS', 365),
    'middleware' => [
        'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
        'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
        'validate_csrf_token' => Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ],
];
