<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint M3 — workflow_executions + workflow_step_logs.
 *
 * Persistent storage for the workflow engine (Vol.1 §Module 6 + ADR-0027).
 * Each row in workflow_executions represents one concrete execution of a
 * WorkflowDefinition against a specific source entity (reservation,
 * purchase order, invoice, etc.).
 *
 * Append-only per ADR-0007: no UPDATE after the engine has moved past
 * the pending state. State transitions are tracked via workflow_step_logs
 * for auditability.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_executions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('workflow_definition_id');
            $table->uuid('establishment_id')->index();
            $table->uuid('source_entity_id')->index(); // reservation_id, purchase_order_id, etc.
            $table->string('source_entity_type', 64); // Reservation, PurchaseOrder, Invoice
            $table->string('trigger_event', 64);
            $table->string('current_step_id')->nullable(); // WorkflowStep.id (current)
            $table->string('status', 24)->default('pending'); // pending | running | completed | failed | cancelled
            $table->json('context')->nullable(); // payload passed at trigger time
            $table->json('result')->nullable(); // final output (e.g. approval decision)
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('workflow_definition_id')
                ->references('id')->on('workflow_definitions')
                ->restrictOnDelete();
            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();

            $table->index(['establishment_id', 'status']);
            $table->index(['source_entity_type', 'source_entity_id']);
            $table->index(['workflow_definition_id', 'status']);
        });

        Schema::create('workflow_step_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('workflow_execution_id');
            $table->uuid('workflow_step_id')->nullable();
            $table->uuid('establishment_id')->index();
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->string('event', 64)->nullable(); // started, completed, failed, approved, rejected, skipped
            $table->uuid('actor_id')->nullable();
            $table->json('payload')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('occurred_at');

            $table->foreign('workflow_execution_id')
                ->references('id')->on('workflow_executions')
                ->cascadeOnDelete();
            $table->foreign('workflow_step_id')
                ->references('id')->on('workflow_steps')
                ->nullOnDelete();

            $table->index(['workflow_execution_id', 'occurred_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE workflow_executions REPLICA IDENTITY FULL');
            DB::statement('ALTER TABLE workflow_step_logs REPLICA IDENTITY FULL');
            DB::statement('ALTER TABLE workflow_executions ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE workflow_step_logs ENABLE ROW LEVEL SECURITY');
            DB::statement(
                "CREATE POLICY workflow_executions_tenant_isolation ON workflow_executions "
                . "USING (establishment_id = current_setting('app.current_establishment_id', true)::uuid "
                . "OR current_setting('app.bypass_rls', true) = 'true')"
            );
            DB::statement(
                "CREATE POLICY workflow_step_logs_tenant_isolation ON workflow_step_logs "
                . "USING (establishment_id = current_setting('app.current_establishment_id', true)::uuid "
                . "OR current_setting('app.bypass_rls', true) = 'true')"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP POLICY IF EXISTS workflow_step_logs_tenant_isolation ON workflow_step_logs');
            DB::statement('DROP POLICY IF EXISTS workflow_executions_tenant_isolation ON workflow_executions');
        }
        Schema::dropIfExists('workflow_step_logs');
        Schema::dropIfExists('workflow_executions');
    }
};
