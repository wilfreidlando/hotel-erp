<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Écart trouvé le 9 août 2026 (session parcours-portails, épreuve
 * frontend) : `2026_07_17_000004_create_support_tables.php` posait
 * les deux policies RLS de `support_tickets`/`support_messages` sans
 * le second argument `missing_ok = true` sur
 * `current_setting('app.current_establishment_id')` — seul point du
 * schéma dans ce cas, toutes les autres policies du dépôt l'utilisent
 * correctement. Conséquence : toute requête sans contexte
 * établissement déjà posé (le cas normal d'une requête plate-forme,
 * `GET /platform/support/tickets`) lève
 * `SQLSTATE[42704]: paramètre de configuration … non reconnu` au
 * lieu de filtrer silencieusement (comportement attendu, cf. les
 * policies analogues sur `establishments`, `rooms`, `user_roles`).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP POLICY IF EXISTS support_tickets_tenant_isolation ON support_tickets');
        DB::statement(
            'CREATE POLICY support_tickets_tenant_isolation ON support_tickets '
            . 'USING (establishment_id = current_setting(\'app.current_establishment_id\', true)::uuid '
            . '      OR current_setting(\'app.bypass_rls\', true) = \'true\')'
        );

        DB::statement('DROP POLICY IF EXISTS support_messages_tenant_isolation ON support_messages');
        DB::statement(
            'CREATE POLICY support_messages_tenant_isolation ON support_messages '
            . 'USING (EXISTS (SELECT 1 FROM support_tickets t '
            . '        WHERE t.id = support_messages.ticket_id '
            . '          AND (t.establishment_id = current_setting(\'app.current_establishment_id\', true)::uuid '
            . '               OR current_setting(\'app.bypass_rls\', true) = \'true\')))'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP POLICY IF EXISTS support_tickets_tenant_isolation ON support_tickets');
        DB::statement(
            'CREATE POLICY support_tickets_tenant_isolation ON support_tickets '
            . 'USING (establishment_id = current_setting(\'app.current_establishment_id\')::uuid '
            . '      OR current_setting(\'app.bypass_rls\', true) = \'true\')'
        );

        DB::statement('DROP POLICY IF EXISTS support_messages_tenant_isolation ON support_messages');
        DB::statement(
            'CREATE POLICY support_messages_tenant_isolation ON support_messages '
            . 'USING (EXISTS (SELECT 1 FROM support_tickets t '
            . '        WHERE t.id = support_messages.ticket_id '
            . '          AND (t.establishment_id = current_setting(\'app.current_establishment_id\')::uuid '
            . '               OR current_setting(\'app.bypass_rls\', true) = \'true\')))'
        );
    }
};
