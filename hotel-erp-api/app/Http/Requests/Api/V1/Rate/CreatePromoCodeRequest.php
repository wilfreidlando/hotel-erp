<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Rate;

use Illuminate\Foundation\Http\FormRequest;

final class CreatePromoCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Chantier 28 — M8-É11 : voir la même note dans
            // CreateYieldRuleRequest.
            'code' => ['required', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:255'],
            'discount_kind' => ['required', 'in:PERCENT,FIXED_AMOUNT'],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'min_nights' => ['nullable', 'integer', 'min:0'],
            'min_total' => ['nullable', 'numeric', 'min:0'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after:valid_from'],
            'max_uses_per_booking' => ['nullable', 'integer', 'min:1'],
            'max_total_uses' => ['nullable', 'integer', 'min:1'],
            'room_category_ids' => ['nullable', 'array'],
            'room_category_ids.*' => ['uuid'],
            'rate_plan_ids' => ['nullable', 'array'],
            'rate_plan_ids.*' => ['uuid'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
