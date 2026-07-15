# Architecture Decision Record 0001 — Laravel 12 + Next.js 15 + PowerSync stack

- **Status**: Accepted
- **Date**: 2026-07-12
- **Deciders**: Tech Lead, with input from all 6 specialist reins

## Context

The Hotel ERP must be (1) multi-tenant by design, (2) offline-first on the operational modules (Reception, POS, Housekeeping, Maintenance, Caisse), (3) cloud-native, (4) API-first, (5) event-driven, (6) maintainable by a small team.

We need to choose the stack before writing any code. The choices commit us for years, so they need to be deliberate.

## Decision

We adopt the following locked stack (per the spec, Volume 3 §4):

- **Backend**: PHP 8.3 + Laravel 12.x + PostgreSQL 16 + Redis 7 + Laravel Horizon + Laravel Reverb
- **Frontend**: Next.js 15 (App Router) + TypeScript 5 + Tailwind CSS + shadcn/ui + TanStack Query
- **Offline sync**: PowerSync (SQLite ↔ Postgres logical replication, sync rules per establishment/terminal)
- **Object storage**: S3-compatible (MinIO dev, S3 or Scaleway prod)
- **Containerization**: Docker / Docker Compose
- **CI/CD**: GitHub Actions

We explicitly **do not** use: full event sourcing, Temporal, GraphQL, microservices, GDS integrations, public SDK, marketplace.

## Consequences

Positive:
- Laravel's first-party support for queues (Horizon), broadcasting (Reverb), scheduled jobs, and Sanctum covers 90% of our needs without third-party SaaS dependencies.
- PostgreSQL's Row-Level Security is the most mature, battle-tested way to enforce tenant isolation at the database layer.
- PowerSync gives us production-grade offline-first without building our own sync engine.
- Next.js App Router is the most productive React meta-framework, with PWA capabilities (manifest + service worker) for the offline terminal apps.

Negative:
- Two-repo setup (Laravel + Next.js) means two CI pipelines and two deploys. Acceptable for a 25-week project.
- PowerSync Cloud is a paid service for production; self-hosting is possible but adds operational overhead.

## Alternatives considered

- **NestJS instead of Laravel**: stronger TypeScript story on the backend, but Laravel's ecosystem (Horizon, Reverb, Sanctum, Pint) covers our needs more completely and faster.
- **Supabase instead of PowerSync**: built-in RLS and realtime, but no offline-first support comparable to PowerSync.
- **tRPC instead of REST**: nicer DX for the frontend, but locks the API to TypeScript clients and complicates the third-party integrator story.
- **Microservices from day 1**: rejected as premature. A modular monolith is the right call for the team size.

## Re-evaluation trigger

We will revisit this decision if (a) PowerSync's pricing model changes materially, (b) we need a real event-sourcing engine for complex workflows, or (c) the team grows past 8 engineers and the monolith becomes a coordination bottleneck.
