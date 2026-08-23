<?php

declare(strict_types=1);

namespace App\Domain\Partner\Enums;

/**
 * D-073 (Q2) — les deux pratiques du marché coexistent réellement ;
 * le mode est un attribut du contrat, jamais une règle globale.
 */
enum CommissionMode: string
{
    /** Le partenaire encaisse le client et reverse net de commission. */
    case DEDUCTED = 'deducted';

    /** L'hôtel encaisse le client et facture la commission séparément. */
    case INVOICED = 'invoiced';

    public function label(): string
    {
        return match ($this) {
            self::DEDUCTED => 'Déduite (le partenaire reverse net)',
            self::INVOICED => 'Facturée (l\'hôtel facture la commission)',
        };
    }
}
