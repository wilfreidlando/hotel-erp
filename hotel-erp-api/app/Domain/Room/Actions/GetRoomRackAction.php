<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Returns the full room rack — a flat list of all rooms with
 * their current status, ready for the front-desk status board.
 *
 * Grouped by building > floor > wing for display.
 */
final class GetRoomRackAction
{
    /**
     * @return Collection<int, Room>
     */
    public function execute(?string $building = null, ?string $status = null): Collection
    {
        $query = Room::query()
            ->with('category')
            ->orderBy('building')
            ->orderBy('floor')
            ->orderBy('number');

        if ($building !== null) {
            $query->where('building', $building);
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->get();
    }

    /**
     * Returns room rack summary counts per status.
     *
     * @return array<string, int>
     */
    public function summary(?string $building = null): array
    {
        $query = DB::table('rooms')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status');

        if ($building !== null) {
            $query->where('building', $building);
        }

        $rows = $query->get();

        $summary = [];
        foreach (RoomStatus::cases() as $status) {
            $summary[$status->value] = 0;
        }

        foreach ($rows as $row) {
            $summary[$row->status] = (int) $row->count;
        }

        return $summary;
    }

    /**
     * Vol.1 §Module 2 — Cleaning board (état du jour pour la gouvernante).
     * Returns rooms in a housekeeping transition : `vacant_dirty` (sale
     * non commencée) ET `cleaning_in_progress` (ménage en cours —
     * Chantier 17 Vague 2, M2-É3). La gouvernante a besoin de voir les
     * deux : les premières sont son travail à venir, les secondes
     * confirment qu'une tâche a bien été prise en compte.
     *
     * Les chambres occupées, bloquées, hors service et hors d'usage
     * sont exclues — la gouvernante n'agit pas sur les chambres dont
     * le statut n'est pas lié au ménage.
     *
     * Ordre : par bâtiment, par étage, par numéro — c'est le
     * « circuit » physique de la gouvernante.
     *
     * @return Collection<int, Room>
     */
    public function cleaningBoard(?string $building = null): Collection
    {
        $query = Room::query()
            ->with('category')
            ->whereIn('status', [
                RoomStatus::VACANT_DIRTY->value,
                RoomStatus::CLEANING_IN_PROGRESS->value,
            ])
            ->orderBy('building')
            ->orderBy('floor')
            ->orderBy('number');

        if ($building !== null) {
            $query->where('building', $building);
        }

        return $query->get();
    }

    /**
     * Vol.1 §Module 2 — Floor-plan cartography.
     * Returns all rooms with their `floor_plan` coordinates ordered for
     * map rendering.
     *
     * @return Collection<int, Room>
     */
    public function cartography(?string $building = null): Collection
    {
        $query = Room::query()
            ->with('category')
            ->whereNotNull('floor_plan')
            ->orderBy('building')
            ->orderBy('floor')
            ->orderByRaw("(floor_plan->>'x')::float NULLS LAST")
            ->orderByRaw("(floor_plan->>'y')::float NULLS LAST");

        if ($building !== null) {
            $query->where('building', $building);
        }

        return $query->get();
    }
}
