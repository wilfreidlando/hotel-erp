#!/bin/bash
# =============================================================================
# Entrypoint universel : php-fpm | queue:work | schedule:work | reverb:start
# =============================================================================
# Le rôle est déterminé par $1 (CMD passé au conteneur).
# - "php-fpm"      → bootstrap Laravel (migrate + caches) puis lance php-fpm
# - autres          → exécute directement la commande (worker, scheduler, reverb)
#
# Adapté du projet de référence
# (F:\VCAM\PROJET_LARAVEL\app\app-de-gestion-des-centres-de-formation).
# =============================================================================
set -e

# Tini pour la récolte des zombies + propagation propre des signaux
# (installe via apk dans le Dockerfile). Wrap exec pour que $@ reçoive
# tous les arguments (CMD du compose).

APP_CMD="${1:-php-fpm}"

echo "[entrypoint] Rôle détecté : $APP_CMD"

# Garantir que les répertoires critiques existent (volume monté peut
# être vide au premier boot).
mkdir -p /app/bootstrap/cache \
         /app/storage/logs \
         /app/storage/framework/cache \
         /app/storage/framework/sessions \
         /app/storage/framework/views
chmod -R 775 /app/bootstrap/cache /app/storage
chown -R www-data:www-data /app/bootstrap/cache /app/storage

# ── Bootstrap Laravel (uniquement pour le rôle web/php-fpm) ──
if [[ "$APP_CMD" == "php-fpm" ]]; then
    echo "[entrypoint] Attente de la base de données..."
    max_tries=30
    tries=0
    until php -r "
        try {
            \$pdo = new PDO(
                'pgsql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_DATABASE'),
                getenv('DB_USERNAME'),
                getenv('DB_PASSWORD'),
                [PDO::ATTR_TIMEOUT => 3]
            );
            echo 'OK';
        } catch (Exception \$e) {
            echo 'FAIL: ' . \$e->getMessage();
            exit(1);
        }
    " 2>/dev/null | grep -q "OK"; do
        tries=$((tries+1))
        if [ $tries -ge $max_tries ]; then
            echo "[entrypoint] ERREUR: DB inaccessible après $max_tries tentatives"
            exit 1
        fi
        echo "[entrypoint] DB pas encore prête... ($tries/$max_tries)"
        sleep 3
    done
    echo "[entrypoint] DB prête."

    # ── Migrations + optimisations (uniquement en production)
    if [[ "${APP_ENV:-production}" == "production" ]]; then
        # ── package:discover (skipped at composer install via --no-scripts)
        echo "[entrypoint] Package discovery..."
        php artisan package:discover --ansi || true

        # ── Migrations
        echo "[entrypoint] Migrations..."
        php artisan migrate --force --no-interaction || true

        # ── Optimisations Laravel
        echo "[entrypoint] Optimisations..."
        php artisan config:cache
        php artisan view:cache
        php artisan event:cache

        # ── Storage symlink (idempotent)
        rm -f /app/public/storage
        ln -s /app/storage/app/public /app/public/storage
        chown -h www-data:www-data /app/public/storage

        # Marker pour healthcheck : indique que l'entrypoint a terminé
        touch /app/storage/framework/cache/.bootstrapped
        chown www-data:www-data /app/storage/framework/cache/.bootstrapped
    else
        # En dev : on laisse Laravel compiler à la volée (pas de caches
        # statiques). Le package:discover est sauté — Collision et autres
        # dev deps ne sont pas installés dans l'image (--no-dev au build).
        echo "[entrypoint] Mode dev — pas d'optimisation (HMR activé)"
    fi

    echo "[entrypoint] Démarrage PHP-FPM..."
fi

# ── tini pour tous les rôles (PID 1, signal handling propre)
exec /sbin/tini -- "$@"