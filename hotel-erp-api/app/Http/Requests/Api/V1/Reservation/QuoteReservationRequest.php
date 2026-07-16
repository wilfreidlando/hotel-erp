<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Reservation;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for the pricing-engine quote endpoint.
 *
 * Pure read — never touches state. The Action returns a full
 * breakdown (per-night, subtotal, taxes, grand total).
 */
final class QuoteReservationRequest extends FormRequest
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
            // Both optional — when omitted, the pricing engine picks
            // the cheapest applicable rate plan / category. For the
            // booking engine UI we pass them explicitly; for the
            // public "best-available-rate" lookup we omit them.
            'rate_plan_id' => ['nullable', 'uuid', 'exists:rate_plans,id'],
            'room_category_id' => ['nullable', 'uuid', 'exists:room_categories,id'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
        ];
    }
}
