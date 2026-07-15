# Module 7 — SaaS Subscriptions & Billing

**Source spec**: Volume 1 §Module 7, Volume 3 §7.3
**Status**: 🟡 Schema designed (Phase 0)
**Bounded context**: `app/Domain/Subscription/`
**Offline contract**: Online-only

## Business purpose

Manage SaaS subscriptions: plans, billing cycles, quotas (rooms, terminals, reservations/month), suspension on non-payment. The platform itself runs on a metered subscription model.

## Data model (sketch)

| Table | Purpose |
|---|---|
| `plans` | Subscription plans (Starter, Pro, Enterprise) with feature flags and quotas |
| `subscriptions` | Per-establishment subscription: plan, status, period, trial |
| `quota_usages` | Periodic snapshots: rooms used, terminals used, reservations this month |
| `saas_invoices` | Invoices for the SaaS service itself (not the hotel's invoices — those are Module 30) |

## Key behaviors

- `SubscriptionSuspended` event triggers the `EnsureEstablishmentActive` middleware to block the establishment from the API.
- Quota checks happen in middleware and per-action, not in the database (the API stays fast).

## Acceptance criteria (Phase 0)

- [x] Module 7 identified as a foundational module
- [ ] Plans, subscriptions, quota_usages tables
- [ ] Stripe / Mobile Money / bank transfer integration
- [ ] Quota enforcement middleware
- [ ] Suspension / reactivation flow

## Why it's foundational

An establishment without a valid subscription cannot use the platform. Subscription checks must be in middleware so the gate is universal — every endpoint is protected, not just the ones we remember to wrap.
