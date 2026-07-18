<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a new vendor staff member is created (or an
 * existing user is promoted to vendor). Listeners (typical):
 *   - Send the "Welcome to Maison" email with the role description.
 *   - Audit log entry tagged `origin=vendor_staff_invite`.
 *   - Slack notification in the vendor's #team channel.
 */
final class VendorStaffInvited extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly VendorRole $role,
        public readonly string $actorId,
    ) {
        parent::__construct('');
    }
}
