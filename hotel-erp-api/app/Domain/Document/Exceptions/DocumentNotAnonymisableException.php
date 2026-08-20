<?php

declare(strict_types=1);

namespace App\Domain\Document\Exceptions;

use RuntimeException;

/**
 * Levée quand une demande d'anonymisation concerne une catégorie non
 * anonymisable (M39-9, M4-26) — facture avec obligation comptable, litige
 * en cours. Doit être explicitement levée côté appelant pour ne pas
 * promettre une anonymisation impossible.
 */
final class DocumentNotAnonymisableException extends RuntimeException
{
    public static function forCategory(string $categoryCode): self
    {
        return new self(sprintf(
            'La catégorie %s n\'est pas anonymisable (obligation légale de conservation).',
            $categoryCode,
        ));
    }
}
