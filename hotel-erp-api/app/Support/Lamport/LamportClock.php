<?php

declare(strict_types=1);

namespace App\Support\Lamport;

use Illuminate\Contracts\Redis\Connection;
use Illuminate\Database\ConnectionInterface;

/**
 * Per-establishment Lamport clock counter (ADR-0004).
 *
 * Why a scalar Lamport clock per establishment instead of `updated_at`?
 *   - Tablet wall clocks drift. Two terminals offline can disagree by
 *     hours. Last-Write-Wins on `updated_at` is unrecoverable when the
 *     clocks are wrong.
 *   - A scalar counter is incremented atomically on the server (one
 *     INCR) and replicated as-is to the client. The client only needs
 *     to keep the last value it received + its own local increments.
 *
 * Counter key shape (Redis):  <prefix>:<establishment_id>[:<scope>]
 *
 * Cold-start guarantee:
 *   On Redis cold-start, the helper falls back to the highest
 *   `lamport_seq` row in Postgres for that establishment. The warm
 *   path is a single INCR.
 */
final class LamportClock
{
    public function __construct(
        private readonly string $redisPrefix,
        private readonly ConnectionInterface $db,
        private readonly Connection $redis,
    ) {}

    /**
     * Atomically allocate the next sequence number for an establishment
     * and an optional counter scope (e.g. a table name).
     *
     * Returns the value to write into the row's `lamport_seq` column.
     * Must be called BEFORE writing the row — never persist with an
     * old or guessed value.
     */
    public function next(string $establishmentId, string $scope = 'global'): int
    {
        $key = $this->key($establishmentId, $scope);

        $value = (int) $this->redis->incr($key);

        // Defensive: if a Redis restart erased the counter, we may
        // hand out a value already used by a row in Postgres. Lift
        // the floor to (current persisted max) + 1.
        $floorKey = sprintf('%s:floor:%s', $this->redisPrefix, $key);
        $floor = (int) ($this->redis->get($floorKey) ?? 0);

        if ($value <= $floor) {
            $value = (int) $this->redis->incrby($key, $floor - $value + 1);
        }

        // Slow path: hydrate from Postgres if Redis was cold.
        if ($value === 1) {
            $persisted = (int) $this->db->table('lamport_counters')
                ->where('establishment_id', $establishmentId)
                ->where('scope', $scope)
                ->value('current_seq');

            if ($persisted > $value) {
                $value = (int) $this->redis->incrby($key, $persisted - $value + 1);
            }

            $this->redis->set($floorKey, (string) $value);
        }

        return $value;
    }

    private function key(string $establishmentId, string $scope): string
    {
        return $scope === 'global'
            ? sprintf('%s:%s', $this->redisPrefix, $establishmentId)
            : sprintf('%s:%s:%s', $this->redisPrefix, $establishmentId, $scope);
    }
}
