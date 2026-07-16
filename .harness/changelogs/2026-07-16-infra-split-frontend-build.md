# Changelog — 2026-07-16 — Infra split + frontend build fix

## Infrastructure (DevOps)

**Senior DevOps split**: the project is now deployable as **two independent
artifacts**, each with its own docker-compose project, deployable on
different hosts. The `docker-compose.yml` at the repo root is now a
**marker only** (no services of its own) — it documents the layout
and points to the two real compose files.

```
hotel-erp/
├── docker-compose.yml          # marker + Makefile-friendly entry point
├── docker-compose.api.yml      # BACKEND project (api + all shared infra)
├── docker-compose.web.yml      # FRONTEND project (Next.js only)
├── hotel-erp-api/               # Laravel 12 backend (git submodule would be ideal)
└── hotel-erp-web/              # Next.js 15 frontend (git submodule would be ideal)
```

### `docker-compose.api.yml` (the BACKEND project)

Brings up everything the Laravel API needs:

| Service | Port | Role |
|---|---|---|
| `infra-postgres` | 5432 | Primary data store, RLS-enforced |
| `infra-redis` | 6379 | Cache, queues, broadcasting, Lamport counters |
| `infra-mongo` | 27017 | PowerSync bucket storage |
| `infra-powersync` | 8080 | Offline-first sync service |
| `infra-minio` | 9000/9001 | S3-compatible object storage |
| `infra-minio-bootstrap` | — | One-shot bucket creation |
| `infra-mailhog` | 1025/8025 | Local SMTP catch-all |
| `api` | 8000 | Laravel 12 + PHP 8.3-fpm |

### `docker-compose.web.yml` (the FRONTEND project)

Brings up **only** the Next.js web app:

| Service | Port | Role |
|---|---|---|
| `web` | 3000 | Next.js 15 dev server |

The web connects to the API via:
- `NEXT_PUBLIC_API_BASE_URL` env (default `http://api:8000/api/v1` when on
  the same Docker network, override via `.env` for cross-host deploys)
- `NEXT_PUBLIC_POWERSYNC_URL` env (default `http://infra-powersync:8080`)

Both networks join the shared `hotel-erp-net` external network. To run
the web on a separate host, override `API_URL` and `POWERSYNC_URL` in
a `.env` file:

```sh
API_URL=https://api.staging.hotel-erp.com/api/v1
POWERSYNC_URL=https://sync.staging.hotel-erp.com
docker compose -f docker-compose.web.yml --env-file .env up -d
```

### Frontend build fix (the actual `Failed to compile`)

- `apps/app/tailwind.config.ts` referenced `require("tailwindcss-animate")`
  but the package was **not declared in `package.json`**. Removed the
  plugin reference — we use only 3 custom animations (defined as plain
  CSS keyframes in `app/globals.css`): `sheet-in`, `shimmer`,
  `terminal-progress`. Adding `tailwindcss-animate` would balloon the
  CSS bundle for utilities the codebase never uses.
- Rebuilt the web image (`docker compose -f docker-compose.web.yml build
  web`) so the new tailwind config is baked in. **Compile is now green
  end-to-end** (verified with `wget http://localhost:3000/login` →
  200, full HTML response).
- Removed three empty `legacy/`, `new/`, `styles/` directories left
  over from an earlier migration. The frontend tree is now 100%
  intentional: `app/{auth,backoffice,terminal}`, `components/{ui,...}`,
  `hooks/{queries,mutations}`, `lib/{api-client,repositories,query-client}`.

## Why no volume mounts in `docker-compose.web.yml`

The previous iteration tried to bind-mount `apps/app` and `packages/`
for hot-reload. This broke `pnpm install` because pnpm creates
`node_modules` as symlinks that point into the image's pnpm store
(virtual filesystem path). When the host (Windows) bind-mounts
`apps/app` into the container, those symlinks become broken (the
image's pnpm store path doesn't exist in the host's filesystem).

The current dev workflow is:
1. Edit code on the host.
2. `docker compose -f docker-compose.web.yml build web && docker
   compose -f docker-compose.web.yml up -d` to pick up changes.
3. For instant hot-reload, run `pnpm dev` directly on the host (the
   `apps/app` workspace is a self-contained Next.js project that works
   outside Docker too).

This matches how production runs (image is the artifact) and avoids
the symlink mismatch entirely. A future iteration can switch to
`docker buildx` with file-watchers for instant rebuilds.

## Verification

```
$ docker exec hotel-erp-web wget -qO- http://localhost:3000/login | head -1
<!DOCTYPE html><html lang="fr"><head>...

$ docker exec hotel-erp-web wget -qO- http://api:8000/api/v1/health
{"data":{"status":"ok","service":"hotel-erp-api"},"meta":{"request_id":"..."}}
```

The web resolves `api` over the shared Docker network, hits the
Laravel backend, and the `ADR-0005` envelope comes back green.

## Open the app

**URL: `http://localhost:3000`**

- `/login` — sign in as `admin@hotel-erp.local` / `admin`
- `/dashboard` — back-office dashboard
- `/(backoffice)/brands`, `/(backoffice)/establishments`, `/(backoffice)/rooms`,
  `/(backoffice)/policies` — all hooked to the API and ready
- `/(terminal)/reception`, `/(terminal)/housekeeping` — terminal PWA
  (offline-ready; falls back to HTTP if PowerSync is down)
- `/(auth)/login` — auth pages (FR + EN)
