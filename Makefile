# =============================================================================
# Hotel ERP — Makefile (ops orchestration)
# =============================================================================
# Approach identique au projet de référence (app-de-gestion-des-centres-
# de-formation) : une cible par concept, switch d'env via `ENV=dev|prod`.
# =============================================================================

ENV ?= prod

# ── Validation ENV ────────────────────────────────────────────────
ifeq ($(ENV),local)
COMPOSE    = docker compose -f docker-compose.local.yml
API        = cpf_local_api
DB         = cpf_local_postgres
WORKERS    = cpf_local_worker cpf_local_scheduler
REVERB     = cpf_local_reverb
WEB        = cpf_local_web
BACKUP_DIR = ./backups/cpf-local
else ifeq ($(ENV),dev)
COMPOSE    = docker compose -f docker-compose.dev.yml
API        = cpf_dev_api
DB         = cpf_dev_postgres
WORKERS    = cpf_dev_worker cpf_dev_scheduler
REVERB     = cpf_dev_reverb
WEB        = cpf_dev_web
BACKUP_DIR = ./backups/cpf-dev
else
COMPOSE    = docker compose
API        = cpf_api
DB         = cpf_postgres
WORKERS    = cpf_worker cpf_scheduler
REVERB     = cpf_reverb
WEB        = cpf_web
BACKUP_DIR = ./backups/cpf-prod
endif

.PHONY: help up down build restart logs logs-api logs-web shell tinker artisan \
        migrate migrate-fresh seed cache-clear cache-warm \
        queue-restart queue-monitor db-backup deploy check-env \
        dev-up dev-down dev-build dev-deploy dev-logs dev-shell dev-db-backup \
        local-up local-down local-build local-logs local-shell local-db-backup

help: ## Afficher l'aide
	@echo "Usage: make <cible> [ENV=dev|prod]"
	@echo "       ENV non spécifié = prod"
	@echo ""
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| sort | awk 'BEGIN{FS=":.*?## "}; {printf "  \033[36m%-22s\033[0m %s\n", $$1, $$2}'

# ── Validation ENV (échoue sur valeur invalide) ───────────────────
check-env:
	@if [ "$(ENV)" != "local" ] && [ "$(ENV)" != "dev" ] && [ "$(ENV)" != "prod" ]; then \
		echo "❌ ENV invalide: $(ENV). Valeurs acceptées: local, dev, prod"; \
		exit 1; \
	fi

# ── Docker ───────────────────────────────────────
up: check-env ## Démarrer tous les conteneurs
	$(COMPOSE) up -d --wait

down: check-env ## Arrêter tous les conteneurs
	$(COMPOSE) down

build: check-env ## Reconstruire l'image app
	$(COMPOSE) build --pull --no-cache $(API)

restart: check-env ## Redémarrer app + workers
	$(COMPOSE) restart $(API) $(WORKERS)

logs: check-env ## Voir les logs en temps réel
	$(COMPOSE) logs -f --tail=100 $(API) $(WORKERS)

logs-api: check-env ## Logs API seulement
	$(COMPOSE) logs -f --tail=100 $(API)

logs-web: check-env ## Logs web seulement
	$(COMPOSE) logs -f --tail=100 $(WEB)

# ── Application ───────────────────────────────
shell: check-env ## Ouvrir un shell dans le conteneur app
	$(COMPOSE) exec $(API) bash

tinker: check-env ## Laravel Tinker
	$(COMPOSE) exec $(API) php artisan tinker

artisan: check-env ## Exécuter une commande artisan (make artisan CMD="route:list")
	$(COMPOSE) exec $(API) php artisan $(CMD)

# ── Cache ──────────────────────────────────────
cache-clear: check-env ## Vider tous les caches Laravel
	$(COMPOSE) exec $(API) php artisan optimize:clear

cache-warm: check-env ## Remettre les caches en place
	$(COMPOSE) exec $(API) php artisan config:cache
	$(COMPOSE) exec $(API) php artisan route:cache
	$(COMPOSE) exec $(API) php artisan view:cache
	$(COMPOSE) exec $(API) php artisan event:cache

# ── Base de données ────────────────────────────
migrate: check-env ## Lancer les migrations
	$(COMPOSE) exec $(API) php artisan migrate --force

migrate-fresh: check-env ## Reset + migrations + seeds (⚠ DÉTRUIT LES DONNÉES)
	$(COMPOSE) exec $(API) php artisan migrate:fresh --seed --force

seed: check-env ## Lancer les seeders
	$(COMPOSE) exec $(API) php artisan db:seed --force

db-backup: check-env ## Sauvegarder la base (rotation 7j)
	@mkdir -p $(BACKUP_DIR)
	$(COMPOSE) exec -T $(DB) sh -c \
		'pg_dump -U"$$POSTGRES_SUPERUSER" "$$POSTGRES_DB" --no-owner --clean --if-exists' \
		| gzip > $(BACKUP_DIR)/backup_$$(date +%Y%m%d_%H%M%S).sql.gz
	@find $(BACKUP_DIR) -name "backup_*.sql.gz" -mtime +7 -delete
	@echo "✅ Backup créé dans $(BACKUP_DIR)" && ls -lh $(BACKUP_DIR)/

# ── Queues ─────────────────────────────────────
queue-restart: check-env ## Redémarrer les workers de queue
	$(COMPOSE) exec $(API) php artisan queue:restart
	$(COMPOSE) restart $(WORKERS)

queue-monitor: check-env ## Surveiller les queues
	$(COMPOSE) exec $(API) php artisan queue:monitor redis:default,notifications,exports

# ── Déploiement ────────────────────────────────
deploy: db-backup ## Déploiement complet (backup → build → rolling up)
	$(COMPOSE) build --pull $(API)
	$(COMPOSE) up -d --no-deps --wait $(API)
	$(COMPOSE) up -d --no-deps $(WORKERS)
	$(COMPOSE) up -d --no-deps $(REVERB)
	$(COMPOSE) up -d --no-deps $(WEB)
	@echo "✅ Déploiement $(ENV) terminé."

# ── Raccourcis dev ─────────────────────────────
dev-up: ## [DEV] Démarrer l'environnement dev
	$(MAKE) up ENV=dev

dev-down: ## [DEV] Arrêter l'environnement dev
	$(MAKE) down ENV=dev

dev-build: ## [DEV] Rebuild image dev
	$(MAKE) build ENV=dev

dev-deploy: ## [DEV] Déploiement dev (build → rolling up)
	$(MAKE) deploy ENV=dev

dev-logs: ## [DEV] Logs dev en temps réel
	$(MAKE) logs ENV=dev

dev-shell: ## [DEV] Shell dans le conteneur app dev
	$(MAKE) shell ENV=dev

dev-db-backup: ## [DEV] Sauvegarder la base dev
	$(MAKE) db-backup ENV=dev

# ── Raccourcis local (machine du dev) ──────────
local-up: ## [LOCAL] Démarrer la stack locale
	$(MAKE) up ENV=local

local-down: ## [LOCAL] Arrêter la stack locale
	$(MAKE) down ENV=local

local-build: ## [LOCAL] Rebuild images locales
	$(MAKE) build ENV=local

local-logs: ## [LOCAL] Logs locaux en temps réel
	$(MAKE) logs ENV=local

local-shell: ## [LOCAL] Shell dans le conteneur app local
	$(MAKE) shell ENV=local

local-db-backup: ## [LOCAL] Sauvegarder la base locale
	$(MAKE) db-backup ENV=local