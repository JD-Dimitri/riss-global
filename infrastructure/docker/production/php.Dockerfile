# Image PHP de production (préparée, non déployée) : dépendances sans outils de développement,
# autoloader optimisé, OPcache, cache Symfony préchauffé. Les secrets arrivent par l'environnement.
FROM php:8.4-fpm-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libicu-dev libzip-dev \
    && docker-php-ext-install pdo_pgsql intl zip opcache \
    && rm -rf /var/lib/apt/lists/* \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY infrastructure/docker/production/opcache.ini "$PHP_INI_DIR/conf.d/zz-opcache.ini"
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/backend
ENV APP_ENV=prod APP_DEBUG=0 COMPOSER_ALLOW_SUPERUSER=1

COPY backend/composer.json backend/composer.lock backend/symfony.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --no-dev --prefer-dist

COPY backend/ ./
RUN rm -rf tests var phpunit.dist.xml phpstan.dist.neon \
    && composer dump-autoload --no-dev --classmap-authoritative \
    && APP_SECRET=build-only-not-a-secret php bin/console cache:warmup \
    && chown -R www-data:www-data var

USER www-data
