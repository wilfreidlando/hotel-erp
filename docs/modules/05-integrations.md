# Module 5 — Integrations & Ecosystem

**Source spec**: Volume 1 §Module 5, Volume 3 §7.3
**Status**: 🟡 Schema designed (Phase 0)
**Bounded context**: `app/Domain/Integration/`
**Offline contract**: Online-only

## Business purpose

Register and manage third-party integrations: payment gateways, connected locks, kiosks, telephony, OTAs, accounting exporters. Each integration is a typed connector with encrypted credentials and a test-connection endpoint.

## Data model (sketch)

| Table | Purpose |
|---|---|
| `integrations` | id, establishment_id, type, status, encrypted credentials, last_sync_at, last_error |

Integration types: `payment_stripe`, `payment_mobilemoney`, `lock_assaabloy`, `lock_salto`, `kiosk_checkin`, `pbx_3cx`, `ota_bookingcom`, `ota_expedia`, `accounting_sage`, ...

## Acceptance criteria (Phase 0)

- [x] Module 5 identified as a foundational module
- [ ] Integrations table with encrypted credentials
- [ ] Test-connection endpoint per integration type
- [ ] Webhook receiver for async partner events
- [ ] Failure events emit `IntegrationFailed`

## Why it's foundational

Some modules (30 Facturation for payment, 10 Distribution for OTAs) need integrations to function. The registry must exist before the consuming modules ship.
