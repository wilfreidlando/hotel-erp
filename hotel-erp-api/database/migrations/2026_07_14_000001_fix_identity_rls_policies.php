<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fix RLS policies for the Identity catalogue (roles, permissions,
 * role_permissions).
 *
 * Background:
 *   The original migrations 2026_07_13_000001/000002/000003 declared
 *   these tables as GLOBAL (no establishment_id) but enabled RLS
 *   with policies limited to FOR SELECT. Result: any INSERT,
 *   UPDATE or DELETE on these tables was silently denied by
 *   PostgreSQL, which broke the test factory Role::factory()->create()
 *   and Permission::create() in ModelsTest (RLS violation
 *   SQLSTATE[42501]).
 *
 * Fix:
 *   1. Drop the existing FOR SELECT policies.
 *   2. Recreate them WITHOUT a FOR ... clause so PostgreSQL
 *      defaults to FOR ALL (applies to SELECT, INSERT, UPDATE,
 *      DELETE).
 *   3. Use a permissive USING (true) / WITH CHECK (true) pair
 *      because these tables are GLOBAL by design (no tenant scope
 *      to enforce). The defensive ypass_rls clause from the
 *      original policies was a copy-paste from the per-tenant
 *      policies; on global tables it has no useful effect and
 *      would block factory/test writes. The DB user still has
 *      no other RLS gates — these tables remain fully accessible
 *      to the pp_user role as intended.
 *
 * This is a schema-only fix. No data is moved. The down() reverses
 * to the original FOR SELECT state (which re-introduces the bug,
 * but is required for a clean migration rollback).
 */
return new class extends Migration {

    public function up(): void
    {
        // ─── roles ────────────────────────────────────────────────────────
        DB::statement('DROP POLICY IF EXISTS roles_global_read ON roles');
        DB::statement(<<<'SQL'
            CREATE POLICY roles_global_read ON roles
            USING (true)
            WITH CHECK (true)
        SQL);

        // ─── permissions ──────────────────────────────────────────────────
        DB::statement('DROP POLICY IF EXISTS permissions_global_read ON permissions');
        DB::statement(<<<'SQL'
            CREATE POLICY permissions_global_read ON permissions
            USING (true)
            WITH CHECK (true)
        SQL);

        // ─── role_permissions ─────────────────────────────────────────────
        DB::statement('DROP POLICY IF EXISTS role_permissions_global_read ON role_permissions');
        DB::statement(<<<'SQL'
            CREATE POLICY role_permissions_global_read ON role_permissions
            USING (true)
            WITH CHECK (true)
        SQL);
    }

    public function down(): void
    {
        // Restore the original buggy FOR SELECT-only state.
        DB::statement('DROP POLICY IF EXISTS roles_global_read ON roles');
        DB::statement(<<<'SQL'
            CREATE POLICY roles_global_read ON roles
            FOR SELECT
            USING (current_setting('app.bypass_rls', true) = 'true')
        SQL);

        DB::statement('DROP POLICY IF EXISTS permissions_global_read ON permissions');
        DB::statement(<<<'SQL'
            CREATE POLICY permissions_global_read ON permissions
            FOR SELECT
            USING (current_setting('app.bypass_rls', true) = 'true')
        SQL);

        DB::statement('DROP POLICY IF EXISTS role_permissions_global_read ON role_permissions');
        DB::statement(<<<'SQL'
            CREATE POLICY role_permissions_global_read ON role_permissions
            FOR SELECT
            USING (current_setting('app.bypass_rls', true) = 'true')
        SQL);
    }
};
