<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Inventory;

use Illuminate\Foundation\Http\FormRequest;

final class CreateStockWarehouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:128'],
            'kind' => ['required', 'in:KITCHEN,BAR,PASTRY,ECONOMAT,TECHNIQUE,MINIBAR_STOCK,OTHER'],
            'address' => ['nullable', 'string', 'max:512'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
