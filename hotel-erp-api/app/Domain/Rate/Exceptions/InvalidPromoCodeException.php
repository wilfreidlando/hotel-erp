<?php

declare(strict_types=1);

namespace App\Domain\Rate\Exceptions;

use RuntimeException;

/**
 * Chantier 28 — M8-14/M8-É11 : un code promotionnel fourni au devis ou
 * à la création d'une réservation, mais invalide pour ce séjour —
 * introuvable, inactif, expiré, hors quota, durée de séjour ou montant
 * minimum non atteints, ou hors périmètre (plan tarifaire/catégorie).
 *
 * `extends RuntimeException` directement — pas la classe
 * `App\Domain\Support\DomainException` utilisée par
 * `RatePlanMissingPoliciesException`/`RoomWithoutStructureException` :
 * cette classe **n'existe nulle part dans le dépôt**, son
 * `use`+`extends` fait planter (`Error`, pas une exception attrapable
 * par un `catch (\Exception)`) toute action qui tente d'instancier une
 * de ces deux exceptions (confirmé en tinker, Chantier 28 — sujet à
 * traiter avec M8-É9 au Lot 3, hors périmètre de ce fichier). Patron
 * réellement fonctionnel repris ici : `RatePlanNotFoundException`,
 * `InvoiceImmutableException`, `UnimputedConsumptionException`, toutes
 * `extends RuntimeException`, mappées vers leur code HTTP dans
 * `bootstrap/app.php` (`$domainErrorMap`).
 */
final class InvalidPromoCodeException extends RuntimeException
{
}
