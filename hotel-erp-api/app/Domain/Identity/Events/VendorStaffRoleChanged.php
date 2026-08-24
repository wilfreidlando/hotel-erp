<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a vendor staff member's role is changed.
 *
 * SA-É13 : `$newRole` porte le modèle `Role` (catalogue ou
 * personnalisé) — voir {@see VendorStaffInvited}. `$previousRole`
 * reste l'ancien enum `VendorRole` (legacy, lu depuis la colonne
 * `users.vendor_role` avant mutation) : NULL si l'utilisateur
 * détenait déjà un rôle personnalisé.
 */
final class VendorStaffRoleChanged extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly ?VendorRole $previousRole,
        public readonly Role $newRole,
        public readonly string $actorId,
    ) {
        parent::__construct('');
    }
}
