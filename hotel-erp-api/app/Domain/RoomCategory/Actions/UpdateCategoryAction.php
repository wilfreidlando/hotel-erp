<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions;

use App\Domain\RoomCategory\Actions\Inputs\UpdateCategoryInput;
use App\Domain\RoomCategory\Events\RoomCategoryUpdated;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Support\BaseAction;

/**
 * Updates an existing room category.
 */
final class UpdateCategoryAction extends BaseAction
{
    public function execute(RoomCategory $category, UpdateCategoryInput $input): RoomCategory
    {
        return $this->transaction(function () use ($category, $input): RoomCategory {
            $category->fill(array_filter([
                'name' => $input->name,
                'description' => $input->description,
                'commercial_description' => $input->commercial_description,
                'standard_capacity' => $input->standard_capacity,
                'base_rate' => $input->base_rate,
                'photos' => $input->photos,
                'status' => $input->status,
            ], static fn ($v) => $v !== null));

            $category->save();

            $this->emit(new RoomCategoryUpdated(
                roomCategory: $category,
                actorId: $input->actor_id,
            ));

            return $category;
        });
    }
}
