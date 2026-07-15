# Architecture Decision Record 0002 — Multi-tenant isolation: BelongsToTenant trait + PostgreSQL RLS

- **Status**: Accepted
- **Date**: 2026-07-12
- **Deciders**: Tech Lead, database-architect

## Context

The platform serves thousands of hotels. A data leak from one tenant to another is a P0 incident. We need defense in depth: even if the application code has a bug, the database itself must refuse to return another tenant's data.

## Decision

Two layers of multi-tenant isolation, derived from the same rule:

1. **Application layer**: Every Eloquent model for tenant data uses the `BelongsToTenant` trait, which adds a global scope filtering by `current_establishment_id` (from `RequestTenancyContext`).

2. **Database layer**: Every tenant table has `ENABLE ROW LEVEL SECURITY` and a policy `USING (establishment_id = current_setting('app.current_establishment_id', true)::uuid OR current_setting('app.bypass_rls', true) = 'true')`.

A middleware (`ScopeToCurrentEstablishment`) sets both the Eloquent context AND the PostgreSQL session variable at the start of every authenticated request.

The `app.bypass_rls` setting is `true` only for migrations, admin tasks, and tests. In production it is `false` for every connection from the app.

## Consequences

Positive:
- A bug in the application code that forgets to scope a query still returns zero rows from a different tenant, because the DB rejects them.
- Migrations and admin queries bypass RLS via the `app.bypass_rls` setting, which is easy to audit.
- One source of truth (`current_establishment_id`), two enforcement layers.

Negative:
- RLS must be considered when writing new tables; not auto-enforced. The code review checklist includes "RLS enabled, policy present".
- Performance: RLS adds a small overhead per query. The `establishment_id` index makes this negligible in practice.
- Tests must explicitly opt into RLS (the test base case sets `app.bypass_rls=true`) and one test class specifically asserts that RLS holds.

## Alternatives considered

- **Application-only**: rejected — too easy to introduce a leak with a missing scope.
- **Database-only (no app trait)**: rejected — every query needs the `WHERE establishment_id = ...` clause, which is more verbose and more error-prone.
- **Schema-per-tenant**: rejected — too expensive at our target scale (thousands of tenants × hundreds of tables = millions of schema objects).
- **Database-per-tenant**: rejected for the same reason + massive operational overhead.
