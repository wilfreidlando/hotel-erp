<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Rate;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for setting (upserting) a daily rate
 * override. The (rate_plan_id, room_category_id, date) tuple
 * is the unique key — re-submitting it updates the existing
 * row in place.
 */
final class SetDailyRateRequest extends FormRequest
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
            'rate_plan_id' => ['required', 'string', 'uuid', 'exists:rate_plans,id'],
            'room_category_id' => ['required', 'string', 'uuid', 'exists:room_categories,id'],
            'date' => ['required', 'date'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
        ];
    }
}
