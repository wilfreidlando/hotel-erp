<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Inventory;

use Illuminate\Foundation\Http\FormRequest;

final class CreateStockItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'sku' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:128'],
            'description' => ['nullable', 'string'],
            'kind' => ['required', 'in:FOOD,BEVERAGE,CONSUMABLE,SPARE_PART,LINEN,OTHER'],
            'unit' => ['nullable', 'in:KG,G,L,CL,UNIT,BOTTLE,CASE,HOUR,OTHER'],
            'category_id' => ['nullable', 'uuid'],
            'default_warehouse_id' => ['nullable', 'uuid'],
            'default_supplier_id' => ['nullable', 'uuid'],
            'tax_id' => ['nullable', 'uuid'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'min:0'],
            'reorder_qty' => ['nullable', 'numeric', 'min:0'],
            'valuation_method' => ['nullable', 'in:AVG_COST,FIFO,LIFO,STANDARD'],
            'is_perishable' => ['nullable', 'boolean'],
            'default_expiry_date' => ['nullable', 'date', 'after:today'],
            'track_lots' => ['nullable', 'boolean'],
            'allergens' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
