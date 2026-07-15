<?php

declare(strict_types=1);

namespace App\Http\Resources\Room;

use App\Domain\Room\Models\RoomStatusHistory;
use App\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/**
 * @mixin RoomStatusHistory
 */
final class RoomStatusHistoryResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        /** @var RoomStatusHistory $this */
        return [
            'id' => $this->id,
            'room_id' => $this->room_id,
            'previous_status' => $this->previous_status?->value,
            'new_status' => $this->new_status->value,
            'changed_by_user_id' => $this->changed_by_user_id,
            'terminal_id' => $this->terminal_id,
            'reason' => $this->reason,
            'changed_at' => $this->changed_at?->toIso8601String(),
        ];
    }
}
