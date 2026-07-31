# Sprint C6 — M27 Réputation + M28 Réclamations + M40 BI

> **Phase** : C (Modules manquants)
> **Effort** : 15 jours-homme
> **Module CDC** : M27 (Réputation) + M28 (Réclamations) + M40 (BI & reporting)
> **Dépendances** : B ✅, C4 ✅
> **Status** : ⬜ Pending

## Objectif

Construire 3 modules complémentaires :
- **M27 Réputation** : collecteur d'avis post-séjour (NPS, reviews Booking/Google/TripAdvisor agrégés).
- **M28 Réclamations** : gestion des plaintes client avec workflow et résolution.
- **M40 BI** : KPI dashboard, rapports prédéfinis, exploration OLAP basique.

## Tâches

### C6.1 — M27 Réputation (4 h)

- Table `reviews` (id, guest_id, reservation_id, source [INTERNAL/BOOKING/GOOGLE/TRIPADVISOR], score, comment, language, posted_at, responded_at, response_text).
- Collecteur automatique : après check-out (J+3), envoyer email NPS. Après J+7, si NPS ≤ 6, déclencher alert manager.
- Agrégation : score moyen par source, evolution 12 derniers mois.
- UI : dashboard réputation + liste reviews + réponse manager.

### C6.2 — M28 Réclamations (4 h)

- Table `complaints` (id, guest_id, reservation_id, category, severity, description, status [OPEN/INVESTIGATING/RESOLVED/CLOSED], assigned_to_user_id, resolved_at, resolution_notes).
- Workflow : OPEN → INVESTIGATING → RESOLVED → CLOSED.
- SLA par sévérité (LOW: 7j, MEDIUM: 3j, HIGH: 24h, CRITICAL: 4h).
- UI : dashboard plaintes + détail + assignation.

### C6.3 — M40 BI — KPI Dashboard (4 h)

Table `kpi_snapshots` (id, establishment_id, date, occupancy_rate, adr, revpar, total_revenue, total_reservations, ...) pour historisation.

Calcul quotidien (cron) :
- Taux d'occupation = (rooms_sold / rooms_available) * 100
- ADR = revenue / rooms_sold
- RevPAR = revenue / rooms_available

Endpoint `GET /bi/kpis?from=DATE&to=DATE&granularity=DAY|WEEK|MONTH`.

UI dashboard BI avec graphiques (Recharts).

### C6.4 — M40 BI — Rapports prédéfinis (3 h)

Rapports :
- Rapport d'occupation (par jour/semaine/mois)
- Rapport de revenu (par rate plan / segment / channel)
- Rapport de no-show
- Rapport de source de réservation (OTA vs direct)
- Rapport de performance housekeeping
- Rapport de ventes POS

Export CSV + PDF.

## Critère d'acceptation

- ✅ Reviews collectés auto post-séjour (NPS)
- ✅ Agrégation multi-sources (Booking/Google/TripAdvisor)
- ✅ Complaints avec workflow + SLA
- ✅ KPI calculés quotidiennement
- ✅ 6+ rapports BI exportables
- ✅ UI dashboard + listes
- ✅ 0 régression