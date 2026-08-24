<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

/**
 * Catalogue fermé des rôles de la plateforme (Super Admin).
 *
 * Source : `docs/02-architecture/permissions.md §4` + ADR-0031 +
 * D-011 (« vendor staff » n'est pas un quatrième acteur — c'est
 * ce catalogue).
 *
 * Invariants :
 *   - Cinq rôles, mutuellement exclusifs (D-011, règle A4bis).
 *     Un membre de l'équipe éditeur en détient exactement un.
 *   - Catalogue fermé. Un besoin non couvert fait évoluer le
 *     catalogue pour tous (D-021), jamais un cas client.
 *   - Le nom de chaque rôle est stable à vie (C2, A5).
 *   - Le slug est la clé utilisée en base de données (colonne
 *     `users.vendor_role`). Le code ne doit JAMAIS employer le
 *     slug en clair — il référence l'enum.
 */
enum VendorRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case COMMERCIAL_EDITOR = 'commercial_editor';
    case SUPPORT_PLATFORM = 'support_platform';
    case FINANCE_EDITOR = 'finance_editor';
    case ENGINEERING_PLATFORM = 'engineering_platform';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super administrateur',
            self::COMMERCIAL_EDITOR => 'Commercial éditeur',
            self::SUPPORT_PLATFORM => 'Support plateforme',
            self::FINANCE_EDITOR => 'Finance éditeur',
            self::ENGINEERING_PLATFORM => 'Ingénierie plateforme',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Administration complète de la plateforme : groupes, plans, souscriptions, validation des établissements, composition de l\'équipe éditeur, configuration globale. Accès support autorisé.',
            self::COMMERCIAL_EDITOR => 'Groupes clients, pipeline, indicateurs business (MRR, ARR), création d\'environnements de démonstration. Pas d\'accès support.',
            self::SUPPORT_PLATFORM => 'Traite les demandes de support client. Consulte le journal d\'audit d\'exploitation. Accès support — c\'est son métier.',
            self::FINANCE_EDITOR => 'Souscriptions, facturation SaaS, relances, export comptable, suspension pour impayé. Pas d\'accès support.',
            self::ENGINEERING_PLATFORM => 'Journal d\'audit technique, indicateurs de fonctionnement, activation de fonctionnalités, diagnostic technique uniquement. Accès support limité au diagnostic.',
        };
    }

    /**
     * ADR-0059/D-076 — un rôle protégé n'est jamais forkable : il
     * détient déjà tout le catalogue de permissions du périmètre, et
     * reste la seule garantie que la plateforme conserve un compte
     * pouvant tout faire, quelle que soit la personnalisation des
     * autres rôles.
     */
    public function isProtected(): bool
    {
        return $this === self::SUPER_ADMIN;
    }

    /**
     * Rôles autorisés à exercer un accès support (D-008, D-012).
     * Source : `permissions.md §8 (A11-A15)` + `niveau-super-admin/README.md §2`.
     */
    public function canExerciseSupportAccess(): bool
    {
        return match ($this) {
            self::SUPER_ADMIN, self::SUPPORT_PLATFORM, self::ENGINEERING_PLATFORM => true,
            self::COMMERCIAL_EDITOR, self::FINANCE_EDITOR => false,
        };
    }

    /**
     * Catalogue des rôles plateforme sous forme de liste stable.
     * Utilisé par les seeders et les formulaires d'invitation.
     *
     * @return list<self>
     */
    public static function catalog(): array
    {
        return [
            self::SUPER_ADMIN,
            self::COMMERCIAL_EDITOR,
            self::SUPPORT_PLATFORM,
            self::FINANCE_EDITOR,
            self::ENGINEERING_PLATFORM,
        ];
    }
}
