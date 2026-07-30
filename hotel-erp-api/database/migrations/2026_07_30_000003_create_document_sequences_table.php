<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Document sequences — atomic counter per (establishment, type, date_key).
 *
 * A `date_key` of NULL means the counter is global / never resets.
 * A `date_key` of `YYYYMMDD` means the counter resets every day.
 *
 * Used by App\Support\Sequences\DocumentSequence to avoid the
 * race condition in `count() + 1` patterns.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('type', 32);
            $table->string('date_key', 8)->nullable();
            $table->unsignedBigInteger('current_value')->default(0);
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'type', 'date_key'], 'document_sequences_unique');
        });

        // RLS — same shape as the other tenant-scoped tables.
        \DB::statement('ALTER TABLE document_sequences ENABLE ROW LEVEL SECURITY');
        \DB::statement('ALTER TABLE document_sequences FORCE ROW LEVEL SECURITY');
        \DB::statement("
            CREATE POLICY tenant_isolation ON document_sequences
            USING (establishment_id = current_setting('app.current_establishment_id', true)::uuid)
            WITH CHECK (establishment_id = current_setting('app.current_establishment_id', true)::uuid)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};
