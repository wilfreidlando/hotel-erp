# Vérifications automatiques

> **Statut** : contenu du [chantier 0](plan.md#chantier-0--garde-fous-mécaniques)
> **Raison d'être** : *une frontière qui n'est pas vérifiée mécaniquement redevient une intention en quelques semaines*

---

## 1. Ce document est une spécification, pas une implémentation

Il **spécifie** ce qui doit être vérifié mécaniquement. Écrire les vérifications est le **premier acte de la mission de développement**, pas de la mission documentaire.

**Exigence de départ, contre-intuitive mais essentielle** : ces vérifications doivent **échouer** lorsqu'elles sont écrites. Un jeu de contrôles qui passe du premier coup sur un code truffé d'écarts connus ne vérifie rien — il donne une fausse assurance, ce qui est pire que rien.

La bonne séquence : **écrire la vérification → la voir échouer → corriger → la voir passer**.

---

## 2. Vérifications de cloisonnement

Les plus importantes. Une seule qui manque, et l'isolation redevient une convention.

| # | Ce qui doit être vérifié | Ce que ça empêche |
|---|---|---|
| **V1** | Toute donnée d'exploitation porte l'**identité de son établissement propriétaire** | Une donnée sans propriétaire |
| **V2** | Toute donnée d'exploitation porte une **politique d'isolation au niveau du stockage** | Qu'un oubli applicatif suffise à laisser fuir |
| **V3** | Une lecture **depuis un établissement A** d'une donnée de **l'établissement B** retourne **zéro résultat** | La fuite entre clients concurrents |
| **V4** | **Aucun mécanisme ne neutralise** l'isolation de façon transversale | Le contournement « juste pour l'éditeur » |
| **V5** | Un rôle de **périmètre groupe** n'ouvre **aucun accès d'exploitation** | La transitivité des droits |
| **V6** | **Aucune auto-attribution** d'habilitation n'est possible | L'élévation de privilège |
| **V66** | Une **identité établissement seule** est refusée par le portail groupe | Qu'un rôle riche côté exploitation donne un accès groupe non accordé |
| **V67** | Une **identité groupe seule** est refusée par une route d'exploitation établissement | La transitivité des droits, **prouvée à l'exécution** et non au seul catalogue |
| **V68** | Une consolidation groupe **exige sa permission** et ne restitue **jamais un enregistrement individuel** | Qu'une agrégation devienne une fuite de détail nominatif |

**V3 est la vérification cardinale.** Si une seule doit exister, c'est celle-là.

**V5, telle qu'écrite à l'origine, teste une forme de schéma (`user_roles.establishment_id` non-null) devenue caduque depuis que le périmètre groupe existe — voir chantier 7.** L'invariant qu'elle visait est désormais couvert autrement : par la contrainte CHECK anti-double-périmètre côté schéma, et surtout par **V66/V67**, qui le prouvent à l'exécution plutôt qu'au niveau de la forme des données. V5 reste listée par fidélité à l'historique ; sa version actuelle est un doublon obsolète, pas une preuve manquante.

**V42 à V65 (catalogue et API RBAC, ADR-0032) ne sont pas encore formellement enregistrées dans ce document**, bien qu'écrites et exécutées (`CloisonnementRbacTest`, `RbacApiTest`, `RbacApiPlatformGroupTest` — voir [plan.md, vagues 0.9-0.11](plan.md#récapitulatif-des-onze-vagues)). Dette documentaire à combler : la prochaine main qui touche au RBAC doit les intégrer ici avant d'ajouter une V69.

---

## 3. Vérifications de structure

| # | Ce qui doit être vérifié | Référence |
|---|---|---|
| **V7** | **Aucune surface ne référence une autre surface** | [S2](../03-developpement/structure-cible.md#2-les-quatre-surfaces) |
| **V8** | Le **socle partagé ne mentionne aucun nom de niveau** — ni éditeur, ni groupe, ni établissement, ni terminal | [S3](../02-architecture/separation-des-portails.md#4-ce-qui-est-partageable--délibérément) |
| **V9** | **Aucun élément du socle ne prend de décision d'autorisation** | S3 |
| **V10** | Chaque **écran est atteignable depuis exactement une** enveloppe de surface | [X3](../02-architecture/separation-des-portails.md#5-les-cinq-interdits) |
| **V11** | Chaque **domaine de code correspond à une fiche module** existante, et réciproquement | [C5](../02-architecture/conventions.md#3-organisation-du-code) |
| **V12** | Un **point d'entrée reste fin** — au-delà d'un seuil de taille, il porte probablement une règle métier | [C8](../02-architecture/conventions.md#4-où-vit-une-règle-métier) |

**V12 mérite un mot** : c'est une heuristique, pas une preuve. Un point d'entrée de 300 lignes ne contient pas *forcément* une règle métier — mais dans les faits, il en contient toujours une. Le seuil déclenche une revue, pas un échec automatique.

---

## 4. Vérifications hors-ligne

**Les plus spécifiques à ce produit, et les plus faciles à oublier.**

| # | Ce qui doit être vérifié | Ce que ça empêche |
|---|---|---|
| **V13** | **Tout domaine qui écrit en local possède son point de remontée** | Le défaut [D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé) — de la donnée écrite et jamais récupérée |
| **V14** | La **fonction de transmission n'est pas vide** et transmet réellement | Le même défaut, sous sa forme exacte |
| **V15** | Une opération n'est **retirée de la file qu'après confirmation** du serveur | La perte silencieuse |
| **V16** | **Rejouer une écriture produit le même état final** | Le doublon après nouvelle tentative |
| **V17** | Une **coupure pendant la remontée** ne perd ni ne duplique aucune opération | La perte partielle |
| **V18** | Une **déconnexion longue** remonte l'intégralité de la file | La purge silencieuse par ancienneté |
| **V19** | Une opération de **classe B rejetée** est **présentée à l'utilisateur** | Le rejet absorbé en silence |

**V13 et V14 sont les vérifications qui auraient évité le défaut actuel.** Elles doivent exister avant toute reprise du travail sur le terminal.

---

## 5. Vérifications financières

| # | Ce qui doit être vérifié |
|---|---|
| **V20** | Toute opération financière porte une **clé d'idempotence** |
| **V21** | **Rejouer une opération financière** ne produit ni doublon ni écrasement |
| **V22** | **La somme des factures ventilées égale strictement le total du folio** |
| **V23** | Un **document émis ne peut plus être modifié** |
| **V24** | La **numérotation ne présente ni trou ni doublon**, y compris après émission hors-ligne |
| **V25** | Un montant respecte **les décimales de sa devise** — aucune décimale en franc CFA |
| **V26** | Un **total à payer est arrondi** selon la règle de la devise, avec ligne d'arrondi |
| **V27** | **Aucun solde n'est écrit directement** — il est toujours recalculé depuis des faits |

**V22 est la vérification qui manque le plus aujourd'hui**, et celle dont l'absence rend la facturation non fiable.

---

## 6. Vérifications d'interface

| # | Ce qui doit être vérifié |
|---|---|
| **V28** | **Aucune chaîne de texte en dur** dans un écran |
| **V29** | **Aucun montant formaté en dur** avec un nombre de décimales fixe |
| **V30** | Tout écran de terminal porte l'**indicateur de synchronisation** |
| **V31** | Les **six états** sont traités sur chaque écran |
| **V32** | **Aucun défilement horizontal de page** à aucune largeur |
| **V33** | Le **contraste** est suffisant sur tous les textes et toutes les cibles |
| **V34** | Les **cibles d'interaction** respectent le minimum de leur surface |
| **V40** | **Aucun identifiant technique affiché** dans une interface |
| **V41** | **Aucun terme du métier du développeur** dans une chaîne visible par l'utilisateur |

---

## 7. Vérifications documentaires

Les moins évidentes, et pourtant celles qui empêchent le cadre de se périmer.

| # | Ce qui doit être vérifié |
|---|---|
| **V35** | Chaque **fiche module** existe pour chaque module référencé, et réciproquement |
| **V36** | Chaque **règle numérotée** citée dans un lien existe réellement dans la fiche cible |
| **V37** | Chaque **décision citée** existe dans le journal |
| **V38** | **Aucun lien mort** entre documents |
| **V39** | Aucun **terme banni** du glossaire n'apparaît dans la documentation ni dans le code |

**V39 est la vérification anti-dérive du vocabulaire.** C'est elle qui empêche « tenant » de recommencer à désigner le groupe.

---

## 8. Quand chaque vérification s'exécute

| Moment | Vérifications | Effet d'un échec |
|---|---|---|
| **À chaque enregistrement de fichier** | V39 — vocabulaire | Avertissement |
| **À chaque exécution des tests** | V1 à V6, V13 à V27 | **Échec bloquant** |
| **À chaque intégration** | Toutes | **Échec bloquant** |
| **Avant clôture d'un chantier** | Toutes, plus la preuve attendue du chantier | Le chantier n'est pas clos |

**Principe** : les vérifications de **cloisonnement**, **hors-ligne** et **financières** bloquent. Les autres avertissent. Un avertissement ignoré trois fois devient bloquant — sinon il devient du bruit.

---

## 9. Ce que les hooks d'assistant ajoutent

Complémentaires aux vérifications, pas redondants. Les hooks s'exécutent **quoi qu'il arrive**, indépendamment de ce que l'assistant décide.

| Hook | Ce qu'il fait | Pourquoi |
|---|---|---|
| **Écriture dans `specs/`** | **Refusée** | Les cahiers des charges sont historiques et ne se corrigent jamais |
| **Fin de tâche** | Rappelle la définition de terminé et la mise à jour de l'avancement | C'est l'oubli le plus fréquent |
| **Ouverture de session** | Affiche le chantier en cours | Un agent qui reprend sait immédiatement où on en est |

Configurés dans `.claude/settings.json`, scripts dans `.claude/hooks/`.

---

## 10. Ce que ces vérifications ne remplacent pas

Elles vérifient des **frontières**, pas des **règles métier**. Elles ne disent pas si la politique d'annulation est correctement appliquée — c'est le rôle des tests par règle numérotée ([C26](../02-architecture/conventions.md#8-ce-qui-doit-être-prouvé-par-des-tests)).

**Les deux sont nécessaires** : les vérifications empêchent l'architecture de dériver, les tests métier empêchent le produit d'être faux.

---

## Documents liés

- [Plan d'exécution](plan.md) · [Définition de terminé](../03-developpement/definition-of-done.md)
- [Séparation des portails §7](../02-architecture/separation-des-portails.md#7-comment-on-vérifie) · [Conventions §8](../02-architecture/conventions.md#8-ce-qui-doit-être-prouvé-par-des-tests)
