<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use RuntimeException;

/**
 * Raised when no room is available for the requested (room category,
 * date range) tuple. Surfaces to the caller with the stable API code
 * `RESERVATION_UNAVAILABLE` (HTTP 409) so the booking engine can
 * surface a rehousing proposal to the guest.
 */
final class ReservationUnavailableException extends RuntimeException
{
    public function __construct(
        public readonly string $roomCategoryId,
        public readonly string $checkInDate,
        public readonly string $checkOutDate,
        ?string $message = null,
    ) {
        parent::__construct($message ?? sprintf(
            "No room available in category '%s' for the stay %s → %s.",
            $roomCategoryId,
            $checkInDate,
            $checkOutDate,
        ));
    }
}
