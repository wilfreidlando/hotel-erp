# PowerSync — Why MongoDB for bucket storage

**Decision (2026-07-15):** use MongoDB as the PowerSync bucket
storage backend, not a dedicated schema in `infra-postgres`.

## Context

The `journeyapps/powersync-service` Open Edition image (v1.23.x) only
accepts `mongodb` or `postgresql` (note: `postgresql`, **not**
`postgres`) as the `storage.type` in its config. We had to pick one
or provision a new long-running infra service to host the storage.

The team is already running PostgreSQL 16 as the source DB with
Row-Level Security on every tenant-scoped table, an app_user with
restricted grants, and a migration discipline (UUID v7 everywhere,
lamport_seq, etc.). Co-opting the same Postgres cluster for
PowerSync bucket storage would mean either:

1. A new `powersync_storage` user/schema on `infra-postgres`, with
   PowerSync owning that schema, and source-DB migrations living
   alongside bucket-DB migrations in the same `migrations/` dir.
2. A new `infra-mongo` service dedicated to PowerSync.

## Trade-off matrix

| Concern | `postgresql` schema | `mongodb` service (chosen) |
|---|---|---|
| New infra | ❌ none | ✅ 1 extra service (~200 MB RAM) |
| Co-mingled migrations | ❌ risky — bucket DDL mixed with app DDL | ✅ zero coupling |
| Backup story | ⚠️ intertwined with source DB | ✅ independent `mongo-data` volume |
| RLS interaction | ⚠️ PowerSync bypasses RLS (it's bucket storage, not app data) — must be in a separate schema anyway | ✅ N/A |
| Schema migration cost | ⚠️ every new PowerSync bucket = new DDL on infra-postgres | ✅ schema-less, MongoDB collections created on first write |
| Ops familiarity | ✅ team already runs Postgres | ⚠️ MongoDB is a new dependency for the team |
| Latency in dev | ✅ same node, ~0 ms | ⚠️ +0.5 ms hop via docker network |
| Production migration path | ✅ if Mongo is overkill, swap to Postgres later | ❌ once committed, Mongo is the production target too |

## Why we chose Mongo

- **Isolation > cost.** The PowerSync bucket data is *re-generable
  from the source DB at any time* — the worst case is a force-resync
  on every terminal. We can afford to lose the Mongo volume in a
  disaster; we can't afford to have bucket DDL mixed with
  app-critical migrations.
- **Bucket data is document-shaped.** PowerSync stores rows per
  bucket per user; MongoDB's document model is a natural fit and
  avoids the impedance mismatch of forcing a relational schema
  on what is essentially a write-through log.
- **PowerSync's own tooling assumes Mongo for the dev story.** The
  Open Edition docs and most community examples use Mongo. Picking
  Postgres would mean more friction when the team hits edge cases.

## What this means for the team

- One new infra service to monitor in dev: `infra-mongo`. It
  shares the `hotel-erp-net` Docker network with the rest of the
  stack; the only exposed port is `27017` (for ad-hoc inspection).
- The `hotel-erp-api` config layer does NOT need to know about
  Mongo — the `IssuePowerSyncTokenController` only signs a JWT
  with `establishment_id`, and the PowerSync container does the
  bucket queries itself.
- Migrations in `database/migrations/` are unaffected.

## Reversal cost

If we later decide MongoDB is the wrong choice, the migration
path is: provision a `powersync_storage` schema in
`infra-postgres`, update `docker/powersync/config.yml` to
`type: postgresql`, force-resync all terminals, delete
`infra-mongo`. One day's work.

## Open questions for later

- Should the Mongo volume live in production? (Probably no — use
  MongoDB Atlas or a dedicated managed service.)
- How do we observe the bucket store in prod? (PowerSync exposes
  Prometheus metrics on `:8080/metrics` — wire that to Grafana.)
- How do we handle client-side schema migrations when the
  `@powersync/web` SDK upgrades? (Separate ADR — out of scope
  for this commit.)
