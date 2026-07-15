<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lamport_counters', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('scope', 64)->default('global');
            $table->bigInteger('current_seq')->default(0);
            $table->timestamps();

            $table->unique(['establishment_id', 'scope'], 'lamport_counters_establishment_scope_unique');
            $table->index(['establishment_id'], 'lamport_counters_establishment_id_index');
        });

        Schema::table('lamport_counters', function (Blueprint $table): void {
            $table->foreign('establishment_id')
                ->references('id')
                ->on('establishments')
                ->restrictOnDelete();
        });

        DB::statement('ALTER TABLE lamport_counters REPLICA IDENTITY FULL');

        DB::statement('ALTER TABLE lamport_counters ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY lamport_tenant_isolation ON lamport_counters
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS lamport_tenant_isolation ON lamport_counters');
        DB::statement('ALTER TABLE lamport_counters DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('lamport_counters');
    }
};
