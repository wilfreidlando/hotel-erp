<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use RuntimeException;

/**
 * Chantier 4 — M14-16/M14-É6 : « le check-out ne peut être finalisé
 * tant qu'une consommation ou un supplément n'a pas été imputé sur
 * le folio ».
 */
final class UnimputedConsumptionException extends RuntimeException
{
    /**
     * @param list<string> $sources
     */
    public function __construct(public readonly string $reservationId, public readonly array $sources)
    {
        parent::__construct(sprintf(
            "Reservation '%s' has unimputed consumption pending on the folio (%s) — "
            . 'check-out cannot be finalized until each is transferred or cancelled.',
            $reservationId,
            implode(', ', $sources),
        ));
    }
}
