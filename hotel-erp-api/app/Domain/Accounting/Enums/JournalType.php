<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Enums;

/**
 * M32 — Accounting journal type.
 *   - SALES     : ventes (invoice issuance)
 *   - PURCHASES : achats (supplier invoices)
 *   - BANK      : mouvements bancaires
 *   - CASH      : mouvements de caisse
 *   - OD        : opérations diverses (ajustements manuels)
 */
enum JournalType: string
{
    case SALES = 'SALES';
    case PURCHASES = 'PURCHASES';
    case BANK = 'BANK';
    case CASH = 'CASH';
    case OD = 'OD';

    public function label(): string
    {
        return match ($this) {
            self::SALES => 'Ventes',
            self::PURCHASES => 'Achats',
            self::BANK => 'Banque',
            self::CASH => 'Caisse',
            self::OD => 'Opérations diverses',
        };
    }
}