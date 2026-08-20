# Security baseline

## Principes directeurs

| Principe | Application concrète |
|----------|----------------------|
| Moindre privilège | `www-data` (uid 1000) sur API, `nextjs` (uid 1001) sur web, `postgres` pour le DDL uniquement. Aucun service ne tourne en `root` au runtime. |
| Défense en profondeur | RLS Postgres (ADR-0002) + middleware Laravel `ScopeToCurrentEstablishment` + API Resources + Sanctum tokens. |
| Pas de secrets au repo | `.env*` gitignored. BuildKit secrets pour les valeurs au build (cf. Dockerfile API). |
| Surface minimale | Aucun port publié sur la loopback du host en prod. En dev, uniquement 127.0.0.1. |
| Logs audit-ready | `audit_logs` partitionnée mensuellement, append-only (ADR-0007), retention 84 mois. |
| TLS systématique | Reverse proxy externe (nginx/Caddy) gère TLS. Aucun service applicatif n'accepte HTTP en prod. |
| Headers de sécurité | `AddSecurityHeaders` middleware (CSP, HSTS, X-Frame-Options). |

## Secrets

### Génération

```bash
openssl rand -hex 32        # POSTGRES_PASSWORD, DB_PASSWORD, REDIS_PASSWORD
openssl rand -hex 16        # REVERB_APP_KEY
openssl rand -base64 32     # APP_KEY (préfixer "base64:")
```

### Stockage

- **Dev** : `.env.local` (gitignored, créé depuis `.env.local.example`)
- **Prod** : secrets injectés au déploiement via le platform (Vault, SSM
  Parameter Store, Doppler, GitLab CI masked variables, etc.)
- **CI** : GitLab CI masked variables pour les tests d'intégration

### Rotation

Procédure :
1. Générer le nouveau secret
2. Mettre à jour le vault/platform
3. `docker compose up -d` (rolling restart des services)
4. Vérifier `healthcheck.sh`
5. **Note** : la rotation d'`APP_KEY` invalide toutes les sessions
   Sanctum et les cookies. Prévenir les utilisateurs.

## Réseau

### Ports internes uniquement

Aucun port n'est publié sur la loopback du host en **production**. Le
reverse proxy externe (sur le réseau `hotel-erp-net`) est le seul
listener. En **dev local**, certains ports sont publiés sur 127.0.0.1
uniquement (cf. `docker-compose.local.yml`).

```bash
# Vérification (prod) :
docker compose ps --format json | jq -r '.[].Ports' | grep -v null
# → doit être vide en prod
```

### Network policies

Le reverse proxy externe est `nginx-proxy` (+ compagnon Let's Encrypt),
déjà en exploitation sur le VPS, réseau **global** partagé par toutes les
applications qui y tournent — jamais namespacé par environnement
(ADR-0047 §3.4). Seuls les services qui portent `VIRTUAL_HOST` y sont
attachés, en plus de leur réseau interne `hotel-erp-<env>-net` :
- `api-nginx` (HTTP API, `VIRTUAL_PORT=8080`)
- `web` (HTTP Next.js, `VIRTUAL_PORT=3000`)
- `api-reverb` (WebSocket, `VIRTUAL_PORT=8080` — `nginx-proxy` gère
  nativement l'en-tête `Upgrade`, aucune configuration supplémentaire)

`postgres`, `redis`, `api-worker`, `api-scheduler` ne sont **jamais**
attachés à `nginx-proxy` — surface minimale.

### TLS

TLS terminé par `nginx-proxy`. Notre nginx (`hotel-erp-local-nginx` en dev
local, ou `api-nginx` en dev/staging/prod) et Reverb écoutent en HTTP sur
le réseau Docker privé, jamais directement exposés. `VIRTUAL_HOST` /
`LETSENCRYPT_HOST` pilotent la découverte et l'émission automatique du
certificat — aucun certificat géré à la main.

Côté Laravel, `bootstrap/app.php` configure `trustProxies(at: '*', ...)`
(ADR-0047) : sans ce réglage, `APP_URL`, le schème détecté (`https`) et
l'IP client (audit, rate limiting) seraient faux derrière `nginx-proxy`.
Faire confiance à `*` est acceptable ici précisément parce qu'aucun port
n'est publié sur l'hôte — seul `nginx-proxy` peut atteindre ces
conteneurs. Cet invariant est à revérifier si la topologie réseau change.

## Application

### Headers HTTP

L'API Laravel applique les headers de sécurité via
`App\Http\Middleware\AddSecurityHeaders` :
- `Content-Security-Policy`
- `Strict-Transport-Security` (HSTS)
- `X-Frame-Options: DENY`
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy`

### CORS

`config/cors.php` autorise uniquement les origines listées dans
`FRONTEND_URL` + les localhost de dev. Aucun wildcard (`*`).

### CSRF + Sanctum

- API tokens : `auth:sanctum` middleware + `token_lifetime_*` ENV
- Stateful : uniquement pour les domaines de `SANCTUM_STATEFUL_DOMAINS`

## Base de données

### RLS (Row-Level Security) — ADR-0002

- `row_security = on` dans `postgresql.conf`
- Policies par table sur `establishment_id`
- `app_user` = RLS-enforced
- `app_admin` (legacy, défini dans `01-create-roles.sql`) = utilisé
  uniquement pour les seeders
- `powersync` = REPLICATION pour le slot logique
- Tout accès RLS bypass requiert un rôle SQL dédié, jamais dans le
  code applicatif runtime

### Audit log — ADR-0007

`audit_logs` est partitionnée mensuellement (clé `occurred_at`), append-only.
- REVOKE UPDATE/DELETE sur `audit_logs` pour `app_user`
- Retention par défaut 84 mois (7 ans) — modifiable via `AUDIT_RETENTION_MONTHS`
- Accessible uniquement via une route admin dédiée (cf. ADR-0026)

## Conteneurs

### Non-root

- API : `USER www-data` (uid 1000)
- Web : `USER nextjs` (uid 1001)
- DB : `USER postgres` (uid 999, image officielle)
- Redis : `USER redis` (uid 999, image officielle)
- **Aucun conteneur applicatif ne tourne en `root` au runtime** (le
  build peut nécessiter root pour `docker-php-ext-install`).

### Images

- Basées sur Alpine (CVE surface réduite)
- Tags explicites : `postgres:16-alpine`, `redis:7-alpine`, `node:20-alpine`, `php:8.3-fpm-alpine`
- Pas de `:latest` en production
- Build multi-stage : le runtime ne contient PAS les toolchains de build

### Capabilities

Aucun service n'ajoute de Linux capabilities. Si durcissement
nécessaire : `cap_drop: [ALL]` + `cap_add: [NET_BIND_SERVICE]` selon
besoin. **Non activé** actuellement pour compatibilité nginx/Postgres.

## Backup & restauration

Voir [backup-restore.md](./backup-restore.md) :
- Backups DB quotidiens (cron)
- Versioning S3 activé
- Tests DRP mensuels

## Incident response

En cas de compromission suspectée :

1. **Isoler** : `docker network disconnect hotel-erp-net <container>`
2. **Préserver** : `docker commit <container> forensic:<id>`
3. **Capturer** : `docker logs <container> > /tmp/logs-<id>.txt`
4. **Rotation** : tous les secrets `.env` (DB_PASSWORD, APP_KEY, etc.)
5. **Revue** : `audit_logs` pour tracer les actions du compte compromis
6. **Notification** : si RGPD concerne les données, notifier la CNIL
   sous 72h (cf. ADR-0007)

### Plan de réponse

| Étape | Action | Délai |
|------|--------|-------|
| 1. Containment | Isoler le conteneur affecté | < 15 min |
| 2. Eradication | Rebuild image from scratch, rotate secrets | < 1h |
| 3. Recovery | Restaurer DB depuis backup vérifié | < 2h |
| 4. Lessons learned | Post-mortem + mise à jour runbook | < 1 semaine |

## RGPD

- **Right to be forgotten** : `Domain\Identity\Actions\AnonymizeGuestAction`
  (à vérifier dans le code de prod)
- **Data export** : job asynchrone générant un export structuré
- **Retention** : `AUDIT_RETENTION_MONTHS` + purge automatique des
  soft-deleted > 90 jours (job scheduler)

## Checklist pré-déploiement prod

- [ ] Tous les secrets générés via `openssl rand` (pas de valeurs par défaut)
- [ ] `.env` gitignored ET exclu du backup
- [ ] `APP_DEBUG=false`
- [ ] `APP_ENV=production`
- [ ] `LOG_JSON=true`
- [ ] Reverse proxy TLS actif (Let's Encrypt, ACME, etc.)
- [ ] `SANCTUM_STATEFUL_DOMAINS` configuré avec le vrai domaine
- [ ] SMTP réel configuré (`MAIL_HOST`/etc.)
- [ ] S3 bucket avec versioning activé
- [ ] Cron de backup PostgreSQL configuré
- [ ] Cron de backup Redis configuré
- [ ] DR drill mensuel planifié
- [ ] Monitoring (Prometheus, Sentry, etc.) configuré
- [ ] Alerting configuré (PagerDuty, OpsGenie, etc.)

## Voir aussi

- [docker.md](./docker.md) — topologie
- [backup-restore.md](./backup-restore.md) — DRP
- [environment-variables.md](./environment-variables.md) — secrets
- [troubleshooting.md](./troubleshooting.md) — diagnostic
- [../decisions/0002-multi-tenant-isolation.md](../decisions/0002-multi-tenant-isolation.md) — RLS
- [../decisions/0007-audit-logs-append-only.md](../decisions/0007-audit-logs-append-only.md) — audit
- [../decisions/0047-infra-multi-environnements.md](../decisions/0047-infra-multi-environnements.md) — nginx-proxy, trustProxies