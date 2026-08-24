# ADR-0060 — Les règles de rendement s'appliquent en direct au moment du devis, jamais par matérialisation nocturne

> **Statut** : Acté · **Date** : 24 août 2026
> **Décideurs** : porteur produit (arbitrage direct, audit Chantier 28 — tarification)
> **Fonde** : [D-077](../00-vision/journal-decisions.md#d-077--tarification-prix-plancher-par-catégorie-et-plage--yield-en-direct-au-devis)
> **Périmètre** : `hotel-erp-api` — `App\Domain\Rate` (`CalculateRateAction`, `YieldRule`), `App\Domain\Reservation\Actions\QuoteReservationAction`

---

## 1. Contexte

M8-10/M8-11 (fiche [M8](../01-metier/modules/M08-tarification.md)) posent des règles de rendement qui ajustent automatiquement le tarif selon l'occupation prévisionnelle, encadrées par seuils/plafonds/paliers. L'audit du 24 août 2026 a confirmé que `YieldRule` (`app/Domain/Rate/Models/YieldRule.php`) est un modèle **entièrement inerte** : créé et listé par son propre CRUD (`CreateYieldRuleAction`, `YieldRuleController`), mais **lu nulle part ailleurs dans le dépôt** — ni `CalculateRateAction`, ni `QuoteReservationAction`, ni aucun job planifié ne le consultent. Une règle de rendement créée à l'écran n'a strictement aucun effet sur un prix. C'est l'écart M8-É6.

Deux mécaniques possibles pour la faire agir, avec des conséquences différentes sur la fraîcheur du prix affiché et sur la traçabilité :

## 2. Options considérées

### Option A — Matérialisation nocturne dans `DailyRate`

Un job planifié (même patron que l'audit de nuit `RunNightAudit`, déjà en place pour M30) recalcule chaque nuit l'occupation prévisionnelle par date/catégorie et écrit le résultat dans `daily_rates` — la table d'override déjà lue par `CalculateRateAction`. Le devis ne change rien à sa lecture actuelle.

**Pour** : cohérent avec le principe du dépôt « ne jamais écrire un solde, écrire des faits » (modèle Stocks) — chaque ajustement laisse une trace datée, écrite une fois, jamais recalculée à la volée. Charge de calcul prévisible (un batch, pas un calcul par requête).

**Contre** : un pic de réservations en cours de journée (un événement local qui remplit soudainement l'hôtel à 40 %) ne déclenche aucun ajustement avant le lendemain — la règle de rendement perd sa raison d'être (réagir à la demande) sur l'intra-journée, qui est pourtant le cas d'usage le plus fréquent en petite hôtellerie.

### Option B — Calcul en direct à chaque devis

`CalculateRateAction` évalue les règles de rendement actives de l'établissement au moment de l'appel, dans l'ordre de `priority`, et ajuste le prix de base (ou l'override `DailyRate` s'il existe) avant de le retourner. Aucune écriture — le résultat n'est qu'une donnée de réponse tant que la réservation n'est pas confirmée.

**Pour** : réactif à la seconde près — cohérent avec M8-8 (« le prix appliqué à une réservation est figé au moment de la confirmation, avec les conditions qui l'accompagnent »), qui suppose déjà que rien n'est figé avant. Aucun job planifié supplémentaire à opérer/surveiller sur un marché où les coupures électriques rendent un cron peu fiable en heure fixe.

**Contre** : recalcul à chaque appel — mais l'occupation d'un établissement (quelques dizaines à quelques centaines de chambres) et le nombre de règles actives restent des volumes négligeables ; aucun risque de performance identifié.

**Retenu.** Arbitrage direct du porteur produit : réactivité au marché camerounais (forte volatilité de la demande locale, tourisme d'affaires) priment sur l'auditabilité d'un job nocturne. Le calcul reste néanmoins tracé : chaque ligne de devis retournée porte le détail des règles appliquées (voir §3.3), donc l'auditabilité n'est pas perdue — seulement déplacée de « ce qui a été écrit » à « ce qui a été renvoyé et, une fois la réservation confirmée, figé sur la ligne de réservation » (`PersistReservationPricingAction`, déjà en place, inchangé par cette décision).

## 3. Décision

**Option B.**

### 3.1 Où le calcul s'insère

Dans `CalculateRateAction::execute()`, après résolution du prix de base par nuit (override `DailyRate` ou `base_rate` du plan, logique existante inchangée), avant de construire la ligne de retour :

1. Charger les `YieldRule` actives de l'établissement dont `room_category_ids` contient la catégorie demandée (ou est vide = toutes catégories), triées par `priority` croissante.
2. Pour chaque règle, dans l'ordre : évaluer sa condition pour la nuit courante —
   - `OCCUPANCY_ABOVE`/`OCCUPANCY_BELOW` : occupation prévisionnelle de l'établissement à cette date (chambres avec une ligne de réservation active couvrant cette nuit ÷ chambres vendables) comparée à `condition_threshold`.
   - `DAYS_BEFORE_ARRIVAL_ABOVE`/`_BELOW` : écart en jours entre aujourd'hui et la date de la nuit, comparé à `condition_threshold`.
   - `LOS_ABOVE` : nombre de nuits du séjour demandé (déjà connu de `CalculateRateAction`, paramètre `nights`), comparé à `condition_threshold`.
3. Si la condition est vraie, appliquer l'ajustement (`PERCENT_INCREASE`/`_DECREASE` ou `AMOUNT_INCREASE`/`_DECREASE`) au prix courant de la nuit, **avec `bcmul`/`bcadd` à l'échelle réelle de la devise** (jamais l'échelle 2 codée en dur — voir M8-É9, corrigé dans le même chantier).
4. Après application de toutes les règles, appliquer le prix plancher (`floor_price`, voir §4) : si le résultat descend en dessous, le prix plancher remplace le résultat. Le plancher **n'est jamais contourné**, y compris par une combinaison de règles.
5. La ligne de retour de `CalculateRateAction` gagne un champ `adjustments` (tableau des règles réellement appliquées : id, nom, ajustement, montant) — vide si aucune règle n'a joué. `source` reste `daily_rate`/`base_rate`, complété par `yield_adjusted: bool`.

**Occupation prévisionnelle** — un nouveau service `EstablishmentOccupancyResolver` (ou équivalent, à nommer au moment du code) calcule, pour une date et un établissement donnés, `chambres_occupées ÷ chambres_vendables`. Vérifier au moment du code si `App\Domain\Bi\Actions\GenerateKpiSnapshotAction` porte déjà une requête équivalente (le grep de l'audit l'a repérée comme seule autre consommatrice du mot « occupancy ») — factoriser plutôt que dupliquer si le calcul est réellement le même.

### 3.2 Promotions

Hors périmètre strict de cet ADR (M8-10/M8-11, pas M8-14/15), mais la même fonction de devis doit aussi appliquer un code promotionnel valide fourni en entrée — l'écart correspondant (aucune application de `PromoCode` nulle part dans le dépôt, confirmé par le même audit) est traité comme un défaut de raccordement ordinaire dans le plan d'exécution (Chantier 28, Lot 2), pas comme une décision d'architecture : la mécanique (vérifier validité, quota, plancher, incrémenter `current_uses`) découle directement des règles déjà écrites (M8-14/15), rien à arbitrer.

### 3.3 Traçabilité

Le devis (`QuoteReservationAction`) et la réponse de calcul (`rate-plans/{id}/calculate`) exposent le détail des règles appliquées par nuit — pas seulement le prix final. Une fois la réservation confirmée, `PersistReservationPricingAction` (inchangé) fige le prix résultant sur `ReservationLine.nightly_rate` ; le détail des règles qui ont produit ce prix n'est **pas** conservé au-delà du devis (aucune table d'historique de decomposition n'existe et n'est demandée par ce lot) — seul le montant final est immuable, conformément à M8-7/M8-8. Si un futur besoin de « pourquoi ce prix » après coup se présente, il relèvera d'un nouvel arbitrage (nouvelle colonne ou table dédiée), pas de cet ADR.

## 4. Prix plancher — rattaché à cette même décision

Arbitrage du même échange (D-077) : le prix plancher est défini **par catégorie et par plage tarifaire** (recommandation déjà écrite en [M8-Q1](../01-metier/modules/M08-tarification.md#zones-ouvertes), confirmée par le porteur produit). Modèle de données : nouvelle table `rate_floor_prices` (`establishment_id`, `room_category_id`, `rate_period_id` nullable — NULL = valable toute l'année pour cette catégorie, `floor_price`, `currency`). Le plancher s'applique après toute réduction — règle de rendement (§3.1 étape 4) **et** code promotionnel (§3.2) — jamais avant, jamais contourné par un cumul de réductions.

## 5. Garde-fous

1. **Lecture seule tant que non confirmé** — aucune écriture en base pendant un devis, y compris pour les ajustements de rendement (cohérent avec le statut actuel de `CalculateRateAction`/`QuoteReservationAction`).
2. **Le plancher prime toujours** — quel que soit l'enchaînement de règles de rendement et de codes promotionnels, le prix final d'une nuit n'est jamais inférieur à son plancher résolu.
3. **Aucun seuil ni palier codé en dur** — toutes les valeurs (`condition_threshold`, `adjustment_value`, `floor_price`) viennent de la configuration de l'établissement (AGENTS.md, interdit n°2).
4. **Calcul exact jusqu'au dernier arrondi** — l'échelle `bcmul`/`bcadd` utilisée dans `CalculateRateAction`/`QuoteReservationAction` dérive de `Currency::decimal_places` de l'établissement, jamais de la constante `2` actuellement codée en dur (M8-É9) — sans quoi cette même décision réintroduirait un arrondi intermédiaire interdit par M8-17 pour toute devise dont le nombre de décimales diffère de 2.

## 6. Conséquences

**Positives** — Une règle de rendement créée à l'écran produit un effet visible dès le prochain devis, sans attendre un job ; le revenue manager voit l'ajustement au moment où il compose une réservation, pas le lendemain.

**Négatives / dette assumée** — Le calcul d'occupation prévisionnelle s'exécute à chaque devis plutôt qu'une fois par nuit ; accepté comme non significatif aux volumes visés (un établissement, quelques dizaines à quelques centaines de chambres), à revérifier si un jour un profilage réel montre une charge non négligeable. Aucun historique de « pourquoi ce prix » n'est conservé après confirmation (§3.3) — dette explicitement non traitée par ce lot.

## 7. Documents liés

- [D-077](../00-vision/journal-decisions.md#d-077--tarification-prix-plancher-par-catégorie-et-plage--yield-en-direct-au-devis) — décision de cadrage
- [M8 — Tarification](../01-metier/modules/M08-tarification.md) — règles M8-5, M8-10 à M8-15, écarts M8-É3, M8-É6
- [D-032](../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) — arrondi, échelle de calcul
