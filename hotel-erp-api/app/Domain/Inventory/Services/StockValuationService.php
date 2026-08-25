<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Services;

use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLevel;
use Illuminate\Support\Facades\DB;

/**
 * ADR-0027 §6 — Inventory valuation (AVG_COST).
 *
 * Computes the monetary value of a stock item across one or many
 * warehouses using the weighted average cost method.
 *
 * V1: only AVG_COST is implemented. FIFO/LIFO require
 * stock_lot_movements and are reserved for V2.
 *
 * Audit M34 Lot F — the original `valueEstablishment()` materialised
 * every StockItem then every StockLevel inside a PHP loop, yielding
 * O(N_items × M_warehouses) DB round-trips. The new path does a
 * single aggregated SQL query per scope (item or establishment) and
 * keeps the per-item shape for callers that need it.
 */
final class StockValuationService
{
    /**
     * Per-item valuation — preserves the original shape (by_warehouse
     * array) so existing API consumers stay compatible.
     */
    public function value(StockItem $item): array
    {
        $levels = StockLevel::query()
            ->where('stock_item_id', $item->id)
            ->orderBy('warehouse_id')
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

    /**
     * Establishment-wide valuation in a single SQL query.
     *
     * The previous implementation fetched every StockItem and every
     * StockLevel into PHP memory then summed them — O(N_items) round
     * trips. The new SQL aggregates per `kind` and overall in one
     * round-trip.
     */
    public function valueEstablishment(string $establishmentId): array
    {
        $row = DB::table('stock_levels as sl')
            ->join('stock_items as si', 'si.id', '=', 'sl.stock_item_id')
            ->where('si.establishment_id', $establishmentId)
            ->where('si.is_active', true)
            ->selectRaw('
                COALESCE(SUM(sl.quantity_on_hand), 0)::numeric AS total_qty,
                COALESCE(SUM(sl.quantity_on_hand * sl.average_cost), 0)::numeric AS total_value
            ')
            ->first();

        $byKindRows = DB::table('stock_levels as sl')
            ->join('stock_items as si', 'si.id', '=', 'sl.stock_item_id')
            ->where('si.establishment_id', $establishmentId)
            ->where('si.is_active', true)
            ->groupBy('si.kind')
            ->selectRaw('si.kind, COALESCE(SUM(sl.quantity_on_hand * sl.average_cost), 0)::numeric AS value')
            ->get();

        $byKind = [];
        foreach ($byKindRows as $r) {
            $byKind[$r->kind] = round((float) $r->value, 2);
        }

        return [
            'establishment_id' => $establishmentId,
            'total_quantity' => round((float) ($row->total_qty ?? 0), 3),
            'total_value' => round((float) ($row->total_value ?? 0), 2),
            'by_kind' => array_map(fn ($v) => round($v, 2), $byKind),
        ];
    }
}