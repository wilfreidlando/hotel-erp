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

**Audit complet du 24 août 2026 (Chantier 28)** — relecture directe de tout le domaine `App\Domain\Rate`, du moteur de devis (`CalculateRateAction`/`QuoteReservationAction`), de l'écran `/pricing`, et **du schéma réel en base** (`\d rate_plans` sur la base de développement — la lecture des seules migrations avait d'abord induit une erreur, corrigée ci-dessous).

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M8-É1** | Le rattachement d'une **politique d'annulation et de garantie** à un tarif est bien **bloquant à la publication** côté serveur (`PublishRatePlanAction`/`RatePlanMissingPoliciesException`, ADR-0044) — mais voir **M8-É9** : cette action **plante avant même d'y arriver** | **Élevée** | ⚠️ Backend correct en intention, **inexécutable en l'état** — Lot 3 |
| **M8-É2** | Les montants sont stockés avec **deux décimales figées** et une devise par défaut européenne. Incompatible avec le franc CFA, qui n'a pas de sous-unité | **Élevée** | ✅ **Fermé (Lot 1, 24 août 2026)** — `RatePlan.base_rate`/`DailyRate.price` passent du cast Eloquent `decimal:2` à `decimal:4` (alignés sur `numeric(12,4)`, la précision réelle des colonnes) ; `daily_rates.price` élargi (il était resté `numeric(10,2)`, seul `rate_plans.base_rate` avait été élargi par la migration du 16 juillet) |
| **M8-É3** | Aucun **prix plancher** n'existe. Rien n'empêche une règle de rendement ou une promotion de descendre sous le seuil de rentabilité | **Élevée** | ✅ **Fermé (Lot 2, 24 août 2026)** — [D-077](../../00-vision/journal-decisions.md#d-077--tarification--prix-plancher-par-catégorie-et-plage-yield-en-direct-au-devis) : table `rate_floor_prices` (catégorie + plage tarifaire optionnelle), `CalculateRateAction` clampe systématiquement après yield, `ApplyPromoCodeAction` refuse toute réduction qui passerait sous la somme des planchers du séjour (M8-15). Vérifié en tinker |
| **M8-É4** | Aucune **veille concurrentielle** | **Moyenne** | Tranché — M8-13, reporté (voir M8-Q3) |
| **M8-É5** | Le prix calculé n'est pas systématiquement **figé** sur la réservation | **Élevée** | ✅ **Conforme, vérifié le 24 août 2026** — `PersistReservationPricingAction` fige `total_amount`/`tax_amount`/`nightly_rate`/`line_total` à la confirmation ; `PostNightlyRoomChargeAction` facture depuis ces valeurs figées, ne relit jamais `RatePlan` |
| **M8-É6** | Les règles de rendement existent comme donnée, mais leur **application automatique** n'est pas établie | **Élevée** | ✅ **Fermé (Lot 2, 24 août 2026)** — [ADR-0060](../../decisions/0060-yield-rules-calcul-en-direct-au-devis.md) : `CalculateRateAction` évalue les règles actives (occupation via `EstablishmentOccupancyResolver`, délai avant arrivée, durée de séjour) par nuit, priorité croissante, avant le plancher. Vérifié en tinker : +5 % `LOS_ABOVE` appliqué correctement sur un prix réel |
| **M8-É7** | Le moteur de calcul travaillait à une **échelle de 2 décimales codée en dur** au lieu de dériver l'échelle de la devise | **Élevée** | ✅ **Fermé (Lot 1)** — `QuoteReservationAction`/`CalculateRateAction` utilisent une échelle interne à 4 décimales (`CALC_SCALE`) pour tout calcul intermédiaire, jamais arrondi avant le dernier total (M8-17) |
| **M8-É8** | `RatePlanResource::toArray()` castait `base_rate` en `(float)` — violation ADR-0005 | **Moyenne** | ✅ **Fermé (Lot 1)** — renvoie désormais une chaîne décimale exacte |
| **M8-É9** *(critique)* | `PublishRatePlanAction` référence `$plan->is_published`/`$plan->published_at` — **deux colonnes qui n'existent nulle part**. Tout appel **échoue**. `CreateRatePlanRequest`/`UpdateRatePlanRequest` n'acceptent jamais `cancellation_policy_id`/`guarantee_policy_id` en entrée · `GetRatePlansAction` ne filtre jamais par statut · le sélecteur de réservation propose tout tarif, publié ou non | **Critique** | 🟨 **Codé (Lot 3, 24 août 2026), vérification fonctionnelle en attente** — `PublishRatePlanAction` pilote désormais `status` (M8-20/D-078) ; `RatePlanMissingPoliciesException` avait le même défaut de classe parente inexistante que M8-É11(3) — corrigée au passage ; `CreateRatePlanRequest`/`UpdateRatePlanRequest` acceptent enfin les deux politiques ; `GetRatePlansAction` filtre par `status` ; routes `POST {id}/publish`/`POST {id}/archive` créées (inexistantes jusqu'ici). Vérification par exécution réelle interrompue par un incident de base de développement partagée (agent concurrent, module Stocks) — reprise dès la base stabilisée |
| **M8-É10** *(critique)* | Une migration du 16 juillet 2026 a ajouté à `rate_plans` sept colonnes pour aligner la table sur l'écran `/pricing`, **jamais raccordées côté PHP** ni numérotées dans cette fiche — écran bâti contre un contrat à moitié posé, jamais fini | **Critique** | 🟨 **Codé (Lot 3+4, 24 août 2026), vérification navigateur en attente** — `tarification.ts` réécrit (types alignés sur les vraies ressources, fictions retirées) ; `/pricing` reconstruit : `RatePlansTab` avec statut/politiques/canaux réels et formulaire de création câblé, nouvel onglet Prix planchers, formulaires promo/yield câblés (boutons jusqu'ici sans effet). `npm run typecheck`/`test:arch` propres. Vérification par navigateur interrompue par l'incident de base de développement partagée (voir Lot 3) |
| **M8-É11** | `YieldRule` et `PromoCode` étaient **entièrement inertes** : créés et listés par leur CRUD propre, mais lus par rien d'autre | **Élevée** | ✅ **Fermé (Lot 2)** — voir M8-É6 (yield) et ci-dessous (promo). En creusant le raccordement, **quatre défauts supplémentaires, indépendants**, empêchaient même la création d'un `YieldRule`/`PromoCode` par l'API réelle (tous confirmés en tinker, tous corrigés) : (1) `CreateYieldRuleInput`/`CreatePromoCodeInput::fromArray()` lisaient `$data['establishment']` — une clé que `$request->validated()` ne fournit jamais, `TypeError` systématique ; corrigé en résolvant l'établissement depuis `TenancyContext`, jamais depuis l'entrée cliente (l'ancien code, une fois seulement le crash patché, aurait accepté un `establishment_id` arbitraire du client — un vecteur d'écriture cross-tenant, `BelongsToTenant::creating()` ne s'auto-remplit que si l'attribut est absent) ; (2) `Route::apiResource('promo-codes'/'yield-rules', ...)` enregistrait `index`/`store`/`show`/`update`, quatre méthodes qu'aucun des deux contrôleurs n'implémente (`list`/`create`/`destroy`, `get` pour PromoCode seul) — confirmé par `route:list --json`, chaque route pointait vers une méthode absente : **`GET`/`POST` sur ces deux ressources — les deux seuls appels que fait le front — 500 systématique** ; réenregistrées explicitement ; (3) `YieldRuleCreated`/`PromoCodeCreated` déclaraient `implements DomainEvent` — `DomainEvent` est une classe abstraite, pas une interface : `Fatal error` à l'émission, confirmé en tinker ; corrigées en `extends`, patron repris de `RatePlanCreated` ; (4) promotions : `ApplyPromoCodeAction` (pure, devis) + `RedeemPromoCodeAction` (écrit `promo_code_redemptions`, incrémente `current_uses`, uniquement à la confirmation d'une réservation — jamais au devis) |
| **M8-É12** | Aucun champ de saisie de code promotionnel n'existe sur l'écran de création de réservation | **Faible** | Ouvert — Lot 4 (l'API accepte déjà `promo_code`, seul l'écran manque) |
| **M8-É13** | `rate_plan_policies` (table pivot) est un second mécanisme inutilisé pour la même chose que `cancellation_policy_id`/`guarantee_policy_id`, incompatible avec M8-2 (politique unique par tarif) | **Faible** | ✅ **Fermé (Lot 3)** — table retirée par migration |
| **M8-É14** | `RatePeriod` (« Saisons ») était **inerte au même titre que `YieldRule`/`PromoCode`** — or M8-1, la première règle du module, dit qu'un tarif se construit depuis une **plage tarifaire** | **Critique** | ✅ **Fermé (Lot 2)** — `CalculateRateAction` résout la plage active (statut, dates, jour de semaine) et applique son `adjustment_percent` au tarif de base — jamais à un override `DailyRate`, déjà un prix concret pour son jour. Vérifié en tinker : +20 % appliqué correctement (50 000 → 60 000 XAF) |
| **M8-É15** *(nouveau)* | `rate_plan_room_categories.id` (colonne `uuid not null`) n'avait **aucun défaut** — le seeder fonctionne parce qu'il pose lui-même un UUID explicite, mais `AttachRoomCategoriesAction` (`syncWithPivotValues()`, le seul chemin API réel) n'en pose aucun : **tout rattachement d'une catégorie à un tarif via l'écran ou l'API échouait** (violation `NOT NULL`, confirmé en tinker) | **Critique** | ✅ **Fermé (Lot 2)** — `ALTER COLUMN id SET DEFAULT gen_random_uuid()` |
| **M8-É16** *(nouveau)* | Le calcul du nombre de nuits (`CalculateRateAction`) comparait des horodatages complets (`<`) plutôt que des dates civiles — deux appels `now()` indépendants à quelques microsecondes d'écart pouvaient ajouter une nuit fantôme (confirmé en tinker : 2 nuits demandées, 3 générées). Sans effet en usage réel (les dates d'arrivée/départ envoyées par le client sont des chaînes `YYYY-MM-DD`, analysées à minuit pile), mais une fragilité latente | **Faible** | ✅ **Fermé (Lot 2)** — les deux bornes sont normalisées à minuit avant la boucle |

| **M8-É17** | L'écran `/pricing` reconstruisait sa propre copie des onglets **Saisons** et **Taxes** — implémentations distinctes de celles de `/configuration`, toutes deux consommant les mêmes objets M6 (`RatePeriod`, `Tax`). La version Pricing n'avait que lecture + suppression (jamais de création), rendant la copie Configuration la seule réellement utilisable — mais les deux étaient présentées à l'écran, source de confusion sur l'endroit où agir | **Moyenne** | ✅ **Fermé (25 août 2026)**, signalé par un test utilisateur réel — conforme à M6-13 (« les plages tarifaires sont définies dans M6, consommées par M8 ») : les deux onglets retirés de `/pricing`, remplacés par un renvoi direct vers Configuration. Les hooks de lecture (`useRatePeriodList`/`useTaxList`) restent utilisés par les formulaires de création (sélection d'une saison pour un prix plancher, etc.) — seule l'autorité d'édition a été retirée du doublon |

| **M8-É18** | Un tarif archivé n'avait **aucun chemin retour** — ni écran ni API. `PublishRatePlanAction` refuse délibérément de republier directement un tarif archivé (D-078, archiver reste une décision volontaire) et documente elle-même l'étape suivante attendue (« repasser par brouillon d'abord »), mais cette étape n'existait nulle part. Trouvé en testant réellement le bouton Archiver (25 août 2026) | **Moyenne** | ✅ **Fermé (25 août 2026)**, arbitrage du porteur produit (chemin retour demandé plutôt qu'un archivage définitif) — nouvelle `RestoreRatePlanToDraftAction` (archivé → brouillon uniquement, jamais de raccourci vers actif), route `POST rate-plans/{id}/restore`, bouton « Remettre en brouillon » sur un plan archivé. Republier ensuite repasse par le circuit normal, qui revérifie les deux politiques obligatoires (M8-2/ADR-0044). Vérifié par exécution navigateur réelle : archivé → restauré → republié avec succès |

**Ce qui est conforme** : grilles avec type, validité et code unique · tarifs journaliers avec override par date · **restrictions complètes** — durée min/max, fermeture à l'arrivée et au départ, fenêtre de réservation · **immutabilité du prix vendu (M8-É5)** · **plage tarifaire, prix plancher, rendement et promotions réellement appliqués et calculés à l'échelle exacte de la devise (M8-É2/É3/É6/É7/É8/É11/É14)** · événements de création et de modification.

---

## Zones ouvertes

**Q1 — Le prix plancher est-il par catégorie, par saison, ou global ?** ✅ **Tranché le 24 août 2026** ([D-077](../../00-vision/journal-decisions.md#d-077--tarification--prix-plancher-par-catégorie-et-plage-yield-en-direct-au-devis)) : par catégorie et par plage tarifaire, conformément à la recommandation initiale.

**Q2 — L'arrondi s'applique-t-il à tous les moyens de paiement ?** [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) fixe l'arrondi au multiple de 25 sur le total à payer. Un règlement électronique pourrait être exact au franc près. *Ma recommandation : arrondir quel que soit le moyen, pour qu'un même séjour ne coûte pas deux prix différents selon le mode de règlement.* — toujours ouverte, non re-tranchée par l'audit du 24 août.

**Q3 — La veille concurrentielle est-elle prioritaire ?** Elle suppose une source de données externe, donc une intégration et un coût récurrent. Sur un marché où les concurrents ne publient pas tous en ligne, son intérêt est à évaluer. *Ma position : la reporter, et la remplacer d'abord par une saisie manuelle des prix concurrents relevés par l'équipe commerciale.* — toujours ouverte.

**Q4** *(nouveau)* **— Comment une règle de rendement s'applique-t-elle : en direct au devis, ou par matérialisation nocturne ?** ✅ **Tranché le 24 août 2026** ([D-077](../../00-vision/journal-decisions.md#d-077--tarification--prix-plancher-par-catégorie-et-plage-yield-en-direct-au-devis), [ADR-0060](../../decisions/0060-yield-rules-calcul-en-direct-au-devis.md)) : en direct, à chaque devis.
