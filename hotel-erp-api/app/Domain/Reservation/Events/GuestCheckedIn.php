<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * HOTFIX-CHECKLIST Sprint HF1bis CK-T1:
 *   Event was referenced by DomainServiceProvider (NotifyOnCheckInCompleted
 *   and CreditLoyaltyPointsAction) but the file didn't exist. Without it,
 *   the housekeeping notification and loyalty points credit never fired.
 */
final class GuestCheckedIn extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $actorId,
        public readonly ?string $roomId = null,
    ) {
        parent::__construct(establishmentId: $reservation->establishment_id);
    }
}