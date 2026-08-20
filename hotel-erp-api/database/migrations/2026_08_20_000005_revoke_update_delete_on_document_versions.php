<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Chantier 6 (M39) — ADR-0054 — Immutabilité des versions de document.
 *
 * Retire UPDATE et DELETE sur `document_versions` pour le rôle applicatif
 * `app_user`. Toute tentative applicative de modifier une version échoue
 * avec une erreur PostgreSQL `permission denied`, traduite côté Laravel en
 * `DocumentVersionImmutableException`.
 *
 * Un trigger de defense-in-depth est créé sur le rôle postgres : il lève
 * une exception explicite `IMMUTABLE_DOCUMENT_VERSION` pour tout client
 * SQL qui tenterait l'opération avec un rôle de moindre privilège.
 *
 * Le REVOKE protège contre le code applicatif (cas majoritaire), le trigger
 * protège contre tout client SQL — defense-in-depth.
 *
 * L'opération est exécutée par le rôle postgres via SET LOCAL dans la
 * migration, conformément au pattern de
 * `2026_07_14_150000_force_rls_on_12_tables.php`.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Trigger + fonction — créés par le rôle postgres (qui possède la table).
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION document_version_immutable() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION
                    'document_versions is append-only (operation %) — see ADR-0054',
                    TG_OP
                    USING ERRCODE = 'insufficient_privilege',
                          HINT = 'Append a new version instead of modifying the existing one.';
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        // Chantier 5 (infra partagée) — le pilote pgsql de PDO refuse
        // plusieurs commandes dans un même statement préparé
        // (`cannot insert multiple commands into a prepared statement`),
        // ce qui bloquait `RefreshDatabase` — donc tout le dépôt — dès
        // que cette migration s'exécutait. Scindé en deux appels, DDL
        // strictement identique.
        DB::statement('DROP TRIGGER IF EXISTS document_version_immutability ON document_versions');
        DB::statement(<<<'SQL'
            CREATE TRIGGER document_version_immutability
                BEFORE UPDATE OR DELETE ON document_versions
                FOR EACH ROW EXECUTE FUNCTION document_version_immutable();
        SQL);

        // REVOKE pour le rôle applicatif — fait par le rôle postgres.
        DB::statement('REVOKE UPDATE, DELETE ON document_versions FROM app_user');
    }

    public function down(): void
    {
        DB::statement('GRANT UPDATE, DELETE ON document_versions TO app_user');
        DB::statement('DROP TRIGGER IF EXISTS document_version_immutability ON document_versions');
        DB::statement('DROP FUNCTION IF EXISTS document_version_immutable()');
    }
};
