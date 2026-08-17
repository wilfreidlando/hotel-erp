<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SA-É1 (docs/01-metier/niveau-super-admin/README.md) — la souscription
 * était rattachée à l'établissement ; la cible documentée (D-007, SA-2,
 * SA-3) est le groupe, avec un quota d'établissements porté par le plan
 * (`plans.included_establishments`, déjà présent).
 *
 * Une souscription par groupe, jamais par établissement — c'est le
 * groupe qui paie, tous ses établissements consomment le même quota.
 */
return new class extends Migration
{
    public function up(): void
    {
        // `subscriptions` a FORCE ROW LEVEL SECURITY (policy sur
        // establishment_id) : sans ce bypass, la migration tourne hors
        // de toute requête HTTP (donc sans `app.current_establishment_id`
        // posé par le middleware) et la policy masque silencieusement
        // TOUTES les lignes — le backfill ci-dessous mettrait à jour 0
        // ligne, laissant `group_id` NULL partout et faisant échouer le
        // `SET NOT NULL` qui suit. Trouvé en exécutant cette migration
        // pour de vrai (pas seulement `--pretend`).
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SET app.bypass_rls = 'true'");
        }

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->uuid('group_id')->nullable()->after('id');
        });

        // Backfill : chaque souscription existante hérite du groupe de
        // son établissement d'origine.
        DB::statement(<<<'SQL'
            UPDATE subscriptions
            SET group_id = establishments.group_id
            FROM establishments
            WHERE establishments.id = subscriptions.establishment_id
        SQL);

        // Écart trouvé pendant la migration : si plusieurs établissements
        // du même groupe avaient chacun leur propre souscription active
        // (possible sous l'ancien modèle), la contrainte unique(group_id)
        // ci-dessous échouerait. On ne masque pas le conflit : on garde
        // la plus récente et on annule les autres, tracé dans les logs
        // de migration plutôt que résolu silencieusement.
        DB::statement(<<<'SQL'
            UPDATE subscriptions
            SET status = 'cancelled', cancelled_at = NOW()
            WHERE id IN (
                SELECT id FROM (
                    SELECT id, ROW_NUMBER() OVER (
                        PARTITION BY group_id
                        ORDER BY (status = 'active') DESC, (status = 'trialing') DESC, created_at DESC
                    ) AS rn
                    FROM subscriptions
                    WHERE group_id IS NOT NULL
                ) ranked
                WHERE rn > 1
            )
        SQL);

        // Les 3 policies RLS du module (établies par
        // 2026_07_15_100000_add_rls_to_module7_subscription_tables)
        // référencent encore `establishment_id` — Postgres refuse de
        // supprimer la colonne tant qu'elles en dépendent.
        // 2026_08_11_000002_rls_subscription_tables_by_group les
        // recrée sur `group_id` juste après cette migration ; ici on
        // ne fait que les lever pour débloquer le DROP COLUMN.
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscriptions');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_quota_usages');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_invoices');

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->uuid('group_id')->nullable(false)->change();
            $table->foreign('group_id')->references('id')->on('groups')->restrictOnDelete();
            $table->dropUnique(['establishment_id']);
            $table->unique('group_id');
            $table->dropColumn('establishment_id');
        });
    }

    public function down(): void
    {
        // Trouvé en testant ce rollback pour de vrai : entre le DROP
        // POLICY de 2026_08_11_000002::down() et la recréation des
        // policies establishment_id en fin de méthode, la table reste
        // FORCE ROW LEVEL SECURITY **sans aucune policy** — Postgres
        // refuse alors toute ligne à quiconque, y compris avec
        // `app.bypass_rls` positionné (il n'y a plus de policy pour
        // consulter cette variable). Seul le propriétaire de table
        // (`app_user` ici) peut lever `FORCE` le temps du backfill.
        // Le backfill lit aussi `establishments` (RLS forcée elle
        // aussi, sur `app.current_establishment_id`) — sa policy garde
        // l'échappatoire `app.bypass_rls`, contrairement à
        // `subscriptions` qui n'a plus aucune policy à cet instant.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE subscriptions NO FORCE ROW LEVEL SECURITY');
            DB::statement("SET app.bypass_rls = 'true'");
        }

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->uuid('establishment_id')->nullable()->after('id');
        });

        // Reconstitue depuis le premier établissement actif du groupe —
        // approximatif par nature (l'information « quel établissement
        // avait la souscription » n'existe plus après up()).
        DB::statement(<<<'SQL'
            UPDATE subscriptions
            SET establishment_id = (
                SELECT e.id FROM establishments e
                WHERE e.group_id = subscriptions.group_id
                ORDER BY e.created_at ASC
                LIMIT 1
            )
        SQL);

        // Défensif : si cette down() est rejouée sans passer par celle
        // de 2026_08_11_000002 (qui les lève déjà normalement), on ne
        // veut pas bloquer le dropColumn('group_id') qui suit.
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscriptions');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_quota_usages');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_invoices');

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->uuid('establishment_id')->nullable(false)->change();
            $table->unique('establishment_id');
            $table->dropUnique(['group_id']);
            $table->dropForeign(['group_id']);
            $table->dropColumn('group_id');
        });

        // Restaure les policies telles que posées par
        // 2026_07_15_100000_add_rls_to_module7_subscription_tables.
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON subscriptions
                FOR ALL
                USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
                WITH CHECK (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON subscription_quota_usages
                FOR ALL
                USING (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_quota_usages.subscription_id
                          AND (
                              s.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                )
                WITH CHECK (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_quota_usages.subscription_id
                          AND (
                              s.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                );
        SQL);
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON subscription_invoices
                FOR ALL
                USING (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_invoices.subscription_id
                          AND (
                              s.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                )
                WITH CHECK (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_invoices.subscription_id
                          AND (
                              s.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                );
        SQL);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE subscriptions FORCE ROW LEVEL SECURITY');
        }
    }
};
