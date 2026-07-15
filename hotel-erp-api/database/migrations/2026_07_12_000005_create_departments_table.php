<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Departments: internal organizational units within an establishment
 * (Reception, Housekeeping, F&B, Maintenance, Accounting, etc.). Used
 * to scope user permissions and to filter which terminals see which
 * operational data.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 32);                         // RECEPTION, HOUSEKEEPING, FN_B, MAINTENANCE, COMPTABILITE
            $table->string('name');
            $table->string('color', 7)->nullable();            // #RRGGBB for UI badges
            $table->boolean('is_operational')->default(true);   // operational = affects room / service state
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
            $table->index(['establishment_id', 'is_operational']);
        });

        DB::statement("ALTER TABLE departments REPLICA IDENTITY FULL");

        DB::statement('ALTER TABLE departments ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE departments FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY department_tenant_isolation ON departments
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS department_tenant_isolation ON departments');
        DB::statement('ALTER TABLE departments DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('departments');
    }
};
