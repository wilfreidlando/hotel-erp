# Sprint M2 — Fonctionnalités hôtelières

> **Statut** : 8/8 tickets livrés  
> **Date** : 01/08/2026  
> **Durée estimée** : 7-8 jours  
> **Branche** : `feat/frontend/integration-matrix-and-identity` (en cours)  
> **Trigger** : Audit statique (01/08/2026) + relecture DCD Volume 2 (Modules 6, 9, 14) confirmant que les politiques hôtelières étaient stockées mais jamais consommées par les actions.

---

## Objectif

Restaurer la conformité hôtelière du système : night audit, room charges automatiques, taxes de séjour, facturation au check-out, politiques early/late et no-show, notifications welcome/satisfaction survey.

**Critères d'acceptation globaux** :

- `php artisan night-audit:run --date=YYYY-MM-DD` poste la nuit pour toutes les réservations CHECKED_IN couvrant cette date (idempotent)
- Le check-in poste la 1ère nuit + la taxe de séjour automatiquement
- Le check-out calcule un supplément early/late si applicable
- Le check-out génère une facture `draft` consolidée
- Le no-show calcule et poste la pénalité sur le folio
- Le guest reçoit un welcome email/SMS au check-in
- Le guest reçoit un survey satisfaction au check-out

---

## Contexte

DCD Volume 2 — **Module 6** : "Politique d'early check-in / late check-out : horaires standards, conditions et suppléments de dépassement."
DCD Volume 2 — **Module 9** : "Politique d'annulation : délai d'annulation gratuite, pénalité (pourcentage, montant fixe ou nombre de nuits)."
DCD Volume 2 — **Module 14** : "Politique de no-show : délai avant requalification automatique, pénalité appliquée."
DCD Volume 2 — **Module 14** : "La taxe de séjour est calculée automatiquement selon le nombre de nuitées et le statut du client."
DCD Volume 2 — **Module 14** : "La facture finale est éditée avec le détail de toutes les consommations et taxes applicables."

Ces 5 exigences étaient **stockées** dans les modèles de Configuration (EarlyLatePolicy, NoShowPolicy, CancellationPolicy, Tax, DocumentSequence) mais **jamais consommées** par les actions.

---

## Tickets

### M2-T1 — Night audit (job quotidien)

**Fichiers** :
- `app/Domain/Reservation/Actions/PostNightlyRoomChargeAction.php`
- `app/Console/Commands/RunNightAudit.php`
- `app/Providers/AppServiceProvider.php` (schedule)

**Logique** :
- `PostNightlyRoomChargeAction::execute(ReservationLine $line, CarbonImmutable $night, string $actorUserId)` : idempotent sur (reservation_line_id, occurred_at)
- Walk tous les `CHECKED_IN` reservations couvrant la nuit, poste room charge + tourist tax par ligne
- Schedule : tous les jours à 02:00 (`->dailyAt('02:00')`)
- Idempotence : `SELECT WHERE folio_id, reservation_line_id, source, date(occurred_at)` avant insertion

**Acceptance** : `php artisan night-audit:run` poste les nuits pour toutes les réservations actives.

---

### M2-T2 — Room charge automatique au check-in

**Fichiers** :
- `app/Http/Controllers/Api/V1/Reservation/CheckInOutController.php`

**Logique** : dans `checkIn()`, après avoir posé le statut `CHECKED_IN`, appelle `PostNightlyRoomChargeAction::execute($line, today, $actorId)` pour poster la première nuit immédiatement.

**Acceptance** : un check-in réussi débouche sur un folio avec au moins une ROOM_CHARGE et une TAX (si configurée).

---

### M2-T3 — Taxe de séjour par nuit

**Fichiers** : inclus dans `PostNightlyRoomChargeAction` (M2-T1)

**Logique** :
- Résout dynamiquement la `Tax` active avec `type='tourist_tax'` et `applies_to IN ('room_rate', 'total')`
- Si présente, poste une charge distincte `source=TAX` avec le montant = `nightly_rate * tax_rate`
- Utilise `isEffectiveOn()` pour vérifier la fenêtre temporelle

**Acceptance** : un séjour avec tourist tax configurée produit 2 charges par nuit (ROOM_CHARGE + TAX).

---

### M2-T4 — Facturation automatique au check-out

**Fichiers** :
- `app/Domain/Billing/Actions/ConsolidateFolioIntoInvoiceAction.php`
- `app/Http/Controllers/Api/V1/Reservation/CheckInOutController.php`

**Logique** :
- Nouvelle Action `ConsolidateFolioIntoInvoiceAction::execute(Reservation $reservation)` : génère une Invoice en `draft` (scope STAY) qui couvre toutes les FolioCharge du folio
- Idempotent : si une Invoice existe déjà pour ce folio+scope, retourne celle-ci
- Câblé dans `checkOut()` après les events
- L'opérateur émet explicitement via `POST /billing/invoices/{id}/issue` (pas d'émission silencieuse — conformité légale FR)

**Acceptance** : un check-out réussi génère une Invoice `draft` récupérable via `GET /billing/invoices?folio_id=X`.

---

### M2-T5 — Early/Late check-in/out avec frais

**Fichiers** :
- `app/Domain/Configuration/Models/EarlyLatePolicy.php` (méthodes `computeEarlyCheckinFeeCents` / `computeLateCheckoutFeeCents`)
- `app/Http/Controllers/Api/V1/Reservation/CheckInOutController.php`

**Logique** :
- Modèle enrichi avec 2 méthodes métier : grace period + fee fixe OU % du nightly_rate
- `checkIn()` : après la 1ère nuit, lit `EarlyLatePolicy` actif, calcule et poste un `MANUAL` charge si early
- `checkOut()` : après clôture des folios, calcule et poste un `MANUAL` charge si late (en rouvrant/refermant le folio temporairement)

**Acceptance** : un check-in à 10h avec `early_checkin_grace_hours=2` produit un supplément de 1 nuit.

---

### M2-T6 — Pénalité no-show

**Fichiers** :
- `app/Domain/Reservation/Actions/MarkNoShowAction.php`

**Logique** :
- Constructeur injecte `OpenFolioAction` + `PostChargeAction`
- Nouvelle méthode privée `postNoShowPenalty(Reservation, $actorId)` :
  - Lit `NoShowPolicy` actif
  - Si `PENALTY_NONE` : pas de charge
  - Sinon, ouvre un folio si besoin (le no-show peut survenir avant check-in)
  - Calcule les cents selon `penalty_type` : `first_night`, `percent`, `fixed`
  - Poste la charge avec `source=MANUAL`, `source_reference='no-show:DATE'`

**Acceptance** : un no-show avec `penalty_type='first_night'` produit une charge d'1 nuit sur le folio.

---

### M2-T7 — Welcome email/SMS au check-in

**Fichiers** :
- `app/Listeners/Notifications/SendGuestWelcomeOnCheckIn.php`
- `app/Domain/Notification/Enums/NotificationType.php` (nouveau type)
- `app/Providers/DomainServiceProvider.php` (binding)

**Logique** :
- Listener sur `GuestCheckedIn` (queue async `ShouldQueue`)
- Dispatche via `NotificationDispatcher` avec template `CHECK_IN_COMPLETED`
- Recipients = email du guest + sms si connu (sinon skip silencieux)
- `payload.guest_name`, `reservation_reference`, `check_out_date`

**Acceptance** : un check-in d'un guest avec email déclenche une notification asynchrone.

---

### M2-T8 — Satisfaction survey au check-out

**Fichiers** :
- `app/Listeners/Notifications/NotifyOnCheckOutCompleted.php`
- `app/Domain/Notification/Enums/NotificationType.php` (nouveau type `CHECK_OUT_SURVEY_REQUEST`)
- `app/Providers/DomainServiceProvider.php` (binding)

**Logique** :
- Listener sur `CheckOutCompleted` (queue async)
- Construit `survey_url` = `APP_FRONTEND_URL/surveys/{reservation_id}`
- Dispatche vers email + sms du guest
- Skip silencieux si le guest n'a aucun moyen de contact

**Acceptance** : un check-out déclenche une notification satisfaction survey au guest.

---

## Effort total

| Ticket | Estimation | Réel |
|---|---|---|
| M2-T1 — Night audit | 2j | livré |
| M2-T2 — Room charge auto | 1j | livré (inclus dans T1) |
| M2-T3 — Taxe de séjour | 1j | livré (inclus dans T1) |
| M2-T4 — Facturation auto | 0.5j | livré |
| M2-T5 — Early/Late | 0.5j | livré |
| M2-T6 — Pénalité no-show | 0.5j | livré |
| M2-T7 — Welcome email | 0.5j | livré |
| M2-T8 — Satisfaction survey | 0.5j | livré |
| **Total** | **~6.5j** | livré |

---

## Livrables

- 6 commits dédiés (un par ticket principal)
- Nouveaux fichiers :
  - `app/Domain/Reservation/Actions/PostNightlyRoomChargeAction.php`
  - `app/Console/Commands/RunNightAudit.php`
  - `app/Domain/Billing/Actions/ConsolidateFolioIntoInvoiceAction.php`
  - `app/Listeners/Notifications/SendGuestWelcomeOnCheckIn.php`
  - `app/Listeners/Notifications/NotifyOnCheckOutCompleted.php`

---

## Conformité DCD post-M2

| Exigence DCD | Couverte |
|---|---|
| Module 6 — early/late check-in/out | ✅ Sprint M2-T5 |
| Module 9 — pénalité annulation (computePenalty existe, pas encore câblé) | ⚠️ Sprint M3 |
| Module 14 — pénalité no-show | ✅ Sprint M2-T6 |
| Module 14 — taxe de séjour automatique | ✅ Sprint M2-T3 |
| Module 14 — facture consolidée au check-out | ✅ Sprint M2-T4 |
| Module 14 — night audit | ✅ Sprint M2-T1 |
| Module 14 — welcome email | ✅ Sprint M2-T7 |
| Module 14 — satisfaction survey | ✅ Sprint M2-T8 |
| Module 14 — early/late | ✅ Sprint M2-T5 |
| Module 14 — main courante | ❌ (futur sprint) |
| Module 14 — room move (transfert mid-stay) | ⚠️ Endpoint existe, ne libère pas ancienne chambre (Sprint M3) |
| Module 6 — charte graphique pour booking engine | ❌ (sprint branding) |
| Module 6 — moteur d'exécution de workflow | ❌ (futur sprint) |

---

## Reste à faire (Sprint M3+)

- Câbler `CancelReservationAction` sur `CancellationPolicy` (computePenalty existe déjà)
- Câbler `TakeGuaranteeAction` sur `GuaranteePolicy` (modèles existent, pas câblés)
- Implémenter le moteur d'exécution de `WorkflowDefinition` (matching oui, mais pas d'instance persistante)
- Brancher les `EmailTemplate` / `SmsTemplate` / `DocumentTemplate` dans les listeners (actuellement API CRUD seule)
- Câbler `RatePeriod` + `PublicHoliday` + `RoleThreshold` dans le pricing engine
- Implémenter le channel manager (réception/webhook Booking, Expedia, etc.)