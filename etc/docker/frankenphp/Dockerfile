# syntax=docker/dockerfile:1.7
# The dev image of the app: FrankenPHP (PHP 8.5, Caddy and the Mercure hub) with Composer. The
# project is mounted at /app, so a change of the code needs no rebuild. There is no prod image yet.
FROM dunglas/frankenphp:1-php8.5

RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip \
 && rm -rf /var/lib/apt/lists/*

RUN install-php-extensions pdo_pgsql intl opcache apcu zip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

COPY php.ini $PHP_INI_DIR/conf.d/zz-app.ini
COPY Caddyfile /etc/frankenphp/Caddyfile

WORKDIR /app

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
