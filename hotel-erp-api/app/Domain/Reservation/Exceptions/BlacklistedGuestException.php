<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use RuntimeException;

/**
 * Raised when the reservation cannot be created or modified because
 * the guest is flagged as blacklisted (RGPD-aware: only "do not
 * accommodate" flags trigger this, never raw marketing opt-outs).
 *
 * Module 24 (Guest profile) owns the blacklist flag and is not yet
 * built. For now this exception is reserved for the future
 * integration: a no-op stub here lets callers reference the type
 * without dragging in a TODO on every site.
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
