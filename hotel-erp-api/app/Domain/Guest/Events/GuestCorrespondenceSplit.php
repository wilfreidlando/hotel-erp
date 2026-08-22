<?php

declare(strict_types=1);

namespace App\Domain\Guest\Events;

use App\Domain\Support\DomainEvent;

/**
 * Module 24 — dé-fusion (D-035 §4) : une fiche est retirée d'un
 * cluster de correspondance, toujours possible et tracée.
 */
final class GuestCorrespondenceSplit extends DomainEvent
{
    public function __construct(
        public readonly string $clusterId,
        public readonly string $guestId,
        public readonly string $actorId,
        public readonly string $reason,
    ) {
        parent::__construct('');
    }
}
