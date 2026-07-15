<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Terminals: every physical device that interacts with the platform
 * is registered as a terminal. A terminal holds a Sanctum token
 * (with `establishment_id` + `terminal_id` claims) and a PowerSync
 * identity. Revoking a terminal revokes both.
 *
 * Types: reception, restaurant_pos, bar_pos, housekeeping_tablet,
 * maintenance_tablet, caisse, kiosk, management.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('terminals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('department_id')->nullable();
            $table->string('name');                             // human label, e.g. "Reception Desk 1"
            $table->string('type', 32);                         // reception, restaurant_pos, ...
            $table->string('device_id', 128)->unique();         // hardware ID (MAC, Android ID, ...)
            $table->string('platform', 16)->nullable();         // ios, android, web, windows
            $table->string('app_version', 16)->nullable();
            $table->string('status', 32)->default('active');    // active, revoked, lost, decommissioned
            $table->timestamp('revoked_at')->nullable();
            $table->uuid('revoked_by')->nullable();             // user id who revoked
            $table->string('revocation_reason')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_seen_ip', 45)->nullable();
            $table->unsignedInteger('sanctum_token_id')->nullable();
            $table->jsonb('capabilities')->nullable();          // allowed operations (POS, refund, ...)
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'type']);
        });

        DB::statement("ALTER TABLE terminals REPLICA IDENTITY FULL");

        DB::statement('ALTER TABLE terminals ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE terminals FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY terminal_tenant_isolation ON terminals
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS terminal_tenant_isolation ON terminals');
        DB::statement('ALTER TABLE terminals DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('terminals');
    }
};
