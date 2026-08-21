<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use RuntimeException;

/**
 * Module 9 — M9-26/M9-27 : « Le statut liste noire du client est
 * vérifié automatiquement à la création de toute réservation [...]
 * La réservation d'un client en liste noire exige une validation
 * managériale explicite, tracée ».
 *
 * Raised by {@see \App\Domain\Reservation\Actions\EnsureGuestNotBlacklistedAction}
 * when the guest attached to the reservation carries
 * `Guest::isBlacklisted()` and no traced managerial waiver
 * (`blacklist_waiver_reason`) has been supplied. Maps to HTTP 422
 * with the stable code `ErrorCode::BLACKLISTED_GUEST` (see
 * `bootstrap/app.php`'s `$domainErrorMap` — same status as the
 * symmetric guarantee case, `GuaranteeRequiredException` /
 * `GUARANTEE_REQUIRED`).
 *
 * Module 24 (Guest profile) owns the blacklist flag
 * (`guests.blacklist_status`), scoped per establishment (M9-28 —
 * `Guest` uses `BelongsToTenant`, never a platform-wide flag).
 */
final class BlacklistedGuestException extends RuntimeException
{
    public function __construct(
        public readonly string $guestId,
        ?string $message = null,
    ) {
        parent::__construct($message ?? sprintf(
            "Guest '%s' is on the establishment's blacklist — booking refused.",
            $guestId,
        ));
    }
}
