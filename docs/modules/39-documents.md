# Module 39 — Document Management

**Source spec**: Volume 1 §Module 39, Volume 3 §7.3
**Status**: 🟡 Schema designed (Phase 0)
**Bounded context**: `app/Domain/Document/`
**Offline contract**: Online-only

## Business purpose

Polymorphic storage for any document attached to any entity: police forms (Module 14), invoices (Module 30), contracts (Module 13), templates (Module 6), guest IDs (Module 24). Encrypted at rest, retention-controlled, RGPD-aware.

## Data model (sketch)

| Table | Purpose |
|---|---|
| `documents` | Polymorphic: documentable_type, documentable_id, category, storage_path, retention_until, checksum, encrypted (boolean) |

## Storage backend

- Local dev: MinIO (S3-compatible) at `docker-compose.yml`
- Production: S3 or Scaleway, configured via `FILESYSTEM_DISK=s3`
- Bucket: `hotel-erp-documents`

## Acceptance criteria (Phase 0)

- [x] Module 39 identified as a foundational module
- [ ] Documents table (polymorphic)
- [ ] Upload endpoint with checksum verification
- [ ] MinIO bootstrap in Docker Compose
- [ ] Retention policy scheduler (deletes documents past `retention_until`)

## Why it's foundational

Module 14 (Check-in / police form) and Module 30 (Facturation / PDF) need to attach PDFs. Without Module 39, they'd each build their own storage — duplication and inconsistent retention.
