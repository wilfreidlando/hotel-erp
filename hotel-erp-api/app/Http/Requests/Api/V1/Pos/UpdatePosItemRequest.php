<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Pos;

use Illuminate\Foundation\Http\FormRequest;

/**
 * HOTFIX-CHECKLIST Sprint HF1 T5:
 *   Replaces inline Request on PosController::updateItem.
 */
final class UpdatePosItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => ['nullable', 'string', 'max:64'],
            'name' => ['nullable', 'string', 'max:128'],
            'description' => ['nullable', 'string', 'max:2000'],
            'kind' => ['nullable', 'in:FOOD,BEVERAGE,ROOM_SERVICE,SPA,MINIBAR,LAUNDRY,OTHER'],
            'station' => ['nullable', 'in:CHEF,BAR,PASTRY,KITCHEN,EXPO,BEVERAGE,COLD_BAR'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'tax_id' => ['nullable', 'uuid', 'exists:taxes,id'],
            'stock_item_id' => ['nullable', 'uuid', 'exists:stock_items,id'],
            'allergens' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
            'available_from' => ['nullable', 'date_format:H:i'],
            'available_until' => ['nullable', 'date_format:H:i'],
        ];
    }
}