# Développement — cadre de travail

> **Statut** : lot 19 — soumis à validation
> **Public** : toute personne ou tout assistant qui écrit du code sur ce produit

---

## Les trois documents de ce dossier

| Document | Ce qu'il fixe | Quand le lire |
|---|---|---|
| [**Structure cible**](structure-cible.md) | Où sont les frontières dans le code, et ce qui a le droit de les traverser | Avant de créer un fichier |
| [**Cadrage UI/UX**](ui-ux.md) | Quatre surfaces, deux échelles, les états obligatoires | Avant de créer un écran |
| [**Définition de terminé**](definition-of-done.md) | Ce qu'il faut vérifier **avant** de déclarer un travail fini | Avant de dire « c'est fait » |

Ils complètent [`02-architecture/conventions.md`](../02-architecture/conventions.md), qui fixe les règles de fond.

---

## Le déroulé d'un travail

```
1. LIRE            la fiche du module + ses liaisons + ses écarts
                   │
2. VÉRIFIER        que le travail est bien couvert par une règle numérotée
                   │  sinon → signaler l'ambiguïté, ne pas trancher seul
                   ▼
3. SI DÉCISION     écrire l'ADR (architecture) ou l'entrée de journal (cadrage)
   D'ARCHITECTURE  AVANT de coder
                   │
4. CODER           dans la bonne surface, dans le bon domaine
                   │  règle métier dans une unité testable sans interface
                   ▼
5. PROUVER         un test par règle numérotée touchée
                   │  + isolation + idempotence + hors-ligne si concerné
                   ▼
6. METTRE À JOUR   la fiche module, dans le MÊME lot
                   │
7. VÉRIFIER        la définition de terminé
```

**L'étape 6 n'est pas optionnelle.** Une documentation mise à jour « plus tard » ne l'est jamais — et c'est ainsi que le cadre se périme.

---

## Les quatre oublis systématiques

Établis à partir des écarts constatés. Ce sont eux qui coûtent le plus cher à rattraper.

| # | Oubli | Ce qu'il produit |
|---|---|---|
| **1** | **Le circuit de remontée hors-ligne** | De la donnée écrite localement et **jamais récupérée** ([D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé)) |
| **2** | **L'isolation entre établissements** | Une fuite entre clients concurrents |
| **3** | **Les états d'écran** — vide, erreur, hors-ligne, droit refusé | Des écrans à moitié faits, découverts en exploitation |
| **4** | **La mise à jour de la fiche** | Un cadre qui se périme, puis qu'on cesse de lire |

---

## Par quoi commencer sur ce produit

L'ordre est déduit des dépendances et des écarts, pas d'une préférence.

| # | Chantier | Pourquoi en premier |
|---|---|---|
| **1** | Rétablir le **circuit de remontée** et le rendre visible | Tant qu'il est rompu, tout travail sur le terminal produit de la donnée perdue |
| **2** | Créer la **surface Groupe** | Le niveau n'existe pas — c'est l'écart bloquant du produit |
| **3** | Corriger les **quatre écarts critiques** | Fiche client globale · lignes de facture · conflit uniforme · chambre occupée attribuable |
| **4** | Sortir les **règles métier des points d'entrée** | Condition pour que quoi que ce soit devienne vérifiable |
| **5** | **Raccorder** les modules en vase clos | 15 liaisons absentes ([liaisons §7](../01-metier/liaisons-modules.md#7-les-liaisons-manquantes-dans-le-code)) |

Détail de l'ordre de construction des modules : [liaisons §6](../01-metier/liaisons-modules.md#6-ordre-de-construction-déduit-des-dépendances).

---

## Outillage pour l'assistant

Le dossier `.claude/` à la racine porte le cadre pour les sessions assistées :

| Élément | Rôle |
|---|---|
| `CLAUDE.md` | Instructions chargées à chaque session — importe `AGENTS.md` |
| `.claude/rules/` | Règles chargées **selon les fichiers ouverts** — service, interfaces, documentation |
| `.claude/skills/` | Procédures invocables : travailler un module, écrire un ADR, vérifier la conformité, créer un écran |

---

## Documents liés

- [Conventions](../02-architecture/conventions.md) · [Structure cible](structure-cible.md) · [UI/UX](ui-ux.md) · [Définition de terminé](definition-of-done.md)
- [Principes directeurs](../00-vision/principes-directeurs.md) · [Liaisons](../01-metier/liaisons-modules.md)
