<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module 8 — Rate plan ↔ room category pivot (Vol.1 §Module 8).
 *
 * A rate plan can be sold for one or more room categories
 * (Standard, Deluxe, Suite, ...). A room category can be
 * associated with several rate plans (BAR, WEB, CORPORATE).
 * The pivot is therefore a true many-to-many.
 *
 * `establishment_id` is denormalised on the pivot so the
 * RLS policy can filter the table without joining to the
 * parent rate_plans row. The BelongsToTenant trait on
 * RatePlan (and the Eloquent pivot class) auto-fills it
 * from the active TenancyContext on `creating`.
 *
 * The pivot has its own uuid `id` (rather than a composite
 * PK) so the relationship can be addressed and audited
 * individually if needed (e.g. attach a creator, a
 * `created_offline` flag, future promotion metadata).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rate_plan_room_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('rate_plan_id');
            $table->uuid('room_category_id');
            $table->uuid('establishment_id');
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

            $table->unique(['rate_plan_id', 'room_category_id'], 'rate_plan_room_categories_unique');
            $table->index(['establishment_id']);
            $table->index(['room_category_id']);
        });

        DB::statement('ALTER TABLE rate_plan_room_categories REPLICA IDENTITY FULL');

        // Canonical tenant RLS policy (ADR-0002)
        DB::statement('ALTER TABLE rate_plan_room_categories ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE rate_plan_room_categories FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON rate_plan_room_categories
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON rate_plan_room_categories TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON rate_plan_room_categories');
        DB::statement('ALTER TABLE rate_plan_room_categories DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('rate_plan_room_categories');
    }
};
