<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | The `web` guard is for browser-driven sessions (Module 4 back-office).
    | The `sanctum` guard drives the `/api/v1/*` endpoints. Terminals
    | authenticate via Sanctum tokens scoped per-terminal (Module 4).
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Every guard defines how users are authenticated for the requests it
    | is responsible for. Multiple guards can be defined and used to
    | authenticate different classes of users.
    |
    | Supported drivers: "web", "sanctum", "passport".
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'sanctum' => [
            'driver' => 'sanctum',
            'provider' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | All Eloquent-backed providers resolve the `App\Models\Authenticatable`
    | (or a subclass). For Phase 0.A we point to `App\Domain\Identity\Models\User`
    | once that model exists; until then a placeholder path that resolves
    | the empty `App\Models\User` shipped with Laravel.
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', \App\Domain\Identity\Models\User::class),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Resetting
    |--------------------------------------------------------------------------
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),
];
