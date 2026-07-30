<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Inventory;

use Illuminate\Foundation\Http\FormRequest;

final class CreateInventoryCountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'warehouse_id' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
