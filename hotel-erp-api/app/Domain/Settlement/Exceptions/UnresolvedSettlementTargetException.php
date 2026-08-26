<?php

declare(strict_types=1);

namespace App\Domain\Settlement\Exceptions;

use RuntimeException;

/**
 * Raised when a settlement is requested against a target that cannot
 * be resolved — for example, a `ROOM_CHARGE` sale whose `folio_id` does
 * not point to an open folio, or a `cash` payment attempted without
 * an open cash session.
 *
 * Surfaced as HTTP 422 by the controller layer (`SettlementController`,
 * added in PR #1.3 of the settlement refonte).
 */
final class UnresolvedSettlementTargetException extends RuntimeException
{
    public static function forFolio(string $folioId, string $reason): self
    {
        return new self(
            "Cannot settle against folio {$folioId}: {$reason}."
        );
    }

    public static function forCashSession(string $establishmentId): self
    {
        return new self(
            "Cannot settle in cash: no open cash session for establishment {$establishmentId}."
        );
    }
}
