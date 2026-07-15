<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Lamport clock configuration (ADR-0004)
|--------------------------------------------------------------------------
| Per-establishment logical counter used for offline-first conflict
| resolution. The Redis key prefix is namespaced to avoid collisions
| with other modules sharing the same Redis instance.
|
| Snapshot interval controls how often the server persists the floor
| value back to Postgres. Lower = fewer "warm" cells after a Redis cold
| start, higher = more write traffic on Postgres.
*/

return [
    'prefix' => env('LAMPORT_REDIS_PREFIX', 'lamport:counter'),
    'snapshot_interval_seconds' => (int) env('LAMPORT_SNAPSHOT_INTERVAL_SECONDS', 300),
];
