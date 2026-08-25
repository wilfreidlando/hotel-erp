<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use App\Domain\Inventory\Models\StockItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property StockItem $resource
 */
final class StockItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'sku' => $this->resource->sku,
            'name' => $this->resource->name,
            'description' => $this->resource->description,
            'kind' => $this->resource->kind->value,
            'unit' => $this->resource->unit,
            'category_id' => $this->resource->category_id,
            'default_warehouse_id' => $this->resource->default_warehouse_id,
            'default_supplier_id' => $this->resource->default_supplier_id,
            'tax_id' => $this->resource->tax_id,
            'barcode' => $this->resource->barcode,
            'cost_price' => (string) $this->resource->cost_price,
            'sale_price' => $this->resource->sale_price !== null ? (string) $this->resource->sale_price : null,
            'tax_rate' => (string) $this->resource->tax_rate,
            'min_stock' => (string) $this->resource->min_stock,
            'max_stock' => $this->resource->max_stock !== null ? (string) $this->resource->max_stock : null,
            'reorder_qty' => (string) $this->resource->reorder_qty,
            'valuation_method' => $this->resource->valuation_method,
            'is_perishable' => (bool) $this->resource->is_perishable,
            'default_expiry_date' => $this->resource->default_expiry_date?->toDateString(),
            'track_lots' => (bool) $this->resource->track_lots,
            'allergens' => $this->resource->allergens,
            'is_active' => (bool) $this->resource->is_active,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
