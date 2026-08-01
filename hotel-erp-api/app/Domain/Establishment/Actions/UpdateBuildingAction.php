<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Models\Building;
use App\Domain\Room\Models\Room;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Module 1 — Update a building.
 *
 * Validates invariants:
 *   - building code unique per establishment (DB constraint)
 *   - building cannot be deleted while rooms still reference it
 */
final class UpdateBuildingAction extends BaseAction
{
    public function execute(string $id, array $data): Building
    {
        return $this->transaction(function () use ($id, $data): Building {
            $building = Building::findOrFail($id);
            if (isset($data['code']) && $data['code'] !== $building->code) {
                $conflict = Building::query()
                    ->where('establishment_id', $building->establishment_id)
                    ->where('code', $data['code'])
                    ->where('id', '!=', $id)
                    ->exists();
                if ($conflict) {
                    throw new RuntimeException("Building code '{$data['code']}' already exists in this establishment.");
                }
            }
            $building->update(array_intersect_key($data, array_flip([
                'code', 'name', 'floors_above_ground', 'floors_below_ground',
                'build_year', 'notes',
            ])));
            return $building->fresh();
        });
    }
}