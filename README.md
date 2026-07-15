# Hotel ERP — Local Dev Stack

Multi-tenant hotel management SaaS — Laravel 12 API + Next.js 15 back-office.

## Quick start

```bash
# Windows
.\up.bat

# macOS / Linux / WSL
./up.sh
```

The launcher:
1. Verifies Docker is up (auto-starts Docker Desktop on Windows/macOS if not).
2. Builds any missing images (idempotent — re-runs are fast).
3. Brings up the full stack: Postgres, Redis, MinIO, MailHog, API (Laravel + nginx + supervisord), Web (Next.js dev).
4. Waits for all healthchecks (up to 5 min).
5. Prints the access URLs.

## Access URLs (after `up.bat` / `up.sh`)

| Service            | URL                                       | Credentials                  |
| ------------------ | ----------------------------------------- | ---------------------------- |
| Back-office web    | http://localhost:3000                     | (login via seeded admin)     |
| API (Laravel)      | http://localhost:8000                     | (Sanctum token)              |
| API health         | http://localhost:8000/api/v1/health       | (public)                     |
| Postgres           | localhost:5432                            | `postgres` / `postgres`      |
| App DB user        | (DB: `hotel_erp`)                         | `app_user` / `app_user_password` |
| Redis              | localhost:6379                            | (no auth, dev only)          |
| MinIO console      | http://localhost:9001                     | `min-admin` / `min-admin-password` |
| MailHog            | http://localhost:8025                     | (catch-all SMTP)             |

## Useful commands

```bash
# Tail logs of all services
.\up.bat --logs        # or ./up.sh --logs

# Rebuild images (after editing Dockerfiles or package.json)
.\up.bat --build

# Stop everything (keeps DB data)
.\up.bat --down

# NUCLEAR: stop + delete all volumes (DB data)
.\up.bat --wipe
```

## Architecture

```
┌─────────────┐    ┌─────────────┐    ┌─────────────┐
│  Next.js    │ -> │   Laravel   │ -> │  PostgreSQL │
│  (web:3000) │    │  (api:8000) │    │  (pg:5432)  │
└─────────────┘    └─────────────┘    └─────────────┘
                       │      │
                       v      v
                  ┌─────┐  ┌──────┐
                  │Redis│  │MinIO │
                  │:6379│  │:9000 │
                  └─────┘  └──────┘
```

- **`web`** — Next.js 15 dev server (hot reload via Docker volume mount in dev).
- **`api`** — Laravel 12 + PHP 8.3-fpm + nginx + supervisord (orchestrates php-fpm, horizon, reverb, scheduler).
- **`postgres`** — PostgreSQL 16 with RLS (Row-Level Security) per ADR-0002.
- **`redis`** — Cache, queues (Horizon), broadcasting (Reverb), Lamport counters (ADR-0004).
- **`minio`** — S3-compatible object storage for documents, images, PDFs.
- **`mailhog`** — Local SMTP catch-all for dev emails.

## Troubleshooting

### Docker Desktop is not running

The launcher auto-starts Docker Desktop on Windows/macOS. If it fails:
- **Windows**: Open `Docker Desktop` from the Start menu manually, wait for the icon to stop animating, then re-run `.\up.bat`.
- **macOS**: Open `Docker Desktop` from Applications, wait for the menu bar icon to stop animating, then re-run `./up.sh`.
- **Linux**: `sudo systemctl start docker`.

### Port already in use

If port 3000, 5432, 6379, 8000, 9000, or 8025 is already taken:
```bash
# Find what's using the port (Windows)
netstat -ano | findstr :3000
# Find what's using the port (macOS/Linux)
lsof -i :3000
```

Stop the conflicting process, or change the port in `docker-compose.yml`.

### Container keeps restarting

Check the logs:
```bash
docker compose logs --no-color hotel-erp-api
docker compose logs --no-color hotel-erp-web
```

Common causes:
- **Port conflict** — see above.
- **Out of memory** — Next.js dev compile needs ~2 GB. The web service is capped at 2 GB in `docker-compose.yml`. Bump `mem_limit` if you have RAM to spare.
- **Stale `.next` cache** — `docker compose restart hotel-erp-web`.

### Reset everything

```bash
.\up.bat --wipe        # or ./up.sh --wipe
```

This deletes all volumes (Postgres data, Redis cache, MinIO buckets). Next `.\up.bat` rebuilds from scratch.

## What's NOT in this dev stack

- **PowerSync** (offline sync service) is intentionally disabled. The journeyapps/powersync-service Open Edition image only supports MongoDB or internal storage, not Postgres. Re-enabling PowerSync is a future task (Phase 1+).
- **Production hardening** — supervisord + non-root user, separate Dockerfile for prod images, secrets management, etc. See `AGENTS.md` §Phase 0.C for the production roadmap.
- **TLS** — dev stack uses HTTP only. Put a reverse proxy (Caddy, Traefik) in front for prod.

## Module status

See `AGENTS.md` and the audit reports in `C:\Users\GLC\.mavis\plans\plan_120499b4\` for the current Vol.1 module coverage (M1 establishments, M2 rooms, M3 categories, M4 auth, M5 integrations, M6 configuration, M7 subscriptions, M16 maintenance).
