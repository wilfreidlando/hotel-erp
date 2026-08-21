<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Enums;

/**
 * M32 — Account type in the chart of accounts.
 *
 * French PCG classification (Plan Comptable Général):
 *   - ASSET      : actif (classe 2 à 5)
 *   - LIABILITY  : passif (classe 1)
 *   - INCOME     : produits (classe 7)
 *   - EXPENSE    : charges (classe 6)
 *   - EQUITY     : capitaux propres (classe 1)
 */
enum AccountType: string
{
    case ASSET = 'ASSET';
    case LIABILITY = 'LIABILITY';
    case INCOME = 'INCOME';
    case EXPENSE = 'EXPENSE';
    case EQUITY = 'EQUITY';

    /**
     * PCG class prefix → type mapping. Used by the seeder to
     * classify the standard French chart of accounts by code.
     *
     * Accepte `int|string` : PHP convertit automatiquement les clés
     * d'array numérique en entier (`'101000'` → `101000`) lors d'un
     * `foreach`, donc le seeder passe un int alors que la signature
     * déclarait string. Plutôt que d'imposer un cast manuel à
     * l'appelant, on accepte les deux — c'est une fonction utilitaire
     * interne, pas une API publique.
     */
    public static function fromPcgPrefix(int|string $code): self
    {
        $first = (string) $code;
        $prefix = (int) substr(ltrim($first), 0, 1);
        return match (true) {
            $prefix === 1 => self::LIABILITY,  // includes equity at class 1x
            $prefix === 2 => self::ASSET,
            $prefix === 3 => self::ASSET,
            $prefix === 4 => self::LIABILITY,
            $prefix === 5 => self::ASSET,
            $prefix === 6 => self::EXPENSE,
            $prefix === 7 => self::INCOME,
            default => self::EXPENSE,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::ASSET => 'Actif',
            self::LIABILITY => 'Passif',
            self::INCOME => 'Produit',
            self::EXPENSE => 'Charge',
            self::EQUITY => 'Capitaux propres',
        };
    }
}