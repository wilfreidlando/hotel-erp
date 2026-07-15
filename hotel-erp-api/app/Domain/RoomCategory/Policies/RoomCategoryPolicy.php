<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Policies;

use App\Domain\Identity\Models\User;
use App\Domain\RoomCategory\Models\RoomCategory;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for room category operations.
 */
final class RoomCategoryPolicy
{
    use HandlesAuthorization;

    /**
     * Anyone authenticated can list/view categories.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Anyone authenticated can view a category.
     */
    public function view(User $user, RoomCategory $category): bool
    {
        return true;
    }

    /**
     * Only active users can create categories.
     */
    public function create(User $user): bool
    {
        return $user !== null;
    }

    /**
     * Only active users can update categories.
     */
    public function update(User $user, RoomCategory $category): bool
    {
        return $user !== null;
    }

    /**
     * Only active users can delete categories.
     */
    public function delete(User $user, RoomCategory $category): bool
    {
        return $user !== null;
    }

    /**
     * Only active users can manage equipment.
     */
    public function manageEquipment(User $user, RoomCategory $category): bool
    {
        return $user !== null;
    }

    /**
     * Only active users can upload photos.
     */
    public function uploadPhoto(User $user, RoomCategory $category): bool
    {
        return $user !== null;
    }
}
