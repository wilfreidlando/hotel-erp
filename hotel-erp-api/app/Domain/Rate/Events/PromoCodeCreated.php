<?php

declare(strict_types=1);

namespace App\Domain\Rate\Events;

use App\Domain\Rate\Models\PromoCode;
use App\Domain\Support\DomainEvent;

/**
 * Chantier 28 — corrigé : voir la note dans YieldRuleCreated (même
 * défaut, `implements` au lieu d'`extends` une classe abstraite).
 */
final class PromoCodeCreated extends DomainEvent
{
    public function __construct(
        public readonly PromoCode $code,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId !== '' ? $establishmentId : $code->establishment_id);
    }
}
