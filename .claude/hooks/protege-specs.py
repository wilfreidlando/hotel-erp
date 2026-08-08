#!/usr/bin/env python3
"""Escalade toute ecriture dans specs/ vers une confirmation explicite.

Les cahiers des charges sont historiques : on ne les corrige pas pour les faire
coincider avec la cible, ce serait effacer la trace de l'evolution du produit.
Toute divergence se documente normalement dans docs/.

Mais le porteur produit peut decider d'un ajustement des specs. Le hook ne
bloque donc pas : il ARRETE et demande une confirmation, pour qu'aucune
modification ne passe par inadvertance.
"""
import json
import sys

RAISON = (
    "specs/ est historique. Les cahiers des charges decrivent l'intention "
    "d'origine ; on ne les corrige normalement pas pour les faire coincider "
    "avec la cible, ce serait effacer la trace de l'evolution du produit. "
    "La regle par defaut est de documenter la divergence dans docs/ et, si "
    "elle resulte d'un arbitrage, d'ajouter une entree au journal des "
    "decisions.\n\n"
    "Cette modification n'est legitime que si le porteur produit a "
    "explicitement demande un ajustement des specs. Si c'est le cas, "
    "confirme. Sinon, refuse et passe par docs/."
)


def main() -> int:
    try:
        data = json.load(sys.stdin)
    except Exception:
        return 0

    chemin = (data.get("tool_input") or {}).get("file_path") or ""
    if "/specs/" in chemin or chemin.startswith("specs/"):
        json.dump(
            {
                "hookSpecificOutput": {
                    "hookEventName": "PreToolUse",
                    "permissionDecision": "ask",
                    "permissionDecisionReason": RAISON,
                }
            },
            sys.stdout,
        )
    return 0


if __name__ == "__main__":
    sys.exit(main())
