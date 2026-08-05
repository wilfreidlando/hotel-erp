# Backup & Restore — runbook opérationnel

## Vue d'ensemble

Trois familles de données à sauvegarder :

| Donnée | Criticité | Outil | Destination |
|--------|-----------|-------|-------------|
| **PostgreSQL** (source de vérité) | Critique | `pg_dump` | `./backups/cpf-prod/` + S3 externe |
| **Redis** (cache, queues, Lamport) | Modérée | `BGSAVE` + `RDB` copy | `./backups/cpf-prod/` |
| **Fichiers S3** (uploads, images, documents) | Critique | Provider S3 versioning | Bucket S3 (responsabilité provider) |
| **Volumes Docker** (postgres-data, redis-data) | - | Inclus dans pg_dump/redis backup | - |

> **Règle d'or** : aucun volume Docker ne stocke de fichiers utilisateur.
> Tous les uploads/images/documents vont sur S3 (cf. spec). Les volumes
> Docker ne contiennent que des caches temporaires, pas des données métier.

## Backup PostgreSQL

### Manuel (à la demande)

```bash
# Via Makefile
make db-backup ENV=local
# Ou directement :
docker compose -f docker-compose.local.yml exec -T cpf_local_postgres \
    pg_dump -U postgres -d hotel_erp --no-owner --clean --if-exists \
    | gzip > backups/cpf-local/backup_$(date +%Y%m%d_%H%M%S).sql.gz
```

Le script :
1. Dump via `pg_dump` (format plain SQL, compatible avec toutes les versions PG)
2. Compression gzip niveau 9
3. Filename : `backup_YYYYMMDD_HHMMSS.sql.gz`
4. Logs : taille, durée

### Automatique (cron quotidien)

```cron
# /etc/cron.d/hotel-erp-backup
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
0 3 * * *  cd /opt/hotel-erp && /usr/local/bin/docker compose exec -T cpf_postgres pg_dump -U postgres -d hotel_erp --no-owner --clean --if-exists | gzip > /opt/hotel-erp/backups/cpf-prod/backup_$(date +\%Y\%m\%d_\%H\%M\%S).sql.gz
0 4 * * *  cd /opt/hotel-erp && find /opt/hotel-erp/backups/cpf-prod -name "backup_*.sql.gz" -mtime +30 -delete
```

**RPO** : 24h (entre deux cron quotidiens).
**RTO** : 5-15 min (selon taille de la base).

### Restauration PostgreSQL

```bash
# 1. Lister les backups disponibles
ls -lh backups/cpf-local/

# 2. Restaurer le dernier
gunzip -c backups/cpf-local/backup_20260805_030000.sql.gz \
    | docker compose -f docker-compose.local.yml exec -T cpf_local_postgres \
        psql -U postgres -d postgres

# 3. OU restaurer un fichier spécifique dans une base temporaire (DRY-RUN)
docker compose -f docker-compose.local.yml exec -T cpf_local_postgres \
    createdb -U postgres hotel_erp_drill
gunzip -c backups/cpf-local/backup_20260805_030000.sql.gz \
    | docker compose -f docker-compose.local.yml exec -T cpf_local_postgres \
        psql -U postgres -d hotel_erp_drill

# 4. Si OK, basculer
docker compose -f docker-compose.local.yml exec -T cpf_local_postgres \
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
# Manuel
docker compose -f docker-compose.local.yml exec cpf_local_redis redis-cli BGSAVE

# Copier le RDB
docker compose -f docker-compose.local.yml exec cpf_local_redis \
    cat /data/dump.rdb > backups/cpf-local/redis_$(date +%Y%m%d_%H%M%S).rdb

# Automatique (cron) — quotidien
0 5 * * *  cd /opt/hotel-erp && docker compose exec -T cpf_redis redis-cli BGSAVE && sleep 5 && docker compose exec -T cpf_redis cat /data/dump.rdb > /opt/hotel-erp/backups/cpf-prod/redis_$(date +\%Y\%m\%d_\%H\%M\%S).rdb
```

### Restauration Redis

```bash
docker compose stop cpf_redis
# Restaurer le RDB
docker compose run --rm -v $(pwd)/backups:/backups cpf_redis \
    sh -c "cp /backups/redis_20260805.rdb /data/dump.rdb"
docker compose start cpf_redis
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
aws s3 sync s3://hotel-erp-documents backups/cpf-local/s3-bucket/
```

## Backup volumes Docker (postgres, redis)

Les volumes Docker contiennent déjà la donnée (pg_dump pour postgres,
RDB pour redis). Un backup séparé du volume est redondant MAIS utile
pour la reprise rapide après sinistre (restauration immédiate sans
re-jouer les migrations).

### Snapshot (optionnel, gros volumes)

```bash
# Postgres
docker compose stop cpf_postgres
cp -a /var/lib/docker/volumes/hotel-erp_postgres-data-prod/_data \
      /opt/hotel-erp/backups/cpf-prod/postgres-volume-snapshot-$(date +%Y%m%d)
docker compose start cpf_postgres
```

> **Note** : `cp -a` préserve les permissions unix. Ne PAS utiliser
> `rsync` ou `cp` standard.

## Plan de reprise après sinistre (DRP)

### Scénario 1 : Corruption de la DB

```bash
# 1. Identifier le dernier backup sain
ls -lh backups/cpf-prod/ | tail

# 2. Restaurer (cf. section PostgreSQL ci-dessus)
gunzip -c backups/cpf-prod/backup_20260805_030000.sql.gz | psql ...

# 3. Vérifier l'intégrité
docker compose exec cpf_api php artisan migrate:status
docker compose exec cpf_api php artisan tinker --execute="echo \App\Models\User::count();"

# 4. Communication
# Informer les stakeholders, vérifier les métriques, RTO < 30 min
```

### Scénario 2 : Corruption du provider S3

Si le provider S3 perd des données (peu probable avec versioning) :
1. Activer le versioning → restaurer depuis une version précédente
2. Si versioning désactivé : ré-uploader depuis les backups locaux
   (S3 sync, cf. ci-dessus) — perte possible des uploads récents

### Scénario 3 : Perte complète du serveur

1. Provisionner un nouveau VPS
2. Installer Docker + Docker Compose
3. Cloner le repo
4. Copier `.env` (depuis le backup chiffré type Vault)
5. `docker compose -f hotel-erp-api/docker-compose.yml up -d --wait`
6. `docker compose -f hotel-erp-api/docker-compose.yml exec cpf_api php artisan migrate --force`
7. Mêmes étapes pour le web

## Tests de reprise (DR drill)

**Une sauvegarde non testée n'est pas une sauvegarde.**

Tous les mois :
1. Créer un backup : `make db-backup ENV=local`
2. Lancer un test de restauration dans une DB jetable :
   ```bash
   docker compose exec -T cpf_local_postgres \
       createdb -U postgres hotel_erp_drill
   gunzip -c backups/cpf-prod/backup_*.sql.gz | \
       docker compose exec -T cpf_local_postgres \
           psql -U postgres -d hotel_erp_drill
   ```
3. Vérifier l'intégrité : `php artisan tinker` → compter les rows
4. Supprimer la DB de drill
5. Documenter la date du drill dans le changelog

## Récapitulatif des chemins

| Quoi | Où |
|------|-----|
| Backups DB locaux (dev) | `./backups/cpf-local/` |
| Backups DB distants (prod) | `./backups/cpf-prod/` |
| Backups S3 distants | `s3://hotel-erp-documents/backup/` (optionnel) |
| Fichiers métier | Bucket S3 (versioning activé) |
| Volumes Docker (postgres, redis) | `/var/lib/docker/volumes/` sur l'hôte |

## Voir aussi

- [docker.md](./docker.md) — topologie des conteneurs
- [environment-variables.md](./environment-variables.md) — où sont les secrets
- [troubleshooting.md](./troubleshooting.md) — diagnostic en cas de problème
- [../decisions/0007-audit-logs-append-only.md](../decisions/0007-audit-logs-append-only.md) — pourquoi append-only