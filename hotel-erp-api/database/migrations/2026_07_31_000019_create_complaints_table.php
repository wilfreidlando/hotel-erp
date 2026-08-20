<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M28 — Complaints (Réclamations).
 *
 * Vol.1 §Module 28: complaints log with SLA tracking. The SLA deadline
 * is computed at create time from severity (ComplaintSeverity::slaHours()).
 * Status transitions are OPEN → INVESTIGATING → RESOLVED → CLOSED.
 *
 * RLS + FORCE + bypass, parity with the rest of the codebase.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('guest_id');
            $table->uuid('reservation_id')->nullable();
            $table->string('category', 64); // ROOM | SERVICE | NOISE | FOOD | BILLING | OTHER
            $table->string('severity', 16); // LOW | MEDIUM | HIGH | CRITICAL
            $table->text('description');
            $table->string('status', 24)->default('OPEN'); // OPEN | INVESTIGATING | RESOLVED | CLOSED
            $table->uuid('assigned_to_user_id')->nullable();
            $table->timestamp('sla_deadline_at');
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('guest_id')
                ->references('id')->on('guests')
                ->nullOnDelete();
            $table->foreign('assigned_to_user_id')
                ->references('id')->on('users')
                ->nullOnDelete();
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'severity']);
            $table->index(['establishment_id', 'sla_deadline_at']);
        });

        DB::statement('ALTER TABLE complaints ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE complaints FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON complaints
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
        Schema::dropIfExists('complaints');
    }
};
