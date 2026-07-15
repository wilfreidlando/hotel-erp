<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Roles (Module 4 — Administration & Sécurité des accès).
 *
 * A role is a named bundle of permissions (see `role_permissions`).
 * The catalogue is seeded by the application; the `slug` is the
 * stable identifier (e.g. `super_admin`, `establishment_admin`,
 * `manager`, `receptionist`, `housekeeper`, `accountant`).
 *
 * Roles are **global** by design — they are not tenant-scoped. The
 * assignment of a role to a user is tenant-scoped (see
 * `user_roles`). This keeps the catalogue stable across tenants
 * while still enforcing per-establishment membership.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 64)->unique();
            $table->string('name', 128);
            $table->string('description', 512)->nullable();
            $table->boolean('is_system')->default(false);
            $table->unsignedInteger('priority')->default(0);
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index(['is_system', 'priority']);
        });

        // Roles are a global catalogue — no RLS, no tenant filter.
        // Read access for any authenticated user (controllers still
        // authorize sensitive operations via policies).
        DB::statement('ALTER TABLE roles ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE roles FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY roles_global_read ON roles
            FOR SELECT
            USING (current_setting('app.bypass_rls', true) = 'true')
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS roles_global_read ON roles');
        DB::statement('ALTER TABLE roles DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('roles');
    }
};
