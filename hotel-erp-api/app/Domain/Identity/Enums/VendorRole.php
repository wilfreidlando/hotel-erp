<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

/**
 * Vendor staff roles (Sprint 6B-2).
 *
 * A user with `is_platform_admin = true` AND a non-null
 * `vendor_role` is a member of the Maison team. The role
 * controls which /platform/* sub-routes they can access.
 *
 * `super_admin` can manage every other role. The other roles
 * have read-only access to the parts of the platform that
 * match their function.
 */
enum VendorRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case SALES = 'sales';
    case SUPPORT = 'support';
    case FINANCE = 'finance';
    case ENGINEERING = 'engineering';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super administrateur',
            self::SALES => 'Commercial',
            self::SUPPORT => 'Support client',
            self::FINANCE => 'Finance',
            self::ENGINEERING => 'Ingénierie',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Accès complet à la plateforme — gestion de l\'équipe, billing, support, technique.',
            self::SALES => 'Voit les leads, le pipeline commercial, les KPIs MRR/ARR. Peut créer des démos.',
            self::SUPPORT => 'Voit les tickets clients, peut impersoner un utilisateur, consulte l\'audit log opérationnel.',
            self::FINANCE => 'Voit les subscriptions, les factures, l\'export comptable. Peut suspendre pour non-paiement.',
            self::ENGINEERING => 'Voit l\'audit log, les feature flags, les erreurs. Pas d\'accès billing.',
        };
    }
}
