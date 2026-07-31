# Sprint A1 — Stabilisation

> **Phase** : A (Fondations)
> **Effort** : 3 jours-homme (15 h de production + marge revue/tests)
> **Dépendances** : aucune (premier sprint)
> **Owner** : Lead dev backend + Lead dev frontend
> **Status** : 🟧 En cours
> **PRs attendues** : 1 PR avec ~5 commits atomiques

## Objectif

Éliminer la dette bloquante identifiée dans les findings C6 (migration dupliquée), C7 (colonne inexistante), C8 (ADRs manquants) du `docs/HOTFIX-CHECKLIST.md`, établir une gouvernance TypeScript propre (A1.5), mettre en place la chaîne de qualité frontend (A1.6), et mettre à jour la matrice d'intégration.

À l'issue de ce sprint :
- `php artisan migrate:fresh --seed` est vert (sans warning, sans erreur)
- 7 nouveaux ADRs documentent les décisions architecturales de référence
- 0 occurrence de `as never` ou `as unknown as` dans le code de production
- ESLint + Prettier + husky actifs et bloquant en pre-commit
- Matrice d'intégration datée 2026-07-30 avec ligne Sprint A1

**Aucun ajout de fonctionnalité visible utilisateur.** C'est un sprint de stabilisation.

---

## Tâches

### A1.1 — Fusionner les 2 migrations `lamport_counters` (1 h)

**Finding** : C6 (HOTFIX-CHECKLIST)

**Description** : Les migrations `2026_07_14_180000_create_lamport_counters_table.php` et `2026_07_30_000005_create_lamport_counters_table.php` créent la même table avec des colonnes incompatibles (`current_seq` vs `value`). Le code canonique `app/Support/Lamport/LamportClock.php:65` lit `current_seq`.

**Fichiers à modifier** :
- `hotel-erp-api/database/migrations/2026_07_30_000005_create_lamport_counters_table.php` → **supprimer**

**Étapes** :

1. **Vérifier le code canonique** :
   ```bash
   cd C:\Users\GLC\Desktop\hotel-erp\hotel-erp-api
   # Le fichier canonique est à ligne 65 :
   grep -n "current_seq\|value" app/Support/Lamport/LamportClock.php
   # Doit afficher : ->value('current_seq');
   ```

2. **Vérifier qu'aucun code n'utilise la colonne `value`** :
   ```bash
   grep -rn "lamport_counters.*->value(" app/ 2>/dev/null
   grep -rn "'value'" database/migrations/ 2>/dev/null
   ```
   Si aucun match → la migration 2026_07_30_000005 est purement redondante.

3. **Supprimer le fichier redondant** :
   ```bash
   rm hotel-erp-api/database/migrations/2026_07_30_000005_create_lamport_counters_table.php
   ```

4. **Vérifier que la migration restante (2026_07_14_180000) a bien tout ce qu'il faut** :
   - Colonnes : `id`, `establishment_id`, `scope`, `current_seq` (BIGINT), `timestamps`.
   - Unique : `(establishment_id, scope)`.
   - Index : `(establishment_id)`.
   - RLS : activée.
   - GRANT/REVOKE appropriés.

5. **Ajouter un test de non-régression** : créer `hotel-erp-api/tests/Feature/Schema/LamportCountersTableTest.php` :
   ```php
   <?php
   declare(strict_types=1);

   use Illuminate\Support\Facades\Schema;

   it('has the lamport_counters table with expected columns', function () {
       expect(Schema::hasTable('lamport_counters'))->toBeTrue();
       expect(Schema::hasColumn('lamport_counters', 'current_seq'))->toBeTrue();
       expect(Schema::hasColumn('lamport_counters', 'value'))->toBeFalse();
       expect(Schema::hasColumn('lamport_counters', 'establishment_id'))->toBeTrue();
       expect(Schema::hasColumn('lamport_counters', 'scope'))->toBeTrue();
   });
   ```

6. **Lancer les quality gates** :
   ```bash
   cd hotel-erp-api
   docker compose -f ../docker-compose.api.yml up -d postgres
   docker compose -f ../docker-compose.api.yml exec postgres psql -U hotel_erp -d hotel_erp -c "DROP TABLE IF EXISTS lamport_counters CASCADE;"
   docker exec hotel-erp-api php artisan migrate:fresh --seed
   vendor/bin/pint --test
   vendor/bin/phpstan analyse --memory-limit=2G
   php artisan test --filter=LamportCountersTableTest
   ```

**Critère d'acceptation** :
- ✅ `php artisan migrate:fresh --seed` se termine sans erreur ni warning
- ✅ Test `LamportCountersTableTest` passe
- ✅ Aucun code ne référence la colonne `value`
- ✅ Le smoke-test des réservations fonctionne (`docker exec hotel-erp-api php scripts/smoke-test-reservations.php`)

**Commit** :
```
fix(db): remove duplicate lamport_counters migration with incompatible schema

Refs: docs/sprints/001-sprint-a1-stabilisation.md
Refs: HOTFIX-CHECKLIST.md#c6
```

---

### A1.2 — Corriger `GenerateDailyHousekeepingPlanAction` (2 h) — ✅ RÉSOLU

**Finding** : C7 (HOTFIX-CHECKLIST)

**Status** : ✅ **RÉSOLU** (commit `391dea2` du 2026-07-31).

**Décision utilisateur** : option **(b)** — utiliser `reservation_lines.check_out_date` (déjà existant, schéma canonique des départs par chambre).

**Implémentation** : `app/Domain/Housekeeping/Actions/GenerateDailyHousekeepingPlanAction.php`. La requête lit maintenant `ReservationLine` (qui porte `room_id` et `check_out_date`), filtre `room_id IS NOT NULL` et exclut les réservations/lignes CANCELLED + NO_SHOW.

**Tests** : `tests/Unit\Domain\Housekeeping\GenerateDailyHousekeepingPlanActionTest.php` — **9 tests verts** (génération multi-chambre, isolation par établissement, exclusion cancelled/no-show, idempotence).

**Options évaluées et écartées** :
- (a) Ajouter colonne `checked_out_at` à `reservations` via nouvelle migration + écriture future côté Check-out action (Module 14 — Sprint B1).
- (c) Utiliser une autre source (e.g. `room_status_history` ou `payments.occurred_at`).

**Action pour cette session** : NE PAS modifier le code. À l'ouverture de la session suivante, demander à l'humain de trancher entre (a), (b), ou (c), puis appliquer le fix et le test.

**Note dans le commit final** : ajouter une ligne dans le message de commit du sprint pour signaler le deferral.

---

### A1.3 — Écrire les 7 ADRs manquants (4 h)

**Finding** : C8 (HOTFIX-CHECKLIST)

**Description** : ADR-0016, 0017, 0018, 0019, 0020, 0021, 0022 sont référencés dans le code ou la matrice d'intégration mais aucun fichier `.md` n'existe dans `docs/decisions/`.

**Fichiers à créer** :
- `docs/decisions/0016-frontend-auth-session-flow.md`
- `docs/decisions/0017-powersync-offline-architecture.md`
- `docs/decisions/0018-eslint-prettier-husky-governance.md`
- `docs/decisions/0019-backend-endpoint-not-implemented-error.md`
- `docs/decisions/0020-platform-shell-multi-tenant-bypass.md`
- `docs/decisions/0021-offline-idempotence.md`
- `docs/decisions/0022-audit-log-append-only.md`

**Étapes** :

Pour chaque ADR, suivre le template Michael Nygard (cf. ADR-0029 comme exemple). Structure :

```markdown
# ADR-00XX — <Titre>

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Tech Lead
- **Supersède** : aucune

## Contexte

<3-5 phrases sur le problème / la question à résoudre>

## Décision

<Ce qui a été décidé. Si applicable, montrer des alternatives considérées dans une section dédiée.>

## Conséquences

### Positives

- ✅ ...

### Négatives (assumées)

- ⚠️ ...

## Alternatives considérées

- Option 1 : ...
- Option 2 : ...

## Liens

- ADR-XXXX (autre ADR lié)
- `chemin/vers/fichier/clé.php` (référence code)
```

**Titres et contenus** :

#### ADR-0016 — Frontend Authentication Session Flow (client + server)

**Source d'inférence** : `apps/app/src/application/auth/session-provider.tsx` (204 lignes) + `apps/app/src/application/auth/session-server.tsx` (91 lignes).

**Contexte** : Le frontend doit gérer une session Sanctum (token bearer + refresh), avec deux contextes : (1) Client Components via SessionProvider React context ; (2) Server Components via session-server.tsx qui forward les cookies. Le token doit être chiffré en AES-GCM 256-bit (PBKDF2 100k iter, SHA-256) dans localStorage sous la clé `hotel-erp:v1`. Le `APP_SECRET` est hardcodé comme constante de build (note : "NOT a substitute for server-side hardening"). Le MFA est géré via un branchement sur `ApiError.status === 202`.

#### ADR-0017 — PowerSync Offline-First Architecture (DB schema + repositories)

**Source d'inférence** : `packages/offline/` (109 lignes : database.ts, schema.ts, idempotency.ts, conflict-resolution.ts, status-store.ts) + cross-ref ADR-0004.

**Contexte** : PowerSync synchronise 5 tables (rooms, roomCategories, maintenanceTickets, ratePlans, establishments) entre SQLite local et Postgres serveur via des règles de sync par établissement. Le repository pattern permet une abstraction `Repository<T>` avec deux implémentations : HTTP (online) et PowerSync (offline). Le repository PowerSync-rooms est implémenté ; les autres tables sont HTTP-only pour l'instant.

#### ADR-0018 — ESLint + Prettier + husky + lint-staged Governance

**Source d'inférence** : `apps/app/package.json:21` ("ESLint config not configured yet — see docs/decisions/0018-*").

**Contexte** : Le frontend Next.js n'a aucune configuration lint/format. AGENTS.md annonce `pnpm lint` (ESLint + Prettier) mais ce n'est pas implémenté. Cette ADR documente le choix : ESLint flat config (compatible Next.js 15) + Prettier 3 + prettier-plugin-tailwindcss + husky 9 + lint-staged 15. Pre-commit hook bloque un commit mal formé.

#### ADR-0019 — BackendEndpointNotImplementedError — TypeScript Contract Enforcement

**Source d'inférence** : `packages/api-client/src/modules/maintenance.ts:121-128` + `modules/whatsapp.ts:67-97`.

**Contexte** : Certaines méthodes du client TS sont promises par le design mais pas encore exposées par le backend (ex: `MaintenanceClient.syncTickets`, `WhatsAppClient.*`). Plutôt qu'un 404 silencieux ou un retour `undefined`, ces méthodes lèvent explicitement `BackendEndpointNotImplementedError`. Le composant appelant peut gérer cette erreur (toast, fallback, retry plus tard).

#### ADR-0020 — PlatformShell Multi-Tenant Bypass

**Source d'inférence** : `apps/app/src/presentation/layouts/platform/platform-shell.tsx:42-44` + `apps/app/app/platform/layout.tsx:17-45`.

**Contexte** : Les routes `/platform/*` (super admin SaaS) doivent bypasser le middleware `ScopeToCurrentEstablishment` pour pouvoir accéder à tous les établissements. Le `PlatformShell` côté layout frontend applique ce bypass côté UI ; côté backend, le middleware reconnaît le rôle `is_platform_admin = true` et autorise l'accès cross-tenant (action tracée dans `audit_logs`).

#### ADR-0021 — Offline Idempotence — UUID v7 + Lamport + idempotency_keys Table

**Source d'inférence** : `packages/offline/idempotency.ts` (rewrite v4→v7) + migration `2026_07_30_000004_create_idempotency_keys_table.php` + ADR-0003 + ADR-0004.

**Contexte** : Toutes les écritures offline utilisent un UUID v7 généré côté client (time-ordered, donc pas de conflit de génération) + un `idempotency_key` unique par opération critique (payment, reservation). Le serveur fait un upsert sur l'id : pas de duplicate creation sur retry réseau. ADR-0003 documente UUID v7 ; ADR-0004 documente le Lamport clock per-establishment. Cette ADR-0021 fait la synthèse appliquée à PowerSync sync + offline writes.

#### ADR-0022 — Audit Log Append-Only + Observability Correlation IDs

**Source d'inférence** : `database/migrations/2026_07_12_000001_create_audit_logs_table.php` + ADR-0007 + ADR-0011 (logging strategy).

**Contexte** : `audit_logs` est une table append-only, partitionnée mensuellement par `occurred_at`. Les UPDATE et DELETE sont révoqués au niveau du rôle DB. Chaque action sensible est tracée (user, terminal, action, timestamp, old_values, new_values). Cette ADR documente le pattern et ajoute la partie observability : correlation ID (`X-Request-Id` HTTP header + `meta.request_id` dans la réponse ADR-0005) propagé de bout en bout (Laravel → Redis → Reverb → Next.js → localStorage → logs Sentry).

**Critère d'acceptation** :
- ✅ 7 fichiers `.md` créés dans `docs/decisions/`
- ✅ Chaque ADR < 100 lignes, format Michael Nygard
- ✅ Chaque ADR liste les conséquences positives ET négatives
- ✅ Chaque ADR fait des cross-refs aux autres ADR pertinents
- ✅ Chaque ADR référence du code source réel (chemin:ligne)

**Commit** :
```
docs(adr): write 7 missing ADRs (0016-0022) inferred from codebase

Closes HOTFIX-CHECKLIST.md#c8
Refs: docs/sprints/001-sprint-a1-stabilisation.md
```

---

### A1.5 — Cleanup dette TypeScript (2 h)

**Description** : Supprimer les `as never` et `as unknown as` du code de production (cf. ADR-0023bis à créer implicitement dans cette tâche, ou extension d'ADR-0025).

**Fichiers concernés** (recensement audit 2026-07-30) :

**`as never` (4 occurrences)** :
- `apps/app/src/presentation/marketing/pricing-section.tsx:228` — `const raw = (p as never)[row.key] as number;`
- `packages/repositories/src/rooms/http-rooms.repository.ts:20` — `query as never`
- `packages/repositories/src/establishments/http-establishments.repository.ts:15,25` — `query as never`, `input as never`

**`as unknown as` (13 occurrences dans 12 fichiers)** :
- `apps/app/components/offline/hooks.ts:355, 504, 517` — **legacy file**, à supprimer ou déplacer
- `apps/app/src/features/housekeeping/hooks.ts:35`
- `apps/app/src/features/reservations/presentation/use-reservations.ts:52, 66`
- `apps/app/src/features/rooms/presentation/room-categories-list-page.tsx:471`
- `apps/app/src/features/platform/tenants/platform-groups-page.tsx:30`
- `apps/app/src/features/services/presentation/services-page.tsx:258`
- `apps/app/src/presentation/primitives/button.tsx:68`
- `packages/api-client/src/http-client.ts:198` — `undefined as unknown as T`
- `packages/api-client/src/modules/rooms.ts:170, 175, 180`
- `packages/api-client/src/modules/reservations.ts:64`
- `packages/powersync-schema/src/__tests__/schema.test.ts:30`
- `packages/repositories/src/rooms/powersync-rooms.repository.ts:46, 47, 60`

**Étapes** :

1. **Créer des types DTO stricts** dans `packages/api-client/src/types/` :
   - `RoomsListQuery` : `{ page?: number; per_page?: number; status?: RoomStatus; search?: string; ... }`
   - `EstablishmentsListQuery` : `{ page?: number; per_page?: number; brand_id?: UUID; ... }`
   - `EstablishmentCreateInput` : `{ name: string; brand_id: UUID; address: string; ... }`
   - `ReservationsAvailabilityQuery` : `{ check_in_date: ISODate; check_out_date: ISODate; ... }`
   - `ReservationsQuoteRequest` : `{ rate_plan_id?: UUID; room_category_id?: UUID; check_in_date: ISODate; ... }`

2. **Mettre à jour les modules API client** pour utiliser ces types :
   - `packages/api-client/src/modules/rooms.ts:170-180` — typage strict des query params.
   - `packages/api-client/src/modules/reservations.ts:64, 129-137, 158-166, 173-181` — corriger aussi les 3 input drifts C4 (transfer/extend/takeGuarantee) puisque les types sont révisés. **Note** : les drifts eux-mêmes sont corrigés en A3 — ici on fixe juste le typage.
   - `packages/api-client/src/http-client.ts:198` — utiliser `T | undefined` au lieu de `undefined as unknown as T`.

3. **Mettre à jour les repositories HTTP** pour utiliser les types :
   - `packages/repositories/src/rooms/http-rooms.repository.ts:20`
   - `packages/repositories/src/establishments/http-establishments.repository.ts:15, 25`

4. **Corriger les casts dans les features** :
   - `apps/app/src/features/housekeeping/hooks.ts:35` — utiliser le type `args` strict
   - `apps/app/src/features/reservations/presentation/use-reservations.ts:52, 66` — utiliser les types DTO
   - `apps/app/src/features/rooms/presentation/room-categories-list-page.tsx:471` — typer `RoomCategoryEquipment` correctement
   - `apps/app/src/features/platform/tenants/platform-groups-page.tsx:30` — typer le retour de `/platform/groups`
   - `apps/app/src/features/services/presentation/services-page.tsx:258` — utiliser le type `ServiceOrder`
   - `apps/app/src/presentation/primitives/button.tsx:68` — gérer `ref` correctement (React.Ref<HTMLButtonElement | HTMLAnchorElement>)
   - `apps/app/src/presentation/marketing/pricing-section.tsx:228` — utiliser un type union ou un typage indexé strict

5. **Supprimer le legacy `apps/app/components/offline/hooks.ts`** ou migrer ses exports vers `apps/app/src/application/offline/`. Vérifier qu'aucun fichier n'importe depuis `@/components/offline/hooks` :
   ```bash
   grep -rn "components/offline/hooks" apps/app/ 2>/dev/null
   ```

6. **Renforcer le test d'architecture** dans `hotel-erp-web/apps/app/tests/arch/architecture.test.ts` :
   - Ajouter une règle interdisant `as unknown as` (en plus de `as any`).
   - Ajouter une règle vérifiant qu'aucun fichier de `apps/app/src/presentation/` n'importe directement depuis `@hotel-erp/api-client` (doit passer par les hooks des features).

**Critère d'acceptation** :
- ✅ `grep -r "as never\|as unknown as" apps/app/src packages/*/src --include="*.ts" --include="*.tsx" | wc -l` retourne 0 (hors `legacy/`, `node_modules/`, `__tests__/`)
- ✅ `pnpm typecheck` passe
- ✅ `pnpm test` (architecture test) passe au vert
- ✅ `pnpm build` passe sans warning

**Commits** (recommandé : split en 2 pour faciliter la review) :
```
refactor(typescript): remove `as never` casts in repositories

Refs: docs/sprints/001-sprint-a1-stabilisation.md
```
```
refactor(typescript): remove `as unknown as` casts in features and api-client

Refs: docs/sprints/001-sprint-a1-stabilisation.md
```
```
chore(arch): forbid `as unknown as` in architecture tests

Refs: docs/sprints/001-sprint-a1-stabilisation.md
```

---

### A1.6 — Ajouter ESLint + Prettier + husky côté frontend (4 h)

**Finding** : Annoncé par AGENTS.md mais jamais implémenté. L'ADR-0018 (cf. A1.3) documente la décision.

**Fichiers à créer** :
- `hotel-erp-web/apps/app/.eslintrc.json` (ou `eslint.config.mjs` flat config)
- `hotel-erp-web/apps/app/.prettierrc.json`
- `hotel-erp-web/apps/app/.lintstagedrc.json`
- `hotel-erp-web/apps/app/.husky/pre-commit`

**Fichiers à modifier** :
- `hotel-erp-web/apps/app/package.json` — ajouter devDependencies et scripts

**Étapes** :

1. **Installer les dépendances** :
   ```bash
   cd C:\Users\GLC\Desktop\hotel-erp\hotel-erp-web\apps\app
   pnpm add -D eslint@^9 eslint-config-next@^15 \
                @typescript-eslint/parser @typescript-eslint/eslint-plugin \
                eslint-plugin-jsx-a11y eslint-plugin-react eslint-plugin-react-hooks \
                eslint-plugin-import \
                prettier@^3 prettier-plugin-tailwindcss \
                husky@^9 lint-staged@^15
   ```

2. **Créer `apps/app/eslint.config.mjs`** (flat config compatible Next.js 15) :
   ```javascript
   // @ts-check
   import next from "eslint-config-next";
   import tsParser from "@typescript-eslint/parser";
   import tsPlugin from "@typescript-eslint/eslint-plugin";
   import jsxA11y from "eslint-plugin-jsx-a11y";
   import react from "eslint-plugin-react";
   import reactHooks from "eslint-plugin-react-hooks";
   import importPlugin from "eslint-plugin-import";

   export default [
     {
       ignores: [".next/**", "node_modules/**", "**/__tests__/**"],
     },
     {
       files: ["**/*.{ts,tsx}"],
       languageOptions: {
         parser: tsParser,
         parserOptions: {
           ecmaVersion: 2022,
           sourceType: "module",
           ecmaFeatures: { jsx: true },
         },
       },
       plugins: {
         "@typescript-eslint": tsPlugin,
         "jsx-a11y": jsxA11y,
         react,
         "react-hooks": reactHooks,
         import: importPlugin,
       },
       rules: {
         // TypeScript
         "@typescript-eslint/no-explicit-any": "error",
         "@typescript-eslint/no-unused-vars": ["error", { argsIgnorePattern: "^_" }],
         // React
         "react/react-in-jsx-scope": "off",
         "react/prop-types": "off",
         "react-hooks/rules-of-hooks": "error",
         "react-hooks/exhaustive-deps": "warn",
         // A11y
         "jsx-a11y/anchor-is-valid": "error",
         "jsx-a11y/click-events-have-key-events": "warn",
         "jsx-a11y/no-static-element-interactions": "warn",
         // Import
         "import/order": ["warn", { "newlines-between": "always" }],
       },
       settings: {
         react: { version: "detect" },
       },
     },
   ];
   ```

3. **Créer `apps/app/.prettierrc.json`** :
   ```json
   {
     "semi": true,
     "singleQuote": false,
     "printWidth": 100,
     "tabWidth": 2,
     "trailingComma": "all",
     "arrowParens": "always",
     "plugins": ["prettier-plugin-tailwindcss"]
   }
   ```

4. **Créer `apps/app/.lintstagedrc.json`** :
   ```json
   {
     "*.{ts,tsx}": ["eslint --fix", "prettier --write"],
     "*.{json,md,css}": ["prettier --write"]
   }
   ```

5. **Setup husky** :
   ```bash
   cd apps/app
   pnpm dlx husky init
   # Crée .husky/pre-commit
   ```
   Éditer `.husky/pre-commit` :
   ```sh
   #!/usr/bin/env sh
   cd apps/app
   pnpm lint-staged
   ```

6. **Mettre à jour `apps/app/package.json` scripts** :
   ```json
   {
     "scripts": {
       "lint": "eslint . --max-warnings=0",
       "format": "prettier --write \"**/*.{ts,tsx,json,md,css}\"",
       "format:check": "prettier --check \"**/*.{ts,tsx,json,md,css}\"",
       "lint:fix": "eslint . --fix",
       "prepare": "husky"
     }
   }
   ```

7. **Linter le code existant** (séparément, en un commit baseline) :
   ```bash
   cd apps/app
   pnpm lint:fix
   pnpm format
   git add -A
   git commit -m "chore(lint): apply eslint + prettier baseline across apps/app"
   ```

8. **Vérifier que la CI existante utilise bien `pnpm lint`** : éditer `hotel-erp-web/.github/workflows/web-ci.yml` pour ajouter les étapes `pnpm lint` et `pnpm format:check` si manquantes.

9. **Vérifier le pre-commit hook** : faire un commit bidon avec une erreur de format et vérifier que le hook bloque.

**Critère d'acceptation** :
- ✅ `pnpm lint` passe sans erreur ni warning
- ✅ `pnpm format:check` passe
- ✅ `pnpm test` (architecture test) passe
- ✅ Pre-commit hook bloque un fichier mal formé
- ✅ `pnpm build` passe
- ✅ CI `.github/workflows/web-ci.yml` contient les étapes lint + format

**Commits** :
```
chore(tooling): add eslint flat config + prettier + husky + lint-staged

Refs: docs/sprints/001-sprint-a1-stabilisation.md
Refs: ADR-0018
```
```
chore(lint): apply eslint + prettier baseline across apps/app

Refs: docs/sprints/001-sprint-a1-stabilisation.md
```

---

### A1.7 — Mettre à jour la matrice d'intégration (1 h)

**Fichier à modifier** : `docs/modules/integration-matrix.md`

**Étapes** :

1. **Mettre à jour la date d'émission** :
   ```diff
   - > **Émise le** : 2026-07-17 (audit post-Axe 0)
   + > **Émise le** : 2026-07-30 (Sprint A1 — Stabilisation)
   ```

2. **Ajouter une ligne dans le tableau "Décisions architecturales traçables"** :
   ```diff
    | ADR-0029 | Couplage Stock ↔ POS/Minibar/Maintenance — décrémentation au settle, idempotence via `stock_operation_id`, mode dégradé configurable | Sprint 4 |
   + | ADR-0030 | Master Execution Plan — 18 sprints en 5 phases (A→E) pour atteindre production-ready. Cf. `docs/PLAN.md` | 2026-07-30 |
   + | ADR-0031 | Sprint A1 Stabilisation — dette critique fondations (migration lamport dupliquée, dette TS, ESLint/Prettier/husky, 7 ADRs manquants) | 2026-07-30 |
   ```

3. **Mettre à jour les findings fermés** :
   ```diff
    | # | Endpoint manquant | Module | Effort | Bloquant pour |
    | G1 | `POST /maintenance-tickets/{id}/start|resolve|cancel` + `POST /sync/maintenance-tickets` | M16 | 1 j | UI maintenance transitions |
   + | G9 | ~~Migration `lamport_counters` dupliquée~~ ✅ Fermé Sprint A1 | — | — | — |
   + | G10 | ~~`as never` / `as unknown as` casts en code de production~~ ✅ Fermé Sprint A1 | — | — | — |
   + | G11 | ~~ESLint/Prettier/husky non configurés~~ ✅ Fermé Sprint A1 | — | — | — |
   ```

4. **Lier la PR du sprint** dans les commentaires (à compléter après merge) :
   ```diff
   - <!-- Sprint 0 (matrice) | **Cette PR** | ✅ 1 j -->
   + <!-- Sprint 0 (matrice) | PR#XX | ✅ 1 j -->
   + <!-- Sprint A1 (stabilisation) | PR#XX | 🟧 en cours -->
   ```

**Critère d'acceptation** :
- ✅ Matrice datée 2026-07-30
- ✅ Lignes ADR-0030 et ADR-0031 ajoutées
- ✅ 3 findings fermés notés dans G9/G10/G11

**Commit** :
```
docs(matrix): update integration matrix with Sprint A1 stabilisation entries

Refs: docs/sprints/001-sprint-a1-stabilisation.md
Refs: docs/HOTFIX-CHECKLIST.md
```

---

## Quality gates (à passer avant PR)

```bash
# === BACKEND ===
cd C:\Users\GLC\Desktop\hotel-erp\hotel-erp-api
docker compose -f ../docker-compose.api.yml up -d
docker exec hotel-erp-api php artisan migrate:fresh --seed    # ✅ vert (A1.1)
vendor/bin/pint --test                                          # ✅ vert
vendor/bin/phpstan analyse --memory-limit=2G                    # ✅ level 9 vert
php artisan test --parallel                                     # ✅ 0 régression (54+ tests)
docker exec hotel-erp-api php scripts/smoke-test-reservations.php  # ✅ vert

# === FRONTEND ===
cd C:\Users\GLC\Desktop\hotel-erp\hotel-erp-web\apps\app
pnpm install
pnpm lint                                                       # ✅ 0 erreur 0 warning (A1.5 + A1.6)
pnpm typecheck                                                  # ✅ vert
pnpm test                                                       # ✅ architecture tests verts
pnpm build                                                      # ✅ vert

# === DOCS ===
cd C:\Users\GLC\Desktop\hotel-erp
ls docs/decisions/0016*.md docs/decisions/0017*.md docs/decisions/0018*.md \
   docs/decisions/0019*.md docs/decisions/0020*.md docs/decisions/0021*.md \
   docs/decisions/0022*.md                                     # ✅ 7 fichiers
grep -r "as never\|as unknown as" apps/app/src packages/*/src --include="*.ts" --include="*.tsx" \
   | grep -v node_modules | grep -v __tests__                   # ✅ 0 résultat
```

---

## Récapitulatif des commits

5 commits atomiques (recommandés — peuvent être regroupés en 1 PR) :

| # | Type | Scope | Message court |
|---|---|---|---|
| 1 | fix | db | remove duplicate lamport_counters migration |
| 2 | docs | adr | write 7 missing ADRs (0016-0022) |
| 3 | refactor | typescript | remove `as never` casts in repositories |
| 4 | refactor | typescript | remove `as unknown as` casts in features and api-client |
| 5 | chore | arch | forbid `as unknown as` in architecture tests |
| 6 | chore | tooling | add eslint flat config + prettier + husky + lint-staged |
| 7 | chore | lint | apply eslint + prettier baseline across apps/app |
| 8 | docs | matrix | update integration matrix with Sprint A1 entries |

**Note** : A1.2 (`GenerateDailyHousekeepingPlanAction`) est **déféré** — décision utilisateur requise avant la prochaine session.

---

## PR Description (template)

```markdown
## Sprint A1 — Stabilisation (Refs: docs/sprints/001-sprint-a1-stabilisation.md)

### Résumé
Élimine la dette critique identifiée à l'audit du 2026-07-30 :
- Migration `lamport_counters` dupliquée (HOTFIX-CHECKLIST#c6) — FIXED
- 7 ADRs manquants (HOTFIX-CHECKLIST#c8) — FIXED
- Dette TypeScript `as never` / `as unknown as` — FIXED
- Chaîne de qualité frontend (ESLint + Prettier + husky) — INSTALLED
- Matrice d'intégration — UPDATED

### Tâches accomplies
- [x] A1.1 — Fusion migrations lamport_counters
- [x] A1.3 — Écrire 7 ADRs manquants (0016-0022)
- [x] A1.5 — Cleanup dette TypeScript (4 `as never` + 13 `as unknown as`)
- [x] A1.6 — Installer ESLint + Prettier + husky + lint-staged
- [x] A1.7 — Update matrice d'intégration

### Findings fermés
- HOTFIX-CHECKLIST#c6 (migration dupliquée)
- HOTFIX-CHECKLIST#c8 (ADRs manquants)
- HOTFIX-CHECKLIST#c10 partiel (arch tests renforcés)

### Tâches déférées
- ⏸️ A1.2 — `GenerateDailyHousekeepingPlanAction` (`checked_out_at`) : décision utilisateur requise. À traiter en début de prochaine session.

### Quality gates
| Commande | Statut |
|---|---|
| `php artisan migrate:fresh --seed` | ✅ |
| `vendor/bin/pint --test` | ✅ |
| `vendor/bin/phpstan analyse` | ✅ |
| `php artisan test --parallel` | ✅ 55 tests (54 + 1 nouveau) |
| Smoke-test reservations | ✅ |
| `pnpm lint` | ✅ 0 erreur |
| `pnpm typecheck` | ✅ |
| `pnpm test` | ✅ |
| `pnpm build` | ✅ |

### Liens
- ADR-0016, 0017, 0018, 0019, 0020, 0021, 0022
- ADR-0030 (master plan)
- HOTFIX-CHECKLIST.md (3 findings fermés)
```

---

## Post-sprint

Une fois la PR mergée :

1. Mettre à jour `docs/sprints/README.md` : marquer Sprint A1 comme ✅ Done.
2. Mettre à jour `docs/PLAN.md` section 3.4 (sécurité) si A1.6 a touché quelque chose.
3. Demander à l'humain de valider le sprint et de trancher A1.2.
4. Ouvrir Sprint A2 (Sécurité & conformité).