# Tests E2E (Playwright) — Hôtel ERP

Suite de tests de bout en bout (UI) pour les quatre portails :
**Plateforme**, **Groupe**, **Établissement (back-office)**, **Terminal**.

Posée dans le cadre de l'écart **F13** (cf.
[`docs/05-execution/audit-portal-access-frontend-2026-08-21.md` §7.13](../../../docs/05-execution/audit-portal-access-frontend-2026-08-21.md#713--écart-f13--pas-de-tests-ui-end-to-end-sur-les-4-portails)).

## Périmètre couvert

| Fichier | Prouve |
|---|---|
| `portals/platform.spec.ts` | Login super-admin → `/platform/dashboard` → nav latérale → logout |
| `portals/group.spec.ts` | Login multi-sites → `/group/dashboard` → nav groupe → logout |
| `portals/backoffice.spec.ts` | Login établissement → `/dashboard` → nav principale → logout |
| `portals/terminal.spec.ts` | Login réceptionniste → `/reception` → status bar kiosque → sortie |
| `portals/isolation.spec.ts` | Gardes middleware entre portails (cross-portail refusé) |

Chaque test est **idempotent** : nouveau contexte navigateur, cookies
et `localStorage` vierges à chaque `test()`. Aucune fuite d'état entre
tests.

## Prérequis

- Le serveur web tourne sur `http://localhost:3100` (par défaut). En
  local, c'est le conteneur `hotel-erp-local-web` démarré par
  `make local-up`.
- L'API backend tourne sur `http://localhost:8000` (même conteneur
  Compose, port séparé).
- Les seeders ont été joués au moins une fois
  (`make artisan CMD="db:seed" ENV=local`).

> Si l'un de ces prérequis manque, la suite sort en erreur au démarrage
> (timeout `webServer`). Le mode `reuseExistingServer: true` permet
> d'utiliser le conteneur déjà démarré sans relancer `npm run dev`.

## Lancer les tests

À la racine du monorepo (`hotel-erp-web/`) :

```bash
# Tous les tests, Chromium headless
npm run test:e2e

# Mode interactif (Playwright UI)
npm run test:e2e:ui

# Mode headed (fenêtre visible)
npm run test:e2e:headed

# Un seul fichier
npx playwright test tests/e2e/portals/isolation.spec.ts

# Cibler un test par son titre
npx playwright test -g "Plateforme"

# Avec un autre port (ex. CI custom)
E2E_BASE_URL=http://localhost:3001 npm run test:e2e
```

## Comptes de test

Tous les comptes sont synchronisés avec `hotel-erp-api/database/seeders/`.

| Compte | Mot de passe | Atterrit sur | Couverture |
|---|---|---|---|
| `admin@hotel-erp.local` | `Demo1234!` | `/platform/dashboard` | Portail Plateforme |
| `owner@hotel-erp.local` | `Demo1234!` | `/dashboard` | Portails Établissement + Groupe (multi-sites) |
| `reception@hotel-erp.local` | `Demo1234!` | `/dashboard` | Portail Terminal (rôle `receptionist`) |

La source de vérité est
[`fixtures/data.fixture.ts`](./fixtures/data.fixture.ts) — la modifier
ici en cas d'évolution des comptes, pas dans chaque `spec.ts`.

## Architecture

```
tests/e2e/
├── README.md                       # ce fichier
├── fixtures/
│   ├── auth.fixture.ts             # Playwright fixture : login par type de compte
│   └── data.fixture.ts             # comptes de démo (synchronisés avec IdentitySeeder)
├── helpers/
│   └── portal-helpers.ts           # sélecteurs stables (sign-out, sidebar, garde d'auth)
└── portals/
    ├── platform.spec.ts
    ├── group.spec.ts
    ├── backoffice.spec.ts
    ├── terminal.spec.ts
    └── isolation.spec.ts
```

### Pourquoi des fixtures ?

Le login est un effet de bord (cookies, `localStorage`, cookie de
routage signé). Le ranger dans une fixture Playwright (`test.extend`)
garantit trois choses :

1. **Chaque test démarre authentifié** — pas de boilerplate `await login(...)` répété 4 fois.
2. **Une seule source pour la mécanique de login** — si elle casse (régression d'API ou de middleware), on corrige à un endroit.
3. **Isolation totale entre tests** — chaque fixture ouvre un `BrowserContext` neuf.

### Pourquoi des `aria-label` partout ?

Les sélecteurs CSS sur les classes Tailwind (`bg-rail`, `flex w-64`…)
cassent à chaque refactor. Les `aria-label` sont contractuels : ils
ne bougent pas quand on redesigne la barre latérale. Cf.
`src/presentation/layouts/{platform,group}/platform,group-sidebar.tsx`
pour les rôles ARIA effectivement posés.

### Pourquoi un second `playwright.config.ts` ?

Le projet porte déjà `apps/app/playwright.config.ts` (héritage Sprint
A4.4) qui couvre les smoke tests login + cross-tenant + offline
terminal. Le présent fichier au niveau racine (`./playwright.config.ts`)
porte les tests F13 (4 portails + isolation), organisés au niveau
monorepo (`tests/e2e/`) à côté de `tests/arch/` (vitest arch). Ce
sont **deux périmètres distincts**, pas une dette technique — les
deux configs coexistent par conception.

## Ajouter un nouveau test

1. Choisir le bon fichier dans `portals/`. Si le flow traverse
   plusieurs portails (ex. établissement → groupe), créer un
   `portals/<nom>.spec.ts` à part et documenter le scénario dans le
   titre.
2. Utiliser les helpers `sidebar(page, "Navigation …")` et
   `navLink(page, /label/i)` plutôt que des sélecteurs CSS bruts.
3. Si un nouveau compte est nécessaire, l'ajouter dans
   `database/seeders/` *et* dans `fixtures/data.fixture.ts` (les deux
   restent synchronisés manuellement tant qu'un ADR n'automatise
   pas la génération — voir backlog chantier 0).
4. Lancer `npm run test:e2e:ui` en local pour itérer rapidement.

## Limites connues

- **PowerSync offline** : `terminal.spec.ts` ne couvre pas le mode
  hors-ligne du kiosque (cache local, file de remontée). Cette
  couverture reste due — voir `tests/Feature/MultiTenant/CloisonnementOfflineTest.php`
  côté backend et le chantier 5 (circuit de remontée) côté frontend.
- **Écrans complexes** : la suite se limite au flow « login → nav →
  action → logout ». Les parcours métier (check-in, facturation,
  fusion de folio…) sont couverts par les `PortalJourneyTest` Pest
  côté backend — voir
  [`tests/Feature/{Platform,Group,Establishment,Terminal}/PortalJourneyTest.php`](../../../hotel-erp-api/tests/Feature/).
- **CI** : la config `webServer.command` est câblée mais le job
  GitLab correspondant est attendu au Chantier 22 (gates CI/CD).

## Voir aussi

- `docs/05-execution/audit-portal-access-frontend-2026-08-21.md` §7.13 (écart F13)
- `docs/05-execution/audit-portal-access-frontend-2026-08-21.md` §8 (état de conformité par portail)
- `apps/app/middleware.ts` (gardes de cloisonnement)
- `apps/app/e2e/` (smoke tests Sprint A4.4 — héritage)