<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Settlement — M6-M1 follow-up. Adds the `currency` column on
 * `service_order_lines` and `minibar_consumption_lines`, with the
 * backfill embedded inline so a developer running `migrate:fresh`
 * (or a fresh production deploy) sees correct data immediately.
 *
 * The backfill uses Postgres `UPDATE ... FROM ...` syntax directly
 * because the equivalent `DB::table()->join()->update()` in Laravel
 * generates a subquery that Postgres rejects with "missing
 * FROM-clause entry" on the cross-table reference.
 *
 * If a production tenant already has rows predating this migration
 * with empty currency lines, the migration's backfill handles them
 * on the next deploy — no artisan command needed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_order_lines', function (Blueprint $table): void {
            $table->string('currency', 3)->nullable()->after('tax_amount');
        });

        Schema::table('minibar_consumption_lines', function (Blueprint $table): void {
            $table->string('currency', 3)->nullable()->after('tax_amount');
        });

        // Inline backfill — copy from the aggregate parent so a fresh
        // database already has correct data. Idempotent (the column
        // was just created; subsequent updates are no-ops).
        //
        // We use raw SQL with Postgres `UPDATE ... FROM ...` syntax
        // because the equivalent `DB::table()->join()->update()` in
        // Laravel generates a subquery that Postgres rejects with
        // "missing FROM-clause entry" on the cross-table reference.
        DB::statement('
            UPDATE service_order_lines
            SET currency = service_orders.currency
            FROM service_orders
            WHERE service_order_lines.order_id = service_orders.id
              AND service_orders.currency IS NOT NULL
              AND service_orders.currency <> \'\'
        ');

        DB::statement('
            UPDATE minibar_consumption_lines
            SET currency = establishments.currency
            FROM minibar_consumptions, establishments
            WHERE minibar_consumption_lines.consumption_id = minibar_consumptions.id
              AND minibar_consumptions.establishment_id = establishments.id
              AND establishments.currency IS NOT NULL
              AND establishments.currency <> \'\'
        ');
    }

    public function down(): void
    {
        Schema::table('minibar_consumption_lines', function (Blueprint $table): void {
            $table->dropColumn('currency');
        });

        Schema::table('service_order_lines', function (Blueprint $table): void {
            $table->dropColumn('currency');
        });
    }
};
