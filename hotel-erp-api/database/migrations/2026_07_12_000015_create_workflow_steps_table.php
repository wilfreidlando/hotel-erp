<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('workflow_steps', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('workflow_definition_id');
            $table->string('name');
            $table->unsignedSmallInteger('step_order'); // 1-based order
            $table->string('step_type', 32); // approval, notification, condition, action, external
            $table->string('approver_type', 32)->nullable(); // role, user, department_head, manager, specific
            $table->string('approver_id')->nullable(); // role code or user UUID
            $table->string('approver_department_id')->nullable();
            $table->jsonb('step_config')->nullable(); // step-specific configuration
            $table->jsonb('conditions')->nullable(); // conditions to enter this step
            $table->unsignedSmallInteger('timeout_hours')->nullable(); // auto-escalate after N hours
            $table->string('escalate_to')->nullable(); // user/role to escalate to
            $table->string('status', 32)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('workflow_definition_id')
                ->references('id')
                ->on('workflow_definitions')
                ->restrictOnDelete();
            $table->unique(['workflow_definition_id', 'step_order']);
            $table->index(['workflow_definition_id', 'status']);
        });

        DB::statement('ALTER TABLE workflow_steps REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE workflow_steps ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY workflow_steps_tenant_isolation ON workflow_steps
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
        DB::statement('DROP POLICY IF EXISTS workflow_steps_tenant_isolation ON workflow_steps');
        DB::statement('ALTER TABLE workflow_steps DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('workflow_steps');
    }
};
