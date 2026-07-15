<?php

declare(strict_types=1);

namespace App\Domain\Identity\Policies;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserInvitation;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for UserInvitation operations (Module 4).
 *
 *   - Platform admins can list / view / create / revoke any
 *     invitation across tenants.
 *   - Group admin / establishment admin / manager can list /
 *     view / create / revoke invitations for their own
 *     establishment.
 *   - The "accept" endpoint is public (the token is the proof of
 *     authorisation) and the controller does not gate it on a
 *     policy.
 */
final class InvitationPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    public function view(User $user, UserInvitation $invitation): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $this->isAdminOnEstablishment($user, $invitation->establishment_id);
    }

    public function create(User $user): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $user->userRoles()
            ->whereNull('revoked_at')
            ->whereHas('role', fn ($q) => $q->whereIn('slug', [
                'super_admin',
                'group_admin',
                'establishment_admin',
                'manager',
            ]))
            ->exists();
    }

    public function revoke(User $user, UserInvitation $invitation): bool
    {
        return $this->view($user, $invitation);
    }

    private function isAdminOnEstablishment(User $user, string $establishmentId): bool
    {
        return $user->userRoles()
            ->where('establishment_id', $establishmentId)
            ->whereNull('revoked_at')
            ->whereHas('role', fn ($q) => $q->whereIn('slug', [
                'super_admin',
                'group_admin',
                'establishment_admin',
                'manager',
            ]))
            ->exists();
    }
}
