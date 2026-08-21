<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Policies;

use App\Domain\Establishment\Models\Brand;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Services\PermissionChecker;
use Illuminate\Auth\Access\HandlesAuthorization;

final class BrandPolicy
{
    use HandlesAuthorization;

    public function __construct(
        private readonly PermissionChecker $checker,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    public function view(User $user, Brand $brand): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return UserEstablishment::query()
            ->join('establishments', 'establishments.id', '=', 'user_establishment.establishment_id')
            ->where('user_establishment.user_id', $user->id)
            ->where('establishments.group_id', $brand->group_id)
            ->whereNull('user_establishment.left_at')
            ->exists();
    }

    public function create(User $user): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $this->checker->can($user, Permission::GROUP_BRAND_CREATE);
    }

    public function update(User $user, Brand $brand): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $this->checker->can($user, Permission::GROUP_BRAND_UPDATE, $brand->group_id);
    }

    public function delete(User $user, Brand $brand): bool
    {
        if ($user->isPlatformAdmin()) {
            return true;
        }

        return $this->checker->can($user, Permission::GROUP_BRAND_DELETE, $brand->group_id);
    }
}
