<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pivot table: which equipment items belong to which room categories.
 *
 * Tenant-scoped: every pivot row carries `establishment_id` and is
 * protected by a PostgreSQL RLS policy mirroring the canonical
 * `establishment_id = current_setting('app.current_establishment_id')`
 * rule (ADR-0002). This protects the pivot from direct DB access
 * (PowerSync sync, manual DB::table(), admin queries) that would
 * otherwise bypass the Eloquent global scope on RoomCategory.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('room_category_equipment', function (Blueprint $table) {
            $table->uuid('room_category_id');
            $table->unsignedBigInteger('equipment_id');
            $table->uuid('establishment_id');
            $table->timestamps();

            $table->foreign('room_category_id')
                ->references('id')
                ->on('room_categories')
                ->restrictOnDelete();

            $table->foreign('equipment_id')
                ->references('id')
                ->on('equipment')
                ->restrictOnDelete();

            $table->foreign('establishment_id')
                ->references('id')
                ->on('establishments')
                ->restrictOnDelete();

            $table->primary(['room_category_id', 'equipment_id']);
            $table->index(['establishment_id']);
        });

        // Canonical tenant RLS policy (ADR-0002)
        DB::statement('ALTER TABLE room_category_equipment ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY room_category_equipment_tenant_isolation ON room_category_equipment
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS room_category_equipment_tenant_isolation ON room_category_equipment');
        DB::statement('ALTER TABLE room_category_equipment DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('room_category_equipment');
    }
};
