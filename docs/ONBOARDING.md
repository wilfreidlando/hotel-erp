# Dev Onboarding — Hotel ERP

> **Welcome!** This guide gets a new dev from `git clone` to "I just shipped a slice" in a few hours. Read it once, in order, the day you join the team.

> **If you read only three things, read these in this order**:
> 1. [`README.md`](../README.md) — what the project is and why.
> 2. [`AGENTS.md`](../AGENTS.md) — the engineering rules of engagement (non-negotiable).
> 3. `docs/decisions/` — every ADR up to the latest one (skim the table in the README, deep-read the 3-5 most relevant to your slice).

---

## 1. Prerequisites

Install these on your machine before anything else.

| Tool | Min version | Why | Check |
|---|---|---|---|
| **Docker Desktop** | 4.x (WSL 2 backend on Windows) | Runs the whole stack: Postgres, Redis, PowerSync, MinIO, MailHog, API, Web | `docker --version` |
| **Git** | 2.40+ | Source control | `git --version` |
| **Make** (optional) | any | Thin wrapper around `docker compose` | `make --version` |
| **VS Code** (or your editor) | latest | Recommended IDE; works with any editor | — |
| **Node.js** | 22 LTS | Only needed if you want to run the web app outside Docker (you usually don't) | `node --version` |
| **pnpm** | 9.x | Only needed if you bypass Docker for the web app | `pnpm --version` |
| **Composer** | 2.x | Only needed if you bypass Docker for the API | `composer --version` |

### Hardware

- **RAM**: 16 GB host recommended (8 GB minimum). The stack pulls ~4-5 GB in steady state, more during build.
- **Disk**: 20 GB free minimum (Docker images + volumes + node_modules).
- **CPU**: 4 cores minimum. 8 recommended for snappy rebuilds.

### OS-specific notes

- **Windows**: enable WSL 2 backend in Docker Desktop. Run all commands from a WSL 2 shell, **not PowerShell**, for the smoothest experience (the Makefile uses bash; `docker compose` works from PowerShell too).
- **macOS**: Docker Desktop allocates memory in **Settings > Resources > Memory** — bump to 8 GB.
- **Linux**: add your user to the `docker` group so you don't need `sudo` for every command.

---

## 2. Setup — first run in 10 minutes

### 2.1 Clone the three repos

This project lives in **three sibling repos**: the meta-repo (team + docs + infra), the API, and the web app. They must be siblings in the same parent directory.

```bash
mkdir -p ~/work/hotel-erp-stack && cd ~/work/hotel-erp-stack

# 1. The meta-repo (this one — team, docs, infra)
git clone <meta-repo-url> hotel-erp
cd hotel-erp

# 2. The two sibling repos
git clone <api-repo-url> hotel-erp-api
git clone <web-repo-url> hotel-erp-web
ls
# expected: hotel-erp/  hotel-erp-api/  hotel-erp-web/
```

> **Why siblings, not submodules or monorepo?** Per Volume 3 §15.1. The API and the web are independent git repos with their own CI, their own deploy cadence, and their own test gates. The meta-repo orchestrates the stack for local dev only.

### 2.2 Bring up the local stack

```bash
# From the meta-repo root (hotel-erp/)
make up
# equivalent to: docker compose up -d
```

This brings up **8 services** (visible with `make ps`):

| Service | Port | Purpose |
|---|---|---|
| `infra-postgres` | 5432 | Primary data store with RLS |
| `infra-redis` | 6379 | Cache, queues, broadcasting, Lamport counters |
| `infra-powersync` | 8080 | Offline-first sync service (dev mode) |
| `infra-minio` | 9000 / 9001 | S3-compatible object storage (+ web console) |
| `infra-minio-bootstrap` | — | One-shot bucket creation |
| `infra-mailhog` | 1025 / 8025 | Local SMTP catch-all (+ web UI) |
| `api` | 8000 | Laravel 12 API |
| `web` | 3000 | Next.js 15 app |

Every long-running service has explicit `mem_limit` + `cpus` in `docker-compose.yml`. JSON logs with rotation live in `docker-compose.yml`'s `x-logging` anchor.

### 2.3 Verify health

```bash
# Wait for everything to be healthy (~60-90s the first time)
make ps

# Smoke test
curl http://localhost:8000/api/v1/health   # → {"status":"ok",...}
open http://localhost:3000                  # → Next.js landing page
open http://localhost:9001                  # → MinIO console (minio-admin / minio-admin-password)
```

### 2.4 Migrate + seed

```bash
make migrate   # php artisan migrate
make seed      # php artisan db:seed
```

The default super-admin credentials are written to the API logs on first seed. Retrieve them with:

```bash
make logs-api | grep -i "super-admin"
```

---

## 3. Useful commands (Makefile reference)

The [`Makefile`](../Makefile) is a thin wrapper around `docker compose` — every target runs in the right container for you. Run `make help` for the live list.

### Stack lifecycle

| Command | What it does |
|---|---|
| `make up` | Start the whole stack (detached) |
| `make down` | Stop the stack, **keep volumes** |
| `make down-v` | Stop the stack, **wipe volumes** (destructive) |
| `make restart` | Restart every service |
| `make build` | Rebuild app images (api, web) |
| `make build-no-cache` | Rebuild from scratch (no cache) |
| `make pull` | Pull the latest infra images |
| `make ps` | Container status + health |
| `make nuke` | **Destructive** — stop + remove containers, networks, volumes, and images |

### Logs

| Command | What it does |
|---|---|
| `make logs` | Tail logs from every service |
| `make logs-api` | Tail only the Laravel API |
| `make logs-web` | Tail only the Next.js web |
| `make logs-db` | Tail only Postgres |

### Laravel / API

| Command | What it does |
|---|---|
| `make shell-api` | Open an interactive bash shell in the Laravel container |
| `make shell-web` | Open an interactive shell in the Next.js container |
| `make migrate` | Run `php artisan migrate` |
| `make rollback` | Roll back the last migration batch |
| `make seed` | Run the seeders |
| `make fresh` | **Destructive** — wipe DB, re-migrate, re-seed (dev only) |
| `make tinker` | Open a Laravel Tinker REPL |
| `make test` | Run the Pest suite |
| `make pint` | Run Pint (PSR-12 auto-fix) |
| `make pint-test` | Run Pint in `--test` mode (CI style, no fixes) |
| `make stan` | Run PHPStan at level 9 |
| `make composer-install` | `composer install` in the API container |
| `make composer-audit` | `composer audit` (CVE scan) |

### Database utilities

| Command | What it does |
|---|---|
| `make psql` | Open a psql shell on the Postgres container |
| `make redis-cli` | Open a `redis-cli` shell on the Redis container |
| `make db-backup` | Dump the `hotel_erp` database to `./backups/` |
| `make db-restore FILE=backups/xxx.sql` | Restore a backup file |
| `make prune` | Remove dangling Docker images, networks, build cache |
| `make clean` | Stop stack + remove project containers/networks (keeps volumes) |

### Web (pnpm helpers)

| Command | What it does |
|---|---|
| `make pnpm-install` | `pnpm install` in the web container |

> **PowerShell / Windows without `make`**: every target is just a `docker compose` or `docker exec` command. See the `Makefile` source for the exact incantation. The most common ones are:
> ```powershell
> docker compose up -d
> docker compose ps
> docker compose logs -f api
> docker exec -it hotel-erp-api php artisan test
> docker exec -it hotel-erp-api bash
> ```

---

## 4. Code conventions

The full rules are in [`AGENTS.md`](../AGENTS.md). This section is the **cliff notes** for your first PR.

### Backend (PHP / Laravel)

- **Strict types** declared in every file: `declare(strict_types=1);` at the top.
- **PSR-12** formatting, auto-fixed by Pint (`make pint`).
- **PHPStan level 9** (`make stan`). No errors allowed in CI.
- **Pest** for tests (`make test`). Target **>85% coverage** on `app/Domain/`.
- **Pattern for every endpoint** (mandatory, audited on every PR):
  ```
  HTTP Request
    → FormRequest (validation only)
      → DTO (fromRequest factory, pure data)
        → Action class (all business logic, single responsibility)
          → Eloquent model
            → Resource (JSON transformer)
              → Unified { data, meta, errors } response
  ```
- **Controllers stay under ~30 lines.** No business logic in a controller — ever. If you find yourself writing an `if` in a controller, push it into an Action.
- **Bounded context is sacred.** Code lives in `app/Domain/<Context>/{Models,Actions,Events,Policies}/`. If a slice doesn't fit an existing context, propose a new one to the orchestrator.
- **Money is sacred.** Payments always carry an `idempotency_key`. Never overwrite, never duplicate.
- **No `dd()`, no commented-out code, no debug `console.log()`** in committed code. CI will reject the PR.

### Frontend (TypeScript / Next.js)

- **Strict TypeScript** (`"strict": true`). No `any` unless wrapped in a comment that explains why.
- **ESLint + Prettier**, 2-space indent, single quotes, 100-char width.
- **Repository pattern**: components consume a single interface; the implementation (Online vs Offline) is chosen once at the route group level. Don't import a concrete repository from a component.
- **Two route groups**:
  - `(backoffice)` — online-only managers (revenue, BI, compta).
  - `(terminal)` — offline-capable field staff (reception, restaurant, housekeeping).
- **Shared types** in `packages/domain-types/`. Don't redefine a domain type in an app.
- **Vitest** for unit, **Playwright** for E2E. Offline-specific tests use `playwright`'s `context.setOffline(true)`.
- **No `console.log()`** in committed code. Use a proper logger.

### Commits & branches

- **Branches**: `feat/<scope>/<short-description>`, `fix/<scope>/<...>`, `chore/<...>`, `docs/<...>`, `refactor/<...>`.
- **Commit messages**: conventional commits, with a scope: `feat(rooms): add room_status_history table`.
- **Default branch**: `main`. **Never push to it directly.** Open a PR.
- **PR requires**: CI green + peer review. The orchestrator agent reviews every PR that touches cross-cutting concerns.

### ADRs (mandatory for non-obvious decisions)

- New architectural choice → write an ADR first, get it reviewed, then code.
- Format: Michael Nygard template. Number sequentially (`0013-...md`).
- Store in [`docs/decisions/`](../docs/decisions/).

---

## 5. Feature workflow (issue → branch → PR → review → merge)

The team works in tight, verifiable slices. One module, one feature, one test plan per PR.

### 5.1 Pick up a slice

1. **Look at the orchestrator's plan** in the project board (Mavis session).
2. **Read the spec** for the slice in `docs/specs/` and the relevant module brief in `docs/modules/`.
3. **Read the relevant ADRs** — every non-obvious decision is captured there.

### 5.2 Branch + code

```bash
git checkout main && git pull
git checkout -b feat/rooms/status-history
```

- Backend: write the migration, the model, the Action, the FormRequest, the DTO, the Resource, the route, the test. **In that order.**
- Frontend: write the repository, the hook, the component, the test. **In that order.**
- Run quality gates locally **before pushing**:
  ```bash
  make pint && make pint-test && make stan && make test
  ```

### 5.3 Push + open a PR

```bash
git add -p
git commit -m "feat(rooms): add room_status_history table"
git push -u origin feat/rooms/status-history
gh pr create --base main --title "feat(rooms): status history" --body "..."
```

PR title follows conventional commits. PR body describes the slice, links the spec section, lists the acceptance criteria, and references the relevant module brief.

### 5.4 Review (common rejection reasons)

- Controller has business logic.
- New offline table without `created_offline` + `terminal_id` + `synced_at`.
- New tenant table without RLS policy + `BelongsToTenant` trait.
- New payment path without `idempotency_key`.
- `dd()` / `console.log()` left in code.
- New error code not added to `ErrorCode` enum + ADR.
- Missing tests (target >85% on `app/Domain/`).
- Push directly to `main`.

### 5.5 Merge

Once CI is green and the review is approved, **squash-merge** to keep `main` history clean.

---

## 6. Debugging

### 6.1 Container won't start

```bash
make ps                  # check the STATUS column
make logs-api            # (or logs-db, logs-web, ...)
docker inspect hotel-erp-api | grep -A 10 "State"
```

Common causes:
- Port already taken (5432, 6379, 8000, 3000, 9000, 9001, 8025, 8080). Free the port or change it in `docker-compose.yml`.
- Postgres init script failed (look at `make logs-db`). Reset with `make down-v && make up`.
- Out of disk space (`docker system df`).

### 6.2 API is throwing 500s

```bash
# 1. Tail API logs structured (JSON)
make logs-api

# 2. Look at Telescope (dev only) — http://localhost:8000/telescope

# 3. Open a Tinker REPL to poke at state
make tinker
>>> User::find(1)
>>> Cache::get('key')
>>> Redis::get('lamport:1')

# 4. Check the audit_logs table
make psql
>>> SELECT * FROM audit_logs ORDER BY occurred_at DESC LIMIT 20;
```

### 6.3 Database is in a weird state

```bash
make fresh               # wipe + reseed (destructive — dev only)
make db-backup           # backup first
make db-restore FILE=…   # restore from a backup
```

### 6.4 Offline write doesn't sync (PowerSync path)

```bash
curl http://localhost:8080/                            # healthcheck
make logs-api                                           # PowerSync errors mirror here
make psql                                               # inspect the bucket
>>> SELECT * FROM room_status_history ORDER BY changed_at DESC LIMIT 20;
make tinker                                             # verify the terminal token
>>> $token = PersonalAccessToken::find($terminal->token_id);
>>> $token && !$token->expires_at?->isPast();
```

### 6.5 Frontend is acting up

```bash
make logs-web
make shell-web          # then: pnpm typecheck / pnpm test / pnpm lint
```

### 6.6 Reset everything (when all else fails)

```bash
make nuke        # stop + remove containers, networks, volumes, images
make pull        # re-pull infra images
make build       # rebuild app images
make up          # cold start
make fresh       # wipe DB + reseed
```

---

## 7. FAQ

**Q: I'm on Windows. Do I have to use WSL?**
A: Strongly recommended. The Makefile uses bash syntax. `docker compose` itself works from PowerShell, but you'll save yourself a lot of pain with WSL 2.

**Q: The `make up` command takes 5 minutes the first time. Is that normal?**
A: Yes. Docker is pulling 8 images and building 2. Subsequent starts are ~10 seconds.

**Q: How do I bypass Docker and run the API directly?**
A: `cd hotel-erp-api && composer install && php artisan serve`. You'll still need a local Postgres + Redis — the easiest is to run only the `infra-*` services: `docker compose up -d infra-postgres infra-redis infra-powersync infra-minio infra-mailhog`.

**Q: PowerSync is throwing errors in dev. Is my offline feature broken?**
A: Not necessarily. The dev-mode PowerSync image is noisy. Look at the *content* of the error, not the existence of one. The healthcheck is at `http://localhost:8080/`.

**Q: Can I add a new npm / composer package?**
A: Yes — `cd hotel-erp-web && pnpm add <package>` or `cd hotel-erp-api && composer require <package>`. Add it to the right workspace and justify it in the PR body.

**Q: Where's the API health check / OpenAPI spec?**
A: Health: `GET /api/v1/health` returns `{"status":"ok","timestamp":"..."}`. OpenAPI: served at `http://localhost:8000/docs` in dev, generated from controller annotations, canonical file in `hotel-erp-api/storage/api-docs/openapi.yaml` (wiring in Phase 0.B).

**Q: A spec requirement contradicts an ADR. Who wins?**
A: The spec. ADRs document how we implement the spec. If the spec is wrong, we update the spec and write a new ADR.

**Q: A teammate's PR has business logic in the controller. What do I do?**
A: Reject the PR in review with a clear comment pointing at the pattern in `AGENTS.md` (FormRequest → DTO → Action → Resource). Be specific about which lines need to move.

**Q: I found a security issue. Where do I report it?**
A: Privately, to the orchestrator (or the project owner). Don't open a public issue. Then write an ADR if the fix is architectural.

**Q: I need to add a new env var, a new bounded context, or a new migration on a locked DB. How?**
A: Env var: add to `docker-compose.yml` + the relevant `.env.example` + `docs/architecture/`. Bounded context: stop, discuss with the orchestrator, write an ADR, **then** code the skeleton. Locked DB: check `SELECT * FROM pg_stat_activity WHERE state = 'active'` in psql, or restart with `make down && make up && make migrate`.

**Q: How do I see which version of Laravel / Next.js / Node is in the stack?**
A: Locked per ADR-0001: PHP 8.3 + Laravel 12.x, Next.js 15 + TypeScript 5, Node 22 LTS, PostgreSQL 16, Redis 7. Exact patch versions live in the Dockerfile + `package.json` + `composer.json` of each sibling repo.

---

## 8. Where to go next

- **Want to ship a feature?** Read [`AGENTS.md`](../AGENTS.md), then check the project board for the current Phase 0 slice.
- **Want to understand the architecture?** Read the 12 ADRs in [`docs/decisions/`](../docs/decisions/) — start with 0001, 0002, 0003, 0004, 0005.
- **Want to write a module brief?** Read another brief in [`docs/modules/`](../docs/modules/) and follow the same structure.
- **Want to write a runbook?** See [`docs/architecture/`](../docs/architecture/) for the template.
- **Want to ship faster?** Run `make help`, keep `AGENTS.md` open in a tab, and use `make tinker` liberally.

Welcome to the team.
