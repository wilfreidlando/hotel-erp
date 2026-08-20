<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint C1 — M41 (Centre de notifications).
 *
 * Persistent notification log: every event-driven notification fired
 * by the listeners is written here so the operator can see a history
 * in the back-office even when the email / push delivery failed.
 *
 * The Reverb broadcast (real-time badge updates) is layered on top
 * — push is best-effort, persistence is the source of truth.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('user_id');
            $table->string('type', 64)->index(); // RESERVATION_CREATED, MAINTENANCE_OPENED, ...
            $table->string('title', 255);
            $table->text('body');
            $table->json('payload')->nullable();
            $table->string('severity', 16)->default('info'); // info | warning | critical
            $table->string('route', 255)->nullable(); // e.g. /reservations/{id}
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->index(['establishment_id', 'user_id', 'read_at']);
            $table->index(['establishment_id', 'created_at']);
        });

        // RLS — bypass clause (parity with other Sprint 4 tables).
        DB::statement('ALTER TABLE notifications ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE notifications FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON notifications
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
        Schema::dropIfExists('notifications');
    }
};
