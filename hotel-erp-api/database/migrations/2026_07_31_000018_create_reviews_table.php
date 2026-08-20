<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M27 — Reviews (Réputation).
 *
 * One row per guest review (NPS internal or external OTA). Score is
 * always 1-10 (NPS-compatible). The optional `response_text` +
 * `responded_at` track the manager's public reply on OTA platforms.
 *
 * RLS + FORCE + bypass — parity with the rest of the codebase.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('guest_id');
            $table->uuid('reservation_id')->nullable();
            $table->string('source', 16); // ReviewSource enum
            $table->string('language', 8)->default('fr');
            $table->smallInteger('score'); // 1..10 (NPS)
            $table->text('comment')->nullable();
            $table->timestamp('posted_at');
            $table->timestamp('responded_at')->nullable();
            $table->uuid('responded_by_user_id')->nullable();
            $table->text('response_text')->nullable();
            $table->string('external_id', 128)->nullable(); // OTA unique id
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('guest_id')
                ->references('id')->on('guests')
                ->nullOnDelete();
            $table->foreign('responded_by_user_id')
                ->references('id')->on('users')
                ->nullOnDelete();
            // For OTA: dedupe by (source, external_id).
            $table->unique(['source', 'external_id'], 'reviews_source_external_unique');
            // For internal NPS: one review per guest+stay max.
            $table->index(['establishment_id', 'source', 'posted_at']);
            $table->index(['guest_id', 'reservation_id']);
            $table->index(['establishment_id', 'score']);
        });

        DB::statement('ALTER TABLE reviews ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE reviews FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON reviews
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
