# Variables
DC=docker compose --file docker/docker-compose.yml --env-file .env
PROJECT=DearYou

-include .env
API_PORT ?= 8787
WEB_PORT ?= 3000
DB_USER ?= dearyou
DB_NAME ?= dearyou
DB_PORT_HOST ?= 55432
SEED_USER_EMAIL ?= lucas@dearyou.local

# Extra words after the target are passed through (e.g. `make test 1`)
ARGS=$(wordlist 2, $(words $(MAKECMDGOALS)), $(MAKECMDGOALS))

.PHONY: help go go-hard env up down restart wait urls ps setup ide-sync npm-install sh sh-web db-sh \
	db-migrate db-rollback db-seed test test-web test-e2e test-bruno test-all lint lint-web logs log log-web

.DEFAULT_GOAL := help

help: ## Show this help
	@printf "\nUsage: make [target]\n\n"
	@printf "Targets:\n"
	@grep -hE '^[a-zA-Z0-9_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-20s\033[0m %s\n", $$1, $$2}'
	@printf "\n"

%:
	@:

go: ## Start everything: .env, Composer install, Postgres, migrations, dev user, API and web
	@make env
	make down
	make up
	make wait
	make ide-sync
	make db-seed
	@make urls

go-hard: ## Full reset: drop the database and web volumes, then start from scratch (with the dev user)
	@make env
	$(DC) down --volumes --remove-orphans
	make up
	make wait
	make ide-sync
	make db-seed
	@make urls

env: ## Create .env from .env.example with a generated JWT secret (if missing)
	@test -f .env || ( cp .env.example .env \
		&& sed -i.bak "s/^AUTH_JWT_SECRET=$$/AUTH_JWT_SECRET=$$(openssl rand -hex 32)/" .env \
		&& rm -f .env.bak && echo "Created .env from .env.example" )

up: ## Start containers in detached mode
	$(DC) up -d --build

down: ## Stop and remove containers
	$(DC) down --remove-orphans

restart: ## Restart the API (reload PHP code)
	$(DC) restart api

wait: ## Wait until the API and the web app answer (gives up after 3 minutes)
	@printf "Waiting for the API "; for i in $$(seq 1 90); do curl -sf http://localhost:$(API_PORT)/health >/dev/null && printf " ok\n" && exit 0; printf "."; sleep 2; done; printf " timeout, see: make log\n"; exit 1
	@printf "Waiting for the web app "; for i in $$(seq 1 90); do curl -sf -o /dev/null http://localhost:$(WEB_PORT) && printf " ok\n" && exit 0; test -n "$$($(DC) ps -q --status running web)" || { printf " web container stopped, see: make log-web\n"; exit 1; }; printf "."; sleep 2; done; printf " timeout, see: make log-web\n"; exit 1

urls: ## Show the local URLs and the dev user
	@printf "\n  Web       http://localhost:$(WEB_PORT)\n  API       http://localhost:$(API_PORT)\n  Postgres  localhost:$(DB_PORT_HOST) ($(DB_USER)/$(DB_NAME))\n  Dev user  $(SEED_USER_EMAIL) (password: SEED_USER_PASSWORD in .env)\n\n"

ps: ## List the containers
	$(DC) ps

ide-sync: ## Refresh local IDE sources when the running Bootgly image changes
	@sh docker/ide-sync.sh "$$($(DC) ps -q api)"

setup: ## Install Composer dependencies (PHP-DI) and regenerate the autoload (PSR-4 for backend/modules)
	$(DC) run --rm composer

npm-install: ## Reinstall the web app Node dependencies from the lockfile (inside the container)
	$(DC) run --rm --no-deps web npm ci --no-audit --no-fund

sh: ## Open a bash shell in the API container
	$(DC) exec api bash

sh-web: ## Open a shell in the web container
	$(DC) exec web sh

db-sh: ## Open psql on the development database
	$(DC) exec db psql -U $(DB_USER) $(DB_NAME)

db-migrate: ## Run database migrations
	$(DC) run --rm --entrypoint bootgly api project $(PROJECT) migrate up

db-rollback: ## Roll back database migrations
	$(DC) run --rm --entrypoint bootgly api project $(PROJECT) migrate down

db-seed: ## Run the seeders (idempotent; creates the dev user from SEED_USER_* in .env)
	$(DC) run --rm --entrypoint bootgly api project $(PROJECT) seed run

test: ## Run the native Bootgly suite — Unit + E2E on dearyou_test (optional: suite number)
	$(DC) run --rm api-test test $(ARGS)

test-web: ## Run the web unit tests (Vitest)
	$(DC) run --rm --no-deps web npm test

test-e2e: ## Run the web E2E tests (Playwright, on the host, against the running API)
	cd frontend && npm run test:e2e -- $(ARGS)

test-bruno: ## Run the Bruno collection against the running API
	cd bruno/dear-you && npx --yes @usebruno/cli run --env local

test-all: ## Run every check: lint, native suite, web unit, Bruno and Playwright
	make lint
	make lint-web
	make test
	make test-web
	make test-bruno
	make test-e2e

lint: ## Run the Bootgly linter on the API
	$(DC) run --rm --entrypoint bootgly api lint check

lint-web: ## Run ESLint on the web app
	$(DC) run --rm --no-deps web npm run lint

logs: ## Follow all container logs
	$(DC) logs -f -n 10

log: ## Follow the API logs
	$(DC) logs -f -n 0 api

log-web: ## Follow the web app logs
	$(DC) logs -f -n 0 web
