#!/usr/bin/env python3
"""Refuse toute ecriture dans specs/.

Les cahiers des charges sont historiques : on ne les corrige jamais pour les
faire coincider avec la cible, ce serait effacer la trace de l'evolution du
produit. Toute divergence se documente dans docs/.
"""
import json
import sys

RAISON = (
    "specs/ est historique et ne se modifie jamais. Les cahiers des charges "
    "decrivent l'intention d'origine ; on ne les corrige pas pour les faire "
    "coincider avec la cible, ce serait effacer la trace de l'evolution du "
    "produit. Documente la divergence dans docs/ et, si elle resulte d'un "
    "arbitrage, ajoute une entree au journal des decisions."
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
                    "permissionDecision": "deny",
                    "permissionDecisionReason": RAISON,
                }
            },
            sys.stdout,
        )
    return 0


if __name__ == "__main__":
    sys.exit(main())
