#!/usr/bin/env bash
# =============================================================================
# Hotel ERP — wait-for-services.sh
# =============================================================================
# Polls `docker compose ps` until every long-running service reports its
# healthcheck status as "healthy" (or "running" if no healthcheck is
# defined, e.g. MailHog). Useful as a pre-flight check before running
# migrations, seeders, or E2E tests.
#
# Usage:
#   ./scripts/wait-for-services.sh                 # wait for default services
#   ./scripts/wait-for-services.sh --timeout 300   # wait up to 5 minutes
#   ./scripts/wait-for-services.sh --services api,infra-postgres
#   ./scripts/wait-for-services.sh --quiet         # suppress per-iteration logs
#
# Exit codes:
#   0  all required services are healthy
#   1  timed out before reaching the goal
#   2  docker / docker compose not available
#   3  invalid arguments
# =============================================================================

set -euo pipefail

# ---- Defaults ---------------------------------------------------------------
TIMEOUT=180          # seconds
INTERVAL=3           # seconds between checks
QUIET=0
SERVICES=(
  "infra-postgres"
  "infra-redis"
  "infra-minio"
  "infra-powersync"
  "api"
  "web"
)

# ---- Argument parsing -------------------------------------------------------
usage() {
  sed -n '2,25p' "$0"
  exit 3
}

while [[ $# -gt 0 ]]; do
  case "$1" in
    --timeout)
      TIMEOUT="$2"
      shift 2
      ;;
    --interval)
      INTERVAL="$2"
      shift 2
    ;;
    --services)
      IFS=',' read -r -a SERVICES <<< "$2"
      shift 2
      ;;
    --quiet)
      QUIET=1
      shift
      ;;
    -h|--help)
      usage
      ;;
    *)
      echo "Unknown argument: $1" >&2
      usage
      ;;
  esac
done

# ---- Sanity checks ----------------------------------------------------------
if ! command -v docker >/dev/null 2>&1; then
  echo "✗ docker CLI not found in PATH" >&2
  exit 2
fi

if ! docker compose version >/dev/null 2>&1; then
  echo "✗ docker compose plugin not available" >&2
  exit 2
fi

# ---- Helpers ----------------------------------------------------------------
log() {
  [[ "$QUIET" -eq 0 ]] && echo "$@"
}

is_healthy() {
  local svc="$1"
  # `docker compose ps --format json` outputs one JSON object per line.
  # We filter for the service name and inspect .Health / .State.
  local state
  state=$(docker compose ps --format json --status running 2>/dev/null \
          | jq -s --arg svc "$svc" \
            '[.[] | select(.Service == $svc)][0] // {} | .Health // .State // "absent"')
  case "$state" in
    healthy|running) return 0 ;;
    *)               return 1 ;;
  esac
}

# ---- Main loop --------------------------------------------------------------
log "Waiting up to ${TIMEOUT}s for ${#SERVICES[@]} service(s) to be healthy..."
log ""

start_epoch=$(date +%s)
deadline=$(( start_epoch + TIMEOUT ))

while :; do
  now=$(date +%s)
  if [[ "$now" -ge "$deadline" ]]; then
    echo ""
    echo "✗ Timed out after ${TIMEOUT}s. Current state:" >&2
    docker compose ps >&2 || true
    exit 1
  fi

  pending=()
  ready=()
  for svc in "${SERVICES[@]}"; do
    if is_healthy "$svc"; then
      ready+=("$svc")
    else
      pending+=("$svc")
    fi
  done

  [[ "$QUIET" -eq 0 ]] && printf "\r⏳ %d/%d ready — waiting on: %s" \
    "${#ready[@]}" "${#SERVICES[@]}" "${pending[*]:-none}"

  if [[ "${#pending[@]}" -eq 0 ]]; then
    echo ""
    log "✓ All services healthy."
    exit 0
  fi

  sleep "$INTERVAL"
done
