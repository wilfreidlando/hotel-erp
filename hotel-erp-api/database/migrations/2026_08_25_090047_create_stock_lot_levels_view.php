<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M34.4 — `stock_lot_levels` view.
 *
 * Aggregates `stock_lot_movements` to expose, per
 * (establishment, stock_item, lot_reference, expiry_date):
 *   - `quantity_on_hand`   : sum of lot signed quantities (INBOUND
 *                            minus OUTBOUND). `RecordStockMovementAction`
 *                            always pairs a -ve OUTBOUND with a
 *                            matching -ve LOT_MOVEMENT row when the
 *                            operator picks a specific lot — so the
 *                            running sum is the remaining qty.
 *   - `earliest_movement_at` / `latest_movement_at`
 *   - `last_warehouse_id`   : warehouse of the most recent movement
 *                            on this lot (the lot physically lives here)
 *   - `last_movement_id`    : id of the most recent stock_lot_movements
 *                            row (useful for the dashboard widget)
 *
 * Powers the dashboard expiry widget, the FEFO picker, and the
 * per-establishment counters for `expiryStats`. Re-runs cheap because
 * the underlying movements table is indexed on
 * (establishment_id, stock_item_id, lot_reference, expiry_date).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW stock_lot_levels AS
            SELECT
                slm.establishment_id,
                slm.stock_item_id,
                slm.lot_reference,
                slm.expiry_date,
                SUM(slm.quantity)::numeric AS quantity_on_hand,
                COUNT(*) AS movement_count,
                MIN((SELECT sm.occurred_at FROM stock_movements sm WHERE sm.id = slm.movement_id)) AS earliest_movement_at,
                MAX((SELECT sm.occurred_at FROM stock_movements sm WHERE sm.id = slm.movement_id)) AS latest_movement_at,
                (
                    SELECT sm.warehouse_id
                    FROM stock_lot_movements slm2
                    JOIN stock_movements sm ON sm.id = slm2.movement_id
                    WHERE slm2.establishment_id = slm.establishment_id
                      AND slm2.stock_item_id    = slm.stock_item_id
                      AND slm2.lot_reference   = slm.lot_reference
                    ORDER BY sm.occurred_at DESC, sm.id DESC
                    LIMIT 1
                ) AS last_warehouse_id,
                (
                    SELECT sm.id
                    FROM stock_lot_movements slm2
                    JOIN stock_movements sm ON sm.id = slm2.movement_id
                    WHERE slm2.establishment_id = slm.establishment_id
                      AND slm2.stock_item_id    = slm.stock_item_id
                      AND slm2.lot_reference   = slm.lot_reference
                    ORDER BY sm.occurred_at DESC, sm.id DESC
                    LIMIT 1
                ) AS last_movement_id
            FROM stock_lot_movements slm
            GROUP BY
                slm.establishment_id,
                slm.stock_item_id,
                slm.lot_reference,
                slm.expiry_date
            HAVING SUM(slm.quantity) > 0
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS stock_lot_levels');
    }
};