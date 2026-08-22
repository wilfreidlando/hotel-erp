# M8 — Tarification & revenue management

> **Statut** : lot 10 — soumis à validation
> **Prérequis** : [M3](M03-categories-chambres.md), [M6](M06-configuration.md)

---

## Objectif

> Construire et ajuster les prix de vente pour maximiser le revenu par chambre disponible, **sans jamais modifier le prix d'une réservation déjà confirmée**.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Établissement** | Tout : grilles, tarifs, règles de rendement, promotions, prix plancher |
| **Groupe** | **Consultation et comparaison uniquement.** Le revenue manager groupe compare les performances ; il ne modifie aucun tarif dans un établissement ([I-GR1](../niveau-groupe/README.md#5-interdits-explicites)) |

---

## Règles métier

### Construction tarifaire

| # | Règle | Source |
|---|---|---|
| **M8-1** | Un tarif est construit à partir du **tarif de base d'une catégorie** (M3), d'une **plage tarifaire** (M6) et d'un canal | Specs V1 M8, confirmé |
| **M8-2** | Un tarif ne peut être publié sans qu'une **politique d'annulation** et une **politique de garantie** lui soient explicitement rattachées | Specs V1 M6, confirmé |
| **M8-3** | Les tarifs sont différenciés par canal : agence, entreprise, groupe, particulier, programme de fidélité | Specs V1 M8, confirmé |
| **M8-4** | Un tarif porte ses **restrictions** : durée minimale et maximale de séjour, fermeture à l'arrivée, fermeture au départ, délai de réservation minimal et maximal | Déduit du code, confirmé conforme aux usages |
| **M8-5** | Un tarif ne peut jamais être inférieur au **prix plancher** défini par la direction | Specs V1 M8, confirmé |
| **M8-6** | Les tarifs négociés — entreprises, agences — **priment** sur les tarifs publics affichés | Specs V1 M8, confirmé |

### Immutabilité du prix vendu

| # | Règle | Source |
|---|---|---|
| **M8-7** | Toute modification tarifaire est **historisée** et **n'affecte jamais les réservations déjà confirmées** | Specs V1 M8, confirmé |
| **M8-8** | Le prix appliqué à une réservation est **figé au moment de la confirmation**, avec les conditions qui l'accompagnent | Tranché — [M6-Q3](M06-configuration.md#zones-ouvertes) |
| **M8-9** | Un surclassement ne modifie pas le prix convenu, sauf décision commerciale explicite et tracée | Tranché — [M3-11](M03-categories-chambres.md#surclassement-et-rétrogradation) |

### Rendement et dynamisme

| # | Règle | Source |
|---|---|---|
| **M8-10** | Des règles de rendement ajustent automatiquement les tarifs selon l'occupation prévisionnelle, évaluée à plusieurs horizons | Specs V1 M8, confirmé |
| **M8-11** | Les variations automatiques sont encadrées par des **seuils, plafonds et paliers** | Specs V1 M8, confirmé |
| **M8-12** | Une recommandation issue de l'intelligence artificielle n'est **jamais appliquée sans validation humaine** | Specs V1 M42, confirmé — [P11](../../00-vision/principes-directeurs.md#p11--lia-propose-lhumain-décide) |
| **M8-13** | La veille concurrentielle alimente un tableau de comparaison consulté **avant** validation des tarifs. Elle n'ajuste jamais un prix automatiquement | Specs V1 M8, confirmé |

### Promotions

| # | Règle | Source |
|---|---|---|
| **M8-14** | Les codes promotionnels portent leurs conditions de validité : période, canal, catégorie, durée de séjour | Specs V1 M8, confirmé |
| **M8-15** | Une promotion ne peut faire descendre le prix sous le prix plancher | Déduit de M8-5, à valider |

### Devise et arrondi

| # | Règle | Source |
|---|---|---|
| **M8-16** | Un tarif est exprimé dans la devise de l'établissement, avec le **nombre de décimales de cette devise** | Tranché — [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun) |
| **M8-17** | Tout calcul — remise, rendement, taxe, conversion — est effectué **exactement**, sans arrondi intermédiaire | Tranché — [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |
| **M8-18** | Un **prix saisi par un humain** — tarif, supplément — est un **multiple de 25** en franc CFA, contrôlé à la saisie | Tranché — D-032 |
| **M8-19** | L'arrondi n'intervient **jamais** au milieu d'un calcul, mais uniquement sur le total à payer (M30) | Tranché — D-032 |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Grille tarifaire** | Produit tarifaire : code, libellé, type, tarif de base, validité, restrictions, politiques rattachées |
| **Tarif journalier** | Prix effectif pour une date, une catégorie et une grille |
| **Règle de rendement** | Condition d'ajustement automatique selon l'occupation |
| **Code promotionnel** | Réduction conditionnelle |
| **Prix plancher** | Seuil de rentabilité en dessous duquel aucun tarif ne descend |
| **Historique tarifaire** | Trace des modifications, garantissant la traçabilité du prix appliqué |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M8 ← M3 | Catégories | Tarif de base |
| M8 ← M6 | Configuration | Plages tarifaires · politiques d'annulation et de garantie |
| M8 → M9 | Réservations | Prix applicable et conditions attachées |
| M8 → M10 | Distribution | Tarifs et disponibilité diffusés vers les canaux |
| M8 → M11 | Booking Engine | Tarifs affichés au client |
| M8 ← M12 | Gestion commerciale | Tarifs négociés par partenaire |
| M8 ↔ M42 | IA | Recommandations tarifaires, soumises à validation |
| M8 → M40 | BI | ADR, RevPAR, performance tarifaire |

---

## Comportement hors-ligne

**Lecture hors-ligne. Écriture strictement en ligne.**

**Pourquoi la lecture** : un check-in, une prolongation de séjour ou une réservation prise au comptoir pendant une coupure ont besoin du tarif applicable pour produire une ligne de folio correcte.

**Pourquoi pas l'écriture** : construire une grille est une décision commerciale de back-office. Deux terminaux modifiant le même tarif hors-ligne produiraient un conflit sur une donnée dont dépendent des montants facturés.

**Point de vigilance** : au-delà de 48 h, le tarif présent sur un terminal peut être périmé. Le terminal signale la péremption ([O4](../../02-architecture/offline-powersync.md#3-autonomie-dans-le-temps--2-jours)) et une réservation prise dans ces conditions relève de la classe B — revalidation à la remontée.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Créer et modifier une grille | Revenue manager, directeur commercial |
| Publier un tarif | Revenue manager — refusé sans politiques rattachées |
| Définir le prix plancher | Direction |
| Créer une règle de rendement | Revenue manager |
| Valider une recommandation IA | Revenue manager |
| Créer un code promotionnel | Revenue manager, marketing |
| Consulter les tarifs | Réception, en lecture |
| Comparer les performances tarifaires | Revenue manager groupe — **sans droit de modification** |

---

## Écarts avec le code actuel

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M8-É1** | Le rattachement d'une **politique d'annulation et de garantie** à un tarif existe mais reste **facultatif**. Un tarif peut être publié sans politique, en violation directe d'une règle des specs | **Élevée** | Tranché — M8-2 |
| **M8-É2** | Les montants sont stockés avec **deux décimales figées** et une devise par défaut européenne. Incompatible avec le franc CFA, qui n'a pas de sous-unité | **Élevée** | ✅ **Fermé côté saisie (Chantier 3, 21 août 2026)** — `CreateRatePlanRequest`/`UpdateRatePlanRequest` refusent un `base_rate` qui n'est pas un multiple de l'incrément d'arrondi de la devise (25 en XAF, `Currency::isValidHumanEnteredAmount()`, M8-18). La colonne `rate_plans.base_rate` reste `numeric(12,4)` — un stockage suffisamment précis pour représenter n'importe quelle devise, la contrainte porte sur la **valeur**, pas sur le type de colonne. Preuve : `RatePlanCurrencyRoundingTest` |
| **M8-É3** | Aucun **prix plancher** n'existe. Rien n'empêche une règle de rendement ou une promotion de descendre sous le seuil de rentabilité | **Élevée** | Tranché — M8-5 |
| **M8-É4** | Aucune **veille concurrentielle** | **Moyenne** | Tranché — M8-13 |
| **M8-É5** | Le prix calculé n'est pas systématiquement **figé** sur la réservation : une action de persistance existe, mais l'immutabilité n'est pas garantie | **Élevée** | Tranché — M8-8 |
| **M8-É6** | Les règles de rendement existent comme donnée, mais leur **application automatique** aux tarifs journaliers n'est pas établie | **Moyenne** | Tranché — M8-10 |

**Ce qui est conforme** : grilles avec type, validité et code unique · tarifs journaliers · **restrictions complètes** — durée min/max, fermeture à l'arrivée et au départ, fenêtre de réservation · rattachement des politiques (structure présente) · codes promotionnels · règles de rendement · calcul de tarif · événements de création et de modification.

---

## Zones ouvertes

**Q1 — Le prix plancher est-il par catégorie, par saison, ou global ?** Un plancher unique pour tout l'établissement est simple mais grossier : une suite et une chambre standard n'ont pas le même seuil de rentabilité. *Ma recommandation : par catégorie et par plage tarifaire.*

**Q2 — L'arrondi s'applique-t-il à tous les moyens de paiement ?** [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) fixe l'arrondi au multiple de 25 sur le total à payer. Un règlement électronique pourrait être exact au franc près. *Ma recommandation : arrondir quel que soit le moyen, pour qu'un même séjour ne coûte pas deux prix différents selon le mode de règlement.*

**Q3 — La veille concurrentielle est-elle prioritaire ?** Elle suppose une source de données externe, donc une intégration et un coût récurrent. Sur un marché où les concurrents ne publient pas tous en ligne, son intérêt est à évaluer. *Ma position : la reporter, et la remplacer d'abord par une saisie manuelle des prix concurrents relevés par l'équipe commerciale.*
