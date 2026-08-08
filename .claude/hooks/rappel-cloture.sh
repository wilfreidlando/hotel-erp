#!/usr/bin/env bash
# Rappelle en fin de tâche ce qui est systématiquement oublié.
cat >&2 <<'TXT'

──────────────────────────────────────────────────────────────
  AVANT DE CONSIDÉRER LA TÂCHE TERMINÉE

  1. Si du code a changé :
     · la FICHE MODULE est-elle à jour, dans ce même lot ?
     · l'AVANCEMENT (docs/05-execution/plan.md) est-il à jour ?

  2. Les trois questions :
     · si le réseau tombe maintenant, que se passe-t-il —
       et ce qui est écrit, où va-t-il ?
     · un autre établissement peut-il voir cette donnée ?
     · cette règle est-elle vérifiable sans ouvrir l'interface ?

  3. Un arbitrage a-t-il été nécessaire ?
     → il doit être au journal des décisions, pas seulement
       dans la conversation.

  Référence : docs/03-developpement/definition-of-done.md
──────────────────────────────────────────────────────────────
TXT
exit 0
