<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pivot : rattachement utilisateur → groupe (périmètre 2).
 *
 * Avant cette migration, le code ne connaissait que le pivot
 * `user_establishment` (utilisateur → établissement). Le périmètre
 * groupe (responsable de groupe, contrôleur de gestion groupe, etc.)
 * n'avait aucune représentation — c'est l'écart bloquant P-É1 du
 * modèle de permissions.
 *
 * Avec ce pivot, un utilisateur peut détenir un rattachement de
 * périmètre groupe sans détenir aucun rattachement d'établissement.
 * C'est l'invariant P4 + permissions §2 (non-transitivité).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_groups', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('group_id');
            $table->string('role_slug', 64); // group_admin, group_viewer, etc.
            $table->boolean('active')->default(true);
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('left_at')->nullable();
            $table->uuid('granted_by')->nullable();
            $table->uuid('revoked_by')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revoked_reason')->nullable();
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('group_id')
                ->references('id')->on('groups')->cascadeOnDelete();

            $table->unique(['user_id', 'group_id', 'role_slug'], 'user_groups_unique');
            $table->index(['group_id', 'active']);
            $table->index(['user_id', 'active']);
        });

        // RLS : isolation par group_id (famille B — donnée groupe).
        DB::statement('ALTER TABLE user_groups ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE user_groups FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY user_groups_tenant_isolation ON user_groups
            USING (
                group_id = current_setting('app.current_group_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                group_id = current_setting('app.current_group_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS user_groups_tenant_isolation ON user_groups');
        Schema::dropIfExists('user_groups');
    }
};
