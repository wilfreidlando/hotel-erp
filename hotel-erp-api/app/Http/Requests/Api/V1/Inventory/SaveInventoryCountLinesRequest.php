<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Inventory;

use Illuminate\Foundation\Http\FormRequest;

final class SaveInventoryCountLinesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.stock_item_id' => ['required', 'uuid'],
            'lines.*.counted_qty' => ['required', 'numeric', 'min:0'],
            'lines.*.justification' => ['nullable', 'string', 'max:255'],
            'lines.*.lot_reference' => ['nullable', 'string', 'max:64'],
        ];
    }
}
