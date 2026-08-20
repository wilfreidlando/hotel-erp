# Troubleshooting — FAQ opérationnelle

## Démarrage

### "Port already in use" au démarrage

```bash
# Identifier qui utilise le port
netstat -ano | findstr :8000   # Windows
lsof -i :8000                    # macOS/Linux

# Soit tuer le process, soit changer le port dans docker-compose.local.yml
```

### L'API répond 404 sur toutes les routes

**Symptôme** : `curl http://localhost:8000/up` retourne `HTTP 404` avec
body `File not found.`

**Cause connue** : la combinaison `php-fpm` + bind-mount Windows ne permet
pas à PHP-FPM d'exécuter les scripts (problème de permissions sur la
socket `/run/php-fpm.sock` quand les fichiers sont cross-filesystem).

**Solution** (déjà appliquée dans `docker-compose.local.yml`) :
```yaml
hotel-erp-local-api:
  command: ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
```

Le serveur HTTP built-in de PHP (`php -S`) ne souffre pas de ce
problème. En production, le Dockerfile garde `php-fpm` qui fonctionne
sur filesystem Linux natif.

### PostgreSQL refuse de démarrer (`Database is uninitialized and superuser password is not specified`)

L'image `postgres:16-alpine` exige `POSTGRES_PASSWORD` non-vide. Vérifier
que `.env.local` contient bien :
```bash
POSTGRES_PASSWORD=dev_postgres
```

**Note** : `docker compose` substitue `${POSTGRES_PASSWORD}` à partir de
`.env.local` (via `env_file:`). Si la variable est vide, Postgres échoue.

### Le script `01-create-roles.sql` échoue avec "database hotel_erp does not exist"

Le script s'exécute APRÈS que Postgres crée la base, mais il référence
un nom de base en dur. Solution : utiliser un script shell qui
substitue `${POSTGRES_DB}`.

Voir `docker/postgres/init/01-create-roles.sql` — il utilise `hotel_erp`
en dur (parce que le `.env` n'est pas disponible dans `/docker-entrypoint-initdb.d`).

## Laravel

### "Class 'NunoMaduro\\Collision\\Adapters\\Laravel\\CollisionServiceProvider' not found"

**Cause** : `composer install --no-dev` dans le Dockerfile n'installe pas
Collision. Mais `bootstrap/providers.php` le référence via package discovery.

**Solution appliquée** : `composer install` SANS `--no-dev`. L'image est
~50 MB plus grosse mais Collision est disponible. En prod, ces outils
dev ne sont pas appelés (les artisans `optimize:clear` sont manuels).

### "Vendor folder is empty" après build

**Symptôme** : `php artisan` plante avec `Class 'X' not found`.

**Cause** : un volume anonyme `- /app/vendor` monte par-dessus le vendor
de l'image. Si le volume est vide (premier démarrage), vendor est vide.

**Solution** : supprimer le volume anonyme et redémarrer :
```bash
docker compose down
docker volume prune -f
docker compose up -d
```

### "Class 'App\\Providers\\DomainServiceProvider' contains 1 abstract method" (ou similaire)

**Cause** : un service provider dans `app/Providers/` a une signature de
méthode qui ne correspond pas à l'interface. Souvent lié à un changement
de signature dans Laravel.

**Solution** : vérifier que la version de Laravel dans `composer.json`
correspond à celle installée. Parfois, après un `composer update`, les
interfaces changent.

## Nginx (dev)

### nginx retourne 502 Bad Gateway

```bash
docker logs hotel-erp-local-api
# Cherche "Connection refused" ou "upstream timeout"
```

Le conteneur `hotel-erp-local-api` n'est pas healthy ou n'écoute pas sur :8000.
Avec `php artisan serve`, l'app démarre en ~1-2s. Vérifier que le
healthcheck ne se déclenche pas trop tôt (`start_period: 30s`).

### nginx retourne 404 sur tout (API et web)

**Cause** : `hotel-erp-local-nginx` est désactivé (`restart: "no"`,
`profiles: ["no-nginx"]`). L'API sert directement sur :8000 via
`php artisan serve`. Le web Next.js sert sur :3000.

Solution : curl directement `http://localhost:8000/` (sans passer par
nginx).

## Web (Next.js)

### npm error "husky: not found" pendant le build

**Symptôme** : `npm ci` échoue avec `sh: husky: not found`.

**Cause** : le script `prepare: "husky"` dans `apps/app/package.json`
s'exécute même avec `--ignore-scripts` (le lifecycle `prepare` est
spécial dans npm).

**Solution appliquée** : `sed -i 's/"prepare": "husky"/"prepare": "echo skip"/'`
dans le Dockerfile avant `npm ci`. Le fichier `apps/app/package.json` est
modifié en place. Pour le dev, le repo local a husky disponible.

### Next.js compile errors (TypeScript)

**Symptôme** : `next build` échoue avec "Module not found" ou "Type error".

**Cause** : le code source a des bugs (imports cassés, types incorrects).

**Solution actuelle** : le Dockerfile web n'exécute PAS `next build` (on
utilise `next dev` en dev qui compile à la volée). Pour la prod, il
faudra corriger le code avant de builder.

## PostgreSQL

### "FATAL: password authentication failed for user 'app_user'"

**Cause** : l'init script `01-create-roles.sql` crée `app_user` avec
un mot de passe HARDCODÉ. Si `.env.local` a un mot de passe DIFFÉRENT,
la connexion échoue.

**Solution** : synchroniser les mots de passe :
- `docker/postgres/init/01-create-roles.sql` (ligne `CREATE ROLE app_user ...`)
- `DB_PASSWORD` dans `.env.local`

### "permission denied for table X" ou "new row violates row-level security policy"

**Cause** : `app_user` n'a pas les permissions nécessaires, OU les RLS
policies ne sont pas appliquées correctement.

**Diagnostic** (local — en dev/staging/prod, remplacer par `docker compose
-f docker-compose.deploy.yml --env-file hotel-erp-api/.env -p
hotel-erp-<env> exec postgres ...`) :
```bash
docker compose -f docker-compose.local.yml exec hotel-erp-local-postgres psql -U postgres -d hotel_erp -c "\du app_user"
docker compose -f docker-compose.local.yml exec hotel-erp-local-postgres psql -U postgres -d hotel_erp -c "\d tablename"
```

### Le slot de réplication PowerSync n'est pas créé

**Cause** : `wal_level=logical` est dans `postgresql.conf` mais n'est
pas chargé par le serveur au moment où `/docker-entrypoint-initdb.d/02-extensions.sql`
essaie de créer le slot.

**Solution actuelle** : ne pas créer le slot dans l'init script. Le slot
est créé à la première connexion PowerSync, ou par le code applicatif.

## Docker

### Build OOM (Out Of Memory)

**Symptôme** : `docker build` plante avec "killed" ou exit code 137.

**Solution** : augmenter la RAM allouée à Docker Desktop (Settings → Resources).

### "no space left on device"

```bash
# Nettoyer
docker system prune -a
docker volume prune
docker image prune -a
```

### Le réseau `hotel-erp-local` ne peut pas être créé

**Cause** : un autre conteneur utilise déjà ce nom (probablement le
réseau `hotel-erp-local` créé par une stack dev précédente).

**Solution** :
```bash
docker network ls | grep hotel-erp
docker network rm hotel-erp-local
docker compose up -d
```

## MinIO

### "AccessDenied" sur upload

**Cause** : la policy du bucket ne permet pas l'upload. Le bootstrap
MinIO (`docker/minio/init-buckets.sh`) configure les policies
`none` (privé) et `download` (public-read) pour `hotel-erp-documents`
et `hotel-erp-images` respectivement.

**Diagnostic** :
```bash
docker compose exec hotel-erp-local-minio mc anonymous get local/hotel-erp-documents
```

### "NoSuchBucket" sur upload

**Cause** : le bucket n'a pas été créé par le bootstrap.

**Solution** : supprimer le volume et redémarrer :
```bash
docker compose down
docker volume rm hotel-erp-local_minio-data-local
docker compose up -d
```

## Processus / debugging

### Comment voir les logs d'un service en temps réel

```bash
# Tous les services
docker compose -f docker-compose.local.yml logs -f

# Un service spécifique
docker compose -f docker-compose.local.yml logs -f hotel-erp-local-api

# Avec timestamp
docker compose -f docker-compose.local.yml logs -f --tail=100 -t hotel-erp-local-api
```

### Comment entrer dans un conteneur

```bash
docker compose -f docker-compose.local.yml exec hotel-erp-local-api sh
# ou
docker compose -f docker-compose.local.yml exec hotel-erp-local-api bash
```

### Comment inspecter Laravel depuis l'intérieur

```bash
docker compose exec hotel-erp-local-api php artisan tinker
# Puis :
\DB::table('users')->count();
\Cache::get('key');
config('app.key');
```

### Comment voir les requêtes SQL exécutées

Dans `.env.local`, ajouter :
```bash
DB_LOG_QUERIES=true
```

Ou dans Laravel tinker :
```php
\DB::enableQueryLog();
\Auth::attempt(['email' => 'admin@hotel-erp.local', 'password' => 'Demo1234!']);
dd(\DB::getQueryLog());
```

## Redémarrage complet

Si tout est cassé et que vous voulez repartir de zéro :

```bash
# 1. Arrêter tout
docker compose -f docker-compose.local.yml down

# 2. Supprimer volumes
docker volume rm -f hotel-erp-local_postgres-data-local \
                   hotel-erp-local_redis-data-local \
                   hotel-erp-local_minio-data-local

# 3. Supprimer les images (rebuild from scratch)
docker image rm -f hotel-erp/api:local hotel-erp/web:local

# 4. Pruning général
docker system prune -f

# 5. Relancer
docker compose -f docker-compose.local.yml --env-file .env.local up -d --wait

# 6. Migrations + seeders
docker compose -f docker-compose.local.yml exec hotel-erp-local-api php artisan migrate --force
docker compose -f docker-compose.local.yml exec hotel-erp-local-api php artisan db:seed --force
```

## Voir aussi

- [docker.md](./docker.md) — guide de déploiement
- [environment-variables.md](./environment-variables.md) — référence ENV
- [backup-restore.md](./backup-restore.md) — DRP
- [security.md](./security.md) — incidents de sécurité