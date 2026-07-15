<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('workflow_transitions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('workflow_definition_id');
            $table->uuid('from_step_id')->nullable(); // null = initial state
            $table->uuid('to_step_id')->nullable(); // null = final state
            $table->string('event', 64); // approved, rejected, skipped, timeout, auto
            $table->string('transition_type', 32)->default('sequential'); // sequential, conditional, parallel
            $table->jsonb('conditions')->nullable(); // conditions for this transition
            $table->string('label')->nullable(); // "Approved by manager", "Auto-approved", ...
            $table->string('status', 32)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('workflow_definition_id')
                ->references('id')
                ->on('workflow_definitions')
                ->restrictOnDelete();
            $table->foreign('from_step_id')
                ->references('id')
                ->on('workflow_steps')
                ->nullOnDelete();
            $table->foreign('to_step_id')
                ->references('id')
                ->on('workflow_steps')
                ->nullOnDelete();
            $table->index(['workflow_definition_id', 'status']);
        });

        DB::statement('ALTER TABLE workflow_transitions REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE workflow_transitions ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY workflow_transitions_tenant_isolation ON workflow_transitions
            USING (
                workflow_definition_id IN (
                    SELECT id FROM workflow_definitions WHERE establishment_id = current_setting('app.current_establishment_id', true)::uuid
                )
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS workflow_transitions_tenant_isolation ON workflow_transitions');
        DB::statement('ALTER TABLE workflow_transitions DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('workflow_transitions');
    }
};
