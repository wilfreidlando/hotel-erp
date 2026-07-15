<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Rate;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for the pricing engine.
 *
 * arrival_date and departure_date are both required; the engine
 * returns one row per night in [arrival, departure).
 */
final class CalculateRateRequest extends FormRequest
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
            'room_category_id' => ['required', 'string', 'uuid', 'exists:room_categories,id'],
            'arrival_date' => ['required', 'date'],
            'departure_date' => ['required', 'date', 'after:arrival_date'],
        ];
    }
}
