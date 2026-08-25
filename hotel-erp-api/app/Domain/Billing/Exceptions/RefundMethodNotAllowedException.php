<?php

declare(strict_types=1);

namespace App\Domain\Billing\Exceptions;

use RuntimeException;

/**
 * Chantier 30 (25 août 2026) — M6-É1 : `RefundPolicy.allowed_refund_methods`,
 * quand configurée, restreint les moyens autorisés pour un
 * remboursement (ex. jamais d'espèces au-delà d'un certain montant).
 * Absent ou vide = permissif, aucune restriction — même patron que
 * les autres politiques du Chantier 30 (Garantie, Modification).
 */
final class RefundMethodNotAllowedException extends RuntimeException
{
    public function __construct(public readonly string $method, public readonly array $allowedMethods)
    {
        parent::__construct(sprintf(
            "Refund method '%s' is not allowed by this establishment's refund policy (allowed: %s).",
            $method,
            implode(', ', $allowedMethods),
        ));
    }
}
