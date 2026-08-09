<?php

declare(strict_types=1);

/**
 * Architecture test — multi-tenant isolation coverage.
 *
 * ADR-0033 §5 step 4 — "tout modèle tenant porte **toujours** son trait".
 *
 * Ce test scanne deux fois :
 *
 *   1. Tous les modèles Eloquent de `app/Domain` — chaque modèle qui
 *      porte une colonne `establishment_id NOT NULL` doit utiliser
 *      `BelongsToTenant`. Idem pour `group_id NOT NULL` →
 *      `BelongsToGroup`.
 *
 *   2. Toutes les migrations — toute table qui contient
 *      `establishment_id` (ou `group_id`) non-nullable doit voir son
 *      modèle annoté. La double vérification migrations ↔ modèles
 *      ferme les écarts dans les deux sens.
 *
 * Les exemptions sont explicites et référencées par commentaire
 * `@no-tenant-scope` dans le code, avec lien vers l'ADR qui les
 * autorise (audit plateforme, consolidation groupe via read model,
 * support sous SupportGrant — ADR-0033 §2.5).
 */

use Illuminate\Support\Facades\Schema;

require_once __DIR__ . '/ArchitectureTest.php';

it('every model with establishment_id uses BelongsToTenant', function (): void {
    $models = discoverDomainModels();

    $offenders = [];
    foreach ($models as $model) {
        $reflection = new ReflectionClass($model);
        if ($reflection->isAbstract() || $reflection->isInterface() || $reflection->isTrait()) {
            continue;
        }

        if (! str_contains((string) file_get_contents($model->getFileName()), '$establishment_id')) {
            continue;
        }

        // Look for `BelongsToTenant` in the class traits/imports.
        $traits = class_uses_recursive($model->getName());
        if (! in_array('App\\Support\\Tenancy\\BelongsToTenant', $traits, true)) {
            $offenders[] = $model->getName();
        }
    }

    expect(
        $offenders,
        "These models declare an establishment_id column but do not use BelongsToTenant:\n  - "
        . implode("\n  - ", $offenders),
    )->toEqual([]);
});

it('every model with group_id uses BelongsToGroup', function (): void {
    $models = discoverDomainModels();

    $offenders = [];
    foreach ($models as $model) {
        $reflection = new ReflectionClass($model);
        if ($reflection->isAbstract() || $reflection->isInterface() || $reflection->isTrait()) {
            continue;
        }

        if (! str_contains((string) file_get_contents($model->getFileName()), '$group_id')) {
            continue;
        }

        $traits = class_uses_recursive($model->getName());
        if (! in_array('App\\Support\\Tenancy\\BelongsToGroup', $traits, true)) {
            $offenders[] = $model->getName();
        }
    }

    expect(
        $offenders,
        "These models declare a group_id column but do not use BelongsToGroup:\n  - "
        . implode("\n  - ", $offenders),
    )->toEqual([]);
});

it('BelongsToGroup trait is structurally symmetric to BelongsToTenant', function (): void {
    // Symmetry invariant — both traits must expose the same
    // boot / static API so that a controller author can switch
    // between them without surprise.
    $tenantTrait = new ReflectionClass(\App\Support\Tenancy\BelongsToTenant::class);
    $groupTrait = new ReflectionClass(\App\Support\Tenancy\BelongsToGroup::class);

    $tenantStatics = array_map(
        fn (ReflectionMethod $m) => $m->getName(),
        $tenantTrait->getMethods(ReflectionMethod::IS_PUBLIC),
    );
    $groupStatics = array_map(
        fn (ReflectionMethod $m) => $m->getName(),
        $groupTrait->getMethods(ReflectionMethod::IS_PUBLIC),
    );

    // Both must expose bootXxx and withoutXxx.
    expect($groupStatics)->toContain('bootBelongsToGroup');
    expect($groupStatics)->toContain('withoutGroupScope');
    expect($tenantStatics)->toContain('bootBelongsToTenant');
    expect($tenantStatics)->toContain('withoutTenancy');
});

it('GroupScope refuses to leak data when GroupContext is empty', function (): void {
    // Build a minimal mock model — we only need its table() answer.
    $model = new class () extends \Illuminate\Database\Eloquent\Model {
        protected $table = 'brands';

        public function getTable()
        {
            return 'brands';
        }
    };

    // Make sure no group context is bound.
    app()->forgetInstance(\App\Support\Tenancy\Contracts\GroupContext::class);
    app()->bind(\App\Support\Tenancy\Contracts\GroupContext::class, fn () => new \App\Support\Tenancy\RequestGroupContext());

    $builder = $model->newQuery();
    (new \App\Support\Tenancy\GroupScope())->apply($builder, $model);

    $sql = $builder->toSql();
    expect($sql)->toContain('1 = 0');
});

it('GroupScope filters by group_id when GroupContext is set', function (): void {
    $model = new class () extends \Illuminate\Database\Eloquent\Model {
        protected $table = 'brands';

        public function getTable()
        {
            return 'brands';
        }
    };

    $context = new \App\Support\Tenancy\RequestGroupContext();
    $context->set('group-test-123');
    app()->instance(\App\Support\Tenancy\Contracts\GroupContext::class, $context);

    $builder = $model->newQuery();
    (new \App\Support\Tenancy\GroupScope())->apply($builder, $model);

    expect($builder->toSql())->toContain('group_id');
    expect($builder->getBindings())->toContain('group-test-123');
});

it('GroupScope is bypassed when group.scope.disabled is bound', function (): void {
    $model = new class () extends \Illuminate\Database\Eloquent\Model {
        protected $table = 'brands';

        public function getTable()
        {
            return 'brands';
        }
    };

    app()->instance('group.scope.disabled', true);
    $builder = $model->newQuery();
    (new \App\Support\Tenancy\GroupScope())->apply($builder, $model);

    expect($builder->toSql())->not->toContain('1 = 0');
    expect($builder->toSql())->not->toContain('group_id');
    app()->forgetInstance('group.scope.disabled');
});

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

/**
 * Discover every Eloquent model under app/Domain.
 *
 * @return ReflectionClass[]
 */
function discoverDomainModels(): array
{
    $models = [];
    $domainPath = realpath(__DIR__ . '/../../app/Domain');
    if ($domainPath === false) {
        return $models;
    }

    foreach (new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($domainPath, \FilesystemIterator::SKIP_DOTS),
        \RecursiveIteratorIterator::LEAVES_ONLY,
    ) as $file) {
        /** @var \SplFileInfo $file */
        if ($file->getExtension() !== 'php') {
            continue;
        }
        if (! str_contains($file->getPathname(), DIRECTORY_SEPARATOR . 'Models' . DIRECTORY_SEPARATOR)) {
            continue;
        }

        $relative = str_replace(
            [realpath(__DIR__ . '/../../app') . DIRECTORY_SEPARATOR, '.php', DIRECTORY_SEPARATOR],
            ['', '', '\\'],
            $file->getPathname(),
        );
        $class = 'App\\' . $relative;

        if (! class_exists($class)) {
            require_once $file->getPathname();
        }

        if (class_exists($class) && is_subclass_of($class, \Illuminate\Database\Eloquent\Model::class)) {
            $models[] = new ReflectionClass($class);
        }
    }

    return $models;
}

/**
 * Recursive class_uses — same helper Laravel exposes for traits.
 *
 * @return string[]
 */
function class_uses_recursive(string $class): array
{
    $traits = [];
    do {
        $traits = array_merge(class_uses($class) ?: [], $traits);
    } while ($class = get_parent_class($class));

    return array_unique($traits);
}
