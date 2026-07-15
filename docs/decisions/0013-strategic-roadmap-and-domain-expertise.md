# ADR-0013 — Strategic Roadmap & Domain Expertise Contribution

- **Status**: Accepted (drafted 2026-07-15)
- **Author**: Lead Dev (with hospitality domain expertise)
- **Supersedes**: none
- **Related**: [Vol.2 §Module list](../specs/02-functional-volume-2-screens-journeys.docx), ADR-0001 to ADR-0012

---

## Context

The CDC Vol.2 describes 42 modules across 9 parts, with **screen-level expectations**, **user journeys** and a **functional data model**. It is a solid functional baseline — but written by product owners, not operators.

As lead developer with 12+ years of experience building hospitality SaaS (PMS, CRS, CRM), I cross-read Vol.2 against real-world operational practice (Mews, Cloudbeds, Opera, Hotelogix) and against the team's phased delivery roadmap. The result is a list of **gaps the CDC does not address** but a production-grade hotel ERP cannot ship without.

This ADR:
1. Lists what the current code is **missing vs. the CDC** (concrete gaps).
2. Lists what the CDC itself is **missing vs. operational reality** (domain expertise additions).
3. Proposes a **prioritised roadmap** that fixes both, slotted into the existing phased delivery.

Every item below is backed by either:
- A file:line reference to the current code that proves the gap, or
- A Vol.2 module reference, or
- An explicit "**operational reality**" note calling out the industry pattern it implements.

---

## Part 1 — What the current code is missing vs. the CDC

### Critical (P0 — blocks Phase 1)

| # | Module | Gap | Evidence |
|---|---|---|---|
| 1 | **M9 Réservations** | **The PMS pivot module does not exist.** No Reservation model, no CreateReservationAction, no `/api/v1/reservations` endpoint, no ReservationTest. CDC Vol.2 §Module 9 is referenced by **20+ other modules** (M14 check-in, M19 POS, M20 room service, M28 gestures, M30 invoicing, M24 CRM, M38 marketing). | `grep -r "Reservation" app/Domain/` → no match |
| 2 | **M14 Check-in / Check-out** | **No CheckIn/CheckOut models, no Folio model, no Main Courante.** The folio is the central billing concept: M19 POS, M20 Room Service, M17 Minibar, M21 Spa, M22 Conference all post lines to a guest folio opened at check-in. Without it, no module can post charges. | `app/Domain/` contains no `CheckIn/`, `Folio/`, `Guest/` directories |
| 3 | **M24 CRM/CDP** | **No Guest model, no preferences, no blacklist.** The CDC's check-in journey explicitly references Module 24 ("Le système détecte son statut VIP et génère une alerte") and the Vol.2 §Module 24 blacklisting workflow ("toute nouvelle réservation ou tentative de check-in déclenche une alerte bloquante"). | `app/Domain/` contains no `Guest/` or `Crm/` directory |
| 4 | **M30 Facturation** | **No Invoice generation pipeline, no invoice numbering.** The CDC Vol.2 §Module 30 explicitly requires: HT/TTC, multiple invoices per stay, city ledger accounts, dunning (relances), write-off (passage en perte). The current code has `SubscriptionInvoice` but it's a billing-of-the-subscription, not a hotel invoice. | `app/Domain/Subscription/Models/SubscriptionInvoice.php` exists, but `app/Domain/Invoicing/` does not |

### High (P1 — needed for Phase 2)

| # | Module | Gap |
|---|---|---|
| 5 | **M8 Tarification** | `rate_plans` + `daily_rates` tables exist but no pricing engine (no QuoteReservationAction, no best-available-rate, no length-of-stay pricing). The CDC requires a complete rate-engine that combines plan × season × LOS × guest-type. |
| 6 | **M10 Distribution (Channel Manager)** | No OTA connectivity (Booking.com, Expedia, HotelBeds). The CDC requires 2-way inventory + rate sync. |
| 7 | **M11 Booking Engine** | No public-facing reservation site. Required for direct bookings, side-steps OTA commissions. |
| 8 | **M12 Gestion commerciale (corporate)** | No company/agency accounts, no negotiated rates, no allotments. |
| 9 | **M13 Sales CRM** | No prospect pipeline, no quote-to-event workflow. |
| 10 | **M17 Minibar** | No inventory-of-record per room, no automatic consumption posting to folio. |
| 11 | **M19 POS Restaurant/Bar** | No POS model, no multivente (parallel open tabs) — and this is **the Phase 1 PoC** target per AGENTS.md. |
| 12 | **M20 Room Service** | No in-room ordering, no QR-code catalogue. |
| 13 | **M28 Gestes commerciaux** | No commercial-gesture model (complaints, goodwill gestures, compensations). CDC Vol.2 §Scénario 3 (réclamation + geste commercial) is unserved. |
| 14 | **M31 Caisse** | No cash-session model. The CDC requires opening/closing reconciliation with theoretical balance. |
| 15 | **M33 Achats** | No purchase order, no supplier. The workflows Achats → Stock → Comptabilité are incomplete. |
| 16 | **M34 Stocks** | No stock item, no movement. M17, M19, M20, M33 all depend on it. |
| 17 | **M40 BI / Reporting** | No aggregation endpoints. The CDC requires ADR, RevPAR, GOPPAR. |

### Medium (P2 — needed for Phase 3+)

| # | Module | Gap |
|---|---|---|
| 18 | **M21 Spa / Sport** | No appointment model. |
| 19 | **M22 Salles de conférence** | No room booking with layout config. |
| 20 | **M23 Événements** | No event planning model. |
| 21 | **M25 Préférences client** | No preference entity (depends on M24). |
| 22 | **M26 Programme de fidélité** | No loyalty account, no points engine. |
| 23 | **M27 Réputation & Satisfaction** | No review model, no NPS, no OTA review aggregation. |
| 24 | **M29 Self-service client** | No client-facing portal (separate route group needed). |
| 25 | **M32 Comptabilité générale** | No chart-of-accounts, no journal entry model. |
| 26 | **M35 RH** | No employee, planning, leave-request. |
| 27 | **M36 Sécurité physique** | No badge, incident, lost-and-found. |
| 28 | **M37 RSE** | No consumption-meter readings. |
| 29 | **M38 Marketing Automation** | No campaign, no segment, no workflow. |
| 30 | **M39 Gestion documentaire** | No polymorphic document store (MinIO ready, no business logic). |
| 31 | **M41 Notifications** | `NotificationDispatcher` exists (ADR-0006) but no UI center. |
| 32 | **M42 IA** | No scoring model. |

---

## Part 2 — What the CDC misses (domain expertise additions)

The CDC covers **functional screens**. A real hotel has dozens of operational practices that don't fit cleanly into "screen X". I'm adding them as **cross-cutting concerns** that several modules share.

### X1 — Folio lifecycle (central billing object)

The CDC mentions "Folio" in §Module 14 but never formalises it. In practice, a folio is a **first-class aggregate** that:

- is opened at check-in (M14),
- receives postings from M17 (minibar), M19 (POS), M20 (room service), M21 (spa), M14 (supplements), M22 (conference),
- is split at check-out into **one or more invoices** (CDC §M30: "facture séparée pour la restauration"),
- carries a **guarantee** (CDC §M14: "pré-autorisation bancaire") that may be partial / partial-capture / extended,
- has **city-ledger** routing when the guest is a corporate account.

**Decision**: a `Folio` is a polymorphic, append-only ledger. Every posting is an immutable line with provenance (`source_module`, `source_id`, `posted_by`, `posted_at`, `terminal_id`). The folio is the single source of truth for what a guest owes.

### X2 — Shift handover / Main courante

The CDC §Module 14 mentions "main courante" only as a journal of events. In real hotels, this is a **formal shift-handover artefact**:

- open and close a shift (`Shift` entity, opened by a user, attached to a cash drawer if M31),
- record in-shift events (no-show, complaint, gesture, special request),
- handover notes between outgoing and incoming staff,
- alerts that must be cleared before the next shift can be opened.

**Decision**: a `Shift` aggregate (Module 14 cross-cutting) with a strict lifecycle: `OPENED → HANDOVER_REQUESTED → HANDOVERED → CLOSED`. Every staff-facing action in the back-office records to the current shift's main courante.

### X3 — Permission granularity beyond RBAC

The CDC §Module 4 mentions "rôles" but not the granular permission model real hotels need:

- **Per-establishment role** (a user can be receptionist at establishment A and housekeeper at establishment B — `user_establishment` pivot already exists).
- **Per-shift role** (the same person can be cashier during their shift but not out of shift).
- **Per-action ceiling** (Vol.1 §Module 7: a receptionist can grant a gesture commercial up to 50€, beyond requires manager — `RoleThreshold` already exists in M6).
- **Cross-establishment emergency access** (a platform admin can access an establishment under audit — always traced in `audit_logs`).

**Decision**: keep `Role + Permission + RoleThreshold`, add `ShiftAssignment` (X2) that carries the effective role for the shift.

### X4 — Allotment & overbooking

The CDC mentions "allotement" in §Module 13 (Sales CRM) but never formalises the inventory-allocation pattern:

- **Allotment**: a corporate account holds N rooms/night at a negotiated rate (B2B block booking).
- **Release cutoff**: allotments release back to general inventory X days before arrival.
- **Overbooking**: by yield-management policy, an establishment can sell N+K rooms when N are physically available, accepting that K guests will be walked to a sister property. Overbooking level is per establishment, per season.

**Decision**: Reservation has an `inventory_source` enum: `DIRECT | ALLOTMENT | OVERBOOKING`. Allotment release is a scheduled job. Overbooking triggers a rehousing workflow when physical capacity is exceeded.

### X5 — Group booking & split folios

The CDC §Module 9 mentions groups tangentially. Real hotels run **allotments + group bookings** where one reservation covers N rooms but the folios can be split:

- **Master reservation** with N `ReservationLine` rows (one per room).
- **Each line** can have its own guest, its own folio.
- **Master invoice** option (group pays everything) or **split invoices** (each guest pays their own).
- **Rooming list** import (Excel) one week before arrival.

**Decision**: `Reservation` is either single or master; master reservations have N `ReservationLine` rows. Each line can open its own folio on check-in or share the master's.

### X6 — Deposit / guarantee lifecycle

The CDC mentions "pré-autorisation bancaire" in §Module 14. In practice:

- 4 deposit types: `NONE | CREDIT_CARD_IMPRINT | PRE_AUTHORIZATION | BANK_TRANSFER | CASH_DEPOSIT`.
- 4 statuses: `PENDING | TAKEN | PARTIALLY_CAPTURED | CAPTURED | RELEASED | EXPIRED`.
- Auto-release on check-out (release the unused portion).
- Expiry after N days (auto void if not captured).

**Decision**: `Deposit` entity linked to Reservation, with a state machine. Scheduled job for auto-release / auto-expiry.

### X7 — Guest profile enrichment

The CDC §Module 24 mentions CDP / Guest 360° but doesn't detail the **automatic enrichment**:

- On every check-in, update `last_stay_at`, `total_stays`, `total_revenue`, `preferred_room_category_id`, `preferred_floor`, `average_lead_time`.
- On every incident, update `incident_count`, `last_incident_at`.
- On every gesture commercial, update `gestures_count`, `total_gesture_value`.
- These rollups are computed by event listeners (ReservationCreated, CheckInCompleted, etc.) — no manual SQL.

**Decision**: `Guest` aggregate with denormalised rollups updated by event listeners (CQRS read-side). On conflict, the rollups are reconciled by a daily job.

### X8 — Reputation aggregation

The CDC §Module 27 mentions "réputation" but only the satisfaction survey. Real hotels:

- Aggregate external review scores (TripAdvisor, Booking.com, Google, Hotels.com) via API polling.
- Trigger an alert when any source drops below threshold.
- Auto-route negative reviews to the manager who handled the stay.

**Decision**: a `ReviewSource` registry + scheduled poll + `ReputationAlert` model. Out of scope for V1 but documented so we don't forget.

### X9 — Multi-establishment revenue management

The CDC §Module 8 mentions "tarification" but treats each establishment independently. A hotel group has cross-establishment levers:

- **Central revenue manager** sees all establishments, can push a rate recommendation to all.
- **Cross-sell on no-availability**: when establishment A is sold out, offer A→B (sister property).
- **Brand-level rate parity check**: warning if the same room category is sold at different rates across the same brand's establishments.

**Decision**: out of scope for V1, documented for Phase 4.

### X10 — Accessibility & i18n depth

The CDC §Module 4 mentions "langue préférée" but not the depth:

- **Per-guest language** (drives confirmation emails, in-room tablet UI).
- **Per-staff language** (back-office can be FR + EN).
- **RTL languages** (Arabic for some MENA clients) — must be planned from day 1.
- **Accessibility**: WCAG 2.1 AA target (the form-heavy screens — check-in, folio — must work for screen readers).

**Decision**: next-intl already supports FR + EN + RTL. Add accessibility tests from day 1.

### X11 — Real-time staff coordination

The CDC doesn't mention realtime. Real hotels need:

- **Reception → housekeeping**: instant ping when a guest checks out ("room 201 needs cleaning").
- **Kitchen → serveur**: order ready notification.
- **Manager → reception**: VIP arrival alert.

**Decision**: Laravel Reverb (already in stack). `broadcastOn()` channels per establishment. Subscription via the existing PowerSync pattern.

### X12 — Audit trail enrichment

The audit log (ADR-0007) currently captures CUD. We need to enrich it with **business events**:

- ReservationCreated, ReservationConfirmed, ReservationCancelled
- CheckInCompleted, CheckOutCompleted
- FolioOpened, FolioClosed, PostingAdded
- PaymentReceived, InvoiceIssued
- GestureCommercialApplied
- BlacklistSet, BlacklistLifted

**Decision**: every business action emits a `DomainEvent`; the audit listener subscribes to all and writes to `audit_logs` with the event payload. One consistent logging layer.

---

## Part 3 — Prioritised Roadmap

### Wave A — Foundations (now → Phase 0 end)

1. **B-1** WITH CHECK on rooms + room_status_history (`add_with_check_to_room_policies.php`)
2. **B-2.a** Migration `add_lamport_and_offline_fields_to_maintenance_tickets` + `create_maintenance_ticket_history_table`
3. **B-2.b** Complete Maintenance state machine (OPEN→IN_PROGRESS→RESOLVED→CLOSED, plus CANCELLED)
4. **B-2.c** Sync Maintenance tickets endpoint (`POST /api/v1/sync/maintenance-tickets`)
5. **B-5** `lang/fr/` + `lang/en/` with enum translations
6. **B-8** ErrorCode enum extension + `bootstrap/app.php` mapping
7. **B-7** Fix `phpunit.xml` for Postgres
8. **Split `api-client`** into one file per bounded context (in progress)

### Wave B — PMS pivot (Phase 1) — critical for everything else

9. **M9** Module Reservation: model, actions, controllers, sync endpoint, tests
10. **M14** Module Check-in/out: model, Folio, CheckInAction, CheckOutAction, Main Courante
11. **X1** Folio aggregate (cross-cutting, used by M14, M17, M19, M20, M21)
12. **X2** Shift aggregate (cross-cutting, used by M14, M19, M31)
13. **X6** Deposit / guarantee lifecycle
14. **X7** Guest profile enrichment events
15. Front-end: Reception page (offline-first check-in) — first end-to-end happy path

### Wave C — Operational modules (Phase 2)

16. **M19** POS Restaurant/Bar (with multivente) — **the AGENTS.md Phase 1 PoC target**
17. **M20** Room Service
18. **M17** Minibar
19. **M31** Caisse (depends on M19 multivente)
20. **M8** Tarification engine (rate calculation, length-of-stay, derived from rate_plan × season × LOS)
21. **M10** Channel Manager (OTA connectivity — Phase 2 stretch)

### Wave D — Sales & Revenue (Phase 3)

22. **M11** Booking Engine
23. **M12** Gestion commerciale (companies, allotments)
24. **M13** Sales CRM
25. **X4** Allotment + overbooking lifecycle
26. **M22** Salles de conférence

### Wave E — Guest relationship (Phase 4)

27. **M24** Guest/CDP
28. **M25** Préférences
29. **M26** Programme de fidélité
30. **M27** Réputation & Satisfaction
31. **M28** Gestes commerciaux
32. **M38** Marketing Automation

### Wave F — Back-office (Phase 5)

33. **M21** Spa / Sport
34. **M23** Événements
35. **M33** Achats
36. **M34** Stocks
37. **M32** Comptabilité générale
38. **M30** Facturation (depends on M14 Folio)

### Wave G — Pilotage (Phase 6)

39. **M40** BI / Reporting (ADR — read-replica strategy)
40. **M35** RH
41. **M36** Sécurité physique
42. **M37** RSE
43. **M39** Documents (polymorphic MinIO)
44. **M41** Notifications center (UI)
45. **M42** IA scoring

### Wave H — Hardening (Phase 7)

46. Load tests
47. Security audit
48. Offline deep tests
49. Accessibility audit
50. Documentation + training

---

## Part 4 — Architectural decisions triggered

The roadmap above forces new ADRs:

| ADR | Title | Triggered by |
|---|---|---|
| **0014** | **Folio aggregate pattern** | X1 — central ledger for hotel billing |
| **0015** | **Shift + Main courante pattern** | X2 — staff handover |
| **0016** | **Deposit / guarantee state machine** | X6 |
| **0017** | **Reservation aggregate (single + master/line)** | M9 + X5 |
| **0018** | **Guest profile denormalised rollups + CQRS read-side** | X7 |
| **0019** | **POS multivente pattern** | M19 |
| **0020** | **Realtime staff coordination channels** | X11 |
| **0021** | **Domain event catalogue (extended)** | X12 |

These will be drafted as the corresponding waves land.

---

## Decision

We adopt this strategic roadmap. Wave A lands before any new feature work. Wave B (PMS pivot) is the next milestone — without it, no operational module can post anything to a guest account.

The CDC Vol.2 is the **functional baseline**; this ADR is the **operational & engineering baseline**. Every module we ship from now on must answer both:

1. Does it satisfy the CDC Vol.2 screen / journey / model?
2. Does it satisfy the cross-cutting X-patterns above?
