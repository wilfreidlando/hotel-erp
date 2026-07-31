# Sprint A4 — Base de tests

> **Phase** : A (Fondations)
> **Effort** : 5 jours-homme
> **Dépendances** : A1 ✅, A3 ✅ (pour les contrats)
> **Status** : ⬜ Pending
> **Findings fermés** : C10 (HOTFIX-CHECKLIST)

## Objectif

Établir la base de tests manquante (production-ready criteria #3, #4, #5, #6 du master plan) :
- Architecture tests Pest (interdisent `DB::` dans les controllers, `$request->all()`, `declare(strict_types=1)` manquant).
- Coverage gate 80 % actif en CI.
- Tests unitaires Vitest (frontend) avec coverage gate.
- Premier test E2E Playwright (login + dashboard).

À l'issue : la CI bloque toute PR qui dégrade la couverture ou viole les conventions architecturales.

## Tâches

### A4.1 — Architecture tests Pest (2 h)

**Fichier à créer** : `hotel-erp-api/tests/Architecture/ArchitectureTest.php`

```php
<?php
declare(strict_types=1);

use App\Http\Controllers\Controller;

arch('all PHP files declare strict types')
    ->expect(['App\\'])
    ->toUseStrictTypes();

arch('controllers do not use the DB facade directly')
    ->expect(['App\\Http\\Controllers\\'])
    ->each->not->toUse(['DB']);

arch('controllers do not use $request->all()')
    ->expect(['App\\Http\\Controllers\\'])
    ->each->not->toUse(['Request::all']);

arch('actions are final')
    ->expect(['App\\Domain\\*\\Actions\\*Action.php'])
    ->toBeFinal();

arch('events are final')
    ->expect(['App\\Domain\\*\\Events\\*.php'])
    ->toBeFinal();

arch('no debug functions in production code')
    ->expect(['App\\'])
    ->not->toUse(['dd', 'dump', 'var_dump', 'print_r']);
```

**Activation dans CI** : `hotel-erp-api/.github/workflows/api-ci.yml` — ajouter `vendor/bin/pest --arch` à la suite de tests.

### A4.2 — Coverage gate backend (1 h)

**Fichier** : `hotel-erp-api/phpunit.xml`

Ajouter le bloc `<coverage>` :
```xml
<coverage>
    <report>
        <html outputDirectory="storage/coverage" lowUpperBound="50" highLowerBound="80"/>
        <text outputFile="php://stdout" showOnlySummary="true"/>
    </report>
</coverage>
```

Mettre à jour la CI pour utiliser `--min=80` :
```yaml
- name: Run tests with coverage
  run: docker exec hotel-erp-api php artisan test --parallel --coverage --min=80
```

### A4.3 — Tests unitaires Vitest frontend (1 h)

**Fichier** : `hotel-erp-web/apps/app/vitest.unit.config.ts`

Vérifier la config jsdom + setup. Ajouter le coverage gate :
```typescript
import { defineConfig } from 'vitest/config';

export default defineConfig({
  test: {
    environment: 'jsdom',
    setupFiles: ['./tests/setup.ts'],
    include: ['src/**/*.{test,spec}.{ts,tsx}'],
    coverage: {
      provider: 'v8',
      reporter: ['text', 'html', 'lcov'],
      thresholds: {
        branches: 80,
        functions: 80,
        lines: 80,
        statements: 80,
      },
    },
  },
});
```

Créer les premiers tests unitaires :
- `apps/app/src/features/rooms/presentation/use-room-list.test.ts` (TanStack Query hook mocké)
- `apps/app/src/features/reservations/presentation/use-reservations.test.ts`
- `apps/app/src/shared/lib/utils.test.ts` (formatters)

### A4.4 — Premier test E2E Playwright (1 h)

**Fichier à créer** : `hotel-erp-web/apps/app/e2e/login.spec.ts`

```typescript
import { test, expect } from '@playwright/test';

test('admin can log in and reach dashboard', async ({ page }) => {
  await page.goto('/login');
  await page.fill('input[name="email"]', 'admin@hotel-erp.local');
  await page.fill('input[name="password"]', 'admin');
  await page.click('button[type="submit"]');
  await page.waitForURL('**/dashboard');
  await expect(page.getByRole('heading', { name: /dashboard/i })).toBeVisible();
});
```

**Configuration** : `apps/app/playwright.config.ts` (viewport 1440x900, locale fr-FR, trace + screenshot on failure).

**Installation** :
```bash
pnpm add -D @playwright/test
pnpm exec playwright install --with-deps chromium
```

**CI** : ajouter `pnpm test:e2e` au pipeline `web-ci.yml`.

### A4.5 — Documentation des conventions de test (0.5 h)

Mettre à jour `docs/AGENT-HANDOVER.md` §8 avec les nouvelles commandes :
- `php artisan test --arch` — architecture tests Pest
- `pnpm test:e2e` — Playwright
- Coverage gate visible dans la CI

## Quality gates

```bash
cd hotel-erp-api
docker compose -f ../docker-compose.api.yml up -d
docker exec hotel-erp-api php artisan test --parallel --coverage --min=80
docker exec hotel-erp-api vendor/bin/pest --arch

cd ../hotel-erp-web/apps/app
pnpm test --coverage --coverage.thresholds.lines=80
pnpm test:e2e
pnpm lint
pnpm typecheck
pnpm build
```

## Commits

```
test(arch): add Pest architecture tests (strict types, no DB in controllers, final actions)

Refs: docs/sprints/004-sprint-a4-tests-foundation.md
Refs: HOTFIX-CHECKLIST.md#c10
```

```
chore(ci): enable coverage gate 80% in backend CI

Refs: docs/sprints/004-sprint-a4-tests-foundation.md
```

```
test(frontend): add Vitest unit tests for hooks and formatters with coverage gate

Refs: docs/sprints/004-sprint-a4-tests-foundation.md
```

```
test(e2e): add first Playwright E2E test (login + dashboard)

Refs: docs/sprints/004-sprint-a4-tests-foundation.md
```

```
docs(handover): document new test commands in AGENT-HANDOVER.md

Refs: docs/sprints/004-sprint-a4-tests-foundation.md
```

## Critère d'acceptation

- ✅ `php artisan test --arch` passe avec 100 % des règles
- ✅ Backend coverage ≥ 80 %
- ✅ Frontend coverage ≥ 80 %
- ✅ `pnpm test:e2e` passe (au moins 1 test)
- ✅ CI bloque toute PR qui dégrade la couverture ou viole l'architecture
- ✅ 0 régression
- ✅ HOTFIX-CHECKLIST#c10 marqué ✅