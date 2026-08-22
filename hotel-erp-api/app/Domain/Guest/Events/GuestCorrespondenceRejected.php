<?php

declare(strict_types=1);

namespace App\Domain\Guest\Events;

use App\Domain\Guest\Models\GuestCorrespondenceCluster;
use App\Domain\Support\DomainEvent;

/**
 * Module 24 — un humain a rejeté un cluster proposé : ces fiches ne
 * sont pas la même personne (D-035 §1).
 */
final class GuestCorrespondenceRejected extends DomainEvent
{
    public function __construct(
        public readonly GuestCorrespondenceCluster $cluster,
        public readonly string $actorId,
    ) {
        parent::__construct('');
    }
}
