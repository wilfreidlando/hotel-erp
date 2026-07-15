<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Room categories: commercial types of rooms (Standard, Deluxe, Suite, ...).
 * Each category is scoped to one establishment (BelongsToTenant).
 *
 * Note: photos are stored as JSON array by default; for large galleries
 * use the separate room_category_photos table with display_order.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('room_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->text('commercial_description')->nullable();
            $table->unsignedTinyInteger('standard_capacity')->default(2);
            $table->decimal('base_rate', 10, 2)->default(0.00);
            $table->jsonb('photos')->nullable();        // legacy: array of S3 URLs
            $table->string('status', 32)->default('active'); // active, inactive
            $table->bigInteger('lamport_seq')->default(0);   // ADR-0004 — per-establishment Lamport clock
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')
                ->on('establishments')
                ->restrictOnDelete();

            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'name']);
            $table->index(['establishment_id', 'lamport_seq']);
        });

        DB::statement("ALTER TABLE room_categories REPLICA IDENTITY FULL");

        // Canonical tenant RLS policy
        DB::statement('ALTER TABLE room_categories ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE room_categories FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY room_category_tenant_isolation ON room_categories
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS room_category_tenant_isolation ON room_categories');
        DB::statement('ALTER TABLE room_categories DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('room_categories');
    }
};
