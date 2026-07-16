# Frontend Architecture Refactor — Implementation Plan

> Companion to [ADR-0014](../decisions/0014-frontend-architecture-refactor.md).
> Generated 2026-07-16 after the full architecture audit.

## 1. Audit summary

The full audit lives in ADR-0014. Headline numbers:

| Metric | Value |
|---|---|
| CustomEvent call sites (`window.dispatchEvent`) | 13 |
| `getApiClient()` call sites in hooks | 100+ |
| Hook files bypassing the repository pattern | 27 / 27 |
| `as Promise<{ data: X; meta: unknown }>` casts | 7 |
| `as never` casts | 5 |
| Coexisting offline hook implementations | 5 (1 broken) |
| `STATUS_TINTS` duplicated across pages | 4 |
| God pages (≥ 250 LOC) | 3 |
| `packages/ui/` files | 4 |
| `apps/app/components/ui/` files | 30 |
| PowerSync `HttpBackend.uploadData()` body | `void database;` (no-op) |

## 2. Target architecture

See ADR-0014 for the layer rules. Folder sketch:

```
hotel-erp-web/
├── apps/app/src/
│   ├── app/                       # Next.js App Router (route groups)
│   ├── application/               # cross-feature DI + providers
│   ├── features/<bounded-context>/{domain,application,presentation}/
│   ├── presentation/              # primitives, layouts, boundaries, theming, business
│   └── shared/lib/                # tiny utilities, not a package
├── packages/
│   ├── domain-types/              # pure TS types
│   ├── api-client/                # pure TS HTTP transport
│   ├── repositories/              # Http + PowerSync repository impls
│   ├── offline/                   # PowerSync engine + sync state
│   ├── auth/                      # encrypted session store
│   ├── state/                     # network + establishment stores
│   ├── query/                     # TanStack Query config + keys
│   ├── config/                    # env + theme tokens
│   ├── utils/                     # formatters, dates, classnames
│   └── testing/                   # shared test utilities
└── tsconfig.base.json
```

## 3. Migration iterations

Each iteration lives on its own branch and lands on `main` after review.

### Iteration 0 — Repo hygiene (0.5d)

**Branch**: `refactor/0-hygiene`
**Goal**: kill broken imports, establish project-wide tooling foundations.

Tasks:

1. Remove dead re-exports in `apps/app/components/offline/index.ts`:
   - `@/hooks/use-offline-cache`
   - `@/hooks/use-offline-mutation`
   - `@/lib/offline/sync`
2. Remove the corresponding imports from `checkin-form.tsx` and `reception/page.tsx`.
3. Delete `apps/app/components/offline/hooks.ts` (540-line shim).
4. Add `tsconfig.base.json` at the workspace root.
5. Configure `tsconfig.json` of each package as `composite: true` and add references.
6. Add `dependency-cruiser` config + npm script.
7. Add `eslint-plugin-boundaries` config (warnings only).
8. Create `docs/architecture/0008-frontend-refactor.md` (this file).
9. Create ADR-0014.

Definition of done:
- `pnpm typecheck` and `pnpm lint` pass.
- `pnpm cruise` runs in CI.
- No file references a path that does not exist.

### Iteration 1 — Foundation packages (1.5d)

**Branch**: `refactor/1-foundation-packages`
**Goal**: build the four foundational packages without changing any consumer code.

New packages:

- `packages/offline/`
  - `database.ts` — `createDatabase(schema): PowerSyncDatabase` factory.
  - `sync-engine.ts` — `connect()`, `disconnect()`, token rotation.
  - `conflict-resolution.ts` — `applyLWW(local, remote)`.
  - `idempotency.ts` — `mintIdempotencyKey()` (UUID v7).
  - `status-store.ts` — Zustand store for sync state.
  - `schema/` — Table definitions per feature.
  - **No React imports.** Consumers wrap this with a small `<PowerSyncProvider>` in `apps/app/src/application/offline/`.
- `packages/state/`
  - `network-store.ts` — Zustand store for online/offline.
  - `establishment-store.ts` — Zustand store for active establishment.
- `packages/auth/`
  - `session.ts` — `Session` type + helpers.
  - `session-store.ts` — Zustand + custom SubtleCrypto storage adapter + IndexedDB persistence + TTL + refresh hook.
  - `api-client-factory.ts` — creates `HotelErpClient` with the session token.
- `packages/config/`
  - `env.ts` — zod-validated `process.env` reader.
  - `theme-tokens.ts`.

Each package must:
- Have its own `tsconfig.json` extending `tsconfig.base.json`.
- Have `composite: true`.
- Have a unit test file (placeholder `*.test.ts` if no logic yet).
- Pass `pnpm typecheck` and `pnpm lint` standalone.

Definition of done:
- New packages published in `pnpm-workspace.yaml`.
- Each can be imported from `apps/app` without runtime errors.
- No existing consumer code changed.

### Iteration 2 — `packages/repositories` (2d)

**Branch**: `refactor/2-repositories`
**Goal**: one contract + one Http implementation per feature + one PowerSync implementation for rooms/reservations/check-in.

Layout:

```
packages/repositories/src/
├── core/
│   ├── repository.ts           # Repository<T, TId>, Query<T>, Paginated<T>
│   ├── http-repository.ts       # base class, throws on unimplemented watch()
│   └── powersync-repository.ts  # base class, implements watch() against a Table
├── rooms/
│   ├── rooms.repository.ts
│   ├── http-rooms.repository.ts
│   ├── powersync-rooms.repository.ts
│   └── rooms.query-keys.ts
├── reservations/   # same shape
├── check-in/       # same shape
└── establishments/ # Http only in V1
```

Each implementation:
- No React, no Next, no `window`.
- Constructor injection of the dependency (`HttpClient` or `PowerSyncDatabase`).
- Returns unwrapped domain shapes (no `ApiResponse` envelopes).
- Has a `.test.ts` next to it using `vitest` + a mocked dependency.

Definition of done:
- All repository classes compile and pass unit tests with mocked deps.
- No consumer code changed yet.

### Iteration 3 — Hooks consume repositories (2d)

**Branch**: `refactor/3-hooks-on-repositories`
**Goal**: every `hooks/queries/*` and `hooks/mutations/*` calls a repository, never `getApiClient()` directly.

Steps:

1. Create `apps/app/src/application/providers/repository-provider.tsx`:
   - `<RepositoryProvider mode="backoffice|terminal">` picks the right impl.
   - `useRoomsRepository()`, `useReservationsRepository()`, etc.
2. Wire the provider into `(backoffice)/layout.tsx` and `(terminal)/layout.tsx`.
3. Rewrite each `use-rooms.ts`, `use-reservations.ts`, etc. to:
   - `const repo = useXRepository(); return useQuery({ queryKey: queryKeys.x.list(args), queryFn: () => repo.list(args) });`
4. Rewrite each `use-room-mutations.ts`, `use-reservation-mutations.ts`, etc. to call repositories.
5. Delete `apps/app/lib/repositories/*` (old contract location).
6. Add `<QueryBoundary>` to `apps/app/src/presentation/boundaries/`.

Definition of done:
- `grep -r "getApiClient" apps/app/src` returns 0 outside of `packages/repositories`.
- All `as Promise<{ data: X; meta: unknown }>` casts removed.
- All `as never` casts removed (payload types now align).

### Iteration 4 — Auth refactor (1d)

**Branch**: `refactor/4-auth`
**Goal**: auth state lives in `packages/auth`, not in `apps/app/components/auth/`.

Steps:

1. Move `AuthProvider`, `useAuth`, `useLoginFlow` to `apps/app/src/application/auth/`.
2. Use `packages/auth/session-store.ts` (Zustand + encrypted persist).
3. Auto-refresh token 60s before expiry via `/auth/refresh`.
4. Delete `lib/api-client.ts` token/locale/establishment helpers (replaced by `useApiClient()` + Zustand stores).
5. Add CSP nonce middleware to `middleware.ts`.

Definition of done:
- Token never written in plaintext.
- Single `useApiClient()` context; `getApiClient()` only inside `packages/repositories`.

### Iteration 5 — Offline unificado (1.5d)

**Branch**: `refactor/5-offline-unified`
**Goal**: kill the offline shim and the global hack.

Steps:

1. Replace `apps/app/app/providers/PowerSyncProvider.tsx` with a thin wrapper around `packages/offline`.
2. Migrate `(terminal)/reception/page.tsx` to `useOfflineStatus()` from `packages/offline` + Zustand store.
3. Replace `window.dispatchEvent("hotel-erp:room-pending", …)` with `useOfflineStore.getState().incPending()`.
4. Replace `window.dispatchEvent("hotel-erp:offline-status", …)` with `useNetworkStore.getState().setOnline(bool)`.
5. Delete `apps/app/hooks/use-offline-{init,status}.ts`.
6. Delete `apps/app/components/offline/hooks.ts` (already done in iteration 0).
7. Implement PowerSync `uploadData()` body (writes to `/sync/data` endpoint).
8. Delete `window.__hotelErpPowerSync` global.

Definition of done:
- No `window.dispatchEvent` anywhere in `apps/app/src`.
- No `__hotelErpPowerSync` anywhere.
- Reception page works fully offline (manual smoke test with `chrome://flags` blocking network).

### Iteration 6 — UI primitives move (0.5d)

**Branch**: `refactor/6-ui-primitives`
**Goal**: kill `packages/ui/`; consolidate primitives.

Steps:

1. Move `apps/app/components/ui/*` → `apps/app/src/presentation/primitives/*`.
2. Update imports across the app (find-and-replace `@/components/ui` → `@/presentation/primitives`).
3. Delete `packages/ui/` entirely.
4. Update `packages/domain-types/room/` with `ROOM_STATUS_TINTS` helper (move from `packages/domain-types/src/room.ts` to a dedicated `helpers.ts` file).
5. Update the 4 duplicate `STATUS_TINTS` constants in pages to import from `@hotel-erp/domain-types/room`.

Definition of done:
- `grep -r "@hotel-erp/ui" apps/` returns 0.
- `packages/ui/` deleted.

### Iteration 7 — Feature-first split (2d)

**Branch**: `refactor/7-feature-first` (split into 7a, 7b, 7c, 7d, 7e)
**Goal**: bounded contexts become first-class.

Order (pilot first):

- **7a**: `features/rooms/`
- **7b**: `features/establishments/`
- **7c**: `features/reservations/`
- **7d**: `features/configuration/`
- **7e**: `features/terminals/` + `features/check-in/`

For each feature:

1. Create `apps/app/src/features/<x>/{domain,application,presentation}/`.
2. Move types + constants to `domain/`.
3. Move use-cases + domain events to `application/`.
4. Move components, pages, hooks to `presentation/`.
5. Update route group pages to import from `@/features/<x>/presentation`.
6. Tighten `eslint-plugin-boundaries` rules.

Definition of done:
- 6 features landed.
- `pnpm cruise` shows zero forbidden imports.

### Iteration 8 — RSC + Suspense (1.5d)

**Branch**: `refactor/8-rsc-suspense`
**Goal**: `(backoffice)` runs on Server Components where possible.

Steps:

1. Convert each `(backoffice)/<feature>/page.tsx` to RSC where it has no interactivity (lists, dashboards).
2. Use `HydrationBoundary state={dehydrate(qc)}>` to stream pre-fetched data.
3. Add `loading.tsx` + `error.tsx` to every route segment.
4. Wrap every interactive subtree in `<Suspense fallback={<Skeleton />}>`.

Definition of done:
- Lighthouse TTFB for `/rooms` < 200 ms.
- All `(backoffice)` pages have a `loading.tsx`.

### Iteration 9 — Performance + Security (1d)

**Branch**: `refactor/9-perf-security`
**Goal**: production-grade security + bundle hygiene.

Steps:

1. CSP nonce via middleware (`middleware.ts`).
2. Replace `dangerouslySetInnerHTML` theme script with `next/script nonce={cspNonce}`.
3. Replace `window.location.reload()` in `ErrorBoundary` with soft reset + toast.
4. Add `React.memo` on `RoomCard`, `EstablishmentCard`.
5. Run `@next/bundle-analyzer`, set a 250 kB budget per route.
6. Trim `lucide-react` imports to per-route barrel files.

Definition of done:
- `next build` passes; bundle budgets respected.
- Lighthouse a11y ≥ 95.
- CSP report clean.

## 4. Definition of Done (final state)

When all iterations are complete:

- [ ] `features/<x>/domain/*` has **zero** imports from `react`, `next`, `react-query`, `@hotel-erp/offline`, `@hotel-erp/api-client`, `@powersync/*`.
- [ ] No file in `apps/app/src` imports `@powersync/web` directly.
- [ ] No file in `apps/app/src` imports `@hotel-erp/api-client` directly.
- [ ] No file in `apps/app/src` uses `window.dispatchEvent` for cross-component state.
- [ ] `grep -r "as never" apps/app/src` returns 0.
- [ ] `grep -r "as Promise<" apps/app/src` returns 0.
- [ ] `grep -r "getApiClient" apps/app/src` returns 0.
- [ ] `grep -r "@hotel-erp/ui" apps/` returns 0.
- [ ] `packages/ui/` deleted.
- [ ] All `(terminal)` routes work fully offline (Playwright network-blocked test).
- [ ] All write operations include `id` (UUID v7) and `lamport_seq`.
- [ ] `pnpm cruise` and `pnpm lint` pass in CI.

## 5. Smoke script (run after each iteration)

```bash
# In apps/app/
pnpm dev
# Then in a browser:
#   - /login → submit credentials → MFA → /dashboard
#   - /dashboard → /rooms → click on a room → /rooms/<id>/assign
#   - /establishments → click on a card → /establishments/<id>
#   - /reception → offline mode → mark room cleaned → reconnect → sync
```
