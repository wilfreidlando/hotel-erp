<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Inventory;

use Illuminate\Foundation\Http\FormRequest;

final class RecordStockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
