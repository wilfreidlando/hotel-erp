# ADR-0062 — Settlement Service unique : POS, Room Service, Minibar, Caisse partagent le même chemin d'encaissement

- **Statut** : Accepté
- **Date** : 2026-08-25
- **Décideurs** : Lead dev backend / Lead dev frontend / Porteur produit
- **Contexte** : l'audit POS + Room Service du 25 août 2026 a identifié
  **deux trous financiers silencieux critiques** :

  1. **POS ROOM_CHARGE ne balance pas le folio**. `SettlePosSaleAction`
     appelle `RecordPaymentAction(folio_id)` mais **jamais**
     `PostPaymentAction` — donc `folios.balance_cents` reste à zéro après
     une vente imputée sur la chambre d'un résident. Le check-out
     (`CloseFolioAction`) lève `FolioNotBalancedException` ou la vente est
     perdue. Compare avec `FolioController::recordPayment` qui appelle
     les deux actions — ce pattern n'est **pas réutilisé** par le POS.

  2. **Room Service et Minibar n'écrivent jamais dans le folio**. Les
     events `RoomServiceOrderCreated` et `MinibarConsumptionDeclared`
     sont émis mais aucun listener n'existe ; le commentaire du code
     dit « handled by a separate dispatcher listener » — listener jamais
     écrit. Sept modules (M17/M18/M19/M20/M21/M22/M23) sont censés
     écrire dans le folio, **zéro** ne le fait en pratique aujourd'hui
     hors `FolioController::recordPayment` direct.

  En parallèle, l'audit a relevé que **trois chemins d'encaissement
  indépendants** existaient — POS settle (qui produit un `Payment`),
  Room Service (qui ne produit rien), Minibar (qui ne produit rien),
  Caisse (qui calcule son solde théorique par requête sur `Payment`)
  — et que chacun répliquait sa propre logique de validation devise,
  arrondi, et taxe.

  Trois options évaluées :
  1. Fix en place dans `SettlePosSaleAction` uniquement (rapide, ne
     règle pas Room Service ni Minibar).
  2. Dupliquer la logique dans 3 actions (`SettleRoomServiceOrderAction`,
     `SettleMinibarConsumptionAction`) avec copies du pattern folio.
  3. **Extraire un `SettlementService` unique** partagé par tous les
     chemins — option retenue par décision utilisateur le 25 août 2026.

## Décision

### 1. Nouveau domaine `App\Domain\Settlement`

```
app/Domain/Settlement/
├── Actions/
│   ├── SettlePosSaleAction.php          (déplacé depuis Domain\Pos)
│   ├── SettleRoomServiceOrderAction.php (nouveau)
│   ├── SettleMinibarConsumptionAction.php (nouveau)
│   └── BackfillCurrencyAction.php       (artisan settlements:backfill-currency)
├── Services/
│   ├── SettlementService.php            (orchestrateur unique)
│   └── PaymentMethodRule.php            (validation M6 — table source de vérité)
├── Events/
│   ├── PosSaleSettled.php               (déplacé)
│   ├── RoomServiceOrderSettled.php      (nouveau)
│   └── MinibarConsumptionSettled.php    (nouveau)
├── ValueObjects/
│   ├── PaymentLine.php
│   └── SettlementContext.php
└── Exceptions/
    └── UnresolvedSettlementTargetException.php
```

### 2. `SettlementService::settle()` — un seul chemin

```php
final class SettlementService
{
    public function settle(SettlementContext $ctx, PaymentLine $payment): Payment
    {
        // 1. Validation du contexte
        $this->assertFolioOpenIfRoomCharge($ctx);          // résidence + garantie active
        $this->assertCashSessionOpenIfCash($ctx);          // M31
        $this->assertCurrencyMatchesEstablishment($ctx);   // M6 — pas d'incohérence

        // 2. Validation du moyen de paiement (M6)
        $this->paymentMethodRule->assertActive(
            $ctx->establishmentId,
            $payment->method,
        ); // table payment_methods.is_active=true, pas d'enum hardcodé

        // 3. Arrondi monétaire (D-032, M6-C2)
        [$rounded, $adjustment] = $this->currency->roundTotal($payment->amount);
        $payment = $payment->withAmount($rounded);
        // → ligne d'arrondi explicite émise dans l'agrégat du Sale/Order/Consumption

        // 4. Snapshot de la devise sur la ligne (M6-M1)
        $lineCurrency = $this->currency->resolveFor($ctx->establishmentId, $ctx->currency);

        // 5. Écriture
        $payment = $this->recordPaymentAction->execute(
            sourceType: $ctx->sourceType,           // POS_SALE / ROOM_SERVICE / MINIBAR
            sourceId: $ctx->sourceId,
            method: $payment->method,
            amount: $payment->amount,
            currency: $lineCurrency->code,
            idempotencyKey: $payment->idempotencyKey,
        );

        // 6. Si ROOM_CHARGE → appliquer au folio
        if ($ctx->channel === SettlementChannel::ROOM_CHARGE) {
            $this->postPaymentAction->execute(
                folioId: $ctx->folioId,
                paymentId: $payment->id,
            ); // met à jour folios.balance_cents
        }

        // 7. Émettre l'event settled pour décrément stock + audit + listeners
        $this->emit($ctx->buildSettledEvent($payment));

        return $payment;
    }
}
```

### 3. `PaymentMethodRule` — la table M6 est la source de vérité

```php
final class PaymentMethodRule
{
    public function assertActive(string $establishmentId, string $code): void
    {
        $exists = PaymentMethod::query()
            ->where('establishment_id', $establishmentId)
            ->where('code', $code)            // snake_case M6
            ->where('is_active', true)
            ->exists();
        if (! $exists) {
            throw new InactivePaymentMethodException(
                "Payment method {$code} is not configured or inactive for establishment {$establishmentId}."
            );
        }
    }
}
```

**Conséquences** :
- L'enum `in:CASH,CARD,BANK_TRANSFER,...` **est retirée** des trois
  FormRequest POS / Folio / Billing — la validation devient une
  `PaymentMethodRule` qui lit `payment_methods.code` (snake_case).
- `CITY_LEDGER`, `ONLINE_GATEWAY`, `mobile_money`, `corporate` ne sont
  plus niés par l'API : ils dépendent entièrement de la configuration
  M6 du tenant. Un établissement qui n'a pas activé Mobile Money
  ne peut pas l'utiliser.

### 4. Listener générique `PostServiceOrderToFolioListener`

Couvre les trois events : `PosSaleTransferredToFolio`,
`RoomServiceOrderCreated`, `MinibarConsumptionDeclared`. Pour chaque
ligne de la source, appelle `PostChargeAction` avec :
- `source_refs.{source_type, source_id, source_line_id}` (clé composite
  d'idempotence),
- `tax_id`/`tax_rate` snapshotés via `TaxResolver::snapshotFor()`,
- `currency` résolue via `Currency::resolveFor()`.

Enregistré dans `DomainServiceProvider::boot()` après le déplacement
des actions.

### 5. Snapshot de devise sur les lignes (M6-M1)

Ajout d'une colonne `currency` (varchar(3)) sur :
- `pos_sale_lines`,
- `service_order_lines`,
- `minibar_consumption_lines`,
- `cash_sessions`,
- `folio_charges` (cohérence historique des charges déjà postées).

Backfill via `php artisan settlements:backfill-currency` :
- Source = agrégat parent (`sale.currency`, `order.currency`, etc.).
- Idempotent (re-running produit le même état).
- Pas de destruction possible — toute devise historique est conservée.

### 6. `SettlePosSaleAction` migré

`App\Domain\Pos\Actions\SettlePosSaleAction` est déplacé vers
`App\Domain\Settlement\Actions\SettlePosSaleAction`. Le contrôleur
POS (`PosController::settle`) continue d'appeler
`SettlePosSaleAction::execute()` — la signature publique est
préservée, **le comportement financier change** :
- ROOM_CHARGE met désormais à jour `folios.balance_cents`.
- DIRECT/WALK_IN produit un `Payment::kind = STANDALONE_CASH`.
- La devise est résolue via `Currency::resolveFor()`, plus de fallback
  `EUR` codé en dur.

### 7. Réexport depuis l'ancien chemin

Pour ne pas casser les imports existants dans les tests et ailleurs,
un réexport `App\Domain\Pos\Actions\SettlePosSaleAction extends
App\Domain\Settlement\Actions\SettlePosSaleAction` est conservé
temporairement (un semestre), avec un `@deprecated` dans le docblock.

## Conséquences

- ✅ Plus aucun chemin n'écrit `folios.balance_cents` en dehors de
  `PostPaymentAction` — vérifié par `SettlementArchitectureTest`
  (interdit à la compilation).
- ✅ POS, Room Service et Minibar partagent la même logique
  d'encaissement, la même validation devise, le même arrondi, le même
  respect des méthodes M6.
- ✅ Room Service et Minibar **génèrent enfin** des `FolioCharge` via
  le listener générique.
- ✅ La table `payment_methods` devient la source de vérité — désactiver
  une méthode côté M6 empêche immédiatement son usage.
- ✅ Le rendu de monnaie respecte l'arrondi D-032 (multiple de 25 en XAF).
- ⚠ Trois actions déplacées — l'ancien chemin `App\Domain\Pos\Actions`
  reste en réexport temporaire, à retirer dans une vague ultérieure.
- ⚠ Migration `currency` sur 5 tables — backfill idempotent requis
  avant déploiement pour ne pas casser les vues existantes.

## Liens

- ADR-0029 (stock-coupling POS/Minibar/Maintenance)
- ADR-0050 (contrat remontée hors-ligne)
- ADR-0061 (`allow_negative` par type de mouvement)
- ADR-0049 (idempotence service)
- [D-079](D-079), [D-080](D-080), [D-081](D-081) — journal des décisions
- M19-POS, M20-Room Service, M17-Minibar, M31-Caisse fiches modules
- M6-Configuration, M8-Tarification fiches modules
