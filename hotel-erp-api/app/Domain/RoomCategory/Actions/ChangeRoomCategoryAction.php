<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions;

use App\Domain\Room\Models\Room;
use App\Domain\RoomCategory\Actions\Inputs\ChangeRoomCategoryInput;
use App\Domain\RoomCategory\Events\RoomCategoryChanged;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\RoomCategory\Models\RoomCategoryHistory;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;
use Illuminate\Support\Carbon;

/**
 * Moves a room from one category to another.
 *
 * Vol.1 §Module 3 Règles de gestion:
 *   - "Une chambre physique appartient à une seule catégorie à un
 *     instant donné."    (enforced by replacing the FK)
 *   - "Un changement de catégorie d'une chambre doit conserver
 *    l'historique des tarifs appliqués."   (enforced by writing
 *    a row to room_category_history with the rates in effect
 *    at the time of the move)
 *
 * The action also updates the denormalised `available_rooms` and
 * `total_rooms` counters on both the old and new categories.
 */
final class ChangeRoomCategoryAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(ChangeRoomCategoryInput $input): Room
    {
        return $this->transaction(function () use ($input): Room {
            $room = Room::findOrFail($input->room_id);
            $newCategory = RoomCategory::findOrFail($input->new_category_id);

            $previousCategory = $room->category;
            $previousRate = $previousCategory?->base_rate ?? '0';
            $newRate = $newCategory->base_rate;

            // Update the FK on the room.
            $lamportSeq = $this->lamportClock->next($room->establishment_id, 'rooms');
            $room->room_category_id = $newCategory->id;
            $room->lamport_seq = $lamportSeq;
            $room->synced_at = Carbon::now();
            $room->save();

            // Append to immutable history (Vol.1 Règle de gestion).
            RoomCategoryHistory::create([
                'room_id' => $room->id,
                'establishment_id' => $room->establishment_id,
                'previous_category_id' => $previousCategory?->id,
                'new_category_id' => $newCategory->id,
                'previous_base_rate' => $previousRate,
                'new_base_rate' => $newRate,
                'changed_by_user_id' => $input->actor_id,
                'reason' => $input->reason,
                'changed_at' => Carbon::now(),
            ]);

            // Recompute denormalised counters on both categories.
            $this->recomputeCategoryCounters($previousCategory);
            $this->recomputeCategoryCounters($newCategory);

            $this->emit(new RoomCategoryChanged(
                room: $room->fresh(),
                previousCategory: $previousCategory,
                newCategory: $newCategory,
                previousRate: $previousRate,
                newRate: $newRate,
                actorId: $input->actor_id,
                reason: $input->reason,
            ));

            return $room->fresh();
        });
    }

    private function recomputeCategoryCounters(?RoomCategory $category): void
    {
        if ($category === null) {
            return;
        }
        $total = Room::query()
            ->where('room_category_id', $category->id)
            ->whereNull('deleted_at')
            ->count();
        // Chantier 17 — M2-É1 : « disponible » passe par le contrat
        // `RoomStatus::isAssignable()` (et non par une liste de
        // chaînes dupliquée). Toute évolution future de la règle
        // reste centralisée dans l'enum.
        $available = Room::query()
            ->where('room_category_id', $category->id)
            ->whereNull('deleted_at')
            ->get()
            ->filter(fn (Room $r): bool => $r->status->isAssignable())
            ->count();
        $category->total_rooms = $total;
        $category->available_rooms = $available;
        $category->save();
    }
}
