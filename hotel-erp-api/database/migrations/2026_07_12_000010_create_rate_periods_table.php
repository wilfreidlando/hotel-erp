<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('rate_periods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('name');
            $table->string('code', 32);
            $table->string('season', 32); // high, low, shoulder, event, special
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedTinyInteger('priority')->default(50); // higher = applied first
            $table->decimal('adjustment_percent', 6, 2)->default(0.00); // e.g. +20.00 or -10.00
            $table->boolean('is_override')->default(false); // replaces base rate entirely
            $table->string('status', 32)->default('active');
            $table->jsonb('day_of_week_override')->nullable(); // [0,1,2,3,4,5,6] for specific days
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->restrictOnDelete();
            $table->unique(['establishment_id', 'code']);
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'season']);
            $table->index(['establishment_id', 'start_date', 'end_date']);
        });

        DB::statement('ALTER TABLE rate_periods REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE rate_periods ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY rate_periods_tenant_isolation ON rate_periods
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS rate_periods_tenant_isolation ON rate_periods');
        DB::statement('ALTER TABLE rate_periods DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('rate_periods');
    }
};
