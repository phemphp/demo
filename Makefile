# The Symfony CLI finds the containers only with this variable in the environment.
export COMPOSE_PROJECT_NAME := phem-demo

.PHONY: up down seed serve check

## Start Postgres, then the web server with the phemc and Tailwind watchers.
up:
	docker compose up -d --wait
	symfony serve -d

## Stop the web server and the containers.
down:
	-symfony server:stop
	docker compose down

## Create the schema and load the demo users (this empties the database).
seed:
	symfony console doctrine:migrations:migrate -n
	symfony console doctrine:fixtures:load -n

## Check the .phem files.
check:
	vendor/bin/phemc check src
