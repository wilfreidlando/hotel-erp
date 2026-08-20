# M3 — Types de chambres & catégories

> **Statut** : lot 9 — soumis à validation
> **Prérequis** : [M2](M02-chambres.md), [M6](M06-configuration.md)

---

## Objectif

> Définir **ce qui est vendu** — une catégorie commerciale, pas une chambre physique — pour que la tarification, la distribution et la réservation travaillent sur un objet stable indépendant du parc réel.

C'est la distinction fondatrice du module : **on vend une catégorie, on livre une chambre.**

## Niveaux concernés

**Établissement uniquement.** Une catégorie appartient à un établissement. Deux hôtels d'un même groupe peuvent avoir une catégorie « Deluxe » sans que ce soit le même produit ni le même prix.

Le groupe peut publier un **référentiel de catégories type** au titre d'un standard de marque, adopté par les établissements ([M6-19](M06-configuration.md#adoption-des-modèles-du-groupe)) — mais la catégorie appliquée reste celle de l'établissement.

---

## Règles métier

### Définition

| # | Règle | Source |
|---|---|---|
| **M3-1** | Une catégorie porte une description commerciale, des photos, des équipements type, une capacité et un **tarif de base** | Specs V1 M3, confirmé |
| **M3-2** | La catégorie est créée avec ses attributs commerciaux **avant** d'y rattacher des chambres physiques | Specs V1 M3, confirmé |
| **M3-3** | Une chambre physique appartient à **une seule catégorie** à un instant donné | Specs V1 M3, confirmé |
| **M3-4** | Le tarif de base de la catégorie alimente la construction des grilles tarifaires (M8). Il n'est **jamais** le prix de vente final | Specs V1 M3, confirmé |
| **M3-5** | La capacité de la catégorie détermine le nombre d'occupants vendable, indépendamment de la capacité physique d'une chambre particulière | Déduit, à valider |

### Changement de catégorie

| # | Règle | Source |
|---|---|---|
| **M3-6** | Un changement de catégorie d'une chambre **conserve l'historique des tarifs appliqués** avant le changement | Specs V1 M3, confirmé |
| **M3-7** | Un changement de catégorie n'affecte **jamais** les réservations déjà confirmées sur cette chambre | Tranché — [M6-5](M06-configuration.md#les-politiques--lobjet-central-du-module) |
| **M3-8** | Une catégorie ne peut être supprimée tant qu'elle porte des chambres ou des réservations futures | Déduit, à valider |

### Surclassement et rétrogradation

| # | Règle | Source |
|---|---|---|
| **M3-9** | Des règles de **surclassement** et de **rétrogradation** entre catégories sont définies explicitement | Specs V1 M3, confirmé |
| **M3-10** | Lorsqu'une catégorie est complète, le moteur de réservation propose automatiquement un **surclassement** si une catégorie supérieure est disponible | Specs V1 M3, confirmé |
| **M3-11** | Un surclassement ne modifie **jamais** le prix convenu de la réservation, sauf décision commerciale explicite et tracée | Déduit de [P7](../../00-vision/principes-directeurs.md#p7--largent-est-sacré), à valider |
| **M3-12** | Un surclassement accordé automatiquement reste dans les limites définies. Au-delà, une validation managériale est requise | Tranché — [M4-16](M04-administration-securite.md#seuils-de-validation) |
| **M3-13** | Une **rétrogradation** — livrer une catégorie inférieure à celle vendue — exige une validation et ouvre droit à compensation | Déduit, à valider — voir Q2 |

---

## Le point à ne pas confondre : catégorie et chambre

C'est la source d'erreur la plus fréquente sur ce module.

| | Catégorie (M3) | Chambre (M2) |
|---|---|---|
| Nature | Objet **commercial** | Objet **physique** |
| Ce qu'on en fait | On la vend, on la tarife, on la distribue | On l'attribue, on la nettoie, on la répare |
| Vue par le client | Oui — c'est ce qu'il choisit | Seulement à l'arrivée |
| Disponibilité | Nombre de chambres vendables de cette catégorie | Un état à un instant T |
| Change | Rarement, c'est une décision commerciale | En permanence |

**Conséquence pratique** : une réservation porte une **catégorie**, et une chambre ne lui est attribuée qu'au moment opportun — souvent la veille ou le jour même. Une réservation sans chambre attribuée est normale, pas incomplète.

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Catégorie** | Produit commercial : libellé, description, capacité, tarif de base, équipements type |
| **Photo de catégorie** | Illustration commerciale, ordonnée |
| **Équipement de catégorie** | Équipement type attendu dans toute chambre de la catégorie |
| **Règle de surclassement** | Correspondance entre une catégorie et celles qui peuvent la remplacer |
| **Historique de catégorie** | Trace des changements de catégorie d'une chambre |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M3 → M2 | Chambres | La catégorie de chaque chambre |
| M3 → M8 | Tarification | Le tarif de base servant de socle aux grilles |
| M3 → M9 | Réservations | La catégorie vendue · les règles de surclassement |
| M3 → M10 | Distribution | Le produit diffusé sur les canaux de vente |
| M3 → M11 | Booking Engine | Le catalogue présenté au client |
| M3 → M40 | BI | Rentabilité par catégorie |
| M3 ← M6 | Configuration | Politiques applicables · plages tarifaires |

---

## Comportement hors-ligne

**Lecture hors-ligne. Écriture strictement en ligne.**

**Pourquoi la lecture** : un check-in, une attribution de chambre ou une prolongation de séjour hors-ligne ont besoin de connaître la catégorie et son tarif de base. Un terminal qui l'ignore ne peut pas produire une ligne de folio correcte.

**Pourquoi pas l'écriture** : créer ou modifier une catégorie est une **décision commerciale**, jamais une urgence de terrain. Le référentiel est modifié rarement, depuis un poste de travail.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Créer et modifier une catégorie | Revenue manager, directeur commercial, administrateur d'établissement |
| Définir le tarif de base | Revenue manager, directeur |
| Gérer photos et équipements type | Administrateur d'établissement, marketing |
| Définir les règles de surclassement | Revenue manager, directeur |
| Rattacher une chambre à une catégorie | Administrateur d'établissement |
| Accorder un surclassement au-delà des limites | Chef de réception ou directeur, selon le seuil |

---

## Écarts avec le code actuel

Le module est **bien couvert**.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M3-É1** | Le rattachement d'une chambre à une catégorie est **facultatif** : une chambre peut n'appartenir à aucune catégorie, ce qui la rend invendable sans que rien ne le signale | **Moyenne** | Tranché — M3-3 |
| **M3-É2** | Les règles de surclassement existent, mais aucune règle ne garantit que le **prix convenu reste inchangé** lors d'un surclassement | **Élevée** | Tranché — M3-11 |
| **M3-É3** | La **rétrogradation** n'est pas traitée : ni validation, ni compensation | **Moyenne** | À trancher — voir Q2 |
| **M3-É4** | Aucune protection contre la suppression d'une catégorie portant des chambres ou des réservations futures | **Moyenne** | Tranché — M3-8 |
| **M3-É5** | Le seuil au-delà duquel un surclassement exige une validation managériale n'est relié à aucun circuit | **Moyenne** | Tranché — M3-12, hérité de [M4-É6](M04-administration-securite.md#écarts-avec-le-code-actuel) |

**Écarts fermés** :
| Écart | Date | Chantier | Correctif |
|---|---|---|---|
| **M3-É1** | 19 août 2026 | avancement M2/M3 | Sémantique explicite : une chambre sans catégorie est **invendable** mais reste **créable** (FK `room_category_id` nullable). Méthodes `Room::isWithoutCategory()`, `Room::isSellable()`, `Room::assertSellable()`. Exception `RoomNotSellableException` qui distingue dans son message les deux causes (statut non attribuable vs absence de catégorie). Le moteur de réservation (M9) et la distribution (M10) consommeront `assertSellable()` au point d'entrée — toute chambre sans catégorie est exclue du stock vendable, sans exception. Tests Pest `RoomStatusTransitionTest` (5 cas M3-É1). |

**Ce qui est conforme** : création et modification de catégories · tarif de base · équipements type rattachés · photos avec réordonnancement · **règles de surclassement** · **historique des changements de catégorie**, qui satisfait directement M3-6 · événements de création, modification, suppression et changement de catégorie.

---

## Zones ouvertes

**Q1 — Le tarif de base est-il par catégorie ou par catégorie et occupation ?** Une même catégorie vendue en simple ou en double n'a pas le même prix dans la plupart des établissements. Le tarif de base suffit-il, ou faut-il une grille d'occupation dès M3 ? *Ma recommandation : garder un tarif de base simple en M3 et porter la variation d'occupation en M8 — sinon M3 devient un module de tarification déguisé.*

**Q2 — Comment traite-t-on une rétrogradation ?** Livrer une catégorie inférieure à celle vendue arrive réellement — surréservation, panne, dégât. Faut-il un remboursement automatique de la différence, un geste commercial paramétré, ou une décision au cas par cas ? *Ma recommandation : remboursement automatique de la différence tarifaire, plus un geste commercial optionnel soumis au seuil.* C'est un sujet de satisfaction client autant que de facturation.

**Q3 — Une catégorie peut-elle être temporairement retirée de la vente ?** Cas réel : un étage entier en travaux rend une catégorie indisponible plusieurs mois. Faut-il un état « suspendue » sur la catégorie, ou cela se gère-t-il uniquement par le blocage des chambres ? *Ma recommandation : par le blocage des chambres — une catégorie sans chambre disponible est déjà invendable, et ajouter un état créerait deux sources de vérité.*
