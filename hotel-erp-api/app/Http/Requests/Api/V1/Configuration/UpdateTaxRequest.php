<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Configuration;

class UpdateTaxRequest extends BaseConfigurationRequest
{
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'min:2', 'max:32'],
            'name' => ['nullable', 'string', 'max:128'],
            'type' => ['nullable', 'in:vat,tourist_tax,service_charge,local'],
            'rate' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            'max_amount' => ['nullable', 'numeric', 'min:0'],
            'applies_to' => ['nullable', 'string', 'in:room_rate,total,food,beverage,extra'],
            'is_inclusive' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:draft,active,inactive'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'settings' => ['nullable', 'array'],
        ];
    }
}