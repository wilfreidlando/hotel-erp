# Module 4 — Administration & Security

**Source spec**: Volume 1 §Module 4, Volume 3 §7.3, §12
**Status**: 🟡 In progress (Phase 0)
**Bounded context**: `app/Domain/Identity/`
**Offline contract**: Online-only

## Business purpose

Authenticate users and terminals, authorize access per role, audit every sensitive action, comply with RGPD. This is the security backbone — every other module is gated by it.

## Data model

| Table | Purpose |
|---|---|
| `users` | Auth identity (Sanctum) |
| `personal_access_tokens` | Sanctum tokens (Sanctum default) |
| `roles` | Per-establishment role (receptionniste, gouvernante, comptable, ...) |
| `permissions` | Fine-grained permissions (rooms.update_status, payments.refund, ...) |
| `role_permission` | Pivot |
| `audit_logs` | Append-only journal of every sensitive action |

## Authentication

- **Back-office users**: email + password (+ optional MFA), short-lived Sanctum token.
- **Offline terminals**: long-lived Sanctum token, bound to a `terminal` row. Revocation invalidates both.

## Authorization

Roles are per-establishment. A user has one role per establishment they belong to (`user_establishment.role`). Permissions are checked via Laravel Policies per model.

## API endpoints

| Method | Path | Description |
|---|---|---|
| POST | `/api/v1/auth/login` | Email + password (optional MFA) |
| POST | `/api/v1/auth/logout` | Invalidate current token |
| GET | `/api/v1/auth/me` | Current user with establishments |
| GET | `/api/v1/audit-logs` | Audit log query (super admin / DPO) |

## Acceptance criteria (Phase 0)

- [x] `users` table extended with `mfa_enabled`, `last_login_at`, `last_login_ip`, soft delete
- [x] `audit_logs` table, append-only, indexed on `establishment_id + created_at`
- [x] `AuditTrailObserver` writes on create/update/delete of audited models
- [x] Sanctum tokens, expires_at for user tokens
- [x] `ScopeToCurrentEstablishment` middleware sets the tenant from user/terminal
- [x] `EnsureTerminalActive` middleware refuses revoked terminals
- [x] `EnsureEstablishmentActive` middleware refuses suspended subscriptions

## Future work (Phase 1+)

- MFA TOTP enforcement for sensitive roles (comptabilité, direction)
- WebAuthn / passkeys
- RGPD right-to-be-forgotten job (anonymize actor, keep aggregates)
- RGPD right-to-access export job
- Session timeout per role
