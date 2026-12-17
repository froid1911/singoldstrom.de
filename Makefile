# Singoldstrom – Abkürzungen für die lokale Entwicklung
# Alle Befehle laufen in den Docker-Containern.

DC      = docker compose
PHP     = $(DC) exec php
NODE    = $(DC) run --rm node
# LOCAL=1 führt PHP- und Node-Befehle ohne Docker aus (z. B. in der CI oder in einer Sandbox)
ifdef LOCAL
PHP     =
NODE    = cd frontend &&
endif
export UID := $(shell id -u)
export GID := $(shell id -g)

.PHONY: help up down build restart logs sh db-reset install test coverage lint fix fmt-check analyze \
        npm-install npm-test npm-coverage typecheck check cron hooks fixtures \
        mastr-extract mastr-import charging-extract charging-import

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

install: ## Composer-Abhängigkeiten installieren (npm installiert der node-Service selbst beim Start)
	$(PHP) composer install

db-reset: ## Dev-Datenbank neu aufsetzen und migrieren
	$(PHP) bin/console doctrine:database:drop --force --if-exists
	$(PHP) bin/console doctrine:database:create
	$(PHP) bin/console doctrine:migrations:migrate -n

mastr-extract: ## Echten MaStR-Export laden (mehrere GB, nach var/mastr) und auf Schwabmünchen filtern
	$(PHP) php -d memory_limit=1G bin/console app:mastr:extract var/mastr --download --output var/mastr/mastr-schwabmuenchen.json

mastr-import: ## Gefilterte MaStR-Daten (var/mastr/mastr-schwabmuenchen.json) in die Dev-DB importieren
	$(PHP) bin/console app:mastr:import var/mastr/mastr-schwabmuenchen.json --force

charging-extract: ## Echtes Ladesäulenregister laden und auf den Umkreis filtern (nach var/charging)
	mkdir -p var/charging
	$(PHP) bin/console app:charging:extract var/charging/ladesaeulenregister.csv --download --output var/charging/charging-schwabmuenchen.json

charging-import: ## Gefilterte Ladesäulen in die Dev-DB importieren
	$(PHP) bin/console app:charging:import var/charging/charging-schwabmuenchen.json

fixtures: ## Dev-Datenbank füllen: echte Daten aus var/ (falls vorhanden) oder tests/Fixtures, dazu synthetische Einstrahlung
	$(PHP) bin/console doctrine:fixtures:load -n

test: ## PHPUnit ausführen
	$(PHP) bin/phpunit

coverage: ## PHPUnit mit Coverage (Gate 80 %)
	$(PHP) php -d pcov.enabled=1 -d xdebug.mode=off bin/phpunit --coverage-text --coverage-clover var/coverage/clover.xml --coverage-html var/coverage/html
	$(PHP) php bin/coverage-check.php var/coverage/clover.xml 80

lint: ## Mago Lint
	$(PHP) vendor/bin/mago lint

fix: ## Mago Format
	$(PHP) vendor/bin/mago format

fmt-check: ## Mago Format prüfen, ohne zu schreiben
	$(PHP) vendor/bin/mago format --check

analyze: ## Mago Analyse
	$(PHP) vendor/bin/mago analyze

npm-install: ## npm-Abhängigkeiten im laufenden node-Service neu installieren (nach make up)
ifdef LOCAL
	$(NODE) npm install
else
	$(DC) exec node npm install
endif

npm-test: ## Vitest ausführen
	$(NODE) npm run test -- --run

npm-coverage: ## Vitest mit Coverage (Gate 80 %)
	$(NODE) npm run test -- --run --coverage

typecheck: ## TypeScript prüfen
	$(NODE) npx tsc --noEmit

check: lint fmt-check analyze coverage typecheck npm-coverage ## Alles prüfen, was auch die CI prüft (inkl. Coverage-Gates)

cron: ## Cron-Simulation (alle 15 Minuten) mitstarten
	$(DC) --profile cron up -d cron

hooks: ## Git-Hooks aktivieren (Conventional-Commits-Check)
	git config core.hooksPath .githooks
