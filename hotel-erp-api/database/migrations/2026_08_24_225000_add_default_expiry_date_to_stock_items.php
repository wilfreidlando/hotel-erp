<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds `default_expiry_date` to `stock_items` — a soft "best before"
 * default applied to new lots on PURCHASE_RECEIPT when the article
 * is perishable. The operator can always override at reception time
 * (each batch has its own `stock_lot_movements.expiry_date`).
 *
 * Nullable so existing rows keep their current state. Articles
 * without a value will receive a per-receipt expiry date entered by
 * the operator (already supported by the movement dialog).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_items', function (Blueprint $table): void {
            $table->date('default_expiry_date')
                ->nullable()
                ->after('is_perishable');
        });
    }

    public function down(): void
    {
        Schema::table('stock_items', function (Blueprint $table): void {
            $table->dropColumn('default_expiry_date');
        });
    }
};