<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ADR-0004 — Per-establishment Lamport counter.
 * One row per establishment, value = last observed seq + 1.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('lamport_counters', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->unsignedBigInteger('value')->default(0);
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique('establishment_id');
        });

        // ADR-0002 — tenant isolation on the counter.
        \DB::statement('ALTER TABLE lamport_counters ENABLE ROW LEVEL SECURITY');
        \DB::statement('ALTER TABLE lamport_counters FORCE ROW LEVEL SECURITY');
        \DB::statement("
            CREATE POLICY tenant_isolation ON lamport_counters
            USING (establishment_id = current_setting('app.current_establishment_id', true)::uuid)
            WITH CHECK (establishment_id = current_setting('app.current_establishment_id', true)::uuid)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('lamport_counters');
    }
};
