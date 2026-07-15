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
        Schema::create('room_status_history', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('room_id');
            $table->uuid('establishment_id');            // denormalized for RLS scoping
            $table->string('previous_status', 32)->nullable();
            $table->string('new_status', 32);
            $table->uuid('changed_by_user_id')->nullable();
            $table->string('terminal_id', 64)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('changed_at');

            $table->foreign('room_id')
                ->references('id')
                ->on('rooms')
                ->restrictOnDelete();

            $table->foreign('establishment_id')
                ->references('id')
                ->on('establishments')
                ->restrictOnDelete();

            $table->index(['room_id', 'changed_at']);
            $table->index(['establishment_id', 'changed_at']);
        });

        DB::statement('ALTER TABLE room_status_history REPLICA IDENTITY FULL');

        DB::statement('ALTER TABLE room_status_history ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY room_status_history_tenant_isolation ON room_status_history
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS room_status_history_tenant_isolation ON room_status_history');
        DB::statement('ALTER TABLE room_status_history DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('room_status_history');
    }
};
