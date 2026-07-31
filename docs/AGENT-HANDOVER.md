# AGENT-HANDOVER — Guide d'onboarding pour tout agent接手ant le projet

> **Pour** : tout agent (humain ou IA) qui rejoint le projet Hotel ERP pour la première fois
> **Objectif** : comprendre l'état du projet et savoir par où commencer en moins de 30 minutes
> **Auteur** : Tech Lead
> **Date** : 2026-07-30

---

## 1. TL;DR (30 secondes)

Tu travailles sur un **PMS (Property Management System) SaaS multi-tenant offline-first** pour hôtels. Architecture : Laravel 12 + Next.js 15 + PowerSync + PostgreSQL RLS. **Tout est sur Docker**. Le projet a 62 % de couverture fonctionnelle et un plan d'exécution de 18 sprints pour atteindre production-ready.

**Commence par lire** dans cet ordre :
1. `docs/AGENT-HANDOVER.md` (ce fichier, ~15 min)
2. `docs/PLAN.md` (master plan, ~30 min)
3. `docs/HOTFIX-CHECKLIST.md` (bugs critiques, ~10 min)
4. `docs/sprints/README.md` (index des sprints, ~10 min)
5. **Le fichier du sprint en cours** : `docs/sprints/00X-...md`

---

## 2. Stack technique

| Layer | Tech | Version | Notes |
|---|---|---|---|
| Backend API | PHP | 8.3 | Strict types partout (`declare(strict_types=1)`) |
| Backend framework | Laravel | 12.x | Pattern : Actions, Events, Policies, Models par bounded context |
| Database | PostgreSQL | 16+ | Row-Level Security pour multi-tenant |
| Cache / Queues / Broadcasting | Redis | 7+ | Horizon pour jobs, Reverb pour websockets |
| Offline sync | PowerSync | 1.x | SQLite ↔ Postgres logical replication |
| Frontend | Next.js | 15+ | App Router + Server Components |
| Frontend language | TypeScript | 5+ | `strict: true`, jamais `any` |
| UI | Tailwind + shadcn | 3.4+ | Primitives maison dans `apps/app/src/presentation/primitives/` |
| State | TanStack Query | 5+ | Hooks dans `apps/app/src/features/<module>/hooks.ts` |
| Forms | react-hook-form + Zod | 7+ / 3+ | Validation systématique |
| Object storage | S3 (MinIO dev) | — | PDFs, photos |
| PDF | Laravel + Browsershot | — | Pas encore installé (sprint B3) |
| Containerization | Docker / Compose | — | Tout est Docker |
| CI/CD | GitHub Actions | — | 2 pipelines (api + web) |

---

## 3. Layout des repositories

```
hotel-erp/                          # meta-repo (ce repo)
├── AGENTS.md                       # règles d'ingénierie non-négociables
├── docs/
│   ├── PLAN.md                     # master plan (LIRE EN PREMIER)
│   ├── AGENT-HANDOVER.md           # ce fichier
│   ├── HOTFIX-CHECKLIST.md         # 10 bugs critiques
│   ├── specs/                      # 3 specs Vol.1/2/3 (.docx)
│   ├── architecture/               # diagrammes
│   ├── decisions/                  # 29 ADRs (001-0029) + ADR-0030 master plan
│   ├── modules/                    # docs par module CDC + integration-matrix.md
│   └── sprints/                    # README.md + 00X-...md (un fichier par sprint)
├── hotel-erp-api/                  # Laravel 12 (sibling repo, git submodule ou git séparé)
├── hotel-erp-web/                  # Next.js 15 monorepo (sibling)
├── docker-compose.yml              # marker (vide)
├── docker-compose.api.yml          # backend stack : postgres, redis, powersync, minio, mailhog, api
├── docker-compose.web.yml          # frontend stack : web (Next.js dev)
└── .harness/                       # Mavis team definition (5 reins : backend, frontend, db, devops, qa, tech-writer)
```

---

## 4. Commandes essentielles (copier-coller)

### 4.1 Démarrer le stack

```bash
# Tout le backend (postgres, redis, powersync, minio, mailhog, api)
cd C:\Users\GLC\Desktop\hotel-erp
docker compose -f hotel-erp-api/docker-compose.yml up -d

# OU si on utilise docker-compose.api.yml à la racine
docker compose -f docker-compose.api.yml up -d

# Le frontend Next.js
docker compose -f docker-compose.web.yml up -d

# Vérifier l'état
docker ps
```

### 4.2 Vérifier la santé

```bash
# API health
curl http://localhost:8000/api/v1/health
# Attendu : {"data":{"status":"ok","service":"hotel-erp-api"},"meta":{"request_id":"..."}}

# Web home
curl http://localhost:3000
```

### 4.3 Tests

```bash
# Backend (dans hotel-erp-api/)
composer install
php artisan migrate:fresh --seed          # reset DB + seed démo
vendor/bin/pint --test                     # formatage PSR-12
vendor/bin/phpstan analyse --memory-limit=2G   # static analysis level 9
php artisan test --parallel                # 54 tests Pest

# Frontend (dans hotel-erp-web/)
pnpm install
pnpm lint                                   # ESLint
pnpm typecheck                              # tsc --noEmit
pnpm test                                   # Vitest (2 fichiers pour l'instant)
pnpm build                                  # Next.js production build

# Smoke-test end-to-end (réservation lifecycle)
docker exec hotel-erp-api php scripts/smoke-test-reservations.php
```

### 4.4 Base de données

```bash
# Se connecter à Postgres
docker exec -it hotel-erp-postgres psql -U hotel_erp -d hotel_erp

# Voir les migrations
docker exec hotel-erp-api php artisan migrate:status

# Reset complet
docker exec hotel-erp-api php artisan migrate:fresh --seed
```

---

## 5. Architecture backend — pattern obligatoire

### 5.1 Structure d'un bounded context

```
hotel-erp-api/app/Domain/<ContextName>/
├── Models/                       # Eloquent models (1 par table métier)
│   └── Reservation.php
├── Actions/                      # Single-responsibility business logic (FINAL class)
│   ├── CreateReservationAction.php
│   └── Inputs/
│       └── CreateReservationInput.php    # readonly DTO
├── Events/                       # Domain events (immutable, Past tense naming)
│   └── ReservationCreated.php
├── Exceptions/                   # Exceptions métier mappées à ErrorCode enum
│   └── ReservationUnavailableException.php
└── Policies/                     # Authorization (ReservationPolicy.php)
```

### 5.2 Action — exemple canonique

```php
<?php
declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Actions\Inputs\CreateReservationInput;
use App\Domain\Reservation\Events\ReservationCreated;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Support\Lamport\LamportClock;
use App\Domain\Support\BaseAction;

final class CreateReservationAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(CreateReservationInput $input): Reservation
    {
        return $this->transaction(function () use ($input): Reservation {
            // Idempotency check
            if ($input->idempotency_key !== null) {
                $existing = Reservation::query()
                    ->where('idempotency_key', $input->idempotency_key)
                    ->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            // Tenancy resolution
            $establishmentId = app(\App\Support\Tenancy\Contracts\TenancyContext::class)
                ->currentEstablishmentId();

            // Business invariants
            if ($establishmentId === null) {
                throw new \DomainException('Cannot create a reservation without an active TenancyContext.');
            }

            $nights = max(1, (int) $input->check_in_date->diffInDays($input->check_out_date));
            $lamportSeq = $this->lamportClock->next($establishmentId, 'reservations');

            $reservation = Reservation::create([/* ...fields... */]);
            ReservationLine::create([/* ... */]);

            // Event dispatch
            $this->emit(new ReservationCreated(reservation: $reservation->fresh('lines'), actorId: (string) $input->created_by_user_id));

            return $reservation->fresh('lines');
        });
    }
}
```

### 5.3 Controller — thin (≤ 30 lignes)

```php
<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reservation\Actions\CreateReservationAction;
use App\Domain\Reservation\Actions\Inputs\CreateReservationInput;
use App\Http\Requests\Api\V1\Reservation\CreateReservationRequest;
use App\Http\Resources\Reservation\ReservationResource;
use Illuminate\Http\JsonResponse;

final class ReservationController extends Controller
{
    public function store(CreateReservationRequest $request, CreateReservationAction $action): JsonResponse
    {
        $input = CreateReservationInput::fromArray($request->validated());
        $reservation = $action->execute($input);
        return ReservationResource::make($reservation)->response();
    }
}
```

### 5.4 Conventions à respecter IMPÉRATIVEMENT

- **Strict types** : `declare(strict_types=1);` en première ligne de chaque `.php`.
- **Final class** : tous les Action, Controller, Resource, Event, Exception sont `final`.
- **Pas de `DB::` dans les controllers** : toute la logique DB passe par Eloquent + Actions.
- **Pas de `$request->all()`** : utiliser `$request->validated()` uniquement.
- **Resource pour toute réponse JSON** : pas de `return $model` direct.
- **Form Request pour toute validation** : pas de `Validator::make()` inline.
- **Events immutables** : `public function __construct(public readonly Type $field) {}`.
- **Naming** : `ReservationCreated` (past tense), `CreateReservationAction` (verb+subject), `CreateReservationInput` (DTO).
- **Multi-tenant** : `BelongsToTenant` trait sur tous les modèles avec `establishment_id`. Global scope automatique. RLS en profondeur.
- **Idempotence** : toute opération écrivant une ressource critique (payment, reservation, etc.) DOIT accepter `idempotency_key`.
- **Lamport** : toute table offline-writable DOIT avoir `lamport_seq BIGINT NOT NULL DEFAULT 0`.
- **UUID v7** : toutes les PK sont UUID v7 (time-ordered).
- **Money** : `bcadd`/`bcmul`, JAMAIS d'opérations flottantes.
- **Transactions** : toute opération multi-table DOIT être dans `DB::transaction(...)`.
- **Pas de magie** : pas de magic numbers, pas de string constants éparpillés (utiliser des enums).

---

## 6. Architecture frontend — pattern feature-first

### 6.1 Structure d'une feature

```
hotel-erp-web/apps/app/src/features/<feature>/
├── domain/                       # types métier, enums, state machines
│   └── maintenance.ts            # ex: MaintenanceTicketStatus labels, SLA hours
├── application/                  # use cases métier (à créer post-A1)
│   └── use-maintenance-plan.ts
└── presentation/                 # composants + hooks
    ├── use-maintenance-list.ts   # TanStack Query hook (READ)
    ├── use-maintenance-mutations.ts  # TanStack Query mutation hooks (WRITE)
    ├── maintenance-list-page.tsx # page principale
    ├── open-ticket-dialog.tsx
    └── ticket-detail-sheet.tsx
```

⚠️ **État actuel** : seule `maintenance` respecte ce pattern. Les autres features mettent tout en flat ou dans `presentation/`. **Sprint A1+ doit tendre vers ce pattern** mais ne pas tout refactorer en une fois.

### 6.2 Hook TanStack Query — exemple canonique

```typescript
// apps/app/src/features/reservations/presentation/use-reservations.ts
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { queryKeys } from "@hotel-erp/query";
import type { Reservation, ReservationListArgs } from "@hotel-erp/domain-types";

export function useReservationList(args: ReservationListArgs) {
  return useQuery({
    queryKey: queryKeys.reservations.list(args),
    queryFn: async () => {
      const client = createApiClient({ session: getSession() });
      return client.reservations.list(args);
    },
    staleTime: 30_000,
  });
}

export function useCreateReservation() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: async (input: CreateReservationInput) => {
      const client = createApiClient({ session: getSession() });
      return client.reservations.create(input);
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: queryKeys.reservations.all });
    },
  });
}
```

### 6.3 Conventions frontend à respecter

- **TypeScript strict** : `tsconfig.base.json` a `"strict": true`. JAMAIS `any`.
- **Pas de `as any` / `as unknown as`** : utiliser des types DTO stricts (architecture test interdit `as any`).
- **Pas de `console.log`** dans le code committé.
- **Pas de TODO / FIXME** dans le code committé.
- **Pas de magic numbers / strings** : utiliser des enums ou constantes nommées.
- **Toutes les chaînes visibles** doivent être extraites dans `messages/<locale>.json` (post D1).
- **Dates** : utiliser `Intl.DateTimeFormat` ou `@hotel-erp/utils/format` — JAMAIS `new Date().toLocaleString()` ad-hoc.
- **Money** : utiliser `Intl.NumberFormat(currency, { style: "currency" })`.
- **Server Components par défaut** ; `'use client'` UNIQUEMENT pour les hooks/events/browser APIs.
- **PowerSync** : utiliser le repository pattern (`@hotel-erp/repositories`), jamais d'accès direct à la DB SQLite.

---

## 7. État de l'environnement

### 7.1 Docker (à vérifier au début de chaque session)

```bash
docker ps                       # tous les services doivent être "Up"
docker compose -f docker-compose.api.yml logs api --tail 50   # derniers logs
docker compose -f docker-compose.api.yml ps                    # état détaillé
```

Si un service ne démarre pas :
```bash
docker compose -f docker-compose.api.yml down -v   # reset complet (⚠️ perte de données)
docker compose -f docker-compose.api.yml up -d     # redémarrer
docker exec hotel-erp-api php artisan migrate:fresh --seed
```

### 7.2 Base de données

- **Type** : PostgreSQL 16
- **Hôte** : `localhost:5432` (depuis host) ou `infra-postgres:5432` (depuis Docker)
- **User** : `hotel_erp`
- **Password** : `hotel_erp_dev` (dev only)
- **Database** : `hotel_erp`
- **RLS activé** : oui (47 tables avec `ENABLE`, 35 avec `FORCE`)

### 7.3 Redis

- **Hôte** : `localhost:6379` (host) ou `infra-redis:6379` (Docker)
- **Usage** : cache, queues Horizon, broadcasting Reverb, Lamport counters

### 7.4 PowerSync

- **URL** : `http://localhost:8080` (host) ou `http://infra-powersync:8080` (Docker)
- **Backend** : MongoDB (`localhost:27017`)
- **Bucket DB** : `hotel-erp-powersync`
- **Sync rules** : `docs/architecture/powersync-sync-rules.yml`

### 7.5 MinIO (S3-compatible)

- **API** : `http://localhost:9000`
- **Console** : `http://localhost:9001` (user: `minio`, password: `minio123`)
- **Buckets** : `documents`, `photos`, `invoices`

### 7.6 MailHog (dev SMTP)

- **SMTP** : `localhost:1025`
- **Web UI** : `http://localhost:8025`

---

## 8. Tests

### 8.1 Backend (Pest)

```bash
cd hotel-erp-api
php artisan test --parallel                    # tous les tests
php artisan test --filter=ReservationApiTest   # test spécifique
php artisan test --testsuite=Feature           # seulement Feature
php artisan test --testsuite=Unit              # seulement Unit
php artisan test --coverage --min=80           # avec coverage (post A4)
```

**Conventions** : Arrange-Act-Assert, factories (`database/factories/`), Pest (`it(...)`, `test(...)`, `expect(...)`).

### 8.2 Frontend (Vitest)

```bash
cd hotel-erp-web
pnpm test                                       # tous (arch only pour l'instant)
pnpm test --config vitest.unit.config.ts       # tests unitaires (post A4)
pnpm test:cov                                   # avec coverage (post A4)
pnpm test:e2e                                   # Playwright (post A4)
```

### 8.3 Architecture tests

**Backend** : `tests/Architecture/` (Pest Arch) — à créer en A4. Interdira :
- `DB::` dans les controllers
- `$request->all()` 
- `final` manquant sur les Actions
- `declare(strict_types=1)` manquant

**Frontend** : `tests/arch/architecture.test.ts` (existe déjà, 88 lignes, 3 règles). Interdit :
- `as any`
- `Math.random()` (utiliser `crypto.randomUUID()`)
- imports directs depuis `@hotel-erp/api-client` dans `apps/app/src/presentation/`

---

## 9. Debugging

### 9.1 Logs

```bash
# Laravel logs (live)
docker exec hotel-erp-api tail -f storage/logs/laravel.log

# Logs structurés JSON (avec establishment_id, terminal_id)
grep '"establishment_id"' storage/logs/*.json | tail -20
```

### 9.2 Telescope (dev)

`http://localhost:8000/telescope` — debugging visuel des requêtes, jobs, events, queries.

### 9.3 PowerSync

```bash
docker logs hotel-erp-powersync --tail 50
docker exec -it hotel-erp-mongo mongosh powersync --eval "db.bucket.find().limit(5)"
```

### 9.4 Frontend debugging

- React DevTools (extension navigateur)
- TanStack Query DevTools (`@tanstack/react-query-devtools`)
- Network tab (regarder `/api/v1/*` et `/sync/*`)
- localStorage : `hotel-erp:v1` (session chiffrée AES-GCM)

---

## 10. Définition de Done (DoD)

Une tâche est **Done** quand :

| Critère | Vérification |
|---|---|
| Code écrit | `git diff` montre les changements attendus |
| Tests existants verts | `php artisan test` ou `pnpm test` 0 régression |
| Nouveaux tests ajoutés | si logique métier : Pest test pour backend, Vitest pour hooks frontend |
| Lint vert | `vendor/bin/pint --test` + `pnpm lint` |
| TypeScript vert | `pnpm typecheck` |
| Static analysis vert | `vendor/bin/phpstan analyse` (level 9) |
| Smoke test vert (backend) | `docker exec hotel-erp-api php scripts/smoke-test-reservations.php` |
| Doc à jour | Si nouveau module/endpoint/ADR : `docs/PLAN.md` + matrice d'intégration + ADR si architectural |
| Commit conventional | `feat(scope): description (Refs: docs/sprints/00X.md)` |
| PR ouverte | avec quality gates passants + 1 reviewer |

---

## 11. Quand tu es bloqué

| Type de blocage | Action |
|---|---|
| Bug inconnu | `docs/HOTFIX-CHECKLIST.md` (peut-être déjà documenté) |
| Question architecture | Cherche dans `docs/decisions/` (29 ADRs), puis dans `docs/specs/03-...docx` |
| Question métier hôtelier | Demande à l'humain (Tech Lead joue aussi le rôle de Directeur d'hôtel) |
| Question sur un module CDC | `docs/specs/02-functional-volume-2-screens-journeys.docx` |
| Question sur un test qui fail | Lis le test, lis le code qu'il teste, reproduis manuellement |
| Question Docker / infra | `docker compose logs <service>`, puis `docker compose -f docker-compose.api.yml down -v && up -d` |
| Question sur le sprint en cours | `docs/sprints/00X-...md` (le fichier du sprint) |

---

## 12. Glossaire métier hôtelier (pour agents non-hôteliers)

| Terme | Définition |
|---|---|
| **ADR** (Allowance/Discount/Restriction) | Politique hôtelière (annulation, no-show, children, pets, etc.) |
| **Allotment** | Quota de chambres réservé pour un canal (OTA, agence, groupe) |
| **Check-in** | Arrivée du client, attribution de la chambre, ouverture du folio |
| **Check-out** | Départ du client, fermeture du folio, facturation, encaissement |
| **City Ledger** | Compte facturation entreprise (les paiements arrivent plus tard) |
| **Folio** | Compte client — toutes les charges (chambre, room service, minibar, etc.) et paiements |
| **Housekeeping** | Service d'étage — nettoyage, inspection, préparation des chambres |
| **Main courante** | Journal de bord réception (événements de la journée) |
| **No-show** | Client avec réservation qui ne se présente pas |
| **OTA** (Online Travel Agency) | Booking.com, Expedia, etc. |
| **PMS** (Property Management System) | Logiciel de gestion hôtelière = ce produit |
| **PMR** (Personne à Mobilité Réduite) | Chambre adaptée |
| **POS** (Point of Sale) | Caisse restaurant/bar |
| **Rate Plan** | Plan tarifaire (BAR = Best Available Rate, corporate, promo, etc.) |
| **Rack** | Planning visuel des chambres (occupées/libres par jour) |
| **Revenue Manager** | Personne qui optimise les prix et l'occupation |
| **Shift** | Rotation de personnel (matin/soir/nuit) |
| **Walk-in** | Client sans réservation qui arrive à l'hôtel |
| **Yield Management** | Optimisation dynamique des prix selon la demande |

---

## 13. Contacts / Escalade

- **Tech Lead** : Lead Software Engineer (le décideur final sur les choix techniques)
- **Lead dev backend** : `hotel-erp-api/` specialist
- **Lead dev frontend** : `hotel-erp-web/` specialist
- **Lead QA** : tests, qualité, automation
- **Lead DevOps** : Docker, CI, infra

---

**Bonne session !** Si quelque chose n'est pas clair, documente-le (le plan est vivant) et demande.