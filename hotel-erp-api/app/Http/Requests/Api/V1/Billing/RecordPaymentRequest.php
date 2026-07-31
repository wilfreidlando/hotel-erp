<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Billing;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * HOTFIX-CHECKLIST.md#c9 — RBAC enforced.
 *
 * Recording a payment is the most security-sensitive operation in the
 * PMS: it moves money. Only the manager and the receptionist can post
 * payments on a given establishment.
 */
final class RecordPaymentRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        return $this->authorizeWithRoles(['manager', 'receptionist']);
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'method' => ['required', 'in:CASH,CARD,BANK_TRANSFER,CHECK,CITY_LEDGER,VOUCHER,ONLINE_GATEWAY'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['nullable', 'string', 'size:3'],
            'kind' => ['nullable', 'in:SETTLEMENT,DEPOSIT,PARTIAL,REFUND,ADJUSTMENT,STANDALONE_CASH'],
            'folio_id' => ['nullable', 'uuid', 'required_without:invoice_id'],
            'invoice_id' => ['nullable', 'uuid', 'required_without:folio_id'],
            'split_invoice_id' => ['nullable', 'uuid'],
            'provider_reference' => ['nullable', 'string', 'max:128'],
            'card_brand' => ['nullable', 'string', 'max:32'],
            'card_last4' => ['nullable', 'string', 'size:4'],
            // `idempotency_key` allows safe retries on flaky networks
            'idempotency_key' => ['nullable', 'string', 'max:128'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}