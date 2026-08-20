<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions;

use App\Domain\RoomCategory\Models\Equipment;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Support\BaseAction;

/**
 * Syncs equipment items attached to a room category.
 *
 * Uses `syncWithPivotValues()` so that the `establishment_id` is
 * stamped on every pivot row (ADR-0002). The PostgreSQL RLS policy
 * on `room_category_equipment` then enforces the same isolation
 * at the DB layer (defense in depth).
 */
final class AttachEquipmentAction extends BaseAction
{
    /**
     * @param  int[]  $equipmentIds
     */
    public function execute(RoomCategory $category, array $equipmentIds): RoomCategory
    {
        // Verify all IDs exist
        $validIds = Equipment::whereIn('id', $equipmentIds)->pluck('id')->all();

        $category->equipment()->syncWithPivotValues($validIds, [
            'establishment_id' => $category->establishment_id,
        ]);

        return $category->fresh(['equipment']);
    }
}
