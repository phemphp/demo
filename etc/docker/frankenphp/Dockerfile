# syntax=docker/dockerfile:1.7
# FrankenPHP with the HTTP cache of Caddy (Souin, in cache-handler), for the #[Cache] pages. The
# official binary has Mercure but no cache module.
FROM dunglas/frankenphp:1-builder-php8.5 AS frankenphp

COPY --from=caddy:2-builder /usr/bin/xcaddy /usr/bin/xcaddy

RUN CGO_ENABLED=1 \
    XCADDY_SETCAP=1 \
    XCADDY_GO_BUILD_FLAGS="-ldflags='-w -s' -tags=nobadger,nomysql,nopgx" \
    CGO_CFLAGS=$(php-config --includes) \
    CGO_LDFLAGS="$(php-config --ldflags) $(php-config --libs)" \
    xcaddy build \
        --output /usr/local/bin/frankenphp \
        --with github.com/dunglas/frankenphp=./ \
        --with github.com/dunglas/frankenphp/caddy=./caddy/ \
        --with github.com/dunglas/caddy-cbrotli \
        --with github.com/dunglas/mercure/caddy \
        --with github.com/dunglas/vulcain/caddy \
        --with github.com/caddyserver/cache-handler

# The dev image of the app: FrankenPHP (PHP 8.5, Caddy, the Mercure hub and the HTTP cache) with
# Composer. The project is mounted at /app, so a change of the code needs no rebuild. There is no
# prod image yet.
FROM dunglas/frankenphp:1-php8.5 AS dev

COPY --from=frankenphp /usr/local/bin/frankenphp /usr/local/bin/frankenphp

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

# The image of the e2e tests (`make test`): the dev image with Node.js and the Chromium of
# Playwright. Playwright PHP runs its Node server with the global `playwright` package of this
# image, so the browser and the package always have the same version.
FROM dev AS e2e

COPY --from=node:22-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-trixie-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
 && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

ARG PLAYWRIGHT_VERSION=1.65.0
ENV PLAYWRIGHT_BROWSERS_PATH=/ms-playwright \
    NODE_PATH=/usr/local/lib/node_modules \
    PLAYWRIGHT_PATH=/usr/local/lib/node_modules/playwright \
    NPM_CONFIG_UPDATE_NOTIFIER=false
RUN npm install --global --no-fund --no-audit playwright@${PLAYWRIGHT_VERSION} \
 && playwright install --with-deps --only-shell chromium \
 && rm -rf /var/lib/apt/lists/*
