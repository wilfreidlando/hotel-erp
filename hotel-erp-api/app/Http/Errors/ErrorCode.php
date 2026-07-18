<?php

declare(strict_types=1);

namespace App\Http\Errors;

/**
 * Stable catalogue of API error codes (ADR-0005).
 *
 * Codes are stable across versions of the API. Adding a code = adding
 * one case here, never reusing a case value, never changing a value
 * once published. Front and third-party integrators switch on these.
 *
 * Naming convention:
 *   SCREAMING_SNAKE_CASE
 *   <DOMAIN>_<OUTCOME>
 *   where DOMAIN is the bounded context (RESERVATION, PAYMENT, etc.)
 *   or a cross-cutting concern (TENANT, IDEMPOTENCY, AUTH, ...).
 *
 * Doc blocks below intentionally list: HTTP status + typical cause.
 * They MUST match the catalogue in `docs/decisions/0005-api-response-format.md`.
 */
enum ErrorCode: string
{
    // --- Generic ---
    case VALIDATION_FAILED = 'VALIDATION_FAILED';
    case RESOURCE_NOT_FOUND = 'RESOURCE_NOT_FOUND';
    case RATE_LIMIT_EXCEEDED = 'RATE_LIMIT_EXCEEDED';
    case INTERNAL_ERROR = 'INTERNAL_ERROR';

    // --- Auth & multi-tenant ---
    case UNAUTHENTICATED = 'UNAUTHENTICATED';
    case FORBIDDEN = 'FORBIDDEN';
    case TENANT_FORBIDDEN = 'TENANT_FORBIDDEN';
    case SUBSCRIPTION_SUSPENDED = 'SUBSCRIPTION_SUSPENDED';

    // --- Self-service signup ---
    case SIGNUP_EMAIL_TAKEN = 'SIGNUP_EMAIL_TAKEN';
    case SIGNUP_PLAN_INVALID = 'SIGNUP_PLAN_INVALID';

    // --- Plan limits (chain onboarding) ---
    case PLAN_LIMIT_REACHED = 'PLAN_LIMIT_REACHED';

    // --- Vendor team management ---
    case VENDOR_STAFF_OPERATION_FAILED = 'VENDOR_STAFF_OPERATION_FAILED';

    // --- Customer support (Sprint 6B-3) ---
    case SUPPORT_TICKET_CLOSED = 'SUPPORT_TICKET_CLOSED';
    case SUPPORT_TICKET_INVALID_TRANSITION = 'SUPPORT_TICKET_INVALID_TRANSITION';

    // --- Idempotency / sync ---
    case IDEMPOTENCY_CONFLICT = 'IDEMPOTENCY_CONFLICT';
    case SYNC_REJECTED = 'SYNC_REJECTED';

    // --- Reservations ---
    case RESERVATION_UNAVAILABLE = 'RESERVATION_UNAVAILABLE';
    case RESERVATION_NOT_MODIFIABLE = 'RESERVATION_NOT_MODIFIABLE';

    // --- Folio / payments ---
    case PAYMENT_FAILED = 'PAYMENT_FAILED';
    case FOLIO_CLOSED = 'FOLIO_CLOSED';
    case INSUFFICIENT_GUARANTEE = 'INSUFFICIENT_GUARANTEE';

    // --- Integrations ---
    case INTEGRATION_CONNECTION_FAILED = 'INTEGRATION_CONNECTION_FAILED';
    case INTEGRATION_NOT_FOUND = 'INTEGRATION_NOT_FOUND';
    case INTEGRATION_TYPE_NOT_SUPPORTED = 'INTEGRATION_TYPE_NOT_SUPPORTED';

    public function httpStatus(): int
    {
        return match ($this) {
            self::VALIDATION_FAILED => 422,
            self::RESOURCE_NOT_FOUND => 404,
            self::RATE_LIMIT_EXCEEDED => 429,
            self::INTERNAL_ERROR => 500,
            self::UNAUTHENTICATED => 401,
            self::FORBIDDEN, self::TENANT_FORBIDDEN => 403,
            self::SUBSCRIPTION_SUSPENDED => 402,
            self::IDEMPOTENCY_CONFLICT => 409,
            self::SYNC_REJECTED => 409,
            self::RESERVATION_UNAVAILABLE => 409,
            self::RESERVATION_NOT_MODIFIABLE => 409,
            self::PAYMENT_FAILED => 402,
            self::FOLIO_CLOSED => 409,
            self::INSUFFICIENT_GUARANTEE => 402,
            self::INTEGRATION_CONNECTION_FAILED => 502,
            self::INTEGRATION_NOT_FOUND => 404,
            self::INTEGRATION_TYPE_NOT_SUPPORTED => 422,
            self::SIGNUP_EMAIL_TAKEN => 409,
            self::SIGNUP_PLAN_INVALID => 422,
            self::PLAN_LIMIT_REACHED => 402,
            self::VENDOR_STAFF_OPERATION_FAILED => 422,
            self::SUPPORT_TICKET_CLOSED => 409,
            self::SUPPORT_TICKET_INVALID_TRANSITION => 409,
        };
    }
}
