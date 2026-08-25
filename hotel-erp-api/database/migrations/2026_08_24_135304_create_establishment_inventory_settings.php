<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventory per-establishment configuration — Lot G of the M34 audit.
 *
 * Stores a small set of policy flags that control how stock movements
 * are accepted or rejected. ADR-0029 §5 limits `allow_negative` to
 * the POS flow; this table extends the rule so each establishment can
 * opt-in for other flow types (maintenance, housekeeping, room
 * service, etc.) per ADR-0029.
 *
 * For now the table carries a single boolean per `StockMovementType`
 * value. New flags should be added as additional columns rather than
 * as a generic key/value store — the SQL surface must stay strict.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('establishment_inventory_settings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            // Whether to allow OUT-bound movements for each flow type to drive the
            // stock below zero. ADR-0029 §5 restricts this to POS by default; an
            // establishment can opt-in for the other types when its operational
            // policy is to alert on shortage rather than block (M34-18).
            $table->boolean('allow_negative_purchase_receipt')->default(true);
            $table->boolean('allow_negative_sale_consumption')->default(true);
            $table->boolean('allow_negative_minibar_consumption')->default(false);
            $table->boolean('allow_negative_maintenance_consumption')->default(false);
            $table->boolean('allow_negative_room_service_consumption')->default(false);
            $table->boolean('allow_negative_housekeeping_consumption')->default(false);
            $table->boolean('allow_negative_wastage')->default(false);
            $table->boolean('allow_negative_return_to_supplier')->default(false);
            // Threshold above which an inventory variance requires a justification
            // before the inventory can be validated. M34-10.
            $table->decimal('inventory_variance_justification_threshold', 12, 3)->default(0);
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique('establishment_id');
        });

        // RLS désactivée globalement par `2026_08_23_000001_disable_rls_all_tables.php`.
        // L'isolation multi-tenant reste garantie par la couche applicative
        // (middleware `ScopeToCurrentEstablishment`, `PermissionChecker`).
    }

    public function down(): void
    {
        Schema::dropIfExists('establishment_inventory_settings');
    }
};