# Hotel ERP — Backend API

Multi-tenant, offline-first Hotel ERP backend. Laravel 12 / PHP 8.3 /
PostgreSQL 16 / Redis 7 / PowerSync.

> **Spec of record**: see the meta-repo `AGENTS.md` and
> `docs/specs/01-functional-volume-1.docx` and following. Every
> architectural decision is traced to an ADR in
> `docs/decisions/0001-...md` through `0007-...md`.

## Quick start (Docker)

From the **meta-repo root**:

```bash
docker compose up -d
docker compose exec api composer install
docker compose exec api php artisan migrate:fresh --seed
docker compose exec api php artisan test --compact
curl http://localhost:8000/api/v1/health
```

The `api` container binds port `8000`. Postgres is on `localhost:5432`,
Redis on `localhost:6379`, PowerSync on `localhost:8080`, MinIO on
`localhost:9000`, MailHog on `localhost:8025`.

## Local install (without Docker)

Requires PHP 8.3, Composer 2, and a reachable Postgres 16 + Redis 7.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --host=0.0.0.0 --port=8000
```

## Architecture highlights

| Concern | Where it lives | Why |
|---|---|---|
| Bounded contexts | `app/Domain/<Context>/` | One folder per business module; aligned with the Volume 1 module numbering |
| Shared kernel | `app/Support/{Tenancy,Audit,Lamport,Ids,...}/` | Cross-cutting concerns that any module can depend on without coupling |
| Controllers | `app/Http/Controllers/Api/V1/` | Thin wrappers only (5-line body); never business logic |
| Middlewares | `app/Http/Middleware/` | `SetRequestContext`, `ScopeToCurrentEstablishment`, `EnsureEstablishmentActive`, `EnsureTerminalActive` |
| Errors | `app/Http/Errors/ErrorCode.php` | Stable, version-scoped `SCREAMING_SNAKE_CASE` codes (ADR-0005) |
| Tests | `tests/{Unit,Feature}/` | Pest 3; one trivial smoke test in Phase 0.A, full suite in Phase 0.B |

### Pattern: FormRequest → DTO → Action → Resource

```
HTTP request
   │
   ▼
FormRequest     ← validates + authorizes (no business logic)
   │
   ▼
DTO (Spatie Data, in app/Domain/<Context>/Actions/Inputs/)
   │  built by DTO::fromRequest, which resolves context + throws typed exceptions
   ▼
Action          ← single-responsibility class, extends BaseAction, in app/Domain/<Context>/Actions/
   │  wraps DB write in transaction, emits one domain event, returns the model
   ▼
Resource        ← shapes the JSON envelope (ADR-0005)
   │
   ▼
HTTP response
```

### Multi-tenant (ADR-0002)

- App layer: `BelongsToTenant` trait + `TenantScope` global scope
- DB layer: PostgreSQL Row-Level Security policies, one per table
- Middleware: `ScopeToCurrentEstablishment` calls `SET LOCAL` on every request

### Offline-first (ADR-0003, ADR-0004)

- All PKs are **UUID v7**, generated client-side
- Every offline-writable table carries `lamport_seq` (per-establishment Lamport counter)
- `/api/v1/sync/{table}` endpoints are idempotent on the UUID PK

## Phase status

- [x] Phase 0.A — repos + CI + Docker skeleton + ADRs
- [ ] Phase 0.B — Modules 1, 4, 6, 41, 39, 5, 7, 2
- [ ] Phase 1 — POS offline-first PoC
- [ ] Phase 2..7 — see meta-repo `AGENTS.md`

## Tests

```bash
# Trivial smoke tests (Phase 0.A)
vendor/bin/pest --compact

# Watch mode
vendor/bin/pest --watch

# Filter to one slice
vendor/bin/pest --filter=HealthEndpoint
```

## Code quality

```bash
vendor/bin/pint --test     # PSR-12 + strict types + final classes
vendor/bin/pint            # auto-fix
vendor/bin/phpstan analyse --memory-limit=512M   # Level 9
composer audit             # CVEs in dependencies
```

## Adding a new service to the Docker stack

The whole local stack (Postgres, Redis, PowerSync, MinIO, MailHog, API, Web)
is declared in **`../docker-compose.yml`**. To add a new service — for
example a Meilisearch instance, a Keycloak SSO, or a Sidekiq dashboard —

follow the checklist below. It mirrors the hardening rules applied during
Phase 0.B (memory + CPU caps, JSON logs with rotation, healthcheck, explicit
network alias).

### 1. Decide the service category

| Prefix       | When to use                                                      |
|--------------|------------------------------------------------------------------|
| `infra-*`    | Long-running platform component (DB, cache, queue, search, sync) |
| `app-*`      | App-tier service you own and maintain alongside `api` / `web`    |
| `tool-*`     | One-shot bootstrap / admin / debug helper                        |

The prefix drives the convention: `infra-*` services have a `container_name:`
prefixed with `hotel-erp-` and a `restart: unless-stopped` policy. `tool-*`
services use `restart: "no"` because they exit after seeding state.

### 2. Add the service block to `docker-compose.yml`

Use the same template as the existing `infra-redis` service — copy / paste /
adapt:

```yaml
  infra-meilisearch:                            # 1. name follows the prefix rule
    image: getmeili/meilisearch:v1.10           # 2. pin a specific image + tag
    container_name: hotel-erp-meilisearch       # 3. explicit name (predictable in logs / DNS)
    restart: unless-stopped                     # 4. always restart on host reboot
    environment:                                # 5. all config in env vars
      MEILI_ENV: development
      MEILI_MASTER_KEY: ${MEILI_MASTER_KEY:-dev-only-meili-key}
    ports:                                      # 6. publish only the ports you need
      - "7700:7700"
    volumes:                                    # 7. persist state outside the container
      - meilisearch-data:/meili_data
    healthcheck:                                # 8. always declare one
      test: ["CMD", "curl", "-f", "http://localhost:7700/health"]
      interval: 10s
      timeout: 5s
      retries: 5
      start_period: 20s
    logging: *default-logging                   # 9. reuse the JSON-file rotation anchor
    deploy:                                     # 10. explicit resource caps
      resources:
        limits:
          memory: 512M
          cpus: "1.00"
        reservations:
          memory: 128M
          cpus: "0.25"
    networks:                                   # 11. always attach to the shared network
      hotel-erp-net:
        aliases:
          - meilisearch
          - search
```

Then add the corresponding volume at the bottom of the file:

```yaml
volumes:
  # ... existing volumes ...
  meilisearch-data:
    driver: local
```

### 3. Declare the dependency from the API

If the new service is required by the API, wire `depends_on` with a
**health condition** — never just by name, or you'll race the boot order:

```yaml
  api:
    depends_on:
      infra-meilisearch:
        condition: service_healthy
```

And surface its connection details in `api`'s `environment:` block, e.g.:

```yaml
      MEILISEARCH_HOST: infra-meilisearch
      MEILISEARCH_PORT: 7700
      MEILISEARCH_KEY: dev-only-meili-key
```

### 4. Add a Makefile target (optional but encouraged)

Open the root **`Makefile`** and add a target that proxies the most common
operation. Keep them small and `##` commented so `make help` stays useful:

```makefile
.PHONY: meili-reindex
meili-reindex: ## Re-index every searchable model in Meilisearch
	docker exec -it $(API_CTN) php artisan scout:import "App\\Models\\Guest"
```

### 5. Update the healthcheck wait list

The repo ships **`../scripts/wait-for-services.sh`** — a pre-flight that
blocks until every long-running service is healthy. Add the new service to
its `SERVICES=( ... )` array so CI and `make fresh` wait for it.

### 6. Smoke-test the addition

```bash
make build                     # rebuild the api/web images if a Dockerfile changed
make up                        # boot the stack
./scripts/wait-for-services.sh # block until all healthchecks pass
docker compose logs -f infra-meilisearch
curl -s http://localhost:7700/health
```

### 7. Document the new service

- Add a row to the "Services" table in the root `README.md` (if it has one).
- If the service is part of the **public surface** (port-forwarded, exposed
  to the browser), add a port mapping to the API's "Quick start" section
  above.
- Reference any new ADR the addition implies (e.g. ADR-0013 for
  "Meilisearch as canonical search backend").

### Common pitfalls

- **Forgetting `container_name:`** — without it, Compose generates a random
  name and our scripts (`make shell-api`, `make migrate`) break.
- **Missing `healthcheck:`** — `depends_on: condition: service_healthy`
  silently falls back to "service started" and you'll get flaky boots.
- **Re-declaring the network** as a list of strings instead of the
  `hotel-erp-net: { aliases: [...] }` map. The string form loses the alias
  and the service won't be reachable by its short name from the API.
- **Re-declaring logging** instead of using `logging: *default-logging`.
  Drift in rotation settings is the #1 source of disk-fill incidents in
  dev.
