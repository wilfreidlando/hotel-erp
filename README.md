# Hotel ERP — Docker infrastructure

> Multi-tenant, offline-first hotel management SaaS — production-grade
> Docker Compose stack, quatre environnements (local, dev, staging, prod).
> Architecture approach : **un compose par projet** (api + web sont
> déployables indépendamment sur des serveurs différents) + deux
> orchestrateurs racine — `docker-compose.local.yml` pour le dev local,
> `docker-compose.deploy.yml` pour dev/staging/prod (ADR-0047).

| Architecture decisions | Operational runbooks |
|------------------------|------------------------|
| `docs/decisions/` (ADR-0001 → 0047+) | `docs/operations/docker.md` |
| `docs/architecture/` | `docs/operations/environment-variables.md` |
| | `docs/operations/backup-restore.md` |
| | `docs/operations/troubleshooting.md` |
| | `docs/operations/security.md` |

## Quickstart

### Prérequis
- Docker Engine 24+ avec BuildKit activé
- Docker Compose v2 (`docker compose`)
- 8 Go RAM minimum (4 Go pour Docker Desktop)

### Premier démarrage (dev local)

```bash
# 1. Copier le template d'env
cp .env.local.example .env.local

# 2. Démarrer la stack complète (API + Web + infra)
docker compose -f docker-compose.local.yml --env-file .env.local up -d --wait

# 3. Vérifier la santé
docker compose -f docker-compose.local.yml ps
curl http://localhost:8000/up

# 4. Migrations + seeders (optionnel)
docker compose -f docker-compose.local.yml exec hotel-erp-local-api php artisan migrate --force
docker compose -f docker-compose.local.yml exec hotel-erp-local-api php artisan db:seed --force
```

Pour dev/staging/prod, voir [docs/operations/docker.md](docs/operations/docker.md#premier-déploiement-dev--staging--prod) — le cycle est `make network-init ENV=<env>` puis `make deploy ENV=<env>`.

### URLs locales

| Service | URL | Identifiants |
|---------|-----|--------------|
| **Web Next.js** | http://localhost:3000 | (auth via API) |
| **API Laravel (health)** | http://localhost:8000/up | (public) |
| **API (subscription plans)** | http://localhost:8000/api/v1/subscription/plans | (public) |
| **MailHog UI** | http://localhost:8025 | (none) |
| **MinIO Console** | http://localhost:9001 | dev_minio / dev_minio_password |
| **PostgreSQL** | `localhost:5432` | postgres / dev_postgres |
| **Redis** | `localhost:6379` | (none) |
| **Reverb WebSocket** | ws://localhost:8081 | - |

## Architecture

```
hotel-erp/
├── docker-compose.local.yml      ← orchestrateur DEV LOCAL (combine API + Web + infra)
├── docker-compose.deploy.yml     ← orchestrateur DEV/STAGING/PROD (include des 2 composes projet)
├── .env.local                      ← secrets dev local (gitignored)
├── Makefile                        ← commandes ops (up/down/migrate/deploy/...)
│
├── hotel-erp-api/                 ← projet API autonome
│   ├── Dockerfile                  ← image API (PHP 8.3-FPM, 2 stages)
│   ├── docker-compose.yml           ← API — utilisé en local (via include) ET dev/staging/prod
│   ├── docker-compose.local.yml     ← spécifique dev local
│   ├── .env.dev.example / .env.staging.example / .env.prod.example
│   ├── docker/                      ← php.ini, nginx, postgres, redis, entrypoint
│   └── app/, config/, database/, ... (Laravel)
│
└── hotel-erp-web/                 ← projet Web autonome
    ├── Dockerfile                  ← image Web (Node 20 / Next.js)
    ├── docker-compose.yml           ← Web — utilisé en local (via include) ET dev/staging/prod
    ├── docker-compose.local.yml     ← spécifique dev local
    ├── .env.dev.example / .env.staging.example / .env.prod.example
    └── apps/, packages/ ...         (Next.js monorepo)
```

## Topologie des services (dev local)

```
                        Réseau local (hotel-erp-local)
   ┌────────────────────────────────────────────────────────────────┐
   │                                                                │
   │   ── Backend Laravel ──                                       │
   │   hotel-erp-local-api        (php artisan serve)  port 8000 → host │
   │   hotel-erp-local-worker     (queue:work)        ─                 │
   │   hotel-erp-local-scheduler  (schedule:work)     ─                 │
   │   hotel-erp-local-reverb     (WebSocket)         port 8081 → host  │
   │                                                                │
   │   ── Frontend Next.js ──                                       │
   │   hotel-erp-local-web        (next dev)          port 3000 → host  │
   │                                                                │
   │   ── Infra ──                                                  │
   │   hotel-erp-local-postgres   (PostgreSQL 16)     port 5432 → host  │
   │   hotel-erp-local-redis      (Redis 7)           port 6379 → host  │
   │   hotel-erp-local-minio      (S3 émulateur)       ports 9000-9001  │
   │   hotel-erp-local-mailhog    (catch-all SMTP)    ports 1025, 8025  │
   │                                                                │
   └────────────────────────────────────────────────────────────────┘
```

En dev/staging/prod : mêmes services partout (`api-fpm`, `api-nginx`,
`api-worker`, `api-scheduler`, `api-reverb`, `postgres`, `redis`, `web`),
distingués par le nom de projet Compose (`-p hotel-erp-<env>`) et
exposés via `nginx-proxy` — voir [docs/operations/docker.md](docs/operations/docker.md#topologie-des-services-dev--staging--prod).

**Aucun port n'est publié sur le host loopback en production.** En dev,
uniquement sur 127.0.0.1 (cf. `docker-compose.local.yml`).

## Choix techniques notables

| Décision | Raison | Doc |
|----------|--------|-----|
| **Un compose par projet** (api + web) | Déploiement indépendant sur serveurs différents | [operations/docker.md](docs/operations/docker.md) |
| **`php artisan serve` en dev** (pas PHP-FPM) | PHP-FPM a des problèmes de socket/permissions sur bind-mount Windows ; en prod le filesystem Linux natif résout ça | [operations/troubleshooting.md](docs/operations/troubleshooting.md) |
| **`hotel-erp-local-*` en local seulement** | Nom fixe sûr (un poste dev n'héberge jamais deux environnements). En dev/staging/prod, aucun nom codé en dur — le nom de projet Compose (`-p hotel-erp-<env>`) fait le travail | [decisions/0047-infra-multi-environnements.md](docs/decisions/0047-infra-multi-environnements.md) |
| **Volumes minimaux** | postgres-data, redis-data, minio-data, vendor (anon), storage (anon) | [operations/docker.md](docs/operations/docker.md) |
| **Aucun port publié en dev/staging/prod** | `nginx-proxy` (externe, déjà en exploitation) est le seul listener | [operations/security.md](docs/operations/security.md) |
| **Deux topologies, pas quatre fichiers** | `docker-compose.local.yml` (poste dev) et `docker-compose.deploy.yml` (dev/staging/prod, `include:` des composes projet) — jamais un fichier compose par environnement | [decisions/0047-infra-multi-environnements.md](docs/decisions/0047-infra-multi-environnements.md) |

## Commandes utiles (via Makefile)

`ENV` accepte `local|dev|staging|prod` (défaut : `prod`).

```bash
# Lifecycle
make up ENV=dev              # start all
make down ENV=dev            # stop
make build ENV=dev           # rebuild images API + web
make logs ENV=dev            # tail logs

# Laravel
make migrate ENV=dev         # run migrations
make seed ENV=dev            # run seeders
make tinker ENV=dev          # open tinker
make shell ENV=dev           # shell in container

# Déploiement / réseau / santé
make network-init ENV=dev    # provisionne le réseau Docker (une fois)
make deploy ENV=dev          # backup → build → rolling up
make healthcheck ENV=dev     # vérifie l'API depuis l'intérieur du réseau
make db-backup ENV=dev       # pg_dump + rétention 7j
```

## Documentation opérationnelle

- **[`docs/operations/docker.md`](docs/operations/docker.md)** — guide complet de déploiement
- **[`docs/operations/environment-variables.md`](docs/operations/environment-variables.md)** — référence de chaque variable
- **[`docs/operations/backup-restore.md`](docs/operations/backup-restore.md)** — runbook DRP
- **[`docs/operations/troubleshooting.md`](docs/operations/troubleshooting.md)** — FAQ
- **[`docs/operations/security.md`](docs/operations/security.md)** — baseline sécurité

## Conventions de contribution

- **Branch names** : `feat/<scope>/<short-desc>`, `fix/<scope>/<short-desc>`
- **Conventional commits** : `feat(api): …`, `fix(web): …`
- **Changements Docker** :
  - Pas de secrets dans les images (BuildKit `--mount=type=secret` si besoin)
  - Même image utilisable en dev ET prod
  - USER non-root (uid 1000/1001)
  - Healthcheck exposé
- **Voir `AGENTS.md`** pour les règles d'ingénierie complètes.

## License

Proprietary. © 2026 Hotel ERP.