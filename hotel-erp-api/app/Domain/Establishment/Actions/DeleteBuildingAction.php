<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Models\Building;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Module 1 — Delete a building.
 *
 * Refuses to delete when floors or rooms still reference it. The
 * operator must reassign those first.
 */
final class DeleteBuildingAction extends BaseAction
{
    public function execute(string $id): void
    {
        $this->transaction(function () use ($id): void {
            $building = Building::findOrFail($id);

            $floorCount = $building->floors()->count();
            if ($floorCount > 0) {
                throw new RuntimeException(sprintf(
                    'Cannot delete building %s — %d floors still reference it.',
                    $building->code, $floorCount,
                ));
            }
            $building->delete();
        });
    }
}