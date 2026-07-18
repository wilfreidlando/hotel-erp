<?php

declare(strict_types=1);

use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Processor\PsrLogMessageProcessor;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Log Channel
    |--------------------------------------------------------------------------
    |
    | In production we write JSON-shaped single lines to stderr so that
    | Docker / our log shippers can ingest them without parsing. The
    | `single` channel writes to storage/logs/laravel.log and is the
    | convenient default for `php artisan` driven sessions.
    |
    */

    'default' => env('LOG_CHANNEL', 'stderr'),

    /*
    |--------------------------------------------------------------------------
    | Deprecations
    |--------------------------------------------------------------------------
    |
    | In the `deprecations` channel we emit Laravel deprecation notices
    | (none currently in Phase 0.A) so that the noise is separated from
    | genuine runtime errors.
    |
    */

    'deprecations' => [
        'channel' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),
        'trace' => env('LOG_DEPRECATIONS_TRACE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Channels
    |--------------------------------------------------------------------------
    |
    | Each channel is a `Monolog` handler wrapped in a Laravel channel.
    | Structured JSON is mandatory in production (ADR-0005, ADR-0007).
    |
    */

    'channels' => [

        'stack' => [
            'driver' => 'stack',
            'channels' => explode(',', (string) env('LOG_STACK', 'single')),
            'ignore_exceptions' => false,
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'stderr' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => StreamHandler::class,
            'formatter' => env('LOG_JSON', 'true') === 'true'
                ? \Monolog\Formatter\JsonFormatter::class
                : \Monolog\Formatter\LineFormatter::class,
            'with' => [
                'stream' => 'php://stderr',
            ],
            'processors' => [
                PsrLogMessageProcessor::class,
            ],
        ],

        // `mail` channel — every dispatch from {@see \App\Support\Mail\MailService}
        // is recorded here (JSON in prod, plain in dev) so we can audit
        // exactly which transactional emails went out and to whom.
        // Operates at info+ level; the channel writes to stderr so the
        // same log pipeline picks it up.
        'mail' => [
            'driver' => 'monolog',
            'level' => 'info',
            'handler' => StreamHandler::class,
            'formatter' => env('LOG_JSON', 'true') === 'true'
                ? \Monolog\Formatter\JsonFormatter::class
                : \Monolog\Formatter\LineFormatter::class,
            'with' => [
                'stream' => 'php://stderr',
            ],
        ],

        'null' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

        'emergency' => [
            'path' => storage_path('logs/laravel.log'),
        ],
    ],

];
