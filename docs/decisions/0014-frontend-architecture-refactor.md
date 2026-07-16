# ADR-0014 — Frontend Architecture Refactor (post Phase 0 audit)

- **Status**: Accepted
- **Date**: 2026-07-16
- **Deciders**: Tech Lead

## Context

The frontend monorepo (`hotel-erp-web`) has been bootstrapped across Phases 0-1 of the project roadmap. A full architecture audit was performed on 2026-07-16 against the spec of record (`docs/specs/01..03`), the seven foundational ADRs (`docs/decisions/0001..0007`), and the `AGENTS.md` engineering principles.

The audit identified the following systemic issues:

1. **Two parallel UI libraries** — `packages/ui/` (4 files) and `apps/app/components/ui/` (30 files) coexist. The shared package is a hollow shell.
2. **Repository pattern bypassed** — `lib/repositories/` defines 4 contracts and 4 HTTP implementations that no hook ever calls. The 27 hook files call `getApiClient()` directly (~100 call sites), defeating the entire data-access abstraction.
3. **Five coexisting offline implementations** — `hooks/use-offline-{init,status}.ts`, `components/offline/hooks.ts` (540 lines), `components/offline/index.ts` re-exports from **`@/hooks/use-offline-cache`** and **`@/hooks/use-offline-mutation`** (files that don't exist), `packages/ui/OfflineIndicator.tsx`. Production-breaking broken imports in `checkin-form.tsx`.
4. **Custom DOM events as pub/sub** — 13 call sites use `window.dispatchEvent("hotel-erp:*")` for cross-component state. No types, no compile-time help.
5. **`window.__hotelErpPowerSync` global** — used to bridge React context across trees. Memory + cross-tab leak risk.
6. **Business logic in UI** — STATUS_TINTS, status filter lists, URL strings, validation schemas, form state, persistence keys all live in pages.
7. **Type-safety erosion** — `as Promise<{ data: X; meta: unknown }>` (7 sites), `as never` (5 sites), `meta: unknown` discards ADR-0005 invariants.
8. **God pages** — `reception/page.tsx` (638 lines), `login/page.tsx` (287 lines), `establishment-form.tsx` (395 lines).
9. **PowerSync `HttpBackend.uploadData()` is a no-op** — acknowledged in comments, but consumers cannot tell whether writes are queued.
10. **Token + PII in plaintext localStorage** — `auth.token`, `auth.user`, `auth.establishment_id` read/written via four separate helpers in `lib/api-client.ts`.
11. **No CSP, no nonce** — `dangerouslySetInnerHTML` theme script in `layout.tsx` line 38; middleware only handles i18n.

These issues block the very goals stated in `AGENTS.md`:
- Offline-First (operational modules currently use a localStorage shim alongside the real PowerSync pipeline)
- Clean Architecture / Hexagonal (business logic depends on React)
- API First + Repository pattern (defined, never used)
- Multi-tenant isolation defence-in-depth (no tenant scoping in hooks, no header validation)

## Decision

We adopt the architecture described in `docs/architecture/0008-frontend-refactor.md`. The headline rules are:

### Layered monorepo

```
domain-types (pure TS)
   ↓
api-client (pure TS, no React)
   ↓
repositories (Http + PowerSync impls, no React)
   ↓
offline (PowerSync engine, no React)
   ↓
state | auth | query | config | utils (Zustand stores + helpers, framework-agnostic where possible)
   ↓
apps/app/src/presentation (UI primitives, boundaries, layouts)
apps/app/src/application (providers, auth flow, network monitor)
apps/app/src/features/<x>/{domain,application,presentation} (bounded contexts)
apps/app/src/app (App Router)
```

### Hard rules (enforced via `eslint-plugin-boundaries` + `dependency-cruiser` in CI)

1. **`features/<x>/domain/*`** may import only from `@hotel-erp/domain-types`. No React, no Next, no fetch, no PowerSync.
2. **`features/<x>/application/*`** may import from `domain` + `data` (`api-client`, `repositories`, `offline`) + `app` (`auth`, `state`, `query`).
3. **`features/<x>/presentation/*`** may import from all lower layers + cross-feature `presentation` (for shared primitives only).
4. **`features/<x>/*`** MUST NOT import from another feature directly.
5. **`packages/offline`** may import from `@hotel-erp/domain-types` only.
6. **`packages/api-client`** may import from `@hotel-erp/domain-types` only.
7. **`packages/repositories`** may import from `api-client`, `offline`, `domain-types`. NOT from `apps/app/src`.
8. **`apps/app/src`** may import from any package. No package may import from `apps/app/src`.
9. **No file** in `apps/app/src` may import `@powersync/web` directly. Only `packages/offline` does.
10. **No file** in `apps/app/src` may use `window.dispatchEvent` for cross-component state.
11. **No file** in `apps/app/src` may import `@hotel-erp/api-client` directly except through `packages/repositories`.

### State management

- **Server state** → TanStack Query, one `queryKeys` factory per feature in `packages/query`.
- **Synchronized offline data** → PowerSync via `PowerSync*Repository` (one per feature). The repository abstracts PowerSync; hooks never see it.
- **UI state** → local `useState` or URL params. No global store for it.
- **Session state** → `packages/auth/session-store.ts` (Zustand + custom persist adapter using `crypto.subtle` for encryption at rest, IndexedDB storage, TTL, auto-refresh).
- **Sync state** → `packages/offline/status-store.ts` (Zustand). Replaces all `window.dispatchEvent` traffic.
- **Network state** → `packages/state/network-store.ts` (Zustand). One `NetworkMonitor` hook subscribes to `online`/`offline` events.
- **Active establishment** → `packages/state/establishment-store.ts` (Zustand). Persisted with `persist` middleware.

### Offline-First invariants

- One `PowerSyncDatabase` per session.
- Every write carries an `id` (UUID v7) and `lamport_seq` (auto-incremented per establishment).
- Conflict resolution = LWW with `lamport_seq` authoritative.
- Status changes flow through `offline-store`; no DOM events.
- `(terminal)` route group mounts `<PowerSyncProvider>`; `(backoffice)` does not.
- The `components/offline/hooks.ts` shim and all custom-event traffic is deleted.

### Repository pattern as the only data path

```ts
// Single contract per feature
export interface RoomsRepository extends Repository<Room, UUID> {
  watch(query?: Query<Room>): AsyncIterable<Room[]>;  // PowerSync only
  setStatus(args): Promise<Room>;
  // …
}

// Two implementations per feature (V1: Http for all, PowerSync for rooms/reservations/check-in)
export class HttpRoomsRepository implements RoomsRepository { … }
export class PowerSyncRoomsRepository implements RoomsRepository { … }

// One provider chooses at the route group level
<RepositoryProvider mode="terminal">{children}</RepositoryProvider>   // → PowerSync
<RepositoryProvider mode="backoffice">{children}</RepositoryProvider> // → Http
```

### UI primitives

- All UI primitives (Button, Card, Input, etc.) live in `apps/app/src/presentation/primitives/`.
- `packages/ui/` is deleted.
- `apps/app/components/ui/` is deleted.

## Migration plan

Nine incremental iterations, each green-on-merge, described in detail in `docs/architecture/0008-frontend-refactor.md`:

| # | Iteration | Effort | Risk |
|---|---|---|---|
| 0 | Repo hygiene + tsconfig.base + linter foundation | 0.5d | Low |
| 1 | `packages/offline` + `packages/state` + `packages/auth` (foundation, no consumer changes) | 1.5d | Medium |
| 2 | `packages/repositories` (Http for all, PowerSync for rooms/reservations/check-in) | 2d | Medium |
| 3 | Migrate `hooks/queries` + `hooks/mutations` to repositories | 2d | Medium |
| 4 | Migrate auth to `packages/auth` + `application/auth` | 1d | Medium |
| 5 | Delete parallel offline hooks + `window.__hotelErpPowerSync` + CustomEvents | 1.5d | Medium |
| 6 | Move UI primitives to `apps/app/src/presentation/primitives/`, delete `packages/ui/` | 0.5d | Low |
| 7 | Feature-first split (`features/{rooms,establishments,…}`) | 2d | High |
| 8 | RSC + Suspense + `<QueryBoundary>` for `(backoffice)` | 1.5d | Medium |
| 9 | Performance + Security pass (CSP nonce, encrypted session, memo, bundle audit) | 1d | Low |

**Total**: ~13 working days across ~3 calendar weeks.

Each iteration lands on a dedicated branch (`refactor/<id>-<short-title>`), keeps `pnpm typecheck && pnpm lint && pnpm test` green, and is reviewed before merge.

## Consequences

Positive:
- Repository pattern finally used end-to-end — hooks test against mocks, not against HTTP.
- One source of truth for offline (no more PowerSync shim vs. real PowerSync divergence).
- One source of truth for sync state (no more 13 CustomEvent call sites).
- Token storage encrypted at rest via SubtleCrypto; meets RGPD expectations.
- RSC for `(backoffice)` cuts bundle size and improves TTFB.
- Boundary enforcement in CI prevents future drift.

Negative:
- High churn across 27 hook files, 14 components, and 6 packages.
- All routes need to be re-tested manually during iteration 3 and 5.
- Slight increase in build complexity (project references, composite: true).

## Alternatives considered

- **Keep localStorage shim for offline** — rejected: violates ADR-0004 (Lamport clock) and the "money is sacred" rule; reintroduces drift.
- **Use Redux Toolkit** — rejected: overkill for the 5 cross-feature stores we actually need; TanStack Query already covers server state.
- **Generate types from OpenAPI** — deferred: high value but high setup cost; revisit after refactor lands.
- **Move to Nx** — rejected: pnpm workspaces + Turborepo already cover our needs at this size.

## Re-evaluation trigger

We will revisit if:
- `packages/offline` exceeds 2,000 LOC (probably means the engine should be split).
- `packages/repositories` exceeds 4,000 LOC (signals a need for code generation).
- More than one app is added to the workspace (then `packages/ui` becomes justified again).
