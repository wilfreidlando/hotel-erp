<?php

declare(strict_types=1);

namespace App\Domain\Rate\Exceptions;

use RuntimeException;

/**
 * Chantier 28 — M8-15 : « une promotion ne peut faire descendre le prix
 * sous le prix plancher. » Levée quand le sous-total après réduction
 * tombe sous la somme des planchers résolus pour le séjour.
 */
final class PromoCodeFloorViolationException extends RuntimeException
{
}
