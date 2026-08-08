---
name: adr
description: Formaliser une décision d'architecture avant de coder, ou une décision de cadrage métier au journal. À utiliser dès qu'un choix non évident doit être fait et qu'aucune règle existante ne le tranche.
argument-hint: [sujet de la décision]
---

# Formaliser une décision

Sujet : **$1**

## 1. D'abord — est-ce vraiment une décision ?

| Situation | Où elle va |
|---|---|
| Choix **d'architecture technique** — comment on implémente | **ADR** dans `docs/decisions/`, numéroté à partir de **0031** |
| Choix de **cadrage métier ou de périmètre** — ce qu'il faut faire, et pourquoi | **Journal** dans `docs/00-vision/journal-decisions.md`, entrée `D-NNN` |
| Une règle existe déjà et tranche le sujet | **Ni l'un ni l'autre** — appliquer la règle |
| Le sujet est **ambigu métier** | **Ni l'un ni l'autre** — signaler, proposer, demander l'arbitrage |

**Une décision de cadrage n'est jamais prise seul.** L'assistant propose des options argumentées ; le porteur produit tranche.

## 2. Écrire avant de coder

**L'ordre compte.** Une décision écrite après coup est une justification, pas une décision.

## 3. Structure d'un ADR

```
# ADR-00NN — Titre à l'infinitif ou en affirmation

- Statut : Proposé | Accepté | Superseded par ADR-00NN
- Date
- Décideurs

## Contexte
Le problème réel, les contraintes, ce qui rend le choix non évident.

## Options considérées
Au moins deux, avec ce qui plaide pour et contre chacune.
Une option qu'on écarte sans l'avoir pesée n'était pas une option.

## Décision
Ce qui est retenu, sans ambiguïté.

## Conséquences
Positives ET négatives. Une décision sans coût assumé est mal analysée.
```

## 4. Structure d'une entrée de journal

```
### D-NNN — Énoncé de la décision

**Statut** : Acté | Ouvert | Superseded par D-NNN

**Contexte** — Pourquoi la question se pose. Ce que disent les specs,
ce que fait le code, ce qui les oppose.

**Décision** — Ce qui est retenu.

**Conséquences** — Ce que ça implique, y compris ce que ça coûte.
```

## 5. Règles d'écriture

| # | Règle |
|---|---|
| 1 | Un numéro est **définitif** — jamais réattribué, jamais renuméroté |
| 2 | **On ne réécrit jamais** une entrée existante. On en ajoute une qui la supersède, et on marque l'ancienne |
| 3 | Une décision porte son **raisonnement**, pas seulement sa conclusion. C'est le raisonnement qui sert quand on veut la réviser |
| 4 | Les **conséquences négatives** sont écrites. Une décision présentée sans coût est suspecte |
| 5 | Si la décision **corrige les specs**, le dire explicitement et renvoyer à la section concernée |

## 6. Après avoir écrit

- Répercuter dans les **fiches modules** concernées — les règles touchées portent la source *Tranché*
- Répercuter dans les documents d'**architecture** si le modèle change
- Si un ADR existant devient faux : le marquer **superseded**, ne pas le supprimer
