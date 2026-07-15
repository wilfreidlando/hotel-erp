<?php

declare(strict_types=1);

namespace App\Domain\Integration\Policies;

use App\Domain\Integration\Models\Integration;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Policy for Integration model operations.
 *
 * In Phase 0.B this policy enforces that only users who are members
 * of the establishment can manage its integrations. Admin role check
 * uses the role pivot on user_establishment.
 */
final class IntegrationPolicy
{
    use HandlesAuthorization;

    private const ADMIN_ROLES = ['admin', 'owner', 'super_admin'];

    /**
     * Anyone authenticated and a member of the establishment can list/view integrations.
     */
    public function viewAny(User $user, Integration $integration): bool
    {
        return $this->isMember($user, $integration->establishment_id);
    }

    /**
     * Anyone authenticated and a member of the establishment can view an integration.
     */
    public function view(User $user, Integration $integration): bool
    {
        return $this->isMember($user, $integration->establishment_id);
    }

    /**
     * Only establishment admin/owner members can create integrations.
     */
    public function create(User $user, Integration $integration): bool
    {
        return $this->isAdmin($user, $integration->establishment_id);
    }

    /**
     * Only establishment admin/owner members can update an integration.
     */
    public function update(User $user, Integration $integration): bool
    {
        return $this->isAdmin($user, $integration->establishment_id);
    }

    /**
     * Only establishment admin/owner members can deactivate an integration.
     */
    public function delete(User $user, Integration $integration): bool
    {
        return $this->isAdmin($user, $integration->establishment_id);
    }

    /**
     * Only establishment admin/owner members can test an integration connection.
     */
    public function test(User $user, Integration $integration): bool
    {
        return $this->isAdmin($user, $integration->establishment_id);
    }

    private function isMember(User $user, string $establishmentId): bool
    {
        return $user->establishments()
            ->wherePivot('establishment_id', $establishmentId)
            ->wherePivotNull('left_at')
            ->exists();
    }

    private function isAdmin(User $user, string $establishmentId): bool
    {
        if ($user->is_platform_admin) {
            return true;
        }

        return $user->establishments()
            ->wherePivot('establishment_id', $establishmentId)
            ->wherePivotNull('left_at')
            ->wherePivotIn('role', self::ADMIN_ROLES)
            ->exists();
    }
}
