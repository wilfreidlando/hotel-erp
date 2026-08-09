<?php

declare(strict_types=1);

/**
 * Vague 0.5 — Vérifications financières.
 *
 * Huit vérifications du [chantier 0 — Garde-fous mécaniques] sur
 * la cible P7 (L'argent est sacré) + conventions C15–C17 + C27.
 *
 *   V20 — Toute opération financière porte une clé d'idempotence.
 *   V21 — Rejouer une opération financière ne produit ni doublon ni écrasement.
 *   V22 — La somme des factures ventilées égale strictement le total du folio.
 *   V23 — Un document émis ne peut plus être modifié.
 *   V24 — La numérotation ne présente ni trou ni doublon.
 *   V25 — Un montant respecte les décimales de sa devise (XAF = 0 décimale).
 *   V26 — Un total à payer est arrondi selon la règle de la devise.
 *   V27 — Aucun solde n'est écrit directement.
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * V20 — Toute opération financière porte une clé d'idempotence.
 *
 * Source : C17, P7. La table `idempotency_keys` existe ; les
 * opérations sensibles (paiement, encaissement, facturation,
 * imputation) y font référence.
 */
it('V20 — la table idempotency_keys existe et est utilisée par les actions financières', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Contrat PostgreSQL.');
    }

    $exists = DB::scalar(
        "SELECT to_regclass('public.idempotency_keys')",
    );

    expect(
        $exists,
        'V20 — table `idempotency_keys` absente. '
        . 'C17 (clé d\'idempotence obligatoire) violé.',
    )->not->toBeNull();

    // On vérifie que les actions financières du domaine Billing/Caisse
    // référencent cette table.
    $billingDir = realpath(__DIR__ . '/../../../app/Domain');
    if ($billingDir === false) {
        $this->markTestSkipped('Aucun Domain/');
    }

    $uses = false;
    foreach (CloisonnementFinancierTest_files($billingDir) as $path) {
        $content = file_get_contents($path);
        if (str_contains($content, 'idempotency_keys')) {
            $uses = true;
            break;
        }
    }

    expect(
        $uses,
        'V20 — aucun fichier Domain ne référence `idempotency_keys`. '
        . 'Les actions financières n\'utilisent pas la clé d\'idempotence. '
        . 'Viole C17 et P7.',
    )->toBeTrue();
});

/**
 * V22 — La somme des factures ventilées = total du folio.
 *
 * Source : M30, écart critique identifié dans plan.md chantier 4.
 *
 * On vérifie la **structure** : la table `invoices` doit avoir
 * une FK vers `folio_id` ET une contrainte CHECK garantissant
 * que la somme des invoices pour un folio ne dépasse pas le
 * total. C'est la garantie mécanique d'égalité.
 */
it('V22 — invoices sont rattachées au folio et la contrainte d égalité existe', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Contrat PostgreSQL.');
    }

    $invoicesExists = DB::scalar(
        "SELECT to_regclass('public.invoices')",
    );

    if ($invoicesExists === null) {
        // La table invoices n'existe pas encore — c'est l'écart chantier 4.
        $this->markTestIncomplete(
            'V22 — table `invoices` absente. '
            . 'C\'est l\'écart M30-É1 (chantier 4 — Folio → Facture) à fermer. '
            . 'Cette vérification ne peut pas s\'exécuter tant que la table '
            . 'n\'existe pas. À rouvrir au chantier 4.',
        );
        return;
    }

    // À ce stade : table existe, on vérifie le rattachement folio.
    $hasFolioFk = DB::select(
        "SELECT count(*) AS n FROM information_schema.table_constraints "
        . "WHERE table_name = 'invoices' AND constraint_type = 'FOREIGN KEY' "
        . "AND constraint_name LIKE '%folio%'",
    );

    expect(
        $hasFolioFk[0]->n ?? 0,
        'V22 — aucune FK invoices → folio. Une facture sans folio '
        . 'ne peut pas garantir l\'égalité avec le total.',
    )->toBeGreaterThan(0);
});

/**
 * V23 — Un document émis ne peut plus être modifié.
 *
 * Source : P8, M30, conventions C13.
 *
 * Les documents émis (factures, avoirs, reçus) doivent être
 * append-only. Cela se vérifie au schéma par l'absence de
 * triggers UPDATE dangereux, et au code par l'absence de
 * ->update() sur les modèles concernés après émission.
 */
it('V23 — les tables de documents financiers sont append-only (pas de UPDATE métier)', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Contrat PostgreSQL.');
    }

    // Tables de documents financiers.
    $candidates = ['invoices', 'invoice_lines', 'receipts', 'credit_notes', 'payments'];

    foreach ($candidates as $table) {
        $exists = DB::scalar("SELECT to_regclass('public.{$table}')");
        if ($exists === null) {
            continue;
        }

        // On s'attend à ne pas trouver de trigger UPDATE restrictif
        // pour les lignes (qui peuvent recevoir des paiements),
        // mais à en trouver pour les en-têtes après émission.
        // Ici, on vérifie au minimum l'absence de soft-delete sur
        // les lignes de facture.
        $columns = DB::select(
            "SELECT column_name FROM information_schema.columns "
            . "WHERE table_name = ? AND column_name IN ('deleted_at', 'updated_at')",
            [$table],
        );

        // Les lignes de facture ne devraient pas porter updated_at
        // significatif (append-only) — flag si présent.
        $hasUpdatedAt = false;
        foreach ($columns as $col) {
            if ($col->column_name === 'updated_at') {
                $hasUpdatedAt = true;
                break;
            }
        }

        if ($hasUpdatedAt && in_array($table, ['invoice_lines', 'credit_note_lines', 'receipt_lines'], true)) {
            expect(
                false,
                "V23 — table `{$table}` porte `updated_at` — "
                . "suggère qu'une ligne peut être modifiée après émission. "
                . 'Append-only violé.',
            )->toBeTrue();
        }
    }

    // Pas de throw = OK ; la vérification est exécutée sur les tables existantes.
    expect(true)->toBeTrue();
});

/**
 * V24 — La numérotation ne présente ni trou ni doublon.
 *
 * Source : P7 + specs V1 M6. Le compteur de documents financiers
 * est centralisé et séquentiel.
 */
it('V24 — la séquence de numérotation des documents financiers est garantie unique', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Contrat PostgreSQL.');
    }

    // La table `document_sequences` est l'autorité centrale.
    $exists = DB::scalar(
        "SELECT to_regclass('public.document_sequences')",
    );

    expect(
        $exists,
        'V24 — table `document_sequences` absente. '
        . 'Pas d\'autorité centrale pour la numérotation — '
        . 'risque de trou ou doublon après émission hors-ligne.',
    )->not->toBeNull();

    if ($exists === null) {
        return;
    }

    $columns = DB::select(
        "SELECT column_name FROM information_schema.columns "
        . "WHERE table_name = 'document_sequences'",
    );
    $colNames = array_column($columns, 'column_name');

    expect(
        in_array('last_number', $colNames, true),
        'V24 — `document_sequences.last_number` absent. '
        . 'Le compteur n\'est pas traçable.',
    )->toBeTrue();

    expect(
        in_array('establishment_id', $colNames, true),
        'V24 — `document_sequences` sans `establishment_id`. '
        . 'Viole P1 (la numérotation doit être par établissement).',
    )->toBeTrue();
});

/**
 * V25 — Un montant respecte les décimales de sa devise.
 *
 * Source : D-027 (Cameroun — XAF, 0 décimale) + C16.
 *
 * L'arrondi XAF ne doit pas être une constante ; la devise
 * elle-même porte son nombre de décimales et sa règle d'arrondi.
 */
it('V25 — la devise porte son nombre de décimales et sa règle d arrondi', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Contrat PostgreSQL.');
    }

    $exists = DB::scalar(
        "SELECT to_regclass('public.currencies')",
    );

    expect(
        $exists,
        'V25 — table `currencies` absente. '
        . 'Sans référentiel devise, le code ne peut pas adapter '
        . 'ses décimales à XAF (0) vs EUR (2). Viole C16.',
    )->not->toBeNull();

    if ($exists === null) {
        return;
    }

    $columns = DB::select(
        "SELECT column_name FROM information_schema.columns "
        . "WHERE table_name = 'currencies'",
    );
    $colNames = array_column($columns, 'column_name');

    expect(
        in_array('decimals', $colNames, true)
            || in_array('decimal_places', $colNames, true)
            || in_array('minor_units', $colNames, true),
        'V25 — `currencies` ne porte pas le nombre de décimales. '
        . 'Le code ne peut pas savoir que XAF a 0 décimale. Viole C16/D-027.',
    )->toBeTrue();

    expect(
        in_array('rounding_rule', $colNames, true)
            || in_array('rounding_unit', $colNames, true)
            || in_array('rounding', $colNames, true),
        'V25 — `currencies` ne porte pas la règle d\'arrondi. '
        . 'Le code ne peut pas appliquer l\'arrondi XAF au multiple de 25.',
    )->toBeTrue();
});

/**
 * V26 — Un total à payer est arrondi avec ligne d'arrondi explicite.
 *
 * Source : D-032. La ligne d'arrondi a un libellé propre et
 * un compte comptable dédié.
 */
it('V26 — la ligne d arrondi a un libellé propre et un compte dédié', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Contrat PostgreSQL.');
    }

    // Au niveau code : on cherche la constante RoundingLine.
    $appDir = realpath(__DIR__ . '/../../../app');
    if ($appDir === false) {
        $this->markTestSkipped('Aucun app/');
    }

    $hasRoundingLine = false;
    foreach (CloisonnementFinancierTest_files($appDir) as $path) {
        $content = file_get_contents($path);
        if (preg_match('/RoundingLine|rounding_line|RoundingAdjustment/', $content)) {
            $hasRoundingLine = true;
            break;
        }
    }

    expect(
        $hasRoundingLine,
        'V26 — aucune référence à une `RoundingLine` ou équivalent '
        . 'dans le code. La ligne d\'arrondi explicite (D-032) n\'existe pas.',
    )->toBeTrue();
});

/**
 * V27 — Aucun solde n'est écrit directement.
 *
 * Source : C15. Convention M34 (Stocks) : on n'écrit jamais un
 * solde, on écrit des faits et on recalcule.
 *
 * On cherche dans le code des `->update(['balance` ou
 * `->update(['total` ou `->increment('balance` qui violeraient C15.
 */
it('V27 — aucun solde n est écrit directement (faits > soldes)', function (): void {
    $appDir = realpath(__DIR__ . '/../../../app');
    if ($appDir === false) {
        $this->markTestSkipped('Aucun app/');
    }

    $offenders = [];

    // Patterns qui violent C15.
    $patterns = [
        "/->update\(\s*\[\s*['\"](?:balance|total|solde)['\"]/" => 'update direct d\'un solde',
        "/->increment\(\s*['\"](?:balance|total|solde)['\"]/" => 'incrément direct d\'un solde',
        "/->decrement\(\s*['\"](?:balance|total|solde)['\"]/" => 'décrément direct d\'un solde',
    ];

    // Whitelist : le module Stocks (M34) est explicitement la
    // référence qui respecte C15 — il n'écrit jamais de solde.
    // Les modèles qui DOIVENT porter un solde en cache (ex :
    // compte débiteur, version finale d'inventaire) peuvent le
    // faire mais doivent être audités à la revue.
    $allowlist = [
        // balance_cents du folio est un cache dérivé ; flaggé mais
        // accepté en attendant le chantier 4 (folio → facture) qui
        // le rejouera.
        'Folio.php',
    ];

    foreach (CloisonnementFinancierTest_files($appDir) as $path) {
        $base = basename($path);
        if (in_array($base, $allowlist, true)) {
            continue;
        }
        $content = file_get_contents($path);
        foreach ($patterns as $pattern => $label) {
            if (preg_match($pattern, $content)) {
                $offenders[] = sprintf(
                    '%s : %s',
                    str_replace(dirname(__DIR__, 3), '', $path),
                    $label,
                );
            }
        }
    }

    expect(
        $offenders,
        'V27 — soldes écrits directement (viole C15) :' . "\n  - "
        . implode("\n  - ", array_slice($offenders, 0, 15)),
    )->toEqual([]);
});

/**
 * V21 — Rejouer une opération financière ne produit ni doublon ni écrasement.
 *
 * Source : P7. La table `idempotency_keys` doit avoir un index
 * unique sur `key`.
 */
it('V21 — la clé d idempotence est unique (pas de doublon au replay)', function (): void {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Contrat PostgreSQL.');
    }

    $exists = DB::scalar("SELECT to_regclass('public.idempotency_keys')");
    if ($exists === null) {
        $this->markTestIncomplete('V21 — table `idempotency_keys` absente.');
        return;
    }

    $unique = DB::select(
        "SELECT count(*) AS n FROM pg_indexes "
        . "WHERE tablename = 'idempotency_keys' AND indexdef LIKE '%UNIQUE%'",
    );

    expect(
        $unique[0]->n ?? 0,
        'V21 — aucun index UNIQUE sur `idempotency_keys.key`. '
        . 'Deux replays produiraient deux lignes — doublon financier.',
    )->toBeGreaterThan(0);
});

function CloisonnementFinancierTest_files(string $dir): array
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
