FROM php:8.3-fpm-alpine

# PDO driver for PostgreSQL. libpq is kept at runtime; headers are build-only.
RUN apk add --no-cache libpq \
    && apk add --no-cache --virtual .build-deps postgresql-dev \
    && docker-php-ext-install pdo_pgsql \
    && apk del .build-deps

WORKDIR /dictator
