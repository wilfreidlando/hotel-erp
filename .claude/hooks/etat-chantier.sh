#!/usr/bin/env bash
# Affiche à l'ouverture de session où en est le plan d'exécution.
set -euo pipefail
plan="docs/05-execution/plan.md"
[[ -f "$plan" ]] || exit 0

encours=$(grep -E '^\| \*\*[0-9]+\*\*' "$plan" | grep '🟨' | head -3 || true)
suivant=$(grep -E '^\| \*\*[0-9]+\*\*' "$plan" | grep '⬜' | head -1 || true)

{
  echo ""
  echo "── PLAN D'EXÉCUTION ──────────────────────────────────────────"
  if [[ -n "$encours" ]]; then
    echo "  En cours :"
    printf '%s\n' "$encours" | sed 's/^/    /'
  else
    echo "  Aucun chantier en cours."
  fi
  [[ -n "$suivant" ]] && { echo "  Prochain :"; printf '%s\n' "$suivant" | sed 's/^/    /'; }
  echo "  Détail : docs/05-execution/plan.md"
  echo "──────────────────────────────────────────────────────────────"
} >&2
exit 0
