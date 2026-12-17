# Singoldstrom – Abkürzungen für die lokale Entwicklung
# Alle Befehle laufen in den Docker-Containern.

DC      = docker compose
PHP     = $(DC) exec php
NODE    = $(DC) run --rm node
export UID := $(shell id -u)
export GID := $(shell id -g)

.PHONY: help up down build restart logs sh db-reset install test coverage lint fix analyze \
        npm-install npm-test npm-coverage typecheck check cron hooks

help: ## Diese Hilfe anzeigen
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[33m%-14s\033[0m %s\n", $$1, $$2}'

up: ## Umgebung starten (http://localhost:8080)
	$(DC) up -d --build

down: ## Umgebung stoppen
	$(DC) down

build: ## Images neu bauen
	$(DC) build --pull

restart: down up ## Neu starten

logs: ## Logs verfolgen
	$(DC) logs -f

sh: ## Shell im PHP-Container
	$(PHP) bash

install: ## Composer- und npm-Abhängigkeiten installieren
	$(PHP) composer install
	$(NODE) npm install

db-reset: ## Dev-Datenbank neu aufsetzen und migrieren
	$(PHP) bin/console doctrine:database:drop --force --if-exists
	$(PHP) bin/console doctrine:database:create
	$(PHP) bin/console doctrine:migrations:migrate -n

test: ## PHPUnit ausführen
	$(PHP) bin/phpunit

coverage: ## PHPUnit mit Coverage (Gate 80 %)
	$(PHP) php -d pcov.enabled=1 bin/phpunit --coverage-text --coverage-html var/coverage

lint: ## Mago Lint
	$(PHP) vendor/bin/mago lint

fix: ## Mago Format
	$(PHP) vendor/bin/mago format

analyze: ## Mago Analyse
	$(PHP) vendor/bin/mago analyze

npm-install: ## npm-Abhängigkeiten installieren
	$(NODE) npm install

npm-test: ## Vitest ausführen
	$(NODE) npm run test -- --run

npm-coverage: ## Vitest mit Coverage (Gate 80 %)
	$(NODE) npm run test -- --run --coverage

typecheck: ## TypeScript prüfen
	$(NODE) npx tsc --noEmit

check: lint analyze test typecheck npm-test ## Alles prüfen, was auch die CI prüft

cron: ## Cron-Simulation (alle 15 Minuten) mitstarten
	$(DC) --profile cron up -d cron

hooks: ## Git-Hooks aktivieren (Conventional-Commits-Check)
	git config core.hooksPath .githooks
