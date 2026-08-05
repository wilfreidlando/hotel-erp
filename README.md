# Hotel ERP — Docker infrastructure

> Multi-tenant, offline-first hotel management SaaS — production-grade
> Docker Compose stack.
> Architecture approach: **un compose par projet** (api + web sont
> déployables indépendamment sur des serveurs différents) + un
> orchestrateur `docker-compose.local.yml` à la racine pour le dev local.

| Architecture decisions | Operational runbooks |
|------------------------|------------------------|
| `docs/decisions/` (ADR-0001 → 0030) | `docs/operations/docker.md` |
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
docker compose -f docker-compose.local.yml up -d --wait

# 3. Vérifier la santé
docker compose -f docker-compose.local.yml ps
curl http://localhost:8000/up

# 4. Migrations + seeders (optionnel)
docker compose -f docker-compose.local.yml exec cpf_local_api php artisan migrate --force
docker compose -f docker-compose.local.yml exec cpf_local_api php artisan db:seed --force
```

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
├── docker-compose.local.yml      ← orchestrateur dev (combine API + Web + infra)
├── .env.local                      ← secrets dev (gitignored)
├── Makefile                        ← commandes ops (up/down/migrate/...)
│
├── hotel-erp-api/                 ← projet API autonome
│   ├── Dockerfile                  ← image API (PHP 8.3-FPM, 2 stages)
│   ├── docker-compose.yml           ← API standalone (server API prod)
│   ├── docker-compose.local.yml     ← inclus dans l'orchestrateur
│   ├── .env.prod.example            ← template prod
│   ├── docker/                      ← php.ini, nginx, postgres, redis, entrypoint
│   └── app/, config/, database/, ... (Laravel)
│
└── hotel-erp-web/                 ← projet Web autonome
    ├── Dockerfile                  ← image Web (Node 20 / Next.js)
    ├── docker-compose.yml           ← Web standalone (server web prod)
    ├── docker-compose.local.yml     ← inclus dans l'orchestrateur
    ├── .env.prod.example            ← template prod
    └── apps/, packages/ ...         (Next.js monorepo)
```

## Topologie des services (dev local)

```
                        Réseau local (hotel-erp-local)
   ┌────────────────────────────────────────────────────────────────┐
   │                                                                │
   │   ── Backend Laravel ──                                       │
   │   cpf_local_api        (php artisan serve)  port 8000 → host    │
   │   cpf_local_worker     (queue:work)        ─                   │
   │   cpf_local_scheduler  (schedule:work)     ─                   │
   │   cpf_local_reverb     (WebSocket)         port 8081 → host    │
   │                                                                │
   │   ── Frontend Next.js ──                                       │
   │   cpf_local_web        (next dev)          port 3000 → host    │
   │                                                                │
   │   ── Infra ──                                                  │
   │   cpf_local_postgres   (PostgreSQL 16)     port 5432 → host    │
   │   cpf_local_redis      (Redis 7)           port 6379 → host    │
   │   cpf_local_minio      (S3 émulateur)       ports 9000-9001      │
   │   cpf_local_mailhog    (catch-all SMTP)    ports 1025, 8025    │
   │                                                                │
   └────────────────────────────────────────────────────────────────┘
```

**Aucun port n'est publié sur le host loopback en production.** En dev,
uniquement sur 127.0.0.1 (cf. `docker-compose.local.yml`).

## Choix techniques notables

| Décision | Raison | Doc |
|----------|--------|-----|
| **Un compose par projet** (api + web) | Déploiement indépendant sur serveurs différents | [operations/docker.md](docs/operations/docker.md) |
| **`php artisan serve` en dev** (pas PHP-FPM) | PHP-FPM a des problèmes de socket/permissions sur bind-mount Windows ; en prod le filesystem Linux natif résout ça | [operations/troubleshooting.md](docs/operations/troubleshooting.md) |
| **`cpf_*` naming convention** | Héritée du projet de référence (Centre de Formation), évite les collisions entre stacks | - |
| **Volumes minimaux** | postgres-data, redis-data, minio-data, vendor (anon), storage (anon) | [operations/docker.md](docs/operations/docker.md) |
| **Aucun port publié en prod** | Le reverse proxy externe est le seul listener (cf. spec) | - |
| **Pas de profil `dev` dans les composes** | La séparation dev/prod se fait par FICHIER (`.yml` différent) | - |

## Commandes utiles (via Makefile)

```bash
# Lifecycle
make up ENV=local          # start all
make down ENV=local        # stop
make build ENV=local       # rebuild images
make logs ENV=local        # tail logs
make ps ENV=local         # status

# Laravel
make migrate ENV=local    # run migrations
make seed ENV=local       # run seeders
make tinker ENV=local     # open tinker
make shell ENV=local      # shell in container

# Database
make db-backup ENV=local  # pg_dump + retention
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