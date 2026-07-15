<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\RoomCategory\Actions\AttachEquipmentAction;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RoomCategory\AttachEquipmentRequest;
use App\Http\Resources\RoomCategory\EquipmentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Equipment attachment for room categories.
 */
final class RoomCategoryEquipmentController extends Controller
{
/**
     * Sync equipment IDs to the room category.
     */
    public function sync(AttachEquipmentRequest $request, string $categoryId, AttachEquipmentAction $action): JsonResponse
    {
        $category = RoomCategory::findOrFail($categoryId);
        $updated = $action->execute($category, $request->validated('equipment_ids'));

        return (new EquipmentResource($updated->equipment))->response();
    }

    /**
     * List equipment attached to a room category.
     */
    public function index(string $categoryId): JsonResponse
    {
        $category = RoomCategory::with('equipment')->findOrFail($categoryId);

        return EquipmentResource::collection($category->equipment)->response();
    }
}
