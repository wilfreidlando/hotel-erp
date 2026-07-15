<?php

declare(strict_types=1);

namespace App\Http\Resources\Room;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Collection wrapper for RoomRackResource.
 */
final class RoomRackResourceCollection extends ResourceCollection
{
    public $collects = RoomRackResource::class;

    public function toArray($request): array
    {
        return $this->collection->toArray();
    }
}
