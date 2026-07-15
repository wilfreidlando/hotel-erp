<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\RoomCategory;

use Illuminate\Foundation\Http\FormRequest;

final class CreateUpgradeRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, string|array<string>>
     */
    public function rules(): array
    {
        return [
            'from_category_id' => ['required', 'string', 'uuid'],
            'to_category_id' => ['required', 'string', 'uuid', 'different:from_category_id'],
            'surcharge_type' => ['required', 'string', 'in:fixed,percent,per_night'],
            'surcharge_value' => ['required', 'numeric', 'min:0'],
            'auto_propose' => ['nullable', 'boolean'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
