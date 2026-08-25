<?php

declare(strict_types=1);

namespace App\Domain\Rate\Exceptions;

use RuntimeException;

/**
 * Chantier 16 — Outillage M1 (P1 étape 6 — un tarif ne peut pas
 * être publié sans politique d'annulation ET de garantie).
 *
 * Levée par `PublishRatePlanAction` si l'une des deux politiques est
 * manquante. Mappée vers `ErrorCode::RATE_PLAN_MISSING_POLICIES`
 * (422) dans `bootstrap/app.php`.
 *
 * Chantier 28 — corrigée : `extends App\Domain\Support\DomainException`
 * référençait une classe qui n'existe nulle part dans le dépôt — toute
 * instanciation échouait avec une erreur PHP fatale (`Error`, pas une
 * exception attrapable par un `catch (\Exception)`), confirmé en
 * tinker. `PublishRatePlanAction` ne pouvait donc jamais refuser
 * proprement une publication sans politiques : elle plantait au lieu
 * de répondre 422. Patron réellement fonctionnel repris de
 * `RatePlanNotFoundException`/`InvoiceImmutableException`.
 *
 * Référence : ADR-0044, M1 étape 6 du processus P1 niveau Établissement.
 */
final class RatePlanMissingPoliciesException extends RuntimeException
{
}
