<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions;

use App\Domain\RoomCategory\Models\RoomCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lists room categories for the current establishment with optional
 * filters (status) and room count.
 */
final class GetCategoriesAction
{
    /**
     * @return LengthAwarePaginator<RoomCategory>
     */
    public function execute(?string $status = null, int $perPage = 20): LengthAwarePaginator
    {
        return RoomCategory::query()
            ->when($status !== null, fn (Builder $q) => $q->where('status', $status))
            ->withCount('equipment')
            ->with('photos')
            ->orderBy('name')
            ->paginate($perPage);
    }
}
