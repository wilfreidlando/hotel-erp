<?php

declare(strict_types=1);

namespace App\Domain\Rate\Events;

use App\Domain\Rate\Models\YieldRule;
use App\Domain\Support\DomainEvent;

/**
 * Chantier 28 — corrigé : `implements DomainEvent` sur une classe
 * `readonly` — `DomainEvent` est une classe abstraite (non
 * `readonly`), jamais une interface. Toute émission de cet événement
 * échouait avec une erreur fatale PHP (« cannot implement X - it is
 * not an interface »), confirmé en tinker — `CreateYieldRuleAction`
 * n'avait donc jamais pu aboutir, même une fois la résolution de
 * l'établissement corrigée. Patron repris de `RatePlanCreated`.
 */
final class YieldRuleCreated extends DomainEvent
{
    public function __construct(
        public readonly YieldRule $rule,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId !== '' ? $establishmentId : $rule->establishment_id);
    }
}
