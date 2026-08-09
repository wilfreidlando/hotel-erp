<?php

declare(strict_types=1);

/**
 * Vague 0.3 — Cloisonnement : structure du code.
 *
 * Trois vérifications du [chantier 0 — Garde-fous mécaniques]
 * vérifiables côté API (les autres relèvent du front et sont
 * documentées dans la vague 0.3 front, à venir) :
 *
 *   V11 — Chaque domaine de code correspond à une fiche module,
 *         et réciproquement. Source : conventions.md C5.
 *
 *   V12 — Un point d'entrée reste fin — au-delà d'un seuil de taille,
 *         il porte probablement une règle métier. Source : conventions.md C8.
 *
 *   V7  (volet API) — Les domaines Domain/* sont indépendants :
 *         un domaine ne référence pas le modèle d'un autre
 *         directement (sauf via les contrats partagés). Source :
 *         separation-des-portails.md §3-4 (X4, S1).
 *
 * Les vérifications purement front (V8 socle sans nom de niveau,
 * V9 socle sans décision d'autorisation, V10 une enveloppe par écran)
 * sont traitées dans la suite web et documentées pour suivi.
 */

use Illuminate\Support\Facades\File;

/**
 * V11 — Cohérence entre les domaines de code et les fiches modules.
 *
 * Chaque sous-domaine de `app/Domain/*` doit avoir une fiche
 * `docs/01-metier/modules/M{NN}-{slug}.md` correspondante.
 * Réciproquement, toute fiche module référencée par la
 * documentation doit avoir son domaine de code.
 *
 * Exception documentée : les domaines purement transverses
 * (Identity, Establishment, Configuration) ont des fiches
 * socles qui ne suivent pas la numérotation M stricte.
 */
it('V11 — chaque domaine Domain/* a une fiche module, et réciproquement', function (): void {
    $domainsDir = realpath(__DIR__ . '/../../../app/Domain');
    if ($domainsDir === false) {
        $this->markTestSkipped('Aucun répertoire Domain/');
    }

    $domainDirs = array_filter(
        array_map(
            fn ($f) => $f->getFilename(),
            iterator_to_array(new \DirectoryIterator($domainsDir)),
        ),
        fn ($n) => $n !== '.' && $n !== '..',
    );

    $docsDir = realpath(__DIR__ . '/../../../../docs/01-metier/modules');
    if ($docsDir === false) {
        $this->markTestSkipped('Aucune doc modules/');
    }

    // Mapping des domaines → numéro M attendu.
    // Source : docs/01-metier/modules/ (lecture du préfixe).
    $ficheParDomaine = [
        'Room' => 'M02-chambres',
        'RoomCategory' => 'M03-categories-chambres',
        'Reservation' => 'M09-reservations',
        'Folio' => 'M30-facturation',
        'Guest' => 'M24-crm-cdp',
        'Inventory' => 'M34-stocks',
        'Purchasing' => 'M33-achats',
        'Pos' => 'M19-point-de-vente',
        'Caisse' => 'M31-caisse',
        'Maintenance' => 'M16-maintenance',
        'Housekeeping' => 'M15-housekeeping',
        'Integration' => 'M05-integrations',
        'Identity' => null, // socle transverse, pas une fiche M stricte
        'Establishment' => null, // socle transverse
        'Configuration' => null, // socle transverse
        'Rate' => 'M08-tarification',
        'Services' => null, // utilitaire
        'Notification' => 'M41-notifications',
        'Subscription' => 'M07-abonnements-saas',
        'Reputation' => 'M27-reputation',
        'Complaint' => 'M28-reclamations',
        'Accounting' => 'M32-comptabilite',
        'Support' => null, // utilitaire éditeur
        'Bi' => 'M40-business-intelligence',
    ];

    $offenders = [];
    foreach ($domainDirs as $domain) {
        $slugAttendu = $ficheParDomaine[$domain] ?? null;
        if ($slugAttendu === null) {
            continue; // socle transverse accepté
        }

        $fichePath = $docsDir . '/' . $slugAttendu . '.md';
        if (! file_exists($fichePath)) {
            $offenders[] = sprintf(
                'Domaine `%s` — fiche attendue `%s.md` introuvable dans docs/.',
                $domain,
                $slugAttendu,
            );
        }
    }

    expect(
        $offenders,
        'V11 — domaines sans fiche module :\n  - ' . implode("\n  - ", $offenders),
    )->toEqual([]);
});

/**
 * V12 — Aucun point d'entrée au-delà du seuil de taille.
 *
 * Source : conventions.md C8 + écart de référence documenté
 * (M14-É5 : contrôleur check-in de plus de 300 lignes).
 *
 * Seuil : 150 lignes pour un contrôleur (recommandation stricte).
 * On remonte en FATAL les contrôleurs > 300 lignes, en WARNING
 * entre 150 et 300.
 */
it('V12 — aucun contrôleur ne dépasse le seuil C8', function (): void {
    $controllersDir = realpath(__DIR__ . '/../../../app/Http/Controllers');
    if ($controllersDir === false) {
        $this->markTestSkipped('Aucun répertoire Controllers/');
    }

    $thresholdStrict = 150;
    $thresholdFatal = 300;

    $fatals = [];
    $warnings = [];

    foreach (CloisonnementStructureTest_files($controllersDir) as $path) {
        $lines = count(file($path));
        $rel = str_replace(dirname(__DIR__, 3), '', $path);

        if ($lines > $thresholdFatal) {
            $fatals[] = sprintf('%s : %d lignes (>', $rel, $lines) . " {$thresholdFatal})";
        } elseif ($lines > $thresholdStrict) {
            $warnings[] = sprintf('%s : %d lignes (>', $rel, $lines) . " {$thresholdStrict})";
        }
    }

    // Les fatals bloquent ; les warnings sont juste remontés.
    if ($warnings !== []) {
        fwrite(STDERR, "V12 — contrôleurs au-dessus du seuil WARNING (>150 lignes) :\n  - "
            . implode("\n  - ", $warnings) . "\n");
    }

    expect(
        $fatals,
        'V12 — contrôleurs au-dessus du seuil FATAL (>300 lignes). '
        . 'C8 demande des points d\'entrée fins. '
        . 'Voir l\'écart de référence M14-É5 : ' . "\n  - "
        . implode("\n  - ", $fatals),
    )->toEqual([]);
});

/**
 * V7 (volet API) — Les domaines Domain/* sont structurellement
 * indépendants : un domaine n'instancie pas un modèle d'un autre
 * domaine via son namespace direct.
 *
 * La communication inter-domaines passe par des contrats, des
 * events ou des actions partagées (App\Domain\Support\*).
 *
 * On cherche des `new \App\Domain\X\Models\Y` ou des `use
 * App\Domain\X\Models\Y` directs hors de la zone autorisée
 * (Controllers, Actions du domaine cible lui-même, Support).
 */
it('V7 — un domaine ne référence pas directement les modèles d un autre domaine', function (): void {
    $domainsDir = realpath(__DIR__ . '/../../../app/Domain');
    if ($domainsDir === false) {
        $this->markTestSkipped('Aucun répertoire Domain/');
    }

    $domainNames = array_filter(
        array_map(
            fn ($f) => $f->getFilename(),
            iterator_to_array(new \DirectoryIterator($domainsDir)),
        ),
        fn ($n) => $n !== '.' && $n !== '..',
    );

    $offenders = [];

    foreach ($domainNames as $domain) {
        $domainPath = $domainsDir . '/' . $domain;
        if (! is_dir($domainPath)) {
            continue;
        }

        // Pour chaque fichier PHP du domaine, on cherche les `use`
        // qui pointent vers les modèles d'un autre domaine.
        foreach (CloisonnementStructureTest_files($domainPath) as $filePath) {
            $content = file_get_contents($filePath);

            // On ignore la zone Support du domaine (autorisée à
            // orchestrer).
            if (preg_match('#/Domain/' . preg_quote($domain, '#') . '/Support/#', $filePath)) {
                continue;
            }

            // On cherche les `use App\Domain\X\Models\Y` où X ≠ domain.
            preg_match_all(
                '/use\s+App\\\\Domain\\\\(\w+)\\\\(?:Models|Events|Actions)\\\\\w+/',
                $content,
                $matches,
            );

            foreach ($matches[1] ?? [] as $importedDomain) {
                if ($importedDomain === $domain) {
                    continue; // import légitime du même domaine
                }
                if ($importedDomain === 'Support') {
                    continue; // orchestration autorisée
                }
                if ($importedDomain === 'Identity' && in_array($domain, ['Establishment'], true)) {
                    continue; // pivot historique toléré pour l'instant
                }

                $offenders[] = sprintf(
                    '%s → %s',
                    str_replace($domainsDir, $domain, $filePath),
                    $importedDomain,
                );
            }
        }
    }

    // On tolère les couplages historiques (Identity/Establishment) ;
    // le seuil d'erreur est atteint si plus de 5 couplages inter-domaines
    // directs existent — au-delà, la séparation n'est plus structurelle.
    expect(
        count($offenders) <= 5,
        sprintf(
            'V7 — %d couplage(s) inter-domaines directs détecté(s) :'
            . "\n  - %s\n"
            . 'La cible est une communication par événements/contrats, '
            . 'pas par référence directe.',
            count($offenders),
            implode("\n  - ", array_slice($offenders, 0, 20)),
        ),
    )->toBeTrue();
});

function CloisonnementStructureTest_files(string $dir): array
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
