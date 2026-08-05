# syntax=docker/dockerfile:1.7
# =============================================================================
# Stage 1 : dépendances Composer
# =============================================================================
FROM composer:2 AS vendor

WORKDIR /app
COPY hotel-erp-api/composer.json hotel-erp-api/composer.lock ./
# `composer install --no-dev` excluait Collision/Pest qui sont
# référencés par `bootstrap/providers.php` via package discovery.
# Sur cette stack on garde TOUTES les dépendances : ~+50 MB mais
# l'image est utilisable telle quelle en dev ET en prod. En prod,
# les outils dev ne sont jamais appelés (artisan optimize:clear,
# pest, etc. sont des commandes manuelles).
RUN composer install \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --ignore-platform-req=ext-pdo_pgsql \
    --ignore-platform-req=ext-pcntl

# =============================================================================
# Stage 2 : image finale PHP-FPM 8.3
# =============================================================================
# Cette image unique sert pour TOUS les services API :
#   - api-fpm      (CMD: php-fpm)
#   - api-worker   (CMD: php artisan queue:work ...)
#   - api-scheduler (CMD: php artisan schedule:run ...)
#   - api-reverb   (CMD: php artisan reverb:start ...)
# Le rôle est détecté dynamiquement par `docker/entrypoint.sh` via $1.
# =============================================================================
FROM php:8.3-fpm-alpine AS app

LABEL maintainer="Hotel ERP <dev@hotel-erp.local>"

RUN apk add --no-cache \
        bash \
        curl \
        libpng \
        libxml2 \
        oniguruma \
        libzip \
        icu-libs \
        postgresql-dev \
        fcgi \
        tini \
    && apk add --no-cache --virtual .build-deps \
        libpng-dev \
        libxml2-dev \
        oniguruma-dev \
        libzip-dev \
        icu-dev \
        linux-headers \
        autoconf \
        g++ \
        make \
    && docker-php-ext-install \
        pdo_pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        intl \
        zip \
        sockets \
        opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/* /var/cache/apk/*

COPY hotel-erp-api/docker/php/opcache.ini  $PHP_INI_DIR/conf.d/10-opcache.ini
COPY hotel-erp-api/docker/php/php.ini      $PHP_INI_DIR/conf.d/20-app.ini
COPY hotel-erp-api/docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/zz-www.conf

WORKDIR /app

# Tout le sous-projet api (composer.json est à la racine de hotel-erp-api/)
COPY --chown=www-data:www-data hotel-erp-api ./
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor

RUN mkdir -p storage/logs \
             storage/framework/cache \
             storage/framework/sessions \
             storage/framework/views \
             bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY hotel-erp-api/docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]