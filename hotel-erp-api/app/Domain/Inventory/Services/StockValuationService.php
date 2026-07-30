<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLevel;

/**
 * ADR-0027 §6 — Inventory valuation (AVG_COST).
 *
 * Computes the monetary value of a stock item across one or many
 * warehouses using the weighted average cost method.
 *
 * V1: only AVG_COST is implemented. FIFO/LIFO require
 * stock_lot_movements and are reserved for V2.
 */
final class StockValuationService
{
    public function value(StockItem $item): array
    {
        $levels = StockLevel::query()
            ->where('stock_item_id', $item->id)
            ->get();

        $totalQty = 0.0;
        $totalValue = 0.0;
        $byWarehouse = [];

        foreach ($levels as $level) {
            $qty = (float) $level->quantity_on_hand;
            $avg = (float) $level->average_cost;
            $value = round($qty * $avg, 2);
            $totalQty += $qty;
            $totalValue += $value;
            $byWarehouse[] = [
                'warehouse_id' => $level->warehouse_id,
                'quantity_on_hand' => $qty,
                'average_cost' => $avg,
                'value' => $value,
            ];
        }

        return [
            'stock_item_id' => $item->id,
            'sku' => $item->sku,
            'name' => $item->name,
            'total_quantity' => round($totalQty, 3),
            'total_value' => round($totalValue, 2),
            'by_warehouse' => $byWarehouse,
        ];
    }

    public function valueEstablishment(string $establishmentId): array
    {
        $items = StockItem::query()
            ->where('establishment_id', $establishmentId)
            ->where('is_active', true)
            ->get();

        $totalValue = 0.0;
        $totalQty = 0.0;
        $byKind = [];

        foreach ($items as $item) {
            $valuation = $this->value($item);
            $totalValue += $valuation['total_value'];
            $totalQty += $valuation['total_quantity'];
            $kind = $item->kind->value;
            $byKind[$kind] = ($byKind[$kind] ?? 0.0) + $valuation['total_value'];
        }

        return [
            'establishment_id' => $establishmentId,
            'total_quantity' => round($totalQty, 3),
            'total_value' => round($totalValue, 2),
            'by_kind' => array_map(fn ($v) => round($v, 2), $byKind),
        ];
    }
}
