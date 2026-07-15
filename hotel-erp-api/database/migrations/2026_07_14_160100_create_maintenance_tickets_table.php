<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module 16 — Maintenance tickets.
 *
 * Vol.1 §Module 16: technical service can open a ticket that blocks a
 * room. The room is set to BLOCKED_MAINTENANCE. When the ticket is
 * closed, the room returns to VACANT_CLEAN.
 *
 * RLS: tenant isolation via `establishment_id`. FORCE ROW LEVEL
 * SECURITY is set in the
 * `2026_07_14_150000_force_rls_on_12_tables` migration (one of the 12).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_tickets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('room_id');
            $table->uuid('establishment_id');
            $table->string('status', 32)->default('OPEN');
            $table->string('priority', 16)->default('NORMAL');
            $table->string('category', 64)->nullable();
            $table->string('title', 128);
            $table->text('description');
            $table->uuid('opened_by_user_id');
            $table->uuid('assigned_to_user_id')->nullable();
            $table->uuid('closed_by_user_id')->nullable();
            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();

            $table->foreign('room_id')
                ->references('id')->on('rooms')
                ->onDelete('cascade');
            $table->foreign('opened_by_user_id')
                ->references('id')->on('users')
                ->onDelete('restrict');
            $table->foreign('assigned_to_user_id')
                ->references('id')->on('users')
                ->onDelete('set null');
            $table->foreign('closed_by_user_id')
                ->references('id')->on('users')
                ->onDelete('set null');

            $table->index(['establishment_id', 'status']);
            $table->index(['room_id', 'status']);
            $table->index(['establishment_id', 'opened_at']);
        });

        DB::statement('ALTER TABLE maintenance_tickets ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE maintenance_tickets FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON maintenance_tickets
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON maintenance_tickets TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON maintenance_tickets');
        Schema::dropIfExists('maintenance_tickets');
    }
};
