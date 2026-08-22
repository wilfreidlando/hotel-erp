<?php

declare(strict_types=1);

/**
 * Vague 0.1 — Cloisonnement : le noyau.
 *
 * Trois vérifications du [chantier 0 — Garde-fous mécaniques]
 * (docs/05-execution/plan.md) :
 *
 *   V1 — Toute donnée d'exploitation porte l'identité de son établissement.
 *        Source : P1 (L'établissement est le tenant) +
 *        multi-tenant.md §3 (Règle d'isolation fondamentale).
 *
 *   V2 — Toute donnée d'exploitation porte une politique d'isolation
 *        au niveau du stockage. Source : conventions.md C11
 *        (défense en profondeur) + ADR-0002.
 *
 *   V3 — La vérification cardinale : un établissement A ne peut pas
 *        lire une donnée de l'établissement B. Source :
 *        verifications-automatiques.md §2 (V3).
 *
 * Comme l'exige verifications-automatiques.md §1, ces vérifications
 * doivent ÉCHOUER sur le code actuel — un test qui passe du premier
 * coup ne vérifie rien. L'échec est la preuve que la vague a un
 * réel travail à faire.
 *
 * Référence unique : docs/01-metier/modules/M24-crm-cdp.md
 * (écart M24-É1 : la fiche client est globale à la plateforme).
 */

use App\Domain\Establishment\Models\Group;
use App\Domain\Folio\Models\Folio;
use App\Domain\Guest\Models\Guest;
use App\Domain\Guest\Models\GuestPreference;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Room\Models\Room;
use App\Domain\RoomCategory\Models\RoomCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modèles représentant de la donnée d'exploitation.
 *
 * Cette liste est la **référence** de la cible. Tout modèle listé ici
 * doit porter l'identité de son établissement. Si l'un d'eux ne le
 * porte pas, le test rouge pointe précisément l'écart.
 *
 * Modèles exclus (donnée plateforme / groupe / catalogue partagé) :
 *   - Plan, Subscription (M7) — niveau plateforme
 *   - Group, Brand — niveau groupe
 *   - Role, Permission, AuditLog — catalogues et journal
 *
 * Tout modèle représentant de l'exploitation hôt DOIT apparaître ici.
 * L'ajout d'un modèle à cette liste sans `establishment_id` rendra
 * le test rouge — c'est l'effet recherché.
 */
function exploitationModels(): array
{
    return [
        Room::class,
        RoomCategory::class,
        Reservation::class,
        Folio::class,
        Guest::class,
        GuestPreference::class,
        // M19 — Point de vente, M31 — Caisse, M34 — Stocks, etc.
        // seront ajoutés au fil de l'eau : si l'un manque, le test
        // 0.1.V1-bis le signalera à la revue.
    ];
}

it('V1 — chaque modèle d exploitation porte establishment_id sur sa table', function (): void {
    $offenders = [];

    foreach (exploitationModels() as $modelClass) {
        /** @var \Illuminate\Database\Eloquent\Model $instance */
        $instance = new $modelClass();
        $table = $instance->getTable();

        if (! Schema::hasTable($table)) {
            $offenders[] = sprintf(
                '%s : table `%s` introuvable en base',
                class_basename($modelClass),
                $table,
            );
            continue;
        }

        if (! Schema::hasColumn($table, 'establishment_id')) {
            $offenders[] = sprintf(
                '%s : table `%s` sans colonne `establishment_id` '
                . '— viole P1 (l\'établissement est le tenant). '
                . 'Voir docs/02-architecture/multi-tenant.md §3 (I1).',
                class_basename($modelClass),
                $table,
            );
        }
    }

    expect(
        $offenders,
        "V1 — modèles d'exploitation sans propriétaire établissement identifiable :\n"
        . "  - " . implode("\n  - ", $offenders),
    )->toEqual([]);
});

it('V2 — chaque table d exploitation a une politique RLS USING current_establishment_id', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('RLS est une garde PostgreSQL.');
    }

    $tables = [];
    foreach (exploitationModels() as $modelClass) {
        $instance = new $modelClass();
        $table = $instance->getTable();
        if (Schema::hasTable($table) && Schema::hasColumn($table, 'establishment_id')) {
            $tables[] = $table;
        }
    }

    $offenders = [];

    foreach ($tables as $table) {
        // pg_policies : tous les policies déclarés sur la table.
        $policies = DB::select(
            'SELECT policyname, cmd, qual, with_check '
            . 'FROM pg_policies WHERE schemaname = current_schema() AND tablename = ?',
            [$table],
        );

        if ($policies === []) {
            $offenders[] = sprintf(
                '%s : aucune politique RLS — viole C11 (défense en profondeur). '
                . 'Voir ADR-0002.',
                $table,
            );
            continue;
        }

        // La politique doit utiliser `current_setting('app.current_establishment_id', true)`
        // — c'est le contrat posé par ADR-0002 et le TenancyContext.
        $hasIsolationPolicy = false;
        foreach ($policies as $policy) {
            $expr = ($policy->qual ?? '') . ' ' . ($policy->with_check ?? '');
            if (str_contains($expr, 'current_establishment_id')) {
                $hasIsolationPolicy = true;
                break;
            }
        }

        if (! $hasIsolationPolicy) {
            $offenders[] = sprintf(
                '%s : %d politique(s) RLS, aucune ne référence '
                . '`current_setting(\'app.current_establishment_id\')` — '
                . 'l\'isolation n\'est pas exprimée.',
                $table,
                count($policies),
            );
        }
    }

    expect(
        $offenders,
        "V2 — tables d'exploitation sans isolation RLS conforme :\n"
        . "  - " . implode("\n  - ", $offenders),
    )->toEqual([]);
});

it('V3 — un établissement A ne peut pas lire une donnée de l établissement B', function (): void {
    // Test cardinal. Si une seule vérification doit exister, c'est celle-là.
    //
    // Scénario :
    //   1. On crée deux établissements concurrents (A et B).
    //   2. On crée une donnée d'exploitation dans A (un client ici).
    //   3. On ouvre une connexion avec le contexte RLS de B.
    //   4. On vérifie que la lecture depuis ce contexte ne renvoie RIEN.
    //
    // L'échec attendu pointe précisément l'écart de la vague 0.1.

    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('RLS est une garde PostgreSQL.');
    }

    /** @var Group $group */
    $group = Group::factory()->create();

    /** @var \App\Domain\Establishment\Models\Establishment $a */
    $a = \App\Domain\Establishment\Models\Establishment::factory()->create([
        'group_id' => $group->id,
        'name' => 'Établissement A — Croix',
    ]);
    /** @var \App\Domain\Establishment\Models\Establishment $b */
    $b = \App\Domain\Establishment\Models\Establishment::factory()->create([
        'group_id' => $group->id,
        'name' => 'Établissement B — Concurrence',
    ]);

    // Désactive le bypass global activé par TestCase pour tester
    // l'isolation effective, pas le bypass.
    DB::statement("SET app.bypass_rls = 'false'");
    DB::statement("SET app.current_establishment_id = '{$a->id}'");

    /** @var Guest $guestA */
    $guestA = Guest::factory()->forEstablishment($a)->create([
        'first_name' => 'Alice',
        'last_name' => 'PatronA',
        'email' => 'alice@etablissement-a.test',
    ]);

    // On bascule le contexte RLS vers B.
    DB::statement("SET app.current_establishment_id = '{$b->id}'");

    // Lecture depuis B : la donnée de A ne doit PAS apparaître.
    $countFromB = Guest::query()->where('email', 'alice@etablissement-a.test')->count();

    // Restauration du contexte et du bypass pour les tests suivants.
    DB::statement("SET app.current_establishment_id = '{$a->id}'");
    DB::statement("SET app.bypass_rls = 'true'");

    // Le test rouge : si la fiche client est globale (sans
    // establishment_id), la requête depuis B trouve la donnée de A.
    expect(
        $countFromB,
        sprintf(
            'V3 — violation cardinale : la fiche client `%s` (créée dans '
            . 'l\'établissement A) est lisible depuis l\'établissement B. '
            . 'La fiche client est globale à la plateforme. '
            . 'Voir écart M24-É1 et P1.',
            $guestA->email,
        ),
    )->toBe(0);
});
