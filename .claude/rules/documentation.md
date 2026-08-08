---
paths:
  - "docs/**"
  - "specs/**"
---

# Règles — documentation

## Hiérarchie des sources

1. **`docs/`** fait foi pour le métier et l'architecture cible
2. **`specs/`** explique l'intention d'origine — **historique, jamais corrigé** pour coïncider avec la cible
3. Le **code** n'est qu'une source d'information sur le comportement actuel. Il ne fait jamais autorité sur le métier

## Écrire une règle métier

Toute règle porte un **numéro stable** et une **source** parmi trois :

- *Specs, confirmé* — vient des cahiers des charges et reste valide
- *Déduit, à valider* — déduite du code ou du métier, attend confirmation
- *Tranché* — résulte d'un arbitrage, avec renvoi au journal des décisions

**Ne jamais introduire une règle par déduction personnelle.** Signaler l'ambiguïté, proposer des options argumentées, laisser le porteur produit arbitrer.

## Format d'une fiche module

Dans cet ordre, sans exception : objectif (une phrase) · niveaux concernés · règles numérotées avec source · données manipulées · liaisons · comportement hors-ligne avec justification · rôles et permissions · **écarts avec le code actuel** · zones ouvertes.

## Journal des décisions

- Une décision = une entrée numérotée `D-NNN`, **jamais renumérotée**
- **On ne réécrit jamais une entrée.** On en ajoute une qui la supersède, et on marque l'ancienne
- Une entrée porte son **contexte**, son **raisonnement** et ses **conséquences** — pas seulement sa conclusion

## Numérotation des modules

**M1 → M42, définitive.** Un module garde son numéro même renommé, fusionné, reporté ou abandonné.

## Vocabulaire

Le glossaire fait loi. En particulier : **« tenant » désigne toujours l'établissement**, jamais le groupe. Termes bannis : chaîne, siège, propriété, site, et « client » au sens de client du SaaS.

## Ce qu'on ne consigne pas

**Aucun taux, aucune obligation fiscale chiffrée, aucun plan comptable.** Ils doivent être établis par un fiscaliste et un juriste locaux. Une documentation de référence portant une valeur erronée est pire qu'une documentation qui renvoie explicitement à une vérification.
