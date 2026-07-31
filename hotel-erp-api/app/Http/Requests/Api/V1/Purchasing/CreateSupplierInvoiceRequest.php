<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Purchasing;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * HOTFIX-CHECKLIST.md#c9 — RBAC enforced (manager + purchasing agent).
 *
 * Recording a supplier invoice is the entry point for accounts
 * payable. Both the manager and the purchasing-agent role can post.
 */
final class CreateSupplierInvoiceRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        return $this->authorizeWithRoles(['manager', 'purchasing_agent']);
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'supplier_id' => ['required', 'uuid'],
            'po_id' => ['nullable', 'uuid'],
            'invoice_number' => ['required', 'string', 'max:64'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'tax_total' => ['required', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'gt:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'document_id' => ['nullable', 'uuid'],
        ];
    }
}