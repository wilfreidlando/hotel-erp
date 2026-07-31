<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module 34 — Stocks (Inventory) — tables foundation.
 *
 * Multi-magasin strict avec ségrégation BAR / KITCHEN. Toutes les
 * tables supportent RLS via ADR-0002. Modèle append-only pour les
 * mouvements (single source of truth = SUM des mouvements).
 *
 * Tables:
 *  - stock_warehouses
 *  - stock_item_categories
 *  - stock_items
 *  - stock_levels
 *  - stock_movements
 *  - stock_inventory_counts
 *  - stock_inventory_count_lines
 *  - stock_transfers
 *  - stock_lot_movements
 */
return new class extends Migration {
    public function up(): void
    {
        // ============================================================
        // 1. Warehouses — entrepôts physiques
        // ============================================================
        Schema::create('stock_warehouses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('code', 32);
            $table->string('name', 128);
            $table->string('kind', 24)->index(); // KITCHEN | BAR | PASTRY | ECONOMAT | TECHNIQUE | MINIBAR_STOCK | OTHER
            $table->string('address', 512)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ============================================================
        // 2. Item categories — hiérarchique
        // ============================================================
        Schema::create('stock_item_categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('parent_id')->nullable();
            $table->string('code', 32);
            $table->string('name', 128);
            $table->string('kind', 24)->index(); // FOOD | BEVERAGE | CONSUMABLE | SPARE_PART | LINEN | OTHER
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            // Self-FK `parent_id → stock_item_categories.id` is added
            // BELOW in a Schema::table block. Same fix as Sprint 0.5
            // reservations hot-fix: Postgres cannot resolve a self-FK
            // before the PK on `id` is committed inside the same tx.
            $table->unique(['establishment_id', 'code']);
        });

        // HOTFIX Sprint A2 — self-referencing FK added after the
        // CREATE TABLE completes (PK on `id` is now committed).
        Schema::table('stock_item_categories', function (Blueprint $table): void {
            $table->foreign('parent_id')
                ->references('id')->on('stock_item_categories')
                ->nullOnDelete();
        });

        // ============================================================
        // 3. Stock items — catalogue articles
        // ============================================================
        Schema::create('stock_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('category_id')->nullable();
            $table->uuid('default_warehouse_id')->nullable();
            $table->uuid('default_supplier_id')->nullable();
            $table->uuid('tax_id')->nullable();
            $table->string('sku', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->string('kind', 24)->index(); // FOOD | BEVERAGE | CONSUMABLE | SPARE_PART | LINEN | OTHER
            $table->string('unit', 16)->default('UNIT'); // KG | G | L | CL | UNIT | BOTTLE | CASE | HOUR | OTHER
            $table->string('barcode', 64)->nullable()->index();
            $table->decimal('cost_price', 12, 4)->default(0);
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->decimal('tax_rate', 5, 4)->default(0);
            $table->decimal('min_stock', 12, 3)->default(0);
            $table->decimal('max_stock', 12, 3)->nullable();
            $table->decimal('reorder_qty', 12, 3)->default(0);
            $table->string('valuation_method', 16)->default('AVG_COST');
            $table->boolean('is_perishable')->default(false);
            $table->boolean('track_lots')->default(false);
            $table->json('allergens')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('category_id')
                ->references('id')->on('stock_item_categories')
                ->nullOnDelete();
            $table->unique(['establishment_id', 'sku']);
        });

        // ============================================================
        // 4. Stock levels — niveau par (item, warehouse)
        // ============================================================
        Schema::create('stock_levels', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('stock_item_id');
            $table->uuid('warehouse_id');
            $table->decimal('quantity_on_hand', 12, 3)->default(0);
            $table->decimal('quantity_reserved', 12, 3)->default(0);
            $table->decimal('average_cost', 12, 4)->default(0);
            $table->timestamp('last_movement_at')->nullable();
            $table->timestamp('last_counted_at')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->cascadeOnDelete();
            $table->foreign('warehouse_id')
                ->references('id')->on('stock_warehouses')
                ->cascadeOnDelete();
            $table->unique(['stock_item_id', 'warehouse_id']);
            $table->index(['establishment_id', 'warehouse_id']);
        });

        // ============================================================
        // 5. Stock movements — journal append-only
        // ============================================================
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('stock_item_id');
            $table->uuid('warehouse_id');
            $table->string('type', 32)->index(); // PURCHASE_RECEIPT | SALE_CONSUMPTION | MINIBAR_CONSUMPTION | MAINTENANCE_CONSUMPTION | TRANSFER_OUT | TRANSFER_IN | INVENTORY_ADJUSTMENT | WASTAGE | RETURN_TO_SUPPLIER | OPENING_BALANCE
            $table->decimal('quantity', 12, 3); // signed (positive = IN, negative = OUT)
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->string('source_type', 32)->nullable()->index(); // pos_sale | minibar_consumption | maintenance_ticket | purchase_order_receipt | inventory_count | stock_transfer
            $table->uuid('source_id')->nullable();
            $table->string('reason', 255)->nullable();
            $table->uuid('stock_operation_id')->unique(); // idempotency key
            $table->uuid('actor_user_id')->nullable();
            $table->uuid('terminal_id')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->boolean('created_offline')->default(false);
            $table->bigInteger('lamport_seq')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->uuid('reversed_by_movement_id')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->cascadeOnDelete();
            $table->foreign('warehouse_id')
                ->references('id')->on('stock_warehouses')
                ->cascadeOnDelete();
            $table->index(['establishment_id', 'stock_item_id', 'occurred_at']);
            $table->index(['establishment_id', 'warehouse_id', 'occurred_at']);
            $table->index(['establishment_id', 'source_type', 'source_id']);
        });

        // ============================================================
        // 6. Inventory counts — sessions d'inventaire
        // ============================================================
        Schema::create('stock_inventory_counts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('warehouse_id');
            $table->string('reference', 32);
            $table->string('status', 24)->default('DRAFT')->index(); // DRAFT | IN_PROGRESS | AWAITING_VALIDATION | VALIDATED | CANCELLED
            $table->uuid('started_by')->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->uuid('validated_by')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->uuid('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->decimal('total_variance_cost', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('warehouse_id')
                ->references('id')->on('stock_warehouses')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'reference']);
        });

        // ============================================================
        // 7. Inventory count lines
        // ============================================================
        Schema::create('stock_inventory_count_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            // HOTFIX Sprint A2 — denormalised establishment_id
            // (resolved from stock_inventory_counts at write time).
            // Required for the RLS policy below.
            $table->uuid('establishment_id')->index();
            $table->uuid('count_id')->index();
            $table->uuid('stock_item_id');
            $table->decimal('theoretical_qty', 12, 3);
            $table->decimal('counted_qty', 12, 3);
            $table->decimal('variance_qty', 12, 3);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->decimal('variance_cost', 12, 2)->default(0);
            $table->string('justification', 255)->nullable();
            $table->string('lot_reference', 64)->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('count_id')
                ->references('id')->on('stock_inventory_counts')
                ->cascadeOnDelete();
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->cascadeOnDelete();
            $table->unique(['count_id', 'stock_item_id']);
        });

        // ============================================================
        // 8. Stock transfers — inter-warehouse
        // ============================================================
        Schema::create('stock_transfers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('source_warehouse_id');
            $table->uuid('target_warehouse_id');
            $table->string('reference', 32);
            $table->string('status', 24)->default('DRAFT')->index(); // DRAFT | IN_TRANSIT | COMPLETED | CANCELLED
            $table->uuid('requested_by')->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->uuid('completed_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('source_warehouse_id')
                ->references('id')->on('stock_warehouses')
                ->restrictOnDelete();
            $table->foreign('target_warehouse_id')
                ->references('id')->on('stock_warehouses')
                ->restrictOnDelete();
            $table->unique(['establishment_id', 'reference']);
        });

        // ============================================================
        // 9. Stock transfer lines
        // ============================================================
        Schema::create('stock_transfer_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            // HOTFIX Sprint A2 — denormalised establishment_id
            // (resolved from stock_transfers at write time).
            // Required for the RLS policy below.
            $table->uuid('establishment_id')->index();
            $table->uuid('transfer_id')->index();
            $table->uuid('stock_item_id');
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->string('lot_reference', 64)->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('transfer_id')
                ->references('id')->on('stock_transfers')
                ->cascadeOnDelete();
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->cascadeOnDelete();
        });

        // ============================================================
        // 10. Stock lot movements — lots optionnels
        // ============================================================
        Schema::create('stock_lot_movements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            // HOTFIX Sprint A2 — denormalised establishment_id
            // (resolved from stock_movements at write time).
            // Required for the RLS policy below.
            $table->uuid('establishment_id')->index();
            $table->uuid('movement_id');
            $table->uuid('stock_item_id');
            $table->string('lot_reference', 64)->index();
            $table->decimal('quantity', 12, 3);
            $table->date('expiry_date')->nullable()->index();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('movement_id')
                ->references('id')->on('stock_movements')
                ->cascadeOnDelete();
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->cascadeOnDelete();
            $table->index(['stock_item_id', 'lot_reference']);
        });

        // ============================================================
        // 11. Add stock_item_id to existing tables — coupling
        // ============================================================
        Schema::table('pos_items', function (Blueprint $table): void {
            $table->uuid('stock_item_id')->nullable()->after('tax_id');
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->nullOnDelete();
        });

        Schema::table('pos_sale_lines', function (Blueprint $table): void {
            $table->decimal('cost_of_goods_sold', 12, 4)->nullable()->after('tax_amount');
        });

        Schema::table('minibar_inventory_items', function (Blueprint $table): void {
            $table->uuid('stock_item_id')->nullable()->after('tax_id');
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->nullOnDelete();
        });

        Schema::table('room_service_items', function (Blueprint $table): void {
            $table->uuid('stock_item_id')->nullable()->after('tax_id');
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->nullOnDelete();
        });

        // ============================================================
        // 12. RLS — toutes les nouvelles tables
        // ============================================================
        $this->enableRls('stock_warehouses');
        $this->enableRls('stock_item_categories');
        $this->enableRls('stock_items');
        $this->enableRls('stock_levels');
        $this->enableRls('stock_movements');
        $this->enableRls('stock_inventory_counts');
        $this->enableRls('stock_inventory_count_lines');
        $this->enableRls('stock_transfers');
        $this->enableRls('stock_transfer_lines');
        $this->enableRls('stock_lot_movements');
    }

    public function down(): void
    {
        Schema::table('room_service_items', function (Blueprint $table): void {
            $table->dropForeign(['stock_item_id']);
            $table->dropColumn('stock_item_id');
        });
        Schema::table('minibar_inventory_items', function (Blueprint $table): void {
            $table->dropForeign(['stock_item_id']);
            $table->dropColumn('stock_item_id');
        });
        Schema::table('pos_sale_lines', function (Blueprint $table): void {
            $table->dropColumn('cost_of_goods_sold');
        });
        Schema::table('pos_items', function (Blueprint $table): void {
            $table->dropForeign(['stock_item_id']);
            $table->dropColumn('stock_item_id');
        });

        Schema::dropIfExists('stock_lot_movements');
        Schema::dropIfExists('stock_transfer_lines');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_inventory_count_lines');
        Schema::dropIfExists('stock_inventory_counts');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_levels');
        Schema::dropIfExists('stock_items');
        Schema::dropIfExists('stock_item_categories');
        Schema::dropIfExists('stock_warehouses');
    }

    private function enableRls(string $table): void
    {
        DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
        DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
        DB::statement("
            CREATE POLICY tenant_isolation ON {$table}
            USING (establishment_id = current_setting('app.current_establishment_id', true)::uuid)
            WITH CHECK (establishment_id = current_setting('app.current_establishment_id', true)::uuid)
        ");
    }
};
