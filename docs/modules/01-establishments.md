# Module 1 — Establishments & Multi-tenant Hierarchy

**Source spec**: Volume 1 §Module 1, Volume 3 §5-§6.1, §7.3
**Status**: 🟡 In progress (Phase 0)
**Bounded context**: `app/Domain/Establishment/`
**Offline contract**: Online-only (back-office administration)

## Business purpose

Enable creation and management of one or more establishments (hotel, residence, multi-brand group) from a single platform, with a complete multi-tenant hierarchy: Super Admin SaaS > Group > Brand > Establishment > Department > User > Terminal.

## Data model

| Table | Purpose | Key fields |
|---|---|---|
| `groups` | Holding top of the tree | name, country, settings |
| `brands` | Commercial identity under a group | group_id, charter, code |
| `establishments` | Operational unit (the tenant) | group_id, brand_id, country, timezone, currency, status |
| `departments` | Internal organizational units | establishment_id, code (RECEPTION, HOUSEKEEPING, ...) |
| `terminals` | Enrolled physical devices | establishment_id, device_id, status, last_seen_at |
| `user_establishment` | Pivot: user per establishment | user_id, establishment_id, role, active |

All tables have UUID primary keys, `created_at` / `updated_at` / `deleted_at` where appropriate, and the canonical PostgreSQL Row-Level Security policy on `establishment_id`.

## API endpoints

| Method | Path | Description |
|---|---|---|
| GET | `/api/v1/establishments` | List (paginated, scoped) |
| POST | `/api/v1/establishments` | Create |
| GET | `/api/v1/establishments/{id}` | Show |
| PATCH | `/api/v1/establishments/{id}` | Update |
| DELETE | `/api/v1/establishments/{id}` | Soft delete |
| POST | `/api/v1/terminals/{id}/revoke` | Revoke (invalidate Sanctum + PowerSync bucket) |

## Events emitted

- `EstablishmentCreated` — when a new establishment is created and activated.
- `TerminalRegistered` — when a new device is enrolled.
- `TerminalRevoked` — when a device is revoked. Listeners drop the PowerSync bucket.

## Off-line contract

The Module 1 endpoints are online-only — the establishment hierarchy is configured in the back-office. The terminals that consume the data are offline-first (Module 2 onwards).

## Acceptance criteria (Phase 0)

- [x] `establishments` table has RLS policy
- [x] `BelongsToTenant` trait applied to `Establishment`, `Department`, `Terminal`
- [x] `CreateEstablishmentAction` emits `EstablishmentCreated`
- [x] `RevokeTerminalAction` invalidates the Sanctum token + emits `TerminalRevoked`
- [x] `ScopeToCurrentEstablishment` middleware sets `app.current_establishment_id`
- [x] Cursor pagination on list endpoints
- [x] Audit log captures create/update/delete on `Establishment` and `Terminal`

## Future work (Phase 1+)

- `Brand` CRUD endpoints.
- `Department` CRUD.
- Physical structure: buildings / wings / floors (currently embedded in the room record).
- `Establishment` pause / resume transitions with reservation impact.
