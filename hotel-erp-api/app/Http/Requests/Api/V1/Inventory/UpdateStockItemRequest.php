<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Inventory;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateStockItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:128'],
            'description' => ['nullable', 'string'],
            'category_id' => ['nullable', 'uuid'],
            'default_warehouse_id' => ['nullable', 'uuid'],
            'default_supplier_id' => ['nullable', 'uuid'],
            'tax_id' => ['nullable', 'uuid'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'cost_price' => ['sometimes', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'min_stock' => ['sometimes', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'min:0'],
            'reorder_qty' => ['sometimes', 'numeric', 'min:0'],
            'valuation_method' => ['sometimes', 'in:AVG_COST,FIFO,LIFO,STANDARD'],
            'is_perishable' => ['sometimes', 'boolean'],
            'track_lots' => ['sometimes', 'boolean'],
            'allergens' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
