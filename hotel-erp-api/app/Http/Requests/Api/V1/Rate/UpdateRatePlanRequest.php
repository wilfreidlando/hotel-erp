<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Rate;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for updating a rate plan.
 *
 * Note: `code`, `type`, and `establishment_id` are immutable on a
 * rate plan and therefore not part of the validation set.
 */
final class UpdateRatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:2', 'max:120'],
            'base_rate' => ['sometimes', 'numeric', 'min:0'],
            'valid_from' => ['sometimes', 'date'],
            'valid_to' => ['sometimes', 'nullable', 'date', 'after_or_equal:valid_from'],
            'min_stay' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:365'],
            'max_stay' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:365'],
            'closed_to_arrival' => ['sometimes', 'boolean'],
            'closed_to_departure' => ['sometimes', 'boolean'],
            'min_advance_days' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:3650'],
            'max_advance_days' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:3650'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
