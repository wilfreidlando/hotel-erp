<?php

declare(strict_types=1);

namespace App\Domain\Guest\Events;

use App\Domain\Guest\Models\GuestCorrespondenceCluster;
use App\Domain\Support\DomainEvent;

/**
 * Module 24 — un humain a validé un cluster de correspondance
 * (D-035 §1/§3). La vue Guest 360° peut désormais le lire.
 */
final class GuestCorrespondenceConfirmed extends DomainEvent
{
    public function __construct(
        public readonly GuestCorrespondenceCluster $cluster,
        public readonly string $actorId,
    ) {
        parent::__construct('');
    }
}
