<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * D-086 — Rend `notifications.establishment_id` nullable + adapte
 * la policy RLS pour traiter le cas global.
 *
 * Contexte : les notifications émises par les listeners de session
 * (cf. `App\Listeners\Identity\AuditUserSessionListener`,
 * `NotifyNewDeviceLoginListener`) sont **globales** : elles
 * concernent la session/sécurité du user, pas un établissement
 * particulier. Avant cette migration, l'INSERT plantait avec
 * "null value in column establishment_id violates not-null
 * constraint".
 *
 * Postgres refuse d'altérer une colonne référencée par une policy
 * RLS — il faut dropper la policy, altérer, recréer.
 *
 * La nouvelle policy traite 3 cas :
 *   - `establishment_id IS NULL` : notification globale, lisible
 *     partout (sécurité, session).
 *   - `establishment_id = current_setting(...)` : notification
 *     métier, lisible dans le scope tenant courant.
 *   - `bypass_rls = 'true'` : bypass plateforme/admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Dropper la policy existante (référencée par establishment_id).
        DB::statement('ALTER TABLE notifications DISABLE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON notifications');

        // 2. Rendre la colonne nullable.
        Schema::table('notifications', function (Blueprint $table): void {
            $table->uuid('establishment_id')->nullable()->change();
        });

        // 3. Recréer la policy avec le cas NULL (notifications globales).
        DB::statement('ALTER TABLE notifications ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE notifications FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON notifications
            USING (
                establishment_id IS NULL
                OR establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                establishment_id IS NULL
                OR establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE notifications DISABLE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON notifications');

        Schema::table('notifications', function (Blueprint $table): void {
            $table->uuid('establishment_id')->nullable(false)->change();
        });

        // Restaurer la policy d'origine (NOT NULL + scope tenant).
        DB::statement('ALTER TABLE notifications ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE notifications FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON notifications
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }
};
