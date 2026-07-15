# Module 41 — Notifications & Workflow

**Source spec**: Volume 1 §Module 41, Volume 3 §7.3
**Status**: 🟡 Schema designed (Phase 0)
**Bounded context**: `app/Domain/Notification/`
**Offline contract**: Online-only (notifications are sent from the server)

## Business purpose

Centralize outgoing communications: email, SMS, push, in-app. Listeners from any module emit a notification request; this module delivers it via the configured channel and logs the result.

## Data model (sketch)

| Table | Purpose |
|---|---|
| `notification_templates` | Template per channel + locale (references document_templates) |
| `notifications` | Append-only journal of every send attempt (status, channel, sent_at, error) |
| `notification_preferences` | Per-user opt-in / opt-out per channel and category |

## Architecture

A `NotificationDispatcher` service is called from any listener. It:
1. Resolves the template for the channel + locale.
2. Renders the content.
3. Sends via the channel provider (MailHog in dev, SES / Postmark / Twilio in prod).
4. Logs the result in `notifications`.
5. Honors the user's preferences (no marketing to opted-out users).

## Acceptance criteria (Phase 0)

- [x] Module 41 identified as a foundational module
- [ ] NotificationDispatcher service
- [ ] `notifications` log table
- [ ] MailHog configured in Docker Compose
- [ ] At least 3 templates: ReservationConfirmed, GuestCheckedIn, PaymentReceived

## Why it's foundational

Half the modules emit notifications. Building this last would mean re-touching every module that needed to send something.
