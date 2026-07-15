<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * role_permissions (Module 4 — pivot).
 *
 * Many-to-many between `roles` and `permissions`. Composite primary
 * key keeps the pivot append-only and lets us toggle membership
 * with a single delete.
 *
 * No timestamps and no soft deletes by design — a permission grant
 * is a present-tense fact, not a lifecycle.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->uuid('role_id');
            $table->uuid('permission_id');
            $table->timestamp('granted_at')->useCurrent();

            $table->primary(['role_id', 'permission_id']);
            $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
        });

        // Global table, no RLS — same access policy as `roles`.
        DB::statement('ALTER TABLE role_permissions ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE role_permissions FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY role_permissions_global_read ON role_permissions
            FOR SELECT
            USING (current_setting('app.bypass_rls', true) = 'true')
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS role_permissions_global_read ON role_permissions');
        DB::statement('ALTER TABLE role_permissions DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('role_permissions');
    }
};
