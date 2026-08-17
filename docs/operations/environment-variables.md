# Variables d'environnement — référence complète

> **Convention** : tous les secrets sont dans `.env` (gitignored).
> Les templates `.env.example`, `.env.prod.example`, `.env.dev.example`,
> `.env.local.example` sont versionnés et documentent toutes les variables.

## Génération de secrets

```bash
# DB / Redis / S3 / etc. — 32 bytes hex
openssl rand -hex 32

# APP_KEY Laravel — base64 de 32 bytes aléatoires
openssl rand -base64 32   # puis préfixer "base64:"
```

## Référence — `hotel-erp-api/.env.prod.example`

| Variable | Requis | Défaut prod | Description |
|----------|--------|-------------|-------------|
| `DOCKER_NETWORK` | non | `hotel-erp-net` | Réseau Docker externe partagé. |
| **Application** | | | |
| `APP_NAME` | oui | `Hotel ERP` | Nom affiché. |
| `APP_ENV` | oui | `production` | `local`/`staging`/`production`. |
| `APP_KEY` | **OUI** | - | `base64:...` (32 bytes random). |
| `APP_DEBUG` | oui | `false` | `true` uniquement en dev. |
| `APP_TIMEZONE` | non | `UTC` | Timezone serveur (logs). |
| `APP_LOCALE` | non | `fr` | Locale par défaut. |
| `APP_FALLBACK_LOCALE` | non | `en` | Locale de repli. |
| `APP_URL` | oui | - | URL publique de l'API (ex: `https://api.example.com`). |
| `APP_VERSION` | non | `0.1.0` | Version applicative. |
| **Logging** | | | |
| `LOG_CHANNEL` | non | `stderr` | `stderr` pour Docker (json-file driver). |
| `LOG_STACK` | non | `single` | Channel de repli. |
| `LOG_LEVEL` | non | `info` | `debug`/`info`/`warning`/`error`. |
| `LOG_JSON` | non | `true` | Format JSON structuré (recommandé). |
| **PostgreSQL** | | | |
| `POSTGRES_DB` | oui | `hotel_erp` | Nom de la base. |
| `POSTGRES_USER` | oui | `postgres` | Super-user (DDL only). |
| `POSTGRES_PASSWORD` | **OUI** | - | Mot de passe super-user. |
| `DB_CONNECTION` | oui | `pgsql` | Driver Laravel. |
| `DB_HOST` | oui | `postgres` | Hostname service Docker. |
| `DB_PORT` | oui | `5432` | Port. |
| `DB_DATABASE` | oui | `hotel_erp` | Base métier. |
| `DB_USERNAME` | oui | `app_user` | Rôle RLS-enforced. |
| `DB_PASSWORD` | **OUI** | - | Mot de passe app_user. |
| **Redis** | | | |
| `REDIS_CLIENT` | non | `phpredis` | Extension PHP. |
| `REDIS_HOST` | oui | `redis` | Hostname service. |
| `REDIS_PASSWORD` | **OUI** | - | Mot de passe Redis. |
| `REDIS_PORT` | oui | `6379` | Port. |
| `REDIS_CACHE_DB` | non | `1` | DB logique pour cache. |
| `REDIS_SESSION_DB` | non | `2` | DB logique pour sessions. |
| `REDIS_QUEUE_DB` | non | `3` | DB logique pour queues. |
| **Cache / Queue / Session** | | | |
| `CACHE_STORE` | non | `redis` | Backend cache. |
| `SESSION_DRIVER` | non | `redis` | Backend session. |
| `SESSION_LIFETIME` | non | `120` | Durée (minutes). |
| `QUEUE_CONNECTION` | non | `redis` | Backend queue. |
| `BROADCAST_CONNECTION` | non | `reverb` | Backend broadcast. |
| `BROADCAST_HOST` | non | `localhost` | (interne) |
| `BROADCAST_PORT` | non | `8080` | |
| **Reverb (WebSocket)** | | | |
| `REVERB_APP_ID` | oui | `hotel-erp-prod` | Identifiant app. |
| `REVERB_APP_KEY` | **OUI** | - | Clé publique (random 16 bytes). |
| `REVERB_APP_SECRET` | **OUI** | - | Secret (random 32 bytes). |
| `REVERB_HOST` | non | `reverb` | Alias Docker. |
| `REVERB_PORT` | non | `8080` | Port. |
| `REVERB_SCHEME` | non | `http` | `https` derrière reverse-proxy TLS. |
| **S3 / Object storage** | | | |
| `FILESYSTEM_DISK` | non | `s3` | Driver Laravel. |
| `AWS_ENDPOINT` | non | vide | Vide = AWS natif, sinon URL du provider. |
| `AWS_REGION` | oui | `eu-west-1` | Région S3. |
| `AWS_ACCESS_KEY_ID` | **OUI** | - | Identifiant S3. |
| `AWS_SECRET_ACCESS_KEY` | **OUI** | - | Secret S3. |
| `AWS_BUCKET_DOCUMENTS` | non | `hotel-erp-documents` | Bucket documents (privé). |
| `AWS_BUCKET_IMAGES` | non | `hotel-erp-images` | Bucket images (public-read). |
| `AWS_USE_PATH_STYLE_ENDPOINT` | non | `false` | `true` pour MinIO/Backblaze. |
| **Mail (SMTP réel)** | | | |
| `MAIL_MAILER` | oui | `smtp` | Driver mail. |
| `MAIL_HOST` | oui | - | Host SMTP (ex: `smtp.mailgun.org`). |
| `MAIL_PORT` | oui | `587` | Port. |
| `MAIL_USERNAME` | oui | - | User SMTP. |
| `MAIL_PASSWORD` | oui | - | Password SMTP. |
| `MAIL_ENCRYPTION` | non | `tls` | `tls`/`ssl`/`null`. |
| `MAIL_FROM_ADDRESS` | oui | - | Expediteur. |
| `MAIL_FROM_NAME` | non | `${APP_NAME}` | Nom expediteur. |
| **Sanctum** | | | |
| `SANCTUM_STATEFUL_DOMAINS` | oui | - | Domaines stateful (CSV). |
| `SANCTUM_TOKEN_LIFETIME_USER_DAYS` | non | `7` | Durée token user. |
| `SANCTUM_TOKEN_LIFETIME_TERMINAL_DAYS` | non | `365` | Durée token terminal. |
| **Lamport clock (ADR-0004)** | | | |
| `LAMPORT_REDIS_PREFIX` | non | `lamport:counter` | Préfixe clé Redis. |
| `LAMPORT_SNAPSHOT_INTERVAL_SECONDS` | non | `300` | Intervalle snapshot. |
| **Audit log (ADR-0007)** | | | |
| `AUDIT_RETENTION_MONTHS` | non | `84` | Rétention (7 ans). |
| **PowerSync (profil sync, opt-in)** | | | |
| `POWERSYNC_URL` | oui (sync) | `http://powersync:8080` | URL du service. |
| `POWERSYNC_JWT_SECRET` | oui (sync) | - | Doit matcher `infra-powersync`. |
| `POWERSYNC_JWT_TTL_SECONDS` | non | `3600` | Durée token JWT. |
| **MongoDB (profil sync, opt-in)** | | | |
| `MONGO_INITDB_ROOT_USERNAME` | oui (sync) | `mongo` | Super-user Mongo. |
| `MONGO_INITDB_ROOT_PASSWORD` | oui (sync) | - | Password. |

## Référence — `hotel-erp-web/.env.prod.example`

Le web ne contient AUCUN secret backend (DB/Redis/S3). Il consomme
uniquement l'API via une URL publique.

| Variable | Requis | Description |
|----------|--------|-------------|
| `NODE_ENV` | oui | `production` en prod. |
| `NEXT_PUBLIC_API_BASE_URL` | oui | URL publique de l'API (ex: `https://api.example.com/api/v1`). |
| `NEXT_PUBLIC_REVERB_HOST` | non | Host Reverb (ex: `api.example.com`). |
| `NEXT_PUBLIC_REVERB_PORT` | non | `443` (TLS). |
| `NEXT_PUBLIC_REVERB_SCHEME` | non | `https`. |
| `SESSION_COOKIE_SECRET` | **OUI** | Secret serveur (32 bytes hex) signant le cookie de routage du middleware (ADR-0034). **Jamais** préfixé `NEXT_PUBLIC_` — ne doit jamais atteindre le bundle client. |
| `DOCKER_NETWORK` | non | `hotel-erp-net`. |

> **Important** : `NEXT_PUBLIC_*` est inliné dans le bundle JS au BUILD
> time. Modifier après build ne change pas le code côté client.

## Référence — `.env.local.example` (dev local)

| Variable | Valeur dev |
|----------|-----------|
| `POSTGRES_DB` | `hotel_erp` |
| `POSTGRES_USER` | `postgres` |
| `POSTGRES_PASSWORD` | `dev_postgres` |
| `DB_USERNAME` | `app_user` |
| `DB_PASSWORD` | `dev_app_user` |
| `REDIS_PASSWORD` | `null` (dev, pas de mot de passe) |
| `REVERB_APP_KEY` | `local_cpf_key` |
| `REVERB_APP_SECRET` | `local_cpf_secret` |
| `AWS_ACCESS_KEY_ID` | `dev_minio` |
| `AWS_SECRET_ACCESS_KEY` | `dev_minio_password` |
| `MAIL_HOST` | `cpf_local_mailhog` |
| `APP_KEY` | **DOIT** être regénéré (`php artisan key:generate`) |

## Variables par service Docker

### `cpf_local_postgres` (image postgres:16-alpine)

Variables spécifiques à l'image officielle :
- `POSTGRES_DB` : nom de la base créée au premier démarrage
- `POSTGRES_USER` : super-user
- `POSTGRES_PASSWORD` : mot de passe super-user (REQUIRED par l'image)

### `cpf_local_redis` (image redis:7-alpine)

- `REDIS_PASSWORD` (REQUIRED) : mot de passe via `--requirepass`

## Variables dynamiques (BuildKit / Docker)

| Variable | Valeur | Usage |
|----------|--------|-------|
| `COMPOSE_PROJECT_NAME` | `hotel-erp-local` | Préfixe des conteneurs. |
| `DOCKER_BUILDKIT` | `1` | Active BuildKit (cache avancé). |
| `BUILDKIT_INLINE_CACHE` | `1` | Cache `--mount=type=cache` dans Dockerfile. |

## Secrets production — checklist

Avant de déployer en prod, vérifier que **chaque** secret est généré
séparément pour la prod (ne PAS réutiliser les valeurs de dev) :

```bash
# Générer tous les secrets
POSTGRES_PASSWORD=$(openssl rand -hex 32)
DB_PASSWORD=$(openssl rand -hex 32)
REDIS_PASSWORD=$(openssl rand -hex 32)
APP_KEY="base64:$(openssl rand -base64 32)"
REVERB_APP_KEY=$(openssl rand -hex 16)
REVERB_APP_SECRET=$(openssl rand -hex 32)
POWERSYNC_JWT_SECRET=$(openssl rand -hex 32)
AWS_ACCESS_KEY_ID=<depuis votre provider>
AWS_SECRET_ACCESS_KEY=<depuis votre provider>
```

## Voir aussi

- [docker.md](./docker.md) — guide de déploiement
- [backup-restore.md](./backup-restore.md) — où sont stockés les secrets
- [../decisions/0004-lamport-clock.md](../decisions/0004-lamport-clock.md) — pourquoi Lamport
- [../decisions/0011-logging-strategy.md](../decisions/0011-logging-strategy.md) — JSON logs