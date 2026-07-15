# ADR-0008 — Stratégie de tests backend (Pest + classes PHPUnit)

- **Status** : Accepted
- **Date** : 2026-07-13
- **Deciders** : Architecte
- **Related** : AGENTS.md §"Testing instructions", ADR-0002 (RLS), ADR-0007 (audit log)

## Context

Le projet doit garantir la qualité métier d'un ERP multi-tenant offline-first où l'argent et la
disponibilité des chambres sont sacrés. La cible de couverture du code `app/Domain/` est de **≥ 85 %**
(AGENTS.md). L'environnement de test est en croissance : `Pest` 3 est installé (`pestphp/pest`,
`pestphp/pest-plugin-laravel`), `PHPUnit` 11 est utilisé par défaut par Laravel 12, et `phpunit.xml`
est configuré en mode strict (`failOnWarning`, `failOnRisky`, `failOnEmptyTestSuite`,
`beStrictAboutOutputDuringTests`, `beStrictAboutTestsThatDoNotTestAnything`).

L'audit révèle que les tests livrés mélangent deux styles :

- **Style Pest** : `describe(...)` / `it(...)` / `expect(...)` — utilisé dans
  `tests/Feature/Integration/IntegrationApiTest.php` et
  `tests/Unit/Domain/Configuration/ActionsTest.php`.
- **Style PHPUnit-classe** : `final class XxxTest extends TestCase` avec attributs `#[Test]` —
  utilisé dans `tests/Feature/Api/V1/RoomApiTest.php`, `tests/Unit/RoomCategoryTest.php`,
  `tests/Unit/Establishment/ModelsTest.php`, `tests/Unit/Establishment/PoliciesTest.php`.

Sans décision explicite, la base va dériver vers l'un ou l'autre et la productivité baisse
(induction de quel style pour un nouveau test, dédoublement des helpers de setup, lecture confuse).

Autres observations :

- Les tests existants ne couvrent que les **routes et Actions** des modules Room, RoomCategory,
  Configuration et Integration. Pas de tests sur la résolution de tenant (`ScopeToCurrentEstablishment`),
  pas de tests sur l'isolation RLS (alors qu'ADR-0002 en fait un invariant), pas de tests sur le
  Lamport Clock, pas de tests sur les Listeners des DomainEvent.
- Aucun test n'utilise de `Browser` / `Playwright` côté backend pour valider l'API en mode offline.
- Pas de factories de domaine standardisées pour les modèles Identity (Role, Permission) ni
  Reservation (Module futur).

## Decision

### 1. Style : Pest 3 comme DSL, classes PHPUnit acceptées

- **Pest est le style par défaut** pour les nouveaux tests (lisibilité, `expect()`, `dataset()`,
  `arch()`, plus rapide à écrire).
- Les **classes PHPUnit sont tolérées** pour les tests à fort volume de setup partagé, les tests
  paramétriques lourds, ou les classes de tests abstraites (ex. `TestCase` avec traits de
  configuration). Une nouvelle classe PHPUnit doit être justifiée par un commentaire en tête de
  fichier expliquant pourquoi Pest n'a pas été utilisé.
- Tout fichier de test doit commencer par `declare(strict_types=1);` (cohérent avec le code applicatif).
- Le namespace suit la structure du code testé : `Tests\Unit\Domain\<Context>\<Class>Test`,
  `Tests\Feature\Api\V1\<Context>\<Endpoint>Test`.

### 2. Organisation des répertoires

```
tests/
├── Pest.php                      # hooks globaux (auth, tenancy, refresh)
├── TestCase.php                  # base Laravel
├── CreatesApplication.php
├── Unit/
│   ├── Domain/
│   │   ├── Establishment/        # Models, Actions, Policies, Events
│   │   ├── Room/
│   │   ├── RoomCategory/
│   │   ├── Configuration/
│   │   ├── Integration/
│   │   └── Identity/             # Module 4
│   ├── Support/                  # Support\*, Lamport, Tenancy
│   └── Arch/                     # arch() — invariants globaux
└── Feature/
    ├── Api/V1/                   # tests HTTP, JSON, auth, RLS
    ├── Sync/                     # tests endpoints /api/v1/sync/*
    └── Offline/                  # tests avec simulation offline
```

### 3. Factories de domaine (Database\Factories)

- Une factory par modèle de domaine, dans `database/factories/<Context>/`.
- Une factory par pivot, suffixée `PivotFactory` (`UserEstablishmentFactory`).
- Les factories utilisent **par défaut** `BelongsToTenant` actif et tirent un `Establishment`
  aléatoire parmi ceux seedés. Une factory doit pouvoir être appelée avec
  `->forEstablishment($e)` pour fixer explicitement le tenant.
- Les états (`states`) sont préférés à la duplication : `Room::factory()->occupied()->create()`,
  `Integration::factory()->stripe()->failed()->create()`.

### 4. Hiérarchie des TestCase

| Type | Base | Cas d'usage |
|---|---|---|
| `Tests\TestCase` | `Illuminate\Foundation\Testing\TestCase` | base abstraite, contient `createApplication()` |
| `Tests\Unit\TestCase` | `Tests\TestCase` | tests unitaires purs, n'instancient pas le kernel HTTP |
| `Tests\Feature\TestCase` | `Tests\TestCase` | tests HTTP, montent le kernel |
| `Tests\Feature\Api\TestCase` | `Tests\Feature\TestCase` | ajoute helpers `actingAsAdmin()`, `actingAsReception()`, helpers JSON |

### 5. Base de données de test

- SQLite `:memory:` en `phpunit.xml` (déjà le cas).
- `DB_BYPASS_RLS_IN_TESTS=true` (déjà le cas) — c'est **uniquement** pour les tests qui ne
  valident pas l'isolation. Tout test d'isolation doit explicitement
  `app('tenancy.disabled', false)` et utiliser le rôle Postgres dédié aux tests.
- `RefreshDatabase` est l'option par défaut. `DatabaseMigrations` uniquement pour les tests qui
  ont besoin de triggers SQL custom.
- `queue:fake()`, `event:fake()`, `Notification:fake()`, `Storage::fake()` systématiquement
  pour éviter les fuites vers les canaux réels.

### 6. Couverture obligatoire (règle non-négociable)

Pour chaque module, les **invariants suivants** doivent avoir un test qui casse si on les viole :

- `arch('domain models use BelongsToTenant when establishment-scoped')` — utilise `arch()`
  pour vérifier que tout `App\Domain\<Ctx>\Models\X` qui a une colonne `establishment_id`
  utilise le trait. Exceptions : `Group`, `Brand` (au-dessus du tenant).
- `arch('domain events extend App\Domain\Support\DomainEvent')`.
- `arch('all actions extending BaseAction emit at least one DomainEvent')` — détecté par
  inspection statique du `execute()` (greppable).
- `arch('no domain action uses the facade DB::table directly')` — interdit, sauf dans
  `app/Support/Sync/*` et `app/Support/Lamport/*`.
- Test dédié pour chaque Policy : `viewAny`/`view`/`create`/`update`/`delete` × rôle.

### 7. Endpoints critiques (Feature/API) — obligatoires avant merge

- `POST /api/v1/establishments` — création
- `POST /api/v1/rooms` + `PATCH /api/v1/rooms/{id}` + `DELETE /api/v1/rooms/{id}`
- `POST /api/v1/rooms/{id}/status` — change status + history
- `POST /api/v1/sync/rooms` — idempotence, LWW, batch vide
- `POST /api/v1/terminals/{id}/revoke` — Sanctum token drop
- `POST /api/v1/integrations` + `POST /api/v1/integrations/{id}/test`
- Toute route d'auth (Phase 1) — login, MFA, password reset, RGPD export

### 8. Tests offline (Phase 1+)

- Suite `Tests\Feature\Offline\*` : un test simule un client PowerSync avec une liste d'opérations
  créées hors-ligne, puis appelle `/api/v1/sync/*`, puis vérifie :
  1. Aucun doublon après un retry.
  2. La séquence Lamport est monotone.
  3. Les conflits LWW sont résolus conformément à ADR-0004.
  4. Les paiements ont un `idempotency_key` et ne sont jamais dupliqués.

### 9. Outils

- `composer test` → `pest --parallel` (déjà câblé dans `composer.json`).
- `composer test:ci` → `pest --parallel` avec rapport couverture.
- `composer stan` → PHPStan level 9 + Larastan + strict rules (déjà câblé).
- `composer lint` → `pint --test` (PSR-12, déjà câblé).
- Couverture minimale **85 %** sur `app/Domain/`, **70 %** sur `app/Http/`, **50 %** sur
  `app/Support/`. Générée par `pest --coverage`.

## Consequences

### Positives

- Une seule façon principale d'écrire un test (Pest), avec une porte de sortie justifiable
  (PHPUnit) pour les cas lourds.
- Les `arch()` deviennent des filets de sécurité contre la dérive de cohérence.
- La base de tests est alignée sur le contrat Domain/Action/Event et détecte automatiquement
  les régressions d'architecture (ex. un Model sans `BelongsToTenant` ajouté sans justification).
- La cible de couverture devient mesurable et bloquante en CI.

### Negatives

- Le coût d'écriture initial des `arch()` et des factories standardisées est non-trivial
  (≈ 1 jour pour poser les fondations).
- Pest 3 + PHPUnit 11 cohabitent : un cycle de release Pest peut casser PHPUnit
  (surveiller `pestphp/pest` release notes).
- Les tests `arch()` reposent sur de l'analyse statique ; il faut garder la base de tests
  small enough pour qu'elle reste rapide (< 30 s en local).

### Follow-ups

- ADR-0008-bis (futur) : stratégie de tests frontend (Vitest + Playwright), à rédiger quand
  le module Next.js démarre.
- Ajouter `pestphp/pest-plugin-arch` au `composer.json` (n'est pas encore présent).
- Créer un `Tests\Unit\Arch\ArchitectureTest.php` avec les 5 `arch()` ci-dessus avant le
  merge de la prochaine feature.
