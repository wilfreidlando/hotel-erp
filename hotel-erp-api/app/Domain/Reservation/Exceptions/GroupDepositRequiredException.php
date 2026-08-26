<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Exceptions;

use RuntimeException;

/**
 * ADR-0063 / M12 — « conditions de paiement spécifiques » d'une
 * `GroupBookingPolicy` : un dépôt d'un pourcentage du total estimé du
 * groupe est requis avant que la réservation de groupe ne puisse être
 * créée, dès que `min_rooms_for_group_rate` est atteint. Levée par
 * `CreateGroupReservationAction` — toute la transaction (mère et
 * filles) est annulée, la création entière échoue plutôt que de
 * laisser un groupe non garanti.
 */
final class GroupDepositRequiredException extends RuntimeException
{
    public function __construct(
        public readonly string $requiredAmount,
        public readonly string $currency,
        public readonly string $providedAmount,
    ) {
        parent::__construct(sprintf(
            "This group booking requires a deposit of %s %s (got %s) before it can be created.",
            $requiredAmount,
            $currency,
            $providedAmount,
        ));
    }
}
