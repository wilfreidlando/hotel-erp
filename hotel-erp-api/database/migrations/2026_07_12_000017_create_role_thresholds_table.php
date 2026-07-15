<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('role_thresholds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('role_code', 64); // admin, manager, reception, accountant, ...
            $table->string('permission'); // create_reservation, approve_refund, adjust_price, ...
            $table->string('resource_type', 128)->nullable(); // App\Domain\Reservation\Models\Reservation, ...
            $table->string('threshold_type', 32); // amount, quantity, percentage, count
            $table->decimal('threshold_value', 18, 4)->nullable(); // max amount, max qty, etc.
            $table->decimal('threshold_min', 18, 4)->nullable(); // min required (for create vs approve)
            $table->string('currency', 3)->nullable(); // currency for amount thresholds
            $table->string('context', 32)->nullable(); // per_reservation, daily_total, monthly_total
            $table->string('approval_required_above', 32)->nullable(); // role code that must approve
            $table->string('status', 32)->default('active');
            $table->jsonb('conditions')->nullable();
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->restrictOnDelete();
            $table->unique(['establishment_id', 'role_code', 'permission', 'resource_type'], 'role_thresh_unique');
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'role_code']);
            $table->index(['establishment_id', 'permission']);
        });

        DB::statement('ALTER TABLE role_thresholds REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE role_thresholds ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY role_thresholds_tenant_isolation ON role_thresholds
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS role_thresholds_tenant_isolation ON role_thresholds');
        DB::statement('ALTER TABLE role_thresholds DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('role_thresholds');
    }
};
