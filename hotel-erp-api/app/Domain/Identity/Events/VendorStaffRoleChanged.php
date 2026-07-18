<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a vendor staff member's role is changed.
 */
final class VendorStaffRoleChanged extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly ?VendorRole $previousRole,
        public readonly VendorRole $newRole,
        public readonly string $actorId,
    ) {
        parent::__construct('');
    }
}
