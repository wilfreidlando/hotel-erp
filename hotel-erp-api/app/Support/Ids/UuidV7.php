<?php

declare(strict_types=1);

namespace App\Support\Ids;

use Illuminate\Support\Str;
use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

/**
 * Thin wrapper around `Str::uuid7()` enforcing the ADR-0003 contract:
 * every primary key in the system is a UUID v7, never v4. The façade
 * pattern keeps a single edit point if we ever swap implementations.
 *
 * Why UUID v7?
 *  - Time-ordered bits prefix the ID → cursor pagination by `id`
 *    matches pagination by `created_at` (cheaper indexes, easier
 *    offline-sync pagination).
 *  - Client-side generation, zero DB round-trip.
 *  - Native Postgres `uuid` storage — no schema migration.
 */
final class UuidV7
{
    private function __construct()
    {
    }

    public static function fresh(): string
    {
        return Str::uuid7()->toString();
    }

    /**
     * Alias for fresh() — older call sites in models and factories
     * use generate(). Kept for backward compat (87+ occurrences).
     * Prefer fresh() in new code.
     */
    public static function generate(): string
    {
        return self::fresh();
    }

    public static function isValid(string $candidate): bool
    {
        if (! Uuid::isValid($candidate)) {
            return false;
        }

        return Uuid::fromString($candidate)->getVersion() === 7;
    }

    /**
     * Coerce a candidate into a UUID v7 string or throw.
     */
    public static function coerce(string $candidate): string
    {
        if (! self::isValid($candidate)) {
            throw new InvalidArgumentException(
                sprintf('Expected UUID v7, got "%s".', $candidate)
            );
        }

        return strtolower($candidate);
    }
}
