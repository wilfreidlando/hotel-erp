<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Suite de 2026_08_11_000001_move_subscription_to_group.php — les
 * policies RLS des 3 tables du module Souscription utilisaient
 * `establishment_id`/`app.current_establishment_id`. Reposées sur
 * `group_id`/`app.current_group_id` (posé par `EnsureGroupContext`,
 * même mécanisme que la barrière établissement — voir ADR-0033 §2.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscriptions');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON subscriptions
                FOR ALL
                USING (
                    group_id = current_setting('app.current_group_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
                WITH CHECK (
                    group_id = current_setting('app.current_group_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_quota_usages');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON subscription_quota_usages
                FOR ALL
                USING (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_quota_usages.subscription_id
                          AND (
                              s.group_id = current_setting('app.current_group_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                )
                WITH CHECK (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_quota_usages.subscription_id
                          AND (
                              s.group_id = current_setting('app.current_group_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                );
        SQL);

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_invoices');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON subscription_invoices
                FOR ALL
                USING (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_invoices.subscription_id
                          AND (
                              s.group_id = current_setting('app.current_group_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                )
                WITH CHECK (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_invoices.subscription_id
                          AND (
                              s.group_id = current_setting('app.current_group_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                );
        SQL);
    }

    /**
     * Ne recrée PAS les policies establishment_id ici : au moment où
     * cette `down()` s'exécute (avant celle de la migration
     * précédente, ordre normal de `migrate:rollback`), la colonne
     * `establishment_id` n'existe plus encore sur `subscriptions` —
     * seule `2026_08_11_000001_move_subscription_to_group::down()`
     * peut le faire, une fois la colonne restaurée. On se contente
     * ici de lever les policies group_id pour ne pas bloquer son
     * `dropColumn('group_id')`.
     */
    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscriptions');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_quota_usages');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_invoices');
    }
};
