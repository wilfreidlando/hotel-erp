<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Inventory;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * HOTFIX-CHECKLIST.md#c9 — RBAC enforced (manager + purchasing_agent + inventory_clerk).
 *
 * Stock movements affect the inventory balance, the COGS calculation
 * and the audit trail. Only roles that understand the implications
 * may post movements.
 */
final class RecordStockMovementRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        return $this->authorizeWithRoles([
            'manager',
            'purchasing_agent',
            'inventory_clerk',
        ]);
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'stock_item_id' => ['required', 'uuid'],
            'warehouse_id' => ['required', 'uuid'],
            'type' => ['required', 'in:PURCHASE_RECEIPT,SALE_CONSUMPTION,MINIBAR_CONSUMPTION,MAINTENANCE_CONSUMPTION,ROOM_SERVICE_CONSUMPTION,TRANSFER_OUT,TRANSFER_IN,INVENTORY_ADJUSTMENT,WASTAGE,RETURN_TO_SUPPLIER,OPENING_BALANCE'],
            'quantity' => ['required', 'numeric', 'not_in:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'source_type' => ['nullable', 'string', 'max:32'],
            'source_id' => ['nullable', 'uuid'],
            'reason' => ['nullable', 'string', 'max:255'],
            'stock_operation_id' => ['nullable', 'uuid'],
            'lot_reference' => ['nullable', 'string', 'max:64'],
            'expiry_date' => ['nullable', 'date'],
        ];
    }
}