<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint C3 — M1 (Établissements — structure physique).
 *
 * Buildings > Wings > Floors > Rooms chain. Each level has a parent FK
 * to the level above (rooms already have `room_category_id` + a
 * per-room number; the new columns add the physical location).
 *
 * RLS + FORCE pattern matches the other tenant-scoped tables
 * (cf. Sprint 2 + 4 hot-fixes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buildings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 16); // e.g. "A", "B", "MAIN"
            $table->string('name', 128);
            $table->integer('floors_above_ground')->default(0);
            $table->integer('floors_below_ground')->default(0);
            $table->integer('build_year')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'code'], 'buildings_est_code_unique');
            $table->index(['establishment_id']);
        });

        Schema::create('wings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('building_id');
            $table->string('code', 16); // e.g. "A-NORTH", "A-SOUTH"
            $table->string('name', 128);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('building_id')
                ->references('id')->on('buildings')
                ->cascadeOnDelete();
            $table->unique(['building_id', 'code'], 'wings_building_code_unique');
            $table->index(['establishment_id', 'building_id']);
        });

        Schema::create('floors', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('building_id');
            $table->uuid('wing_id')->nullable();
            $table->integer('level'); // -1, 0, 1, 2, 3, ...
            $table->string('name', 128)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('building_id')
                ->references('id')->on('buildings')
                ->cascadeOnDelete();
            $table->foreign('wing_id')
                ->references('id')->on('wings')
                ->nullOnDelete();
            $table->unique(['building_id', 'wing_id', 'level'], 'floors_building_wing_level_unique');
            $table->index(['establishment_id', 'building_id']);
        });

        // Add FK columns to the rooms table. We use NULL allowed +
        // SET NULL on delete so the existing data is preserved.
        Schema::table('rooms', function (Blueprint $table): void {
            $table->uuid('building_id')->nullable()->after('room_category_id');
            $table->uuid('wing_id')->nullable()->after('building_id');
            $table->uuid('floor_id')->nullable()->after('wing_id');
            $table->foreign('building_id')
                ->references('id')->on('buildings')
                ->nullOnDelete();
            $table->foreign('wing_id')
                ->references('id')->on('wings')
                ->nullOnDelete();
            $table->foreign('floor_id')
                ->references('id')->on('floors')
                ->nullOnDelete();
            $table->index(['building_id', 'floor_id']);
        });

        // RLS + FORCE for the three new tables.
        foreach (['buildings', 'wings', 'floors'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement(<<<SQL
                CREATE POLICY tenant_isolation ON {$table}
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
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table): void {
            $table->dropForeign(['building_id']);
            $table->dropForeign(['wing_id']);
            $table->dropForeign(['floor_id']);
            $table->dropColumn(['building_id', 'wing_id', 'floor_id']);
        });

        Schema::dropIfExists('floors');
        Schema::dropIfExists('wings');
        Schema::dropIfExists('buildings');
    }
};
