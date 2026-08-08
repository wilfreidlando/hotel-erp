# M13 — Sales CRM (vente B2B & groupes)

> **Statut** : lot 10 — soumis à validation
> **Prérequis** : [M12](M12-gestion-commerciale.md), [M9](M09-reservations.md), [M39](M39-gestion-documentaire.md)

---

## Objectif

> Piloter le cycle de vente **en amont de la réservation** — prospection, qualification, devis, négociation, contractualisation — pour les groupes, les entreprises et les gros volumes.

**La distinction avec M12** : M13 s'arrête à la signature ; M12 commence à la signature. M13 gère des **prospects**, M12 gère des **partenaires**.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Établissement** | Pipeline local, devis, contrats propres à l'établissement |
| **Groupe** | Négociation de **contrats-cadres** portant sur plusieurs établissements · consolidation de la performance commerciale |

---

## Règles métier

### Pipeline

| # | Règle | Source |
|---|---|---|
| **M13-1** | Un prospect est qualifié puis suivi dans un pipeline à étapes, de la qualification à la signature | Specs V1 M13, confirmé |
| **M13-2** | Les leads entrants sont tracés avec leur origine : site, salon, recommandation, contact direct | Specs V1 M13, confirmé |
| **M13-3** | L'activité terrain des commerciaux — visites, relances, rendez-vous — est suivie | Specs V1 M13, confirmé |

### Devis et contrat

| # | Règle | Source |
|---|---|---|
| **M13-4** | Un devis porte des tarifs et conditions spécifiques, personnalisés pour le prospect | Specs V1 M13, confirmé |
| **M13-5** | Un devis a une **durée de validité** au-delà de laquelle il doit être révisé avant transformation en contrat | Specs V1 M13, confirmé |
| **M13-6** | Un devis validé donne lieu à un **contrat**, signé électroniquement | Specs V1 M13, confirmé |
| **M13-7** | Une réservation ou un allotement issu d'une vente B2B ne peut être créé qu'**après signature effective du contrat** | Specs V1 M13, confirmé |
| **M13-8** | La signature du contrat déclenche la création de l'allotement ou des réservations correspondantes | Specs V1 M13, confirmé |
| **M13-9** | Le contrat signé est archivé avec valeur probante | Tranché — [M39-10](M39-gestion-documentaire.md#intégrité-et-valeur-probante) |

### Objectifs et commissions

| # | Règle | Source |
|---|---|---|
| **M13-10** | Des objectifs commerciaux individuels sont définis et suivis | Specs V1 M13, confirmé |
| **M13-11** | La commission d'un commercial est calculée sur le chiffre d'affaires **effectivement facturé**, jamais sur le devis initial | Specs V1 M13, confirmé |
| **M13-12** | Une prévision commerciale consolidée est produite par commercial et par période | Specs V1 M13, confirmé |
| **M13-13** | Une prévision est une **estimation**, jamais une donnée engageant l'exploitation : elle ne réserve aucune chambre | Déduit de [P2](../../00-vision/principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas), à valider |

---

## Le cycle complet, de bout en bout

```
PROSPECT ──qualification──► PIPELINE ──négociation──► DEVIS
                                                        │
                                          durée de validité  [M13-5]
                                                        │
                                                   signature
                                                        │
                                                        ▼
                                                    CONTRAT  ──► archivé (M39)
                                                        │
                                    ┌───────────────────┼───────────────────┐
                                    ▼                   ▼                   ▼
                              PARTENAIRE (M12)    ALLOTEMENT (M9)    RÉSERVATIONS (M9)
                                    │
                                    └──► conditions appliquées automatiquement
                                         à chaque réservation rattachée
                                                        │
                                                        ▼
                                              CA effectivement facturé
                                                        │
                                          ┌─────────────┴─────────────┐
                                          ▼                           ▼
                                 commission partenaire        commission commercial
                                        (M12)                      (M13)
```

**Le point de rupture à respecter** : rien ne se crée dans l'exploitation avant la signature (M13-7). Un devis, si avancé soit-il, ne bloque aucune chambre.

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Prospect** | Contact commercial non encore client |
| **Lead** | Demande entrante, avec son origine |
| **Opportunité** | Affaire en cours, positionnée dans le pipeline |
| **Devis** | Proposition chiffrée, avec durée de validité |
| **Contrat** | Accord signé, déclencheur de la création commerciale |
| **Activité commerciale** | Visite, relance, rendez-vous |
| **Objectif** | Cible individuelle par période |
| **Prévision** | Estimation consolidée, sans effet sur l'exploitation |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M13 → M12 | Gestion commerciale | Création du partenaire après signature |
| M13 → M9 | Réservations | Allotement ou réservations, **après signature uniquement** |
| M13 → M39 | Documents | Devis et contrats archivés |
| M13 → M5 | Intégrations | Signature électronique |
| M13 ← M3, M8 | Catégories, Tarification | Base de construction du devis |
| M13 → M40 | BI | Performance commerciale, taux de transformation, prévision |
| M13 ↔ Groupe | — | Contrats-cadres multi-établissements |

---

## Comportement hors-ligne

**En ligne strictement.**

Le cycle de vente B2B se déroule sur plusieurs semaines, depuis un poste de travail ou en mobilité connectée. Aucune de ses étapes n'a de criticité horaire, et aucune ne se produit dans un contexte de connectivité incertaine — un commercial en rendez-vous peut saisir son compte-rendu plus tard.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Gérer prospects et pipeline | Commercial |
| Émettre un devis | Commercial |
| Accorder des conditions hors grille | Directeur commercial — selon seuil |
| Signer un contrat | Directeur commercial ou directeur d'établissement |
| Créer l'allotement issu du contrat | Commercial, **après signature** |
| Définir les objectifs | Directeur commercial |
| Consulter la prévision consolidée | Directeur commercial, direction, groupe |
| Négocier un contrat-cadre | Responsable de groupe |

---

## Écarts avec le code actuel

> **Le module n'existe pas.** Aucun prospect, aucun pipeline, aucun devis, aucun contrat.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M13-É1** | Aucun pipeline commercial, aucune notion de prospect ou d'opportunité | **Moyenne** | Tranché — M13-1 |
| **M13-É2** | Aucun devis, aucune durée de validité | **Moyenne** | Tranché — M13-4, M13-5 |
| **M13-É3** | Aucun contrat, donc aucune garantie que M13-7 soit respectée — rien n'empêche de créer un allotement sans contrat | **Élevée** | Tranché — M13-7 |
| **M13-É4** | Aucune signature électronique — dépend de [M5-É6](M05-integrations.md#écarts-avec-le-code-actuel) | **Moyenne** | Tranché — M13-6 |
| **M13-É5** | Aucun objectif, aucune commission commerciale, aucune prévision | **Faible** | Tranché — M13-10 à M13-12 |

**Dépendance bloquante** : M13-7 et M13-8 sont inapplicables tant que les **allotements** n'existent pas ([M9-É2](M09-reservations.md#écarts-avec-le-code-actuel)). M13 ne peut pas être construit avant M9.

---

## Zones ouvertes

**Q1 — M13 est-il prioritaire sur le marché cible ?** C'est le module le plus « grand compte » du produit. Sur un marché où la clientèle institutionnelle et entreprise pèse lourd, un pipeline commercial structuré a de la valeur. Mais un établissement de taille moyenne gère souvent ses relations commerciales sans outil dédié. *Ma position : M12 avant M13.* Le contrat et le compte débiteur apportent une valeur immédiate ; le pipeline est un confort commercial. **À trancher.**

**Q2 — Un devis peut-il poser une option sur des chambres ?** M13-13 dit non : une prévision ne réserve rien. Mais la pratique hôtelière connaît l'**option** — un blocage temporaire de chambres pendant la négociation, avec date d'expiration. Est-ce un besoin réel ici ? *Ma recommandation : le traiter comme un allotement à date de libération courte (M9), pas comme une fonction de M13 — cela évite un second mécanisme de blocage.*

**Q3 — La commission commerciale relève-t-elle de M13 ou de M35 ?** Elle rémunère un salarié : c'est un élément variable de paie (M35). Mais son calcul dépend du chiffre d'affaires commercial (M13). *Ma recommandation : le calcul en M13, le versement en M35.*
