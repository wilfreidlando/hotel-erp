<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions;

use App\Domain\RoomCategory\Events\RoomCategoryDeleted;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Support\BaseAction;

/**
 * Soft-deletes a room category.
 */
final class DeleteCategoryAction extends BaseAction
{
    public function execute(RoomCategory $category, string $actorId): bool
    {
        return $this->transaction(function () use ($category, $actorId): bool {
            $deleted = $category->delete();

            if ($deleted) {
                $this->emit(new RoomCategoryDeleted(
                    roomCategory: $category,
                    actorId: $actorId,
                ));
            }

            return $deleted;
        });
    }
}
