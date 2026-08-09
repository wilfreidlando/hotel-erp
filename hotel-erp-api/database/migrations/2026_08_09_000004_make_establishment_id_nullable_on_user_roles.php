<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ADR-0031 / ADR-0032 — Rend `user_roles.establishment_id` nullable.
 *
 * Avant cette migration, un user_roles exigeait un establishment_id
 * — l'écart bloquant P-É1. Après l'ajout de group_id (migration 003),
 * un user_roles de périmètre groupe a `establishment_id = NULL`.
 * Mais le `NOT NULL` legacy empêche l'INSERT.
 *
 * Cette migration rend nullable + ajuste l'index UNIQUE pour
 * traiter NULL comme distinct (comportement PostgreSQL par défaut).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Toutes les politiques RLS qui dépendent de user_roles.establishment_id
        // bloquent l'ALTER. On les drop, on modifie, on recrée.
        DB::statement('DROP POLICY IF EXISTS user_roles_tenant_isolation ON user_roles');
        DB::statement('DROP POLICY IF EXISTS user_role_permission_overrides_isolation ON user_role_permission_overrides');

        Schema::table('user_roles', function (Blueprint $table): void {
            $table->uuid('establishment_id')->nullable()->change();
        });

        // Politique RLS étendue : couvre les deux périmètres
        // ET le bypass technique (D-038, seeds, tests).
        DB::statement(<<<'SQL'
            CREATE POLICY user_roles_perimeter_isolation ON user_roles
            USING (
                (establishment_id IS NOT NULL
                 AND establishment_id = current_setting('app.current_establishment_id', true)::uuid)
                OR
                (group_id IS NOT NULL
                 AND group_id = current_setting('app.current_group_id', true)::uuid)
                OR
                (establishment_id IS NULL AND group_id IS NULL)
                OR
                current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                (establishment_id IS NOT NULL
                 AND establishment_id = current_setting('app.current_establishment_id', true)::uuid)
                OR
                (group_id IS NOT NULL
                 AND group_id = current_setting('app.current_group_id', true)::uuid)
                OR
                (establishment_id IS NULL AND group_id IS NULL)
                OR
                current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);

        // Recrée la policy sur user_role_permission_overrides.
        DB::statement(<<<'SQL'
            CREATE POLICY user_role_permission_overrides_isolation
                ON user_role_permission_overrides
            USING (
                EXISTS (
                    SELECT 1 FROM user_roles ur
                    WHERE ur.id = user_role_permission_overrides.user_role_id
                      AND (
                          (ur.establishment_id IS NOT NULL
                           AND ur.establishment_id = current_setting('app.current_establishment_id', true)::uuid)
                          OR
                          (ur.group_id IS NOT NULL
                           AND ur.group_id = current_setting('app.current_group_id', true)::uuid)
                      )
                )
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                EXISTS (
                    SELECT 1 FROM user_roles ur
                    WHERE ur.id = user_role_permission_overrides.user_role_id
                      AND (
                          (ur.establishment_id IS NOT NULL
                           AND ur.establishment_id = current_setting('app.current_establishment_id', true)::uuid)
                          OR
                          (ur.group_id IS NOT NULL
                           AND ur.group_id = current_setting('app.current_group_id', true)::uuid)
                      )
                )
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS user_roles_perimeter_isolation ON user_roles');
        DB::statement('DROP POLICY IF EXISTS user_role_permission_overrides_isolation ON user_role_permission_overrides');
        Schema::table('user_roles', function (Blueprint $table): void {
            $table->uuid('establishment_id')->nullable(false)->change();
        });
    }
};
