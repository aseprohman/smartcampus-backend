# syntax=docker/dockerfile:1.7

FROM docker.io/library/node:22-bookworm-slim AS frontend
WORKDIR /build
COPY package.json package-lock.json vite.config.js ./
COPY resources ./resources
RUN npm ci --ignore-scripts && npm run build

FROM docker.io/library/php:8.4-fpm-bookworm AS php-base
ARG APP_UID=1000
ARG APP_GID=1000

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip libpq-dev libicu-dev libzip-dev libpng-dev libcurl4-openssl-dev \
        libjpeg62-turbo-dev libfreetype6-dev libonig-dev libxml2-dev \
        libssl-dev pkg-config \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath curl dom exif gd intl mbstring opcache pcntl pdo_pgsql \
        simplexml sockets xmlreader xmlwriter zip \
    && pecl install mongodb redis \
    && docker-php-ext-enable mongodb redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=docker.io/library/composer:2 /usr/bin/composer /usr/local/bin/composer
COPY containers/php/php.ini /usr/local/etc/php/conf.d/99-superapps.ini
COPY containers/php/www.conf /usr/local/etc/php-fpm.d/zz-superapps.conf

WORKDIR /var/www/html
COPY composer.json composer.lock ./
COPY packages/superapps-openapi-generator ./packages/superapps-openapi-generator
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist \
    --classmap-authoritative

COPY --chown=www-data:www-data . .
COPY --from=frontend --chown=www-data:www-data /build/public/build ./public/build

RUN rm -f bootstrap/cache/*.php \
    && composer dump-autoload \
        --no-dev \
        --classmap-authoritative \
        --no-interaction \
    && mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

USER www-data
EXPOSE 9000
HEALTHCHECK --interval=15s --timeout=5s --start-period=20s --retries=5 \
    CMD php -r 'exit(extension_loaded("pdo_pgsql") && extension_loaded("redis") && extension_loaded("mongodb") ? 0 : 1);'
CMD ["php-fpm", "-F"]

FROM docker.io/library/nginx:1.27-alpine AS web
COPY containers/nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY --from=php-base /var/www/html/public /var/www/html/public
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=3s --start-period=10s --retries=5 \
    CMD wget -q -O /dev/null http://127.0.0.1:8080/up || exit 1
