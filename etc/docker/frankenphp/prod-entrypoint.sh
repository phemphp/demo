#!/bin/sh
# The entrypoint of the prod image. Before the server starts, it creates the schema and loads the
# demo data, but only when the database has no schema yet. During the load, Phem logs that it
# cannot reach the Mercure hub and the HTTP cache: the server does not run yet, and no page is open.
set -e

if [ "$1" = 'frankenphp' ] && ! php bin/console dbal:run-sql --quiet 'SELECT 1 FROM project LIMIT 1' > /dev/null 2>&1; then
    php bin/console doctrine:schema:create --no-interaction
    php bin/console doctrine:fixtures:load --no-interaction
fi

exec "$@"
