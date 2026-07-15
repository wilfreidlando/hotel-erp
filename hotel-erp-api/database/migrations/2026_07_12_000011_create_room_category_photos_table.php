<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Individual photos for a room category, ordered by display_order.
 * Used for the gallery; S3 URL stored, file stored on MinIO/S3.
 *
 * Tenant-scoped: each row carries `establishment_id` and is
 * protected by a PostgreSQL RLS policy mirroring the canonical
 * `establishment_id = current_setting('app.current_establishment_id')`
 * rule (ADR-0002).
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('room_category_photos', function (Blueprint $table) {
            $table->id();
            $table->uuid('room_category_id');
            $table->uuid('establishment_id');
            $table->string('s3_url', 512);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->foreign('room_category_id')
                ->references('id')
                ->on('room_categories')
                ->restrictOnDelete();

            $table->foreign('establishment_id')
                ->references('id')
                ->on('establishments')
                ->restrictOnDelete();

            $table->index(['room_category_id', 'display_order']);
            $table->index(['establishment_id']);
        });

        // Canonical tenant RLS policy (ADR-0002)
        DB::statement('ALTER TABLE room_category_photos ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY room_category_photo_tenant_isolation ON room_category_photos
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS room_category_photo_tenant_isolation ON room_category_photos');
        DB::statement('ALTER TABLE room_category_photos DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('room_category_photos');
    }
};
