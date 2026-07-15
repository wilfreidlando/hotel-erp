<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application. The value is used when the
    | framework needs to place the application's name in a notification or
    | any other location as required by the application or its packages.
    |
    */

    'name' => env('APP_NAME', 'Hotel ERP'),

    'version' => env('APP_VERSION', '0.1.0'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This determines which "groups" of middleware / service
    | providers are enabled for the application. It's used by the
    | `php artisan` command and for other tooling.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command. The URL is also used by the framework in the
    | `X-Request-Id` header and as the JWT issuer (Module 4 PowerSync
    | tokens, ADR-0003/IssuePowerSyncTokenAction).
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),

    'asset_url' => env('ASSET_URL'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | The default timezone of the application. Multi-tenant ERP across
    | continents — each Establishment owns its own IANA timezone (Volume 3
    | §4). This is the **server** timezone, used for log timestamps and
    | process scheduling. The API returns ISO 8601 with the tenant
    | timezone offset in `meta.server_time`.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that is used by
    | the framework to suggest translations. The primary locale is French
    | (per project convention); English is the fallback.
    |
    */

    'locale' => env('APP_LOCALE', 'fr'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'fr_FR'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the storage driver used when
    | Laravel is in maintenance mode. By default, the "file" driver is
    | used; the framework honours the `APP_MAINTENANCE_DRIVER` env var.
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Autoloaded Service Providers
    |--------------------------------------------------------------------------
    |
    | The service providers listed here will be loaded automatically. The
    | domain-specific providers (Notification, Subscription, etc.) are
    | registered per-context. The bootstrap/providers.php provides an
    | alternative, scoped list.
    |
    */

    'providers' => [],

    /*
    |--------------------------------------------------------------------------
    | Application After-Callback Hooks
    |--------------------------------------------------------------------------
    */

    'boot_listeners' => [],

];
