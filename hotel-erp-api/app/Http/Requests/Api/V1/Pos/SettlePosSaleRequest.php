<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Pos;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * HOTFIX-CHECKLIST.md#c9 — RBAC enforced (cashier + manager + receptionist).
 *
 * Settling a POS sale posts payments into the financial ledger. Only
 * roles that operate the cash drawer or supervise may post.
 */
final class SettlePosSaleRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        return $this->authorizeWithRoles([
            'manager',
            'cashier',
            'receptionist',
        ]);
    }

    public function rules(): array
    {
        return [
            'payments' => ['required', 'array', 'min:1', 'max:8'],
            // Payment method validation moved to PaymentMethodRule
            // (ADR-0062 §3, M6-É9 / D-080). The FormRequest only checks
            // the shape — a non-empty snake_case-ish string. The
            // business availability (is_active for the establishment)
            // is asserted by SettlementService::settle() inside the
            // DB transaction, so the caller gets a 422 with a precise
            // reason rather than a 422 from a stale enum.
            'payments.*.method' => ['required', 'string', 'min:2', 'max:32'],
            'payments.*.amount' => ['required', 'numeric', 'min:0.01'],
            'payments.*.provider_reference' => ['nullable', 'string', 'max:128'],
            'payments.*.idempotency_key' => ['nullable', 'string', 'max:64'],
            // Clé du règlement lui-même — distincte de la clé par
            // paiement (chantier 5, Lot 4, ADR-0049).
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}