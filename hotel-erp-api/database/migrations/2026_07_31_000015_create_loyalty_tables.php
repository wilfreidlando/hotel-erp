<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint C5 — M26 (Loyalty programme).
 *
 * Tables:
 *   - loyalty_programs : one programme per establishment (configurable
 *     points_per_euro + tier thresholds)
 *   - loyalty_points : ledger of points earned / redeemed per guest
 *   - loyalty_tiers : tier definitions (BRONZE → DIAMOND) with
 *     benefits_json describing the perks (early check-in, etc.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_programs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('name', 128);
            $table->decimal('points_per_euro', 8, 4)->default(1.0);
            $table->integer('tier_bronze_min')->default(0);
            $table->integer('tier_silver_min')->default(500);
            $table->integer('tier_gold_min')->default(2000);
            $table->integer('tier_platinum_min')->default(5000);
            $table->integer('tier_diamond_min')->default(10000);
            $table->json('benefits_json')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique(['establishment_id'], 'loyalty_programs_est_unique');
        });

        Schema::create('loyalty_points', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('guest_id');
            $table->uuid('reservation_id')->nullable();
            $table->integer('points_delta');
            $table->integer('balance_after');
            $table->string('source', 32); // STAY | REFERRAL | BIRTHDAY | PROMOTION | REDEMPTION | ADJUSTMENT
            $table->string('reason', 255)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('guest_id')
                ->references('id')->on('guests')
                ->cascadeOnDelete();
            $table->index(['guest_id', 'establishment_id']);
            $table->index(['guest_id', 'balance_after']);
            $table->index(['expires_at']);
        });

        // RLS + FORCE + bypass — parity with Sprint 4 / C1 tables.
        foreach (['loyalty_programs', 'loyalty_points'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement(<<<SQL
                CREATE POLICY tenant_isolation ON {$table}
                USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
                WITH CHECK (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_points');
        Schema::dropIfExists('loyalty_programs');
    }
};
