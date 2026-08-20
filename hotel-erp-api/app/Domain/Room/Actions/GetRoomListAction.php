<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Returns a paginated, filterable list of rooms.
 */
final class GetRoomListAction
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function execute(
        array $filters = [],
        int $perPage = 20,
    ): LengthAwarePaginator {
        $query = Room::query()
            ->with(['category' => fn ($q) => $q->withCount('equipment')])
            ->orderBy('building')
            ->orderBy('floor')
            ->orderBy('number');

        if (! empty($filters['building'])) {
            $query->where('building', $filters['building']);
        }

        if (! empty($filters['floor'])) {
            $query->where('floor', (int) $filters['floor']);
        }

        if (! empty($filters['wing'])) {
            $query->where('wing', $filters['wing']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['bed_type'])) {
            $query->where('bed_type', $filters['bed_type']);
        }

        if (! empty($filters['room_category_id'])) {
            $query->where('room_category_id', $filters['room_category_id']);
        }

        if (! empty($filters['available'])) {
            // Chantier 17 — M2-É1 : « disponible » passe par le contrat
            // `RoomStatus::isAssignable()` plutôt que par une liste de
            // chaînes dupliquée. Single source of truth dans l'enum.
            $query->whereIn('status', array_map(
                fn (RoomStatus $s): string => $s->value,
                array_filter(RoomStatus::cases(), fn (RoomStatus $s): bool => $s->isAssignable()),
            ));
        }

        return $query->paginate(min($perPage, 100));
    }
}
