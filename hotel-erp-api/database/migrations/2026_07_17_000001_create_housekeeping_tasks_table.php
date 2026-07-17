<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module 15 — Housekeeping tasks (planning + tracking).
 *
 * Vol.1 §Module 15: the housekeeping team uses a planning tool to
 * distribute rooms-to-clean across agents, then tracks each task
 * from "pending" through "in_progress", "inspected" and "completed".
 * Anomalies observed during the cycle can raise a Module 16
 * maintenance ticket via `createMaintenanceTicketOnSignal()`.
 *
 * RLS: tenant isolation via `establishment_id`. The global migration
 * `2026_07_14_150000_force_rls_on_12_tables` does NOT include this
 * table (it was added after the initial RLS pass). We FORCE RLS here
 * for consistency.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('housekeeping_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('room_id');
            $table->uuid('establishment_id');
            $table->uuid('assigned_to_user_id')->nullable();
            $table->uuid('assigned_by_user_id')->nullable();
            $table->string('status', 32)->default('PENDING');
            $table->string('type', 32)->default('STANDARD_CLEAN');
            $table->string('priority', 16)->default('NORMAL');
            $table->date('scheduled_date');
            $table->time('scheduled_window_start')->nullable();
            $table->time('scheduled_window_end')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('inspected_at')->nullable();
            $table->uuid('inspected_by_user_id')->nullable();
            $table->unsignedSmallInteger('actual_minutes')->nullable();
            $table->text('notes')->nullable();
            $table->text('inspection_notes')->nullable();
            $table->jsonb('products_used')->nullable();
            $table->uuid('maintenance_ticket_id')->nullable();
            $table->timestamps();

            $table->foreign('room_id')
                ->references('id')->on('rooms')
                ->onDelete('cascade');
            $table->foreign('assigned_to_user_id')
                ->references('id')->on('users')
                ->onDelete('set null');
            $table->foreign('assigned_by_user_id')
                ->references('id')->on('users')
                ->onDelete('set null');
            $table->foreign('inspected_by_user_id')
                ->references('id')->on('users')
                ->onDelete('set null');
            $table->foreign('maintenance_ticket_id')
                ->references('id')->on('maintenance_tickets')
                ->onDelete('set null');

            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'scheduled_date']);
            $table->index(['room_id', 'status']);
            $table->index(['assigned_to_user_id', 'status']);
        });

        DB::statement('ALTER TABLE housekeeping_tasks ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE housekeeping_tasks FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON housekeeping_tasks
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON housekeeping_tasks TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON housekeeping_tasks');
        Schema::dropIfExists('housekeeping_tasks');
    }
};
