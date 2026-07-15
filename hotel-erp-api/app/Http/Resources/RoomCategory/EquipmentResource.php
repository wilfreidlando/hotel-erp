<?php

declare(strict_types=1);

namespace App\Http\Resources\RoomCategory;

use App\Domain\RoomCategory\Models\Equipment;
use App\Http\Resources\ApiResource;

/**
 * @mixin Equipment
 */
final class EquipmentResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Equipment $this */
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category' => $this->category,
            'icon' => $this->icon,
        ];
    }
}
