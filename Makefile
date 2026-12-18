# Everything runs in the php container of etc/docker/compose.yaml: the app (FrankenPHP and the
# Mercure hub), and the phemc and Tailwind watchers. The database is a SQLite file in var/. The
# host needs Docker only.
DC := docker compose
EXEC := $(DC) exec php

.PHONY: up start down logs sh console composer seed check test

## Build the image, install the dependencies and start the services: http://localhost:8000
up: vendor/autoload.php
	$(DC) up -d --build --wait

vendor/autoload.php: composer.lock
	$(DC) build php
	$(DC) run --rm --no-deps php composer install --no-interaction
	@touch $@

## Get the demo ready: start the services, create the schema and load the demo data.
start: up seed

## Stop the services.
down:
	$(DC) down

## Follow the logs of the services.
logs:
	$(DC) logs -f

## Open a shell in the app container.
sh:
	$(EXEC) bash

## Run a console command: make console c="debug:router"
console:
	$(EXEC) bin/console $(c)

## Run Composer: make composer c="require foo/bar"
composer:
	$(EXEC) composer $(c)

## Create the schema and load the demo data (this empties the database).
seed:
	$(EXEC) bin/console doctrine:schema:drop --full-database --force
	$(EXEC) bin/console doctrine:schema:create
	$(EXEC) bin/console doctrine:fixtures:load -n

## Check the .phem files.
check:
	$(EXEC) vendor/bin/phemc check src

## Run the e2e tests in Chromium (tests/E2e/), in a second container of the php service and in
## their own database. Pass PHPUnit options with ARGS="--filter Board".
test:
	$(DC) run --rm --build php bin/e2e $(ARGS)
