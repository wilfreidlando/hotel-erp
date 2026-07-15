<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Broadcaster
    |--------------------------------------------------------------------------
    |
    | The default broadcaster is responsible for pushing events to the
    | appropriate client. Laravel Reverb is used for websockets to the
    | back-office interfaces (online only — offline terminals sync via
    | PowerSync instead).
    |
    */

    'default' => env('BROADCAST_CONNECTION', 'reverb'),

    /*
    |--------------------------------------------------------------------------
    | Connection List
    |--------------------------------------------------------------------------
    |
    | Each connection is keyed by name and may be selected per-channel.
    |
    | Supported drivers: "reverb", "pusher", "ably", "log", "null".
    |
    */

    'connections' => [

        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY', 'local-key'),
            'secret' => env('REVERB_APP_SECRET', 'local-secret'),
            'app_id' => env('REVERB_APP_ID', 'hotel-erp-local'),
            'options' => [
                'host' => env('REVERB_HOST', 'localhost'),
                'port' => env('REVERB_PORT', 8081),
                'scheme' => env('REVERB_SCHEME', 'http'),
                'useTLS' => env('REVERB_SCHEME', 'http') === 'https',
            ],
            'client_options' => [
                // Guzzle client options. Used for fan-out and healthcheck.
            ],
        ],

        'log' => [
            'driver' => 'log',
            'channel' => env('BROADCAST_LOG_CHANNEL', 'stack'),
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
