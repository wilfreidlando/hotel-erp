# Module 6 — Configuration & Advanced Settings

**Source spec**: Volume 1 §Module 6, Volume 3 §6.8
**Status**: 🟢 Schema designed (Phase 0)
**Bounded context**: `app/Domain/Configuration/`
**Offline contract**: Mostly online-only (sync to offline terminals where relevant)

## Business purpose

Drive workflows, taxes, document templates, and policies from data instead of code. Per-establishment customization without code changes.

## Data model (sketch)

| Table | Purpose | Notes |
|---|---|---|
| `policies` | Cancellation, guarantee, no-show, modification, overbooking, children, pets, deposit, hours | One object per type, JSONB rules, referenced by rates (Module 8) |
| `rate_periods` | Pricing seasons | start_date, end_date, label |
| `brand_themes` | UI theme per brand | logo_url, colors (JSONB) |
| `workflows` | Validation circuits | process + conditions + steps (JSONB) |
| `document_templates` | Invoice, contract, communication templates | type, locale, content (Blade / Markdown) |

## Acceptance criteria (Phase 0)

- [x] Module 6 identified as a foundational module in the build order
- [ ] Tables + models + Actions (deferred to Phase 0.7)

## Why it's foundational

Module 6 is consumed by almost every other module (8 Tarification, 9 Reservations, 30 Facturation, 38 Marketing, 11 Booking Engine, 33 Achats). Without it, every business rule would be hard-coded, and per-tenant customization would require deployments.
