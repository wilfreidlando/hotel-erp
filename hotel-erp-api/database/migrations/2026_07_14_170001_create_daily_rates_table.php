<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module 8 — Daily rates (Vol.1 §Module 8).
 *
 * Per-day price overrides for a (rate_plan, room_category) pair.
 * When a customer books a room in this category on this rate plan
 * for a given night, the engine returns the `price` from this row
 * if it exists, otherwise it falls back to `rate_plans.base_rate`.
 *
 * Typical use cases:
 *   - holiday surcharges (24/12, 31/12, long weekends)
 *   - promotional last-minute pricing
 *   - long-stay weekly or monthly tier breaks
 *   - event-driven pricing (trade fairs, sports)
 *
 * One row per (rate_plan_id, room_category_id, rate_date) — the
 * composite uniqueness constraint prevents accidental duplicates.
 * `establishment_id` is denormalised for direct RLS scoping without
 * joining to the parent rate_plans table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('rate_plan_id');
            $table->uuid('room_category_id');
            $table->uuid('establishment_id');
            $table->date('rate_date');
            $table->decimal('price', 10, 2);
            $table->string('currency', 3)->default('EUR');
            $table->jsonb('metadata')->default(DB::raw("'{}'::jsonb"));
            $table->timestamps();

            $table->foreign('rate_plan_id')
                ->references('id')
                ->on('rate_plans')
                ->cascadeOnDelete();

            $table->foreign('room_category_id')
                ->references('id')
                ->on('room_categories')
                ->cascadeOnDelete();

            $table->foreign('establishment_id')
                ->references('id')
                ->on('establishments')
                ->restrictOnDelete();

            $table->unique(['rate_plan_id', 'room_category_id', 'rate_date'], 'daily_rates_plan_cat_date_unique');
            $table->index(['establishment_id', 'rate_date']);
            $table->index(['room_category_id', 'rate_date']);
        });

        DB::statement('ALTER TABLE daily_rates REPLICA IDENTITY FULL');

        // Canonical tenant RLS policy (ADR-0002)
        DB::statement('ALTER TABLE daily_rates ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE daily_rates FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON daily_rates
                FOR ALL
                USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
                WITH CHECK (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON daily_rates TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON daily_rates');
        DB::statement('ALTER TABLE daily_rates DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('daily_rates');
    }
};
