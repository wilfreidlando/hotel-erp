<?php

declare(strict_types=1);

/**
 * Vague 0.2 — Cloisonnement : droits.
 *
 * Trois vérifications du [chantier 0 — Garde-fous mécaniques]
 * (docs/05-execution/plan.md) :
 *
 *   V4 — Aucun mécanisme ne neutralise l'isolation de façon transversale.
 *        Source : separation-des-portails.md §5 (X2) + multi-tenant.md §10 (É8, S-É2).
 *
 *   V5 — Un rôle de périmètre groupe n'ouvre aucun accès d'exploitation.
 *        Source : P4 (Un droit à un niveau n'en accorde jamais un autre) +
 *        D-021 (catalogue fermé) + D-009.
 *
 *   V6 — Aucune auto-attribution d'habilitation (sauf exception d'amorçage).
 *        Source : permissions G3 + D-022 (Exception d'amorçage).
 *
 * Comme pour la vague 0.1, ces vérifications doivent pointer
 * précisément les écarts pour que la suite du chantier 0 — et les
 * chantiers 1 à 14 — ne puissent pas les rouvrir en passant.
 */

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * V4 — Aucun mécanisme transversal ne neutralise l'isolation.
 *
 * La séparation structurelle des niveaux (P14) exige qu'aucun
 * middleware, scope global, policy ou garde applicative ne court-circuite
 * le cloisonnement par établissement. La règle O2 du multi-tenant.md
 * défend en profondeur (applicatif + stockage) : un oubli applicatif
 * ne doit jamais suffire à laisser fuir.
 *
 * On vérifie ici, sur le code applicatif : aucun point du système ne
 * se reconnaît dans `is_platform_admin` pour court-circuiter la
 * résolution d'`establishment_id`. La porte support existe — elle
 * passe par une habilitation temporaire traçable, pas par un
 * drapeau permanent.
 */
it('V4 — aucun mécanisme transversal ne neutralise l isolation via is_platform_admin', function (): void {
    $appDir = realpath(__DIR__ . '/../../../app');
    if ($appDir === false) {
        $this->markTestSkipped('Aucun répertoire app/');
    }

    $offenders = [];
    $allowlist = [
        // La porte support est légitime ; elle est traitée comme une
        // habilitation temporaire tracée, pas comme un contournement.
        // Voir permissions.md §8 (Accès support de l'éditeur).
        'EnsurePlatformAdmin.php',
        'PlatformTeamController.php',
    ];

    foreach (CloisonnementDroitsTest_files($appDir) as $path) {
        if (in_array(basename($path), $allowlist, true)) {
            continue;
        }

        $content = file_get_contents($path);

        // On cherche un test `is_platform_admin === true` (ou ==)
        // hors allowlist — c'est la signature du contournement.
        $hits = CloisonnementDroitsTest_matches(
            $content,
            '/\$user->is_platform_admin\s*[!=]==?\s*(?:true|false)/',
        );

        if ($hits !== []) {
            $offenders[] = sprintf(
                '%s : test direct sur `is_platform_admin` — viole X2 '
                . '(mécanisme transversal qui neutralise le cloisonnement).',
                str_replace(dirname(__DIR__, 3), '', $path),
            );
        }

        // On cherche aussi l'inverse : un établissement_id injecté
        // *en dur* pour faire passer une requête platform.
        $bypassHits = CloisonnementDroitsTest_matches(
            $content,
            '/bypass_rls|bypass_tenant|skip_isolation/',
        );
        if ($bypassHits !== []) {
            $offenders[] = sprintf(
                '%s : présence d\'un marqueur `bypass_*` — viole X2.',
                str_replace(dirname(__DIR__, 3), '', $path),
            );
        }
    }

    expect(
        $offenders,
        "V4 — mécanismes transversaux de contournement isolés :\n"
        . "  - " . implode("\n  - ", $offenders),
    )->toEqual([]);
});

/**
 * V5 — Un rôle de périmètre groupe n'ouvre aucun accès d'exploitation.
 *
 * P4 est intransitifif : un rôle au niveau groupe n'accorde aucun
 * droit opérationnel dans un établissement. La cible (chantier 7 —
 * Niveau Groupe) introduit un périmètre d'habilitation à deux
 * niveaux, mais l'invariant doit déjà tenir : aucune ligne
 * d'attribution de rôle ne peut exister sans `establishment_id`.
 *
 * On vérifie ici, au niveau base : la table pivot `user_roles`
 * (qui porte les rôles d'exploitation) n'admet aucune ligne
 * sans `establishment_id`. C'est la garantie mécanique.
 */
it('V5 — la table user_roles exige establishment_id (pas de rôle orphelin)', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('RLS et contraintes sont des gardes PostgreSQL.');
    }

    $userRoles = UserRole::query()->count();
    $orphans = UserRole::query()
        ->whereNull('establishment_id')
        ->count();

    expect(
        $orphans,
        sprintf(
            'V5 — %d rôle(s) sur %d attribué(s) sans `establishment_id`. '
            . 'Un rôle sans établissement ouvre un accès orphelin — '
            . 'viole P4 (la transitivité des droits est interdite). '
            . 'Voir D-009 (le groupe ne possède pas de donnée d\'exploitation).',
            $orphans,
            $userRoles,
        ),
    )->toBe(0);

    // Niveau schéma : la colonne ne doit pas être nullable.
    $columns = DB::select(
        "SELECT is_nullable FROM information_schema.columns "
        . "WHERE table_name = 'user_roles' AND column_name = 'establishment_id'",
    );

    expect(
        $columns,
        'V5 — table `user_roles` absente — modèle attendu non trouvé.',
    )->not->toBeEmpty();

    expect(
        $columns[0]->is_nullable,
        'V5 — colonne `user_roles.establishment_id` nullable : '
        . 'un rôle peut être créé sans établissement. Viole P4.',
    )->toBe('NO');

    // Et il ne doit pas exister d'autre pivot rôle qui, lui, n'aurait
    // pas cette contrainte — sinon on a juste déplacé le contournement.
    $pivotCount = DB::scalar(
        "SELECT count(*) FROM information_schema.tables "
        . "WHERE table_name LIKE 'user_%role%' OR table_name LIKE '%role%user%'",
    );
    expect(
        $pivotCount,
        'V5 — pivots rôles inattendus en base. Vérifier qu\'ils portent '
        . 'bien `establishment_id` non-null.',
    )->toBe(1);
});

/**
 * V6 — Aucune auto-attribution d'habilitation, sauf exception d'amorçage.
 *
 * Permissions G3 interdit l'auto-attribution d'habilitation. La seule
 * exception (D-022) est l'amorçage : à la création du premier
 * établissement, le propriétaire peut s'auto-désigner directeur — et
 * seulement directeur.
 *
 * On vérifie ici : aucun code ne peut créer un `UserRole` avec
 * `granted_by` pointant vers le même utilisateur que `user_id`.
 */
it('V6 — aucun rôle ne peut être auto-attribué (granted_by ≠ user_id)', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Contraintes vérifiées au niveau PostgreSQL.');
    }

    // Vérification statique : la table user_roles doit porter une
    // contrainte CHECK garantissant granted_by <> user_id.
    $constraints = DB::select(
        "SELECT conname, pg_get_constraintdef(oid) AS def "
        . "FROM pg_constraint "
        . "WHERE conrelid = 'user_roles'::regclass AND contype = 'c'",
    );

    $hasGuard = false;
    foreach ($constraints as $c) {
        if (str_contains($c->def, 'granted_by') && str_contains($c->def, 'user_id')) {
            $hasGuard = true;
            break;
        }
    }

    expect(
        $hasGuard,
        'V6 — aucune contrainte CHECK sur user_roles garantissant '
        . '`granted_by <> user_id` (ou granted_by IS NULL — amorçage). '
        . 'Sans garde, un utilisateur peut s\'auto-attribuer un rôle — '
        . 'viole G3 (pas d\'auto-attribution) sauf exception D-022.',
    )->toBeTrue();

    // Vérification dynamique : aucune ligne en base ne viole cette règle.
    $selfAssigned = DB::select(
        "SELECT count(*) AS n FROM user_roles "
        . "WHERE granted_by IS NOT NULL AND granted_by = user_id",
    );

    expect(
        $selfAssigned[0]->n ?? -1,
        sprintf(
            'V6 — %d rôle(s) en base avec `granted_by = user_id` '
            . '(auto-attribution effective). Violation G3.',
            $selfAssigned[0]->n ?? 0,
        ),
    )->toBe(0);

    // Et l'amorçage (granted_by IS NULL) ne doit pas concerner plus
    // d'un rôle par utilisateur — c'est la fenêtre étroite de D-022.
    $bootstrapRows = DB::select(
        "SELECT user_id, count(*) AS n FROM user_roles "
        . "WHERE granted_by IS NULL "
        . "GROUP BY user_id HAVING count(*) > 1",
    );

    expect(
        count($bootstrapRows),
        'V6 — un utilisateur porte plusieurs rôles en amorçage '
        . '(`granted_by IS NULL`). L\'exception D-022 est étroite : '
        . 'un seul rôle, à la création du premier établissement.',
    )->toBe(0);
});

/**
 * Helpers (en miroir de tests/Architecture/ArchitectureTest.php).
 */

function CloisonnementDroitsTest_files(string $dir): array
{
    if (! is_dir($dir)) {
        return [];
    }
    $files = [];
    foreach (new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
        \RecursiveIteratorIterator::LEAVES_ONLY,
    ) as $file) {
        if ($file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
    return $files;
}

function CloisonnementDroitsTest_matches(string $content, string $regex): array
{
    $matches = [];
    $stripped = preg_replace('#/\*.*?\*/#s', '', $content) ?? $content;
    foreach (preg_split('/\R/', $stripped) ?: [] as $line) {
        $code = preg_replace('#\s*//.*$#', '', $line) ?? $line;
        $code = preg_replace('%\s*\#.*$%', '', $code) ?? $code;
        if (preg_match($regex, $code, $m)) {
            $matches[] = trim($code);
        }
    }
    return $matches;
}
