<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ADR-0032 — RBAC granulaire à trois périmètres.
 *
 * Étend le schéma RBAC existant pour :
 *   1. Stamping de scope sur `permissions` et `roles` (dérivé
 *      du slug de permission, mais indexable pour les filtres).
 *   2. Flag `is_custom` sur les rôles (catalogue fermé vs custom
 *      créé par un client — D-021).
 *   3. Traçabilité de l'auteur d'un rôle custom.
 *   4. Ajout de `group_id` à `user_roles` (périmètre groupe).
 *   5. Contrainte CHECK : exactement un de `group_id` /
 *      `establishment_id` (P4 — non-transitivité).
 *   6. Table `user_role_permission_overrides` pour les retraits
 *      par utilisateur (D-021 §3 : affinage par retrait seulement).
 *
 * Note multi-tenant : les permissions sont globales (catalogue
 * partagé), les rôles sont par tenant (un groupe ou un
 * établissement a ses propres instances de rôles). Cf. ADR-0032 §2.4.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ─── 1. Scope sur permissions ────────────────────────────────
        Schema::table('permissions', function (Blueprint $table): void {
            $table->string('scope', 32)->default('establishment')->after('slug');
            $table->boolean('is_sensitive')->default(false)->after('group');
            $table->index('scope');
        });

        DB::statement("
            UPDATE permissions
            SET scope = CASE
                WHEN slug LIKE 'platform.%' THEN 'platform'
                WHEN slug LIKE 'group.%' THEN 'group'
                WHEN slug LIKE 'establishment.%' THEN 'establishment'
                ELSE 'establishment'
            END
        ");

        // ─── 2. Scope + is_custom sur roles ──────────────────────────
        Schema::table('roles', function (Blueprint $table): void {
            $table->string('scope', 32)->default('establishment')->after('slug');
            $table->boolean('is_custom')->default(false)->after('is_system');
            $table->uuid('owner_group_id')->nullable()->after('description');
            $table->uuid('owner_establishment_id')->nullable()->after('owner_group_id');

            $table->index('scope');
            $table->index(['scope', 'is_custom']);
        });

        DB::statement("
            UPDATE roles
            SET scope = CASE
                WHEN slug = 'super_admin' THEN 'platform'
                ELSE 'establishment'
            END
        ");

        // ─── 3. user_roles : ajout de group_id + CHECK ──────────────
        Schema::table('user_roles', function (Blueprint $table): void {
            $table->uuid('group_id')->nullable()->after('establishment_id');
            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
            $table->index('group_id');
        });

        // Contrainte CHECK : exactement un de group_id / establishment_id,
        // OU les deux NULL (rôles plateforme).
        DB::statement(<<<'SQL'
            ALTER TABLE user_roles
            ADD CONSTRAINT user_roles_perimeter_check
            CHECK (
                (group_id IS NOT NULL AND establishment_id IS NULL)
                OR
                (group_id IS NULL AND establishment_id IS NOT NULL)
                OR
                (group_id IS NULL AND establishment_id IS NULL)
            )
        SQL);

        // ─── 4. user_role_permission_overrides ──────────────────────
        Schema::create('user_role_permission_overrides', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('user_role_id');
            $table->uuid('permission_id');
            $table->text('reason')->nullable();
            $table->uuid('granted_by');
            $table->timestamp('granted_at')->useCurrent();
            $table->timestamp('revoked_at')->nullable();
            $table->uuid('revoked_by')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('user_role_id')->references('id')->on('user_roles')->cascadeOnDelete();
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
            $table->foreign('granted_by')->references('id')->on('users')->nullOnDelete();

            $table->unique(['user_role_id', 'permission_id'], 'urpo_unique');
            $table->index(['user_id', 'revoked_at']);
            $table->index('permission_id');
        });

        DB::statement('ALTER TABLE user_role_permission_overrides ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE user_role_permission_overrides FORCE ROW LEVEL SECURITY');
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

        // ─── 5. FK owner_* sur roles ─────────────────────────────────
        Schema::table('roles', function (Blueprint $table): void {
            $table->foreign('owner_group_id')->references('id')->on('groups')->nullOnDelete();
            $table->foreign('owner_establishment_id')->references('id')->on('establishments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropForeign(['owner_group_id']);
            $table->dropForeign(['owner_establishment_id']);
            $table->dropColumn(['owner_group_id', 'owner_establishment_id']);
        });

        DB::statement('DROP POLICY IF EXISTS user_role_permission_overrides_isolation ON user_role_permission_overrides');
        Schema::dropIfExists('user_role_permission_overrides');

        DB::statement('ALTER TABLE user_roles DROP CONSTRAINT IF EXISTS user_roles_perimeter_check');
        Schema::table('user_roles', function (Blueprint $table): void {
            $table->dropForeign(['group_id']);
            $table->dropIndex(['group_id']);
            $table->dropColumn('group_id');
        });

        Schema::table('roles', function (Blueprint $table): void {
            $table->dropIndex(['scope', 'is_custom']);
            $table->dropIndex(['scope']);
            $table->dropColumn(['scope', 'is_custom']);
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropIndex(['scope']);
            $table->dropColumn(['scope', 'is_sensitive']);
        });
    }
};
