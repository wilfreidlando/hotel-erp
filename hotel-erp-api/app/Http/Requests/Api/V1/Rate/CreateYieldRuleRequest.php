<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Rate;

use Illuminate\Foundation\Http\FormRequest;

final class CreateYieldRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Chantier 28 — M8-É11 : establishment_id n'est plus un
            // champ client (résolu par TenancyContext, voir
            // CreateYieldRuleInput::fromArray()) — un établissement
            // arbitraire fourni ici aurait pu écrire une règle pour un
            // autre tenant.
            'name' => ['required', 'string', 'max:128'],
            'condition_kind' => ['required', 'in:OCCUPANCY_ABOVE,OCCUPANCY_BELOW,DAYS_BEFORE_ARRIVAL_BELOW,DAYS_BEFORE_ARRIVAL_ABOVE,LOS_ABOVE'],
            'condition_threshold' => ['required', 'numeric'],
            'adjustment_kind' => ['required', 'in:PERCENT_INCREASE,PERCENT_DECREASE,AMOUNT_INCREASE,AMOUNT_DECREASE'],
            'adjustment_value' => ['required', 'numeric', 'min:0'],
            'room_category_ids' => ['nullable', 'array'],
            'room_category_ids.*' => ['uuid'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
