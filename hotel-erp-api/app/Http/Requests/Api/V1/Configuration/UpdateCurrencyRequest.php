<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Configuration;

class UpdateCurrencyRequest extends BaseConfigurationRequest
{
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'size:3'],
            'name' => ['nullable', 'string', 'max:128'],
            'symbol' => ['nullable', 'string', 'max:8'],
            'decimal_places' => ['nullable', 'integer', 'min:0', 'max:6'],
            'decimal_separator' => ['nullable', 'string', 'size:1'],
            'thousands_separator' => ['nullable', 'string', 'size:1'],
            'symbol_position' => ['nullable', 'in:before,after'],
            'exchange_rate_to_base' => ['nullable', 'numeric', 'min:0'],
            'base_currency' => ['nullable', 'string', 'size:3'],
            'is_base' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:active,inactive'],
            'settings' => ['nullable', 'array'],
        ];
    }
}