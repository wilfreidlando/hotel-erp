# PowerSync Service

Local-dev PowerSync service for the Hotel ERP. PowerSync is the
offline-first sync engine for the web app — see
`docs/architecture/powersync-mongodb-dev.md` for the architectural
decision and the broader ADR-0004.

## What is PowerSync here?

PowerSync is a service that runs between our Postgres source DB
and the local SQLite database inside the web app. The web app
reads/writes its local SQLite; PowerSync replays writes to the
source DB and ships new rows down to the client on demand.

This stack uses the **Open Edition** of the PowerSync service
(`journeyapps/powersync-service`). It supports the `mongodb` or
`postgresql` storage backends; we picked MongoDB (see ADR).

## Local quickstart

```bash
# From the repo root:
docker compose up -d infra-mongo infra-powersync

# Wait for the healthchecks to pass (~30s):
docker compose ps
# hotel-erp-mongo        : Up (healthy)
# hotel-erp-powersync    : Up (healthy)

# Verify the HTTP endpoint:
curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8080/
# 200 or 401 — either means the service is up.
```

The full stack (`api`, `web`) is brought up via `up.bat` /
`up.sh` (see the repo root README). Once everything is up, the
web app's `PowerSyncProvider` calls `POST /api/v1/sync/token` to
get a JWT, then opens a sync stream against
`http://localhost:8080`.

## Configuration

The service is configured by `config.yml` (mounted read-only into
the container at `/config/powersync.yml`). The two things you'll
ever change:

### Storage backend

```yaml
storage:
  type: mongodb
  mongodb:
    uri: mongodb://infra-mongo:27017/powersync
```

### JWT secret

```yaml
auth:
  jwt:
    secret: ${POWERSYNC_JWT_SECRET}
    audience: powersync
    issuer: http://localhost
```

The `secret` MUST match:

1. The `POWERSYNC_JWT_SECRET` env var on the PowerSync container
   itself (already wired in `docker-compose.yml`).
2. The `POWERSYNC_JWT_SECRET` env var on the `api` container.
3. The `jwt_secret` config key in `hotel-erp-api/config/powersync.php`.

The Laravel `IssuePowerSyncTokenController` signs JWTs with this
secret; the PowerSync container verifies them with the same
secret. A mismatch → every sync attempt fails with 401.

## Rotating the JWT secret

When you rotate the secret, you must change all three places at
once (PowerSync env, API env, `config/powersync.php`):

```bash
# 1. Generate a new strong secret
NEW_SECRET=$(openssl rand -hex 32)

# 2. Update docker-compose.yml env block for both infra-powersync and api
sed -i "s/POWERSYNC_JWT_SECRET: .*/POWERSYNC_JWT_SECRET: ${NEW_SECRET}/" docker-compose.yml

# 3. Update .env (used by Laravel)
sed -i "s/POWERSYNC_JWT_SECRET=.*/POWERSYNC_JWT_SECRET=${NEW_SECRET}/" hotel-erp-api/.env

# 4. Restart the affected containers
docker compose up -d infra-powersync api
```

Every active client will get 401 on its next sync attempt and
the `PowerSyncProvider` will refetch a fresh JWT. No app-side
intervention needed.

## Observability

The service exposes Prometheus metrics on
`http://localhost:8080/metrics`. Wire that to Grafana in
production. The current dev setup doesn't scrape it.

The logs go to stderr — `docker logs -f hotel-erp-powersync` to
follow them in dev.

## Sync rules

Sync rules are in this same file, under `sync.buckets`. They map
Postgres source tables to client-side buckets. To add a new
sync-able entity:

1. Add the table to the Laravel source DB migration.
2. Add the table to `packages/powersync-schema/src/index.ts` (with
   matching column types).
3. Add a `sync_rules` entry for it in this `config.yml`.
4. Restart `infra-powersync` and the web app.

The PowerSync container will start streaming the new bucket to
all clients on the next sync.
