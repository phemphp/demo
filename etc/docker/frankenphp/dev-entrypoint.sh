#!/bin/sh
# The entrypoint of the dev image. Before the server command, it starts the two watchers of the
# app: Tailwind builds the CSS again when a source changes, and phemc compiles the .phem files
# again when you save them. Another command, such as composer or bin/e2e, runs as it is.
set -e

if [ "$1" = 'frankenphp' ]; then
    php bin/console tailwind:build --watch &

    vendor/bin/phemc watch src --no-hot &
fi

exec "$@"
