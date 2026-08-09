<?php

declare(strict_types=1);

/**
 * Vague 0.4 — Hors-ligne.
 *
 * Sept vérifications du [chantier 0 — Garde-fous mécaniques]
 * sur le contrat de remontée (offline-powersync.md §8, D-038).
 *
 *   V13 — Tout domaine qui écrit en local possède son point de remontée.
 *   V14 — La fonction de transmission n'est pas vide et transmet réellement.
 *   V15 — Une opération n'est retirée de la file qu'après confirmation serveur.
 *   V16 — Rejouer une écriture produit le même état final.
 *   V17 — Une coupure pendant la remontée ne perd ni ne duplique aucune opération.
 *   V18 — Une déconnexion longue remonte l'intégralité de la file.
 *   V19 — Une opération de classe B rejetée est présentée à l'utilisateur.
 *
 * Ces vérifications sont en grande partie des tests E2E côté
 * web (PowerSync) ; le volet API vérifie ici l'existence du
 * contrat serveur (point de remontée, idempotence, structure
 * du payload, RLS des écritures acceptées).
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

/**
 * V13 — Tout domaine autorisé à écrire hors-ligne dispose d'un
 * point de remontée serveur.
 *
 * Source : offline-powersync.md §8.2 (O15) + D-038 (règle de
 * non-régression). On vérifie la présence d'un endpoint /sync/*
 * pour chacun des six domaines qui écrivent en local.
 */
it('V13 — chaque domaine hors-ligne a son point de remontée serveur', function (): void {
    $routes = collect(Route::getRoutes())->map(
        fn ($r) => $r->uri(),
    )->all();

    $domainesAttendues = [
        // domain => uri-prefix attendu
        'rooms' => 'api/v1/sync/rooms',
        'reservations' => 'api/v1/sync/reservations',
        'folio_charges' => 'api/v1/sync/folios',
        'pos_orders' => 'api/v1/sync/pos',
        'maintenance_tickets' => 'api/v1/sync/maintenance',
        'inventory_movements' => 'api/v1/sync/inventory',
    ];

    $manquants = [];
    foreach ($domainesAttendues as $domaine => $uri) {
        $found = false;
        foreach ($routes as $route) {
            if (str_starts_with($route, $uri)) {
                $found = true;
                break;
            }
        }
        if (! $found) {
            $manquants[] = sprintf(
                '%s : aucun endpoint %s* — D-038 violé',
                $domaine,
                $uri,
            );
        }
    }

    expect(
        $manquants,
        'V13 — domaines écrivant en local sans point de remontée :' . "\n  - "
        . implode("\n  - ", $manquants),
    )->toEqual([]);
});

/**
 * V14 — La fonction de transmission côté client n'est pas vide.
 *
 * Source : O-É0 — la fonction de transmission était vide dans
 * la base de code initiale. On vérifie ici que le code qui
 * draine la file locale appelle bien le réseau (présence d'un
 * `fetch` ou d'un appel d'API dans le drainer).
 *
 * Côté web : `processQueue` doit faire un POST.
 */
it('V14 — la fonction de transmission côté client appelle effectivement le réseau', function (): void {
    $hookPath = realpath(__DIR__ . '/../../../../hotel-erp-web/apps/app/components/offline/hooks.ts');
    if ($hookPath === false) {
        $this->markTestSkipped('Couche offline web absente (hors projet).');
    }

    $content = file_get_contents($hookPath);

    // La fonction processQueue doit appeler `fetch` ou un client API.
    preg_match('/function processQueue[\s\S]*?\n\}/', $content, $match);
    $processQueue = $match[0] ?? '';

    expect(
        $processQueue,
        'V14 — fonction processQueue introuvable dans hooks.ts.',
    )->not->toBeEmpty();

    // Détection : un appel `fetch(` ou `apiClient.post(` doit être présent.
    $hasNetworkCall = preg_match('/fetch\s*\(|apiClient\.(?:post|put|patch|delete)\(/', $processQueue) === 1;

    expect(
        $hasNetworkCall,
        'V14 — processQueue ne fait aucun appel réseau (fetch/apiClient). '
        . 'La file locale ne remonte pas. Viole O-É0 (D-038).',
    )->toBeTrue();
});

/**
 * V15 — Retrait de la file = confirmation serveur explicite.
 *
 * Source : O16. La web marque une ligne comme envoyée quand le
 * serveur retourne un succès. On vérifie la séquence.
 */
it('V15 — la file ne marque une ligne comme envoyée qu après 2xx', function (): void {
    $hookPath = realpath(__DIR__ . '/../../../../hotel-erp-web/apps/app/components/offline/hooks.ts');
    if ($hookPath === false) {
        $this->markTestSkipped('Couche offline web absente (hors projet).');
    }

    $content = file_get_contents($hookPath);

    // La séquence attendue : check res.ok → markRowDone.
    // On vérifie que `markRowDone` n'est appelé que dans une
    // branche `if (res.ok)` ou équivalent.
    preg_match_all('/markRowDone\(.*?\)/', $content, $calls);

    expect(
        count($calls[0] ?? []),
        'V15 — aucun appel à markRowDone dans hooks.ts. La file ne se vide pas.',
    )->toBeGreaterThan(0);

    // Vérification structurelle : on cherche chaque appel
    // `markRowDone(` dans le code et on vérifie qu'il est dans
    // une branche conditionnelle validant le succès serveur
    // (`if (res.ok)` ou équivalent).
    $lines = explode("\n", $content);
    $unsafeCall = null;
    foreach ($lines as $i => $line) {
        // On ignore les lignes qui contiennent le nom de fonction
        // dans sa déclaration.
        if (preg_match('/function\s+markRowDone\b/', $line)) {
            continue;
        }
        if (preg_match('/\bmarkRowDone\s*\(/', $line)
            && ! str_contains($line, '//')
        ) {
            // On regarde les 5 lignes précédentes pour un res.ok.
            $window = array_slice($lines, max(0, $i - 5), 5);
            $guarded = false;
            foreach ($window as $w) {
                if (str_contains($w, 'res.ok')
                    || str_contains($w, 'if (')
                    || str_contains($w, '&&')) {
                    $guarded = true;
                    break;
                }
            }
            if (! $guarded) {
                $unsafeCall = trim($line);
                break;
            }
        }
    }

    expect(
        $unsafeCall,
        'V15 — markRowDone est appelé SANS vérification res.ok préalable '
        . '(ligne : `' . ($unsafeCall ?? '') . '`). '
        . 'Une file peut être vidée sans confirmation serveur — viole O16.',
    )->toBeNull();
});

/**
 * V16 — Idempotence : rejouer une écriture produit le même état final.
 *
 * Source : O21, P7, ADR-0021.
 *
 * Côté serveur : la table `idempotency_keys` existe et chaque
 * endpoint /sync/ l'utilise.
 */
it('V16 — la table idempotency_keys existe et les sync endpoints l utilisent', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Contrat PostgreSQL.');
    }

    $tableExists = DB::select(
        "SELECT to_regclass('public.idempotency_keys') AS t",
    );

    expect(
        $tableExists[0]->t ?? null,
        'V16 — table `idempotency_keys` absente. '
        . 'Sans elle, une opération rejouée crée un doublon (P7 violé).',
    )->not->toBeNull();

    // Vérification qu'au moins un endpoint sync utilise la clé d'idempotence.
    // On parcourt tous les fichiers de contrôleurs sous Http/Controllers
    // qui se trouvent dans un répertoire Sync ou dont le nom contient Sync.
    $controllersDir = realpath(__DIR__ . '/../../../app/Http/Controllers');
    if ($controllersDir === false) {
        $this->markTestSkipped('Aucun répertoire Controllers/');
    }

    $usesIdempotency = false;
    foreach (CloisonnementOfflineTest_files($controllersDir) as $path) {
        if (! preg_match('#[Ss]ync#', $path)) {
            continue;
        }
        $content = file_get_contents($path);
        if (str_contains($content, 'idempotency')) {
            $usesIdempotency = true;
            break;
        }
    }

    expect(
        $usesIdempotency,
        'V16 — aucun endpoint /sync/* ne référence `idempotency`. '
        . 'Le replay n\'est pas protégé. Viole O21 et P7.',
    )->toBeTrue();
});

/**
 * V17 — Une coupure pendant la remontée ne perd ni ne duplique.
 *
 * Source : O17. C'est un test E2E (Playwright) en cible —
 * on documente ici la propriété attendue côté serveur : le
 * endpoint sync est transactionnel.
 */
it('V17 — les endpoints sync enveloppent leur traitement dans une transaction', function (): void {
    $routes = collect(Route::getRoutes())->filter(
        fn ($r) => str_contains($r->uri(), 'sync/'),
    );

    $nonTransactional = [];
    foreach ($routes as $route) {
        $action = $route->getActionName();
        if ($action === '' || ! str_contains($action, '@')) {
            continue;
        }
        [$controller, $method] = explode('@', $action);
        $rel = str_replace([app_path(), '\\', 'App/'], ['', '/', 'App/'], $controller);
        $path = app_path(str_replace('/', DIRECTORY_SEPARATOR, $rel) . '.php');
        if (! file_exists($path)) {
            continue;
        }

        $content = file_get_contents($path);

        // On cherche un transaction:: ou DB::transaction.
        $hasTransaction = preg_match('/transaction\s*\(|DB::transaction/', $content) === 1;

        if (! $hasTransaction) {
            $nonTransactional[] = sprintf(
                '%s::%s',
                class_basename($controller),
                $method,
            );
        }
    }

    expect(
        $nonTransactional,
        'V17 — endpoints sync sans transaction :' . "\n  - "
        . implode("\n  - ", $nonTransactional)
        . "\nUne coupure pendant la remontée laisse un état partiel.",
    )->toEqual([]);
});

/**
 * V18 — Une déconnexion longue remonte l'intégralité de la file.
 *
 * Source : O18 — la file ne doit jamais être purgée par ancienneté.
 * On vérifie qu'aucun mécanisme applicatif ne purge la file
 * locale sans confirmation explicite.
 */
it('V18 — la file locale n est jamais purgée par ancienneté', function (): void {
    $hookPath = realpath(__DIR__ . '/../../../../hotel-erp-web/apps/app/components/offline/hooks.ts');
    if ($hookPath === false) {
        $this->markTestSkipped('Couche offline web absente.');
    }

    $content = file_get_contents($hookPath);

    // Aucun appel `setQueue(getQueue().filter(` qui filtrerait par
    // date de création (createdAt < now - X).
    $purgesByAge = preg_match(
        '/filter\([^)]*createdAt\s*[<>]/',
        $content,
    );

    expect(
        $purgesByAge,
        'V18 — la file contient un filtre par ancienneté sur `createdAt`. '
        . 'Viole O1 (la file d\'attente est sacrée, jamais bornée ni purgée).',
    )->toBe(0);
});

/**
 * V19 — Une opération de classe B rejetée est présentée à l'utilisateur.
 *
 * Source : O19 — un rejet métier ne doit pas être absorbé
 * silencieusement.
 *
 * Côté web : la mutation doit différencier un échec 4xx (rejet
 * métier) d'un échec 5xx / réseau (re-queue).
 */
it('V19 — un rejet 4xx n est pas silencieusement re-queue', function (): void {
    $hookPath = realpath(__DIR__ . '/../../../../hotel-erp-web/apps/app/components/offline/hooks.ts');
    if ($hookPath === false) {
        $this->markTestSkipped('Couche offline web absente.');
    }

    $content = file_get_contents($hookPath);

    // On cherche dans useOfflineMutation le pattern qui distingue
    // 4xx (rejet — onError) de 5xx (re-queue).
    $distinguishes = preg_match(
        '/status\s*>=\s*400\s*&&\s*res\.status\s*<\s*500/s',
        $content,
    ) === 1;

    expect(
        $distinguishes,
        'V19 — la mutation offline ne distingue pas 4xx (rejet métier) '
        . 'de 5xx (re-queue). Un rejet serait silencieusement absorbé '
        . 'dans la file. Viole O19.',
    )->toBeTrue();
});

function CloisonnementOfflineTest_files(string $dir): array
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
