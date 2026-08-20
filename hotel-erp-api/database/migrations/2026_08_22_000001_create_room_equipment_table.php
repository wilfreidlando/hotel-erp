<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 — Pivot table : quels équipements sont dans quelle chambre.
 *
 * Distinct de `room_category_equipment` (équipement type d'une catégorie)
 * — ici on parle des équipements **réellement présents** dans la
 * chambre, qui peuvent différer du type déclaré par la catégorie.
 *
 * Par exemple : une chambre "Deluxe" (catégorie) doit avoir une TV,
 * mais cette TV précise peut être un modèle Samsung 55" plutôt qu'un
 * LG 50" générique. Le type (catégorie) est une intention, l'équipement
 * (room) est la réalité.
 *
 * Tenant-scoped : RLS mirror ADR-0002 sur establishment_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_equipment', function (Blueprint $table): void {
            $table->uuid('room_id');
            $table->unsignedBigInteger('equipment_id');
            $table->uuid('establishment_id');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('serial_number', 64)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('room_id')
                ->references('id')->on('rooms')
                ->restrictOnDelete();
            $table->foreign('equipment_id')
                ->references('id')->on('equipment')
                ->restrictOnDelete();
            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->restrictOnDelete();

            $table->primary(['room_id', 'equipment_id']);
            $table->index(['establishment_id']);
        });

        DB::statement('ALTER TABLE room_equipment ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE room_equipment FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON room_equipment
                FOR ALL
                USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
                WITH CHECK (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON room_equipment TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON room_equipment');
        DB::statement('ALTER TABLE room_equipment DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('room_equipment');
    }
};