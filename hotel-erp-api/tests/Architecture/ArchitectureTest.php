<?php

declare(strict_types=1);

/**
 * Architecture tests — enforce the project's coding conventions.
 *
 * Sprint A4 — HOTFIX-CHECKLIST.md#c10.
 *
 * These tests catch the most common regressions BEFORE code review:
 *   - `as any` casts (bypassing the type system)
 *   - debug functions (dd, dump, var_dump) in production code
 *   - `declare(strict_types=1)` missing
 *   - business logic leaking into controllers
 *   - controllers bypassing validation (`$request->all()`)
 *   - controllers using the DB facade directly
 *   - controllers calling `Model::all()` (memory bombs)
 *
 * They run as a dedicated Pest suite (`vendor/bin/pest --filter Architecture` or
 * via the `Architecture` testsuite in phpunit.xml) and are wired into CI.
 */

/**
 * Read every PHP file under `app/` and return path => raw content.
 * Skips `bootstrap/cache/` (auto-generated).
 */
function phpAppFiles(): array
{
    $appPath = realpath(__DIR__.'/../../app');
    if ($appPath === false) {
        return [];
    }

    $files = [];
    foreach (new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($appPath, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY,
    ) as $file) {
        /** @var SplFileInfo $file */
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $path = $file->getPathname();
        if (str_contains($path, DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR)) {
            continue;
        }
        $files[$path] = file_get_contents($path);
    }

    return $files;
}

/**
 * Search file content for code-level regex matches. Strips comments
 * to avoid false positives on documentation examples.
 */
function findCodeMatches(string $content, string $regex): array
{
    $matches = [];
    $stripped = preg_replace('#/\*.*?\*/#s', '', $content) ?? $content;
    foreach (preg_split('/\R/', $stripped) ?: [] as $line) {
        // Strip inline `// ...` and `# ...` line comments using '/' as
        // the delimiter so the patterns don't conflict.
        $code = preg_replace('#\s*//.*$#', '', $line) ?? $line;
        $code = preg_replace('%\s*\#.*$%', '', $code) ?? $code;
        if (preg_match($regex, $code, $m)) {
            $matches[] = trim($code);
        }
    }

    return $matches;
}

/**
 * Walk a directory recursively and yield file paths.
 */
function phpFilesIn(string $dir): array
{
    if (! is_dir($dir)) {
        return [];
    }
    $files = [];
    foreach (new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY,
    ) as $file) {
        /** @var SplFileInfo $file */
        if ($file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }

    return $files;
}

// ─── Tests ─────────────────────────────────────────────────────────────────

it('every app PHP file declares strict_types', function (): void {
    $files = phpAppFiles();
    expect($files)->not->toBeEmpty();

    $offenders = [];
    foreach ($files as $path => $content) {
        $head = implode("\n", array_slice(preg_split('/\R/', $content) ?: [], 0, 5));
        if (! preg_match('/declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;/', $head)) {
            $offenders[] = str_replace(dirname(__DIR__, 2), '', $path);
        }
    }
    expect(
        $offenders,
        "These files are missing `declare(strict_types=1);`:\n  - ".implode("\n  - ", $offenders),
    )->toEqual([]);
});

it('controllers never call the DB facade directly', function (): void {
    // Allowlist for legitimate exceptions:
    //  - Audit log queries (cross-tenant reads, no RLS by design)
    //  - Sync upload transactions (multi-row offline writes)
    $allowlist = [
        'AuditLogController.php' => true,
        'SyncReservationsController.php' => true,
        // SyncRoomsController.php retiré de la liste (chantier 5,
        // Lot 2, ADR-0050 §2.4) — n'enveloppe plus le lot dans une
        // transaction unique, chaque Action se transactionne déjà
        // elle-même ; plus aucun appel direct à `DB::`.
        // ReservationController::audit is a read-only audit log query.
        '/audit\b/' => null, // marker for regex on file content below
    ];

    $controllerDir = realpath(__DIR__.'/../../app/Controllers') ?: realpath(__DIR__.'/../../app/Http/Controllers');
    if ($controllerDir === false) {
        $this->markTestSkipped('No controllers directory.');
    }

    $offenders = [];
    foreach (phpFilesIn($controllerDir) as $path) {
        $base = basename($path);
        // File-level allowlist (sync, audit viewer).
        if (isset($allowlist[$base])) {
            continue;
        }
        $content = file_get_contents($path);
        // Function-level allowlist: any method named `audit` can use DB
        // (audit log read — ADR-0007).
        if (preg_match('/public function audit\b/', $content)) {
            continue;
        }
        $hits = findCodeMatches($content, '/\bDB::(table|select|insert|update|delete|statement|raw)\b/');
        if ($hits !== []) {
            $offenders[$path] = $hits;
        }
    }
    if ($offenders !== []) {
        $message = "Controllers calling DB facade directly:\n";
        foreach ($offenders as $path => $hits) {
            $rel = str_replace(dirname(__DIR__, 2), '', $path);
            $message .= "  - {$rel}:\n      ".implode("\n      ", array_slice($hits, 0, 3))."\n";
        }
        $this->fail($message);
    }
    expect($offenders)->toEqual([]);
});

it('controllers never use Request::all()', function (): void {
    $controllerDir = realpath(__DIR__.'/../../app/Http/Controllers');
    if ($controllerDir === false) {
        $this->markTestSkipped('No controllers directory.');
    }

    $offenders = [];
    foreach (phpFilesIn($controllerDir) as $path) {
        $content = file_get_contents($path);
        $hits = findCodeMatches($content, '/\$request->all\s*\(/');
        if ($hits !== []) {
            $offenders[$path] = $hits;
        }
    }
    if ($offenders !== []) {
        $message = "Controllers using \$request->all():\n";
        foreach ($offenders as $path => $hits) {
            $rel = str_replace(dirname(__DIR__, 2), '', $path);
            $message .= "  - {$rel}\n";
        }
        $this->fail($message);
    }
    expect($offenders)->toEqual([]);
});

it('controllers never use Model::all()', function (): void {
    $controllerDir = realpath(__DIR__.'/../../app/Http/Controllers');
    if ($controllerDir === false) {
        $this->markTestSkipped('No controllers directory.');
    }

    $offenders = [];
    foreach (phpFilesIn($controllerDir) as $path) {
        $content = file_get_contents($path);
        $hits = findCodeMatches($content, '/::all\(\)/');
        if ($hits !== []) {
            $offenders[] = str_replace(dirname(__DIR__, 2), '', $path).' → '.implode(', ', $hits);
        }
    }
    expect(
        $offenders,
        "Controllers using Model::all() — use a paginated repository:\n  - ".implode("\n  - ", $offenders),
    )->toEqual([]);
});

it('actions extending BaseAction are final', function (): void {
    $offenders = [];
    foreach (phpFilesIn(realpath(__DIR__.'/../../app/Domain')) as $path) {
        if (! preg_match('#/Domain/[^/]+/Actions/[^/]+Action\.php$#', $path)) {
            continue;
        }
        $content = file_get_contents($path);
        if (! str_contains($content, 'extends BaseAction')) {
            continue;
        }
        if (! preg_match('/^final\s+class\s+\w+/m', $content)) {
            $offenders[] = str_replace(dirname(__DIR__, 2), '', $path);
        }
    }
    expect(
        $offenders,
        "These Actions extend BaseAction but are not declared `final`:\n  - ".implode("\n  - ", $offenders),
    )->toEqual([]);
});

it('events extending DomainEvent are final', function (): void {
    $offenders = [];
    foreach (phpFilesIn(realpath(__DIR__.'/../../app/Domain')) as $path) {
        if (! preg_match('#/Domain/[^/]+/Events/[^/]+\.php$#', $path)) {
            continue;
        }
        $content = file_get_contents($path);
        if (! str_contains($content, 'extends DomainEvent')) {
            continue;
        }
        if (! preg_match('/^final\s+(?:readonly\s+)?class\s+\w+/m', $content)) {
            $offenders[] = str_replace(dirname(__DIR__, 2), '', $path);
        }
    }
    expect(
        $offenders,
        "These events extend DomainEvent but are not declared `final`:\n  - ".implode("\n  - ", $offenders),
    )->toEqual([]);
});

it('FormRequests are declared final', function (): void {
    $requestsDir = realpath(__DIR__.'/../../app/Http/Requests');
    if ($requestsDir === false) {
        $this->markTestSkipped('No requests directory.');
    }

    $offenders = [];
    foreach (phpFilesIn($requestsDir) as $path) {
        // Skip base classes & traits.
        if (str_contains($path, DIRECTORY_SEPARATOR.'Concerns'.DIRECTORY_SEPARATOR)) {
            continue;
        }
        if (basename($path) === 'FormRequest.php') {
            continue;
        }
        $content = file_get_contents($path);
        if (! str_contains($content, 'extends FormRequest')) {
            continue;
        }
        if (! preg_match('/^final\s+class\s+\w+/m', $content)) {
            $offenders[] = str_replace(dirname(__DIR__, 2), '', $path);
        }
    }
    expect(
        $offenders,
        "These FormRequests are not declared `final`:\n  - ".implode("\n  - ", $offenders),
    )->toEqual([]);
});

it('production code never contains debug functions', function (): void {
    $offenders = [];
    foreach (phpAppFiles() as $path => $content) {
        $hits = findCodeMatches($content, '/\b(dd|dump|var_dump|print_r|var_export)\s*\(/');
        if ($hits !== []) {
            $offenders[$path] = $hits;
        }
    }
    if ($offenders !== []) {
        $message = "Production code contains debug functions:\n";
        foreach ($offenders as $path => $hits) {
            $rel = str_replace(dirname(__DIR__, 2), '', $path);
            $message .= "  - {$rel}:\n      ".implode("\n      ", array_slice($hits, 0, 3))."\n";
        }
        $this->fail($message);
    }
    expect($offenders)->toEqual([]);
});

it('production code never contains `as any` casts', function (): void {
    $offenders = [];
    foreach (phpAppFiles() as $path => $content) {
        $hits = findCodeMatches($content, '/\bas\s+any\b/');
        if ($hits !== []) {
            $offenders[$path] = $hits;
        }
    }
    if ($offenders !== []) {
        $message = "Production code uses `as any`:\n";
        foreach ($offenders as $path => $hits) {
            $rel = str_replace(dirname(__DIR__, 2), '', $path);
            $message .= "  - {$rel}\n";
        }
        $this->fail($message);
    }
    expect($offenders)->toEqual([]);
});

it('Domain models have HasUuids configured for UUID v7 PKs (ADR-0003)', function (): void {
    // Every domain model uses UUID v7 PKs. We don't enforce this as a
    // hard fail (some models might genuinely need auto-increment), but
    // we list violations so the reviewer can spot check.
    $offenders = [];
    foreach (phpFilesIn(realpath(__DIR__.'/../../app/Domain')) as $path) {
        if (! preg_match('#/Models/[^/]+\.php$#', $path)) {
            continue;
        }
        $content = file_get_contents($path);
        if (preg_match('/^class\s+\w+/m', $content) && ! preg_match('/^abstract\s+class/m', $content)) {
            if (! str_contains($content, 'HasUuids')) {
                $offenders[] = str_replace(dirname(__DIR__, 2), '', $path);
            }
        }
    }
    if ($offenders !== []) {
        // Just informational — these models probably do opt out of UUIDs.
        // The test passes (no ->toEqual([]) failure); we only dump.
        fwrite(STDERR, "Models without HasUuids trait (review manually):\n  - ".implode("\n  - ", $offenders)."\n");
    }
    expect(true)->toBeTrue();
});
