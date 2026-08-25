<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use App\Domain\Inventory\Models\EstablishmentInventorySettings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property EstablishmentInventorySettings $resource
 */
final class EstablishmentInventorySettingsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'establishment_id' => $this->resource->establishment_id,
            'allow_negative_purchase_receipt' => (bool) $this->resource->allow_negative_purchase_receipt,
            'allow_negative_sale_consumption' => (bool) $this->resource->allow_negative_sale_consumption,
            'allow_negative_minibar_consumption' => (bool) $this->resource->allow_negative_minibar_consumption,
            'allow_negative_maintenance_consumption' => (bool) $this->resource->allow_negative_maintenance_consumption,
            'allow_negative_room_service_consumption' => (bool) $this->resource->allow_negative_room_service_consumption,
            'allow_negative_housekeeping_consumption' => (bool) $this->resource->allow_negative_housekeeping_consumption,
            'allow_negative_wastage' => (bool) $this->resource->allow_negative_wastage,
            'allow_negative_return_to_supplier' => (bool) $this->resource->allow_negative_return_to_supplier,
            'inventory_variance_justification_threshold' => (string) $this->resource->inventory_variance_justification_threshold,
        ];
    }
}