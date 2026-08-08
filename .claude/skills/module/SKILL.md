---
name: module
description: Travailler sur un module métier du produit — lire son cadre, coder conformément, prouver, mettre à jour sa fiche. À utiliser dès qu'une tâche touche un module numéroté M1 à M42, que ce soit pour construire, corriger ou raccorder.
argument-hint: [numéro ou nom du module]
---

# Travailler sur un module

Module concerné : **$1**

## 1. Lire le cadre — avant toute chose

Lire dans cet ordre, sans sauter :

1. La **fiche du module** dans `docs/01-metier/modules/` — en particulier ses **règles numérotées** et sa section **« Écarts avec le code actuel »**
2. Ses **liaisons** dans `docs/01-metier/liaisons-modules.md` — quelles chaînes le traversent, quels raccordements manquent
3. Son **comportement hors-ligne** dans la fiche, et `docs/02-architecture/offline-powersync.md` si le module est concerné

Puis **restituer en trois phrases** : ce que fait le module, à quel niveau il appartient, et quel est son écart le plus grave. Si ce n'est pas possible, le cadre n'a pas été lu.

## 2. Cadrer la tâche

| Question | Où chercher |
|---|---|
| La tâche correspond-elle à une **règle numérotée** ? | La fiche du module |
| Sinon, est-ce une **ambiguïté** ? | → **Ne pas trancher.** Signaler, proposer des options argumentées, demander l'arbitrage |
| La tâche est-elle **bloquée par un prérequis** ? | Les liaisons et l'ordre de construction |
| Une **décision d'architecture** est-elle nécessaire ? | → Écrire l'ADR **avant** de coder (`/adr`) |

## 3. Coder

- La **règle métier** vit dans une unité testable **sans interface et sans réseau**
- Le point d'entrée **valide, délègue, restitue**
- La règle n'est implémentée **qu'une fois** — pas une par niveau, pas une par surface
- Toute donnée nouvelle passe le **test d'appartenance** (`docs/02-architecture/multi-tenant.md` §5)
- Le vocabulaire du **glossaire** s'applique, y compris dans le code

**Si le module est hors-ligne** : vérifier que son **point de remontée existe** avant d'ouvrir la moindre écriture locale. Sans lui, l'écriture locale détruit de la donnée.

## 4. Prouver

Un test par **règle numérotée** touchée. Plus, selon le cas :

| Si le travail touche… | Prouver aussi |
|---|---|
| Une donnée | Qu'un **accès croisé entre établissements échoue** |
| Une permission | La **non-transitivité** — un rôle groupe n'ouvre aucun accès d'exploitation |
| De l'argent | Que **rejouer produit le même état final** |
| Le hors-ligne | Les **cinq preuves** de `offline-powersync.md` §8.4 |

## 5. Mettre à jour la fiche — dans le même lot

- Règles ajoutées ou modifiées, avec leur **source**
- Section **« Écarts »** : retirer ce qui est corrigé, ajouter ce qui est découvert
- **Zones ouvertes** : retirer ce qui est tranché
- Si un arbitrage a eu lieu : entrée au **journal des décisions**

Une fiche mise à jour « plus tard » ne l'est jamais.

## 6. Vérifier avant de conclure

Parcourir `docs/03-developpement/definition-of-done.md`, puis répondre aux trois questions :

1. **Si le réseau tombe maintenant, que se passe-t-il ?** Et ce qui est écrit, où va-t-il ?
2. **Un autre établissement peut-il voir cette donnée ?**
3. **Cette règle est-elle vérifiable sans ouvrir l'interface ?**

## Rappel des interdits

Aucune condition sur l'identité d'un établissement · aucune règle variable codée en dur · aucune règle métier dans un point d'entrée ou un écran · aucun solde écrit directement · aucun écrasement sur une donnée financière · aucune écriture locale sans circuit de remontée prouvé.
