<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M40 — KPI snapshots (BI dashboard).
 *
 * Vol.1 §Module 40: a daily cron computes occupancy_rate, ADR,
 * RevPAR, total_revenue, etc. and writes one row per establishment
 * per day. The back-office dashboard reads from this table for
 * trend graphs (the live numbers come from the rooms/reservations
 * endpoints; the snapshot is for historical analysis).
 *
 * RLS + FORCE + bypass, parity with the rest of the codebase.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_snapshots', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->date('snapshot_date');
            // Occupancy (%)
            $table->decimal('occupancy_rate', 5, 2)->default(0);
            $table->integer('rooms_sold')->default(0);
            $table->integer('rooms_available')->default(0);
            // Revenue
            $table->bigInteger('total_revenue_cents')->default(0);
            $table->bigInteger('room_revenue_cents')->default(0);
            $table->bigInteger('fb_revenue_cents')->default(0);
            $table->bigInteger('other_revenue_cents')->default(0);
            // Operational
            $table->integer('total_reservations')->default(0);
            $table->integer('check_ins')->default(0);
            $table->integer('check_outs')->default(0);
            $table->integer('no_shows')->default(0);
            $table->integer('cancellations')->default(0);
            $table->decimal('adr_cents', 12, 2)->default(0); // Average Daily Rate
            $table->decimal('revpar_cents', 12, 2)->default(0);
            $table->decimal('occupancy_pct', 5, 2)->default(0);
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'snapshot_date']);
            $table->index(['establishment_id', 'snapshot_date']);
        });

        DB::statement('ALTER TABLE kpi_snapshots ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE kpi_snapshots FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON kpi_snapshots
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

    public function down(): void
    {
        Schema::dropIfExists('kpi_snapshots');
    }
};
