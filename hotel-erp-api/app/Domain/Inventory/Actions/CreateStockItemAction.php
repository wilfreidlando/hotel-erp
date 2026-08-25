<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Actions\Inputs\CreateStockItemInput;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use RuntimeException;

/**
 * ADR-0027 — Creates a new stock item in the catalog.
 * SKU is unique per establishment.
 */
final class CreateStockItemAction extends BaseAction
{
    public function execute(CreateStockItemInput $input): StockItem
    {
        return $this->transaction(function () use ($input): StockItem {
            $existing = StockItem::query()
                ->where('establishment_id', $input->establishment_id)
                ->where('sku', $input->sku)
                ->withTrashed()
                ->first();
            if ($existing !== null) {
                throw new RuntimeException(
                    "Stock item SKU '{$input->sku}' already exists in this establishment."
                );
            }

            return StockItem::create([
                'id' => UuidV7::generate(),
                'establishment_id' => $input->establishment_id,
                'sku' => $input->sku,
                'name' => $input->name,
                'description' => $input->description,
                'kind' => $input->kind,
                'unit' => $input->unit,
                'category_id' => $input->category_id,
                'default_warehouse_id' => $input->default_warehouse_id,
                'default_supplier_id' => $input->default_supplier_id,
                'tax_id' => $input->tax_id,
                'barcode' => $input->barcode,
                'cost_price' => $input->cost_price,
                'sale_price' => $input->sale_price,
                'tax_rate' => $input->tax_rate,
                'min_stock' => $input->min_stock,
                'max_stock' => $input->max_stock,
                'reorder_qty' => $input->reorder_qty,
                'valuation_method' => $input->valuation_method,
                'is_perishable' => $input->is_perishable,
                'default_expiry_date' => $input->default_expiry_date,
                'track_lots' => $input->track_lots,
                'allergens' => $input->allergens,
                'is_active' => $input->is_active,
            ]);
        });
    }
}
