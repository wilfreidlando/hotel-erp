# =============================================================================
# Hotel ERP API — Laravel 12 / PHP 8.3 / FPM runtime.
# =============================================================================
# Dev-oriented single-stage image. Production builds should use a separate
# Dockerfile (Phase 0.C deliverable) that does multi-stage composer
# install + opus cache + non-root hardening.

FROM php:8.3-fpm-alpine

# System libraries commonly needed by PHP extensions we install and by
# Composer itself.
RUN apk add --no-cache \
        bash curl git unzip icu-dev libpq-dev libzip-dev oniguruma-dev \
        $PHPIZE_DEPS \
    && apk add --no-cache nginx supervisor \
    && docker-php-ext-install -j$(nproc) pdo_pgsql opcache intl zip bcmath pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

# Composer 2 — pulled from the official image.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Sane PHP runtime overrides (see docker/php.ini).
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini

# Nginx + supervisord config used by the production-like runtime.
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-www.conf
COPY docker/supervisord.conf /etc/supervisord.conf

# Workdir + ownership for the application. `www-data` is the fpm user.
WORKDIR /var/www/html
RUN chown -R www-data:www-data /var/www/html

# Default port exposed by nginx in this image.
EXPOSE 8000

# Entrypoint: install deps if missing, then start the runtime stack
# (php-fpm + nginx + reverb + scheduler) via supervisord.
# On first boot: composer install (if missing), migrate, seed (idempotent),
# then start the runtime stack. Subsequent boots skip the install/migrate/seed
# steps because all three are no-ops when the artefacts already exist.
# Note: horizon is NOT launched here. The command is not installed in
# V1 and respawning it every minute cascaded into killing the php-fpm
# workers (which caused the login endpoint to hang). If/when horizon is
# added, re-introduce a [program:horizon] block in supervisord.conf.
CMD ["sh", "-c", "if [ ! -f vendor/autoload.php ]; then composer install --no-interaction --prefer-dist --no-progress; fi; php artisan migrate --no-interaction --force 2>&1 | tail -5; php artisan db:seed --no-interaction --force 2>&1 | tail -3; /usr/bin/supervisord -c /etc/supervisord.conf"]
