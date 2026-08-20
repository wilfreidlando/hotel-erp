<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HOTFIX Sprint A3 — add the missing `deleted_at` column to
 * `pos_sale_lines` (and other Pos tables where the Eloquent model
 * uses SoftDeletes but the migration forgot to add the column).
 *
 * The PosSaleLine / PosSale / PosSaleAdjustment / PosItem / PosTable
 * models all `use SoftDeletes`, but only the original `2026_07_16_200000_create_pos_tables`
 * adds `softDeletes()` to the table definitions — and only on
 * `pos_tables` and `pos_items`. The other tables (sales, lines,
 * adjustments) are missing it.
 *
 * The error in tests: `column pos_sale_lines.deleted_at does not exist`
 * surfaces whenever the global scope tries to append
 * `WHERE deleted_at IS NULL` on a query.
 *
 * This hot-fix adds the column without data migration (nullable,
 * default NULL).
 */
return new class extends Migration
{
    public function up(): void
    {
        // pos_sales already has deleted_at (see 2026_07_16_200000_create_pos_tables).
        Schema::table('pos_sale_lines', function (Blueprint $table): void {
            $table->softDeletes();
        });
        Schema::table('pos_sale_adjustments', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('pos_sale_lines', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
        Schema::table('pos_sale_adjustments', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
