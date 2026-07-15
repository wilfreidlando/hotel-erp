<?php

declare(strict_types=1);

namespace App\Domain\Room\Exceptions;

use RuntimeException;

/**
 * Thrown when a Room status mutation is rejected because the incoming
 * Lamport sequence (or updated_at) is older than the current row —
 * Last-Write-Wins conflict resolution (ADR-0004).
 *
 * This typically means a sync from an offline terminal with stale data
 * arrived after a newer state was already persisted. Surfacing it as an
 * exception lets the API return 409 Conflict and the offline client
 * discard its stale write.
 */
final class RoomStatusStaleConflictException extends RuntimeException
{
}
