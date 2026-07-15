<?php

declare(strict_types=1);

namespace App\Domain\Room\Exceptions;

use RuntimeException;

/**
 * Thrown when a room is moved to OUT_OF_ORDER without providing
 * the mandatory reason and expected return date.
 *
 * Vol.1 §Module 2 Règle de gestion:
 *   "Le passage au statut 'Hors service' nécessite un motif
 *    obligatoire et une date de retour prévisionnelle."
 */
final class OutOfOrderReasonRequiredException extends RuntimeException
{
}
