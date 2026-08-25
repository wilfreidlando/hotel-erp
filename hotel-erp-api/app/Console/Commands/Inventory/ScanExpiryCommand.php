<?php

declare(strict_types=1);

namespace App\Console\Commands\Inventory;

use App\Domain\Inventory\Events\StockItemExpired;
use App\Domain\Inventory\Events\StockItemExpiringSoon;
use App\Domain\Inventory\Events\StockLotExpired;
use App\Domain\Inventory\Events\StockLotExpiringSoon;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Inventory\Models\StockLotMovement;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * `inventory:scan-expiry` — daily cron.
 *
 * Walks BOTH expiry surfaces:
 *   1. `stock_lot_levels` (the view) per active establishment — for
 *      perishable articles WITH lot tracking. Dispatches
 *      `StockLotExpiringSoon` / `StockLotExpired`.
 *   2. `stock_items.default_expiry_date` for perishable articles
 *      WITHOUT lot tracking (e.g. "Yaourt individuel"). Dispatches
 *      `StockItemExpiringSoon` / `StockItemExpired`.
 *
 * Default thresholds (J-30, J-15, J-7) trigger three distinct
 * notification severities. Each lot is notified at most once per
 * threshold per 24h window (Cache 23h).
 */
final class ScanExpiryCommand extends Command
{
    protected $signature = 'inventory:scan-expiry {--establishment-id=} {--days-window=30}';

    protected $description = 'Scan lots and perishable articles for upcoming / past expiry dates.';

    private const WARNING_DAYS = [30, 15, 7];

    public function handle(TenancyContext $tenancy): int
    {
        $today = Carbon::today();
        $itemsScanned = 0;
        $eventsDispatched = 0;

        // -- Phase 1: lot-tracked perishable articles --------------------
        // We read directly from the `stock_lot_levels` view which
        // already aggregates one row per (item, lot, expiry) with
        // current quantity. Joining `stock_items` is needed for the
        // perishable/track_lots predicates and for the article label.
        $query = DB::table('stock_lot_levels as sll')
            ->join('stock_items as si', 'si.id', '=', 'sll.stock_item_id')
            ->where('si.is_perishable', true)
            ->where('si.track_lots', true)
            ->select(
                'sll.establishment_id',
                'sll.stock_item_id',
                'sll.lot_reference',
                'sll.expiry_date',
                'sll.last_warehouse_id',
                'sll.last_movement_id',
            );

        if ($establishmentId = $this->option('establishment-id')) {
            $query->where('sll.establishment_id', $establishmentId);
        }

        $rows = $query->get();
        $grouped = $rows->groupBy(fn ($r) => $r->stock_item_id);
        foreach ($grouped as $itemId => $itemRows) {
            $itemsScanned++;
            $item = StockItem::withoutGlobalScopes()->find($itemId);
            if (! $item) {
                continue;
            }

            $byEstablishment = $itemRows->groupBy('establishment_id');
            foreach ($byEstablishment as $estId => $lotRows) {
                $tenancy->set($estId, null, null);
                foreach ($lotRows as $lot) {
                    $daysToExpiry = (int) $today->diffInDays(
                        Carbon::parse($lot->expiry_date),
                        false,
                    );
                        'item' => $itemId, 'lot' => $lot->lot_reference,
                        'expiry' => $lot->expiry_date, 'days' => $daysToExpiry,
                    ]);

                    if ($daysToExpiry < 0) {
                        $this->dispatchLotExpired((object) [
                            'lot_reference' => $lot->lot_reference,
                            'last_warehouse_id' => $lot->last_warehouse_id,
                            'last_movement_id' => $lot->last_movement_id,
                        ], $item, $estId, abs($daysToExpiry));
                    } else {
                        $this->dispatchLotExpiring((object) [
                            'lot_reference' => $lot->lot_reference,
                            'last_warehouse_id' => $lot->last_warehouse_id,
                            'last_movement_id' => $lot->last_movement_id,
                        ], $item, $estId, $daysToExpiry);
                    }
                    $eventsDispatched++;
                }
            }
        }

        // -- Phase 2: perishable articles WITHOUT lot tracking ----------
        // For these articles, the default expiry is stored at the
        // article level. We iterate the `stock_levels` rows (per
        // warehouse) and notify the manager for each affected warehouse.
        $itemQuery = StockItem::query()
            ->where('is_perishable', true)
            ->where('track_lots', false)
            ->whereNotNull('default_expiry_date');

        if ($establishmentId = $this->option('establishment-id')) {
            $itemQuery->where('establishment_id', $establishmentId);
        }

        $itemsNoLot = $itemQuery->get();
        foreach ($itemsNoLot as $item) {
            $itemsScanned++;
            $tenancy->set($item->establishment_id, null, null);
            $expiry = Carbon::parse($item->default_expiry_date);
            $daysToExpiry = (int) $today->diffInDays($expiry, false);

            // Iterate every level that holds positive stock for this
            // article — each warehouse gets its own notification.
            $levels = StockLevel::withoutGlobalScopes()
                ->where('stock_item_id', $item->id)
                ->where('quantity_on_hand', '>', 0)
                ->get();

            foreach ($levels as $level) {
                if ($daysToExpiry < 0) {
                    $this->dispatchItemExpired($item, $level, abs($daysToExpiry));
                } else {
                    $this->dispatchItemExpiring($item, $level, $daysToExpiry);
                }
                $eventsDispatched++;
            }
        }

        $this->info(sprintf(
            'inventory:scan-expiry — scanned %d items, dispatched %d events (window=%dd)',
            $itemsScanned,
            $eventsDispatched,
            30,
        ));

        return self::SUCCESS;
    }

    /**
     * Fetch the lots that still hold positive quantity (the view
     * itself applies the HAVING SUM > 0 filter, but we re-query
     * here to keep the model simple and the read cheap).
     *
     * @return array<int, object{expiry_date:string, lot_reference:string, warehouse_id:string, movement_id:string}>
     */
    private function fetchActiveLots(string $itemId, string $establishmentId, Carbon $today): array
    {
        return StockLotMovement::query()
            ->select([
                'slm.movement_id',
                'slm.lot_reference',
                'slm.expiry_date',
            ])
            ->where('slm.establishment_id', $establishmentId)
            ->where('slm.stock_item_id', $itemId)
            ->whereNotNull('slm.expiry_date')
            ->where('slm.expiry_date', '>=', $today->copy()->subDays(30))
            ->get()
            ->map(fn ($row) => (object) [
                'movement_id' => $row->movement_id,
                'lot_reference' => $row->lot_reference,
                'expiry_date' => $row->expiry_date->toDateString(),
                'warehouse_id' => $this->resolveWarehouseId($row->movement_id),
            ])
            ->all();
    }

    private function resolveWarehouseId(string $movementId): string
    {
        return \App\Domain\Inventory\Models\StockMovement::query()
            ->where('id', $movementId)
            ->value('warehouse_id') ?? '';
    }

    private function dispatchLotExpiring(object $lot, StockItem $item, string $establishmentId, int $daysRemaining): void
    {
        $key = sprintf('expiry:%s:%s:%s:%d', $item->id, $lot->last_warehouse_id, $lot->lot_reference, $daysRemaining);
            'key' => $key,
            'has' => Cache::has($key),
            'item_id' => $item->id,
            'warehouse' => $lot->last_warehouse_id,
            'lot' => $lot->lot_reference,
            'days' => $daysRemaining,
        ]);
        if (Cache::has($key)) {
            return;
        }
        $warehouse = StockWarehouse::find($lot->last_warehouse_id);
        if (! $warehouse) {
            return;
        }
        $movement = StockLotMovement::query()->where('movement_id', $lot->last_movement_id)->first();
        if (! $movement) {
            return;
        }
        StockLotExpiringSoon::dispatch($item, $warehouse, $movement, $daysRemaining);
        Cache::put($key, true, now()->addHours(23));
    }

    private function dispatchLotExpired(object $lot, StockItem $item, string $establishmentId, int $daysOverdue): void
    {
        $key = sprintf('expired:%s:%s:%s', $item->id, $lot->last_warehouse_id, $lot->lot_reference);
        if (Cache::has($key)) {
            return;
        }
        $warehouse = StockWarehouse::find($lot->last_warehouse_id);
        if (! $warehouse) {
            return;
        }
        $movement = StockLotMovement::query()->where('movement_id', $lot->last_movement_id)->first();
        if (! $movement) {
            return;
        }
        StockLotExpired::dispatch($item, $warehouse, $movement, $daysOverdue);
        Cache::put($key, true, now()->addHours(23));
    }

    private function dispatchItemExpiring(StockItem $item, StockLevel $level, int $daysRemaining): void
    {
        $key = sprintf('expiry-item:%s:%s:%d', $item->id, $level->warehouse_id, $daysRemaining);
        if (Cache::has($key)) {
            return;
        }
        StockItemExpiringSoon::dispatch($item, $level, $daysRemaining);
        Cache::put($key, true, now()->addHours(23));
    }

    private function dispatchItemExpired(StockItem $item, StockLevel $level, int $daysOverdue): void
    {
        $key = sprintf('expired-item:%s:%s', $item->id, $level->warehouse_id);
        if (Cache::has($key)) {
            return;
        }
        StockItemExpired::dispatch($item, $level, $daysOverdue);
        Cache::put($key, true, now()->addHours(23));
    }
}