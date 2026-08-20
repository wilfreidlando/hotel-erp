<?php

declare(strict_types=1);

namespace App\Domain\Rate\Exceptions;

use App\Domain\Support\DomainException;
use Throwable;

/**
 * Chantier 16 — Outillage M1 (P1 étape 6 — un tarif ne peut pas
 * être publié sans politique d'annulation ET de garantie).
 *
 * Levée par `PublishRatePlanAction` (et par `CreateRatePlanAction` /
 * `UpdateRatePlanAction` lors d'une création ou transition vers
 * `is_published = true`) si l'une des deux politiques est manquante.
 *
 * Code HTTP : 422.
 *
 * Référence : ADR-0044, M1 étape 6 du processus P1 niveau Établissement.
 */
final class RatePlanMissingPoliciesException extends DomainException
{
    public function __construct(
        string $message = 'Le tarif ne peut pas être publié sans politique d\'annulation ET de garantie.',
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            userMessage: $message,
            code: 'rate_plan_missing_policies',
            httpStatus: 422,
            previous: $previous,
        );
    }
}
