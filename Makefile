# =============================================================================
# Hotel ERP — DevOps entry points
# =============================================================================
# Single Makefile for the whole monorepo. Every command talks to the
# docker-compose stack defined in ./docker-compose.yml.
#
# Quick reference:
#   make help        # list every target with a one-line description
#   make up          # boot the full stack (Postgres, Redis, MinIO, ...)
#   make down        # stop the full stack (keeps volumes)
#   make logs        # tail logs from every service
#   make ps          # show container status
#   make migrate     # run Laravel migrations
#   make test        # run the API test suite (Pest)
#   make shell-api   # open a bash shell in the Laravel container
#   make fresh       # nuke + re-migrate + seed (dev only)
#
# Conventions:
#   - The Laravel app always lives in the `hotel-erp-api` container.
#   - The Next.js app always lives in the `hotel-erp-web` container.
#   - Infra services (db, cache, sync, storage) are prefixed with `infra-`.
# =============================================================================

# Use bash for shell expansions (e.g. in `help`). On Windows you need Git Bash
# or WSL. PowerShell users: just call docker compose directly, the Makefile is
# a thin wrapper anyway.
SHELL := /bin/bash
.SHELLFLAGS := -eu -o pipefail -c

# ---- Project metadata -------------------------------------------------------
COMPOSE      ?= docker compose
PROJECT_NAME := hotel-erp-dev

# Container names — these are hard-coded in docker-compose.yml via
# `container_name:`. Kept here as variables so the targets stay readable and
# so a future rename only happens in one place.
API_CTN   := hotel-erp-api
WEB_CTN   := hotel-erp-web
DB_CTN    := hotel-erp-postgres
REDIS_CTN := hotel-erp-redis

# ---- ANSI colours (only when stdout is a TTY) --------------------------------
ifneq (,$(TERM))
GREEN  := \033[32m
YELLOW := \033[33m
CYAN   := \033[36m
RESET  := \033[0m
else
GREEN  :=
YELLOW :=
CYAN   :=
RESET  :=
endif

define announce
	@printf "$(CYAN)▶ $(1)$(RESET)\n"
endef

.DEFAULT_GOAL := help

# =============================================================================
# Help (default target)
# =============================================================================
.PHONY: help
help: ## Show this help message
	@printf "$(GREEN)Hotel ERP — available make targets$(RESET)\n\n"
	@printf "Usage:\n  make <target>\n\nTargets:\n"
	@awk 'BEGIN {FS = ":.*##"; printf ""} \
		/^[a-zA-Z_-]+:.*?##/ { printf "  $(CYAN)%-15s$(RESET) %s\n", $$1, $$2 }' \
		$(MAKEFILE_LIST)

# =============================================================================
# Stack lifecycle
# =============================================================================
.PHONY: up
up: ## Start the full stack in detached mode
	$(call announce,Booting stack $(PROJECT_NAME))
	$(COMPOSE) up -d
	@printf "$(GREEN)✓ Stack up. Run '$(YELLOW)make ps$(GREEN)' to check health.$(RESET)\n"

.PHONY: down
down: ## Stop the full stack (keeps volumes)
	$(call announce,Stopping stack)
	$(COMPOSE) down
	@printf "$(GREEN)✓ Stack stopped. Data volumes preserved.$(RESET)\n"

.PHONY: down-v
down-v: ## Stop the stack AND wipe volumes (DESTRUCTIVE)
	$(call announce,Nuking stack and volumes)
	$(COMPOSE) down -v
	@printf "$(YELLOW)⚠ Stack stopped and volumes removed.$(RESET)\n"

.PHONY: restart
restart: ## Restart the full stack (down + up)
	$(COMPOSE) restart

.PHONY: build
build: ## Build / rebuild the application images (api, web)
	$(call announce,Building application images)
	$(COMPOSE) build

.PHONY: build-no-cache
build-no-cache: ## Build images from scratch (no cache)
	$(COMPOSE) build --no-cache

.PHONY: pull
pull: ## Pull the latest infra images
	$(COMPOSE) pull

.PHONY: ps
ps: ## Show container status + health
	$(call announce,Container status)
	$(COMPOSE) ps

# =============================================================================
# Logs
# =============================================================================
.PHONY: logs
logs: ## Tail logs from every service (Ctrl-C to exit)
	$(COMPOSE) logs -f

.PHONY: logs-api
logs-api: ## Tail logs from the Laravel API container
	$(COMPOSE) logs -f api

.PHONY: logs-web
logs-web: ## Tail logs from the Next.js web container
	$(COMPOSE) logs -f web

.PHONY: logs-db
logs-db: ## Tail logs from Postgres
	$(COMPOSE) logs -f infra-postgres

# =============================================================================
# Laravel / API shortcuts
# =============================================================================
.PHONY: shell-api
shell-api: ## Open an interactive bash shell in the Laravel API container
	docker exec -it $(API_CTN) bash

.PHONY: shell-web
shell-web: ## Open an interactive shell in the Next.js web container
	docker exec -it $(WEB_CTN) sh

.PHONY: migrate
migrate: ## Run Laravel migrations (idempotent, safe in dev)
	$(call announce,Running migrations)
	docker exec -it $(API_CTN) php artisan migrate

.PHONY: rollback
rollback: ## Roll back the last Laravel migration batch
	$(call announce,Rolling back last migration batch)
	docker exec -it $(API_CTN) php artisan migrate:rollback

.PHONY: seed
seed: ## Run the Laravel database seeders
	$(call announce,Seeding database)
	docker exec -it $(API_CTN) php artisan db:seed

.PHONY: fresh
fresh: ## Wipe DB, re-migrate, and seed (DESTRUCTIVE — dev only)
	$(call announce,Wiping + migrating + seeding)
	docker exec -it $(API_CTN) php artisan migrate:fresh --seed

.PHONY: tinker
tinker: ## Open a Laravel Tinker REPL
	docker exec -it $(API_CTN) php artisan tinker

.PHONY: test
test: ## Run the Laravel / Pest test suite
	$(call announce,Running test suite)
	docker exec -it $(API_CTN) php artisan test

.PHONY: pint
pint: ## Run Laravel Pint (PSR-12 auto-fix)
	docker exec -it $(API_CTN) vendor/bin/pint

.PHONY: pint-test
pint-test: ## Run Pint in --test mode (CI style, no fixes)
	docker exec -it $(API_CTN) vendor/bin/pint --test

.PHONY: stan
stan: ## Run PHPStan static analysis at level 9
	docker exec -it $(API_CTN) vendor/bin/phpstan analyse --memory-limit=512M

# =============================================================================
# Composer / pnpm helpers (re-runs install in the right container)
# =============================================================================
.PHONY: composer-install
composer-install: ## composer install in the API container
	docker exec -it $(API_CTN) composer install

.PHONY: composer-update
composer-update: ## composer update in the API container
	docker exec -it $(API_CTN) composer update

.PHONY: composer-audit
composer-audit: ## composer audit (CVE scan)
	docker exec -it $(API_CTN) composer audit

.PHONY: pnpm-install
pnpm-install: ## pnpm install in the web container
	docker exec -it $(WEB_CTN) pnpm install

# =============================================================================
# Database utilities
# =============================================================================
.PHONY: psql
psql: ## Open a psql shell on the Postgres container (DB: hotel_erp)
	docker exec -it $(DB_CTN) psql -U postgres -d hotel_erp

.PHONY: redis-cli
redis-cli: ## Open a redis-cli shell on the Redis container
	docker exec -it $(REDIS_CTN) redis-cli

.PHONY: db-backup
db-backup: ## Dump the hotel_erp database to ./backups/hotel_erp_<timestamp>.sql
	$(call announce,Backing up database)
	@mkdir -p backups
	@docker exec $(DB_CTN) pg_dump -U postgres -d hotel_erp > backups/hotel_erp_$$(date +%Y%m%d_%H%M%S).sql
	@printf "$(GREEN)✓ Backup written to ./backups/$(RESET)\n"

.PHONY: db-restore
db-restore: ## Restore the most recent backup: make db-restore FILE=backups/hotel_erp_xxx.sql
	@test -n "$(FILE)" || (echo "Usage: make db-restore FILE=backups/xxx.sql" && exit 1)
	$(call announce,Restoring $(FILE))
	@cat $(FILE) | docker exec -i $(DB_CTN) psql -U postgres -d hotel_erp
	@printf "$(GREEN)✓ Restore complete.$(RESET)\n"

# =============================================================================
# House-keeping
# =============================================================================
.PHONY: prune
prune: ## Remove dangling Docker images, networks, and build cache
	docker image prune -f
	docker network prune -f
	docker builder prune -f

.PHONY: clean
clean: down ## Stop stack and remove project containers/networks (keeps volumes)
	$(COMPOSE) rm -fsv

.PHONY: nuke
nuke: ## ⚠ DESTRUCTIVE: stop + remove containers, networks, volumes, and images
	$(COMPOSE) down -v --rmi all --remove-orphans
	@printf "$(YELLOW)⚠ Full nuke done — next 'make up' is a cold start.$(RESET)\n"
