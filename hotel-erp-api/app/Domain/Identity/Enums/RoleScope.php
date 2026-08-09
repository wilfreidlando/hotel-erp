<?php

declare(strict_types=1);

namespace App\Domain\Identity\Enums;

/**
 * Périmètre d'un rôle ou d'une permission.
 *
 * Source : ADR-0031 (séparation structurelle) + ADR-0032 (RBAC
 * granulaire) + D-006 (trois niveaux d'autorité).
 *
 * Invariant : un rôle ou une permission n'a **qu'un seul**
 * périmètre. Aucun rôle cross-portal. La vérification du scope
 * est faite côté service (`PermissionChecker`) et côté enum.
 */
enum RoleScope: string
{
    case PLATFORM = 'platform';
    case GROUP = 'group';
    case ESTABLISHMENT = 'establishment';

    public function label(): string
    {
        return match ($this) {
            self::PLATFORM => 'Plateforme (Super Admin)',
            self::GROUP => 'Groupe (siège client)',
            self::ESTABLISHMENT => 'Établissement (exploitation)',
        };
    }

    /**
     * Préfixe de slug pour ce périmètre.
     * Utilisé par l'enum Permission pour dériver son scope.
     */
    public function slugPrefix(): string
    {
        return $this->value;
    }
}
