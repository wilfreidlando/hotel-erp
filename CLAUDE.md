@AGENTS.md

# Instructions de session

## Avant d'écrire du code

1. Lire la **fiche du module** concerné dans `docs/01-metier/modules/`, y compris sa section « Écarts avec le code actuel »
2. Vérifier que le travail correspond à une **règle numérotée**. Si la règle n'existe pas ou est ambiguë : **ne pas trancher seul** — signaler, proposer des options, demander l'arbitrage
3. Si une décision d'architecture est nécessaire : **écrire l'ADR avant de coder**

## La règle qui prime sur toutes

**La documentation `docs/` fait foi.** Un écart entre le code et une fiche est **un défaut du code**, jamais une mise à jour de la fiche.

Le code de ce dépôt a été produit sans gouvernance et ne respecte pas le métier voulu. Le lire pour comprendre le comportement actuel — **jamais** pour en déduire une règle.

## Ne jamais faire

- Introduire une condition sur l'identité d'un établissement, d'un groupe ou d'une marque
- Coder en dur une règle qui varie d'un hôtel à l'autre (horaire, taux, délai, seuil)
- Employer « tenant » pour désigner autre chose que l'établissement
- Mettre une règle métier dans un point d'entrée ou dans un écran
- **Ouvrir l'écriture locale d'un domaine avant que son circuit de remontée existe et soit prouvé**
- Écrire un solde plutôt qu'écrire un fait
- Résoudre un conflit par écrasement sur une donnée financière
- Créer un mécanisme transversal qui neutralise le cloisonnement entre niveaux

## Avant de déclarer terminé

Parcourir `docs/03-developpement/definition-of-done.md`. Les trois questions finales, dans l'ordre :

1. **Si le réseau tombe maintenant, que se passe-t-il ?** Et ce qui est écrit, où va-t-il ?
2. **Un autre établissement peut-il voir cette donnée ?** Si ce n'est pas prouvé par un test, la réponse est peut-être oui
3. **Cette règle est-elle vérifiable sans ouvrir l'interface ?** Sinon elle est au mauvais endroit

Et mettre à jour la fiche module **dans le même lot** que le code.

## Langue

Documentation, commentaires et échanges en **français**. Le produit s'affiche en français et en anglais — aucune chaîne de texte en dur dans un écran.

## Skills disponibles

| Skill | Quand |
|---|---|
| `/module` | Travailler sur un module métier |
| `/ecran` | Créer ou reprendre un écran |
| `/adr` | Formaliser une décision d'architecture |
| `/conformite` | Vérifier qu'un travail respecte le cadre |
