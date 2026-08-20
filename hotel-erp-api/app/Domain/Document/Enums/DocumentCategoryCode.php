<?php

declare(strict_types=1);

namespace App\Domain\Document\Enums;

/**
 * Catégories documentaires (M39).
 *
 * L'enum est **fermé** dans son intention mais **évolutif** dans sa
 * livraison : chaque module consommateur qui a besoin d'une nouvelle
 * catégorie ajoute un `case` ici, après décision de la règle
 * d'appartenance (M39-1) et validation produit.
 *
 * L'enum ferme la porte aux fuites cross-tables (un `MorphTo` Eloquent
 * ouvert permet n'importe quel type d'entité ; un enum impose une
 * liste blanche vérifiable). L'ouverture d'une nouvelle catégorie
 * passe par un commit qui ajoute le `case` ET la migration `CHECK`
 * correspondante (cf. migration `2026_08_20_000002_create_documents_table.php`,
 * contrainte `documents_owner_type_check`).
 */
enum DocumentCategoryCode: string
{
    case IDENTITY_DOCUMENT = 'identity_document';
    case SUPPLIER_INVOICE = 'supplier_invoice';

    /**
     * @return list<string>
     */
    public static function seedable(): array
    {
        return [
            self::IDENTITY_DOCUMENT->value,
            self::SUPPLIER_INVOICE->value,
        ];
    }
}
