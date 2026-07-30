<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\Enums\WarehouseKind;
use App\Domain\Inventory\Exceptions\StockWarehouseNotConfiguredException;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockWarehouse;

/**
 * ADR-0027 §3 + ADR-0029 §3 — BAR ↔ KITCHEN segregation.
 *
 * Single source of truth for resolving which warehouse a stock
 * movement must target, given a POS line / minibar consumption /
 * maintenance part.
 *
 * Resolution rules (in order):
 *  1. If station is provided → find warehouse in the same establishment
 *     whose kind matches `WarehouseKind::fromStation($station)`.
 *     Error if none configured.
 *  2. Else if stock_item.default_warehouse_id is set → use it.
 *  3. Else → error.
 */
final class StockConsumptionService
{
    public function resolveTargetWarehouse(
        string $establishmentId,
        ?string $station,
        StockItem $stockItem,
    ): StockWarehouse {
        if ($station !== null && $station !== '') {
            $expectedKind = WarehouseKind::fromStation($station);
            $warehouse = StockWarehouse::query()
                ->where('establishment_id', $establishmentId)
                ->where('kind', $expectedKind->value)
                ->where('is_active', true)
                ->orderBy('created_at')
                ->first();
            if ($warehouse === null) {
                throw new StockWarehouseNotConfiguredException(
                    $stockItem->id,
                    $expectedKind->value,
                );
            }
            return $warehouse;
        }

        if ($stockItem->default_warehouse_id !== null) {
            $warehouse = StockWarehouse::query()
                ->where('id', $stockItem->default_warehouse_id)
                ->where('establishment_id', $establishmentId)
                ->first();
            if ($warehouse !== null && $warehouse->is_active) {
                return $warehouse;
            }
        }

        throw new StockWarehouseNotConfiguredException(
            $stockItem->id,
            $stockItem->default_warehouse_id ? 'unknown' : 'unset',
        );
    }
}
