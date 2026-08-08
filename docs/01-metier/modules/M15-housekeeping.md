# M15 — Housekeeping (gouvernance)

> **Statut** : lot 11 — soumis à validation
> **Prérequis** : [M2](M02-chambres.md), [M16](M16-maintenance.md), [hors-ligne](../../02-architecture/offline-powersync.md)

---

## Objectif

> Organiser le nettoyage et le contrôle qualité des chambres pour qu'elles soient **remises en vente le plus vite possible, et jamais avant d'être conformes**.

Les deux moitiés de la phrase sont en tension permanente. C'est tout l'enjeu du module.

## Niveaux concernés

**Établissement uniquement.** Le groupe ne voit ni le planning, ni les tâches — seulement des indicateurs consolidés : temps moyen de nettoyage, taux de reprise après inspection.

---

## Règles métier

### Planning

| # | Règle | Source |
|---|---|---|
| **M15-1** | Le planning quotidien est généré automatiquement selon les **départs, arrivées et recouches** prévus | Specs V1 M15, confirmé |
| **M15-2** | Le planning est réparti par chambre et par agent | Specs V1 M15, confirmé |
| **M15-3** | Une tâche peut être **réassignée** à un autre agent en cours de journée | Déduit du code, confirmé conforme aux usages |
| **M15-4** | Le planning tient compte de l'effectif réellement disponible, issu du planning du personnel (M35) | Specs V1 M15, confirmé |

### Cycle d'une tâche

| # | Règle | Source |
|---|---|---|
| **M15-5** | Une tâche suit un cycle : **à faire → en cours → terminée → à inspecter → validée**, avec possibilité d'annulation | Specs V1 M15, confirmé |
| **M15-6** | L'agent met à jour le statut **au fil de son intervention**, pas a posteriori | Specs V1 M15, confirmé |
| **M15-7** | La chambre reflète l'état de la tâche : une tâche **en cours** met la chambre en **cours de nettoyage** | Tranché — [M2](M02-chambres.md#modèle-de-statut-retenu), voir écart M15-É1 |
| **M15-8** | Une chambre ne repasse en **libre et propre** qu'après **validation de l'inspection**, lorsque celle-ci est requise | Specs V1 M15, confirmé |
| **M15-9** | Une inspection **rejetée** renvoie la tâche en reprise, et le compteur de reprises est suivi | Déduit du code, confirmé conforme aux usages |
| **M15-10** | L'inspection n'est pas systématiquement requise : son caractère obligatoire est **paramétrable** — par catégorie, par agent, ou par échantillonnage | Déduit de M15-8, à valider — voir Q1 |

### Suivi et anomalies

| # | Règle | Source |
|---|---|---|
| **M15-11** | Les **produits utilisés** et le **temps passé** par chambre sont suivis | Specs V1 M15, confirmé |
| **M15-12** | Le **temps moyen de nettoyage par catégorie** est un indicateur de performance suivi | Specs V1 M15, confirmé |
| **M15-13** | Toute anomalie détectée — dégât, objet manquant — est signalable **depuis l'interface terrain**, et génère un **ticket de maintenance** | Specs V1 M15, confirmé |
| **M15-14** | Le relevé du **minibar** s'effectue pendant la tournée de nettoyage | Specs V1 M17, confirmé |
| **M15-15** | Le choix du client de limiter le changement de linge est **enregistré et respecté** par le housekeeping | Specs V1 M37, confirmé |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Tâche de nettoyage** | Chambre, agent affecté, type, état, horodatages de début et de fin, compteur de reprises |
| **Plan quotidien** | Ensemble des tâches d'une journée, généré automatiquement |
| **Inspection** | Contrôle qualité : résultat, inspecteur, motif de rejet le cas échéant |
| **Consommation de produits** | Produits utilisés, décrémentant le stock |
| **Signalement d'anomalie** | Constat terrain, générateur d'un ticket de maintenance |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M15 ↔ M2 | Chambres | Statut de propreté · remise en stock vendable |
| M15 ← M9, M14 | Réservations, Check-in/out | Départs, arrivées et recouches du jour |
| M15 → M16 | Maintenance | Ticket généré depuis un signalement d'anomalie |
| M15 ↔ M17 | Minibar | Relevé de consommation pendant la tournée |
| M15 → M34 | Stocks | Consommation de produits d'entretien |
| M15 ← M35 | RH | Planning et effectif disponible |
| M15 → M18 | Blanchisserie | Linge à traiter |
| M15 → M41 | Notifications | Tâche assignée · chambre prête · anomalie signalée |
| M15 → M40 | BI | Temps moyen, taux de reprise, productivité |
| M15 ← M25 | Préférences | Préférences de chambre à préparer |

---

## Comportement hors-ligne

**Hors-ligne complet — classe A** ([offline §5.1](../../02-architecture/offline-powersync.md#51-modules-hors-ligne-complet)).

**Justification** : usage terrain par nature, dans les zones de plus mauvaise couverture d'un hôtel — fond de couloir, cage d'escalier, sous-sol, chambres à l'opposé des bornes.

**Pourquoi la classe A** : une tâche de ménage est un **fait local**. Deux agents ne nettoient pas la même chambre au même moment, et un constat de propreté n'entre en conflit avec rien. L'autonomie est donc **illimitée** — pas seulement 48 h.

| Fonction | Mode |
|---|---|
| Consulter son planning du jour | **Hors-ligne** |
| Démarrer, terminer, annuler une tâche | **Hors-ligne** |
| Inspecter et valider | **Hors-ligne** |
| Signaler une anomalie | **Hors-ligne** — crée le ticket localement |
| Relever le minibar | **Hors-ligne** |
| Générer le plan quotidien | **En ligne** — nécessite les départs et arrivées consolidés |

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Générer et ajuster le planning | Gouvernante |
| Réassigner une tâche | Gouvernante |
| Démarrer et terminer une tâche | Agent d'étage |
| Inspecter et valider | **Gouvernante uniquement** — jamais l'agent qui a nettoyé |
| Rejeter une inspection | Gouvernante |
| Signaler une anomalie | Agent d'étage, gouvernante |
| Consulter les statuts | Réception, direction |

**Règle de séparation** : l'agent qui nettoie ne valide jamais sa propre inspection. C'est l'application au terrain de l'interdiction d'auto-validation ([A10](../../02-architecture/permissions.md#6-seuils-de-validation-managériale)).

---

## Écarts avec le code actuel

Le module est **bien construit** — c'est l'un des plus complets du système.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M15-É1** | La tâche connaît l'état **en cours**, mais la chambre ne le reflète pas : l'état *en cours de nettoyage* n'existe pas côté chambre. La réception ne peut pas distinguer une chambre non commencée d'une chambre en cours de traitement | **Élevée** | Tranché — M15-7, [M2-É3](M02-chambres.md#écarts-avec-le-code-actuel) |
| **M15-É2** | Le suivi des **produits utilisés** et du **temps passé** n'alimente ni le stock, ni les indicateurs | **Moyenne** | Tranché — M15-11, M15-12 |
| **M15-É3** | Le caractère **obligatoire de l'inspection** n'est pas paramétrable : il est soit toujours requis, soit jamais | **Moyenne** | À trancher — voir Q1 |
| **M15-É4** | Le planning quotidien ne tient pas compte de l'**effectif disponible**, faute de module RH | **Moyenne** | Tranché — M15-4, dépend de M35 |
| **M15-É5** | La préférence du client sur le changement de linge n'est pas transmise | **Faible** | Tranché — M15-15 |
| **M15-É6** | Le hors-ligne n'est pas opérationnel, alors que c'est le module où il se justifie le plus | **Élevée** | Tranché — §Hors-ligne |

**Ce qui est conforme, et bien fait** : cycle complet à cinq états avec transitions contrôlées · génération automatique du plan quotidien · réassignation · **inspection avec rejet et compteur de reprises** · **signalement d'anomalie générant un ticket de maintenance** · événements émis à chaque étape · exception dédiée aux transitions invalides.

---

## Zones ouvertes

**Q1 — Quand l'inspection est-elle obligatoire ?** Inspecter toutes les chambres est coûteux en temps de gouvernante ; ne rien inspecter dégrade la qualité. Les usages varient : systématique en haut de gamme, par échantillonnage ailleurs, ou ciblée sur les agents récents. *Ma recommandation : paramétrable par catégorie de chambre et par agent, avec un mode échantillonnage.* À trancher avec le terrain.

**Q2 — Comment gérer une recouche refusée par le client ?** Un client qui laisse « ne pas déranger » toute la journée. La tâche est-elle reportée, annulée, ou signalée à la réception ? *Ma recommandation : signalée et reportée, avec trace — c'est un motif fréquent de réclamation et une donnée de sécurité (personne n'est entré dans la chambre depuis N jours).*

**Q3 — Le temps passé est-il chronométré ou déclaré ?** Le chronométrage automatique entre le début et la fin de tâche est plus fiable mais peut être vécu comme du contrôle. *Ma recommandation : chronométrage automatique, exploité comme indicateur agrégé et non comme outil de surveillance individuelle.* Sujet social autant que technique.
