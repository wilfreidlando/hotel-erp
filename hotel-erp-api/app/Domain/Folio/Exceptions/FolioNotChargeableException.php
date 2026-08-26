<?php

declare(strict_types=1);

namespace App\Domain\Folio\Exceptions;

use RuntimeException;

/**
 * Raised when a charge is attempted against a folio that is not in a
 * chargeable state.
 *
 * Closes M19-É3 and M20-É5: "ROOM_CHARGE requires a resident customer
 * with an active guarantee". The guard checks three things before
 * accepting a charge:
 *
 *   1. The folio is `OPEN`.
 *   2. The folio is bound to an open reservation with a guarantee
 *      policy that is active at the time of the charge.
 *   3. The folio is not in a frozen / quarantined state (out of scope
 *      for V1 — placeholder for future dispute handling).
 *
 * Surface as HTTP 422 by the controller layer.
 */
final class FolioNotChargeableException extends RuntimeException
{
    public function __construct(
        public readonly string $folioId,
        public readonly string $reason,
    ) {
        parent::__construct(
            "Folio {$folioId} cannot receive charges: {$reason}.",
        );
    }

    public static function notOpen(string $folioId, string $currentStatus): self
    {
        return new self($folioId, "status is {$currentStatus}, expected OPEN");
    }

    public static function noActiveReservation(string $folioId): self
    {
        return new self($folioId, "no active reservation is bound to the folio");
    }

    public static function guaranteeExpired(string $folioId, ?string $until): self
    {
        return new self(
            $folioId,
            "guarantee expired".($until ? " at {$until}" : "")
        );
    }

    public static function noGuarantee(string $folioId): self
    {
        return new self($folioId, "no guarantee policy is configured for the stay");
    }
}
