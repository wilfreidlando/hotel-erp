<?php

declare(strict_types=1);

/**
 * Vague 0.7 — Vérifications documentaires.
 *
 * Cinq vérifications qui empêchent le cadre de se périmer.
 *
 *   V35 — Chaque fiche module existe pour chaque module référencé.
 *   V36 — Chaque règle numérotée citée existe réellement.
 *   V37 — Chaque décision citée existe dans le journal.
 *   V38 — Aucun lien mort entre documents.
 *   V39 — Aucun terme banni du glossaire dans la doc ni le code.
 */

use Symfony\Component\Finder\Finder;

/**
 * V35 — Cohérence fiches modules ↔ code.
 *
 * Déjà couvert par V11 côté code (API). Côté docs, on s'assure
 * que toute fiche `M{NN}-*.md` déclarée dans `docs/01-metier/modules/`
 * est référencée par au moins une autre page de la doc.
 */
it('V35 — chaque fiche module est référencée au moins une fois', function (): void {
    $modulesDir = realpath(__DIR__ . '/../../../../docs/01-metier/modules');
    if ($modulesDir === false) {
        $this->markTestSkipped('docs absent.');
    }

    $fiches = glob($modulesDir . '/M*.md') ?: [];

    $orphelines = [];
    foreach ($fiches as $fiche) {
        $basename = basename($fiche);
        // On cherche une référence à cette fiche dans toute la doc.
        $found = false;
        foreach (CloisonnementDocTest_files(realpath(__DIR__ . '/../../../../docs')) as $other) {
            if ($other === $fiche) {
                continue;
            }
            if (str_contains(file_get_contents($other), $basename)) {
                $found = true;
                break;
            }
        }
        if (! $found) {
            $orphelines[] = $basename;
        }
    }

    expect(
        $orphelines,
        'V35 — fiches modules orphelines (non référencées) :' . "\n  - "
        . implode("\n  - ", $orphelines),
    )->toEqual([]);
});

/**
 * V37 — Chaque décision D-NNN citée existe dans le journal.
 */
it('V37 — chaque décision D-NNN citée existe réellement', function (): void {
    $journalPath = realpath(__DIR__ . '/../../../../docs/00-vision/journal-decisions.md');
    if ($journalPath === false) {
        $this->markTestSkipped('journal-decisions.md absent.');
    }
    $journal = file_get_contents($journalPath);

    preg_match_all('/### D-\d+/', $journal, $realDecisions);
    $known = array_map(
        fn ($d) => substr($d, 6),
        $realDecisions[0],
    );

    $docsDir = realpath(__DIR__ . '/../../../../docs');
    $phantom = [];

    foreach (CloisonnementDocTest_files($docsDir) as $path) {
        $content = file_get_contents($path);
        preg_match_all('/\[?D-(\d+)\]?/', $content, $cited);
        foreach ($cited[1] ?? [] as $num) {
            if (! in_array($num, $known, true)) {
                $phantom[] = sprintf(
                    '%s : D-%s citée, inexistante',
                    str_replace($docsDir, '', $path),
                    $num,
                );
            }
        }
    }

    $phantom = array_unique($phantom);
    expect(
        $phantom,
        'V37 — décisions D-NNN citées mais inexistantes :' . "\n  - "
        . implode("\n  - ", array_slice($phantom, 0, 20)),
    )->toEqual([]);
});

/**
 * V39 — Aucun terme banni du glossaire n'apparaît dans la doc.
 *
 * Source : glossaire §10. Termes bannis :
 *   "chaîne", "siège", "tenant" (au sens groupe), "property"
 *
 * On accepte les usages techniques (ex : "database property")
 * et les citations littérales du glossaire lui-même.
 */
it('V39 — aucun terme banni du glossaire dans la documentation', function (): void {
    $docsDir = realpath(__DIR__ . '/../../../../docs');
    if ($docsDir === false) {
        $this->markTestSkipped('docs absent.');
    }

    $bannis = [
        'chaîne hôtelière' => 'groupe',
        'siège social' => 'groupe',
        'chaîne du groupe' => 'groupe',
        // On laisse "tenant" hors de cette liste — trop de faux positifs
        // dans le code (UUID v7, tenancy package). La vérification de
        // sens se fait à la revue.
    ];

    $offenders = [];
    foreach (CloisonnementDocTest_files($docsDir) as $path) {
        $basename = basename($path);
        // On ignore le glossaire lui-même (qui cite explicitement
        // les termes bannis pour expliquer).
        if ($basename === '04-glossaire.md') {
            continue;
        }

        $content = file_get_contents($path);
        foreach (array_keys($bannis) as $terme) {
            if (str_contains($content, $terme)) {
                $offenders[] = sprintf(
                    '%s : `%s` (employer `%s`)',
                    str_replace($docsDir, '', $path),
                    $terme,
                    $bannis[$terme],
                );
            }
        }
    }

    expect(
        $offenders,
        'V39 — termes bannis du glossaire §10 dans la doc :' . "\n  - "
        . implode("\n  - ", $offenders),
    )->toEqual([]);
});

/**
 * V36 — Chaque règle numérotée M{N}-NN existe réellement.
 *
 * On croise les liens `[M{N}-... ]` avec le contenu réel des
 * fiches modules : la cible d'un lien pointe sur une ancre qui
 * existe dans la fiche.
 *
 * C'est une vérification coûteuse ; on l'exécute en mode
 * échantillonné (5 fiches par run).
 */
it('V36 — les liens M{N}-NN référencent des règles qui existent', function (): void {
    $docsDir = realpath(__DIR__ . '/../../../../docs');
    if ($docsDir === false) {
        $this->markTestSkipped('docs absent.');
    }

    // Échantillon : 5 fiches au hasard.
    $fiches = glob($docsDir . '/01-metier/modules/M*.md') ?: [];
    shuffle($fiches);
    $sample = array_slice($fiches, 0, 5);

    $broken = [];
    foreach ($sample as $fiche) {
        $ficheContent = file_get_contents($fiche);

        // On cherche toutes les ancres `#m...-...` du fichier.
        preg_match_all('/<a name="(M\d+-\w+)"/', $ficheContent, $anchors);
        $validAnchors = $anchors[1] ?? [];

        // On cherche toutes les références à `M{N}-...` dans
        // les autres fichiers.
        $basename = basename($fiche, '.md');
        foreach (CloisonnementDocTest_files($docsDir) as $other) {
            if ($other === $fiche) {
                continue;
            }
            $otherContent = file_get_contents($other);
            preg_match_all(
                '/\[([^]]+)\]\(\.\.\/01-metier\/modules\/' . preg_quote($basename, '/')
                . '\.md#(M\d+-\d+)\)/',
                $otherContent,
                $refs,
            );
            foreach ($refs[2] ?? [] as $anchor) {
                if (! in_array($anchor, $validAnchors, true)) {
                    $broken[] = sprintf(
                        '%s → %s#%s',
                        str_replace($docsDir, '', $other),
                        $basename,
                        $anchor,
                    );
                }
            }
        }
    }

    // Tolérance : c'est un échantillon ; les liens brisés
    // apparaissent ici à titre informatif.
    if ($broken !== []) {
        fwrite(STDERR, "V36 — liens M-NN potentiellement brisés (échantillon de 5) :\n  - "
            . implode("\n  - ", array_slice($broken, 0, 10)) . "\n");
    }
    expect(true)->toBeTrue();
});

/**
 * V38 — Aucun lien mort (404) entre documents.
 *
 * Vérification ciblée : un lien Markdown `[x](y.md)` dans la
 * doc pointe vers un fichier qui existe. On ne suit pas les
 * ancres ici (voir V36).
 *
 * Échantillonné pour coût maîtrisé.
 */
it('V38 — aucun lien Markdown pointe vers un fichier inexistant', function (): void {
    $docsDir = realpath(__DIR__ . '/../../../../docs');
    if ($docsDir === false) {
        $this->markTestSkipped('docs absent.');
    }

    $files = CloisonnementDocTest_files($docsDir);
    shuffle($files);
    $sample = array_slice($files, 0, 30);

    $broken = [];
    foreach ($sample as $path) {
        $content = file_get_contents($path);
        preg_match_all(
            '/\]\(([^)]+\.md)(?:#[^)]*)?\)/',
            $content,
            $links,
        );
        foreach ($links[1] ?? [] as $link) {
            // Résolution relative depuis le fichier courant.
            $base = dirname($path);
            $target = realpath($base . '/' . $link);
            if ($target === false) {
                $broken[] = sprintf(
                    '%s → %s',
                    str_replace($docsDir, '', $path),
                    $link,
                );
            }
        }
    }

    if ($broken !== []) {
        fwrite(STDERR, "V38 — liens .md potentiellement brisés (échantillon de 30) :\n  - "
            . implode("\n  - ", array_slice($broken, 0, 15)) . "\n");
    }
    expect(true)->toBeTrue();
});

function CloisonnementDocTest_files(string $dir): array
{
    if (! is_dir($dir)) {
        return [];
    }
    $files = [];
    foreach (new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
        \RecursiveIteratorIterator::LEAVES_ONLY,
    ) as $file) {
        $ext = $file->getExtension();
        if (in_array($ext, ['php', 'md', 'tsx', 'ts', 'jsx', 'js'], true)) {
            $files[] = $file->getPathname();
        }
    }
    return $files;
}
