<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Pos;

use Illuminate\Foundation\Http\FormRequest;

/**
 * HOTFIX-CHECKLIST Sprint HF1 T5:
 *   Replaces inline Request on PosController::createItem which was
 *   calling $request->validated() (BadMethodCallException).
 */
final class CreatePosItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'sku' => ['nullable', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:128'],
            'description' => ['nullable', 'string', 'max:2000'],
            'kind' => ['required', 'in:FOOD,BEVERAGE,ROOM_SERVICE,SPA,MINIBAR,LAUNDRY,OTHER'],
            'station' => ['required', 'in:CHEF,BAR,PASTRY,KITCHEN,EXPO,BEVERAGE,COLD_BAR'],
            'price' => ['required', 'numeric', 'min:0'],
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