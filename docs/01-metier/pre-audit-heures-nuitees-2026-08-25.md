# Pré-audit — Heures de nuitées d'un établissement

> **Date** : 25 août 2026
> **Statut** : **archivé — supplanté par [D-083](../../00-vision/journal-decisions.md#d-083--le-calcul-de-la-nuitée-utilise-les-horaires-configurés-sur-létablissement), règle M1-25 et zone tranchée M6-Qx**. Ce document est conservé comme trace de l'audit qui a produit ces éléments (6 questions tranchées par le porteur produit, 6 mars 2026).
> **Périmètre** : tout ce qui touche aux heures de check-in / check-out utilisées par `NightCalculator` / `NightHoursResolver`, et la politique `EarlyLatePolicy` qui porte des heures en doublon
> **Méthode** : lecture directe des fichiers (10 fichiers de code, 4 fiches module, 1 journal de décisions)

---

## 0. Constat en une phrase

Les heures de nuitées sont **implémentées et consommées par 6 actions + 1 commande**, mais **ne sont documentées comme règle métier dans aucune fiche** (M1 se contente de les lister comme attribut d'identité, M6 n'en parle pas, M9 ne dit pas comment une nuitée est calculée, M14 non plus). Une politique `EarlyLatePolicy` porte **en double** les mêmes heures avec une finalité différente (supplément), sans aucune liaison de cohérence entre les deux.

---

## 1. Le code — ce qui existe

### 1.1 Côté données

| Donnée | Emplacement | Finalité | Source de vérité |
|---|---|---|---|
| `establishments.check_in_time` (string `HH:MM`, défaut `'15:00'`) | table `establishments` | Heure d'arrivée standard, **utilisée pour calculer la nuitée** | Migration [`2026_07_12_000004_create_establishments_table.php:38`](../../../../hotel-erp-api/database/migrations/2026_07_12_000004_create_establishments_table.php) |
| `establishments.check_out_time` (string `HH:MM`, défaut `'11:00'`) | table `establishments` | Heure de départ standard, **utilisée pour calculer la nuitée** | Idem ligne 39 |
| `early_late_policies.standard_checkin_time` | table `early_late_policies` | Heure d'arrivée standard **pour le calcul du supplément d'arrivée anticipée** | [`EarlyLatePolicy.php:24`](../../../../hotel-erp-api/app/Domain/Configuration/Models/EarlyLatePolicy.php) |
| `early_late_policies.standard_checkout_time` | table `early_late_policies` | Heure de départ standard **pour le calcul du supplément de départ tardif** | Idem ligne 25 |

### 1.2 Côté services

| Service | Rôle | Consommateurs |
|---|---|---|
| `App\Domain\Establishment\Support\NightHoursResolver::resolve(string $establishmentId): array` | Lit l'établissement, retourne `{check_in_time, check_out_time}` depuis les **colonnes établissement** (pas la politique) | 6 actions + 1 commande |
| `App\Domain\Establishment\Support\NightCalculator::count(CarbonImmutable $checkInDate, CarbonImmutable $checkOutDate, string $checkInTime, string $checkOutTime): int` | **Règle pure, sans base** : `nights = max(1, ceil(durée_en_heures / 24))` — la durée en heures va de l'heure d'arrivée du jour N à l'heure de départ du jour N+1 | 6 actions citées |
| `EarlyLatePolicy::computeEarlyCheckinFeeCents(int $arrivalHour, int $nightlyRateCents): int` | Calcule le supplément d'arrivée anticipée, **basé sur les heures de la politique** | À vérifier (jamais tracé) |
| `EarlyLatePolicy::computeLateCheckoutFeeCents(int $departureHour, int $nightlyRateCents): int` | Calcule le supplément de départ tardif, **basé sur les heures de la politique** | Idem |

### 1.3 Côté consommateurs (le calcul de la nuitée)

| Consommateur | Pourquoi il lit les heures |
|---|---|
| `CreateReservationAction` | Calcule le nombre de nuits à la création d'une réservation (devis) |
| `QuoteReservationAction` | Devis prospect — calcule le nombre de nuits à partir des dates saisies |
| `UpsertReservationAction` | Mise à jour d'une réservation — recalcule les nuits si les dates changent |
| `ExtendStayAction` | Prolongation de séjour — recalcule les nuits ajoutées |
| `ShortenStayAction` | Réduction de séjour — recalcule les nuits restantes |
| `CalculateRateAction` | Calcul du prix d'un séjour — applique les restrictions de durée du tarif (`acceptsLengthOfStay($nights)`) |
| `RequalifyOverdueNoShowsCommand` | Tâche planifiée — calcule l'heure d'arrivée effective d'une réservation (date d'arrivée + heure de check-in de l'établissement) pour décider de la requalification en no-show |

### 1.4 Côté interface

| Surface | Présent | Commentaire |
|---|---|---|
| `EstablishmentSheet` (front) — formulaire de création / édition d'établissement | ✅ | `check_in_time` / `check_out_time` exposés comme inputs `HH:MM`, défauts `15:00` / `11:00` (cf. [`establishment-list-page.tsx:413-414`](../../../../hotel-erp-web/apps/app/src/features/establishments/presentation/establishment-list-page.tsx)) |
| `EstablishmentSetupPage` (front) — dashboard `/establishments/[id]/setup` | ❌ | Les 6 pré-requis P1 ne mentionnent pas les heures de nuitées. **Pas de lien direct pour les modifier** depuis le setup |
| Onglet « Politiques » de `/configuration` (front) — `EarlyLatePolicy` | ✅ (présumé) | `STD_EARLY_LATE` seedée par `DefaultConfigurationSeeder`, valeurs par défaut `15:00` / `11:00` |
| Onglet « Identité » de `/configuration` | ❌ | Pas d'onglet identité — les heures vivent sur l'écran Établissement uniquement |

---

## 2. La doc — ce qui est dit, ce qui manque

### 2.1 Ce qui est dit (où)

| Document | Mention |
|---|---|
| [`M01-etablissements.md:56`](../../01-metier/modules/M01-etablissements.md) — règle **M1-18** | *« Un établissement porte : raison sociale, informations légales, coordonnées GPS, logo, fuseau horaire, devise de référence, classement, catégorie, **horaires standards de check-in et check-out** »* — liste ces heures comme un **attribut d'identité**, sans préciser à quoi elles servent |
| [`M06-configuration.md:49`](../../01-metier/modules/M06-configuration.md) — catalogue des 13 politiques | *« Early check-in / late check-out — Horaires standards, conditions et suppléments »* — mentionne des « horaires standards » **dans la politique Early/Late**, sans préciser si ce sont les mêmes que M1-18 ou des horaires distincts |
| [`M09-reservations.md:54`](../../01-metier/modules/M09-reservations.md) — règle **M9-15** | *« Une prolongation recalcule le prix selon les tarifs applicables aux nuits ajoutées »* — parle de nuits sans définir ce qu'est une nuit |
| [`M09-reservations.md:11`](../../01-metier/modules/M09-reservations.md) — objectif | *« garantir qu'on ne vend jamais deux fois la même nuit »* — utilise « nuit » sans la définir |
| [`M09-reservations.md:92`](../../01-metier/modules/M09-reservations.md) — données manipulées | *« Ligne de réservation : Détail par nuit ou par prestation »* — confirme que la nuit est l'unité de base |
| [`M14-check-in-check-out.md`](../../01-metier/modules/M14-check-in-check-out.md) | **Aucune mention** de comment les heures de l'établissement sont utilisées ni de la nuitée |
| [`principes-directeurs.md`](../../00-vision/principes-directeurs.md) | **Aucune mention** |
| [`journal-decisions.md`](../../00-vision/journal-decisions.md) | **Aucune décision D-xxx** ne porte sur le calcul de la nuitée. La formule (option A) est seulement dans le docblock de `NightCalculator::count()` lignes 19-24 |

### 2.2 Ce qui manque (où devrait être la doc)

| Manque | Endroit naturel | Gravité |
|---|---|---|
| **Pas de règle numérotée** décrivant la formule de la nuitée (heures d'arrivée + heures de départ = `nights = max(1, ceil(durée/24))`) | M1 ou M9 (règle **M1-NN** ou **M9-NN**) | Élevée — c'est un comportement structurant non documenté |
| **Pas de règle** disant que `Establishment.check_in_time` est la source de vérité pour le calcul de nuitée | M1 | Élevée — doublon silencieux avec `EarlyLatePolicy` |
| **Pas de règle** articulant M1-18 et la politique `EarlyLatePolicy` (même information, deux endroits) | M1 ou M6 | Élevée — l'opérateur qui modifie l'un ne sait pas qu'il doit modifier l'autre |
| **Pas de règle** sur qui peut modifier ces heures | M1 ou M6 (« Rôles et permissions ») | Moyenne |
| **Pas de garde-fou** quand un établissement archive des dates/heures invalides (ex : check-in après check-out, ou les deux égaux) | M1 | Moyenne |
| **Pas de mention** dans la checklist P1 (étape « Configuration réglementaire » parle de devise / TVA / taxe de séjour / classement / fuseau, **pas des horaires**) | [`niveau-etablissement/processus.md`](../../01-metier/niveau-etablissement/processus.md) — étape 3 | Moyenne — c'est un pré-requis de P1 implicite |
| **Pas de décision D-xxx** entérinant la formule de la nuitée (option A retenue) | `journal-decisions.md` | Moyenne — la décision est seulement dans un docblock |
| **Le setup dashboard** (`/establishments/[id]/setup`) n'a pas de carte pour les heures de nuitées | Front `EstablishmentSetupPage` | Moyenne — découvert pendant cet audit |

---

## 3. Les questions que je veux trancher avec le porteur produit avant de figer la doc

> Ces questions déterminent l'endroit où poser la règle, la façon de l'exprimer, et les angles morts à fermer. **Je n'écris rien dans l'audit final tant qu'elles ne sont pas tranchées.**

### Q1 — Où poser la règle de calcul de la nuitée ?

Trois options (une seule à choisir) :

- **Option A** — M1 (Établissements), règle **M1-NN** (proposition : **M1-25** dans la continuité des M1-23/M1-24 actuelles), section « Identité et réglementation », complétant M1-18. C'est l'endroit le plus proche de la donnée source (`establishments.check_in_time`).
- **Option B** — M9 (Réservations), règle **M9-NN** (proposition : **M9-32**), section « Construction d'une réservation », complétant M9-1/M9-15. C'est l'endroit le plus proche des consommateurs (`CreateReservationAction`, `QuoteReservationAction`).
- **Option C** — Une nouvelle fiche / un nouveau document transverse. Rejet probable, le produit n'aime pas la duplication.

> **Ma recommandation : Option A** — la nuitée est une propriété de l'**horaire** de l'établissement, pas de la réservation. Le `night_count` qui en résulte est dérivé, et la réservation le consomme. Garder la règle près de la source est plus maintenable.

### Q2 — Qui tranche la cohérence entre `Establishment.check_in_time` et `EarlyLatePolicy.standard_checkin_time` ?

Constat : un établissement qui modifie son heure d'arrivée standard sur `Establishment` ne voit pas `EarlyLatePolicy` suivre. Trois options :

- **Option A** — **Source unique** : supprimer `standard_checkin_time` / `standard_checkout_time` de `EarlyLatePolicy` et les recalculer depuis `Establishment.check_in_time` / `check_out_time`. Conséquence : la politique Early/Late perd la capacité à déroger aux horaires de l'établissement (elle ne peut que moduler les suppléments et grâces).
- **Option B** — **Deux notions distinctes** : `Establishment.check_in_time` = « heure réelle pratiquée », `EarlyLatePolicy.standard_checkin_time` = « heure de référence contractuelle pour la facturation du supplément ». Un hôtel 4 étoiles peut ouvrir sa réception à 14h (sa `Establishment.check_in_time`) mais facturer un supplément d'arrivée anticipée à partir de 12h (sa `EarlyLatePolicy.standard_checkin_time`).
- **Option C** — **Synchronisation automatique** : `EarlyLatePolicy` se synchronise à chaque modification de `Establishment` via un listener, mais reste surchargeable. Conséquence : drift possible, surveillance nécessaire.

> **Ma recommandation : Option B** — la fiche M6 décrit EarlyLatePolicy comme portant *« horaires standards, conditions et suppléments »*. C'est cohérent avec une **référence contractuelle** distincte de l'**horaire réel**. Mais ça suppose de **redéfinir ce que veut dire M1-18** (horaire « pratiqué » ou « de référence ? »). Le porteur produit doit trancher.

### Q3 — Le setup dashboard P1 intègre-t-il les heures de nuitées comme pré-requis ?

Le processus P1 niveau Établissement parle de 6 pré-requis, sans horaire. Le code les utilise pourtant dès la première réservation. Trois options :

- **Option A** — **Ajouter un 7e pré-requis** « Horaires de nuitées » dans la checklist, avec un lien direct vers la modification de l'établissement.
- **Option B** — **Les horaires font partie du pré-requis n° 02** « Devise et taxes » (configurer l'identité de l'établissement) — pas un pré-requis distinct, une donnée parmi d'autres.
- **Option C** — **Rien à ajouter** — les horaires ne sont pas bloquants : l'établissement peut démarrer avec les défauts 15:00/11:00 et les ajuster plus tard.

> **Ma recommandation : Option C** — la migration pose des défauts non-nuls, donc l'établissement naît toujours avec des horaires valides. Les ajouter comme pré-requis bloquant ferait un 7e blocage au démarrage, sans valeur métier. Mais les **exposer dans la checklist en lecture seule** (« Horaires : 15:00 / 11:00 — modifier ») est utile.

### Q4 — Quelle garde-fou sur des horaires invalides ?

`Establishment.check_in_time` et `Establishment.check_out_time` sont deux colonnes `string(5) HH:MM`. Aucune contrainte ne garantit que `check_in_time < check_out_time`. Trois options :

- **Option A** — **Aucune contrainte** : c'est un cas où l'opérateur sait ce qu'il fait (hôtel de jour, auberge de nuit, formats exotiques). Le moteur `NightCalculator` retourne un minimum de 1 nuit quoi qu'il arrive.
- **Option B** — **Validation applicative** : `EstablishmentSheet` rejette en前端 si `check_in_time == check_out_time` (et signale à l'opérateur).
- **Option C** — **Contrainte en base** : `CHECK (check_in_time <> check_out_time)` dans la migration.

> **Ma recommandation : Option B** — laisser la base permissive (P9 — la personnalisation est de la donnée) et borner côté front. C'est un UX, pas une intégrité référentielle.

### Q5 — Quelle entrée dans le journal des décisions ?

Si Q1 tranche Option A, la décision D-xxx (proposition : **D-083**) entérine la formule de la nuitée. Le texte proposé :

> **D-083 — Le calcul de la nuitée utilise les horaires configurés sur l'établissement.**
> Une nuitée est définie par le couple `(check_in_time, check_out_time)` configuré sur l'établissement. La règle est : `nights = max(1, ceil(durée_en_heures(check_in_time → check_out_time) / 24))`. Formule pure, sans dépendance à la base ni à l'interface (`NightCalculator`). La résolution de la configuration est isolée dans `NightHoursResolver`. Six actions consomment cette règle : `CreateReservationAction`, `QuoteReservationAction`, `UpsertReservationAction`, `ExtendStayAction`, `ShortenStayAction`, `CalculateRateAction`. La tâche planifiée `RequalifyOverdueNoShowsCommand` l'utilise pour calculer l'heure d'arrivée effective d'une réservation. **Option A retenue** sur la formule : `ceil(durée/24)` plutôt que `floor` (un séjour de 23h59 compte pour 1 nuit, un séjour de 24h01 compte pour 2 nuits).

À confirmer / amender.

### Q6 — Le doublon de données (établissement vs politique) fait-il l'objet d'une nouvelle zone tranchée M6 ?

Si Q2 tranche Option A ou C, une nouvelle zone tranchée M6-Qx vient formaliser l'arbitrage. Si Q2 tranche Option B, la zone tranchée est dans M1.

---

## 4. Trois constats annexes (pas nouveaux mais à intégrer)

### 4.1 La fiche M14 (Check-in / Check-out) ne mentionne pas les horaires configurés

`M14-1` dit *« l'identité du client est vérifiée à l'arrivée »*, sans préciser ce qu'est l'« arrivée » : date + heure ? date + heure configurée par l'établissement ? heure libre ? C'est un trou documentaire à signaler dans l'audit final.

### 4.2 L'écran `/configuration` n'expose pas de moyen simple de modifier `Establishment.check_in_time`

L'écran de modification d'établissement est dans `/establishments` (sous le portail groupe). Le setup dashboard P1 n'a pas de raccourci. Le porteur produit veut peut-être que ce soit une donnée **de configuration d'établissement** (sous `/configuration`) et pas une donnée **d'identité d'établissement** (sous `/establishments`). Décision à prendre.

### 4.3 Le listener `EstablishmentUpdated` (s'il existe) ne synchronise pas `EarlyLatePolicy`

Si Q2 tranche Option A ou C, vérifier qu'un listener de mise à jour fait le travail. Sinon, c'est un chantier.

---

## 5. Ce que je propose d'écrire dans l'audit final

Une fois les Q1 à Q6 tranchées, l'audit final comporte :

1. **Une section A.8** dans [`audit-configuration-tarification-mise-service-2026-08-25.md`](./audit-configuration-tarification-mise-service-2026-08-25.md) — « Le calcul de la nuitée n'est documenté nulle part »
2. **Une référence** à la décision D-083 dans la synthèse des écarts (Tableau §E)
3. **Une mise à jour** des fiches module concernées, selon les choix du porteur produit :
   - Si Q1 = Option A → ajout d'une règle **M1-25** dans `M01-etablissements.md`
   - Si Q2 = Option A → ajout d'une migration retirant les deux colonnes de `early_late_policies` et d'une zone tranchée M6
   - Si Q2 = Option B → ajout d'une zone tranchée M1-19 expliquant l'articulation
   - Si Q3 = Option A → ajout d'un 7e pré-requis dans `processus.md` (niveau Établissement)
   - Si Q4 = Option B → ajout d'une validation dans le hook de soumission de `EstablishmentSheet`
   - Si Q5 = Oui → ajout d'une entrée **D-083** dans `journal-decisions.md`
4. **Une référence** au présent pré-audit dans la note d'écart finale

**Aucun de ces changements n'est écrit tant que le porteur produit n'a pas tranché les 6 questions.**

---

## 6. Liens utiles

- Code : [`NightHoursResolver.php`](../../../../hotel-erp-api/app/Domain/Establishment/Support/NightHoursResolver.php), [`NightCalculator.php`](../../../../hotel-erp-api/app/Domain/Establishment/Support/NightCalculator.php), [`EarlyLatePolicy.php`](../../../../hotel-erp-api/app/Domain/Configuration/Models/EarlyLatePolicy.php)
- Doc : [`M01-etablissements.md`](../../01-metier/modules/M01-etablissements.md), [`M06-configuration.md`](../../01-metier/modules/M06-configuration.md), [`M09-reservations.md`](../../01-metier/modules/M09-reservations.md), [`M14-check-in-check-out.md`](../../01-metier/modules/M14-check-in-check-out.md), [`niveau-etablissement/processus.md`](../../01-metier/niveau-etablissement/processus.md)
- Test : [`tests/Unit/Domain/Establishment/NightCalculatorTest.php`](../../../../hotel-erp-api/tests/Unit/Domain/Establishment/NightCalculatorTest.php) — la formule est testée unitairement
