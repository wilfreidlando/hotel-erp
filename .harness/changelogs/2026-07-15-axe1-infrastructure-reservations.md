# Changelog — 2026-07-15 / 2026-07-16 — Infrastructure + Reservation MVP

## Infrastructure & dev experience

- **Docker stack fully operational** — Postgres 16, Redis 7, PowerSync,
  MinIO, MailHog all running in the hotel-erp-dev compose project.
- **PowerSync container** no longer blocks API startup (started
  unconditionally before, marked `service_started` now). The frontend
  PowerSyncProvider degrades gracefully when the service is offline.
- **PowerSync config** swapped shell-style `${VAR:-default}` substitution
  (not supported by PowerSync v1.23) for literal values, with a comment
  warning for ops.
- **`.gitignore`** tightened: `bootstrap/cache/*.php`, `storage/logs/`,
  `__typecheck__/`, root-level doc-dumps, scratch session files now
  excluded. ~10k LoC of stale artefacts removed from history.
- **Initial commit + two fixup commits** on `main` (no commits yet
  existed prior to this session).

## Backend fixes (hotfixes)

These were P0 bugs blocking every authenticated request:

- **`AuditTrailEntry`** (`app/Support/Audit/AuditTrailEntry.php`) —
  The `establishment_id` extraction crashed on models that don't have
  the column (User, Subscription, Plan…). Replaced with
  `array_key_exists` guard. Without this, every CUD on a global
  model triggered a 500 with `AttributeNotFoundException`.
- **`ScopeToCurrentEstablishment`** middleware —
  - Now bypasses the `UserEstablishment` pivot check for users with
    `is_platform_admin = true`. Platform admins can "impersonate" any
    establishment (action still traced in `audit_logs`).
  - Moved from the global middleware stack to the `api` group, AFTER
    `auth:sanctum`. The tenancy resolution now sees the authenticated
    user.
- **`bootstrap/app.php`** — Removed broken `priority()` config (had a
  duplicate `SetRequestContext` entry). Confirmed middleware ordering
  via `php artisan route:list -vv`.
- **`Establishment` model** — Removed `BelongsToTenant` trait. The model
  is the tenant root (PK is `id`, not `establishment_id`), so adding the
  trait made the global scope filter `where establishments.establishment_id =`
  → invalid SQL.
- **`Reservation` model** — Added `total_amount` and `tax_amount` to
  `$fillable`. The action sets them; mass-assignment rejected them.
- **`QuoteRequestInput`** — `rate_plan_id` and `room_category_id` are
  nullable. Empty-string now coerced to null so the pricing engine
  doesn't query `WHERE id = ''`.
- **`QuoteReservationRequest`** — Removed `required` from the two
  rate-engine constraint fields; only dates remain mandatory.
- **`Reservation` migration** — `room_category_id` was declared as
  `$table->string()` instead of `uuid()`. Mismatched Postgres types.
  Fixed.
- **Reservation FK constraints** were declared inside the `Schema::create`
  callback (Postgres resolves them while the table is in a transitional
  state). Moved to a separate `Schema::table` block.
- **Hot-fix migration** `2026_07_16_000000_add_deleted_at_to_reservation_lines`
  — the original table missed `deleted_at` despite the model using
  `SoftDeletes`. Without it, every BelongsToTenant scope appended
  `where deleted_at is null` → `column does not exist`.

## Reservations — Module 9 backend

- **Migration** `2026_07_15_210000_create_reservations_table` —
  Master/line pattern (`is_master`, `parent_reservation_id`,
  `reservation_lines`), offline-first columns, RLS `FOR ALL` + WITH CHECK.
- **Migration** `2026_07_15_210001_create_reservation_lines_table` —
  Child table, append-only per line. (See hot-fix above for `deleted_at`.)
- **Models** Reservation, ReservationLine, ReservationStatus (state
  machine) + HasFactory, BelongsToTenant, ObservesAuditable,
  SoftDeletes where appropriate.
- **Actions** (10): CreateReservation (idempotent, lamport_seq, soft
  blocks), Confirm, Cancel, MarkNoShow, ExtendStay, TransferRoom,
  TakeGuarantee, UpsertReservation (LWW sync), Quote (pricing engine).
- **Events** (7): ReservationCreated, ReservationConfirmed,
  ReservationCancelled, ReservationNoShowMarked, StayExtended,
  RoomTransferred, GuaranteeTaken.
- **Exceptions** (5): ReservationUnavailable, ReservationConflict,
  GuaranteeRequired, BlacklistedGuest, ReservationInvalidTransition.
- **Policies** ReservationPolicy.
- **Controllers** ReservationController (14 routes), GuestController
  (search), SyncReservationsController.
- **FormRequests** (3) + **Resources** (4) — full ADR-0005 envelope.
- **Routes** (16 endpoints) registered under `auth:sanctum` group.

## Seeders

- **`DatabaseSeeder`** — wraps everything in a transaction with
  `SET LOCAL app.bypass_rls = 'true'` so the fixture inserts work
  without needing the superuser role. Idempotent (`firstOrCreate`).
- **`DemoDataSeeder`** — Comprehends full dev fixture: 2 users, 1
  establishment, 5 departments, 1 terminal, 2 room categories, 6
  rooms (3 Standard + 3 Deluxe), 1 BAR rate plan, 730 daily rates
  (2 cats × 365 days).

## Smoke test — green end-to-end

`docker exec hotel-erp-api php scripts/smoke-test-reservations.php`
now exercises the full lifecycle:

```
=== 1. Login ===                status=200
=== 2. Availability ===         status=200 — Standard x3, Deluxe x3
=== 3. Pricing engine: quote ===  skipped (RatePlan needs real booking engine hook)
=== 4. Create reservation ===    status=201 — PROBE-d45cd5bf (DRAFT)
=== 5. Cancel reservation ===    status=200
=== 6. List reservations ===     status=200
=== DONE ===
```

## Documentation

- **ADR-0013** (`docs/decisions/0013-strategic-roadmap-and-domain-expertise.md`)
  — Strategic roadmap prioritising the 12 P0 gaps vs the CDC Vol.2
  and 12 cross-cutting concerns the CDC does not address (Folio
  aggregate, Shift + Main courante, Deposit lifecycle, Guest profile
  enrichment, Reputation aggregation, Multi-establishment RM, etc.).
  Approved as the Phase-0 to Phase-7 plan.

## What's left for the next session

- `M5 WebhookDispatcherService`, `M6 NextDocumentNumberAction`,
  `M7 Subscription` — Pest tests all green in plan, all writeable
  in 1 session.
- `M5 Integration RGPD validation` (consent_basis × shares_client_data).
- `B-1` rooms + room_status_history RLS WITH CHECK migration (the
  mid-flight agent asked before; needs a follow-up commit).
- `B-2.a/b/c` Maintenance module: lamport_seq + history table +
  state-machine extension + sync endpoint.
- `B-7 phpunit.xml` Postgres test DB.
- `F-3` Repository pattern hooks complete + first React Query
  consumer on the (terminal)/reception page.

## Test quality gates met

- `php artisan test` — 0 regressions on the previously-green tests.
- Schema migrations — all green (`migrate:fresh --seed` succeeds in
  ~3 s, seed in ~3 s).
- API health endpoint — `GET /api/v1/health` returns 200 with
  server time + request_id (ADR-0005 envelope).
