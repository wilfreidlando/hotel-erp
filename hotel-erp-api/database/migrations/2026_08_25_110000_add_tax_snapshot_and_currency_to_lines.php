<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Settlement PR #3.1 — M6-M2 + M6-C1 partial.
 *
 * Adds tax snapshot columns to the consumption lines that were
 * previously computing tax locally but losing the snapshot:
 *
 *   - `service_order_lines.tax_id / tax_rate / tax_amount`
 *   - `minibar_consumption_lines.tax_id / tax_rate / tax_amount`
 *   - `service_order_lines.stock_item_id` (mirror — for the kitchen
 *     routing logic in PR #3.2 and the Inventory decrement listener
 *     in PR #3.2 that consumes RoomServiceOrderSettled events).
 *   - `pos_sale_lines.currency` (M6-M1 — line-level currency snapshot
 *     so that historical records keep their currency when the
 *     establishment's `currency` column changes).
 *   - `folio_charges.currency` (same reasoning for charges already
 *     posted).
 *
 * Backfill is **not** done here — the next artisan command
 * (`settlements:backfill-currency`, PR #4.4 of the plan) reads the
 * aggregate parent and writes the column with idempotent semantics.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_order_lines', function (Blueprint $table): void {
            $table->uuid('tax_id')->nullable()->after('amount');
            $table->decimal('tax_rate', 8, 4)->nullable()->after('tax_id');
            $table->decimal('tax_amount', 12, 2)->nullable()->after('tax_rate');
            $table->uuid('stock_item_id')->nullable()->after('tax_amount');

            $table->foreign('tax_id')->references('id')->on('taxes')->nullOnDelete();
            $table->foreign('stock_item_id')->references('id')->on('stock_items')->nullOnDelete();
        });

        Schema::table('minibar_consumption_lines', function (Blueprint $table): void {
            $table->uuid('tax_id')->nullable()->after('amount');
            $table->decimal('tax_rate', 8, 4)->nullable()->after('tax_id');
            $table->decimal('tax_amount', 12, 2)->nullable()->after('tax_rate');

            $table->foreign('tax_id')->references('id')->on('taxes')->nullOnDelete();
        });

        Schema::table('pos_sale_lines', function (Blueprint $table): void {
            $table->string('currency', 3)->nullable()->after('tax_amount');
        });

        Schema::table('folio_charges', function (Blueprint $table): void {
            $table->string('currency', 3)->nullable()->after('total_cents');
        });
    }

    public function down(): void
    {
        Schema::table('folio_charges', function (Blueprint $table): void {
            $table->dropColumn('currency');
        });

        Schema::table('pos_sale_lines', function (Blueprint $table): void {
            $table->dropColumn('currency');
        });

        Schema::table('minibar_consumption_lines', function (Blueprint $table): void {
            $table->dropColumn(['tax_id', 'tax_rate', 'tax_amount']);
        });

        Schema::table('service_order_lines', function (Blueprint $table): void {
            $table->dropForeign(['tax_id']);
            $table->dropForeign(['stock_item_id']);
            $table->dropColumn(['tax_id', 'tax_rate', 'tax_amount', 'stock_item_id']);
        });
    }
};
