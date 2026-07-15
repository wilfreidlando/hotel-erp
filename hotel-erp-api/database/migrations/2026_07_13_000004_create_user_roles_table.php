<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * user_roles (Module 4 — tenant-scoped role assignment).
 *
 * A user can hold one or more roles, scoped to a specific
 * establishment. The pivot stores:
 *   - the role_id (FK on the global `roles` table)
 *   - the establishment_id (FK on the tenant table)
 *   - the assignment timestamp + granter (audit)
 *   - optional department scope (subset of an establishment)
 *   - expiry (for short-lived admin delegates)
 *
 * RLS uses the establishment_id column so the same policy pattern
 * as `user_establishment` applies.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('user_roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('role_id');
            $table->uuid('establishment_id');
            $table->uuid('department_id')->nullable();
            $table->uuid('granted_by')->nullable();
            $table->timestamp('granted_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->uuid('revoked_by')->nullable();
            $table->string('revoked_reason', 256)->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('granted_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('revoked_by')->references('id')->on('users')->nullOnDelete();

            $table->unique(['user_id', 'role_id', 'establishment_id'], 'user_roles_user_role_est_unique');
            $table->index(['establishment_id', 'role_id']);
            $table->index(['user_id', 'revoked_at']);
            $table->index(['establishment_id', 'revoked_at']);
        });

        // RLS — same pattern as `user_establishment`
        DB::statement('ALTER TABLE user_roles ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE user_roles FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY user_roles_tenant_isolation ON user_roles
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS user_roles_tenant_isolation ON user_roles');
        DB::statement('ALTER TABLE user_roles DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('user_roles');
    }
};
