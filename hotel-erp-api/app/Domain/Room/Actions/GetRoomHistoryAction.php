<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatusHistory;
use Illuminate\Database\Eloquent\Collection;

/**
 * Returns the status-change history for a specific room.
 */
final class GetRoomHistoryAction
{
    /**
     * @return Collection<int, RoomStatusHistory>
     */
    public function execute(Room $room, int $limit = 50): Collection
    {
        return RoomStatusHistory::where('room_id', $room->id)
            ->orderByDesc('changed_at')
            ->limit($limit)
            ->get();
    }
}
