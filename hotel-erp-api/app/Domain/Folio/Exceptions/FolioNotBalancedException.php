<?php

declare(strict_types=1);

namespace App\Domain\Folio\Exceptions;

use App\Domain\Configuration\Models\Currency;
use RuntimeException;

final class FolioNotBalancedException extends RuntimeException
{
    /**
     * Chantier 3 (23 août 2026) — le nombre de décimales est une
     * propriété de la devise (M8-É2/M30-14), jamais la constante `2` :
     * un solde en franc CFA n'a pas de sous-unité. `$establishmentId`
     * permet de résoudre la devise réelle (`Currency::resolveFor()`,
     * même mécanisme que `CreateInvoiceAction`) au lieu de formater en
     * dur. Ce message reste destiné aux journaux/appelants qui ne
     * mappent pas le code `FOLIO_NOT_BALANCED` vers un texte métier —
     * l'écran back-office/Terminal traduit déjà ce code, voir
     * `folio/hooks.ts`.
     */
    public static function forFolio(string $folioId, int $balanceCents, string $currency, string $establishmentId): self
    {
        $decimals = Currency::resolveFor($establishmentId, $currency)->decimal_places;

        return new self(sprintf(
            'Folio %s cannot be closed: balance is %s %s (must be zero).',
            $folioId,
            number_format($balanceCents / 100, $decimals, '.', ' '),
            $currency,
        ));
    }
}