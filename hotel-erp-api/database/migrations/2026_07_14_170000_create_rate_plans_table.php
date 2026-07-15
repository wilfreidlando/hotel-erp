<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module 8 — Tarification & Revenue Management (Vol.1 §Module 8).
 *
 * Rate plans are the commercial pricing strategies an establishment
 * sells to its customers. Each plan owns:
 *   - a base rate (per night, per default room category)
 *   - a sales-window validity (valid_from / valid_to)
 *   - length-of-stay restrictions (min_stay / max_stay)
 *   - arrival / departure closure flags
 *   - advance-booking windows (min/max_advance_days)
 *   - a flexible restrictions JSONB column (e.g.{"weekdays":[1,2,3],
 *     "min_occupancy":2,"meal_plan":"BB"})
 *
 * Plan types are PUBLIC (rack rate, public website), BAR (Best
 * Available Rate — auto-recomputed at booking time), NEGOTIATED
 * (one-off, agent-issued), CORPORATE (B2B), WEEKLY (≥7 nights)
 * and MONTHLY (≥28 nights). RLS uses the canonical
 * `establishment_id = current_setting('app.current_establishment_id')`
 * policy with WITH CHECK so a tenant cannot insert/update rows for
 * another tenant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rate_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 40);
            $table->string('name', 120);
            $table->string('type', 16);                       // RatePlanType value
            $table->decimal('base_rate', 10, 2);
            $table->string('currency', 3)->default('EUR');    // ISO 4217
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->unsignedSmallInteger('min_stay')->default(1);
            $table->unsignedSmallInteger('max_stay')->default(30);
            $table->boolean('closed_to_arrival')->default(false);
            $table->boolean('closed_to_departure')->default(false);
            $table->unsignedSmallInteger('min_advance_days')->default(0);
            $table->unsignedSmallInteger('max_advance_days')->default(365);
            $table->jsonb('restrictions')->default(DB::raw("'{}'::jsonb"));
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')
                ->on('establishments')
                ->restrictOnDelete();

            $table->unique(['establishment_id', 'code']);
            $table->index(['establishment_id', 'is_active']);
            $table->index(['establishment_id', 'type']);
            $table->index(['establishment_id', 'valid_from', 'valid_to']);
        });

        DB::statement('ALTER TABLE rate_plans REPLICA IDENTITY FULL');

        // Canonical tenant RLS policy (ADR-0002) — WITH CHECK prevents
        // an authenticated tenant from inserting/updating a row tagged
        // with another tenant's establishment_id.
        DB::statement('ALTER TABLE rate_plans ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE rate_plans FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON rate_plans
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON rate_plans TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON rate_plans');
        DB::statement('ALTER TABLE rate_plans DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('rate_plans');
    }
};
