# AGENTS.md

Multi-tenant, offline-first Hotel ERP SaaS. Competes with Oracle Opera PMS, Mews, Cloudbeds, Hotelogix, Protel.
Built for hotels, chains, resorts, residences, apartments, hospitality groups of all sizes.

> **Spec of record**: see `docs/specs/01-functional-volume-1.docx`, `02-functional-volume-2-screens-journeys.docx`, `03-technical-volume-3-architecture.docx`.
> Every architectural and coding decision must be traceable to one of these three documents. If a decision contradicts the spec, the spec wins until the spec is updated.

> **Architecture decisions of record**: see `docs/decisions/0001-...md` through `0007-...md`. Every code change that contradicts an ADR is a bug. Every new architectural choice is a new ADR.

## Tech stack (locked by Volume 3 §4)

| Layer | Technology | Notes |
|---|---|---|
| Backend API | PHP 8.3 + Laravel 12.x | Modular monolith, `app/Domain/...` per bounded context |
| Database | PostgreSQL 16+ | Row-Level Security for multi-tenant isolation |
| Offline sync | PowerSync | Cloud or self-host; sync rules per establishment/terminal |
| Cache / queues / broadcasting | Redis 7+ | Horizon for jobs, Reverb for websockets |
| Realtime | Laravel Reverb 1.x | Online interfaces only (not offline terminals) |
| Frontend | Next.js 15 (App Router) + TypeScript 5 | One app, two route groups: `(backoffice)` and `(terminal)` |
| UI | Tailwind CSS + shadcn/ui | Shared component library in monorepo |
| Object storage | S3-compatible (MinIO dev / S3 or Scaleway prod) | Documents, images, generated PDFs |
| Search | Meilisearch 1.x (Phase 2+) | Guests, reservations |
| PDF | Laravel + Browsershot | Invoices, contracts, police forms |
| Observability | Sentry + Laravel Telescope (dev) | Structured JSON logs with `establishment_id` + `terminal_id` |
| Containerization | Docker / Docker Compose | Dev/prod parity |
| CI/CD | GitHub Actions | Separate pipelines for API and web |

Explicitly **not** in V1: full event sourcing, Temporal, GraphQL, microservices, GDS integrations, public SDK, marketplace.

## Engineering principles (non-negotiable)

- **Clean Architecture / Hexagonal** — domain layer has zero framework dependencies
- **Domain-Driven Design** — code is organized by bounded context (`app/Domain/<Context>/`), not by MVC layer
- **SOLID** — every class has one responsibility, open for extension / closed for modification
- **CQRS** — apply where reads and writes diverge meaningfully (BI, audit logs)
- **Event-Driven** — every important business action emits a domain event (ReservationCreated, GuestCheckedIn, RoomStatusChanged, etc.). Async via Horizon/Redis.
- **API First** — every business capability is exposed as a versioned REST endpoint before its UI is built
- **Offline First** — Reception, POS, Housekeeping, Maintenance, Caisse must work without network. Use PowerSync with idempotent UUID-keyed writes.
- **Security by Design** — RBAC per establishment, Sanctum tokens scoped per user or per terminal, audit log on every sensitive action, RGPD compliance (right to be forgotten, data export, retention)
- **Performance by Design** — cursor pagination for large lists, stateless API for horizontal scaling, read replicas for BI/reporting
- **Testability by Design** — controllers are thin; all business logic lives in single-responsibility `Action` classes that are unit-testable in isolation
- **Observability by Design** — structured logs always include `establishment_id` and `terminal_id` (when applicable)

## Repository layout

This project is a **two-repo** setup (per Volume 3 §15.1):

```
hotel-erp/                       (this repo — meta, agents, docs, infra)
├── AGENTS.md                    (this file)
├── .harness/                    (Mavis team definition)
├── docs/
│   ├── specs/                   (the 3 source spec docs)
│   ├── architecture/            (ADRs, diagrams, schema docs)
│   └── decisions/               (Architecture Decision Records)
├── hotel-erp-api/               (Laravel 12 — separate git repo, sibling)
└── hotel-erp-web/               (Next.js monorepo — pnpm + Turborepo, sibling)
```

The two sibling repos (Laravel API and Next.js web) are independent git repos with their own CI. This meta repo holds the team definition, shared docs, and infra (Docker Compose for the whole stack).

## Setup commands

Local dev (whole stack, from this meta repo):

- Bring up the stack: `docker compose -f hotel-erp-api/docker-compose.yml up -d`
- API health: `curl http://localhost:8000/api/v1/health`
- Web app: open `http://localhost:3000`
- Watch logs: `docker compose logs -f api` / `docker compose logs -f web`

API repo (`hotel-erp-api/`):

- Install deps: `composer install`
- Run dev: `composer dev` (Laravel + queue + Reverb + logs concurrently)
- Migrate: `php artisan migrate --seed`
- Test: `php artisan test` (Pest)
- Lint: `vendor/bin/pint` (PSR-12 auto-format)
- Static analysis: `vendor/bin/phpstan analyse` (Level 9, strict)

Web repo (`hotel-erp-web/`):

- Install deps: `pnpm install`
- Run dev: `pnpm dev`
- Build: `pnpm build`
- Test: `pnpm test` (Vitest for unit, Playwright for E2E)
- Lint: `pnpm lint` (ESLint + Prettier)
- Typecheck: `pnpm typecheck` (strict TypeScript)

## Project layout (Laravel API)

```
app/
├── Domain/                          # bounded contexts (one per business module)
│   ├── Establishment/               # Module 1 — multi-tenant hierarchy
│   │   ├── Models/                  # Group, Brand, Establishment, Department, Terminal
│   │   ├── Actions/                 # CreateEstablishmentAction, etc.
│   │   ├── Events/                  # EstablishmentCreated, TerminalRevoked, ...
│   │   └── Policies/                # EstablishmentPolicy (RBAC)
│   ├── Room/                        # Module 2 — Room Management
│   ├── Identity/                    # Module 4 — Auth, RBAC, Audit
│   ├── Configuration/               # Module 6 — Policies, rate periods, etc.
│   ├── Notification/                # Module 41 — Notification dispatcher
│   ├── Document/                    # Module 39 — Polymorphic storage
│   ├── Integration/                 # Module 5 — Connectors registry
│   ├── Subscription/                # Module 7 — SaaS plans, quotas
│   └── ...                          # more domains added per phase
├── Http/
│   ├── Controllers/Api/V1/          # thin controllers — delegate to Actions
│   ├── Resources/                   # JSON response transformers
│   ├── Requests/                    # FormRequest validation
│   └── Middleware/                  # ScopeToCurrentEstablishment, EnsureTerminalActive, ...
├── Support/
│   └── Sync/                        # /api/v1/sync/{table} idempotent upload endpoints
└── Providers/
```

**Convention**: controllers stay under ~30 lines. They validate (FormRequest), call one Action, return one Resource. All business rules live in `Domain/<Context>/Actions/`. Actions are pure classes — easily unit-tested, no HTTP coupling.

## Project layout (Next.js web)

```
hotel-erp-web/
├── apps/
│   └── app/                         # single Next.js 15 app
│       └── app/
│           ├── (backoffice)/        # online-only (revenue, BI, compta, ...)
│           ├── (terminal)/          # offline-first (reception, restaurant, housekeeping, ...)
│           └── providers/           # PowerSyncProvider, QueryProvider
├── packages/
│   ├── ui/                          # shadcn-based shared components
│   ├── api-client/                  # TS client generated from Laravel OpenAPI
│   ├── powersync-schema/            # shared PowerSync schema definitions
│   └── domain-types/                # shared TS types for domain models
├── pnpm-workspace.yaml
├── turbo.json
└── package.json
```

Two route groups, **one** Next.js app: `(backoffice)` for online-only managers, `(terminal)` for offline-capable field staff. The repository pattern (Volume 3 §10.2) means components consume a single interface — the implementation (Online vs Offline) is chosen once at the route group level.

## Multi-tenant isolation (mandatory)

Every table holding tenant data has:
- `id` **UUID v7** (cf. ADR-0003 — time-ordered, not random) — client-side generation required for offline writes
- `establishment_id` UUID v7, indexed
- `created_at`, `updated_at`, `deleted_at` (soft delete) where appropriate
- For offline-writable tables: `created_offline` (bool), `terminal_id`, `synced_at`
- For tables subject to LWW conflict resolution: `lamport_seq BIGINT NOT NULL DEFAULT 0` (cf. ADR-0004)

Two enforcement layers, derived from the same rule:

1. **App layer**: `BelongsToTenant` Eloquent trait + global scope — automatically filters by current `establishment_id`.
2. **DB layer**: PostgreSQL RLS policy per table — `USING (establishment_id = current_setting('app.current_establishment_id')::uuid)`.

A middleware (`ScopeToCurrentEstablishment`) sets `SET LOCAL app.current_establishment_id` at the start of every authenticated request. PowerSync sync rules read the same identifier from the JWT — one isolation rule, expressed once, honored by both layers.

## Audit log (mandatory, append-only)

`audit_logs` is a partitioned (monthly range) append-only table (cf. ADR-0007):
- Receives one row per sensitive action via `AuditLogObserver` (Eloquent).
- `UPDATE` and `DELETE` are revoked at the DB role level → irreversible once written.
- Retention managed by `Module 41 Notifications` policy (`audit.retention_months`, default 84).
- `occurred_at` is the partition key; never `updated_at` (the audit row never changes).

## Offline-first contract (mandatory for operational modules)

| Module | Mode | Conflict resolution |
|---|---|---|
| Rooms (status) | Read + write local | Last-write-wins + server timestamp authoritative |
| Reservations (reception) | Write local | Server revalidates availability on upload; may reject with rehousing proposal |
| Check-in / Check-out | Full offline | Deferred sync |
| POS Restaurant / Bar | Full offline | Deferred sync |
| Housekeeping | Full offline | Deferred sync |
| Maintenance | Full offline | Deferred sync |
| Caisse (cash drawer) | Full offline | Reconciliation on reconnect |
| Folio (billing) | Full emit | Online consolidation |
| Stocks (consumption) | Degraded | Server recomputes balance on sync |
| CRM / Guest preferences | Read only | Writes online only |
| Accounting | Not available online | Online required |
| Distribution / Channel Manager | Not available online | Online required |
| Business Intelligence | Not available online | Online required |

**Idempotency**: every offline write carries a client-generated UUID. Server uses upsert-on-id — no duplicate creation on retry.

**Money is sacred**: payments always have an `idempotency_key`. Never overwrite; never duplicate.

## Domain events catalogue (initial)

| Event | Trigger | Listeners (typical) |
|---|---|---|
| `EstablishmentCreated` | New establishment activated | Notification, BI, audit |
| `EstablishmentActivated` | Status change to active | Cache invalidation |
| `TerminalRegistered` | New device enrolled | Notification, audit |
| `TerminalRevoked` | Device revoked | Cache invalidation, audit, push to PowerSync |
| `UserAuthenticated` | Login success | Audit |
| `PermissionDenied` | RBAC block | Audit (security signal) |
| `RoomStatusChanged` | Room state change | Housekeeping, reception realtime push |
| `ReservationCreated` | Reservation confirmed | Availability update, notification, BI |
| `CheckInCompleted` | Guest checked in | Housekeeping notify, room status update |
| `CheckOutCompleted` | Guest checked out | Final billing, satisfaction survey, CDP profile update |
| `PaymentReceived` | Payment posted | Accounting, notification, folio update |
| `InvoiceIssued` | Invoice generated | Accounting, city ledger |
| `MaintenanceTicketCreated` | Fault reported | Tech notification, auto-block room if critical |
| `StockLevelLow` | Threshold reached | Purchasing alert |
| `GuestPreferenceUpdated` | Preference changed | CDP, next-stay personalization |
| `PolicyUpdated` | Hotel policy changed | Notification if active rate or reservation is affected |
| `ConfigurationChanged` | Config change | Internal audit, downstream cache invalidation |
| `DocumentArchived` | Document stored | Retention counter |
| `IntegrationConnected` / `IntegrationFailed` | Connector test | Notification, audit |

Every listener that does heavy work (email, recompute, third-party call) is queued via Horizon — never inline in the HTTP request, especially not in offline sync endpoints (which must respond fast to keep the PowerSync queue draining).

## API response format (mandatory, ADR-0005)

Every JSON response from `/api/v1/...` follows exactly one shape:

```json
// Success
{
  "data": { ... },
  "meta": {
    "request_id": "01HXY...ULID",       // always present, also in X-Request-Id header
    "server_time": "2026-07-12T08:42:13.512Z",
    "lamport_seq": 1042                  // only on endpoints with causal writes
  }
}

// Cursor list
{
  "data": [ ... ],
  "meta": { "request_id": "...", "next_cursor": "opaque-base64", "has_more": true }
}

// Error
{
  "data": null,
  "errors": [
    {
      "code": "RESERVATION_UNAVAILABLE",   // stable SCREAMING_SNAKE_CASE, see ErrorCode enum
      "message": "Plus de disponibilité...",
      "field": "check_in_date",             // optional
      "details": { }                        // optional, structured
    }
  ],
  "meta": { "request_id": "..." }
}
```

Error codes live in `app/Http/Errors/ErrorCode.php` (PHP 8.3 backed enum). Adding a new code = adding one enum case + ADR entry.

## Code style

- **PHP**: PSR-12, auto-formatted by Laravel Pint. Strict types declared in every file (`declare(strict_types=1)`). PHPStan level 9.
- **TypeScript**: strict mode (`"strict": true` in `tsconfig.json`). ESLint + Prettier, 2-space indent, single quotes, 100-char width.
- **Conventional Commits**: `feat:` / `fix:` / `chore:` / `refactor:` / `docs:` / `test:`. Auto-generates the changelog.
- **No commented-out code, no dead code, no debug `dd()` / `console.log()` in committed code.**

## Testing instructions

- **Unit (backend)**: Pest. Test every Action in isolation. Target >85% coverage on `app/Domain/`.
- **Feature/API (backend)**: Pest + domain factories. Critical endpoints: reservation, payment, sync upload.
- **Unit (frontend)**: Vitest. Test repository implementations, data transformers, business hooks.
- **E2E**: Playwright. Full user journeys: check-in, POS order, check-out.
  - Specs live in `apps/app/e2e/*.spec.ts` (login, configuration, room-rack).
  - Base fixtures in `apps/app/e2e/fixtures/auth.ts` (`loginAs()` / `logout()`).
  - Run with the docker stack up: `cd apps/app && pnpm test:e2e`.
  - Headed mode for local debugging: `pnpm test:e2e:headed`.
  - Config: `apps/app/playwright.config.ts` (viewport 1440x900, locale fr-FR, trace + screenshot on failure).
- **Offline-specific**: Playwright with browser network offline simulation. Test:
  - No duplication after network retry
  - Sync after a long offline period (hours)
  - Conflict resolution per domain (see offline contract table)
- **Storybook (frontend primitives)**: `apps/app/.storybook/`. Stories live next to each component (`*.stories.tsx`).
  - Run `pnpm storybook` for the dev server on :6006.
  - Build static: `pnpm storybook:build` (output in `apps/app/.storybook-out/`).
  - Each primitive (Button, Card, Input, Badge, EmptyState, ErrorBoundary, ThemeToggle) has variants + a11y checks.
  - Addons enabled: `addon-essentials`, `addon-a11y`, `addon-themes` (light / dark switch).

All tests must pass before merging. CI is the gate.

## PR & commit conventions

- Default branch: `main`. Never push to it directly.
- Feature branches: `feat/<scope>/<short-description>` (e.g., `feat/rooms/status-history`).
- Commit message: conventional commits with a scope (e.g., `feat(rooms): add room_status_history table`).
- PR requires: CI green + code review from a peer in the team.

## Security

- **No secrets in the repo.** `.env` files are in `.gitignore`. Secrets injected at deploy time via the hosting platform's secret store.
- **TLS** on all flows (API, PowerSync, Reverb).
- **Encryption at rest** by the database provider.
- **App-level encryption** for sensitive fields (ID document numbers, bank details) via Laravel encrypted casts.
- **Sanctum tokens** scoped per user (back-office) or per terminal (offline). Terminal tokens are revocable — revocation invalidates the token AND the PowerSync bucket.
- **RGPD**: right-to-be-forgotten job anonymizes a guest record while preserving non-identifying financial aggregates. Data-export job generates a structured export on demand. Auto-purge aligned to legal retention periods.
- **Audit log** is append-only, partitioned monthly, never updated, never deleted. Observer Eloquent pattern on sensitive models captures user, terminal, action, timestamp — including actions taken offline and later synced. (Details: ADR-0007.)
- **Multi-tenant isolation** in depth: `BelongsToTenant` Eloquent trait + PostgreSQL RLS, both derived from `current_establishment_id`. (Details: ADR-0002.)
- **Stable error codes** scoped per API version, never parsed from messages. (Details: ADR-0005.)
- **Logical ordering** across offline writes via per-establishment Lamport clock, monotone, causal. (Details: ADR-0004.)

## Architecture decision log

The following ADRs are the source of truth for non-obvious choices:

| ADR | Title | Status |
|---|---|---|
| [0001](./docs/decisions/0001-tech-stack.md) | Tech stack: Laravel 12 + Next.js 15 + PowerSync | Accepted |
| [0002](./docs/decisions/0002-multi-tenant-isolation.md) | Multi-tenant isolation: BelongsToTenant + PostgreSQL RLS | Accepted |
| [0003](./docs/decisions/0003-uuid-v7.md) | UUID v7 for all technical keys | Accepted |
| [0004](./docs/decisions/0004-lamport-clock.md) | Per-establishment Lamport clock for LWW conflict resolution | Accepted |
| [0005](./docs/decisions/0005-api-response-format.md) | Unified API response format + stable error code catalogue | Accepted |
| [0006](./docs/decisions/0006-notification-dispatcher.md) | NotificationDispatcher with dependency inversion on templates | Accepted |
| [0007](./docs/decisions/0007-audit-logs-append-only.md) | Soft-delete + audit_logs append-only (monthly partitioned) | Accepted |

New architectural decision? Stop, write the ADR (Michael Nygard template), then code.

## Phased delivery (from Volume 3 §16)

| Phase | Duration | Focus |
|---|---|---|
| **Phase 0** | 2-3 wks | Repos, CI/CD, 7 foundational modules, Rooms — **we are here** |
| Phase 1 | 3-4 wks | Offline PoC — POS Restaurant/Bar end-to-end (validates PowerSync architecture before broad rollout) |
| Phase 2 | 4-6 wks | Core business online — Reservations, Tarification, Distribution, Folio, CRM/CDP |
| Phase 3 | 3-4 wks | Offline extension — Check-in/out, Caisse, Housekeeping, Maintenance |
| Phase 4 | 2-3 wks | Stocks, Purchasing, Accounting |
| Phase 5 | 3-4 wks | Distribution & commercial — full channel manager, Booking Engine, Sales CRM |
| Phase 6 | 3-4 wks | Intelligence & pilotage — BI, Marketing Automation, CDP, AI V1 |
| Phase 7 | 2-3 wks | Hardening — load tests, security audit, deep offline tests, docs, pilot training |

Each phase ends with a demonstrable deliverable on a staging environment, with its full automated test suite green.

## Growing the project

- **Add a new module**: load the `mavis-team` skill, decide if a new bounded context is needed. New module skeleton: `app/Domain/<Context>/{Models,Actions,Events,Policies}/`. Always include its tests.
- **Add a team member**: load the `create-agent` skill with `target=project`.
- **Architecture decision**: write an ADR in `docs/decisions/0001-<short-title>.md` (Michael Nygard format).
