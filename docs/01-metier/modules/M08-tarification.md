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

### Cycle de vie, canal et pension *(nouveau, 24 août 2026)*

> Une migration du 16 juillet 2026 avait déjà posé les colonnes nécessaires à ces trois règles, sans qu'aucune n'ait jamais été écrite dans cette fiche ni raccordée côté application — voir [M8-É9/M8-É10](#écarts-avec-le-code-actuel) et [D-078](../../00-vision/journal-decisions.md#d-078--tarification--statut-canal-et-pension-adoptés-fenêtre-de-réservation-et-canal-de-distribution-abandonnés). Le porteur produit a arbitré le 24 août 2026 : adopter ce qui renforce le module sans dette, abandonner le reste.

| # | Règle | Source |
|---|---|---|
| **M8-20** | Un tarif porte un **statut de cycle de vie** : brouillon, actif, archivé. Seul un tarif **actif** (et publié, M8-2) est proposé à la vente — sélecteur de réservation, moteur de réservation (M11) | Tranché — D-078. Remplace le mécanisme `is_published`/`published_at` qui référençait des colonnes inexistantes ([M8-É9](#écarts-avec-le-code-actuel)) |
| **M8-21** | Un tarif porte deux indicateurs de **visibilité par canal** : vente directe établissement, vente via OTA — rattachés à M8-3 (tarifs différenciés par canal) | Tranché — D-078 |
| **M8-22** | Un tarif peut porter une **pension incluse** (ex. petit-déjeuner) comme condition commerciale affichée au client | Tranché — D-078 |

**Explicitement abandonné (D-078)** : une fenêtre de réservation dédiée au tarif (`booking_window_days`) — redondante avec `min_advance_days`/`max_advance_days` déjà posés par M8-4 — et un rattachement de tarif à des canaux de distribution identifiés (`channel_ids`) — aucune entité Canal n'existe dans le dépôt tant que M10 (Distribution) n'est pas engagé ; introduire le champ maintenant créerait une fausse flexibilité, sans rien qui la porte.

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

**Audit complet du 24 août 2026 (Chantier 28)** — relecture directe de tout le domaine `App\Domain\Rate`, du moteur de devis (`CalculateRateAction`/`QuoteReservationAction`), de l'écran `/pricing`, et **du schéma réel en base** (`\d rate_plans` sur la base de développement — la lecture des seules migrations avait d'abord induit une erreur, corrigée ci-dessous). Six écarts déjà connus reconfirmés, sept nouveaux trouvés.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M8-É1** | Le rattachement d'une **politique d'annulation et de garantie** à un tarif est bien **bloquant à la publication** côté serveur (`PublishRatePlanAction`/`RatePlanMissingPoliciesException`, ADR-0044) — mais voir **M8-É9** : cette action **plante avant même d'y arriver** | **Élevée** | ⚠️ Backend correct en intention, **inexécutable en l'état** — voir M8-É9 |
| **M8-É2** | Les montants sont stockés avec **deux décimales figées** et une devise par défaut européenne. Incompatible avec le franc CFA, qui n'a pas de sous-unité | **Élevée** | ⚠️ **Précision corrigée le 24 août** — `rate_plans.base_rate` est bien `numeric(12,4)` en base (une migration du 16 juillet, absente de la première lecture de l'audit, l'a élargie depuis `decimal(10,2)` — vérifié par `\d rate_plans` sur la base réelle, pas seulement par lecture de migrations). Le défaut réel n'est donc pas le **stockage**, mais le **cast Eloquent** `'base_rate' => 'decimal:2'` sur le modèle `RatePlan` (et `'price' => 'decimal:2'` sur `DailyRate`) : Laravel formate la valeur lue à 2 décimales quel que soit ce que porte la colonne, avant même que `RatePlanResource` la sérialise. Voir **M8-É7/M8-É8** pour la chaîne complète du défaut |
| **M8-É3** | Aucun **prix plancher** n'existe. Rien n'empêche une règle de rendement ou une promotion de descendre sous le seuil de rentabilité | **Élevée** | Tranché — [D-077](../../00-vision/journal-decisions.md#d-077--tarification--prix-plancher-par-catégorie-et-plage-yield-en-direct-au-devis) : par catégorie et par plage tarifaire. Non codé |
| **M8-É4** | Aucune **veille concurrentielle** | **Moyenne** | Tranché — M8-13, reporté (voir M8-Q3) |
| **M8-É5** | Le prix calculé n'est pas systématiquement **figé** sur la réservation | **Élevée** | ✅ **Conforme, vérifié le 24 août 2026** — `PersistReservationPricingAction` fige `total_amount`/`tax_amount`/`nightly_rate`/`line_total` à la confirmation ; `PostNightlyRoomChargeAction` facture depuis ces valeurs figées, ne relit jamais `RatePlan`. La fiche indiquait cet écart comme seulement « tranché » ; l'audit confirme qu'il est effectivement construit |
| **M8-É6** | Les règles de rendement existent comme donnée, mais leur **application automatique** n'est pas établie | **Élevée** (révisée depuis Moyenne) | Tranché — [ADR-0060](../../decisions/0060-yield-rules-calcul-en-direct-au-devis.md) : calcul en direct au devis. **Confirmé 100 % inerte** par recherche exhaustive (`YieldRule` n'a aucun lecteur hors son propre CRUD) — pire que « pas automatique », c'est « sans aucun effet, jamais ». Non codé |
| **M8-É7** *(nouveau)* | Le moteur de calcul (`CalculateRateAction`, `QuoteReservationAction`) travaille à une **échelle de 2 décimales codée en dur** (`bcadd`/`bcmul(..., 2)` partout, casts Eloquent `decimal:2` sur `RatePlan.base_rate`/`DailyRate.price`) au lieu de dériver l'échelle de `Currency::decimal_places` de l'établissement (patron déjà correct dans `Invoice::recomputeTotals()` depuis le Chantier 3). Sans effet visible pour le XAF (0 décimale, aucune perte sur des entiers) mais viole M8-17 par construction pour toute devise dont le nombre de décimales diffère de 2, et laisse le module hors du socle posé par le Chantier 3 | **Élevée** | Ouvert |
| **M8-É8** *(nouveau)* | `RatePlanResource::toArray()` caste `base_rate` en `(float)` avant de le renvoyer à l'API — violation d'ADR-0005 (montants toujours en chaîne décimale, jamais en flottant, à cause de l'imprécision binaire). Seul point du domaine Tarification à le faire ; `DailyRateResource`/`PromoCodeResource`/`YieldRuleResource` renvoient des chaînes | **Moyenne** | Ouvert |
| **M8-É9** *(nouveau, critique)* | `PublishRatePlanAction` référence `$plan->is_published`/`$plan->published_at` — **deux colonnes qui n'existent nulle part** : absentes de toute migration du dépôt et du schéma réel de la base de développement (vérifié par `\d rate_plans`). Tout appel de cette action **échoue** (`QueryException`, colonne inconnue). Deux défauts supplémentaires empêcheraient même une fois cette action réparée : `CreateRatePlanRequest`/`UpdateRatePlanRequest` n'acceptent **jamais** `cancellation_policy_id`/`guarantee_policy_id` en entrée — ces deux colonnes restent NULL pour 100 % des tarifs existants — et `GetRatePlansAction` ne filtre jamais par statut. Le sélecteur de plan à la création d'une réservation (`RatePlanSection`) envoie un filtre `{status: "active"}` que le serveur ignore silencieusement et propose donc **tout** tarif de l'établissement, y compris brouillon ou archivé | **Critique** | Ouvert — remplacement du mécanisme prévu par M8-20 (D-078) |
| **M8-É10** *(nouveau, critique)* | Une migration du 16 juillet 2026 (`2026_07_16_203000_create_promo_yield_guest_tables.php`), dont le commentaire dit littéralement *« the existing rate_plans table is too restrictive, we add new columns [...] aligning with the frontend »*, a ajouté `description`, `is_public`, `is_sellable_on_ota`, `includes_breakfast`, `booking_window_days`, `channel_ids`, `status` à `rate_plans` — **sans qu'aucune n'ait jamais été numérotée dans cette fiche, ni raccordée côté application** : absentes de `RatePlan::$fillable`/`$casts`, de `RatePlanResource`, de `CreateRatePlanRequest`/`UpdateRatePlanRequest`. L'écran `/pricing` (`pricing-page.tsx`, `tarification.ts`) est bâti contre ces noms de champs — un alignement partiel a donc bien été tenté côté base, puis abandonné à mi-chemin côté PHP. Deux interfaces TypeScript `RatePlan` **contradictoires coexistent dans le même fichier** `tarification.ts` (~ligne 30 et ~ligne 207). Un pan du contrat attendu par le front (`RatePlanRoomCategory.base_rate`/`extra_person_rate`/`child_rates`, remises par durée de séjour) **n'a, lui, jamais eu aucun support en base** — la table `rate_plan_room_categories` reste une pivot sans colonne de prix. Aucun formulaire de création de plan n'est câblé (le bouton « Nouveau plan tarifaire » n'ouvre rien) | **Critique** | Ouvert — arbitré par [D-078](../../00-vision/journal-decisions.md#d-078--tarification--statut-canal-et-pension-adoptés-fenêtre-de-réservation-et-canal-de-distribution-abandonnés) (M8-20 à M8-22) |
| **M8-É11** *(nouveau)* | `YieldRule` et `PromoCode` sont **entièrement inertes** : créés et listés par leur CRUD propre, mais **aucun autre code du dépôt** ne les lit pour ajuster un prix (confirmé par recherche exhaustive). Un code promo ou une règle de rendement créés à l'écran n'ont aucun effet sur aucune réservation, aucun devis, aucune facture. La table `promo_code_redemptions` (montant réduit, totaux avant/après, client, date) existe déjà, prête à recevoir la trace d'une réduction réellement appliquée — jamais écrite | **Élevée** | Ouvert — le volet yield est traité par ADR-0060 ; le volet promotion découle directement de M8-14/15, sans arbitrage requis |
| **M8-É12** *(nouveau, mineur)* | Aucun champ de saisie de code promotionnel n'existe sur l'écran de création de réservation — cohérent avec M8-É11 (rien ne le consommerait de toute façon) | **Faible** | Ouvert |
| **M8-É13** *(nouveau)* | `rate_plan_policies` (table pivot, un tarif ↔ plusieurs politiques par nature) est un **second mécanisme, entièrement inutilisé**, pour la même chose que les colonnes `cancellation_policy_id`/`guarantee_policy_id` — et **incompatible avec M8-2**, qui attend une politique d'annulation et une politique de garantie, **au singulier**, par tarif. Aucun modèle Eloquent, aucune lecture, aucune écriture nulle part dans le dépôt | **Faible** | Ouvert — à retirer (table morte et contradictoire avec la règle en vigueur), pas à raccorder |

**Ce qui est conforme** : grilles avec type, validité et code unique · tarifs journaliers avec override par date · **restrictions complètes** — durée min/max, fermeture à l'arrivée et au départ, fenêtre de réservation · **immutabilité du prix vendu (M8-É5), vérifiée** · calcul de tarif de base (hors yield/promo/plancher) · événements de création et de modification.

---

## Zones ouvertes

**Q1 — Le prix plancher est-il par catégorie, par saison, ou global ?** ✅ **Tranché le 24 août 2026** ([D-077](../../00-vision/journal-decisions.md#d-077--tarification--prix-plancher-par-catégorie-et-plage-yield-en-direct-au-devis)) : par catégorie et par plage tarifaire, conformément à la recommandation initiale.

**Q2 — L'arrondi s'applique-t-il à tous les moyens de paiement ?** [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) fixe l'arrondi au multiple de 25 sur le total à payer. Un règlement électronique pourrait être exact au franc près. *Ma recommandation : arrondir quel que soit le moyen, pour qu'un même séjour ne coûte pas deux prix différents selon le mode de règlement.* — toujours ouverte, non re-tranchée par l'audit du 24 août.

**Q3 — La veille concurrentielle est-elle prioritaire ?** Elle suppose une source de données externe, donc une intégration et un coût récurrent. Sur un marché où les concurrents ne publient pas tous en ligne, son intérêt est à évaluer. *Ma position : la reporter, et la remplacer d'abord par une saisie manuelle des prix concurrents relevés par l'équipe commerciale.* — toujours ouverte.

**Q4** *(nouveau)* **— Comment une règle de rendement s'applique-t-elle : en direct au devis, ou par matérialisation nocturne ?** ✅ **Tranché le 24 août 2026** ([D-077](../../00-vision/journal-decisions.md#d-077--tarification--prix-plancher-par-catégorie-et-plage-yield-en-direct-au-devis), [ADR-0060](../../decisions/0060-yield-rules-calcul-en-direct-au-devis.md)) : en direct, à chaque devis.
