<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use RuntimeException;

/**
 * Chantier 30 — raised when a reservation modification (date change,
 * room change) is refused by the establishment's active
 * `ModificationPolicy` — either the kind of change is disallowed
 * (`allow_date_change`/`allow_room_change`), or the reservation is
 * inside the policy's `min_hours_before_checkin` window. Maps to
 * HTTP 422 with the stable code `MODIFICATION_NOT_ALLOWED`.
 */
final class ModificationNotAllowedException extends RuntimeException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? 'This modification is not allowed by the establishment\'s modification policy.');
    }
}
