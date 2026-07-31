<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Purchasing;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * HOTFIX-CHECKLIST.md#c9 — RBAC enforced (manager only).
 *
 * Creating a purchase order commits the establishment to spend money.
 * Only manager-level users may author such an action.
 */
final class CreatePurchaseOrderRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        return $this->authorizeWithRoles(['manager']);
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'uuid'],
            'currency' => ['required', 'string', 'size:3'],
            'expected_delivery_date' => ['nullable', 'date'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.stock_item_id' => ['required', 'uuid'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.tax_id' => ['nullable', 'uuid'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}