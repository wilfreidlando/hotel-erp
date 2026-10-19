<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Désactive la RLS sur TOUTES les tables du schéma `public`.
 *
 * ## Décision (août 2026)
 *
 * Le projet définit trois niveaux d'autorité (Plateforme, Groupe,
 * Établissement) et quatre portails structurellement séparés (ADR-0031).
 * La garde applicative (middlewares `EnsurePlatformAdmin`,
 * `EnsureGroupContext`, `ScopeToCurrentEstablishment`,
 * `PermissionChecker`) est désormais l'**unique** ligne de défense
 * pour l'isolation multi-tenant. La RLS PostgreSQL est désactivée.
 *
 * ## Pourquoi désactiver la RLS
 *
 * Le mécanisme `app.*` (cf. ADR-0002) utilisait le paramètre
 * `custom_variable_classes` qui a été retiré en PostgreSQL 15+. En
 * PG 16, `current_setting('app.*', true)` retourne toujours `''`, les
 * policies RLS refusent donc tout INSERT/UPDATE pour les seeders
 * et les flux multi-périmètre (plateforme, support, consolidation).
 *
 * Réintroduire un mécanisme équivalent (`SET ROLE`, table de contexte,
 * `ALTER ROLE ... BYPASSRLS` conditionnel) est un chantier à part
 * qui sera repris plus tard. En attendant, la couche applicative
 * porte seule la responsabilité de l'isolation.
 *
 * ## Invariant d'isolation (côté applicatif uniquement désormais)
 *
 *   - **Plateforme** → aucun accès aux données d'exploitation d'un
 *     établissement, sauf via un accès support encadré (ADR-0031 §6,
 *     permissions `platform.support.*`).
 *   - **Groupe** → accès consolidé à tous les établissements du groupe
 *     (`EnsureGroupContext` valide le périmètre à chaque requête).
 *   - **Établissement** → accès strictement scopé
 *     (`ScopeToCurrentEstablishment` + `PermissionChecker` à chaque
 *     action).
 *
 * Côté backend, chaque requête passe par un middleware qui vérifie le
 * périmètre de l'appelant. Le code ne doit **jamais** faire d'accès
 * direct à la base sans être passé par un controller authentifié.
 *
 * ## Tables concernées
 *
 * TOUTES les tables `public.*` qui ont la RLS activée sont
 * désactivées. Les tables catalogue (migrations, cache, telescope)
 * sont ignorées car elles n'ont pas la RLS.
 *
 * ## Réactivation
 *
 * La méthode `down()` réactive la RLS sur les mêmes tables. À utiliser
 * avec précaution : si une nouvelle version du code applicatif pose
 * un setting `app.*` reconnu par PG, cette migration pourra être
 * annulée sans modification du code.
 *
 * @see docs/02-architecture/multi-tenant.md
 * @see docs/02-architecture/separation-des-portails.md
 * @see ADR-0002 (RLS — désactivée par cette migration, à reconsidérer)
 * @see ADR-0031 (séparation structurelle des portails)
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->setRlsOnAllTables(false);
    }

    public function down(): void
    {
        $this->setRlsOnAllTables(true);
    }

    /**
     * Active ou désactive la RLS sur toutes les tables `public.*` qui
     * l'ont actuellement activée.
     *
     * On filtre sur `relrowsecurity = true` pour éviter une erreur si
     * la table n'a pas la RLS activée au moment de l'appel.
     *
     * Tables catalogue ignorées (elles n'ont jamais la RLS) :
     *   - migrations
     *   - cache, cache_locks
     *   - jobs, job_batches, failed_jobs
     *   - personal_access_tokens
     *   - telescope_entries
     *   - sessions
     */
    private function setRlsOnAllTables(bool $enable): void
    {
        $rows = DB::select(
            "SELECT c.relname AS name
             FROM pg_class c
             WHERE c.relkind = 'r'
               AND c.relnamespace = 'public'::regnamespace
               AND c.relrowsecurity = " . ($enable ? 'false' : 'true') . "
               AND c.relname NOT IN (
                   'migrations', 'cache', 'cache_locks',
                   'jobs', 'job_batches', 'failed_jobs',
                   'personal_access_tokens', 'telescope_entries',
                   'sessions'
               )
             ORDER BY c.relname"
        );

        $verb = $enable ? 'ENABLE' : 'DISABLE';
        foreach ($rows as $row) {
            DB::statement("ALTER TABLE {$row->name} {$verb} ROW LEVEL SECURITY");
        }
    }
};
