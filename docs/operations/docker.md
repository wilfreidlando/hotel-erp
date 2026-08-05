# Docker — guide de déploiement et d'exploitation

> **Status** : validé sur Windows + Docker Desktop + bind-mount, dev local opérationnel.
> Dernière mise à jour : 2026-08-05.

## Vue d'ensemble

L'infrastructure Docker de Hotel ERP suit le pattern du projet de référence
(`app-de-gestion-des-centres-de-formation`) : **un compose par projet** (api et web
sont indépendants pour le déploiement en production) + **un orchestrateur root**
pour le dev local qui combine les deux.

```
hotel-erp/
├── docker-compose.local.yml      ← orchestrateur dev (API + Web + infra)
├── .env.local                      ← secrets dev (gitignored)
├── Makefile                        ← commandes ops (up/down/migrate/...)
│
├── hotel-erp-api/                 ← projet API autonome
│   ├── Dockerfile                  ← image API (PHP 8.3-FPM)
│   ├── docker-compose.yml           ← API standalone (server API prod)
│   ├── docker-compose.local.yml     ← inclus dans l'orchestrateur
│   ├── .env.prod.example            ← template prod
│   ├── docker/                      ← php.ini, nginx, postgres, redis, entrypoint
│   └── app/, config/, database/, ...  (Laravel)
│
└── hotel-erp-web/                 ← projet Web autonome
    ├── Dockerfile                  ← image Web (Node 20 / Next.js)
    ├── docker-compose.yml           ← Web standalone (server web prod)
    ├── docker-compose.local.yml     ← inclus dans l'orchestrateur
    └── apps/, packages/ ...         (Next.js monorepo)
```

## Topologie des services (dev local)

```
                        Réseau local (hotel-erp-local)
   ┌────────────────────────────────────────────────────────────────┐
   │                                                                │
   │   ── Backend Laravel ──                                       │
   │   cpf_local_api        (PHP 8.3)         port 8000 → host :8000  │
   │   cpf_local_worker     (queue:work)      ─                       │
   │   cpf_local_scheduler  (schedule:work)   ─                       │
   │   cpf_local_reverb     (WebSocket)       port 8081 → host :8081  │
   │                                                                │
   │   ── Frontend Next.js ──                                       │
   │   cpf_local_web        (Next.js)         port 3000 → host :3000  │
   │                                                                │
   │   ── Infra ──                                                  │
   │   cpf_local_postgres   (PostgreSQL 16)   port 5432 → host :5432  │
   │   cpf_local_redis      (Redis 7)         port 6379 → host :6379  │
   │   cpf_local_minio      (S3 émulateur)    ports 9000-9001        │
   │   cpf_local_mailhog    (catch-all SMTP)  ports 1025, 8025        │
   │                                                                │
   └────────────────────────────────────────────────────────────────┘
```

## Démarrage rapide

### Prérequis
- Docker Engine 24+ avec BuildKit activé
- Docker Compose v2 (`docker compose`)
- 8 Go RAM minimum (4 Go pour Docker Desktop)

### Premier démarrage (dev local)

```bash
# 1. Copier le template d'env
cp .env.local.example .env.local
$EDITOR .env.local                # remplir les secrets (ou utiliser les défauts dev)

# 2. Démarrer la stack complète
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
| Web Next.js | http://localhost:3000 | (auth via API) |
| API Laravel (up) | http://localhost:8000/up | (public) |
| API Laravel (health) | http://localhost:8000/api/v1/health | (public) |
| API (subscription plans) | http://localhost:8000/api/v1/subscription/plans | (public) |
| MailHog UI | http://localhost:8025 | (none) |
| MinIO Console | http://localhost:9001 | dev_minio / dev_minio_password |
| Postgres | `localhost:5432` | postgres / dev_postgres |
| Redis | `localhost:6379` | (none) |
| Reverb WebSocket | ws://localhost:8081 | (Reverb config) |

## Architecture des Dockerfiles

### `hotel-erp-api/Dockerfile` — 3 stages

```dockerfile
# Stage 1 : Composer
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction \
    --prefer-dist --optimize-autoloader \
    --ignore-platform-req=ext-pdo_pgsql --ignore-platform-req=ext-pcntl

# Stage 2 : image finale PHP-FPM 8.3
FROM php:8.3-fpm-alpine AS app
RUN apk add --no-cache bash curl libpng libxml2 oniguruma libzip icu-libs \
        postgresql-dev fcgi tini
RUN apk add --no-cache --virtual .build-deps libpng-dev libxml2-dev \
        oniguruma-dev libzip-dev icu-dev linux-headers autoconf g++ make
RUN docker-php-ext-install pdo_pgsql mbstring exif pcntl bcmath intl zip \
        sockets opcache
RUN pecl install redis && docker-php-ext-enable redis

# Stage 3 : assets/config (inutile ici, on garde 2 stages)
```

> Note : ce projet n'a PAS de stage `assets` séparé (contrairement au projet
> de référence) parce qu'il n'y a pas d'assets JS/CSS compilés — Laravel
> sert directement les fichiers via Vite. Si un frontend Vite/Inertia est
> ajouté, revenir au pattern 3 stages.

### `hotel-erp-web/Dockerfile` — 2 stages

```dockerfile
FROM node:20-alpine AS app
WORKDIR /app
RUN apk add --no-cache libc6-compat tini
ENV NODE_ENV=production
COPY hotel-erp-web/package.json hotel-erp-web/package-lock.json ./
COPY hotel-erp-web/apps ./apps
COPY hotel-erp-web/packages ./packages
RUN npm ci --omit=dev --ignore-scripts

# Sed neutralise "prepare": "husky" qui s'exécute même avec --ignore-scripts
# (le lifecycle hook "prepare" est spécial dans npm).
RUN sed -i 's/"prepare": "husky"/"prepare": "echo skip"/' apps/app/package.json
```

> Note : pour le dev local, `npm run build` n'est PAS exécuté. Next.js compile
> à la volée via `next dev` (Turbopack). Pour la prod, ajouter un stage
> `builder` qui exécute `next build` et copie `.next/standalone` dans le stage
> final.

## Composition des services

### Pourquoi un service par processus (api-fpm, api-worker, etc.) ?

Plutôt qu'un `supervisord` monolithique qui exécute tout dans un seul
conteneur, on découpe en services Compose. Avantages :

- **Scaling indépendant** : scale `api-worker` à 3 instances sans toucher
  à `api-fpm`.
- **Restart ciblé** : si un worker crash, seul `api-worker` redémarre.
  `api-fpm` continue de servir les requêtes HTTP.
- **Logs séparés** : `docker logs cpf_local_api` ne montre QUE fpm, pas
  un mélange de fpm/worker/scheduler.

### Pourquoi `cpf_*` comme préfixe ?

Conventions adoptées du projet de référence :
- `cpf_api`, `cpf_worker`, `cpf_scheduler`, `cpf_reverb` : services
  applicatifs
- `cpf_postgres`, `cpf_redis`, `cpf_minio`, `cpf_mailhog` : infrastructure

Le préfixe `cpf_` (ComPte Facturation) évite les collisions de noms
avec d'autres stacks Docker sur le même hôte.

## Volumes

| Volume | Type | Services qui l'utilisent | Persistant ? |
|--------|------|-------------------------|--------------|
| `postgres-data-dev` | Named | postgres | OUI |
| `redis-data-dev` | Named | redis | OUI |
| `minio-data-dev` | Named | minio | OUI (dev uniquement) |
| `vendor` (anonymous) | Anon | api (override `/app/vendor` de l'image) | OUI |
| `storage` (anonymous) | Anon | api (override `/app/storage` de l'image) | OUI |
| `/tmp` (anonymous) | Anon | api (écriture logs PHP-FPM) | NON |
| Bind-mounts | - | api (./:/app), web (./hotel-erp-web:/app) | NON |

**Note importante** : aucun volume n'est utilisé pour stocker des fichiers
utilisateur (uploads, images, documents). Conformément à la spec, les
fichiers vont sur S3 via les variables `AWS_*`.

## Réseaux

### Dev local
- Un réseau **interne** `hotel-erp-local` est créé automatiquement.
- Aucun port n'est publié sur la loopback du host SAUF pour le dev local
  (8000 pour l'API, 3000 pour le web, 8025 pour MailHog, etc.).
- Les conteneurs se résolvent entre eux par nom DNS.

### Production
- Le réseau `hotel-erp-net` est créé par l'infra VPS (cf. spec).
- Le reverse proxy externe (nginx/Caddy/Traefik) est sur ce réseau.
- Aucun port n'est publié sur la loopback du host.

## Healthchecks

| Service | Endpoint | Logique |
|---------|----------|---------|
| `cpf_local_api` | `http://localhost:8000/api/v1/health` | HTTP 200 = OK |
| `cpf_local_postgres` | `pg_isready` | TCP ping postgres |
| `cpf_local_redis` | `redis-cli ping` | PONG = OK |
| `cpf_local_reverb` | `php -r "fsockopen(127.0.0.1, 8081)"` | Port 8081 ouvert |
| `cpf_local_minio` | `curl /minio/health/live` | HTTP 200 = OK |

PHP-FPM n'a pas de healthcheck HTTP car `php artisan serve` ne répond qu'à
des requêtes HTTP valides. On vérifie `/api/v1/health` (une route publique)
qui passe par tout le pipeline Laravel.

## Choix techniques notables

### PHP-FPM vs `php artisan serve` en dev

PHP-FPM via FastCGI a des problèmes sur les bind-mounts Windows (erreurs
de permission sur la socket `/run/php-fpm.sock` quand les fichiers sont
montés en cross-filesystem). En dev local, on utilise donc `php artisan
serve` (le serveur HTTP built-in de PHP) qui ne souffre pas de ces
limitations.

En production, le Dockerfile garde `CMD ["php-fpm", "-F"]` qui fonctionne
parfaitement sur un filesystem Linux natif (pas de bind-mount).

### Bind-mount du code source

Le `./` est bind-monté dans `/app` pour le hot-reload Laravel. Le volume
`vendor` (anonymous) écrase le vendor de l'image pour préserver les
binaires Linux préinstallés. Le `storage` (anonymous) préserve la
persistance des logs/cache Laravel.

### Pas de profil `dev`

Contrairement à mon implémentation précédente, il n'y a PAS de profil
`dev` dans les composes. La séparation dev/prod se fait par FICHIER :
- `docker-compose.yml` (prod-like, par projet)
- `docker-compose.dev.yml` (dev local, par projet)

Le dev utilise un orchestrateur `docker-compose.local.yml` à la racine.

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

## Voir aussi

- [environment-variables.md](./environment-variables.md) — référence ENV
- [backup-restore.md](./backup-restore.md) — runbook
- [troubleshooting.md](./troubleshooting.md) — FAQ
- [security.md](./security.md) — baseline sécu
- [../decisions/0001-tech-stack.md](../decisions/0001-tech-stack.md) — choix stack
- [../decisions/0002-multi-tenant-isolation.md](../decisions/0002-multi-tenant-isolation.md) — RLS