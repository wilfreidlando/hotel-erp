# Backup & Restore — runbook opérationnel

## Vue d'ensemble

Trois familles de données à sauvegarder :

| Donnée | Criticité | Outil | Destination |
|--------|-----------|-------|-------------|
| **PostgreSQL** (source de vérité) | Critique | `pg_dump` | `./backups/hotel-erp-<env>/` + S3 externe |
| **Redis** (cache, queues, Lamport) | Modérée | `BGSAVE` + `RDB` copy | `./backups/hotel-erp-<env>/` |
| **Fichiers S3** (uploads, images, documents) | Critique | Provider S3 versioning | Bucket S3 (responsabilité provider) |
| **Volumes Docker** (postgres-data, redis-data) | - | Inclus dans pg_dump/redis backup | - |

> **Règle d'or** : aucun volume Docker ne stocke de fichiers utilisateur.
> Tous les uploads/images/documents vont sur S3 (cf. spec). Les volumes
> Docker ne contiennent que des caches temporaires, pas des données métier.

## Backup PostgreSQL

### Manuel (à la demande)

```bash
make db-backup ENV=local     # ou dev / staging / prod
```

`make db-backup` (Makefile) est la SEULE source de vérité de la commande de
sauvegarde — jamais une commande `docker compose` réécrite à la main
ailleurs (runbook, cron, CI) : c'est précisément la duplication qui avait
laissé un `POSTGRES_SUPERUSER` jamais défini traîner dans l'ancien
`.gitlab-ci.yml` sans que personne ne le remarque (ADR-0047).

Le script :
1. Dump via `pg_dump` (format plain SQL, compatible avec toutes les versions PG)
2. Compression gzip niveau 9
3. Filename : `backup_YYYYMMDD_HHMMSS.sql.gz`
4. Logs : taille, durée

### Automatique (cron quotidien)

```cron
# /etc/cron.d/hotel-erp-backup — un fichier par environnement hébergé
# sur ce VPS (ex. dev + staging, D-063), chacun avec son propre chemin.
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
0 3 * * *  cd /opt/hotel-erp-prod && make db-backup ENV=prod
0 4 * * *  find /opt/hotel-erp-prod/backups/hotel-erp-prod -name "backup_*.sql.gz" -mtime +30 -delete
```

`make db-backup` applique déjà sa propre rétention 7 jours (Makefile) ; la
seconde ligne n'est nécessaire que pour une rétention plus longue en prod.

**RPO** : 24h (entre deux cron quotidiens).
**RTO** : 5-15 min (selon taille de la base).

### Restauration PostgreSQL

Le nom du service DB diffère par topologie (jamais un nom de conteneur
codé en dur, ADR-0047) : `hotel-erp-local-postgres` en local (le seul
environnement à porter un `container_name:` fixe), `postgres` en
dev/staging/prod (namespacé par `-p hotel-erp-<env>`).

```bash
# Exemple : environnement local. En dev/staging/prod, remplacer la
# commande docker compose par :
#   docker compose -f docker-compose.deploy.yml --env-file hotel-erp-api/.env \
#     -p hotel-erp-<env> exec -T postgres ...

# 1. Lister les backups disponibles
ls -lh backups/hotel-erp-local/

# 2. Restaurer le dernier
gunzip -c backups/hotel-erp-local/backup_20260805_030000.sql.gz \
    | docker compose -f docker-compose.local.yml exec -T hotel-erp-local-postgres \
        psql -U postgres -d postgres

# 3. OU restaurer un fichier spécifique dans une base temporaire (DRY-RUN)
docker compose -f docker-compose.local.yml exec -T hotel-erp-local-postgres \
    createdb -U postgres hotel_erp_drill
gunzip -c backups/hotel-erp-local/backup_20260805_030000.sql.gz \
    | docker compose -f docker-compose.local.yml exec -T hotel-erp-local-postgres \
        psql -U postgres -d hotel_erp_drill

# 4. Si OK, basculer
docker compose -f docker-compose.local.yml exec -T hotel-erp-local-postgres \
    psql -U postgres -c "DROP DATABASE hotel_erp; CREATE DATABASE hotel_erp;"
# Répéter l'étape 2 sur hotel_erp
```

## Backup Redis

Redis ne contient que du cache et des données reconstructibles. Le backup
est utile principalement pour :
- Le compteur **Lamport** (ADR-0004) : sa monotonicité est la base du
  système offline-first
- Les files de jobs actives : en cas de perte, les jobs sont perdus
  mais peuvent être relancés manuellement

### Snapshot

```bash
# Manuel (local)
docker compose -f docker-compose.local.yml exec hotel-erp-local-redis redis-cli BGSAVE

# Copier le RDB (local)
docker compose -f docker-compose.local.yml exec hotel-erp-local-redis \
    cat /data/dump.rdb > backups/hotel-erp-local/redis_$(date +%Y%m%d_%H%M%S).rdb

# Automatique (cron) — quotidien, exemple prod
COMPOSE_PROD="docker compose -f docker-compose.deploy.yml --env-file hotel-erp-api/.env -p hotel-erp-prod"
0 5 * * *  cd /opt/hotel-erp-prod && $COMPOSE_PROD exec -T redis redis-cli BGSAVE && sleep 5 && $COMPOSE_PROD exec -T redis cat /data/dump.rdb > /opt/hotel-erp-prod/backups/hotel-erp-prod/redis_$(date +\%Y\%m\%d_\%H\%M\%S).rdb
```

### Restauration Redis

```bash
# Exemple prod — remplacer -p hotel-erp-prod par l'environnement visé
docker compose -f docker-compose.deploy.yml --env-file hotel-erp-api/.env -p hotel-erp-prod stop redis
docker compose -f docker-compose.deploy.yml --env-file hotel-erp-api/.env -p hotel-erp-prod \
    run --rm -v $(pwd)/backups:/backups redis \
    sh -c "cp /backups/redis_20260805.rdb /data/dump.rdb"
docker compose -f docker-compose.deploy.yml --env-file hotel-erp-api/.env -p hotel-erp-prod start redis
```

> **Note** : redémarrer Redis efface le cache Laravel. C'est normal —
> le cache se reconstruit à la demande.

## Backup S3 (fichiers métier)

### Responsabilité du provider

La sauvegarde des fichiers S3 (uploads, images, documents) est de la
**responsabilité du provider S3** (AWS S3, MinIO distant, etc.). Activez
sur le provider :

- **Versioning** (obligatoire) : permet de récupérer les versions
  antérieures d'un objet
- **Cross-region replication** (recommandé) : pour la reprise après
  sinistre régional
- **Lifecycle policies** (recommandé) : transition vers Glacier (AWS)
  ou équivalent après 30-90 jours

### Configuration AWS S3 (exemple)

```bash
# Activer versioning
aws s3api put-bucket-versioning \
    --bucket hotel-erp-documents \
    --versioning-configuration Status=Enabled

# Lifecycle policy : transition vers IA après 30j, Glacier après 90j
cat > /tmp/lifecycle.json <<'EOF'
{
  "Rules": [
    {
      "Status": "Enabled",
      "Transitions": [
        { "Days": 30, "StorageClass": "STANDARD_IA" },
        { "Days": 90, "StorageClass": "GLACIER" }
      ]
    }
  ]
}
EOF
aws s3api put-bucket-lifecycle-configuration \
    --bucket hotel-erp-documents \
    --lifecycle-configuration file:///tmp/lifecycle.json
```

### Backup local (optionnel, dev uniquement)

Pour les environnements de dev, on peut synchroniser le bucket S3 vers
un dossier local (pour debug) :

```bash
# Utiliser aws cli ou rclone
aws s3 sync s3://hotel-erp-documents backups/hotel-erp-local/s3-bucket/
```

## Backup volumes Docker (postgres, redis)

Les volumes Docker contiennent déjà la donnée (pg_dump pour postgres,
RDB pour redis). Un backup séparé du volume est redondant MAIS utile
pour la reprise rapide après sinistre (restauration immédiate sans
re-jouer les migrations).

### Snapshot (optionnel, gros volumes)

```bash
# Postgres — exemple prod
docker compose -f docker-compose.deploy.yml --env-file hotel-erp-api/.env -p hotel-erp-prod stop postgres
cp -a /var/lib/docker/volumes/hotel-erp-prod_postgres-data/_data \
      /opt/hotel-erp-prod/backups/hotel-erp-prod/postgres-volume-snapshot-$(date +%Y%m%d)
docker compose -f docker-compose.deploy.yml --env-file hotel-erp-api/.env -p hotel-erp-prod start postgres
```

> **Note** : `cp -a` préserve les permissions unix. Ne PAS utiliser
> `rsync` ou `cp` standard.

## Plan de reprise après sinistre (DRP)

### Scénario 1 : Corruption de la DB

```bash
# 1. Identifier le dernier backup sain
ls -lh backups/hotel-erp-prod/ | tail

# 2. Restaurer (cf. section PostgreSQL ci-dessus)
gunzip -c backups/hotel-erp-prod/backup_20260805_030000.sql.gz | psql ...

# 3. Vérifier l'intégrité
make artisan ENV=prod CMD="migrate:status"
make artisan ENV=prod CMD="tinker --execute='echo \App\Models\User::count();'"

# 4. Communication
# Informer les stakeholders, vérifier les métriques, RTO < 30 min
```

### Scénario 2 : Corruption du provider S3

Si le provider S3 perd des données (peu probable avec versioning) :
1. Activer le versioning → restaurer depuis une version précédente
2. Si versioning désactivé : ré-uploader depuis les backups locaux
   (S3 sync, cf. ci-dessus) — perte possible des uploads récents

### Scénario 3 : Perte complète du serveur

1. Provisionner un nouveau VPS, installer Docker + Docker Compose
2. S'assurer que le réseau `nginx-proxy` existe (provisionné par l'infra VPS)
3. Cloner le repo dans `/opt/hotel-erp-<env>`
4. Copier `hotel-erp-api/.env` et `hotel-erp-web/.env` (depuis le backup
   chiffré type Vault)
5. `make network-init ENV=<env>`
6. `make deploy ENV=<env>` (build + up API et web ensemble)
7. `make migrate ENV=<env>`

## Tests de reprise (DR drill)

**Une sauvegarde non testée n'est pas une sauvegarde.**

Tous les mois :
1. Créer un backup : `make db-backup ENV=local`
2. Lancer un test de restauration dans une DB jetable :
   ```bash
   docker compose -f docker-compose.local.yml exec -T hotel-erp-local-postgres \
       createdb -U postgres hotel_erp_drill
   gunzip -c backups/hotel-erp-local/backup_*.sql.gz | \
       docker compose -f docker-compose.local.yml exec -T hotel-erp-local-postgres \
           psql -U postgres -d hotel_erp_drill
   ```
3. Vérifier l'intégrité : `php artisan tinker` → compter les rows
4. Supprimer la DB de drill
5. Documenter la date du drill dans le changelog

## Récapitulatif des chemins

| Quoi | Où |
|------|-----|
| Backups DB — un dossier par environnement | `./backups/hotel-erp-<env>/` (`local`, `dev`, `staging`, `prod`) |
| Backups S3 distants | `s3://hotel-erp-documents/backup/` (optionnel) |
| Fichiers métier | Bucket S3 (versioning activé) |
| Volumes Docker (postgres, redis) | `/var/lib/docker/volumes/` sur l'hôte |

## Voir aussi

- [docker.md](./docker.md) — topologie des conteneurs
- [environment-variables.md](./environment-variables.md) — où sont les secrets
- [troubleshooting.md](./troubleshooting.md) — diagnostic en cas de problème
- [../decisions/0007-audit-logs-append-only.md](../decisions/0007-audit-logs-append-only.md) — pourquoi append-only