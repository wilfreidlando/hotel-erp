<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Settlement PR #3.2 (follow-up) — `pos_sales.reference` for KDS
 * shadow sales.
 *
 * Room-service orders are mirrored into `pos_sale_lines` so the
 * kitchen display system (KDS) sees lines whose `station` is BAR /
 * KITCHEN / PASTRY. The shadow sale carries a `reference` that
 * identifies the originating service order (prefixed `mirror:` for
 * the lookup, prefixed `RS-` for the human-readable `number`).
 *
 * The KDS endpoint already queries `pos_sale_lines WHERE status IN
 * (sent_to_kitchen, in_preparation, ready)` — no API change is needed
 * once the mirror lines are written. This migration only adds the
 * `reference` column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_sales', function (Blueprint $table): void {
            $table->string('reference', 64)->nullable()->after('number');
            $table->unique(['establishment_id', 'reference'], 'pos_sales_est_ref_unique');
        });
    }

    public function down(): void
    {
        Schema::table('pos_sales', function (Blueprint $table): void {
            $table->dropUnique('pos_sales_est_ref_unique');
            $table->dropColumn('reference');
        });
    }
};
