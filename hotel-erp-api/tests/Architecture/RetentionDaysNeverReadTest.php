<?php

declare(strict_types=1);

/**
 * ADR-0052 §3.3 — Aucune lecture applicative de `document_categories.retention_days`.
 *
 * La colonne `retention_days` est purement informative. Aucun code en
 * dehors des migrations et seeders ne doit la lire (pas de moteur de
 * rétention, pas de cron, pas de filtre, pas de calcul d'échéance).
 *
 * Si un futur chantier tente de réintroduire subrepticement un moteur de
 * purge automatique, ce test casse au rouge — conformément au principe
 * « une frontière qui n'est pas vérifiée mécaniquement redevient une
 * intention en quelques semaines » (chantier 0, AGENTS.md).
 */
$appFiles = glob(__DIR__.'/../../app/**/*.php') ?: [];
$migrationFiles = glob(__DIR__.'/../../database/migrations/*document_categories*.php') ?: [];
$seederFiles = glob(__DIR__.'/../../database/seeders/*.php') ?: [];

$allowedPrefixes = array_map(
    static fn (string $path): string => realpath($path) ?: $path,
    [...$migrationFiles, ...$seederFiles],
);

$violations = [];
foreach ($appFiles as $file) {
    $real = realpath($file);
    if ($real === false) {
        continue;
    }
    foreach ($allowedPrefixes as $allowed) {
        if (str_starts_with($real, $allowed)) {
            continue 2;
        }
    }
    $contents = file_get_contents($real);
    if ($contents !== false && str_contains($contents, 'retention_days')) {
        $violations[] = $real;
    }
}

it('ADR-0052 — aucune lecture applicative de document_categories.retention_days', function () use ($violations): void {
    expect(
        $violations,
        'Fichiers applicatifs qui référencent retention_days (interdit par ADR-0052 §3.3) :'."\n  - "
        .implode("\n  - ", $violations),
    )->toBe([]);
});
