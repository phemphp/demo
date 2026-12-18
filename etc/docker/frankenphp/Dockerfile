# syntax=docker/dockerfile:1.29
# FrankenPHP with the HTTP cache of Caddy (Souin, in cache-handler), for the #[Cache] pages. The
# official binary has Mercure but no cache module.
FROM dunglas/frankenphp:1-builder-php8.6 AS frankenphp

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

# The base of the dev image: FrankenPHP (PHP 8.6, Caddy, the Mercure hub and the HTTP cache) with
# Composer.
FROM dunglas/frankenphp:1-php8.6 AS base

COPY --from=frankenphp /usr/local/bin/frankenphp /usr/local/bin/frankenphp

RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip \
 && rm -rf /var/lib/apt/lists/*

# The PHP 8.6 image has no mbstring.
RUN install-php-extensions intl opcache zip mbstring

# APCu has no release for PHP 8.6 (https://github.com/krakjoe/apcu/issues/634), and the PHP 8.6
# image has no pecl, which install-php-extensions needs for APCu. This commit of the main branch
# of APCu builds with PHP 8.6. After the release of APCu 5.1.29, remove this step and add `apcu`
# to the line above.
ARG APCU_COMMIT=5f76aa6322da038885e4eeb2b59f9708a4266206
RUN mkdir /tmp/apcu \
 && curl -fsSL "https://codeload.github.com/krakjoe/apcu/tar.gz/${APCU_COMMIT}" | tar xz --strip-components=1 -C /tmp/apcu \
 && cd /tmp/apcu \
 && phpize && ./configure && make -j"$(nproc)" && make install \
 && docker-php-ext-enable apcu \
 && rm -rf /tmp/apcu

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# The dev image of the app. The project is mounted at /app, so a change of the code needs no
# rebuild. For the server command, the entrypoint also starts the Tailwind and phemc watchers.
FROM base AS dev

# Node.js and the Chromium of Playwright, for the e2e tests (`make test`). Playwright PHP runs its
# Node server with the global `playwright` package of this image, so the browser and the package
# always have the same version.
COPY --from=node:26-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:26-trixie-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
 && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

ARG PLAYWRIGHT_VERSION=1.66.1
ENV PLAYWRIGHT_BROWSERS_PATH=/ms-playwright \
    NODE_PATH=/usr/local/lib/node_modules \
    PLAYWRIGHT_PATH=/usr/local/lib/node_modules/playwright \
    NPM_CONFIG_UPDATE_NOTIFIER=false
RUN npm install --global --no-fund --no-audit playwright@${PLAYWRIGHT_VERSION} \
 && playwright install --with-deps --only-shell chromium \
 && rm -rf /var/lib/apt/lists/*

COPY php.ini $PHP_INI_DIR/conf.d/zz-app.ini
COPY Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=755 dev-entrypoint.sh /usr/local/bin/dev-entrypoint

WORKDIR /app

ENTRYPOINT ["dev-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
