<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('workflow_definitions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('name');
            $table->string('code', 64)->unique();
            $table->string('entity_type', 128); // App\Domain\Reservation\Models\Reservation, folio, payment, ...
            $table->string('trigger_event', 64); // created, status_changed, amount_exceeded, ...
            $table->string('description')->nullable();
            $table->string('status', 32)->default('draft'); // draft, active, archived
            $table->jsonb('conditions')->nullable(); // JSON conditions that trigger this workflow
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->restrictOnDelete();
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'entity_type']);
            $table->index(['establishment_id', 'trigger_event']);
        });

        DB::statement('ALTER TABLE workflow_definitions REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE workflow_definitions ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY workflow_definitions_tenant_isolation ON workflow_definitions
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS workflow_definitions_tenant_isolation ON workflow_definitions');
        DB::statement('ALTER TABLE workflow_definitions DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('workflow_definitions');
    }
};
