# Sprint B2 — Pricing persistance

> **Phase** : B (E2E workflows)
> **Effort** : 3 jours-homme
> **Dépendances** : A ✅, B1 ✅
> **Status** : ⬜ Pending
> **Findings fermés** : C2 (HOTFIX-CHECKLIST)

## Objectif

Faire persister le pricing des réservations (HOTFIX-CHECKLIST#c2).

Actuellement `CreateReservationAction` écrit `total_amount: 0` et `line_total: 0`. Le prix calculé par `QuoteReservationAction` est jeté. Ce sprint corrige ça + `ExtendStayAction` + `ConfirmReservationAction`.

À l'issue : le revenu par rate plan / segment est calculable ; les rapports BI ont des données réelles.

## Tâches

### B2.1 — `CreateReservationAction` persiste le prix (1 h)

**Fichier** : `hotel-erp-api/app/Domain/Reservation/Actions/CreateReservationAction.php:40-129`

Modifier pour :
1. Appeler `QuoteReservationAction` (passer `$input`) → obtenir `QuoteResult` (total, tax, nightly_rates[]).
2. Persister les `nightly_rate` + `line_total` + `tax_amount` + `total_amount` dans `ReservationLine` et `Reservation`.
3. Si la quote échoue (rate introuvable, etc.), lever `ReservationUnavailableException`.

```php
public function execute(CreateReservationInput $input): Reservation
{
    return $this->transaction(function () use ($input): Reservation {
        // ... idempotency check ...

        $quote = $this->quoteAction->execute(
            QuoteRequestInput::fromReservation($input)
        );

        if (!$quote->isAvailable) {
            throw new ReservationUnavailableException(...);
        }

        $reservation = Reservation::create([
            // ... existing fields ...
            'total_amount' => $quote->totalCents,
            'tax_amount' => $quote->taxCents,
        ]);

        foreach ($quote->nightlyLines as $nightlyLine) {
            ReservationLine::create([
                // ... existing fields ...
                'nightly_rate' => $nightlyLine->rateCents,
                'line_total' => $nightlyLine->totalCents,
            ]);
        }

        // ... event dispatch ...
    });
}
```

### B2.2 — `ExtendStayAction` recalcule le prix (1 h)

**Fichier** : `hotel-erp-api/app/Domain/Reservation/Actions/ExtendStayAction.php:26-78`

Appeler `CalculateRateAction` pour les nuits ajoutées. Mettre à jour `Reservation.total_amount`, `ReservationLine.line_total`, `ReservationLine.nightly_rate`. Émettre `StayExtended` avec le delta de prix.

### B2.3 — `ConfirmReservationAction` revalide le prix (0.5 h)

**Fichier** : `hotel-erp-api/app/Domain/Reservation/Actions/ConfirmReservationAction.php:20-48`

Avant de transitionner à CONFIRMED, re-coter la réservation. Si le prix a changé de plus de X % (configurable dans `RatePlan.price_drift_tolerance_pct`), lever `ReservationPriceDriftException` (nouvelle exception) et ne pas confirmer.

### B2.4 — Tests Pest pricing scenarios (1 h)

**Fichier** : `hotel-erp-api/tests/Feature/Api/V1/Reservation/ReservationPricingTest.php`

Couvrir :
- BAR (Best Available Rate) sur 3 nuits
- Promo code appliqué
- Yield rule active
- Extra adult (supplément)
- Child (tarif réduit)
- Long stay discount
- Late check-out (early/late policy)

Pour chaque scénario : assert que `reservation.total_amount` est correct au centime près.

### B2.5 — Documentation pricing (0.5 h)

Mettre à jour `docs/modules/09-reservations.md` (à créer depuis 0) avec :
- Diagramme du flux quote → create → confirm → guarantee → check-in → folio → invoice
- Tous les scénarios de pricing couverts
- Edge cases (rate drift, promo expiré, yield rule désactivée)

## Quality gates

```bash
cd hotel-erp-api
docker compose -f ../docker-compose.api.yml up -d
docker exec hotel-erp-api php artisan migrate:fresh --seed
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=2G
php artisan test --parallel --coverage --min=80
```

## Commits

```
fix(reservation): CreateReservationAction now persists QuoteResult pricing

Refs: docs/sprints/006-sprint-b2-pricing-persistence.md
Refs: HOTFIX-CHECKLIST.md#c2
```

```
fix(reservation): ExtendStayAction recalculates pricing for added nights

Refs: docs/sprints/006-sprint-b2-pricing-persistence.md
```

```
feat(reservation): ConfirmReservationAction revalidates price (drift protection)

Refs: docs/sprints/006-sprint-b2-pricing-persistence.md
```

```
test(reservation): add pricing scenarios test (BAR, promo, yield, extra, child)

Refs: docs/sprints/006-sprint-b2-pricing-persistence.md
```

```
docs(reservation): document pricing flow in 09-reservations.md

Refs: docs/sprints/006-sprint-b2-pricing-persistence.md
```

## Critère d'acceptation

- ✅ `CreateReservationAction` persiste `total_amount` et `tax_amount` réels (pas 0)
- ✅ `ExtendStayAction` recalcule le prix des nuits ajoutées
- ✅ `ConfirmReservationAction` revalide (drift protection)
- ✅ Tests Pest pour 6+ scénarios de pricing
- ✅ Module doc `09-reservations.md` créé
- ✅ 0 régression
- ✅ HOTFIX-CHECKLIST#c2 marqué ✅