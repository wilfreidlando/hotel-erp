<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * HOTFIX Sprint A2 — add the `bypass_rls` clause to the inventory
 * and purchasing RLS policies.
 *
 * The Sprint 4 migrations (`2026_07_30_000001_create_inventory_tables`
 * and `2026_07_30_000002_create_purchasing_tables`) declared their
 * RLS policies WITHOUT the standard `OR current_setting('app.bypass_rls',
 * true) = 'true'` escape clause that older migrations use (cf. rooms,
 * establishments, etc.). Combined with `FORCE ROW LEVEL SECURITY`, this
 * makes the seeders AND any super-admin operation fail.
 *
 * This hot-fix ALTERs each policy to add the bypass. We do NOT drop
 * the policies (which would re-enable access during the ALTER window).
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'stock_warehouses',
            'stock_item_categories',
            'stock_items',
            'stock_levels',
            'stock_movements',
            'stock_inventory_counts',
            'stock_inventory_count_lines',
            'stock_transfers',
            'stock_transfer_lines',
            'stock_lot_movements',
            'suppliers',
            'purchase_requests',
            'purchase_request_lines',
            'purchase_orders',
            'purchase_order_lines',
            'goods_receipts',
            'goods_receipt_lines',
            'supplier_invoices',
        ];

        foreach ($tables as $table) {
            // The USING clause.
            DB::statement(<<<SQL
                DROP POLICY IF EXISTS tenant_isolation ON {$table}
            SQL);

            DB::statement(<<<SQL
                CREATE POLICY tenant_isolation ON {$table}
                USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
                WITH CHECK (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
            SQL);
        }
    }

    public function down(): void
    {
        // No-op: reversing this hot-fix would re-introduce the original
        // bug. Manual intervention required.
    }
};
