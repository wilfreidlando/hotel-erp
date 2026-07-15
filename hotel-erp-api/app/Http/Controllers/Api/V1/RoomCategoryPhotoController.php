<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\RoomCategory\Actions\UploadPhotoAction;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\RoomCategory\Models\RoomCategoryPhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RoomCategory\UploadPhotoRequest;
use App\Http\Resources\RoomCategory\RoomCategoryPhotoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;

/**
 * Photo management for room categories.
 */
final class RoomCategoryPhotoController extends Controller
{
/**
     * Upload a new photo for a room category.
     */
    public function store(UploadPhotoRequest $request, string $categoryId, UploadPhotoAction $action): JsonResponse
    {
        $category = RoomCategory::findOrFail($categoryId);
        $photo = $action->execute(
            $category,
            $request->file('photo'),
            (int) $request->validated('display_order', 0),
        );

        return (new RoomCategoryPhotoResource($photo))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Delete a photo from a room category.
     */
    public function destroy(Request $request, string $categoryId, string $photoId): JsonResponse
    {
        $category = RoomCategory::findOrFail($categoryId);
        $photo = $category->photos()->findOrFail($photoId);

        // Remove from S3
        $s3Path = parse_url($photo->s3_url, PHP_URL_PATH);
        Storage::disk('s3')->delete(ltrim($s3Path, '/'));

        $photo->delete();

        return response()->json(null, 204);
    }

    /**
     * Reorder photos (update display_order values).
     */
    public function reorder(Request $request, string $categoryId): JsonResponse
    {
        $request->validate([
            'order' => ['required', 'array'],
            'order.*.id' => ['required', 'integer', 'exists:room_category_photos,id'],
            'order.*.display_order' => ['required', 'integer', 'min:0'],
        ]);

        $category = RoomCategory::findOrFail($categoryId);

        foreach ($request->validated('order') as $item) {
            RoomCategoryPhoto::where('id', $item['id'])
                ->where('room_category_id', $category->id)
                ->update(['display_order' => $item['display_order']]);
        }

        return (new \App\Http\Resources\RoomCategory\RoomCategoryResource($category->fresh('photos')))
            ->response();
    }
}
