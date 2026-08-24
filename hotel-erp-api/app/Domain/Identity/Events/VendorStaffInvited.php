<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a new vendor staff member is created (or an
 * existing user is promoted to vendor). Listeners (typical):
 *   - Send the "Welcome to Maison" email with the role description.
 *   - Audit log entry tagged `origin=vendor_staff_invite`.
 *   - Slack notification in the vendor's #team channel.
 *
 * SA-É13 : porte le modèle `Role` (catalogue OU personnalisé)
 * plutôt que l'enum `VendorRole` — un rôle personnalisé plateforme
 * n'a pas d'équivalent dans cet enum, et `Role` porte déjà `name`/
 * `description` de façon uniforme pour les deux cas.
 */
final class VendorStaffInvited extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly Role $role,
        public readonly string $actorId,
    ) {
        parent::__construct('');
    }
}
