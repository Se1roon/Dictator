FROM php:8.3-fpm-alpine

# PDO driver for PostgreSQL. libpq is kept at runtime; its headers are build-only.
# libpq-dev, not postgresql-dev: the latter brings the server's headers and clang/LLVM (hundreds of MB).
RUN apk add --no-cache libpq \
    && apk add --no-cache --virtual .build-deps libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && apk del .build-deps

# pg_dump for bin/export-sql.php (database/dictator.sql); same major version as the db service
RUN apk add --no-cache postgresql17-client

# GD re-encodes uploaded avatars; exif reads which way up a phone photo was taken.
# Runtime image libraries stay; headers are build-only.
RUN apk add --no-cache libjpeg-turbo libpng libwebp \
    && apk add --no-cache --virtual .build-deps libjpeg-turbo-dev libpng-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install gd exif \
    && apk del .build-deps

# Uploaded files live outside the code, in a volume (docker-compose.yaml); PHP-FPM runs as www-data
RUN mkdir -p /var/lib/dictator/uploads/avatars \
    && chown -R www-data:www-data /var/lib/dictator/uploads

COPY docker/php/conf.d/dictator.ini /usr/local/etc/php/conf.d/dictator.ini

# Composer (development dependencies such as PHPUnit): docker compose exec php composer install
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_CACHE_DIR=/tmp/composer-cache

WORKDIR /dictator
