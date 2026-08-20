<?php

declare(strict_types=1);

namespace App\Domain\Rate\Events;

use App\Domain\Rate\Models\RatePlan;
use App\Domain\Support\DomainEvent;

/**
 * Chantier 16 — Outillage M1 (P1 étape 6 — publication d'un tarif).
 *
 * Émis par `PublishRatePlanAction` après que la garde a confirmé la
 * présence des deux politiques obligatoires. À écouter côté BI pour
 * notifier le revenue manager et côté audit pour tracer le passage à
 * `is_published = true`.
 */
final class RatePlanPublished extends DomainEvent
{
    public function __construct(
        public readonly RatePlan $ratePlan,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
