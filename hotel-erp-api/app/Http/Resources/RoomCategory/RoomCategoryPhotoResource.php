<?php

declare(strict_types=1);

namespace App\Http\Resources\RoomCategory;

use App\Domain\RoomCategory\Models\RoomCategoryPhoto;
use App\Http\Resources\ApiResource;

/**
 * @mixin RoomCategoryPhoto
 */
final class RoomCategoryPhotoResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var RoomCategoryPhoto $this */
        return [
            'id' => $this->id,
            's3_url' => $this->s3_url,
            'display_order' => $this->display_order,
        ];
    }
}
