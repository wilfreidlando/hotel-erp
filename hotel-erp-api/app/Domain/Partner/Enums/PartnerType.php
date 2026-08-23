<?php

declare(strict_types=1);

namespace App\Domain\Partner\Enums;

/**
 * M12-1 — un partenaire est une agence de voyage, un tour-opérateur
 * ou une entreprise cliente. D-073 : un seul objet `Partner`, typé —
 * ce qui distingue réellement une agence d'une entreprise cliente
 * (l'entreprise consomme et paie à terme, l'agence revend et prélève
 * une commission) est porté par le contrat, pas par la structure.
 */
enum PartnerType: string
{
    case TRAVEL_AGENCY = 'travel_agency';
    case TOUR_OPERATOR = 'tour_operator';
    case CORPORATE = 'corporate';

    public function label(): string
    {
        return match ($this) {
            self::TRAVEL_AGENCY => 'Agence de voyage',
            self::TOUR_OPERATOR => 'Tour-opérateur',
            self::CORPORATE => 'Entreprise cliente',
        };
    }
}
