<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('room_category_id')->nullable(); // FK to Module 3; nullable until categories exist
            $table->string('number', 16);                // e.g. "101", "2A"
            $table->unsignedSmallInteger('floor')->nullable();
            $table->string('building', 64)->nullable();   // physical building identifier
            $table->string('wing', 64)->nullable();      // physical wing / corridor
            $table->decimal('area_sqm', 8, 2)->nullable();
            $table->unsignedTinyInteger('max_occupancy')->default(2);
            $table->string('bed_type', 24)->default('DOUBLE'); // SINGLE, DOUBLE, TWIN, QUEEN, KING, SUITE

            // Status enum — room-specific states
            $table->string('status', 32)->default('VACANT_CLEAN');

            // Blocking fields
            $table->string('blocked_reason', 128)->nullable();
            $table->timestamp('blocked_until')->nullable();

            $table->text('notes')->nullable();

            // Offline-first fields
            $table->boolean('created_offline')->default(false);
            $table->string('terminal_id', 64)->nullable();
            $table->timestamp('synced_at')->nullable();

            // Lamport clock for LWW conflict resolution (ADR-0004)
            $table->bigInteger('lamport_seq')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')
                ->on('establishments')
                ->restrictOnDelete();

            // Unique per establishment: one number per floor/building/wing combo
            $table->unique(['establishment_id', 'number'], 'rooms_establishment_number_unique');
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'floor']);
            $table->index(['establishment_id', 'building', 'wing']);
            $table->index(['establishment_id', 'room_category_id']);
        });

        DB::statement('ALTER TABLE rooms REPLICA IDENTITY FULL');

        // Canonical tenant RLS policy
        DB::statement('ALTER TABLE rooms ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY room_tenant_isolation ON rooms
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS room_tenant_isolation ON rooms');
        DB::statement('ALTER TABLE rooms DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('rooms');
    }
};
