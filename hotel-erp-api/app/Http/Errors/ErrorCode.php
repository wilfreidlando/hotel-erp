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
    case INVALID_TRANSITION = 'INVALID_TRANSITION';
    case BLACKLISTED_GUEST = 'BLACKLISTED_GUEST';

    // --- Folio / payments ---
    case PAYMENT_FAILED = 'PAYMENT_FAILED';
    case FOLIO_CLOSED = 'FOLIO_CLOSED';
    case FOLIO_NOT_BALANCED = 'FOLIO_NOT_BALANCED';
    case FOLIO_ALREADY_CLOSED = 'FOLIO_ALREADY_CLOSED';
    case INSUFFICIENT_GUARANTEE = 'INSUFFICIENT_GUARANTEE';
    case GUARANTEE_REQUIRED = 'GUARANTEE_REQUIRED';
    case GUARANTEE_TYPE_NOT_ALLOWED = 'GUARANTEE_TYPE_NOT_ALLOWED';
    case MODIFICATION_NOT_ALLOWED = 'MODIFICATION_NOT_ALLOWED';
    case PAYMENT_NOT_REFUNDABLE = 'PAYMENT_NOT_REFUNDABLE';
    case REFUND_METHOD_NOT_ALLOWED = 'REFUND_METHOD_NOT_ALLOWED';

    // --- Integrations ---
    case INTEGRATION_CONNECTION_FAILED = 'INTEGRATION_CONNECTION_FAILED';
    case INTEGRATION_NOT_FOUND = 'INTEGRATION_NOT_FOUND';
    case INTEGRATION_TYPE_NOT_SUPPORTED = 'INTEGRATION_TYPE_NOT_SUPPORTED';

    // --- Inventory (M34) ---
    case INSUFFICIENT_STOCK = 'INSUFFICIENT_STOCK';
    case STOCK_ITEM_NOT_FOUND_IN_WAREHOUSE = 'STOCK_ITEM_NOT_FOUND_IN_WAREHOUSE';
    case STOCK_WAREHOUSE_NOT_CONFIGURED = 'STOCK_WAREHOUSE_NOT_CONFIGURED';
    case INVENTORY_COUNT_IMMUTABLE = 'INVENTORY_COUNT_IMMUTABLE';
    case STOCK_TRANSFER_KIND_VIOLATION = 'STOCK_TRANSFER_KIND_VIOLATION';
    case STOCK_RECONCILIATION_ALERT = 'STOCK_RECONCILIATION_ALERT';

    // --- Purchasing (M33) ---
    case THREE_WAY_MATCH_FAILED = 'THREE_WAY_MATCH_FAILED';
    case PURCHASE_ORDER_IMMUTABLE = 'PURCHASE_ORDER_IMMUTABLE';
    case WORKFLOW_STEP_APPROVAL_NOT_AUTHORIZED = 'WORKFLOW_STEP_APPROVAL_NOT_AUTHORIZED';
    case SUPPLIER_DUPLICATE = 'SUPPLIER_DUPLICATE';

    // --- Room / POS (HOTFIX Sprint HF1 T13) ---
    case ROOM_NOT_ASSIGNABLE = 'ROOM_NOT_ASSIGNABLE';
    case POS_LINE_INVALID_TRANSITION = 'POS_LINE_INVALID_TRANSITION';

    // --- Chantier 16 — Outillage M1 (M1-7, P1-6) ---
    case ROOM_WITHOUT_STRUCTURE = 'ROOM_WITHOUT_STRUCTURE';
    case RATE_PLAN_MISSING_POLICIES = 'RATE_PLAN_MISSING_POLICIES';

    // --- Chantier 24 — Cohérence métier portail Établissement ---
    case ROOM_ASSIGNMENT_LINE_UNAVAILABLE = 'ROOM_ASSIGNMENT_LINE_UNAVAILABLE';
    case HOUSEKEEPING_SELF_INSPECTION_FORBIDDEN = 'HOUSEKEEPING_SELF_INSPECTION_FORBIDDEN';

    // --- Chantier 4 — Folio → facture : la chaîne du revenu ---
    case UNIMPUTED_CONSUMPTION = 'UNIMPUTED_CONSUMPTION';
    case INVOICE_IMMUTABLE = 'INVOICE_IMMUTABLE';

    // --- Chantier 28 — Tarification de bout en bout (M8) ---
    case INVALID_PROMO_CODE = 'INVALID_PROMO_CODE';
    case PROMO_CODE_BELOW_FLOOR = 'PROMO_CODE_BELOW_FLOOR';

    // --- ADR-0063 — Compte débiteur et réservation de groupe (M12/M9) ---
    case CREDIT_LIMIT_EXCEEDED = 'CREDIT_LIMIT_EXCEEDED';
    case GROUP_DEPOSIT_REQUIRED = 'GROUP_DEPOSIT_REQUIRED';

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
            self::INVALID_TRANSITION => 409,
            self::BLACKLISTED_GUEST => 422,
            self::PAYMENT_FAILED => 402,
            self::FOLIO_CLOSED => 409,
            self::FOLIO_NOT_BALANCED => 409,
            self::FOLIO_ALREADY_CLOSED => 409,
            self::INSUFFICIENT_GUARANTEE => 402,
            self::GUARANTEE_REQUIRED => 422,
            self::GUARANTEE_TYPE_NOT_ALLOWED => 422,
            self::MODIFICATION_NOT_ALLOWED => 422,
            self::PAYMENT_NOT_REFUNDABLE => 422,
            self::REFUND_METHOD_NOT_ALLOWED => 422,
            self::INTEGRATION_CONNECTION_FAILED => 502,
            self::INTEGRATION_NOT_FOUND => 404,
            self::INTEGRATION_TYPE_NOT_SUPPORTED => 422,
            self::PLAN_LIMIT_REACHED => 402,
            self::VENDOR_STAFF_OPERATION_FAILED => 422,
            self::SUPPORT_TICKET_CLOSED => 409,
            self::SUPPORT_TICKET_INVALID_TRANSITION => 409,
            self::INSUFFICIENT_STOCK => 409,
            self::STOCK_ITEM_NOT_FOUND_IN_WAREHOUSE => 404,
            self::STOCK_WAREHOUSE_NOT_CONFIGURED => 422,
            self::INVENTORY_COUNT_IMMUTABLE => 409,
            self::STOCK_TRANSFER_KIND_VIOLATION => 422,
            self::STOCK_RECONCILIATION_ALERT => 200,
            self::THREE_WAY_MATCH_FAILED => 409,
            self::PURCHASE_ORDER_IMMUTABLE => 409,
            self::WORKFLOW_STEP_APPROVAL_NOT_AUTHORIZED => 403,
            self::SUPPLIER_DUPLICATE => 409,
            self::ROOM_NOT_ASSIGNABLE => 422,
            self::POS_LINE_INVALID_TRANSITION => 409,
            self::ROOM_WITHOUT_STRUCTURE => 422,
            self::RATE_PLAN_MISSING_POLICIES => 422,
            self::ROOM_ASSIGNMENT_LINE_UNAVAILABLE => 422,
            self::HOUSEKEEPING_SELF_INSPECTION_FORBIDDEN => 422,
            self::UNIMPUTED_CONSUMPTION => 409,
            self::INVOICE_IMMUTABLE => 409,
            self::INVALID_PROMO_CODE => 422,
            self::PROMO_CODE_BELOW_FLOOR => 422,
            self::CREDIT_LIMIT_EXCEEDED => 422,
            self::GROUP_DEPOSIT_REQUIRED => 422,
        };
    }
}
