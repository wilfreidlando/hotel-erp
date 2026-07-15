#!/usr/bin/env bash
# ============================================================================
# Hotel ERP — Portable local-dev stack launcher (macOS / Linux / WSL)
# ----------------------------------------------------------------------------
# Idempotent. Safe to re-run. Designed to work on a fresh checkout of the
# repo on any machine that has Docker installed. Brings the entire stack up:
# postgres, redis, minio, mailhog, api (Laravel + nginx + supervisord), web
# (Next.js dev).
#
# Usage:
#   ./up.sh            # start everything in the background
#   ./up.sh --build    # force a fresh build of all images
#   ./up.sh --logs     # tail the logs after starting
#   ./up.sh --down     # stop everything (keeps volumes)
#   ./up.sh --wipe     # DANGER: stop + remove all volumes (deletes DB data)
# ============================================================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

DO_BUILD=""
DO_LOGS=""
DO_DOWN=""
DO_WIPE=""
DO_WAIT="1"

while [[ $# -gt 0 ]]; do
    case "$1" in
        --build)   DO_BUILD="1"; shift ;;
        --logs)    DO_LOGS="1"; shift ;;
        --down)    DO_DOWN="1"; shift ;;
        --wipe)    DO_WIPE="1"; shift ;;
        --no-wait) DO_WAIT=""; shift ;;
        -h|--help)
            sed -n '2,21p' "$0"
            exit 0
            ;;
        *)
            echo "[ERROR] unknown argument: $1"
            sed -n '2,21p' "$0"
            exit 1
            ;;
    esac
done

# ---- 1. Check Docker ------------------------------------------------------
if ! command -v docker >/dev/null 2>&1; then
    echo "[ERROR] 'docker' CLI not found. Install Docker Desktop or docker-engine."
    exit 1
fi

if ! docker info >/dev/null 2>&1; then
    echo "[INFO] Docker daemon not responding."
    # Try to start Docker Desktop on macOS.
    if [[ "$(uname)" == "Darwin" ]] && [[ -d "/Applications/Docker.app" ]]; then
        echo "[INFO] Starting Docker Desktop..."
        open -a Docker
    fi
    echo "[INFO] Waiting for Docker daemon (up to 120s)..."
    for i in $(seq 1 24); do
        sleep 5
        if docker info >/dev/null 2>&1; then break; fi
    done
    if ! docker info >/dev/null 2>&1; then
        echo "[ERROR] Docker daemon did not start in 120s. Aborting."
        exit 1
    fi
fi
echo "[OK] Docker daemon up."

# ---- 2. Down / wipe modes -------------------------------------------------
if [[ -n "$DO_WIPE" ]]; then
    echo "[WARN] Wiping all volumes (DB data will be lost)..."
    docker compose down -v
    exit 0
fi
if [[ -n "$DO_DOWN" ]]; then
    echo "[INFO] Stopping stack..."
    docker compose down
    exit 0
fi

# ---- 3. Build images if requested or missing ------------------------------
if [[ -n "$DO_BUILD" ]]; then
    echo "[INFO] Building all images (this may take several minutes)..."
    docker compose build
else
    for img in $(docker compose config --images); do
        if ! docker image inspect "$img" >/dev/null 2>&1; then
            echo "[INFO] Image $img missing, building..."
            docker compose build "$img"
        fi
    done
fi

# ---- 4. Start stack -------------------------------------------------------
echo "[INFO] Starting stack..."
docker compose up -d

# ---- 5. Wait for healthchecks --------------------------------------------
if [[ -n "$DO_WAIT" ]]; then
    echo "[INFO] Waiting for services to be healthy (up to 5 min)..."
    for i in $(seq 1 30); do
        sleep 10
        UNHEALTHY=$(docker compose ps --format '{{.Name}}:{{.Status}}' | grep -v "(healthy)" | grep -E ":(running|healthy)" || true)
        if [[ -z "$UNHEALTHY" ]]; then
            echo "[OK] All services healthy."
            break
        fi
        if [[ $i -eq 30 ]]; then
            echo "[WARN] Some services still not healthy after 5 min. Check: docker compose ps"
        fi
    done
fi

# ---- 6. Print access URLs ------------------------------------------------
cat <<'EOF'

================================================================
  Hotel ERP stack is up.
================================================================
  Back-office web app:    http://localhost:3000
  API (Laravel 12):       http://localhost:8000
  API health:             http://localhost:8000/api/v1/health
  Postgres (psql):        localhost:5432  (postgres / postgres)
                          DB: hotel_erp, app_user / app_user_password
  Redis:                  localhost:6379
  MinIO console:          http://localhost:9001  (min-admin / min-admin-password)
  MailHog (catch-all):    http://localhost:8025
================================================================

EOF

# ---- 7. Tail logs if requested ------------------------------------------
if [[ -n "$DO_LOGS" ]]; then
    echo "[INFO] Tailing logs (Ctrl-C to stop)..."
    docker compose logs -f
fi
