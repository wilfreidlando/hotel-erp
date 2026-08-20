# =============================================================================
# Hotel ERP — Makefile (ops orchestration)
# =============================================================================
# Une cible par concept, switch d'env via `ENV=local|dev|staging|prod`
# (ADR-0047). dev/staging/prod partagent EXACTEMENT la même définition de
# service (docker-compose.deploy.yml → include des composes standalone par
# projet) — seuls le nom de projet Compose et `BACKUP_DIR` varient avec
# `$(ENV)`. C'est délibéré : aucun nom de service ni de conteneur n'est
# jamais codé en dur par environnement, pour qu'un `ENV` supplémentaire
# n'exige JAMAIS de dupliquer un bloc entier (c'était le défaut qui a
# laissé `docker-compose.dev.yml` inexistant malgré son usage ici même).
# =============================================================================

ENV ?= prod

# ── Validation ENV (échoue tôt sur valeur invalide) ────────────────
ifneq ($(filter-out local dev staging prod,$(ENV)),)
$(error ENV invalide : "$(ENV)". Valeurs acceptées : local, dev, staging, prod)
endif

ifeq ($(ENV),local)
COMPOSE    = docker compose -f docker-compose.local.yml --env-file .env.local
API        = hotel-erp-local-api
DB         = hotel-erp-local-postgres
WORKERS    = hotel-erp-local-worker hotel-erp-local-scheduler
REVERB     = hotel-erp-local-reverb
WEB        = hotel-erp-local-web
BACKUP_DIR = ./backups/hotel-erp-local
else
# dev / staging / prod — même topologie (docker-compose.deploy.yml,
# ADR-0047 §3.1), distingués uniquement par le nom de projet Compose et
# par le contenu de hotel-erp-api/.env + hotel-erp-web/.env (copiés
# depuis .env.$(ENV).example, jamais commités). `--env-file` sert
# uniquement à l'interpolation ${DOCKER_NETWORK} dans le YAML — les deux
# projets doivent définir la MÊME valeur dans leur propre .env.
COMPOSE    = docker compose -f docker-compose.deploy.yml --env-file hotel-erp-api/.env -p hotel-erp-$(ENV)
API        = api-fpm
DB         = postgres
WORKERS    = api-worker api-scheduler
REVERB     = api-reverb
WEB        = web
BACKUP_DIR = ./backups/hotel-erp-$(ENV)
endif

.PHONY: help up down build restart logs logs-api logs-web shell tinker artisan \
        migrate migrate-fresh seed cache-clear cache-warm \
        queue-restart queue-monitor db-backup deploy check-env network-init healthcheck diagnose \
        sync-up sync-down sync-logs \
        dev-up dev-down dev-build dev-deploy dev-logs dev-shell dev-db-backup \
        staging-up staging-down staging-build staging-deploy staging-logs staging-shell staging-db-backup \
        local-up local-down local-build local-logs local-shell local-db-backup

help: ## Afficher l'aide
	@echo "Usage: make <cible> [ENV=local|dev|staging|prod]"
	@echo "       ENV non spécifié = prod"
	@echo ""
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| sort | awk 'BEGIN{FS=":.*?## "}; {printf "  \033[36m%-22s\033[0m %s\n", $$1, $$2}'

check-env: ## Valider ENV explicitement (les autres cibles le font déjà en se déclarant)
	@echo "✅ ENV=$(ENV) — projet Compose : $$( [ "$(ENV)" = "local" ] && echo hotel-erp-local || echo hotel-erp-$(ENV) )"

network-init: check-env ## Créer le réseau Docker interne de l'environnement (une fois, avant le premier `up`)
	@if [ "$(ENV)" = "local" ]; then \
		echo "ℹ️  ENV=local : réseau créé automatiquement par docker-compose.local.yml, rien à faire."; \
	else \
		NET=$$(grep '^DOCKER_NETWORK=' hotel-erp-api/.env | cut -d= -f2); \
		if [ -z "$$NET" ]; then echo "❌ DOCKER_NETWORK absent de hotel-erp-api/.env"; exit 1; fi; \
		docker network create "$$NET" 2>/dev/null && echo "✅ Réseau $$NET créé" || echo "ℹ️  Réseau $$NET déjà présent"; \
	fi

# ── Docker ───────────────────────────────────────
up: check-env ## Démarrer tous les conteneurs
	$(COMPOSE) up -d --wait

down: check-env ## Arrêter tous les conteneurs
	$(COMPOSE) down

build: check-env ## Reconstruire les images app + web
	$(COMPOSE) build --pull --no-cache $(API) $(WEB)

restart: check-env ## Redémarrer app + workers
	$(COMPOSE) restart $(API) $(WORKERS)

logs: check-env ## Voir les logs en temps réel
	$(COMPOSE) logs -f --tail=100 $(API) $(WORKERS)

logs-api: check-env ## Logs API seulement
	$(COMPOSE) logs -f --tail=100 $(API)

logs-web: check-env ## Logs web seulement
	$(COMPOSE) logs -f --tail=100 $(WEB)

diagnose: check-env ## Dump des logs récents SANS suivre (usage CI — `logs -f` bloquerait le job)
	$(COMPOSE) logs --tail=200 $(API) $(WORKERS) $(WEB)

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
		'pg_dump -U"$$POSTGRES_USER" "$$POSTGRES_DB" --no-owner --clean --if-exists' \
		| gzip > $(BACKUP_DIR)/backup_$$(date +%Y%m%d_%H%M%S).sql.gz
	@find $(BACKUP_DIR) -name "backup_*.sql.gz" -mtime +7 -delete
	@echo "✅ Backup créé dans $(BACKUP_DIR)" && ls -lh $(BACKUP_DIR)/

# ── Queues ─────────────────────────────────────
queue-restart: check-env ## Redémarrer les workers de queue
	$(COMPOSE) exec $(API) php artisan queue:restart
	$(COMPOSE) restart $(WORKERS)

queue-monitor: check-env ## Surveiller les queues
	$(COMPOSE) exec $(API) php artisan queue:monitor redis:default,notifications,exports

# ── Santé ───────────────────────────────────────
# Vérifie DEPUIS L'INTÉRIEUR du réseau Docker (`exec`), jamais par un
# `curl` côté hôte : aucun port n'est publié en dev/staging/prod
# (security.md) — un curl hôte échouerait toujours (bug corrigé, ADR-0047).
healthcheck: check-env ## Vérifier que l'API répond réellement (utilisé par la CI)
	$(COMPOSE) exec -T $(API) php artisan about --only=environment

# ── Sync hors-ligne (PowerSync + MongoDB) — profil "sync", opt-in ──
# ADR-0017 / ADR-0048. Jamais démarré par `up`/`deploy` seuls.
sync-up: check-env ## Démarrer PowerSync + MongoDB
	$(COMPOSE) --profile sync up -d --wait

sync-down: check-env ## Arrêter PowerSync + MongoDB
	$(COMPOSE) --profile sync stop

sync-logs: check-env ## Logs PowerSync en temps réel
	$(COMPOSE) --profile sync logs -f --tail=100

# ── Déploiement ────────────────────────────────
# Bug pré-existant corrigé ici : l'image $(WEB) n'était jamais reconstruite
# par ce target — `up -d --no-deps $(WEB)` relançait donc l'ANCIENNE image,
# le code front déployé n'était jamais réellement mis à jour.
deploy: db-backup ## Déploiement complet (backup → build → rolling up)
	$(COMPOSE) build --pull $(API) $(WEB)
	$(COMPOSE) up -d --no-deps --wait $(API)
	$(COMPOSE) up -d --no-deps $(WORKERS)
	$(COMPOSE) up -d --no-deps $(REVERB)
	$(COMPOSE) up -d --no-deps --wait $(WEB)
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

# ── Raccourcis staging (partage le VPS de dev — D-063) ─────────
staging-up: ## [STAGING] Démarrer l'environnement staging
	$(MAKE) up ENV=staging

staging-down: ## [STAGING] Arrêter l'environnement staging
	$(MAKE) down ENV=staging

staging-build: ## [STAGING] Rebuild images staging
	$(MAKE) build ENV=staging

staging-deploy: ## [STAGING] Déploiement staging (build → rolling up)
	$(MAKE) deploy ENV=staging

staging-logs: ## [STAGING] Logs staging en temps réel
	$(MAKE) logs ENV=staging

staging-shell: ## [STAGING] Shell dans le conteneur app staging
	$(MAKE) shell ENV=staging

staging-db-backup: ## [STAGING] Sauvegarder la base staging
	$(MAKE) db-backup ENV=staging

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