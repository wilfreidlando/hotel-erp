# Docker — guide de déploiement et d'exploitation

> **Status** : validé sur Windows + Docker Desktop + bind-mount, dev local opérationnel.
> Refonte multi-environnements (ADR-0047) : 2026-08-18.

## Vue d'ensemble

L'infrastructure Docker de Hotel ERP tient sur **deux topologies**, pas
quatre : `docker-compose.local.yml` pour le poste développeur (bind-mount,
hot-reload), `docker-compose.deploy.yml` pour dev/staging/prod (image
buildée, mêmes définitions de service partout). Les quatre environnements
se distinguent par le **nom de projet Compose** et le contenu de `.env`,
jamais par un fichier compose différent — voir [ADR-0047](../decisions/0047-infra-multi-environnements.md).

```
hotel-erp/
├── docker-compose.local.yml      ← orchestrateur DEV LOCAL (API + Web + infra)
├── docker-compose.deploy.yml     ← orchestrateur DEV/STAGING/PROD (include des 2 composes projet)
├── .env.local                      ← secrets dev local (gitignored)
├── Makefile                        ← commandes ops (up/down/migrate/deploy/...)
│
├── hotel-erp-api/                 ← projet API autonome (déployable seul)
│   ├── Dockerfile                  ← image API (PHP 8.3-FPM)
│   ├── docker-compose.yml           ← API — utilisé en local (via include) ET dev/staging/prod
│   ├── docker-compose.local.yml     ← spécifique dev local (bind-mount, artisan serve)
│   ├── .env.dev.example / .env.staging.example / .env.prod.example
│   ├── docker/                      ← php.ini, nginx, postgres, redis, entrypoint
│   └── app/, config/, database/, ...  (Laravel)
│
└── hotel-erp-web/                 ← projet Web autonome (déployable seul)
    ├── Dockerfile                  ← image Web (Node 20 / Next.js)
    ├── docker-compose.yml           ← Web — utilisé en local (via include) ET dev/staging/prod
    ├── docker-compose.local.yml     ← spécifique dev local (bind-mount, next dev)
    ├── .env.dev.example / .env.staging.example / .env.prod.example
    └── apps/, packages/ ...         (Next.js monorepo)
```

**Aucun `container_name:` codé en dur** dans `hotel-erp-api/docker-compose.yml`
ni `hotel-erp-web/docker-compose.yml` : les noms de *service* (`api-fpm`,
`api-nginx`, `web`, etc.) sont stables et identiques dans les trois
environnements ; c'est le nom de **projet** Compose (`-p hotel-erp-dev`,
`-p hotel-erp-staging`, `-p hotel-erp-prod`) qui assure leur unicité sur un
hôte qui en héberge plusieurs (dev et staging partagent le même VPS — D-063).

## Topologie des services (dev local)

```
                        Réseau local (hotel-erp-local)
   ┌────────────────────────────────────────────────────────────────┐
   │                                                                │
   │   ── Backend Laravel ──                                       │
   │   hotel-erp-local-api        (PHP 8.3)         port 8000 → host :8000  │
   │   hotel-erp-local-worker     (queue:work)      ─                       │
   │   hotel-erp-local-scheduler  (schedule:work)   ─                       │
   │   hotel-erp-local-reverb     (WebSocket)       port 8081 → host :8081  │
   │                                                                │
   │   ── Frontend Next.js ──                                       │
   │   hotel-erp-local-web        (Next.js)         port 3000 → host :3000  │
   │                                                                │
   │   ── Infra ──                                                  │
   │   hotel-erp-local-postgres   (PostgreSQL 16)   port 5432 → host :5432  │
   │   hotel-erp-local-redis      (Redis 7)         port 6379 → host :6379  │
   │   hotel-erp-local-minio      (S3 émulateur)    ports 9000-9001        │
   │   hotel-erp-local-mailhog    (catch-all SMTP)  ports 1025, 8025        │
   │                                                                │
   └────────────────────────────────────────────────────────────────┘
```

## Topologie des services (dev / staging / prod)

```
                    Réseau externe "nginx-proxy" (global au VPS, TLS)
                              │
              ┌───────────────┴────────────────┐
              │                                 │
        api-nginx (VIRTUAL_HOST)          web (VIRTUAL_HOST)
        api-reverb (VIRTUAL_HOST)               │
              │                                 │
   ┌──────────┴──────────────────────────────┐  │
   │   Réseau interne "hotel-erp-<env>-net"   │  │
   │   (distinct par environnement — D-063)   │◄─┘
   │                                          │
   │   api-fpm ── api-worker ── api-scheduler │
   │   postgres ── redis                      │
   └──────────────────────────────────────────┘
```

`postgres`, `redis`, `api-worker`, `api-scheduler` et `api-fpm` restent
strictement internes (aucun accès depuis `nginx-proxy`, surface minimale
conforme à [security.md](./security.md)). Seuls `api-nginx`, `api-reverb`
et `web` sont attachés aux DEUX réseaux.

Provisionnement (une fois par environnement, avant le premier déploiement) :

```bash
make network-init ENV=dev       # crée hotel-erp-dev-net
make network-init ENV=staging   # crée hotel-erp-staging-net (VPS de dev)
make network-init ENV=prod      # crée hotel-erp-prod-net (VPS dédié)
```

Le réseau `nginx-proxy` lui-même n'est **pas** créé par ce dépôt — il est
déjà en exploitation sur le VPS, partagé par toutes les applications qui y
tournent.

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
docker compose -f docker-compose.local.yml --env-file .env.local up -d --wait

# 3. Vérifier la santé
docker compose -f docker-compose.local.yml ps
curl http://localhost:8000/up

# 4. Migrations + seeders (optionnel)
docker compose -f docker-compose.local.yml exec hotel-erp-local-api php artisan migrate --force
docker compose -f docker-compose.local.yml exec hotel-erp-local-api php artisan db:seed --force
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

### Premier déploiement (dev / staging / prod)

```bash
# Sur le VPS cible, dans /opt/hotel-erp-<env> (un checkout par environnement)
cp hotel-erp-api/.env.<env>.example hotel-erp-api/.env && $EDITOR hotel-erp-api/.env
cp hotel-erp-web/.env.<env>.example hotel-erp-web/.env && $EDITOR hotel-erp-web/.env
# DOCKER_NETWORK doit avoir la MÊME valeur dans les deux .env, et être
# DISTINCTE de celle des autres environnements sur ce même VPS (D-063).

make network-init ENV=<env>
make deploy ENV=<env>     # backup (implicite) → build → rolling up
make migrate ENV=<env>
make healthcheck ENV=<env>
```

En pratique ce cycle est exécuté par `.gitlab-ci.yml` (stages `deploy-dev`,
`deploy-staging`, `deploy-prod`) — voir ce fichier pour le détail des
déclencheurs par branche.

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
- **Logs séparés** : `docker logs hotel-erp-local-api` ne montre QUE fpm, pas
  un mélange de fpm/worker/scheduler.

### Pourquoi `hotel-erp-local-*` en local, mais pas ailleurs ?

En **dev local uniquement**, les services portent un `container_name:`
préfixé `hotel-erp-local-*` (`hotel-erp-local-api`, `hotel-erp-local-postgres`,
etc.) — nom fixe, sûr ici car le poste d'un développeur n'héberge jamais
deux environnements du produit en parallèle. Renommé le 18 août 2026 :
ce préfixe était auparavant `cpf_local_*`, copié tel quel depuis un autre
projet (« ComPte Facturation ») sans jamais être adapté — exactement le
type d'erreur que cette refonte corrige.

En **dev/staging/prod**, aucun `container_name:` n'est codé en dur (ADR-0047) :
les noms de *service* (`api-fpm`, `postgres`, `web`...) sont stables et
partagés par les trois environnements, et c'est le **nom de projet Compose**
(`-p hotel-erp-<env>`) qui garantit l'unicité des conteneurs — condition
nécessaire puisque dev et staging cohabitent sur le même VPS (D-063).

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

### Dev / staging / prod

Deux réseaux externes, jamais confondus (ADR-0047 §3.4) :

| Réseau | Portée | Créé par | Contient |
|---|---|---|---|
| `hotel-erp-<env>-net` | Un par environnement — DISTINCT sur un VPS partagé (D-063) | `make network-init ENV=<env>` | Tous les services du projet |
| `nginx-proxy` | Global au VPS, partagé par toutes les applications qui y tournent | Déjà provisionné par l'infra VPS (hors dépôt) | `nginx-proxy` + son compagnon Let's Encrypt, et tout service exposé publiquement (`api-nginx`, `api-reverb`, `web`) |

- Seuls les services réellement exposés publiquement sont attachés au
  réseau `nginx-proxy`, en plus de leur réseau interne. `postgres`,
  `redis`, `api-worker`, `api-scheduler` n'y sont **jamais** attachés.
- Aucun port n'est publié sur la loopback du host en dev/staging/prod —
  seul `nginx-proxy` peut atteindre les services exposés, via le réseau
  Docker, jamais via `127.0.0.1`.
- `VIRTUAL_HOST` / `LETSENCRYPT_HOST` (portés par `.env`, un domaine par
  environnement) pilotent `nginx-proxy` : découverte et TLS automatiques,
  aucun certificat géré à la main.

## Healthchecks

| Service | Endpoint | Logique |
|---------|----------|---------|
| `hotel-erp-local-api` | `http://localhost:8000/api/v1/health` | HTTP 200 = OK |
| `hotel-erp-local-postgres` | `pg_isready` | TCP ping postgres |
| `hotel-erp-local-redis` | `redis-cli ping` | PONG = OK |
| `hotel-erp-local-reverb` | `php -r "fsockopen(127.0.0.1, 8081)"` | Port 8081 ouvert |
| `hotel-erp-local-minio` | `curl /minio/health/live` | HTTP 200 = OK |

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

### Pas de profil Compose `dev`/`staging`/`prod`

Il n'y a pas de profil Compose (`profiles:`) ni de fichier compose par
environnement au-delà de la séparation local / déploiement (ADR-0047). La
séparation se fait par FICHIER entre seulement deux cas :
- `docker-compose.local.yml` (racine) — poste développeur : bind-mount,
  `php artisan serve`, MailHog, MinIO.
- `docker-compose.deploy.yml` (racine) — dev/staging/prod : `include:` des
  composes standalone `hotel-erp-api/docker-compose.yml` et
  `hotel-erp-web/docker-compose.yml`, sans rien dupliquer.

Un fichier compose par environnement (`docker-compose.dev.yml`,
`docker-compose.staging.yml`...) a été tenté puis abandonné : il
reproduisait le vrai défaut structurel — plusieurs définitions de service
quasi identiques qui divergent avec le temps. C'est précisément ce pattern
qui avait laissé `docker-compose.dev.yml` référencé par le Makefile et la
CI sans jamais être écrit.

## Commandes utiles (via Makefile)

`ENV` accepte `local|dev|staging|prod` (défaut : `prod`) — toutes les
cibles ci-dessous fonctionnent identiquement quel que soit l'environnement,
sans jamais référencer un nom de service différent (ADR-0047).

```bash
# Lifecycle
make up ENV=dev             # start all
make down ENV=dev           # stop
make build ENV=dev          # rebuild images API + web
make logs ENV=dev           # tail logs (suit — poste dev uniquement)
make diagnose ENV=dev       # dump logs sans suivre (usage CI)

# Laravel
make migrate ENV=dev        # run migrations
make seed ENV=dev           # run seeders
make tinker ENV=dev         # open tinker
make shell ENV=dev          # shell in container
make healthcheck ENV=dev    # vérifie l'API depuis l'intérieur du réseau Docker

# Base de données / réseau
make db-backup ENV=dev      # pg_dump + rétention 7j
make network-init ENV=dev   # provisionne le réseau Docker interne (une fois)

# Déploiement complet (backup → build → rolling up → aucune migration)
make deploy ENV=dev
```

## Voir aussi

- [environment-variables.md](./environment-variables.md) — référence ENV
- [backup-restore.md](./backup-restore.md) — runbook
- [troubleshooting.md](./troubleshooting.md) — FAQ
- [security.md](./security.md) — baseline sécu
- [../decisions/0001-tech-stack.md](../decisions/0001-tech-stack.md) — choix stack
- [../decisions/0002-multi-tenant-isolation.md](../decisions/0002-multi-tenant-isolation.md) — RLS
- [../decisions/0047-infra-multi-environnements.md](../decisions/0047-infra-multi-environnements.md) — dev/staging/prod, nginx-proxy