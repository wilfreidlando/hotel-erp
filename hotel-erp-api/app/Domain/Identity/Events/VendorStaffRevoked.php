<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a vendor staff member is revoked (loses platform
 * admin access). Listeners (typical):
 *   - Revoke all active Sanctum tokens for the user.
 *   - Send a "goodbye" email.
 *   - Audit log entry.
 */
final class VendorStaffRevoked extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly ?VendorRole $previousRole,
        public readonly string $actorId,
    ) {
        parent::__construct('');
    }
}
