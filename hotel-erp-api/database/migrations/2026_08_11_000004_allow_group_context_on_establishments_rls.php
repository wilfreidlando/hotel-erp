<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Écart trouvé en construisant SA-É2 : la policy RLS
 * `establishment_tenant_isolation` (posée le 12 juillet) est
 * strictement self-référentielle —
 * `id = current_setting('app.current_establishment_id')` — et ne
 * prévoit **aucune** clause pour le contexte groupe
 * (`app.current_group_id`, posé par `EnsureGroupContext`).
 *
 * Conséquence vérifiée par exécution réelle (pas de lecture de code) :
 * toute requête cross-établissement depuis une route de portail
 * groupe — liste des établissements, comptage pour le quota SA-3,
 * détection du premier établissement pour SA-10 — voyait
 * silencieusement **zéro ligne**, jamais une erreur. Trois occurrences
 * trouvées et contournées au niveau applicatif
 * (`AddHotelToGroupAction`, `CreateEstablishmentAction`) via
 * `SET LOCAL app.bypass_rls`, mais ce contournement est trop large
 * (lève l'isolation entière, pas seulement pour le groupe courant) et
 * ne couvre pas les contrôleurs déjà existants
 * (`EstablishmentController::index/show`, entre autres, non modifiés
 * dans ce lot).
 *
 * Cette migration ajoute la clause manquante, ciblée : un établissement
 * est visible si son `group_id` correspond au contexte groupe courant
 * — jamais un autre groupe. C'est la même discipline que la policy de
 * `subscriptions` (2026_08_11_000002), qui a la même forme.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP POLICY IF EXISTS establishment_tenant_isolation ON establishments');
        DB::statement(<<<'SQL'
            CREATE POLICY establishment_tenant_isolation ON establishments
            USING (
                id = current_setting('app.current_establishment_id', true)::uuid
                OR group_id = current_setting('app.current_group_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                id = current_setting('app.current_establishment_id', true)::uuid
                OR group_id = current_setting('app.current_group_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS establishment_tenant_isolation ON establishments');
        DB::statement(<<<'SQL'
            CREATE POLICY establishment_tenant_isolation ON establishments
            USING (
                id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }
};
