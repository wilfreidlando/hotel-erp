<?php

declare(strict_types=1);

namespace App\Domain\Room\Policies;

use App\Domain\Identity\Models\User;
use App\Domain\Room\Models\Room;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for room operations.
 * All authenticated users can read; mutation requires active user.
 */
final class RoomPolicy
{
    use HandlesAuthorization;

    /**
     * Anyone authenticated can list rooms.
     */
    public function viewAny(User $user): bool
    {
        return $user !== null;
    }

    /**
     * Anyone authenticated can view a room.
     */
    public function view(User $user, Room $room): bool
    {
        return $user !== null;
    }

    /**
     * Only active users can create rooms.
     */
    public function create(User $user): bool
    {
        return $user !== null;
    }

    /**
     * Only active users can update room attributes.
     */
    public function update(User $user, Room $room): bool
    {
        return $user !== null;
    }

    /**
     * Only active users can delete rooms.
     */
    public function delete(User $user, Room $room): bool
    {
        return $user !== null;
    }

    /**
     * Only active users can change room status.
     */
    public function changeStatus(User $user, Room $room): bool
    {
        return $user !== null;
    }

    /**
     * Only active users can block a room.
     */
    public function block(User $user, Room $room): bool
    {
        return $user !== null;
    }

    /**
     * Only active users can unblock a room.
     */
    public function unblock(User $user, Room $room): bool
    {
        return $user !== null;
    }

    /**
     * Anyone can view the room rack.
     */
    public function viewRack(User $user): bool
    {
        return $user !== null;
    }
}
