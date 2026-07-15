<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions;

use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\RoomCategory\Models\RoomCategoryPhoto;
use App\Domain\Support\BaseAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Uploads a photo for a room category and saves the S3 URL in the
 * room_category_photos table.
 *
 * The `establishment_id` is set explicitly on the new photo row
 * (defensive): the `BelongsToTenant` trait would inject it from
 * the TenancyContext during `creating`, but writing it in the
 * action makes the tenant scope visible at the call site and
 * survives any future change to the trait.
 */
final class UploadPhotoAction extends BaseAction
{
    public function execute(
        RoomCategory $category,
        UploadedFile $file,
        int $displayOrder = 0,
    ): RoomCategoryPhoto {
        return $this->transaction(function () use ($category, $file, $displayOrder): RoomCategoryPhoto {
            $path = $file->store(
                path: "room-categories/{$category->id}",
                options: 's3',
            );

            $s3Url = Storage::disk('s3')->url($path);

            $photo = RoomCategoryPhoto::create([
                'room_category_id' => $category->id,
                'establishment_id' => $category->establishment_id,
                's3_url' => $s3Url,
                'display_order' => $displayOrder,
            ]);

            // Also keep S3 URL in the JSON photos array (legacy)
            $photos = $category->photos ?? [];
            $photos[] = $s3Url;
            $category->update(['photos' => $photos]);

            return $photo;
        });
    }
}
